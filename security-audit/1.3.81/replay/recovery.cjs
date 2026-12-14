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
 const collect=async(p,sel)=>{const next=p.waitForEvent('download');await p.locator(sel).evaluate(e=>e.click());return JSON.parse(fs.readFileSync(await(await next).path(),'utf8'))};
 let p=await start('/voice-notes/');p.on('console',m=>{if(m.type()==='error')console.log('Race console',m.text().slice(0,160))});
 await p.evaluate(async bytes=>{await put('races',{id:'r1',name:'Run',date:'2026-06-03'});await put('notes',{id:'n1',text:'Track',raceId:'r1',phase:'before',created:123});await put('audio',{id:'n1',blob:new Blob([new Uint8Array(bytes)],{type:'audio/wav'})});await load()},[...fs.readFileSync('silent.wav')]);
 const race=await collect(p,'#expAll');log('Race audio backup',{races:race.races.length,notes:race.notes.length,audio:race.audio.length});await close(p);
 p=await start('/voice-notes/');p.on('console',m=>{if(m.type()==='error')console.log('Race console',m.text().replace(/base64,[a-zA-Z0-9+\/=]+/g,'base64,[omitted]').slice(0,250))});await upload(p,'#impFile',race);await sleep(390);
 log('Race restore',await p.evaluate(async()=>({races:(await all('races')).length,notes:(await all('notes')).length,audio:(await all('audio')).length,bytes:await (await all('audio'))[0]?.blob.text(),toast:document.querySelector('#toast').textContent})));await p.screenshot({path:'shots/race-restore.png'});await close(p);
 p=await start('/gels/');await p.setInputFiles('#gpxFile','gap.gpx');await sleep(280);
 log('Gel GPX',await p.evaluate(()=>({km:race().track.total,finish:race().stations.at(-1).km})));
 const gel=await collect(p,'#expBtn');await close(p);
 p=await start('/gels/');await upload(p,'#impFile',gel);await sleep(220);await p.reload();log('Gel restored',await p.evaluate(d=>({races:JSON.stringify(d.races)===JSON.stringify(S.races),recipes:JSON.stringify(d.recipes)===JSON.stringify(S.recipes),ingredients:JSON.stringify(d.ingredients)===JSON.stringify(S.ing)}),gel));
 const idx=gel.recipes.findIndex(r=>r.id.startsWith('gel'));gel.recipes[idx].name='Old saved recipe';
 await close(p);p=await start('/gels/',{'gel.recipes':JSON.stringify(gel.recipes),'gel.cur':JSON.stringify(gel.recipes[idx])});
 log('Gel migration',await p.evaluate(i=>({name:S.recipes[i].name,cur:S.cur.name,stored:JSON.parse(localStorage['gel.recipes'])[i].name}),idx));
 await p.evaluate(()=>{let i=0;for(const size of [200000,10000,500])try{while(i<300)localStorage.setItem('pad'+i++,'x'.repeat(size))}catch{}});gel.recipes[idx].notes='test'.repeat(10000);await upload(p,'#impFile',gel);await sleep(400);
 log('Gel quota',await p.evaluate(i=>({live:S.recipes[i].name,stored:JSON.parse(localStorage['gel.recipes'])[i].name,toast:document.querySelector('#toast').textContent}),idx));await close(p);
 p=await start('/');const pk=await p.evaluate(()=>JSON.parse(exportText()));pk.trip.partner='Test';pk.data.activities[0].name='Custom tour';await close(p);p=await start('/');await p.evaluate(()=>go({v:'io'}));await upload(p,'#fileIn',pk);await sleep(400);await p.reload();log('Packing restore',await p.evaluate(()=>({act:JSON.parse(localStorage["pk.data"]).activities[0].name,partner:JSON.parse(localStorage["pk.trip"]||"{}").partner})));await close(p);
 const g=new FakeGitHub(),r=one('restore'),tombs={[r.id]:Date.now()-2000};
 g.setFile('debrief.json',JSON.stringify({app:'debrief',data:{[k]:[],'avy.tombs.v1':tombs},t:{}}));
 p=await start('/debrief/',{},g);await p.evaluate(([r,cfg])=>{importText(JSON.stringify([r]));localStorage.setItem('sync.cfg',cfg)},[r,cfg]);log('Backup import before sync',await snap(p));await p.evaluate(()=>Sync.now()).catch(()=>{});await sleep(950);log('Backup import after sync with remote tombstone',await snap(p));await close(p);
 p=await start('/debrief/',{[k]:JSON.stringify([one('active')]),'debrief.hist.v1':JSON.stringify([{reason:'replaced',at:Date.now(),rec:{...one('active'),updated:99,name:'older'}}])});
 log('Replacing active record with history',await p.evaluate(()=>{restoreCopy(0);return {active:JSON.parse(localStorage[KEY])[0].name,kept:history().map(h=>h.rec.name)}}));await close(p);
 const oldStage={...one('solo'),kind:'run',nolio:'wk_first',dist:'10',gain:'1100',dur:'2:00',trk:{v:1,t0:1,p:'????????'}};
 p=await start('/debrief/',{[k]:JSON.stringify([oldStage])});
 const conversion=await p.evaluate(async()=>{
   localStorage.setItem('nolio.key','dummy');const daily={id:'wk_second',date_start:'2026-05-03',name:'Stage two',sport:'spt_kNYHjuEzDJRiYCX',duration:{value:3600},distance:{value:12},elevation_gain:{value:1200}};
   window.fetch=async url=>{const path=new URL(url,location.href).pathname;let data={data:[daily]};if(path.endsWith('wk_second/'))data=daily;else if(path.includes('competitions'))data={has_more:true,data:Array.from({length:100},(_,i)=>({...daily,id:'cmp_'+i,date_start:'2026-12-01'}))};return new Response(JSON.stringify(data),{status:200})};
   go('form','solo');const before=S.nolioIds(F);await pickNolio();await new Promise(r=>setTimeout(r,100));
   NB.from='2026-05-01';NB.to='2026-05-31';await nbLoad(true);const raceResult={races:NB.races.length,more:NB.more,err:NB.err};
   NB.multi=true;nbToggle('wk_second');await nbBuild();return {before,after:S.nolioIds(F),dist:F.dist,oldTrack:!!F.trk,raceResult};
 });log('Editing solo, add second workout via stage builder',conversion);await close(p);
 const d=S.cleanTour({...one('sum'),stages:[{nolio:'a',gain:'11000'},{nolio:'b',gain:'10500'}],gain:'21500'});log('JS gain',d.tour.gain);
 const now=Date.now();log('Old remote file vs newer local',S.mergeTours([{...one('X'),name:'latest',updated:now}],[one('X')],{},{},now).tours[0].name);
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(b)await b.close();server.close()});
