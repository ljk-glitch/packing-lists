from pathlib import Path
from zipfile import ZipFile,ZipInfo,ZIP_DEFLATED
from hashlib import sha256
import sys
def digest(data):return sha256(data).hexdigest()
def files(folder,prefix=""):
    folder=Path(folder)
    return {prefix+f.relative_to(folder).as_posix():f.read_bytes() for f in sorted(folder.rglob('*')) if f.is_file() and not f.is_symlink() and '.DS_Store' not in f.parts and 'artifacts' not in f.parts}
def pack(target,entries):
    with ZipFile(target,'w') as z:
        for name,data in sorted(entries.items()):
            assert not name.startswith('/') and '..' not in Path(name).parts
            item=ZipInfo(name,(2026,12,14,0,0,0));item.external_attr=0o100644<<16;item.create_system=3
            z.writestr(item,data,compress_type=ZIP_DEFLATED,compresslevel=9)
    with ZipFile(target) as z:
        assert z.testzip() is None and {k:z.read(k) for k in z.namelist()}==entries
    print(Path(target).name,len(entries),digest(Path(target).read_bytes()))
if __name__=='__main__':
    if len(sys.argv)>1:root=Path(sys.argv[1])
    else:root=Path('run')
    pack('tourbook-1.3.81.zip',files(root/'tourbook-wp/tourbook','tourbook/'))
    if '--source' in sys.argv:pack('Tour-Book-1.3.81-source.zip',files(root))
