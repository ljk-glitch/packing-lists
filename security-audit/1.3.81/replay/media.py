import json,hashlib,subprocess
from pathlib import Path
from urllib.parse import urlparse
import urllib.request
src=Path('logs/integration.log').read_text().splitlines()
photo=json.loads(next(x.split('media ')[1] for x in src if x.startswith('Synthetic draft media')))
assert photo['parentStatus']=='draft'
track,h=Path('logs/pre-upload.log').read_text().splitlines()[-1].split()
http=urllib.request.build_opener(urllib.request.ProxyHandler({}))
for link in [photo['file'],track]:
    u=urlparse(link)
    assert u.netloc=='localhost:8080' and u.path.startswith('/wp-content/uploads/') and '..' not in u.path
    file=Path('wordpress'+u.path)
    expected=file.read_bytes()
    with http.open(urllib.request.Request(link,method="HEAD")) as response:
        print('HEAD',u.path,response.status,response.headers.get('Content-Type'))
    with http.open(link) as response:
        raw=response.read()
        assert raw==expected and response.status==200
        if link==track:assert hashlib.sha256(raw).hexdigest()==h
        print('GET anonymous match',response.status,len(raw),hashlib.sha256(raw).hexdigest())
