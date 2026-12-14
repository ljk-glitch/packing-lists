require('./launch.cjs');
const fs=require('fs'),http=require('http'),{chromium}=require('playwright'),{FakeGitHub}=require('./run/tests/fakegithub.js'),S=require('./run/debrief/schema.js');
const server=http.createServer((q,r)=>{let n=new URL(q.url,'http://localhost').pathname;if(n.endsWith('/'))n+='index.html';if(n.includes('..')||!fs.existsSync('./run'+n)){r.writeHead(404);return r.end()}
 r.setHeader('Content-Type',({js:'text/javascript',html:'text/html',png:'image/png',json:'application/json',webmanifest:'application/manifest+json'})[n.split('.').pop()]||'text/plain');if(badAsset && n==='/debrief/app.js'){r.writeHead(503);return r.end('/* service unavailable */')}r.end(fs.readFileSync('./run'+n))});
const k='avy.tours.v1',one=id=>S.cleanTour({id,name:'Ridge '+id,date:'2026-02-01',created:100,updated:101,story:'Journal '+id}).tour;
const cfg=JSON.stringify({repo:'dummy/app-data',token:'dummy'}),log=(a,x)=>console.log(a,JSON.stringify(x));
const sleep=ms=>new Promise(r=>setTimeout(r,ms));let badAsset=false,base,b;
async function start(path='/debrief/',seed={},gh=null,setup=null,width=390){
 const c=await b.newContext({viewport:{width,height:844}});if(gh)await gh.attach(c);if(setup)await setup(c);
 await c.addInitScript(s=>{if(!sessionStorage.init){for(const [k,v] of Object.entries(s))localStorage.setItem(k,v);sessionStorage.init='1'}},seed);
 const p=await c.newPage();p.setDefaultTimeout(9000);p.on('dialog',d=>d.accept());p.on('pageerror',e=>console.log('pageerror',e.message.slice(0,100)));
 await p.goto(base+path);await sleep(320);return p;
}
const close=p=>p.context().close();
const snap=async p=>p.evaluate(()=>({saved:JSON.parse(localStorage['avy.tours.v1']||'[]').map(x=>x.id),hist:JSON.parse(localStorage['debrief.hist.v1']||'[]').map(x=>x.rec.id),warning:document.body.innerText.includes('NOT saved'),chip:document.querySelector('#syncChip')?.textContent}));
(async()=>{
 await new Promise(r=>server.listen(0,'127.0.0.1',r));base='http://127.0.0.1:'+server.address().port;b=await chromium.launch();
 let p=await start('/debrief/',{[k]:JSON.stringify([one('A')])});
 const t=await p.evaluate(()=>{const r={id:'mixed',name:'Ridge',created:123,updated:123,stages:[{date:'2026-05-01',sport:'spt_B41yRYTUXKNmWr8',dist:'80',gain:'600',dur:'3:00',nolio:'wk1'},{date:'2026-05-03',sport:'spt_kNYHjuEzDJRiYCX',dist:'10',gain:'500',dur:'1:00',nolio:'wk2'}]};return S.cleanTour(applyStages(r)).tour});
 log("Mixed",t);fs.writeFileSync('mixed.json',JSON.stringify(t));log('All supplementary',await p.evaluate(t=>{t.stages.forEach(s=>s.sup=1);applyStages(t);return {dist:t.dist,gain:t.gain,dur:t.dur,routed:primaryStages(t).length}},t));
 const backup=await p.evaluate(t=>{importText(JSON.stringify([t]));localStorage.setItem('nolio.key','dummytoken');return payload()},t);await close(p);
 p=await start();await p.evaluate(s=>{importText(s);importText(s)},backup);await p.reload();await sleep(200);
 log('Restore into clean browser, repeat & reload',{...await snap(p),same:await p.evaluate(s=>JSON.stringify(JSON.parse(payload()).tours)===JSON.stringify(JSON.parse(s).tours),backup),hasKey:backup.includes("dummytoken")});
 await close(p);
 p=await start('/debrief/',{[k]:JSON.stringify([one('kept')])});
 const fill=()=>{let i=0;for(let size of [200000,10000,500]){try{while(i<300)localStorage.setItem('pad'+(i++),'a'.repeat(size))}catch{}}return i};
 let n=await p.evaluate(fill);await p.evaluate(t=>importText(JSON.stringify([t])),{...one('extra'),story:'z'.repeat(40000)});
 log('Real storage quota after import',{writes:n,...await snap(p),ui:await p.locator('body').innerText().then(s=>s.slice(-150))});await p.screenshot({path:'shots/import-quota.png'});await p.reload();log('Real storage after reload',await snap(p));await close(p);
 p=await start('/debrief/',{'debrief.hist.v1':JSON.stringify([{reason:'deleted',at:Date.now(),rec:{...one('restore'),story:'h'.repeat(30000)}}])});
 await p.evaluate(fill);await p.evaluate(()=>restoreCopy(0));log('Restore history under quota',await snap(p));await p.reload();log('History after reload',await snap(p));await close(p);
 const malformed='['+' '.repeat(450000)+JSON.stringify(one('end'))+',';
 p=await start('/debrief/',{[k]:malformed});log('Unreadable local',{inputLength:malformed.length,...await p.evaluate(()=>({liveLength:localStorage[KEY].length,liveEnd:localStorage[KEY].includes("Ridge end"),rescue:localStorage[REJECT]?.length,containsEnd:localStorage[REJECT]?.includes('Ridge end'),saysSaved:document.body.innerText.includes('set aside')}))});await close(p);
 const gh=new FakeGitHub();gh.setFile('debrief.json',JSON.stringify({app:'debrief',data:{[k]:[one('remote')]},t:{}}));
 let resume,hit,held=false;const gate=new Promise(r=>resume=r),pause=new Promise(r=>hit=r);
 p=await start('/debrief/',{[k]:JSON.stringify([one('local')]),'sync.cfg':cfg},gh,async c=>c.route('https://api.github.com/**',async r=>{if(!held&&r.request().method()==='PUT'){held=true;hit();await gate}await r.fallback()}));
 await Promise.race([pause,sleep(3500)]);if(!held)throw Error('no PUT');
 await p.click('[data-tab=new]');await p.fill('input[name=name]','Late local record');await p.fill('input[name=date]','2026-05-06');await p.click('button[type=submit]');
 log('Sync during delayed PUT, confirmed local save',await snap(p));
 const nav=p.waitForEvent('load',{timeout:4200}).catch(()=>{});resume();await nav;await sleep(1100);
 log('After PUT and reload',{...await snap(p),cloud:gh.json('debrief.json').data[k].map(x=>x.id)});await p.screenshot({path:'shots/after-sync.png'});await close(p);
 const g2=new FakeGitHub();p=await start('/voice-notes/',{},g2);log('Race Notes stores',await p.evaluate(async()=>{const db=await new Promise(r=>{const q=indexedDB.open('race-notes');q.onsuccess=()=>r(q.result)});return Array.from(db.objectStoreNames)}));
 const ids=async()=>p.evaluate(async()=>{const db=await new Promise(r=>{const q=indexedDB.open('race-notes');q.onsuccess=()=>r(q.result)});return Promise.all(['races','notes','audio'].map(s=>new Promise(r=>{let req=db.transaction(s).objectStore(s).getAllKeys();req.onsuccess=()=>r(req.result)})))});
 await p.evaluate(async cfg=>{const db=await new Promise(r=>{const q=indexedDB.open('race-notes');q.onsuccess=()=>r(q.result)});await new Promise(r=>{const tx=db.transaction(['races','notes','audio'],'readwrite');tx.objectStore('races').put({id:'r1',name:'Trial'});tx.objectStore('notes').put({id:'n1',text:'Test',created:1,raceId:'r1'});tx.objectStore('audio').put({id:'n1',blob:new Blob(['offline'])});tx.oncomplete=r});localStorage.setItem('sync.cfg',cfg);await Sync.now()},cfg);
 log('Race initial sync',{device:await ids(),cloud:Object.keys(g2.json('race-notes.json')?.idb||{})});g2.setFile('race-notes.json',JSON.stringify({app:'race-notes',data:{},t:{}}));
 await p.evaluate(()=>Sync.now()).catch(()=>{});await sleep(900);log('Race after incomplete cloud file',{device:await ids(),error:await p.evaluate(()=>JSON.parse(localStorage['sync.st.race-notes']).err||'none')});await close(p);
 p=await start();await p.evaluate(()=>navigator.serviceWorker.register("sw.js").then(()=>navigator.serviceWorker.ready).then(()=>true));await p.reload();badAsset=true;await p.reload();await sleep(450);badAsset=false;
 log('SW after 503',await p.evaluate(async()=>({app:typeof payload,cached:(await (await caches.open('debrief-v37')).match('app.js'))?.status})));await p.context().setOffline(true);await p.reload();log('SW offline after 503',await p.evaluate(()=>({app:typeof payload,body:document.body.innerText.slice(0,86)})));await close(p);
 for(const path of ['/','/gels/','/voice-notes/','/apps/','/sync/','/debrief/']){
  p=await start(path);const m=()=>p.evaluate(()=>({title:document.title,overflow:document.documentElement.scrollWidth-innerWidth,chars:document.body.innerText.length,unlabelled:[...document.querySelectorAll('button')].filter(x=>!(x.innerText||x.getAttribute('aria-label')||x.title)).length}));const phone=await m();await p.screenshot({path:'shots/'+(path.split('/')[1]||'packing')+'-phone.png'});await p.setViewportSize({width:1366,height:900});await sleep(170);const desktop=await m();await p.screenshot({path:'shots/'+(path.split('/')[1]||'packing')+'-desktop.png'});let offline='no own worker';if(path!='/sync/'){await p.evaluate(()=>navigator.serviceWorker.register("sw.js").then(()=>navigator.serviceWorker.ready).then(()=>true));await p.context().setOffline(true);await p.reload();await sleep(160);offline=await m()}log('Layout '+path,{phone,desktop,offline});await close(p);
 }
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(b)await b.close();server.close()});
