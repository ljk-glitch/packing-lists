from pathlib import Path
for name in ('wp','fx','fx-sec','fx-sec2','wptools'):
    place=Path('/tmp')/name
    ours=Path('wordpress') if name=='wp' else Path('fixtures')/name
    if place.is_symlink() and place.resolve()==ours.resolve():place.unlink()
Path('tmp/login').unlink(missing_ok=True)
