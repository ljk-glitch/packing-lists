const { chromium } = require('playwright'); const fs = require('fs');
const css = fs.readFileSync('/home/user/packing-lists/tourbook-wp/tourbook/assets/tourbook.css', 'utf8');
const html = `<!doctype html><style>${css}
.elementor-element-abc{font-family:"News Cycle";font-size:21px;font-weight:700;text-align:center}
@media(max-width:767px){.elementor-element-abc{font-size:16px}}</style>
<body class="single-tour" style="margin:0"><div style="width:688px"><div class="elementor-element elementor-element-abc elementor-widget elementor-widget-text-editor tb-intro"><div class="elementor-widget-container"><p>one or two lines about the day</p></div></div></div></body>`;
// Pizzo Lucendro's intro measured by Loris (Safari inspector): 30.45 px, 700, 53.29 px line, News Cycle, 58 % opacity, 1 em margin. 1.3.92 design widget = class tb-intro + Typography News Cycle 21 px 700.
let fails = 0; const ok = (n, c, x = '') => { console.log((c ? 'PASS ' : 'FAIL ') + n + (c ? '' : '  -> ' + x)); if (!c) fails++; };
(async () => { const b = await chromium.launch(); const p = await b.newPage({ viewport: { width: 1000, height: 800 } }); await p.setContent(html);
const r = await p.evaluate(() => { const c = getComputedStyle(document.querySelector('p')); return { fam: c.fontFamily, w: c.fontWeight, fs: c.fontSize, lh: c.lineHeight, col: c.color, mt: c.marginTop, ta: c.textAlign }; });
ok('desktop: font size 30.45 px, News Cycle, 700, centred', r.fs === '30.45px' && /News Cycle/.test(r.fam) && r.w === '700' && r.ta === 'center', JSON.stringify(r));
ok('desktop: line height 53.29 px (1.75 x size) and 1 em margin like Lucendro', Math.abs(parseFloat(r.lh) - 53.29) < 0.05 && r.mt === '30.45px', JSON.stringify(r));
ok('desktop: colour is the text colour at 58 % opacity (muted grey)', /\/ 0\.58\)$/.test(r.col), r.col);
await b.close(); process.exit(fails ? 1 : 0); })();
