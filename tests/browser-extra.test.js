// Extra security regression checks (Chromium, mobile viewport). Synthetic data, dummy credentials, mocked GitHub and Nolio.
// Run: node tests/browser-extra.test.js     Artifacts (screenshots + trace of failures) go to tests/artifacts/
const http=require("http"),fs=require("fs"),path=require("path"),{execFileSync}=require("child_process");
const {chromium,devices}=require("playwright"); const {FakeGitHub}=require("./fakegithub.js");
const ROOT=path.resolve(__dirname,".."), ART=path.join(__dirname,"artifacts"); fs.mkdirSync(ART,{recursive:true});
const MIME={".html":"text/html",".js":"text/javascript",".json":"application/json"};
let fails=0; const ok=(n,c,x)=>{console.log((c?"PASS ":"FAIL ")+n+(c||x===undefined?"":"  → "+x)); if(!c) fails++;};
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const server=http.createServer((q,r)=>{let p=decodeURIComponent(new URL(q.url,"http://x").pathname);if(p.endsWith("/"))p+="index.html";const f=path.join(ROOT,p);if(!f.startsWith(ROOT)||!fs.existsSync(f)||fs.statSync(f).isDirectory()){r.writeHead(404);return r.end()}r.writeHead(200,{"content-type":MIME[path.extname(f)]||"application/octet-stream"});r.end(fs.readFileSync(f))});
const DUMMY_NOLIO="nolio_sk_DUMMY_TEST_KEY_0000", DUMMY_PAT="github_pat_DUMMY_TEST_TOKEN_0000";
let base,browser;
async function device(gh,{seed={},cfg=true,nolio=null}={}){
  const ctx=await browser.newContext({...devices["iPhone 13"],defaultBrowserName:undefined}); await ctx.tracing.start({screenshots:true,snapshots:true});
  if(gh) await gh.attach(ctx);
  const s={...seed}; if(cfg) s["sync.cfg"]=JSON.stringify({repo:"dummy/app-data",token:DUMMY_PAT});
  await ctx.addInitScript(s=>{if(!localStorage.getItem("__seeded")){for(const k in s)localStorage.setItem(k,s[k]);localStorage.setItem("__seeded","1")}},s);
  if(nolio) await nolio(ctx);
  const page=await ctx.newPage(), errs=[], logs=[]; page.on("pageerror",e=>errs.push(String(e))); page.on("console",m=>{logs.push(m.text());if(m.type()==="error")errs.push(m.text())}); page.on("dialog",d=>d.accept());
  await page.goto(base+"/debrief/"); await sleep(400); return {ctx,page,errs,logs};
}
async function done(d,name,failedBefore){ if(fails>failedBefore){ await d.page.screenshot({path:path.join(ART,name+".png")}).catch(()=>{}); await d.ctx.tracing.stop({path:path.join(ART,name+"-trace.zip")}); fs.writeFileSync(path.join(ART,name+"-errors.txt"),d.errs.join("\n")); } else await d.ctx.tracing.stop(); await d.ctx.close(); }
const tour=o=>Object.assign({id:"t1",name:"Synthetic tour",date:"2026-01-10",created:1000,updated:1000},o);
(async()=>{
  await new Promise(r=>server.listen(0,"127.0.0.1",r)); base="http://127.0.0.1:"+server.address().port; browser=await chromium.launch();

  /* A. Tour create / edit / delete / persistence / export / import on a phone viewport */
  { const f0=fails; const d=await device(null,{cfg:false});
    await d.page.click('[data-tab=new]'); await d.page.fill('input[name=name]','Synthetic <b>Piz</b> Test'); await d.page.fill('input[name=date]','2026-02-03');
    await d.page.click('.chip[data-v="3"]'); await d.page.fill('textarea[name=story]','free text <img src=x onerror=window.__x=1>'); await d.page.click('button[type=submit]'); await sleep(300);
    let t=JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tours.v1")));
    ok("Mobile UI: tour created and saved with a safe id", t.length===1&&/^[A-Za-z0-9_-]+$/.test(t[0].id)&&t[0].danger===3||t[0].group==="3");
    await d.page.reload(); await sleep(300); ok("Mobile UI: survives reload", (await d.page.textContent("#app")).includes("Synthetic"));
    await d.page.click('[data-tab=tours]'); await d.page.locator(".tour").first().click(); await d.page.click('[data-act=form]'); await d.page.fill('input[name=name]','Edited name'); await d.page.click('button[type=submit]'); await sleep(250);
    ok("Mobile UI: edit saved", JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tours.v1")))[0].name==="Edited name");
    const payload=await d.page.evaluate(()=>payload()); ok("Export: valid, tours only", JSON.parse(payload).app==="tour-debrief"&&!/token|nolio\.key|sync\.cfg/i.test(payload));
    await d.page.click('[data-tab=data]'); const imp=JSON.stringify({app:"tour-debrief",version:1,tours:[tour({id:"imp1",name:"Imported"})]}); await d.page.fill('#pasteBox',imp); await d.page.click('[data-act=importPaste]'); await sleep(250);
    ok("Import: valid backup merged", JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tours.v1"))).length===2);
    await d.page.click('[data-tab=tours]'); await d.page.locator(".tour").first().click(); await d.page.click('[data-act=delTour]'); await sleep(250);
    ok("Delete: removed, tombstone recorded, copy kept for restore", JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tours.v1"))).length===1&&Object.keys(JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tombs.v1"))||"{}")).length===1&&JSON.parse(await d.page.evaluate(()=>localStorage.getItem("debrief.hist.v1")||"[]")).length===1);
    ok("Mobile UI: no horizontal overflow, no script errors", await d.page.evaluate(()=>document.documentElement.scrollWidth<=window.innerWidth+1)&&d.errs.filter(e=>!/Failed to load resource/.test(e)).length===0, d.errs.join("|"));
    await d.page.screenshot({path:path.join(ART,"mobile-tours.png")}); await done(d,"A-mobile",f0); }

  /* B. Sync failures: expired token, revoked access, rate limit, conflict */
  for(const [label,status,expect] of [["expired token",401,/not accepted/i],["revoked / no access",403,/no write access/i],["rate limited",429,/failed \(429\)/],["server error",500,/failed \(500\)/]]){
    const f0=fails; const gh=new FakeGitHub(); gh.setFile("debrief.json",JSON.stringify({app:"debrief",data:{},t:{}}));
    const d=await device(gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"keep1"})])}}); await sleep(1500);
    gh.failNext("PUT","debrief.json",status,20); gh.failNext("GET","contents/debrief.json",status,0);
    await d.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"new1",name:"n",created:5,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    await d.page.evaluate(()=>Sync.now()).catch(()=>{}); await sleep(1500);
    const st=JSON.parse(await d.page.evaluate(()=>localStorage.getItem("sync.st.debrief")||"{}"));
    ok(`Sync failure (${label}): a clear error is recorded, nothing lost locally`, expect.test(st.err||"")&&JSON.parse(await d.page.evaluate(()=>localStorage.getItem("avy.tours.v1"))).length===2&&!!(st.dirty&&st.dirty["avy.tours.v1"]), JSON.stringify(st));
    ok(`Sync failure (${label}): error shown in the app (no silent failure)`, /Sync problem/.test(await d.page.evaluate(()=>document.getElementById("syncChip")?.textContent||"")), await d.page.evaluate(()=>document.getElementById("syncChip")?.textContent));
    ok(`Sync failure (${label}): error text contains no credentials`, !(st.err||"").includes(DUMMY_PAT));
    gh.fail=[]; await d.page.evaluate(()=>Sync.now()).catch(()=>{}); await sleep(2500);
    ok(`Sync failure (${label}): recovers on the next run without losing records`, (gh.json("debrief.json").data["avy.tours.v1"]||[]).length===2, JSON.stringify(gh.json("debrief.json").data));
    await done(d,"B-"+status,f0); }

  /* B2. Local write fails while applying a synced change: no false "synced", dirty marks kept, recovers */
  { const f0=fails; const gh=new FakeGitHub(); const seed={"avy.tours.v1":JSON.stringify([tour({id:"mine1"})])};
    const mkdev=async()=>{ const d=await device(gh,{seed}); await d.ctx.addInitScript(()=>{const o=Storage.prototype.setItem; Storage.prototype.setItem=function(k,v){ if(window.__failKey&&k===window.__failKey) throw new DOMException("quota","QuotaExceededError"); return o.call(this,k,v); }}); return d; };
    const A=await mkdev(); await A.page.goto(base+"/debrief/"); await sleep(1500);
    const B=await device(gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"mine1"})])}}); await sleep(1500);
    await B.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"fromB",name:"from B",created:5,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))}); await B.page.evaluate(()=>Sync.now()).catch(()=>{}); await sleep(1500);
    await A.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"fromA",name:"from A",created:6,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t)); window.__failKey="avy.tours.v1";});
    await A.page.evaluate(()=>Sync.now()).catch(()=>{}); await sleep(1500);
    const st=JSON.parse(await A.page.evaluate(()=>localStorage.getItem("sync.st.debrief")||"{}"));
    ok("Local apply failure: not reported as synced, error recorded", !!st.err&&/Sync problem/.test(await A.page.evaluate(()=>document.getElementById("syncChip")?.textContent||"")), JSON.stringify(st));
    ok("Local apply failure: dirty marks kept so nothing is forgotten", !!(st.dirty&&st.dirty["avy.tours.v1"]), JSON.stringify(st));
    await A.page.evaluate(()=>{window.__failKey=null}); await A.page.evaluate(()=>Sync.now()).catch(()=>{}); await sleep(2500);
    const ids=JSON.parse(await A.page.evaluate(()=>localStorage.getItem("avy.tours.v1"))).map(t=>t.id).sort().join();
    ok("Local apply failure: next run merges everything, nothing lost", ids==="fromA,fromB,mine1"&&(gh.json("debrief.json").data["avy.tours.v1"]||[]).length===3, ids);
    await done(A,"B2-apply",f0); await B.ctx.close(); }

  /* C. Browser storage quota exhausted */
  { const f0=fails; const d=await device(null,{cfg:false});
    await d.page.evaluate(()=>{ const o=Storage.prototype.setItem; Storage.prototype.setItem=function(k,v){ if(k==="avy.tours.v1") throw new DOMException("quota","QuotaExceededError"); return o.call(this,k,v); }; });
    await d.page.click('[data-tab=new]'); await d.page.fill('input[name=name]','Quota tour'); await d.page.click('button[type=submit]'); await sleep(300);
    const txt=await d.page.evaluate(()=>document.getElementById("toast").textContent);
    ok("Storage quota: the user is told the change was NOT saved", /NOT saved|full or blocked/i.test(txt), txt);
    await d.page.click('[data-tab=tours]'); await sleep(200); ok("Storage quota: warning bar stays on the Tours tab", /NOT saved/.test(await d.page.textContent("#app"))); await done(d,"C-quota",f0); }

  /* D. Hostile Nolio API response + hostile FIT + oversized FIT (Nolio mocked) */
  { const f0=fails; const bigFit=Buffer.alloc(31*1024*1024,1);
    const hostile={data:[{id:"w1",name:"<img src=x onerror=window.__x=1>",sport:"spt_FtGBUhCPwm4igvW",date_start:"2026-01-05",start_city:"\"><svg onload=window.__x=2>",distance:{value:12},elevation_gain:{value:900}},
      {id:"w2'),window.__x=3;//",name:"id breakout",sport:"spt_FtGBUhCPwm4igvW",date_start:"2026-01-06",elevation_gain:{value:700}},{id:"__proto__",sport:"spt_FtGBUhCPwm4igvW"},{id:"w3",name:"huge numbers",sport:"spt_FtGBUhCPwm4igvW",date_start:"2026-01-07",distance:{value:"<b>"},elevation_gain:{value:1e99}}]};
    const d=await device(null,{cfg:false,seed:{"nolio.key":DUMMY_NOLIO},nolio:async ctx=>{
      await ctx.route("https://www.nolio.io/**",r=>{const u=r.request().url(); const h={"access-control-allow-origin":"*","access-control-allow-headers":"*","content-type":"application/json"};
        if(r.request().method()==="OPTIONS") return r.fulfill({status:204,headers:h}); if(/real\/competitions\/$/.test(new URL(r.request().url()).pathname)) return r.fulfill({status:200,headers:h,body:JSON.stringify({data:[],has_more:false})});
        if(/real\/trainings\/w1\//.test(u)) return r.fulfill({status:200,headers:h,body:JSON.stringify({id:"w1",name:"x",sport:"spt_FtGBUhCPwm4igvW",date_start:"2026-01-05",file_url:"https://files.example.invalid/big.fit"})});
        r.fulfill({status:200,headers:h,body:JSON.stringify(hostile)}); });
      await ctx.route("https://files.example.invalid/**",r=>r.fulfill({status:200,headers:{"access-control-allow-origin":"*","content-length":String(bigFit.length)},body:bigFit})); }});
    await d.page.evaluate(()=>checkNolio(true)).catch(()=>{}); await sleep(2500); await d.page.click('[data-tab=tours]'); await sleep(300);
    ok("Nolio hostile response: nothing executed", await d.page.evaluate(()=>window.__x)===undefined);
    const bad=await d.page.evaluate(()=>({inline:document.querySelectorAll("[onclick],[onerror],[onload]").length,args:[...document.querySelectorAll("[data-arg]")].map(e=>e.dataset.arg).filter(a=>a&&!/^[A-Za-z0-9_-]{1,40}$/.test(a)||a==="__proto__")}));
    ok("Nolio hostile response: workouts with unsafe ids are not offered; no inline handlers", bad.inline===0&&bad.args.length===0, JSON.stringify(bad));
    await d.page.evaluate(()=>{ window.__r=null; nolioPatch("w1").then(p=>window.__r=JSON.stringify({trkErr:p.trkErr,trk:!!p.trk}),e=>window.__r=e.message); }); await sleep(2500);
    ok("Oversized FIT (31 MB) refused (not parsed), tour still created without a track, no crash", /"trkErr":1/.test(await d.page.evaluate(()=>String(window.__r)))&&/"trk":false/.test(await d.page.evaluate(()=>String(window.__r))), await d.page.evaluate(()=>String(window.__r)));
    ok("Credentials: Nolio key not in any console message", !d.logs.join("\n").includes(DUMMY_NOLIO)); await done(d,"D-nolio",f0); }

  /* F. Historical Nolio browser (Nolio mocked, synthetic data): three targeted checks */
  { const f0=fails; const reqs=[]; const SKI="spt_FtGBUhCPwm4igvW", RUN="spt_kNYHjuEzDJRiYCX";
    const mk=(i,date,sport,km,gain)=>({id:"w"+i,name:"Tour "+i,sport,date_start:date,distance:{value:km},elevation_gain:{value:gain}});
    const page1=Array.from({length:99},(_,i)=>mk(i,"2026-08-20",SKI,10,900)).concat([mk(99,"2026-08-19",RUN,6,80)]);
    const page2=[mk(100,"2026-07-05",RUN,42,2100),mk(101,"2026-06-02",SKI,9,800)];
    const list=()=>reqs.filter(q=>/real\/trainings\/\?/.test(q)).map(q=>new URL("http://x"+q).searchParams);
    const d=await device(null,{cfg:false,seed:{"nolio.key":DUMMY_NOLIO},nolio:async ctx=>{
      await ctx.route("https://www.nolio.io/**",r=>{const u=new URL(r.request().url()); const h={"access-control-allow-origin":"*","access-control-allow-headers":"*","content-type":"application/json"};
        if(r.request().method()==="OPTIONS") return r.fulfill({status:204,headers:h}); if(/real\/competitions\/$/.test(new URL(r.request().url()).pathname)) return r.fulfill({status:200,headers:h,body:JSON.stringify({data:[],has_more:false})});
        reqs.push(u.pathname+u.search); const m=u.pathname.match(/real\/trainings\/(w\d+)\/$/);
        if(m) return r.fulfill({status:200,headers:h,body:JSON.stringify([...page1,...page2].find(x=>x.id===m[1]))});
        r.fulfill({status:200,headers:h,body:JSON.stringify(u.searchParams.get("starting_after")?{data:page2,has_more:false}:{data:page1,has_more:true})}); }); }});
    await sleep(1200);
    const a=list(), from=a[0]&&a[0].get("date_from");
    ok("Nolio browser 1/3: automatic suggestions still check the last 30 days, one request, no end date", a.length===1&&!a[0].has("date_to")&&!a[0].has("starting_after")&&Math.abs((Date.now()-new Date(from+"T12:00:00"))/864e5-30)<2, JSON.stringify(reqs));
    reqs.length=0; await d.page.click('[data-tab=new]'); await d.page.click('[data-act=pickNolio]'); await sleep(600);
    await d.page.selectOption("#nbRange",{label:"Summer 2026"}); await sleep(600);
    while(await d.page.$("[data-act=nbMore]")){ await d.page.click("[data-act=nbMore]"); await sleep(500); }
    const ids=await d.page.$$eval("#nbList [data-act=fillNolio]",e=>e.map(x=>x.dataset.arg)), L=list().filter(q=>q.get("date_from")==="2026-06-01");
    ok("Nolio browser 2/3: season range + cursor paging return every activity once", L.length===2&&L[0].get("date_to")==="2026-09-30"&&L[1].get("starting_after")==="w99"&&ids.length===102&&new Set(ids).size===102, `${L.length} requests, ${ids.length} rows, ${new Set(ids).size} unique`);
    await d.page.selectOption("#nbType","run"); await sleep(300);
    const runIds=await d.page.$$eval("#nbList [data-act=fillNolio]",e=>e.map(x=>x.dataset.arg));
    ok("Nolio browser: Run filter lists runs/races logged with Nolio's real Running sport id", runIds.length===2&&runIds.includes("w99")&&runIds.includes("w100"), JSON.stringify(runIds));
    await d.page.selectOption("#nbType","all"); await sleep(300);
    reqs.length=0; await d.page.click('[data-act=fillNolio][data-arg=w99]'); await sleep(1000);
    const F1=await d.page.evaluate(()=>({date:F.date,nolio:F.nolio,n:JSON.parse(localStorage.getItem("avy.tours.v1")||"[]").length}));
    await d.page.click('button[type=submit]'); await sleep(400);
    const saved=await d.page.evaluate(()=>JSON.parse(localStorage.getItem("avy.tours.v1")||"[]"));
    ok("Nolio browser 3/3: selecting an older activity keeps its date, fills the draft only, saves via the normal form", F1.date==="2026-08-19"&&F1.nolio==="w99"&&F1.n===0&&saved.length===1&&saved[0].nolio==="w99"&&saved[0].date==="2026-08-19"&&reqs.filter(q=>/w\d+\/$/.test(q)).length===1, JSON.stringify({F1,saved:saved.map(t=>[t.date,t.nolio])}));
    await done(d,"F-browser",f0); }

  /* G. Multi-day adventure: several Nolio activities become stages of one debrief (Nolio mocked, synthetic data) */
  { const f0=fails; const SKI="spt_FtGBUhCPwm4igvW", HIKE="spt_H5vx5Of2XbeazSo";
    const acts=[{id:"s1",name:"Day 1",sport:HIKE,date_start:"2026-07-01",distance:{value:20},elevation_gain:{value:1500},duration:{value:18600}},
      {id:"s2",name:"Day 2",sport:HIKE,date_start:"2026-07-02",distance:{value:15.5},elevation_gain:{value:900},duration:{value:12000}},
      {id:"s4",name:"Day 4",sport:HIKE,date_start:"2026-07-04",distance:{value:10},elevation_gain:{value:600},duration:{value:7200}}];
    const d=await device(null,{cfg:false,seed:{"nolio.key":DUMMY_NOLIO,"avy.tours.v1":JSON.stringify([{id:"old1",name:"Earlier",date:"2026-06-01",created:1,updated:1,nolio:"s4"}])},nolio:async ctx=>{
      await ctx.route("https://www.nolio.io/**",r=>{const u=new URL(r.request().url()); const h={"access-control-allow-origin":"*","access-control-allow-headers":"*","content-type":"application/json"};
        if(r.request().method()==="OPTIONS") return r.fulfill({status:204,headers:h}); if(/real\/competitions\/$/.test(new URL(r.request().url()).pathname)) return r.fulfill({status:200,headers:h,body:JSON.stringify({data:[],has_more:false})});
        const m=u.pathname.match(/real\/trainings\/(s\d+)\/$/); if(m) return r.fulfill({status:200,headers:h,body:JSON.stringify(acts.find(x=>x.id===m[1]))});
        r.fulfill({status:200,headers:h,body:JSON.stringify({data:acts,has_more:false})}); }); }});
    await sleep(800); await d.page.click('[data-tab=new]'); await d.page.click('[data-act=pickNolio]'); await sleep(500);
    await d.page.selectOption("#nbRange",{label:"Summer 2026"}); await sleep(500);
    await d.page.check("#nbMulti"); await sleep(200);
    const rows=await d.page.$$eval("#nbList [data-act=nbToggle]",e=>e.map(x=>[x.dataset.arg,x.disabled]));
    ok("Multi-day: an activity already used by another debrief cannot be picked again", rows.some(r=>r[0]==="s4")===false||rows.find(r=>r[0]==="s4")[1]===true, JSON.stringify(rows));
    await d.page.click("[data-act=nbToggle][data-arg=s2]"); await d.page.click("[data-act=nbToggle][data-arg=s1]"); await d.page.click("[data-act=nbBuild]"); await sleep(1200);
    const F1=await d.page.evaluate(()=>({n:F.stages.length,order:F.stages.map(s=>s.nolio),dist:F.dist,gain:F.gain,dur:F.dur,date:F.date,end:F.dateEnd,nolio:F.nolio}));
    ok("Multi-day: stages sorted by date, totals summed, derived dates", F1.n===2&&F1.order.join()==="s1,s2"&&F1.dist==="35.5"&&F1.gain==="2400"&&F1.dur==="8:30"&&F1.date==="2026-07-01"&&F1.end==="2026-07-02"&&F1.nolio==="", JSON.stringify(F1));
    await d.page.click('[data-act=stageMove][data-arg="0:1"]'); await sleep(200);
    ok("Multi-day: stages can be reordered and removed; totals follow", (await d.page.evaluate(()=>F.stages.map(s=>s.nolio).join()))==="s2,s1");
    await d.page.click('[data-act=stageSup][data-arg="1"]'); await sleep(200);
    const SP=await d.page.evaluate(()=>({sup:F.stages[1].sup,dist:F.dist,gain:F.gain,card:document.body.innerText.includes("Supplementary")}));
    ok("Multi-day: marking a stage supplementary removes it from the headline totals and lists it separately", SP.sup===1&&SP.dist==="15.5"&&SP.gain==="900"&&SP.card, JSON.stringify(SP));
    await d.page.click('[data-act=stageSup][data-arg="1"]'); await sleep(200);
    ok("Multi-day: switching it back to primary restores the totals", (await d.page.evaluate(()=>F.stages[1].sup===undefined&&F.dist))==="35.5");
    await d.page.click('[data-act=stageDrop][data-arg="1"]'); await sleep(200);
    ok("Multi-day: removing a stage updates the totals", (await d.page.evaluate(()=>F.stages.length+":"+F.dist+":"+(F.dateEnd||"")))==="1:15.5:");
    await d.page.fill('input[name=name]',"Synthetic traverse");
    await d.page.click('button[type=submit]'); await sleep(400);
    const saved=await d.page.evaluate(()=>JSON.parse(localStorage.getItem("avy.tours.v1")||"[]").find(t=>t.id!=="old1"));
    ok("Multi-day: saved tour keeps the stage with its Nolio id and sport", saved&&saved.stages.length===1&&saved.stages[0].nolio==="s2"&&saved.stages[0].sport===HIKE&&!saved.nolio, JSON.stringify(saved&&saved.stages));
    await done(d,"G-multiday",f0); }

  /* H. Races (Nolio "competitions", a separate collection from workouts) show up in the historical browser (Nolio mocked) */
  { const f0=fails; const reqs=[]; const RUN="spt_YprHS7jgV5vdsz0";
    const race={id:"cmp_race1",name:"Synthetic Alps 50k",sport:RUN,date_start:"2026-09-18",distance:{value:53.8},elevation_gain:{value:2656},duration:{value:18589}};
    const trn={id:"trn_1",name:"Running",sport:"spt_kNYHjuEzDJRiYCX",date_start:"2026-09-18",distance:{value:1.2},elevation_gain:{value:10}};
    const d=await device(null,{cfg:false,seed:{"nolio.key":DUMMY_NOLIO},nolio:async ctx=>{
      await ctx.route("https://www.nolio.io/**",r=>{const u=new URL(r.request().url()); const h={"access-control-allow-origin":"*","access-control-allow-headers":"*","content-type":"application/json"};
        if(r.request().method()==="OPTIONS") return r.fulfill({status:204,headers:h});
        reqs.push(u.pathname); if(/real\/competitions\/$/.test(u.pathname)&&/start_city/.test(u.searchParams.get("fields")||"")) return r.fulfill({status:400,headers:h,body:JSON.stringify({error:{code:"validation_error",fields:{fields:["unknown fields: start_city"]}}})}); // like the real Nolio API (checked 2026-12-14): competitions have no start_city const one=u.pathname.match(/real\/(competitions|trainings)\/([\w-]+)\/$/);
        const one=u.pathname.match(/real\/(competitions|trainings)\/([\w-]+)\/$/);
        if(one) return r.fulfill({status:200,headers:h,body:JSON.stringify(one[2]===race.id?race:trn)});
        r.fulfill({status:200,headers:h,body:JSON.stringify({data:/competitions/.test(u.pathname)?[race]:[trn],has_more:false})}); }); }});
    await sleep(800); await d.page.click('[data-tab=new]'); await d.page.click('[data-act=pickNolio]'); await sleep(500);
    await d.page.selectOption("#nbRange",{label:"Summer 2026"}); await sleep(600);
    const rows=await d.page.$$eval("#nbList [data-act=fillNolio]",e=>e.map(x=>[x.dataset.arg,x.innerText]));
    ok("Races: a Nolio competition is listed next to the workouts, labelled Race", rows.length===2&&rows.some(r=>r[0]==="cmp_race1"&&/Race/.test(r[1])&&/Synthetic Alps 50k/.test(r[1])), JSON.stringify(rows));
    await d.page.selectOption("#nbType","race"); await sleep(300);
    ok("Races: the type filter 'Race' shows only the race", JSON.stringify(await d.page.$$eval("#nbList [data-act=fillNolio]",e=>e.map(x=>x.dataset.arg)))==='["cmp_race1"]');
    reqs.length=0; await d.page.click('[data-act=fillNolio][data-arg=cmp_race1]'); await sleep(1000);
    const F1=await d.page.evaluate(()=>({nolio:F.nolio,date:F.date,name:F.name,gain:F.gain,dur:F.dur,kind:F.kind}));
    ok("Races: picking it fills the debrief from the competition endpoint (name, date, numbers)", reqs.some(q=>/real\/competitions\/cmp_race1\/$/.test(q))&&F1.nolio==="cmp_race1"&&F1.date==="2026-09-18"&&F1.name==="Synthetic Alps 50k"&&F1.gain==="2656"&&F1.dur==="5:10"&&F1.kind==="run", JSON.stringify({F1,reqs}));
    await done(d,"H-races",f0); }

  /* E. Photos: PNG and JPEG with GPS, corrupted file, ExifTool on the results */
  { const f0=fails; const fx="/tmp/fx-sec2"; fs.mkdirSync(fx,{recursive:true});
    execFileSync("python3",["-c",`
from PIL import Image
im=Image.new("RGB",(320,240),(90,140,200)); ex=im.getexif(); ex[0x010f]="DummyMake"; ex[0x0112]=1
g=ex.get_ifd(0x8825); g[1]="N"; g[2]=(46.0,30.0,0.0); g[3]="E"; g[4]=(9.0,48.0,0.0)
im.save("${fx}/in.png",exif=ex); im.save("${fx}/in.jpg",exif=ex)
open("${fx}/corrupt.jpg","wb").write(b"\\xff\\xd8\\xff\\xe0garbage-not-a-jpeg")
`]);
    for(const n of ["in.png","in.jpg"]){ const b=execFileSync("exiftool",["-a","-G1","-s","-GPS*","-Make",fx+"/"+n]).toString(); ok(`Image fixture ${n} really has GPS/camera data (ExifTool)`, /GPSLatitude/.test(b)&&/DummyMake/.test(b), b); }
    const d=await device(null,{cfg:false});
    for(const n of ["in.png","in.jpg"]){
      const out=await d.page.evaluate(async b64=>{const bin=atob(b64),u=new Uint8Array(bin.length);for(let i=0;i<bin.length;i++)u[i]=bin.charCodeAt(i);const e=await Photos._t.encode(new File([u],"x",{type:"image/png"}));return {ext:e.ext,main:Array.from(new Uint8Array(await e.blob.arrayBuffer()))}},fs.readFileSync(fx+"/"+n).toString("base64"));
      fs.writeFileSync(fx+"/out-"+n+"."+out.ext,Buffer.from(out.main));
      const j=JSON.parse(execFileSync("exiftool",["-a","-G1","-s","-j",fx+"/out-"+n+"."+out.ext]).toString())[0];
      const meta=Object.keys(j).filter(k=>!/^(SourceFile|ExifTool|System|File|Composite|ICC[-_]|RIFF|JFIF|VP8)/.test(k));
      ok(`Photo ${n}: re-drawn output has no GPS/EXIF/XMP/IPTC (ExifTool)`, meta.length===0&&!/GPS/.test(JSON.stringify(j)), meta.join(","));
      ok(`Photo ${n}: original bytes are not what gets stored`, out.main.length>0&&!Buffer.from(out.main).includes(Buffer.from("DummyMake")));
    }
    const bad=await d.page.evaluate(async b64=>{const bin=atob(b64),u=new Uint8Array(bin.length);for(let i=0;i<bin.length;i++)u[i]=bin.charCodeAt(i);try{await Photos._t.encode(new File([u],"c.jpg",{type:"image/jpeg"}));return "accepted"}catch(e){return e.message}},fs.readFileSync(fx+"/corrupt.jpg").toString("base64"));
    ok("Photo: corrupted image rejected with a message", /can't be read/.test(bad), bad); await done(d,"E-photos",f0); }

  /* P. Pass look-up (debrief-v35): road pass preferred, a failed look-up part keeps the stage's earlier passes. swisstopo and OSM stubbed. */
  { const f0=fails; const d=await device(null,{cfg:false,seed:{"avy.tours.v1":JSON.stringify([tour({id:"ride1",kind:"ride",stages:[{nolio:"s1",sport:"spt_B41yRYTUXKNmWr8",date:"2026-07-01",dist:"40",gain:"600",dur:"2:00"},{nolio:"s2",sport:"spt_B41yRYTUXKNmWr8",date:"2026-07-02",dist:"40",gain:"600",dur:"2:00"}]})])}});
    let osmDown=false; const CH=[46.6,8.4], IT=[46.25,10.6]; // tops of the two synthetic stages
    await d.ctx.route(/api3\.geo\.admin\.ch/,r=>{ const u=r.request().url();
      if(/identify/.test(u)) return r.fulfill({json:{results:/offset=0/.test(u)&&/8\.3|8\.4/.test(decodeURIComponent(u))?[{featureId:11,attributes:{objektart:"Pass",name:"Testpass",status:"offiziell"}},{featureId:12,attributes:{objektart:"Strassenpass",name:"Testpass",status:"offiziell"}},{featureId:13,attributes:{objektart:"Ortschaft",name:"Village",status:"offiziell"}}]:[]}});
      if(/swissnames3d\/11/.test(u)) return r.fulfill({json:{feature:{geometry:{type:"Point",coordinates:[CH[1]+0.0019,CH[0]]}}}}); // saddle ~145 m off the road
      if(/swissnames3d\/12/.test(u)) return r.fulfill({json:{feature:{geometry:{type:"Point",coordinates:[CH[1],CH[0]]}}}});
      if(/height/.test(u)) return r.fulfill({json:{height:2224}});
      return r.fulfill({json:{}}); });
    await d.ctx.route(/interpreter/,r=>osmDown?r.fulfill({status:504,body:"busy"}):r.fulfill({json:{elements:[{type:"node",id:7,lat:IT[0],lon:IT[1],tags:{name:"Passo Test",ele:"1883",mountain_pass:"yes"}},{type:"node",id:8,lat:CH[0]+0.0005,lon:CH[1]+0.0005,tags:{name:"Testpass OSM",mountain_pass:"yes"}},{type:"node",id:9,lat:CH[0],lon:CH[1]+0.03,tags:{name:"Passo Border",mountain_pass:"yes"}}]}}));
    await d.page.reload(); await sleep(300);
    const run=()=>d.page.evaluate(async()=>{ const mk=(la,lo)=>{const P=[];for(let i=0;i<=60;i++){const km=i*0.2;P.push([la,lo-0.078+km*0.013,Math.round(1000+600*(1-Math.abs(km-6)/6)),1e9+i*60])}return encTrack(P)};
      const T=tours.find(t=>t.id==="ride1"); T.stages[0].trk=mk(46.6,8.4); T.stages[1].trk=mk(46.25,10.6); await detectPasses("ride1"); const U=tours.find(t=>t.id==="ride1"); return {p:U.passes.map(x=>x.n+"|"+x.lat),n:U.passesNote,st:U.stages.map(s=>(s.passes||[]).map(x=>x.n))}; });
    let r=await run();
    ok("Passes: road point preferred, one entry per pass, Italy from OSM", r.p.length===3&&r.p[0]==="Testpass|46.6"&&r.p.some(x=>x.startsWith("Passo Test")), JSON.stringify(r));
    ok("Passes (v36): OSM asked for Swiss windows too, its copy of a swisstopo pass (within 300 m) dropped", r.st[0].join()==="Testpass,Passo Border", JSON.stringify(r));
    osmDown=true; await d.page.evaluate(()=>_jc.clear()); r=await run(); // a new visit: no cached answers
    ok("Passes: OSM down, the stage keeps its earlier pass and the note says so", r.st[1].includes("Passo Test")&&r.st[0].join()==="Testpass,Passo Border"&&/OSM \d+ ok\/[1-9]/.test(r.n)&&/without an answer/.test(r.n)&&/\*/.test(r.n), JSON.stringify(r));
    await done(d,"P-passes",f0); }

  await browser.close(); server.close(); console.log(fails?"\n"+fails+" FAILED":"\nall passed"); process.exit(fails?1:0);
})().catch(e=>{console.error(e);process.exit(2)});
