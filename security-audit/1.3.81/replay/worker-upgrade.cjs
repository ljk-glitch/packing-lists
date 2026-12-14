require('./launch.cjs');
const {chromium}=require('playwright'),assert=require('node:assert/strict'),fs=require('node:fs'),path=require('node:path'),http=require('node:http');
let tree='baseline-src',b;
const server=http.createServer((req,res)=>{
  const u=new URL(req.url,'http://localhost');
  const name=u.pathname+(u.pathname.endsWith('/')?'index.html':'');
  const root=path.resolve(tree),file=path.resolve(root,'.'+name);
  if(!file.startsWith(root+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404);return res.end()}
  res.setHeader('Cache-Control','no-cache');
  res.setHeader('Content-Type',file.endsWith('js')?'application/javascript':file.endsWith('json')?'application/json':'text/html');
  res.end(fs.readFileSync(file));
});
(async()=>{
  await new Promise(r=>server.listen(0,'127.0.0.1',r));
  const url='http://127.0.0.1:'+server.address().port+'/debrief/';
  b=await chromium.launch();const c=await b.newContext();
  await c.route('**/*',r=>r.request().url().startsWith(new URL(url).origin+'/')?r.continue():r.abort());
  const p=await c.newPage();p.setDefaultTimeout(12000);
  await p.goto(url);await p.evaluate(async()=>{
    await navigator.serviceWorker.register('sw.js');await navigator.serviceWorker.ready;
    await caches.open('packing-v10');
  });
  await p.reload();
  assert.equal(await p.evaluate(()=>APP_VER),'debrief-v36');
  await p.click('[data-tab=new]');await p.fill('[name=name]','Before upgrade');await p.fill('[name=date]','2026-05-01');
  await p.click('button[type=submit]');
  const current=()=>p.evaluate(()=>JSON.parse(localStorage.getItem('avy.tours.v1')));
  const first=await current();assert.equal(first[0].name,'Before upgrade');
  tree='run';
  await p.evaluate(async()=>{
    const reg=await navigator.serviceWorker.ready;
    const done=new Promise((resolve,reject)=>{
      const timeout=setTimeout(()=>reject(new Error("Update did not take control")),12000);
      navigator.serviceWorker.addEventListener("controllerchange",()=>{
        const active=navigator.serviceWorker.controller;
        const check=()=>{if(active.state==="activated"){clearTimeout(timeout);resolve()}};
        active.addEventListener("statechange",check);check();
      },{once:true});
    });
    await reg.update();await done;
  });
  await p.waitForFunction(async()=>{const k=await caches.keys();return k.includes("debrief-v37")&&!k.includes("debrief-v36")});
  assert(await p.evaluate(async()=> (await caches.keys()).includes('packing-v10')));
  await p.reload();assert.equal(await p.evaluate(()=>APP_VER),'debrief-v37');assert.deepEqual(await current(),first);
  console.log("Upgraded online",await p.evaluate(async()=>[APP_VER,await caches.keys(),(await (await caches.open("debrief-v37")).keys()).map(r=>new URL(r.url).pathname)]));
  await c.setOffline(true);
  p.on("requestfailed",request=>console.log("Failed",request.url(),request.failure()));
  p.on("domcontentloaded",()=>console.log("DOM loaded offline"));
  await p.reload();assert.deepEqual(await current(),first);
  assert.equal(await p.evaluate(()=>APP_VER),'debrief-v37');
  console.log('PASS v36 to v37 in-place update retains exact tour and unrelated cache. Online and offline restarts agree.');
  await c.close();
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(b)await b.close();server.close()});
