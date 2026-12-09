#!/usr/bin/env python3
"""Conservative CSS minifier: drops comments and extra white space. Run before zipping:
python3 tools/minify-css.py tourbook/assets/tourbook.css tourbook/assets/tourbook.min.css"""
import re, sys
s = open(sys.argv[1], encoding='utf-8').read()
s = re.sub(r'/\*.*?\*/', '', s, flags=re.S)
s = re.sub(r'\s+', ' ', s)
s = re.sub(r' ?([{};,]) ?', r'\1', s)
s = s.replace(';}', '}').strip()
open(sys.argv[2], 'w', encoding='utf-8').write(s + '\n')
print(len(s), 'bytes')
