// Tour title block (plugin 1.3.82): every tour title is as high as a two-line one. (Colours per activity: clean-title-checks.php.)
// Subtitle (1.3.84) looks like the intro: 20 px (16 px on phones), bold, centred.
// Synthetic markup with the plugin's real CSS in headless Chromium. Run: node tourbook-wp/tests/title.test.js
const { chromium } = require('playwright');
const fs = require('fs');
const css = fs.readFileSync(__dirname + '/../tourbook/assets/tourbook.css', 'utf8');
const t = (cls, b, span) => `<div class="tb-title ${cls}"><svg class="tb-topo" viewBox="0 0 390 140"><polygon points="0,0 10,10 0,10"/></svg><h1 class="tb-el-title"><b>${b}</b>${span ? `<span>${span}</span>` : ''}</h1></div>`;
const html = `<!doctype html><style>${css}</style><body style="margin:0;width:100%">`
  + t('tb-summer', 'Andorra Coronallacs') + t('tb-winter', 'Pizzo Lucendro', '+ Couloirs') + t('tb-summer tb-act-ride', 'Bikepack Joel')
  + `<p class="tb-sub">sub</p>`
  + `<div class="tb-title tb-book-title tb-winter"><svg class="tb-topo" viewBox="0 0 390 140"><polygon points="0,0 10,10 0,10"/></svg><h1 class="tb-el-title"><b>tour book</b></h1></div></body>`;
let fails = 0; const ok = (n, c, x = '') => { console.log((c ? 'PASS ' : 'FAIL ') + n + (c ? '' : '  -> ' + x)); if (!c) fails++; };
(async () => {
  const b = await chromium.launch();
  for (const w of [1000, 390]) {
    const p = await b.newPage({ viewport: { width: w, height: 800 } });
    await p.setContent(html);
    const r = await p.evaluate(() => [...document.querySelectorAll('.tb-title')].map(e => ({ h: Math.round(e.getBoundingClientRect().height * 10) / 10, c: getComputedStyle(e.querySelector('.tb-topo')).stroke })));
    ok(`${w}px: one-line, two-line and ride titles are equally high`, r[0].h === r[1].h && r[1].h === r[2].h, JSON.stringify(r));
    ok(`${w}px: the overview title keeps its own size`, r[3].h < r[1].h, JSON.stringify(r));
    ok(`${w}px: summer and winter colours unchanged`, r[0].c === 'rgb(180, 83, 42)' && r[1].c === 'rgb(47, 93, 158)', r[0].c + ' ' + r[1].c);
    const sub = await p.evaluate(() => { const c = getComputedStyle(document.querySelector('.tb-sub')); return [c.fontSize, c.fontWeight, c.textAlign]; });
    ok(`${w}px: subtitle looks like the intro`, sub[0] === (w > 767 ? '20px' : '16px') && sub[1] === '700' && sub[2] === 'center', JSON.stringify(sub));
    await p.close();
  }
  await b.close(); process.exit(fails ? 1 : 0);
})();
