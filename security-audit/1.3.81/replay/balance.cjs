require('./launch.cjs');
const {chromium}=require('playwright');
(async()=>{const b=await chromium.launch(), c=await b.newContext({viewport:{width:1440,height:930}});try{
await c.route('**/*',r=>r.request().url().startsWith('http://localhost:8080/')?r.continue():r.abort());
const p=await c.newPage();
for(const page of ['june-traverse','granite-traverse','legacy-traverse']){
 await p.goto('http://localhost:8080/tours/'+page+'/');await p.evaluate(()=>document.fonts.ready);
 console.log(page,JSON.stringify(await p.evaluate(()=>{
 const luminance=rgb=>rgb.reduce((a,c,i)=>a+[.2126,.7152,.0722][i]*(c/255<=.04045?c/255/12.92:((c/255+.055)/1.055)**2.4),0);
 const cv=document.createElement('canvas'),ctx=cv.getContext('2d',{willReadFrequently:true});
 const data={};for(const sel of ['.tb-date','.tb-stats span','.tb-strip dt','.tb-facts dt','.tb-report p:not(.tb-date)','.tb-rep p:not(.tb-date)']){
 let el=document.querySelector(sel);if(!el)continue;const style=getComputedStyle(el),par=[];for(let t=el;t;t=t.parentElement)par.unshift(getComputedStyle(t).backgroundColor);for(const col of ['white',...par]){ctx.fillStyle=col;ctx.fillRect(0,0,1,1)}
 const rgb=()=>Array.from(ctx.getImageData(0,0,1,1).data).slice(0,3),bg=rgb();ctx.fillStyle=style.color;ctx.fillRect(0,0,1,1);const fg=rgb();
 data[sel]=[style.fontSize,style.color,bg,fg,+((luminance(bg)+.05)/(luminance(fg)+.05)).toFixed(2)]}
 return {contrast:data,headings:[...document.querySelectorAll('h1')].map(e=>[e.innerText,e.offsetHeight]),images:[...document.querySelectorAll('main img')].slice(0,4).map(x=>[x.alt,x.loading,x.hasAttribute('srcset')]),paragraph:getComputedStyle(document.querySelector('.tb-report p:not(.tb-date),.tb-rep p:not(.tb-date),.elementor-widget-text-editor p')||document.body).fontFamily};
 })));
 if(page==='june-traverse'){const a=p.locator('.tb-gal a,.tb-photos a').first();if(await a.count()){await a.focus();await p.keyboard.press('Enter');await p.waitForTimeout(600);console.log('Enter on gallery',p.url().split('/').pop(),await p.locator('.tb-lb-box').count())}}
}
}finally{await b.close()}})().catch(console.error)
