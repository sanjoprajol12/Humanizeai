"""Offline Qwen2.5 LoRA training. Never activates an adapter automatically."""
import argparse
import hashlib
import json
import os
from pathlib import Path
from dataset import load

os.environ["HF_HUB_OFFLINE"] = "1"
ROOT = Path(__file__).resolve().parent


def encode(tokenizer, pair, limit):
    prompt = json.loads((ROOT / 'prompt.json').read_text())
    messages = [{'role':'system','content':prompt['system']},
                {'role':'user','content':prompt['instruction'] + pair[0]}]
    prefix = tokenizer.apply_chat_template(messages, tokenize=False, add_generation_prompt=True)
    complete = tokenizer.apply_chat_template(messages + [{'role':'assistant','content':pair[1]}], tokenize=False)
    ids = tokenizer.encode(complete, add_special_tokens=False)
    before = tokenizer.encode(prefix, add_special_tokens=False)
    if ids[:len(before)] != before or len(ids) <= len(before):
        raise ValueError('Unexpected assistant token boundary')
    if len(ids) > limit:
        raise ValueError(f'Example needs {len(ids)} tokens. Split it or increase --limit.')
    return ids, [-100] * len(before) + ids[len(before):]


def fit(model, train, validation, output, *, test=None, progress=None, layers=None):
    import torch
    from peft import LoraConfig, get_peft_model
    config = LoraConfig(task_type='CAUSAL_LM', r=4, lora_alpha=8, lora_dropout=0.05,
                        target_modules=['q_proj','v_proj'], layers_to_transform=layers)
    model = get_peft_model(model, config)
    optimizer = torch.optim.AdamW((p for p in model.parameters() if p.requires_grad), lr=0.001)

    def loss(pair):
        ids, labels = [torch.tensor([v], device=model.device) for v in pair]
        # Score only the answer. Prompt logits are masked anyway and cost a lot of memory on long text.
        keep = int((labels != -100).sum()) + 1
        return model(input_ids=ids, labels=labels[:, -keep:], logits_to_keep=keep, use_cache=False).loss

    @torch.no_grad()
    def evaluate(rows):
        model.eval()
        return sum(loss(pair).item() for pair in rows) / len(rows)

    baseline = evaluate(validation)
    model.train()
    for step, pair in enumerate(train,1):
        optimizer.zero_grad(set_to_none=True)
        value = loss(pair)
        if not torch.isfinite(value):
            raise ValueError('Nonfinite training loss')
        value.backward()
        torch.nn.utils.clip_grad_norm_(model.parameters(), 1.0)
        optimizer.step()
        if progress:
            progress(step,len(train))
    final = evaluate(validation)
    model.save_pretrained(output)
    return {'test_loss':evaluate(test) if test else None,'steps':len(train),'baseline_validation_loss':baseline,'validation_loss':final}


def main():
    parser = argparse.ArgumentParser()
    parser.add_argument('csv',type=Path)
    parser.add_argument('base',type=Path,help='Local Qwen2.5-3B-Instruct Transformers checkpoint')
    parser.add_argument('--limit',type=int,default=512)
    args = parser.parse_args()
    digest = hashlib.sha256(args.csv.read_bytes()).hexdigest()
    data = load(args.csv)
    if not args.base.is_dir():
        parser.error('Provide a local checkpoint directory, not the GGUF inference file')
    import torch
    from transformers import AutoTokenizer, AutoModelForCausalLM, BitsAndBytesConfig
    from peft import prepare_model_for_kbit_training
    if not torch.cuda.is_available():
        parser.error('QLoRA requires CUDA PyTorch and bitsandbytes')
    torch.manual_seed(42)
    tokenizer = AutoTokenizer.from_pretrained(args.base,local_files_only=True)
    train, valid = [[encode(tokenizer,p,args.limit) for p in data[k]] for k in ('train','validation')]
    quant = BitsAndBytesConfig(load_in_4bit=True,bnb_4bit_quant_type='nf4',
        bnb_4bit_use_double_quant=True,bnb_4bit_compute_dtype=torch.float16)
    model = AutoModelForCausalLM.from_pretrained(args.base,local_files_only=True,
        quantization_config=quant,device_map={'':0})
    model = prepare_model_for_kbit_training(model, use_gradient_checkpointing=True)
    output = ROOT / 'runs' / digest
    output.mkdir(parents=True,exist_ok=False)
    report = fit(model,train,valid,output)
    report.update(dataset=digest,seed=42,limit=args.limit,base=args.base.name)
    (output/'metrics.json').write_text(json.dumps(report,indent=2))
    print(report)


if __name__ == '__main__':
    main()
