#!/usr/bin/env node
// Builds the public copy of Packing Lists and Gel Lab from the personal source. Usage: node scripts/build-public.js <outdir>
// Plain Node, no dependencies. Only the allowlist below is ever copied. See docs/public-tools.md.
const fs=require("fs"),path=require("path");
const ROOT=path.resolve(__dirname,".."), OUT=path.resolve(process.argv[2]||"");
if(!process.argv[2]) { console.error("usage: build-public.js <outdir>"); process.exit(2); }
// [source, destination] pairs: the complete allowlist.
const COPY=[["index.html","packing/index.html"],["sw.js","packing/sw.js"],["manifest.webmanifest","packing/manifest.webmanifest"],
  ["icon-192.png","packing/icon-192.png"],["icon-512.png","packing/icon-512.png"],["apple-touch-icon.png","packing/apple-touch-icon.png"],
  ["gels/index.html","gels/index.html"],["gels/sw.js","gels/sw.js"],["gels/manifest.webmanifest","gels/manifest.webmanifest"],
  ["gels/icon-192.png","gels/icon-192.png"],["gels/icon-512.png","gels/icon-512.png"],["gels/apple-touch-icon.png","gels/apple-touch-icon.png"],
  ["public-site/index.html","index.html"],["public-site/sync-local.js","packing/sync-local.js"],["public-site/sync-local.js","gels/sync-local.js"]];
const must=(s,re,what)=>{ if(!re.test(s)) throw new Error("build: expected pattern not found: "+what); };
function transform(dest,s){
  if(dest==="packing/index.html"||dest==="gels/index.html"){
    must(s,/<script src="(\.\.\/)?sync\.js" data-app="[a-z]+"><\/script>/,"sync script tag");
    s=s.replace(/<script src="(\.\.\/)?sync\.js" data-app="[a-z]+"><\/script>/,'<script src="sync-local.js"></script>');
    must(s,/ https:\/\/api\.github\.com/,"CSP api.github.com");
    s=s.replace(/ https:\/\/api\.github\.com/g,"");
    must(s,/<a class="hub-link" href="(\.\.\/)?apps\/"([^>]*)>‹ All apps<\/a>/,"hub link");
    s=s.replace(/<a class="hub-link" href="(\.\.\/)?apps\/"([^>]*)>‹ All apps<\/a>/,'<a class="hub-link" href="../"$2>‹ All tools</a>');
  }
  if(dest==="packing/sw.js"){ must(s,/"sync\.js", "sync\/", "sync\/sync-page\.js"/,"sw sync files"); s=s.replace('"sync.js", "sync/", "sync/sync-page.js"','"sync-local.js"'); }
  if(dest==="gels/sw.js"){ must(s,/"\.\.\/sync\.js"/,"gel sw sync file"); s=s.replace('"../sync.js"','"sync-local.js"'); }
  return s;
}
fs.rmSync(OUT,{recursive:true,force:true});
for(const [src,dest] of COPY){
  const from=path.join(ROOT,src), to=path.join(OUT,dest); fs.mkdirSync(path.dirname(to),{recursive:true});
  if(/\.(html|js|webmanifest)$/.test(src)) fs.writeFileSync(to,transform(dest,fs.readFileSync(from,"utf8"))); else fs.copyFileSync(from,to);
}
// Leak guard: exact file list and forbidden strings. Any hit fails the build.
const files=[]; (function walk(d){ for(const e of fs.readdirSync(d,{withFileTypes:true})){ const p=path.join(d,e.name); e.isDirectory()?walk(p):files.push(path.relative(OUT,p).split(path.sep).join("/")); } })(OUT);
const allowed=new Set(COPY.map(c=>c[1]));
const extra=files.filter(f=>!allowed.has(f)); if(extra.length||files.length!==allowed.size) throw new Error("build: unexpected files: "+extra.join(", "));
const FORBIDDEN=[/sync\.js/,/sync\/(?!local)/,/api\.github\.com/,/app-data/,/\bapps\//,/hub-link[^>]*href="[^"]*apps/,/Puglia/i,/sync\.cfg/,/sync\.st\./,/nolio/i,/github_pat|ghp_/,/token/i,/ljk-glitch/i,/loris/i,/kaufmann/i,/debrief/i,/voice-notes/];
const bad=[];
for(const f of files) if(/\.(html|js|webmanifest)$/.test(f)){ const s=fs.readFileSync(path.join(OUT,f),"utf8"); for(const re of FORBIDDEN) if(re.test(s)) bad.push(f+": "+re); }
if(bad.length) throw new Error("build: forbidden content in output:\n"+bad.join("\n"));
console.log("public build ok: "+files.length+" files in "+OUT);
