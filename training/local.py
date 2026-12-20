"""Private CPU adapters, independent of the default GGUF writer."""
import hashlib
import json
import os
import sys
from uuid import UUID
from train import ROOT, encode, fit, load

os.environ['TOKENIZERS_PARALLELISM'] = 'false'
os.environ['HF_HUB_OFFLINE'] = '1'
action, key = sys.argv[1:]
run = ROOT / 'runs' / str(UUID(key))
base = ROOT / 'private' / 'base'


def report(**data):
    print(json.dumps(data), flush=True)


def main():
    if action == 'train':
        try:
            splits = load(run / 'pairs.csv')
        except ValueError as error:
            report(error=str(error))
            return
    import torch
    from transformers import AutoModelForCausalLM, AutoTokenizer
    torch.set_num_threads(3)
    torch.manual_seed(42)
    tokenizer = AutoTokenizer.from_pretrained(base, local_files_only=True)
    if action == 'train':
        rows, skipped = {k: [] for k in splits}, 0
        for k, pairs in splits.items():
            for pair in pairs:
                try:
                    rows[k].append(encode(tokenizer, pair, 1536))
                except ValueError:
                    skipped += 1
        if not all(rows.values()):
            report(error='Every example in one set is too long. Add shorter examples.')
            return
    model = AutoModelForCausalLM.from_pretrained(base, local_files_only=True,
                                                 dtype=torch.float32, use_safetensors=True)
    if action == 'train':
        count = model.config.num_hidden_layers
        metrics = fit(model, rows['train'], rows['validation'], run, test=rows['test'],
                      progress=lambda step,total:report(step=step,total=total),
                      layers=list(range(count-4,count)))
        metrics['dataset'] = hashlib.sha256((run/'pairs.csv').read_bytes()).hexdigest()
        metrics['skipped'] = skipped
        metrics['base'] = 'Qwen2.5-0.5B-Instruct'
        (run/'metrics.json').write_text(json.dumps(metrics,allow_nan=False))
        report(metrics=metrics)
    elif action == 'infer':
        from peft import PeftModel
        model = PeftModel.from_pretrained(model, run, local_files_only=True).eval()
        prompt = json.loads((ROOT/'prompt.json').read_text())
        data = json.load(sys.stdin)
        messages = [{'role':'system','content':prompt['system']},
                    {'role':'user','content':data['instructions']+'\n'+prompt['instruction']+data['source']}]
        text = tokenizer.apply_chat_template(messages, tokenize=False, add_generation_prompt=True)
        ids = tokenizer.encode(text, add_special_tokens=False,return_tensors='pt')
        if ids.shape[1]>850:
            sys.exit(2)
        with torch.inference_mode():
            result = model.generate(ids,max_new_tokens=850,do_sample=False,attention_mask=torch.ones_like(ids))
        if result[0,-1].item() not in (tokenizer.eos_token_id,model.config.eos_token_id):
            sys.exit(2)
        report(text=tokenizer.decode(result[0,ids.shape[1]:],skip_special_tokens=True))


if __name__ == '__main__':
    main()
