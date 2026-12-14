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
 const upload=(p,el,obj)=>p.setInputFiles(el,{name:'recovery.json',mimeType:'application/json',buffer:Buffer.from(JSON.stringify(obj))});

 let pNext=await start('/',{'pk.data':'{"activities":[{"name":"Prior checklist"}],'});
 log('Invalid packing JSON startup',await pNext.evaluate(()=>({resaved:!!localStorage['pk.data'],stillHasPrior:localStorage['pk.data'].includes('Prior checklist'),unchanged:localStorage["pk.data"].endsWith(",")})));await close(pNext);
 const oldStage={...one('solo'),kind:'run',nolio:'wk_first',dist:'10',gain:'1100',dur:'2:00',trk:{v:1,t0:1,p:'????????'}};
 p=await start('/debrief/',{[k]:JSON.stringify([oldStage])});
 const conversion=await p.evaluate(async()=>{
   localStorage.setItem('nolio.key','dummy');const daily={id:'wk_second',date_start:'2026-05-03',name:'Stage two',sport:'spt_kNYHjuEzDJRiYCX',duration:{value:3600},distance:{value:12},elevation_gain:{value:1200}};
   window.fetch=async url=>{const path=new URL(url,location.href).pathname;let data={data:[daily]};if(path.endsWith('wk_second/'))data=daily;else if(path.includes('competitions'))data={has_more:true,data:Array.from({length:100},(_,i)=>({...daily,id:'cmp_'+i,date_start:'2026-12-01'}))};return new Response(JSON.stringify(data),{status:200})};
   go('form','solo');const before=S.nolioIds(F);await pickNolio();await new Promise(r=>setTimeout(r,100));
   NB.from='2026-05-01';NB.to='2026-05-31';await nbLoad(true);const raceResult={races:NB.races.length,more:NB.more,err:NB.err,notice:document.querySelector("#nbList").innerText.includes("Competition results may be incomplete")};
   NB.multi=true;nbToggle('wk_second');await nbBuild();return {before,after:S.nolioIds(F),dist:F.dist,originalNowOnStage:F.stages[0].trk,raceResult};
 });log('Editing solo, add second workout via stage builder',conversion);await p.click('button[type=submit]');await sleep(200);await p.reload();await sleep(180);
 log('Stage builder after submit and reload',await p.evaluate(()=>{const t=JSON.parse(localStorage['avy.tours.v1'])[0];return {id:t.id,used:S.nolioIds(t),dist:t.dist,stageTrack:t.stages[0].trk,history:history().length}}));await close(p);
 const d=S.cleanTour({...one('sum'),stages:[{nolio:'a',gain:'11000'},{nolio:'b',gain:'10500'}],gain:'21500'});log('JS gain',d.tour.gain);
 const now=Date.now();log('Old remote file vs newer local',S.mergeTours([{...one('X'),name:'latest',updated:now}],[one('X')],{},{},now).tours[0].name);
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(b)await b.close();server.close()});
