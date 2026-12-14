// Browser regression tests (Playwright + Chromium) with a fake GitHub. Synthetic records and dummy credentials only.
// Run: node tests/browser.test.js
const http=require("http"), fs=require("fs"), path=require("path"), {execFileSync}=require("child_process");
const {chromium}=require("playwright"); const {FakeGitHub,blobSha}=require("./fakegithub.js");
const ROOT=path.resolve(__dirname,"..");
const MIME={".html":"text/html",".js":"text/javascript",".json":"application/json",".png":"image/png",".webmanifest":"application/json"};
let fails=0; const ok=(n,c,extra)=>{console.log((c?"PASS ":"FAIL ")+n+(c||extra===undefined?"":"  → "+extra)); if(!c) fails++;};
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
const DUMMY_NOLIO="nolio_sk_DUMMY_TEST_KEY_0000", DUMMY_PAT="github_pat_DUMMY_TEST_TOKEN_0000";
const tour=(o)=>Object.assign({id:"t1",name:"Synthetic tour",date:"2026-01-10",created:1000,updated:1000},o);

const server=http.createServer((q,r)=>{ let p=decodeURIComponent(new URL(q.url,"http://x").pathname); if(p.endsWith("/")) p+="index.html"; const f=path.join(ROOT,p);
  if(!f.startsWith(ROOT)||!fs.existsSync(f)||fs.statSync(f).isDirectory()){ r.writeHead(404); return r.end("nf"); }
  r.writeHead(200,{"content-type":MIME[path.extname(f)]||"application/octet-stream"}); r.end(fs.readFileSync(f)); });

async function device(browser,gh,{seed={},cfg=true,url="/debrief/"}={}){
  const ctx=await browser.newContext(); if(gh) await gh.attach(ctx);
  const s=Object.assign({},seed); if(cfg) s["sync.cfg"]=JSON.stringify({repo:"dummy/app-data",token:DUMMY_PAT});
  await ctx.addInitScript(s=>{ if(!localStorage.getItem("__seeded")){ for(const k in s) localStorage.setItem(k,s[k]); localStorage.setItem("__seeded","1"); } },s);
  const page=await ctx.newPage(); const errs=[], dialogs=[];
  page.on("pageerror",e=>errs.push(String(e))); page.on("console",m=>{ if(m.type()==="error") errs.push(m.text()); });
  page.on("dialog",d=>{ dialogs.push(d.message()); d.dismiss(); });
  await page.goto(base+url); await page.waitForLoadState("load");
  return {ctx,page,errs,dialogs};
}
const ls=(page,k)=>page.evaluate(k=>localStorage.getItem(k),k);
async function settle(d,ms=400){ await sleep(ms); }
// run one sync to completion; the page may reload when new data arrives
async function syncNow(d){
  const t0=Date.now();
  for(let i=0;i<40;i++){
    try{
      await d.page.evaluate(()=>{window.Sync.now()});
      await d.page.waitForFunction(t0=>{const s=JSON.parse(localStorage.getItem("sync.st.debrief")||"{}");return (s.at>t0&&!Object.keys(s.dirty||{}).length)||(s.err&&s.errAt>t0)},t0,{timeout:8000});
      await sleep(300); try{ await d.page.waitForLoadState("load"); }catch(e){}
      return JSON.parse(await ls(d.page,"sync.st.debrief")||"{}");
    }catch(e){ await sleep(400); }
  }
  throw new Error("sync did not finish");
}
const up=async d=>{ for(let i=0;i<6;i++){ try{ await d.page.evaluate(()=>Photos.upload()); return; }catch(e){ await sleep(500); } } };
const toursOf=async page=>JSON.parse(await ls(page,"avy.tours.v1")||"[]");
let base;

(async()=>{
  await new Promise(r=>server.listen(0,"127.0.0.1",r)); base="http://127.0.0.1:"+server.address().port;
  const browser=await chromium.launch();

  /* ===== 1. Stored XSS through imported / stored / synced records ===== */
  {
    const evil=[
      tour({id:"e1",name:"<img src=x onerror=window.__xss=1>",region:"\"><svg onload=window.__xss=2>",lesson:"</script><script>window.__xss=3</script>",story:"<b onmouseover=window.__xss=4>hi</b>",partners:"'+window.__xss=5+'"}),
      tour({id:"e2'),window.__xss=6;//",name:"id breakout"}),
      tour({id:"e3",name:"peaks",danger:"<img src=x onerror=window.__xss=7>",peaks:[{n:"<img src=x onerror=window.__xss=8>",e:"<svg onload=window.__xss=9>"}],peakNear:{n:"<i onclick=window.__xss=10>",e:"1",d:"<b>"},steep:"<x>",wind:"constructor"}),
      JSON.parse('{"id":"e4","name":"proto","__proto__":{"isAdmin":true}}'),
    ];
    const d=await device(browser,null,{cfg:false,seed:{"avy.tours.v1":JSON.stringify(evil)}});
    await settle(d);
    ok("XSS: nothing executed on the tour list", await d.page.evaluate(()=>window.__xss)===undefined);
    const stored=await toursOf(d.page);
    ok("XSS: unsafe ids and proto records were not accepted", stored.every(t=>/^[A-Za-z0-9_-]+$/.test(t.id))&&!stored.some(t=>t.id==="e4"), JSON.stringify(stored.map(t=>t.id)));
    ok("XSS: rejected records kept aside as text, user told", !!(await ls(d.page,"debrief.rejected.v1"))&&(await d.page.textContent("#app")).includes("could not be read"));
    await d.page.click(".tour"); await settle(d,200);
    ok("XSS: detail view executes nothing", await d.page.evaluate(()=>window.__xss)===undefined);
    for(const tab of ["patterns","data"]){ await d.page.click(`[data-tab=${tab}]`); await settle(d,150); }
    ok("XSS: patterns and data views execute nothing", await d.page.evaluate(()=>window.__xss)===undefined);
    ok("XSS: no inline event handler attributes anywhere in the DOM", await d.page.evaluate(()=>!document.querySelector("[onclick],[oninput],[onerror],[onload],[onchange]")));
    ok("XSS: no page errors / CSP violations on a normal load", d.errs.filter(e=>!/Failed to load resource|favicon/.test(e)).length===0, d.errs.join(" | "));
    // import of a hostile file
    await d.page.click('[data-tab=data]');
    await d.page.fill("#pasteBox",JSON.stringify({app:"tour-debrief",version:1,tours:[tour({id:"imp1",name:"<img src=x onerror=window.__xss=11>"}),tour({id:"bad id\"",name:"x"})]}));
    await d.page.click('[data-act=importPaste]'); await settle(d,200);
    ok("XSS: hostile import executes nothing and reports skipped record", await d.page.evaluate(()=>window.__xss)===undefined&&(await toursOf(d.page)).some(t=>t.id==="imp1"));
    // CSP really blocks inline script even if markup slipped through
    const csp=await d.page.evaluate(()=>{ try{ const s=document.createElement("script"); s.textContent="window.__csp=1"; document.body.appendChild(s); }catch(e){} return window.__csp; });
    ok("CSP: inline script is blocked", csp===undefined);
    const meta=await d.page.evaluate(()=>document.querySelector('meta[http-equiv="Content-Security-Policy"]').content);
    ok("CSP: restrictive policy present (no unsafe-inline for scripts)", /script-src 'self';/.test(meta)&&!/script-src[^;]*unsafe/.test(meta)&&/object-src 'none'/.test(meta)&&/base-uri 'none'/.test(meta));
    await d.ctx.close();
  }

  /* ===== 2. Credentials stay out of backups and the cloud copy; old synced copies are purged ===== */
  {
    const gh=new FakeGitHub(); gh.setFile("debrief.json",JSON.stringify({app:"debrief",saved:"x",data:{"avy.tours.v1":[tour({id:"r1",name:"remote tour"})],"avy.nolio.key":DUMMY_NOLIO},raw:{},t:{"avy.tours.v1":5,"avy.nolio.key":5}}));
    const d=await device(browser,gh,{seed:{"avy.nolio.key":DUMMY_NOLIO,"avy.tours.v1":JSON.stringify([tour({id:"l1",name:"local tour"})])}});
    await syncNow(d); await settle(d,500);
    ok("Credentials: key moved to device-only storage", (await ls(d.page,"nolio.key"))===DUMMY_NOLIO&&(await ls(d.page,"avy.nolio.key"))===null);
    const doc=gh.json("debrief.json");
    ok("Credentials: cloud copy no longer contains the key", doc&&!JSON.stringify(doc).includes(DUMMY_NOLIO)&&!("avy.nolio.key" in doc.data)&&!("avy.nolio.key" in doc.t));
    ok("Credentials: sync token never in the cloud copy", !JSON.stringify(doc).includes(DUMMY_PAT));
    ok("Credentials: synced data has both tours", doc.data["avy.tours.v1"].length===2);
    const payload=await d.page.evaluate(()=>payload());
    ok("Credentials: generated backup JSON has no credentials", !payload.includes(DUMMY_NOLIO)&&!payload.includes(DUMMY_PAT)&&!/nolio\.key|sync\.cfg|token/i.test(payload));
    // a hostile cloud copy tries to plant the key and junk
    gh.setFile("debrief.json",JSON.stringify({app:"debrief",data:{"avy.tours.v1":doc.data["avy.tours.v1"],"avy.nolio.key":"nolio_sk_ATTACKER","avy.evil":{"a":1},"__proto__":{"x":1}},raw:{"avy.nolio.key":"x"},t:{"avy.nolio.key":9e12,"avy.evil":9e12}}));
    await syncNow(d); await settle(d,300);
    ok("Credentials: a planted key in the cloud copy is ignored", (await ls(d.page,"nolio.key"))===DUMMY_NOLIO&&(await ls(d.page,"avy.nolio.key"))===null&&(await ls(d.page,"avy.evil"))===null);
    ok("Credentials: no key in the synced tour data keys", !JSON.stringify(gh.json("debrief.json")).includes("ATTACKER"));
    await d.ctx.close();
  }

  /* ===== 3. Malformed remote backups: refused, never overwritten ===== */
  for(const [label,text] of [["not JSON","{{{ broken"],["wrong app",JSON.stringify({app:"gels",data:{}})],["array",JSON.stringify([1,2])],["huge",JSON.stringify({app:"debrief",pad:"x".repeat(26*1024*1024)})]]){
    const gh=new FakeGitHub(); gh.setFile("debrief.json",text);
    const d=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"l1"})])}});
    const st=await syncNow(d);
    ok(`Malformed remote (${label}): sync stops with a message`, !!st.err, JSON.stringify(st));
    ok(`Malformed remote (${label}): remote file untouched, local data kept`, gh.file("debrief.json").toString()===text&&(await toursOf(d.page)).length===1);
    await d.ctx.close();
  }
  { // schema-invalid records inside a valid document are dropped, the rest merged
    const gh=new FakeGitHub(); gh.setFile("debrief.json",'{"app":"debrief","data":{"avy.tours.v1":['+JSON.stringify(tour({id:"good1"}))+',{"id":"b\'ad","name":"x"},{"id":"p1","name":"x","__proto__":{"y":1}},"string",null,7]},"t":{}}');
    const d=await device(browser,gh,{seed:{}}); await syncNow(d); await settle(d,300);
    const ids=(await toursOf(d.page)).map(t=>t.id);
    ok("Malformed records inside a valid remote copy are dropped", JSON.stringify(ids)==='["good1"]', JSON.stringify(ids));
    ok("…and prototype was not polluted", await d.page.evaluate(()=>({}).y===undefined&&({}).isAdmin===undefined));
    await d.ctx.close();
  }

  /* ===== 4. Two devices editing concurrently: record-level merge, deletions, recoverable copies ===== */
  {
    const gh=new FakeGitHub();
    const A=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"shared",name:"shared v1",updated:1000}),tour({id:"gone",name:"to delete",updated:1000})])}});
    await syncNow(A);
    const B=await device(browser,gh,{}); await syncNow(B); await settle(B,300);
    ok("Two devices: second device receives the tours", (await toursOf(B.page)).length===2);
    // offline-style concurrent edits: A adds a tour + edits shared; B adds a different tour + deletes "gone"
    const now=Date.now();
    await A.page.evaluate(n=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.find(x=>x.id==="shared").name="shared edited on A";t.find(x=>x.id==="shared").updated=n;t.push({id:"fromA",name:"added on A",created:n,updated:n,date:"2026-02-01"});localStorage.setItem("avy.tours.v1",JSON.stringify(t));},now);
    await B.page.evaluate(n=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1")).filter(x=>x.id!=="gone");t.find(x=>x.id==="shared").name="shared edited on B (older)";t.find(x=>x.id==="shared").updated=n-5000;t.push({id:"fromB",name:"added on B",created:n,updated:n,date:"2026-02-02"});localStorage.setItem("avy.tours.v1",JSON.stringify(t));localStorage.setItem("avy.tombs.v1",JSON.stringify({gone:n}));},now);
    await syncNow(B); await settle(B,300); await syncNow(A); await settle(A,300); await syncNow(B); await settle(B,300);
    const ta=await toursOf(A.page), tb=await toursOf(B.page);
    const names=t=>t.map(x=>x.id+":"+x.name).sort().join("|");
    ok("Two devices: both converge to the same tours", names(ta)===names(tb), names(ta)+" vs "+names(tb));
    ok("Two devices: both added tours kept (no whole-collection overwrite)", ta.some(t=>t.id==="fromA")&&ta.some(t=>t.id==="fromB"));
    ok("Two devices: newest edit of the shared tour wins", ta.find(t=>t.id==="shared").name==="shared edited on A");
    ok("Two devices: deletion propagated (tombstone)", !ta.some(t=>t.id==="gone")&&!tb.some(t=>t.id==="gone"));
    const histB=JSON.parse(await ls(B.page,"debrief.hist.v1")||"[]");
    ok("Two devices: the replaced older edit is recoverable on the device that lost it", histB.some(h=>h.rec.name==="shared edited on B (older)"));
    ok("Two devices: cloud history keeps earlier versions (commits)", gh.history("main").length>=3);
    // restore from the app UI
    await B.page.click("[data-tab=data]"); await settle(B,150);
    ok("Recently removed list shows entries", (await B.page.textContent("#app")).includes("Recently removed")&&await B.page.locator("[data-act=restore]").count()>0);
    const namesBefore=(await toursOf(B.page)).map(x=>x.id).join();
    await B.page.locator("[data-act=restore]").first().click(); await settle(B,200);
    const nAfter=(await toursOf(B.page)).length, histAfter=JSON.parse(await ls(B.page,"debrief.hist.v1")||"[]");
    const restored=histB.at(-1).rec, displaced=tb.find(t=>t.id===restored.id);
    ok("Restore consumes the selected version and preserves the displaced one", nAfter>=namesBefore.split(",").length &&
      histAfter.length===histB.length-1+Number(!!displaced) && !histAfter.some(e=>e.rec.id===restored.id && e.rec.updated===restored.updated) &&
      (!displaced || histAfter.some(e=>e.rec.id===displaced.id && e.rec.name===displaced.name && e.rec.updated===displaced.updated)), namesBefore+" -> "+(await toursOf(B.page)).map(x=>x.id).join()+" hist "+histAfter.length+"/"+histB.length);
    await A.ctx.close(); await B.ctx.close();
  }

  /* ===== 5. Interrupted synchronisation keeps change tracking alive ===== */
  {
    const gh=new FakeGitHub();
    const A=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"i1"})])}});
    await syncNow(A);
    // device B edits, A has a local change and the PUT fails with 500, then also a failure while reading
    const B=await device(browser,gh,{}); await syncNow(B); await settle(B,200);
    await B.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"fromB",name:"B new",created:5,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    await syncNow(B);
    await A.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"fromA",name:"A new",created:6,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    gh.failNext("PUT","debrief.json",500);
    const st=await syncNow(A);
    ok("Interrupted sync: error is recorded", !!st.err, JSON.stringify(st));
    const beforeLocal=(await toursOf(A.page)).map(t=>t.id).sort().join();
    ok("Interrupted sync: local data untouched when the save failed", beforeLocal==="fromA,i1", beforeLocal);
    // change tracking still works: a new local edit must be marked dirty
    await A.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"after",name:"after failure",created:7,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    const dirty=JSON.parse(await ls(A.page,"sync.st.debrief")||"{}").dirty||{};
    ok("Interrupted sync: edits after a failure are still tracked", "avy.tours.v1" in dirty, JSON.stringify(dirty));
    const st2=await syncNow(A); await settle(A,300);
    ok("Interrupted sync: next run recovers and merges everything", !st2.err&&JSON.parse(JSON.stringify(gh.json("debrief.json").data["avy.tours.v1"])).map(t=>t.id).sort().join()==="after,fromA,fromB,i1", JSON.stringify(st2));
    // failure while reading
    gh.failNext("GET","contents/debrief.json",502);
    await A.page.evaluate(()=>window.Sync.now()).catch(()=>{}); await sleep(800);
    const st3=JSON.parse(await ls(A.page,"sync.st.debrief")||"{}");
    await A.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"after2",name:"x",created:8,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    ok("Interrupted sync (read failure): tracking restored", "avy.tours.v1" in (JSON.parse(await ls(A.page,"sync.st.debrief")).dirty||{}), JSON.stringify(st3));
    await A.ctx.close(); await B.ctx.close();
  }

  /* ===== 6. Repository visibility changes ===== */
  {
    const gh=new FakeGitHub();
    const A=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"v1"})])}}); await syncNow(A);
    const putsBefore=gh.log.filter(l=>l.startsWith("PUT")).length;
    gh.private=false;
    await A.page.evaluate(()=>{localStorage.setItem("sync.st._vis",JSON.stringify({repo:"dummy/app-data",ok:true,at:0}));const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"v2",name:"secret?",created:9,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    const st=await syncNow(A);
    ok("Visibility: repo turned public → sync refuses with a clear message", /PUBLIC/.test(st.err||""), JSON.stringify(st));
    ok("Visibility: nothing was written while public", gh.log.filter(l=>l.startsWith("PUT")).length===putsBefore&&!JSON.stringify(gh.json("debrief.json")).includes("secret?"));
    gh.private=true; A.page.evaluate(()=>localStorage.setItem("sync.st._vis",JSON.stringify({repo:"dummy/app-data",ok:false,at:0}))).catch(()=>{});
    const st2=await syncNow(A);
    ok("Visibility: back to private → sync resumes", !st2.err&&JSON.stringify(gh.json("debrief.json")).includes("secret?"), JSON.stringify(st2));
    // periodic re-check: a "private" answer is trusted only for 10 minutes
    const reads=gh.log.length; await A.page.evaluate(()=>localStorage.setItem("sync.st._vis",JSON.stringify({repo:"dummy/app-data",ok:true,at:Date.now()-11*60e3})));
    await A.page.evaluate(()=>{const t=JSON.parse(localStorage.getItem("avy.tours.v1"));t.push({id:"v3",name:"x",created:9,updated:Date.now()});localStorage.setItem("avy.tours.v1",JSON.stringify(t))});
    await syncNow(A);
    ok("Visibility: stale check triggers a fresh repo lookup", gh.log.slice(reads).some(l=>l==="GET /repos/dummy/app-data"));
    // token warnings
    const tok=JSON.parse(await ls(A.page,"sync.tok")||"{}"); ok("Token expiry is learned from GitHub", tok.exp>0&&tok.classic===false, JSON.stringify(tok));
    await A.ctx.close();
  }

  /* ===== 7. Photos: upload, 422 handling, concurrent upload vs cleanup, acknowledgement checks ===== */
  {
    const gh=new FakeGitHub(); const acks={};   // id -> sha, served by the fake website
    const mk=async d=>{ await d.ctx.route("https://loriskaufmann.ch/wp-json/tourbook/v1/photo-ack*",route=>{ const ids=new URL(route.request().url()).searchParams.get("ids").split(","); const out={}; for(const i of ids) if(acks[i]) out[i]=acks[i]; route.fulfill({status:200,headers:{"content-type":"application/json","access-control-allow-origin":"*"},body:JSON.stringify({ack:out})}); }); };
    const A=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"ph1"})])}}); await mk(A); await syncNow(A);
    const B=await device(browser,gh,{seed:{"avy.tours.v1":JSON.stringify([tour({id:"ph1"})])}}); await mk(B);
    const retry=fn=>async(...a)=>{ for(let i=0;i<8;i++){ try{ return await fn(...a); }catch(e){ if(!/context was destroyed|navigation/.test(e.message)) throw e; await sleep(500); } } };
    const addPhoto=retry((d,id,sort,bytes)=>d.page.evaluate(async([id,sort,bytes])=>{ const blob=new Blob([new Uint8Array(bytes)],{type:"image/webp"}); const db=await new Promise((res,rej)=>{const q=indexedDB.open("avy-photos",1);q.onupgradeneeded=()=>q.result.createObjectStore("p",{keyPath:"id"});q.onsuccess=()=>res(q.result);q.onerror=()=>rej(q.error)}); await new Promise(r=>{const t=db.transaction("p","readwrite");t.objectStore("p").put({id,tour:"ph1",sort,ext:"webp",blob,thumb:blob,w:1,h:1,state:"queued",at:Date.now()});t.oncomplete=r}); },[id,sort,bytes]));
    const pstate=retry((d)=>d.page.evaluate(()=>new Promise(res=>{const q=indexedDB.open("avy-photos",1);q.onsuccess=()=>{const r=q.result.transaction("p").objectStore("p").getAll();r.onsuccess=()=>res(r.result.map(p=>p.id+":"+p.state).sort())}})));
    const bytesA=[82,73,70,70,1,2,3,4,87,69,66,80,10,11], bytesB=[82,73,70,70,9,9,9,9,87,69,66,80,20,21];
    await addPhoto(A,"aaaaaaaaaaaa","k1",bytesA); await addPhoto(B,"bbbbbbbbbbbb","k2",bytesB);
    await Promise.all([up(A),up(B)]);
    await sleep(800); await Promise.all([up(A),up(B)]); await sleep(500);
    const inbox=()=>gh.files("photo-inbox").filter(f=>f.startsWith("inbox/"));
    ok("Photos: two devices uploading at once, both photos arrive", inbox().length===2, JSON.stringify(inbox())+"  "+JSON.stringify(await pstate(A)));
    // the site acknowledges A's photo only, with the right fingerprint; B's photo is uploaded in the middle of cleanup
    acks["aaaaaaaaaaaa"]=blobSha(Buffer.from(bytesA));
    const C=await device(browser,gh,{seed:{}}); await mk(C);
    await addPhoto(C,"cccccccccccc","k3",[82,73,70,70,5,5,5,5,87,69,66,80,30]);
    // race: cleanup on A while C uploads
    await Promise.all([up(A),up(C)]); await sleep(800);
    await up(A); await sleep(500);
    const names=inbox().map(f=>f.match(/-([a-f0-9]{12})\./)[1]).sort().join();
    ok("Photos: confirmed photo removed, unconfirmed and concurrent photos kept", names==="bbbbbbbbbbbb,cccccccccccc", names);
    ok("Photos: inbox branch was never force-reset", !gh.log.some(l=>l.startsWith("PATCH")&&l.includes("force"))&&gh.history("photo-inbox").length>=4);
    // wrong fingerprint must not delete
    acks["bbbbbbbbbbbb"]="0".repeat(40);
    await up(B); await sleep(600);
    ok("Photos: acknowledgement with a different fingerprint does not remove the file", inbox().some(f=>f.includes("bbbbbbbbbbbb")));
    acks["bbbbbbbbbbbb"]=blobSha(Buffer.from(bytesB)); acks["cccccccccccc"]=blobSha(Buffer.from([82,73,70,70,5,5,5,5,87,69,66,80,30]));
    await up(B); await sleep(600);
    ok("Photos: all confirmed → inbox empty (README only)", inbox().length===0);
    ok("Photos: confirmed states recorded", (await pstate(B)).every(s=>s.endsWith(":onsite")), JSON.stringify(await pstate(B)));
    // the removal commit fails once: the photo is already confirmed (onsite) but the file is still in the inbox; the next run must finish the job without any new upload
    { const E=await device(browser,gh,{seed:{}}); await mk(E); const bytesE=[82,73,70,70,3,3,3,3,87,69,66,80,50];
      await addPhoto(E,"1111aaaa2222","k9",bytesE); await up(E); await sleep(500);
      acks["1111aaaa2222"]=blobSha(Buffer.from(bytesE)); gh.failNext("PATCH","git/refs",500,1);
      await up(E); await sleep(500);
      ok("Photos: failed inbox removal leaves the file, photo is marked onsite", inbox().some(f=>f.includes("1111aaaa2222"))&&(await pstate(E)).join()==="1111aaaa2222:onsite", JSON.stringify(await pstate(E))+JSON.stringify(inbox()));
      await up(E); await sleep(600);
      ok("Photos: removal is retried on the next run with no new photo", !inbox().some(f=>f.includes("1111aaaa2222")), JSON.stringify(inbox())); gh.fail=[]; }
    // HTTP 422 is not blanket success
    const D=await device(browser,gh,{seed:{}}); await mk(D);
    gh.failNext("PUT","inbox/ph1/k4-dddddddddddd.webp",422,50);
    await addPhoto(D,"dddddddddddd","k4",[82,73,70,70,7,7,7,7,87,69,66,80,40]);
    await up(D); await sleep(700);
    ok("Photos: a 422 that is NOT 'already uploaded' is an error and stays queued", (await pstate(D)).join()==="dddddddddddd:queued"&&!inbox().some(f=>f.includes("dddddddddddd")), JSON.stringify(await pstate(D)));
    gh.fail=[];
    // real "already there" case: same bytes already present counts as success, different bytes does not
    gh.setFile("inbox/ph1/k5-eeeeeeeeeeee.webp","RIFFxxxxWEBPsame","photo-inbox");
    await addPhoto(D,"eeeeeeeeeeee","k5",[...Buffer.from("RIFFxxxxWEBPsame")]);
    await addPhoto(D,"ffffffffffff","k6",[...Buffer.from("RIFFxxxxWEBPnew")]); gh.setFile("inbox/ph1/k6-ffffffffffff.webp","RIFFxxxxWEBPDIFFERENT","photo-inbox");
    await up(D); await sleep(900);
    const ps=await pstate(D);
    ok("Photos: identical existing file → success; different file with same name → error", ps.includes("eeeeeeeeeeee:uploaded")&&ps.includes("ffffffffffff:queued"), JSON.stringify(ps));
    // repo public: no photo leaves the phone
    gh.private=false; await D.page.evaluate(()=>localStorage.setItem("sync.st._vis",JSON.stringify({repo:"dummy/app-data",ok:true,at:0})));
    const puts=gh.log.filter(l=>l.startsWith("PUT")).length;
    await up(D); await sleep(600);
    ok("Photos: repo public → upload refused", gh.log.filter(l=>l.startsWith("PUT")).length===puts);
    for(const d of [A,B,C,D]) await d.ctx.close();
  }

  /* ===== 8. Image metadata stripping (canvas re-draw), verified with ExifTool ===== */
  {
    const fx="/tmp/fx-sec"; fs.mkdirSync(fx,{recursive:true});
    execFileSync("python3",["-c",`
from PIL import Image
im=Image.new("RGB",(640,480),(120,160,200))
from PIL import ImageDraw; d=ImageDraw.Draw(im); d.rectangle((50,50,300,300),fill=(250,20,20))
ex=im.getexif(); ex[0x010f]="DummyMake"; ex[0x0110]="DummyCam"; ex[0x0112]=6; ex[0x9003]="2026:01:01 10:00:00"
gps=ex.get_ifd(0x8825); gps[1]="N"; gps[2]=(46.0,30.0,0.0); gps[3]="E"; gps[4]=(9.0,48.0,0.0)
im.save("${fx}/in.jpg",exif=ex,quality=90)
`]);
    const before=execFileSync("exiftool",["-a","-G1","-s","-GPS*","-Make","-Model","-DateTimeOriginal",fx+"/in.jpg"]).toString();
    ok("Image test: fixture really has GPS + camera metadata (ExifTool)", /GPSLatitude/.test(before)&&/DummyMake/.test(before), before);
    const d=await device(browser,null,{cfg:false});
    const out=await d.page.evaluate(async b64=>{ const bin=atob(b64); const u=new Uint8Array(bin.length); for(let i=0;i<bin.length;i++)u[i]=bin.charCodeAt(i); const f=new File([u],"in.jpg",{type:"image/jpeg"}); const e=await Photos._t.encode(f); const r=async blob=>Array.from(new Uint8Array(await blob.arrayBuffer())); return {main:await r(e.blob),thumb:await r(e.thumb),ext:e.ext,w:e.w,h:e.h}; },fs.readFileSync(fx+"/in.jpg").toString("base64"));
    fs.writeFileSync(fx+"/out."+out.ext,Buffer.from(out.main)); fs.writeFileSync(fx+"/thumb.jpg",Buffer.from(out.thumb));
    for(const f of ["out."+out.ext,"thumb.jpg"]){
      const j=JSON.parse(execFileSync("exiftool",["-a","-G1","-s","-j",fx+"/"+f]).toString())[0];
      const groups=[...new Set(Object.keys(j).map(k=>k.split(":")[0]))];
      const meta=Object.keys(j).filter(k=>!/^(SourceFile|ExifTool|System|File|Composite|ICC[-_])/.test(k));
      const bad=meta.filter(k=>/^(EXIF|IFD0|IFD1|ExifIFD|GPS|XMP|IPTC|Photoshop|MakerNotes|Adobe|APP\d+)/.test(k)||/GPS|Make$|Model$|DateTimeOriginal|CreateDate|Artist|Software|Orientation|Comment|SerialNumber|Lens/i.test(k));
      ok("Image test: "+f+" has no EXIF/GPS/XMP/IPTC/maker/comment tags (ExifTool)", bad.length===0, bad.join(", "));
      ok("Image test: "+f+" tag groups are only file structure + colour profile", groups.every(g=>/^(SourceFile|ExifTool|System|File|JFIF|RIFF|Composite|ICC[-_].*|ICC_Profile|VP8X?|VP8L?|Main)$/.test(g)), groups.join(","));
      console.log("     groups in "+f+": "+groups.join(", "));
    }
    ok("Image test: re-encoded image is a real image (orientation already applied)", (out.w===640&&out.h===480)||(out.w===480&&out.h===640), out.w+"x"+out.h);
    const big=await d.page.evaluate(async()=>{ try{ await Photos._t.encode(new File([new Uint8Array(41*1024*1024)],"big.jpg",{type:"image/jpeg"})); return "accepted"; }catch(e){ return e.message; } });
    ok("Image test: oversized photo refused", /too large/.test(big), big);
    await d.ctx.close();
  }

  /* ===== 9. Offline still works (service worker) and every app loads under its CSP ===== */
  {
    const d=await device(browser,null,{cfg:false,seed:{"avy.tours.v1":JSON.stringify([tour({id:"o1",name:"Offline tour"})])}});
    const reg=await d.page.evaluate(async()=>{ const r=await navigator.serviceWorker.register("sw.js"); await navigator.serviceWorker.ready; await new Promise(r=>setTimeout(r,800)); return !!r.active; });
    ok("Offline: service worker installs (all listed files cached)", reg);
    const cached=await d.page.evaluate(async()=>{ const k=(await caches.keys()).find(x=>x.startsWith("debrief-")); const c=await caches.open(k); return {k,urls:(await c.keys()).map(r=>new URL(r.url).pathname)}; });
    ok("Offline: cache name bumped and includes schema.js + app.js", cached.k===(require("fs").readFileSync(require("path").join(__dirname,"../debrief/sw.js"),"utf8").match(/debrief-v\d+/)||[])[0]&&cached.urls.includes("/debrief/schema.js")&&cached.urls.includes("/debrief/app.js"), JSON.stringify(cached));
    await d.ctx.setOffline(true); await d.page.reload(); await sleep(500);
    ok("Offline: app opens and shows tours without network", (await d.page.textContent("#app")).includes("Offline tour"));
    await d.page.click(".tour"); await sleep(150);
    ok("Offline: tour detail works offline", (await d.page.textContent("#app")).includes("Offline tour"));
    await d.ctx.close();
    for(const [u,label] of [["/","Packing"],["/apps/","Launcher"],["/gels/","Gel Lab"],["/voice-notes/","Race Notes"],["/sync/","Sync settings"],["/debrief/","Debrief"]]){
      const x=await device(browser,null,{cfg:false,url:u}); await sleep(600);
      const bad=x.errs.filter(e=>!/Failed to load resource|favicon|net::ERR/.test(e));
      ok(`CSP: ${label} loads without script errors or CSP violations`, bad.length===0, bad.join(" | ").slice(0,300));
      const meta=await x.page.evaluate(()=>!!document.querySelector('meta[http-equiv="Content-Security-Policy"]')); ok(`CSP: ${label} has a policy`, meta);
      await x.ctx.close();
    }
  }

  await browser.close(); server.close();
  console.log(fails?"\n"+fails+" FAILED":"\nall passed"); process.exit(fails?1:0);
})().catch(e=>{ console.error(e); process.exit(2); });
