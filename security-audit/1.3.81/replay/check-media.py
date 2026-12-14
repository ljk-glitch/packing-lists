from pathlib import Path
import hashlib,re,json,subprocess
files=[Path('/tmp/wptools/gps.jpg')]
for entry,digest in re.findall(r'^Stored (\S+) (\w+)$',Path('logs/wp-wp-handoff.log').read_text(),re.M):
    file,=Path('wordpress/wp-content/uploads').rglob(entry)
    assert hashlib.sha256(file.read_bytes()).hexdigest()==digest
    files.append(file)
assert len(files)>3
meta=json.loads(subprocess.check_output(['exiftool','-a','-G1','-j','-s','-GPS*','-Make','-Model','-DateTimeOriginal','-FileName','-ImageSize',*files]))
assert len(files)==len(meta)
for i,x in enumerate(meta):
    tags=[k for k in x if re.search(r'GPS|:(Make|Model|DateTimeOriginal)$',k)]
    print(Path(x['SourceFile']).name, x.get('Composite:ImageSize'),tags)
    if i==0:assert len(tags)>=4 and any('GPS' in k for k in tags)
    else:assert not tags
print("PASS verified file digests and metadata in attachment files and derivatives")
