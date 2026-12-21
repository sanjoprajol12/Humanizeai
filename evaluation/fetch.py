"""Downloads the pinned candidates one at a time into evaluation/models, after checking licence, publisher and size."""
import hashlib, json, pathlib, subprocess, urllib.request

ROOT = pathlib.Path(__file__).parent
HUB = 'https://huggingface.co/'
OUT = ROOT / 'models'
EVIDENCE = ROOT / 'results' / 'step-e' / 'licences.json'


def get(url):
    request = urllib.request.Request(url, headers={'User-Agent': 'local-text-tool/1.0'})
    return urllib.request.urlopen(request, timeout=60).read()


def digest(path):
    with open(path, 'rb') as file:
        return hashlib.file_digest(file, 'sha256').hexdigest()


OUT.mkdir(exist_ok=True)
evidence = json.loads(EVIDENCE.read_text()) if EVIDENCE.exists() else {}
for name, model in json.loads((ROOT / 'candidates.json').read_text()).items():
    target = OUT / model['file']
    if target.exists() and name in evidence:
        print(name, 'already verified', flush=True)
        continue
    info = json.loads(get(f"{HUB}api/models/{model['repo']}/revision/{model['revision']}?blobs=true"))
    base = json.loads(get(f"{HUB}api/models/{model['base']}"))
    listed = next(s for s in info['siblings'] if s['rfilename'] == model['file'])
    licences = [(x.get('cardData') or {}).get('license') for x in (info, base)]
    assert licences == ['apache-2.0'] * 2, (name, licences)
    assert (info['sha'], listed['size'], listed['lfs']['sha256']) == (model['revision'], model['bytes'], model['sha256']), name
    text = None
    if any(s['rfilename'] == 'LICENSE' for s in base['siblings']):
        text = get(f"{HUB}{model['base']}/raw/{base['sha']}/LICENSE").decode()
        assert 'Apache License' in text and 'Version 2.0' in text, name
    part = target.with_suffix('.part')
    url = f"{HUB}{model['repo']}/resolve/{model['revision']}/{model['file']}"
    subprocess.run(['curl', '-fsSL', '-A', 'local-text-tool/1.0', '--retry', '8', '--retry-all-errors', '-C', '-', url, '-o', part], check=True)
    assert part.stat().st_size == model['bytes'] and digest(part) == model['sha256'], f'{name}: checksum mismatch'
    part.rename(target)
    evidence[name] = {
        'publisher': model['repo'].split('/')[0], 'file': url, 'sha256_verified': model['sha256'],
        'base': HUB + model['base'], 'base_revision': base['sha'], 'licence_on_both_pages': 'apache-2.0',
        'licence_file_in_base': bool(text) and hashlib.sha256(text.encode()).hexdigest(),
    }
    EVIDENCE.write_text(json.dumps(evidence, indent=2) + '\n')
    print(name, 'verified', flush=True)
