"""Validate reviewed pairs without reading the application's document history."""
import csv
import hashlib
import json
import re
import sys
from pathlib import Path
from difflib import SequenceMatcher

FIELDS = "document_id split original preferred source permission reviewer status".split()
PROTECTED = re.compile(r'https?://\S+|\[[^\]\n]+\]|\([^()\n]*\b(?:19|20)\d{2}[a-z]?[^()\n]*\)|[A-Z]*\d+(?:[.,]\d+)*%?')
EMAIL = re.compile(r'\b[\w.+-]+@[\w.-]+\.\w+\b')
SPLIT_DECIMAL = re.compile(r'(?<![\w.,])(\d+)\.[ \t]+(\d+)(?=\s+([A-Za-z]+)\b|%)')


def validate_pair(original, preferred):
    if EMAIL.search(original+' '+preferred):
        raise ValueError('Remove email addresses')
    expected = sorted(PROTECTED.findall(preferred))
    if sorted(PROTECTED.findall(original)) != expected:
        def join_decimal(match):
            value = match[1]+'.'+match[2]
            unit = r'\s+'+match[3]+r'\b' if match[3] else '%'
            if re.search(r'(?<![\w.,])'+re.escape(value)+unit, preferred, re.I):
                return value
            return match[0]
        repaired = SPLIT_DECIMAL.sub(join_decimal,original)
        if sorted(PROTECTED.findall(repaired)) != expected:
            raise ValueError('Numbers, links or citations differ. Compare the AI draft with the source.')
        original = repaired
    if ' '.join(original.casefold().split()) == ' '.join(preferred.casefold().split()):
        raise ValueError('Unchanged rewrite')
    return original


def load(path):
    groups = {}
    previous = []
    splits = {name: [] for name in ('train', 'validation', 'test')}
    with path.open(encoding='utf-8-sig', newline='') as stream:
        rows = csv.DictReader(stream)
        if rows.fieldnames != FIELDS:
            raise ValueError('Use the column names and order in examples.csv')
        for n, row in enumerate(rows, 2):
            def require(ok, reason):
                if not ok:
                    raise ValueError(f'Row {n}: {reason}')

            require(None not in row and all((v or '').strip() for v in row.values()), 'missing or extra column')
            row = {k: v.strip() for k, v in row.items()}
            require(row['permission'] == 'granted' and row['status'] == 'approved', 'explicit permission and approval required')
            split = row['split']
            require(split in splits, 'invalid split')
            require(groups.setdefault(row['document_id'], split) == split, 'document crosses splits')
            a, b = row['original'], row['preferred']
            try:
                a = validate_pair(a,b)
            except ValueError as error:
                raise ValueError(f"Row {n} ({row['source'][:64]}): {error}") from error
            texts = [' '.join(t.casefold().split()) for t in (a,b)]
            for other, old_split in previous:
                require(texts[0] != other[0], 'duplicate input')
                if split != old_split:
                    # quick_ratio is a cheap upper bound, which matters for many long pairs
                    matchers = (SequenceMatcher(None,x,y) for x in texts for y in other)
                    require(all(m.quick_ratio() < .92 or m.ratio() < .92 for m in matchers), 'similar material crosses splits')
            previous.append((texts,split))
            splits[split].append((a,b))
    if not all(splits.values()):
        raise ValueError('Provide independent documents for train, validation and test')
    return splits


if __name__ == '__main__':
    if sys.argv[1] == '--pairs':
        results = []
        for a,b in json.load(sys.stdin):
            try:
                results.append({'original': validate_pair(a,b)})
            except ValueError as error:
                results.append({'error': str(error)})
        print(json.dumps(results))
        sys.exit(0)
    path = Path(sys.argv[1])
    try:
        print({k: len(v) for k,v in load(path).items()})
        print('SHA256',hashlib.sha256(path.read_bytes()).hexdigest())
    except ValueError as error:
        sys.exit(str(error))
