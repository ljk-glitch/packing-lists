// Synthetic Phase A reproductions. Run from the source root. No live service calls.
"use strict";
const fs=require("node:fs"), http=require("node:http"), path=require("node:path");
const assert=require("node:assert/strict"), {chromium}=require("playwright");
const {FakeGitHub}=require("./fakegithub.js"), schema=require("../debrief/schema.js");
const root=path.resolve(__dirname,".."), cfg=JSON.stringify({repo:"dummy/app-data",token:"dummy"});
const key="avy.tours.v1", hist="debrief.hist.v1", tomb="avy.tombs.v1";
const one=id=>schema.cleanTour({id,name:"Ridge "+id,date:"2026-02-01",created:100,updated:101,story:"Journal "+id}).tour;
const pass=label=>console.log("PASS",label);
let browser,base,unavailable="";
const server=http.createServer((req,res)=>{
  const url=new URL(req.url,"http://localhost");
  const name=url.pathname+(url.pathname.endsWith("/")?"index.html":"");
  if(name===unavailable){res.writeHead(503);return res.end("Unavailable")}
  const file=path.resolve(root,"."+name);
  if(!file.startsWith(root+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){
    res.writeHead(404);return res.end();
  }
  res.setHeader("Content-Type",({html:"text/html",js:"application/javascript",json:"application/json",png:"image/png"})[file.split(".").pop()]||"text/plain");
  res.end(fs.readFileSync(file));
});
async function open(url="/debrief/",seed={},gh,setup){
  const ctx=await browser.newContext({viewport:{width:390,height:844}});
  await ctx.route("**/*",r=>r.request().url().startsWith(base+"/")?r.continue():r.abort());
  if(gh) await gh.attach(ctx);
  if(setup) await setup(ctx);
  await ctx.addInitScript(values=>{
    if(!sessionStorage.seeded){for(const [k,v] of Object.entries(values)) localStorage.setItem(k,v);sessionStorage.seeded="1"}
  },seed);
  const p=await ctx.newPage();p.setDefaultTimeout(9000);
  p.on("dialog",d=>d.accept());
  await p.goto(base+url); return p;
}
const close=p=>p.context().close();
const stored=(p,k)=>p.evaluate(k=>JSON.parse(localStorage.getItem(k)),k);
const sync=async p=>{
  await p.evaluate(()=>Sync.now()).catch(e=>{if(!/context was destroyed|navigation/.test(e.message))throw e});
  await p.waitForLoadState("load");
};
const waitTours=(p,count)=>p.waitForFunction(([k,n])=>JSON.parse(localStorage.getItem(k)||"[]").length===n,[key,count]);
const upload=(p,selector,value)=>p.setInputFiles(selector,{name:"restore.json",mimeType:"application/json",buffer:Buffer.from(JSON.stringify(value))});
async function recovery(){
  const gh=new FakeGitHub();
  gh.setFile("debrief.json",JSON.stringify({app:"debrief",data:{[key]:[one("remote")]},t:{}}));
  let release,held=false;
  const gate=new Promise(r=>release=r);
  const a=await open("/debrief/",{[key]:JSON.stringify([one("local")]),"sync.cfg":cfg},gh,
    c=>c.route("https://api.github.com/**",async r=>{
      if(!held&&r.request().method()==="PUT"){held=true;await gate}await r.fallback();
    }));
  try{
    await a.click("[data-tab=new]");await a.fill("[name=name]","Late tour");await a.fill("[name=date]","2026-05-06");
    assert(held);await a.click("button[type=submit]");
    const late=(await stored(a,key)).find(t=>t.name==="Late tour");assert(late);
    const restarted=a.waitForEvent("load");
    release();await restarted;await waitTours(a,3);
    assert.deepEqual((await stored(a,key)).find(t=>t.id===late.id),late);
    assert.deepEqual(gh.json("debrief.json").data[key].find(t=>t.id===late.id),late);
    pass("A01 delayed PUT and reload retain the exact late save locally and remotely");
  }finally{release();await close(a)}
  // A returning device gets the same remote SHA, but saves while the GET is in flight.
  const slow=new FakeGitHub();
  const q=await open("/debrief/",{[key]:JSON.stringify([one("prior")])},slow);
  await q.evaluate(async cfg=>{localStorage.setItem("sync.cfg",cfg);await Sync.now()},cfg).catch(e=>{
    if(!e.message.includes("context was destroyed"))throw e;
  });
  await q.waitForFunction(()=>!!JSON.parse(localStorage.getItem("sync.st.debrief")||"{}").sha);
  await q.waitForLoadState();
  let resume,signal;
  const waiting=new Promise(r=>signal=r), delayed=new Promise(r=>resume=r);
  await q.route("**/contents/debrief.json*",async r=>{
    if(r.request().method()==="GET"){signal();await delayed}
    await r.fallback();
  });
  try{
    await q.evaluate(()=>{void Sync.now()});
    await Promise.race([waiting,new Promise((_,reject)=>setTimeout(()=>reject(new Error("GET not intercepted")),6000))]);
    await q.click("[data-tab=new]");await q.fill("[name=name]","During GET");await q.click("button[type=submit]");
    const saved=(await stored(q,key)).find(t=>t.name==="During GET");assert(saved);
    resume();await sync(q);
    await q.reload();await waitTours(q,2);
    assert.deepEqual((await stored(q,key)).find(t=>t.id===saved.id),saved);
    assert.deepEqual(slow.json("debrief.json").data[key].find(t=>t.id===saved.id),saved);
    pass("A01 returning device saves through an unchanged-SHA GET");
  }finally{resume();await close(q)}
  for(const mode of ["restore","import","draft"]){
    const rec={...one("large"),story:"z".repeat(40000)};
    const history=[{rec,at:110,reason:"deleted"}];
    const p=await open("/debrief/",{[key]:JSON.stringify([one("kept")]),[hist]:JSON.stringify(history)});
    if(mode==="draft"){
      await p.click("[data-tab=new]");await p.fill("[name=name]","Retain draft");
      await p.fill("[name=date]","2026-05-06");
    }
    const draft=await stored(p,"avy.draft.v1");
    await p.evaluate(()=>{
      let n=0;
      for(const size of [200000,10000,200,2])try{while(n<600)localStorage.setItem("pad"+n++,"x".repeat(size))}catch{}
    });
    if(mode==="restore")await p.evaluate(()=>restoreCopy(0));
    if(mode==="import")await p.evaluate(r=>importText(JSON.stringify([r])),rec);
    if(mode==="draft")await p.click("button[type=submit]");
    assert.match(await p.locator("#toast").textContent(),/NOT saved/);
    await p.reload();assert.deepEqual(await stored(p,key),[one("kept")]);
    assert.deepEqual(await stored(p,hist),history);
    if(mode==="draft"){assert.equal(draft.name,"Retain draft");assert.deepEqual(await stored(p,"avy.draft.v1"),draft)}
    await close(p);pass("A02 quota "+mode+" preserves original, draft and recovery bytes after reload");
  }
  for(const [url,k,raw] of [["/debrief/",key,"["+" ".repeat(450000)+JSON.stringify(one("end"))+","],["/","pk.data",'{"activities":[{"name":"Original"}],']]){
    const g=new FakeGitHub(),p=await open(url,{[k]:raw,"sync.cfg":cfg},g);
    await sync(p);await p.reload();
    assert.equal(await p.evaluate(k=>localStorage.getItem(k),k),raw);assert.equal(g.files("main").length,0);
    await close(p);pass("A04 damaged "+k+" unchanged with sync configured");
  }
  const mixed=JSON.parse(fs.readFileSync(path.join(__dirname,"fixtures","mixed.json")));
  mixed.stages[0].gain="11000";mixed.stages[1].gain="10500";mixed.gain="21500";
  assert.equal(schema.parseBackup(JSON.stringify([mixed])).list[0].gain,"21500");
  assert(schema.needsStageReview({...mixed,gain:"50001"}));
  mixed.stages.forEach(s=>s.sup=1);
  const raw=JSON.stringify([mixed]);
  const old=await open("/debrief/",{[key]:raw});await old.reload();
  assert.equal(await old.evaluate(k=>localStorage.getItem(k),key),raw);
  assert(await old.evaluate(()=>protectedStore));await close(old);
  pass("A12 shared fixture retains high gain. Ambiguous historical records stay byte-identical");
  const badGel=await open("/gels/",{"gel.recipes":"[damaged"});
  await badGel.reload();assert.equal(await badGel.evaluate(()=>localStorage.getItem("gel.recipes")),"[damaged");
  assert.equal(await stored(badGel,"gel.seed"),null);await close(badGel);
  pass("A10 damaged recipe storage pauses seeding and preserves original");
  const g=new FakeGitHub(), p=await open("/voice-notes/",{},g);
  await p.evaluate(async cfg=>{
    await put("races",{id:"r1",name:"Example"});
    await put("notes",{id:"n1",raceId:"r1",text:"Keep me"});
    await put("audio",{id:"n1",blob:new Blob(["keep"])});
    localStorage.setItem("sync.cfg",cfg);await Sync.now();
  },cfg);
  const original=g.json("race-notes.json");
  assert.equal(original.idb.notes[0].text,"Keep me");
  for(const doc of [{app:"race-notes",data:{}},{...original,idb:{...original.idb,notes:[]}},
    {...original,idb:{...original.idb,races:[null]}}, null]){
    const text=JSON.stringify(doc);
    g.setFile("race-notes.json",text);await sync(p);
    assert((await stored(p,"sync.st.race-notes")).err);
    assert.equal(g.file("race-notes.json").toString(),text);
  }
  await p.reload();
  assert.deepEqual(await p.evaluate(async()=>[(await get("races","r1")).name,(await get("notes","n1")).text,await (await get("audio","n1")).blob.text()]),["Example","Keep me","keep"]);
  await close(p);pass("A03 missing, partial, invalid and null cloud documents leave text and audio intact");
  const first=await open("/debrief/",{[key]:JSON.stringify([one("restore")]),"sync.cfg":cfg},gh);
  await waitTours(first,4);
  const second=await open("/debrief/",{"sync.cfg":cfg},gh);await waitTours(second,4);
  await first.evaluate(()=>delTour("restore"));await sync(first);
  await sync(second);await waitTours(second,3);
  assert((await stored(second,hist)).some(e=>e.rec.id==="restore"));
  await second.evaluate(()=>restoreCopy(history().findIndex(e=>e.rec.id==="restore")));
  await sync(second);await sync(first);
  for(const profile of [first,second]){
    await waitTours(profile,4);await profile.waitForTimeout(400);
    await profile.reload();await waitTours(profile,4);
    const rec=(await stored(profile,key)).find(t=>t.id==="restore");
    assert.equal(rec.story,"Journal restore");assert.deepEqual(rec,gh.json("debrief.json").data[key].find(t=>t.id==="restore"));
    assert(!(await stored(profile,tomb)).restore);
    await close(profile);
  }
  pass("A20 deliberate history restore survives cloud deletion and restart in two isolated profiles");
}

async function activities(){
  const trk={v:1,t0:1,p:"????????"};
  const solo={...one("solo"),kind:"run",nolio:"wk_first",dist:"10",gain:"1100",dur:"2:00",trk};
  let p=await open("/debrief/",{[key]:JSON.stringify([solo])});
  const result=await p.evaluate(async()=>{
    localStorage.setItem("nolio.key","dummy");
    const second={id:"wk_second",date_start:"2026-05-03",name:"Stage two",sport:"spt_kNYHjuEzDJRiYCX",
      duration:{value:3600},distance:{value:12},elevation_gain:{value:1200}};
    window.fetch=async url=>{
      const path=new URL(url,location.href).pathname;
      const data=path.endsWith("wk_second/")?second:path.includes("competitions")?
        {data:Array.from({length:100},(_,i)=>({...second,id:"cmp_"+i,date_start:"2026-12-01"})),has_more:true}:{data:[second]};
      return new Response(JSON.stringify(data),{status:200});
    };
    go("form","solo");await pickNolio();
    NB.from="2026-05-01";NB.to="2026-05-31";await nbLoad(true);
    const warning=document.querySelector("#nbList").innerText;
    NB.multi=true;nbToggle("wk_second");await nbBuild();
    stageSup(0);stageSup(1);stageDrop(1);
    const primary=primaryStages(F).map(v=>v.nolio);
    stageSup(0);
    return {warning,primary};
  });
  assert.match(result.warning,/Competition results may be incomplete/);
  pass("A14 competition first-page limit is visible under a historical filter");
  assert.deepEqual(result.primary,["wk_second"]);
  await p.click("button[type=submit]");await p.reload();
  const saved=(await stored(p,key))[0];
  assert.deepEqual(schema.nolioIds(saved),["wk_first","wk_second"]);
  assert.deepEqual(saved.stages[0].trk,trk);assert.equal(saved.dist,"22");assert.equal(saved.dur,"3:00");
  pass("A05 A12 solo track and both workout IDs retained. Last primary cannot be demoted or dropped");
  const mixed=await p.evaluate(()=>{
    const t={stages:[{sport:"spt_B41yRYTUXKNmWr8",dist:"80"},{sport:"spt_kNYHjuEzDJRiYCX",dist:"10"}]};
    const kind=applyStages(t).kind;
    t.stages.forEach(s=>s.sup=1);applyStages(t);
    return [kind,t.dist,primaryStages(t).length];
  });
  assert.deepEqual(mixed,["run","",0]);await close(p);
  pass("A06 A12 mixed uses conservative category and supplementary-only has no route");
  p=await open("/voice-notes/");
  const bytes=Array.from(fs.readFileSync(path.join(__dirname,"fixtures","silence.wav")));
  await p.evaluate(async bytes=>{
    await put("races",{id:"r1",name:"Test"});await put("notes",{id:"n1",text:"Voice",raceId:"r1",phase:"before",created:100});
    await put("audio",{id:"n1",blob:new Blob([new Uint8Array(bytes)],{type:"audio/wav"})});await load();
  },bytes);
  const file=p.waitForEvent("download");await p.locator("#expAll").evaluate(el=>el.click());
  const backup=JSON.parse(fs.readFileSync(await(await file).path(),"utf8"));
  assert.equal(backup.audio.length,1);await close(p);
  p=await open("/voice-notes/");
  await upload(p,"#impFile",{...backup,audio:[{id:"n1",data:"broken"}]});
  await p.waitForFunction(()=>document.querySelector("#toast").textContent.includes("failed"));
  assert.equal(await p.evaluate(async()=>(await all("notes")).length),0);
  await upload(p,"#impFile",backup);
  await p.waitForFunction(()=>document.querySelector("#toast").textContent.includes("Imported"));
  await p.reload();
  assert.deepEqual(await p.evaluate(async()=>{
    const a=await get("audio","n1");
    return [(await get("notes","n1")).text,a.blob.type,Array.from(new Uint8Array(await a.blob.arrayBuffer()))];
  }),["Voice","audio/wav",bytes]);
  await close(p);pass("A09 malformed backup rolls back and clean backup restores every WAV byte after restart");
  p=await open("/gels/");
  const custom=await p.evaluate(()=>({
    recipe:{...S.recipes.find(x=>x.id.startsWith("gel")),name:"My recipe"},
    ingredient:{...S.ing.find(x=>x.id==="malto"),name:"Custom ingredient"}
  }));
  await close(p);
  p=await open("/gels/",{"gel.recipes":JSON.stringify([custom.recipe]),"gel.cur":JSON.stringify(custom.recipe),
    "gel.ing":JSON.stringify([custom.ingredient])});
  await p.reload();assert.deepEqual(await stored(p,"gel.cur"),custom.recipe);
  assert.deepEqual((await stored(p,"gel.ing"))[0],custom.ingredient);
  const old=await stored(p,"gel.recipes");
  await p.evaluate(()=>{let i=0;for(const n of [200000,10000,500])try{while(i<300)localStorage.setItem("pad"+i++,"x".repeat(n))}catch{}});
  await upload(p,"#impFile",{app:"gel-lab",recipes:[{...custom.recipe,name:"Updated",notes:"x".repeat(50000)}]});
  await p.waitForFunction(()=>document.querySelector("#toast").textContent.includes("not saved"));
  await p.reload();assert.deepEqual(await stored(p,"gel.recipes"),old);await close(p);
  pass("A10 edited defaults, ingredients and current recipe survive migration and quota failure");
  p=await open("/gels/");
  await p.setInputFiles("#gpxFile",path.join(__dirname,"fixtures","gap.gpx"));
  await p.waitForFunction(()=>race().track?.total>0);
  await p.reload();
  const [distance,breaks,gain]=await p.evaluate(()=>{
    const t=race().track;
    return [t.total,t.pts.filter(x=>x[2]).length,gainLoss({pts:[[0,100],[1,120],[1,800,1],[2,815]]},0,2).g];
  });
  assert(Math.abs(distance-8.265)<.02);assert.equal(breaks,1);assert.equal(gain,35);
  await close(p);pass("A07 GPX keeps the distance and climb gap after Gel Lab reload");
}


async function offline(){
  for(const scope of ["/","/debrief/","/gels/","/voice-notes/","/apps/"]){
    const p=await open(scope);
    try{
      await p.evaluate(async()=>{
        await navigator.serviceWorker.register("./sw.js");
        await navigator.serviceWorker.ready;
      });
      await p.reload();
      await p.waitForFunction(()=>!!navigator.serviceWorker.controller);
      unavailable=scope+(scope==="/debrief/"?"app.js":"index.html");
      const bytes=()=>p.evaluate(async url=>{
        const r=await fetch(url+"?test=503");return [r.status,await r.text()];
      },unavailable);
      const expected=[200,fs.readFileSync(path.join(root,unavailable),"utf8")];
      assert.deepEqual(await bytes(),expected);
      assert.equal(await p.evaluate(async()=> (await fetch("./unknown.js")).status),404);
      await p.context().setOffline(true);
      await p.reload();
      assert.deepEqual(await bytes(),expected);
      assert(await p.evaluate(()=>document.body.innerText.trim().length>20));
      assert(await p.evaluate(async()=>fetch("./unknown.js").then(()=>false,()=>true)));
      pass("A15 "+scope+" 503 and offline restart preserve exact bytes. Missing script gets no HTML");
    }finally{unavailable="";await close(p)}
  }
}
(async()=>{
  await new Promise(r=>server.listen(0,"127.0.0.1",r));base="http://127.0.0.1:"+server.address().port;
  browser=await chromium.launch();
  await recovery();
  await activities();
  await offline();
})().catch(e=>{console.error(e);process.exitCode=1}).finally(async()=>{if(browser)await browser.close();server.close()});

