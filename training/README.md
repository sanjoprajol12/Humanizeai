# Local training

The dashboard runs local.py through the Laravel training worker. It uses CPU PyTorch, three threads and one pass of rank-4 LoRA training on the last four attention layers. Checkpoints and snapshots are under runs/ and stay private. The default 3B inference model is independent of the personal 0.5B adapters. Switching back does not remove prior artifacts.

Use only licensed, approved writing. The dashboard accepts CSV or JSONL with source, original and preferred fields. Every imported example starts pending. The manual validator uses the full header in examples.csv. Put the document ID, split, original text, preferred text, source, permission (granted), reviewer ID and status (approved) in each record. Use the same ID for related excerpts and separate documents for train, validation and test. Keep private data out of version control.

From training/ run

    python3 dataset.py private/approved.csv
    .venv/bin/python -m unittest -v

The validator checks for some personal information, duplicates, number and reference mismatches. It only joins a split decimal such as 28. 4 degrees when the preferred text confirms that decimal and unit. Review factual equivalence and usage rights manually.

A fresh installation needs a Python virtual environment in .venv, CPU PyTorch 2.16.0 and requirements.txt. Place the Qwen/Qwen2.5-0.5B-Instruct checkpoint at revision 7ae557604adf67be50417f59c2c2f167def9a775 in private/base including its tokenizer, generation configuration and licence. Verify the model.safetensors SHA-256 digest fdf756fa7fcbe7404d5c60e26bff1a0c8b8aa1f72ced49e7dd0210fe288fb7fe. Weights load locally. Test loss is descriptive. A small test set cannot establish general quality.

The separate experimental train.py requires CUDA PyTorch, bitsandbytes and a local Transformers checkpoint. Its GPU path is unverified. The dashboard uses CPU training.

    python train.py private/approved.csv /path/to/approved/checkpoint --limit 512

The GPU script masks prompt tokens and saves an adapter by dataset hash without activating it. No GPU job is necessary for local rewriting.
