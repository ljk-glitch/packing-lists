// Public build checks: build, serve over a separate origin, load both apps, save, reload, go offline.
// Run: node tests/public-build.test.js   (synthetic data only)
const http=require("http"),fs=require("fs"),path=require("path"),os=require("os"),{execFileSync}=require("child_process");
const {chromium}=require("playwright");
const OUT=fs.mkdtempSync(path.join(os.tmpdir(),"pub-"));
const MIME={".html":"text/html",".js":"text/javascript",".webmanifest":"application/manifest+json",".png":"image/png"};
let fails=0; const ok=(n,c,x)=>{console.log((c?"PASS ":"FAIL ")+n+(c||x===undefined?"":"  → "+x)); if(!c) fails++;};
const sleep=ms=>new Promise(r=>setTimeout(r,ms));
execFileSync("node",[path.join(__dirname,"..","scripts","build-public.js"),OUT],{stdio:"inherit"});
const server=http.createServer((q,r)=>{let p=decodeURIComponent(new URL(q.url,"http://x").pathname);if(p.endsWith("/"))p+="index.html";const f=path.join(OUT,p);if(!f.startsWith(OUT)||!fs.existsSync(f)||fs.statSync(f).isDirectory()){r.writeHead(404);return r.end()}r.writeHead(200,{"content-type":MIME[path.extname(f)]||"application/octet-stream"});r.end(fs.readFileSync(f))});
// The apps register their worker only on https; the test registers the same sw.js by hand over http://127.0.0.1.
(async()=>{
  await new Promise(r=>server.listen(0,"127.0.0.1",r)); const base="http://127.0.0.1:"+server.address().port;
  const browser=await chromium.launch(); const ctx=await browser.newContext(); const page=await ctx.newPage();
  const reg=async()=>{await page.evaluate(async()=>{const r=await navigator.serviceWorker.register("sw.js"); await navigator.serviceWorker.ready; await new Promise(res=>setTimeout(res,800));});};
  const hosts=new Set(), errs=[]; page.on("request",q=>hosts.add(new URL(q.url()).host)); page.on("pageerror",e=>errs.push(String(e)));
  ok("No sync page on the public site", (await page.goto(base+"/sync/")).status()===404);
  ok("Landing links to both tools", await (async()=>{await page.goto(base+"/");return (await page.locator("a").evaluateAll(a=>a.map(x=>x.getAttribute("href")))).join()==="packing/,gels/"})());
  // Packing Lists
  await page.goto(base+"/packing/"); await sleep(500);
  ok("Packing: loads with default activities", (await page.textContent("body")).includes("Ski tour"));
  ok("Packing: no Puglia default note", !(await page.content()).includes("Puglia"));
  ok("Packing: no personal navigation", !(await page.content()).includes("apps/"));
  await page.evaluate(()=>window.Sync.commit({"pk.test":"1"})); ok("Packing: Sync.commit saves locally", await page.evaluate(()=>localStorage.getItem("pk.test"))==="1");
  await reg(); 
  // Gel Lab
  await page.goto(base+"/gels/"); await sleep(500);
  ok("Gel Lab: loads", (await page.textContent("body")).includes("Gel"));
  ok("Gel Lab: no Puglia default", !(await page.content()).includes("Puglia"));
  await reg();
  const regs=await page.evaluate(async()=>(await navigator.serviceWorker.getRegistrations()).map(r=>new URL(r.scope).pathname).sort());
  ok("Service workers have separate scopes", regs.join()==="/gels/,/packing/", regs.join());
  // Offline reload keeps working and keeps data
  await ctx.setOffline(true);
  await page.goto(base+"/packing/"); await sleep(400);
  ok("Packing: works offline and keeps data", (await page.textContent("body")).includes("Ski tour") && await page.evaluate(()=>localStorage.getItem("pk.test"))==="1");
  await page.goto(base+"/gels/"); await sleep(400); ok("Gel Lab: works offline", (await page.textContent("body")).includes("Gel"));
  await ctx.setOffline(false);
  ok("Only the local origin was contacted", [...hosts].every(h=>h===new URL(base).host), [...hosts].join());
  ok("No script errors", errs.length===0, errs.join("|"));
  await browser.close(); server.close(); fs.rmSync(OUT,{recursive:true,force:true});
  console.log(fails?fails+" FAILED":"all passed"); process.exit(fails?1:0);
})();
