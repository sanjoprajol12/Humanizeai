import csv
import tempfile
import unittest
from pathlib import Path
from dataset import FIELDS,load
from train import fit,encode

class DatasetTest(unittest.TestCase):
    def setUp(self):
        self.tmp=tempfile.TemporaryDirectory()
        self.addCleanup(self.tmp.cleanup)
        self.path=Path(self.tmp.name)/'examples.csv'
        self.rows=[['a','train','I received 3 notes.','I got 3 notes.'],
                   ['b','validation','The lights failed.','The lights went out.'],
                   ['c','test','It was a wet day.','It rained all day.']]
        for row in self.rows:
            row.extend(['synthetic','granted','test','approved'])

    def read(self):
        with self.path.open('w',newline='') as f:
            csv.writer(f).writerows([FIELDS]+self.rows)
        return load(self.path)

    def test_valid(self):
        self.assertEqual(len(self.read()['train']),1)

    def test_reject_invalid(self):
        for field,bad in [(0,'b'),(3,'I received 4 notes.'),(5,'denied'),(7,'pending')]:
            with self.subTest(field=field):
                old=self.rows[0][field]
                self.rows[0][field]=bad
                with self.assertRaises(ValueError):
                    self.read()
                self.rows[0][field]=old

    def test_split_decimal(self):
        self.rows[0][2:4]=['Freezes at 28. 4 degrees.','At 28.4 degrees it freezes.']
        self.assertEqual(self.read()['train'][0][0],'Freezes at 28.4 degrees.')
        for other in ('28.5 degrees','28.4 metres','28.4 degrees and 32 degrees'):
            self.rows[0][3]='At '+other+' it freezes.'
            with self.assertRaisesRegex(ValueError,'Row 2'):
                self.read()

    def test_near_duplicate(self):
        self.rows[1][2:4]=['I received 3 notes!','I got 3 notes.']
        with self.assertRaises(ValueError):
            self.read()

class AdapterTest(unittest.TestCase):
    def test_tiny_cpu_adapter(self):
        import torch
        from transformers import Qwen2Config,Qwen2ForCausalLM
        torch.set_num_threads(2)
        torch.manual_seed(42)
        model=Qwen2ForCausalLM(Qwen2Config(vocab_size=64,hidden_size=32,intermediate_size=64,num_hidden_layers=1,num_attention_heads=4,num_key_value_heads=2))
        with tempfile.TemporaryDirectory() as directory:
            path=Path(directory)
            result=fit(model,[([1,2,3,4],[-100,-100,3,4])],[([4,5,6,7],[-100,-100,6,7])],path)
            self.assertEqual(result['steps'],1)
            self.assertTrue((path/'adapter_model.safetensors').exists())

    def test_mask(self):
        class Tokenizer:
            def apply_chat_template(self,messages,**kw):
                return 'abc' if kw.get('add_generation_prompt') else 'abcde'
            def encode(self,text,**kw):
                return list(range(len(text)))
        self.assertEqual(encode(Tokenizer(),('a','b'),5)[1],[-100,-100,-100,3,4])
        with self.assertRaises(ValueError):
            encode(Tokenizer(),('a','b'),4)
