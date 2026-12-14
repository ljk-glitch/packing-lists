require('./launch.cjs');
const fs=require('fs'),{chromium}=require('playwright');let b,p;
const base='http://localhost:8080',sleep=ms=>new Promise(r=>setTimeout(r,ms));
const report=(label,x)=>console.log(label,JSON.stringify(x));
const getId=key=>fs.readFileSync('tmp/'+key,'utf8').trim();
async function login(){
 await p.goto(base+'/wp-login.php');await p.evaluate(({user,password})=>{const form=document.getElementById('loginform');form.elements.log.value=user;form.elements.pwd.value=password;form.submit()},{user:'fixture',password:getId('login')});await p.waitForURL('**/wp-admin/**',{timeout:12000});await sleep(650);
 console.log('login path',new URL(p.url()).pathname);
}
const measurements=()=>{
 const get=el=>{if(!el)return;let s=getComputedStyle(el),r=el.getBoundingClientRect();return [s.fontFamily.split(',')[0],s.fontSize,s.fontWeight,s.lineHeight,s.letterSpacing,s.color,s.textTransform,Math.round(r.width),Math.round(r.height),Math.round(r.y)]};
 let body=[...document.querySelectorAll('p')].find(x=>x.innerText.includes('We followed')||x.innerText.includes('Original legacy'));
 return {width:innerWidth,overflow:document.documentElement.scrollWidth-innerWidth,lang:document.documentElement.lang,h1:document.querySelectorAll('h1').length,main:document.querySelectorAll('main').length,day:get(document.querySelector('.tb-date')),h2:get(document.querySelector('h2.wp-block-heading')),story:get(body),map:get(document.querySelector('.tb-map')),pics:document.querySelectorAll('.tb-gal img,.tb-mosaic img,.tb-photos img').length,footer:document.querySelector('footer,#footer,[role=contentinfo]')?.innerText.slice(0,86),assets:performance.getEntriesByType('resource').filter(r=>r.name.startsWith(location.origin)).length}
};
(async()=>{
 b=await chromium.launch();const c=await b.newContext({viewport:{width:1440,height:990}});p=await c.newPage();p.setDefaultTimeout(14000);p.on('pageerror',e=>console.log('pageerror',e.message.slice(0,130)));
 await c.route('**/*',r=>r.request().url().startsWith(base+'/')?r.continue():r.abort());
 const mode=process.argv[2];
 if(mode==='front'||mode==='builder'||mode==='old'){
  const name=mode==='front'?'june-traverse':mode==='builder'?'granite-traverse':'legacy-traverse';
  for(const [width,height] of [[1440,990],[390,844]]){
   await p.setViewportSize({width,height});const res=await p.goto(base+'/tours/'+name+'/');await p.evaluate(()=>document.fonts.ready);await sleep(650);
   report(mode+' '+res.status(),await p.evaluate(measurements));
   await p.screenshot({path:'shots/'+mode+'-'+width+'.png',fullPage:true});
   if(width===1440&&await p.locator('.tb-gal img,.tb-mosaic img,.tb-photos img').count()){
    const img=p.locator('.tb-gal img,.tb-mosaic img,.tb-photos img').first();report('image',await img.evaluate(e=>[e.alt,e.tabIndex,e.parentNode.tagName,e.parentNode.tabIndex]));await img.click();
    report('lightbox',await p.evaluate(()=>({name:document.querySelector('.tb-lb-box')?.getAttribute('aria-label'),focus:document.activeElement.tagName,inside:!!document.activeElement.closest('.tb-lb-box'),open:!!document.querySelector('.tb-lb-box')})));
    await p.keyboard.press('Tab');report('tab stays inside',await p.evaluate(()=>!!document.activeElement.closest('.tb-lb-box')));await p.keyboard.press('Escape');report('closed',!await p.locator('.tb-lb-box').count());
   }
  }
 }else{
  await login();const elementor=mode.startsWith('el');const id=getId(elementor?(mode==='elold'?'old':'builder'):'blocks');
  await p.goto(base+'/wp-admin/post.php?post='+id+'&action='+(elementor?'elementor':'edit'),{waitUntil:'domcontentloaded',timeout:45000});
  await sleep(elementor?10000:4500);
  for(const label of ['Get started','Close','Dismiss','Got it','Skip']){let l=p.getByRole('button',{name:label,exact:true}).first();if(await l.isVisible())await l.click({timeout:1200}).catch(()=>{})}
  await sleep(700);
  report(mode+' top',await p.evaluate(()=>document.body.innerText.slice(0,490)));
  if(!elementor){
   report('editor',await p.evaluate(()=>{const st=wp.data.select('core/block-editor');return {sizes:st.getSettings()?.fontSizes,blocks:st.getBlocks().map(x=>[x.name,x.isValid,x.innerBlocks.map(y=>[y.name,y.isValid])])}}));
  }
  for(const f of p.frames()){if(!f.url().includes('localhost')&&!f.url().includes('blob:')&&!f.url().includes('about:'))continue;
    if(await f.locator('p.tb-date').count() || (await f.locator('body').innerText().catch(()=>'')).includes('Original legacy')){
     report('frame '+f.name(),await f.evaluate(measurements));
     if(!elementor){await f.locator('p.tb-date').first().click({timeout:2000}).catch(()=>{});await sleep(500);report('controls',await p.evaluate(()=>document.body.innerText.slice(-630)))}
    }
  }
  const f=p.frames().find(f=>f.name()==='elementor-preview-iframe');
  await f.getByText('Original legacy narrative.',{exact:false}).first().dblclick({timeout:4000});await sleep(1600);
  report('controls',await p.evaluate(()=>[...document.querySelectorAll('textarea,iframe')].map(e=>[e.id,e.name]).slice(-13)));
  report('editor preview',await f.evaluate(()=>[...document.querySelectorAll('[contenteditable=true]')].slice(0,4).map(e=>e.className)));
  const editor=p.frames().find(q=>q.name().includes('editor')&&q.name().includes('ifr'));
  if(editor){await editor.locator('body').click();await p.keyboard.press('Meta+ArrowDown');await p.keyboard.type(' Local edit verified.');}
  else if(await f.locator('[contenteditable=true]').count()){await p.keyboard.press('Meta+ArrowDown');await p.keyboard.type(' Local edit verified.');}
  await sleep(950);await p.screenshot({path:'shots/legacy-edit.png'});
  const save=p.getByRole('button',{name:'Publish',exact:true}).first();
  if(await save.isVisible()&&await save.isEnabled()){await save.click();await sleep(3300);console.log('Publish clicked on local synthetic post');}
  await p.goto(base+'/tours/legacy-traverse/');report('After edit',await p.evaluate(()=>({old:document.body.innerText.includes('Original legacy narrative'),added:document.body.innerText.includes('Local edit verified'),stats:document.querySelectorAll('.tb-stats').length,map:document.querySelectorAll('.tb-map').length})));
 }
})().catch(async e=>{console.log(e.message.slice(0,420));if(p)await p.screenshot({path:'tmp/failed.png'}).catch(()=>{});process.exitCode=1}).finally(async()=>{if(b)await b.close()});
