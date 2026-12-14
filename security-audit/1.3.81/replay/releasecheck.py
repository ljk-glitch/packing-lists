from pathlib import Path
from pack import *
import re,subprocess,difflib,io,json
baseline=files('baseline-src')
current=files('run')
target=Path('tourbook-1.3.81.zip')
def manifest(d):return ''.join(digest(data)+'  '+name+'\n' for name,data in sorted(d.items()))
def archive(f):
    with ZipFile(f) as z:
        assert not z.testzip()
        return {k:z.read(k) for k in z.namelist() if not k.endswith('/')}
assert baseline.keys()<=current.keys()
assert archive('Tour-Book-1.3.81-source.zip')==current
plugin=archive(target)
assert plugin=={k[len('tourbook-wp/'):]:v for k,v in current.items() if k.startswith('tourbook-wp/tourbook/')}
assert plugin==files('wordpress/wp-content/plugins/tourbook','tourbook/')==files('restored/wordpress/wp-content/plugins/tourbook','tourbook/')
assert len(plugin)==46 and plugin.keys()==files('baseline/tourbook','tourbook/').keys()
assert plugin['tourbook/tourbook.php'].count(b'1.3.81')==2 and b'Stable tag: 1.3.81' in plugin['tourbook/readme.txt']
for fn,d in [('candidate',current),('plugin',plugin),('baseline',baseline)]:
    print(fn,len(d),'files, SHA256 of per-file manifest',digest(manifest(d).encode()))
    Path('logs/'+fn+'.sha256').write_text(manifest(d))
assert current['STYLE_GUIDE.md']==baseline['STYLE_GUIDE.md']
assert all(current[k]==v for k,v in baseline.items() if 'vendor/' in k or 'fonts/' in k or k.endswith('tokens.css'))
print('Style guide identical',digest(current['STYLE_GUIDE.md']),'tokens, vendor assets and bundled fonts identical')
for name,w in [('','packing-v11'),('debrief/','debrief-v37'),('gels/','gel-lab-v8'),('voice-notes/','race-notes-v7'),('apps/','apps-hub-v5')]:
    assert ('const CACHE = "'+w+'"').encode() in current[name+'sw.js']
    assert b'e.waitUntil(network' in current[name+'sw.js']
    print(name+'sw.js',w)
assert b'APP_VER="debrief-v37"' in current['debrief/app.js']
subprocess.run(['python3','run/tourbook-wp/tools/minify-css.py','run/tourbook-wp/tourbook/assets/tourbook.css','tmp/regenerated.css'],check=True)
assert Path('tmp/regenerated.css').read_bytes()==plugin['tourbook/assets/tourbook.min.css']
print('CSS regenerated and compared exactly')
php=js=inline=pages=0
for k,v in current.items():
    if k.endswith('.php'):
        subprocess.run(['php','-n','-l','run/'+k],check=True,stdout=subprocess.DEVNULL)
        php+=1
    elif k.endswith('.js'):
        subprocess.run(['node','--check','run/'+k],check=True);js+=1
    elif k.endswith('index.html'):
        pages+=1
        for m in re.finditer(r'<script(?:\s[^>]*)?>(.*?)</script>',v.decode(),re.S):
            if m[1].strip():subprocess.run(['node','--check','-'],input=m[1],text=True,check=True);inline+=1
        assert b'Content-Security-Policy' in v
        assert re.findall(rb'<meta [^>]*Content-Security-Policy[^>]+>',v)==re.findall(rb'<meta [^>]*Content-Security-Policy[^>]+>',baseline[k])
print('Clean syntax',php,'PHP',js,'JS',inline,'inline JS across',pages,'HTML entry pages. Existing CSP meta tags unchanged')
summary=[];review=[]
for k,new in sorted(current.items()):
    if baseline.get(k)==new:continue
    old=baseline.get(k,b'')
    if k.endswith(('.wav','.gpx','.min.css','.json')):
        summary.append(('ADD' if not old else 'MOD')+' '+k+' '+str(len(new))+' bytes')
        review.append('File '+k+' (generated or fixture) sha256 '+digest(new)+'\n')
        continue
    diff=list(difflib.unified_diff(old.decode().splitlines(True),new.decode().splitlines(True),'a/'+k if old else '/dev/null','b/'+k))
    summary.append(('ADD' if not old else 'MOD')+' '+k+' +'+str(sum(x.startswith('+') for x in diff)-1)+' -'+str(sum(x.startswith('-') for x in diff)-1))
    review+=diff
print(len(summary),'changed or added files',len(current)-len(baseline),'new, none removed')
Path('logs/diff-files.txt').write_text('\n'.join(summary)+'\n')
Path('logs/review.diff').write_text(''.join(review))
for f in ['wp-exits','web-exits','ui-exits']:
    assert all(x.split()[1]=='0' and (len(x.split())<4 or x.split()[3]=='0') for x in Path('logs/'+f+'.txt').read_text().splitlines())
assert Path('logs/before-restore.log').read_bytes()==Path('logs/after-restore.log').read_bytes()
assert Path('logs/upgrade-before.log').read_text().splitlines()[1:]==Path('logs/upgrade-after.log').read_text().splitlines()[1:]
assert len(re.findall('^Pattern .* true$',Path('logs/integration.log').read_text(),re.M))==8
assert '0 failed' in Path('logs/seo.log').read_text()
assert 'PASS v36 to v37' in Path('logs/worker-upgrade.log').read_text()
assert 'PASS verified' in Path('logs/exif.log').read_text()
assert 'actual 1' in Path('logs/negative.log').read_text()
assert sum(1 for f in current if f.endswith('.wav'))==1
assert not [k for k in current if k.endswith(('.sqlite','.env','.sql','.log','wp-config.php','.zip'))]
print('All run exit ledgers, restored installation, fixture parity, media checks and upgrade snapshots verified')
counts={k:len(re.findall('^PASS ',Path('logs/'+k+'.log').read_text(),re.M)) for k in ['schema','browser','browser-extra','stabilization','gallery','seo','worker-upgrade']}
counts.update({s.split()[0]:int(s.split()[2]) for s in Path('logs/wp-exits.txt').read_text().splitlines() if not s.startswith('seo-')})
print('PASS lines in specified suites',sum(counts.values()),counts)
