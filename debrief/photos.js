/* Tour photos for the debrief app.
   Add photos on the phone -> every photo is re-drawn on a canvas (this removes ALL metadata: GPS, camera, time),
   shrunk to 3000 px on the long side and saved as WebP (JPEG if Safari cannot make WebP). It is kept in this phone's
   IndexedDB until it is uploaded to the "photo-inbox" branch of the private sync repo. The tour book plugin collects
   the photos from there; once the website lists a photo id as imported, the inbox is emptied completely (history too).
   Uses the repo + token of cloud sync (localStorage "sync.cfg"). Nothing raw ever leaves the phone. */
(function(){
"use strict";
const MAX=3000, THUMB=320, BRANCH="photo-inbox", SITE_KEY="avy.photoSite", DEFAULT_SITE="https://loriskaufmann.ch";
let dbp=null, busy=false, lastErr="", branchOk=false;

/* ---------- local store ---------- */
const db=()=>dbp||(dbp=new Promise((res,rej)=>{
  const q=indexedDB.open("avy-photos",1);
  q.onupgradeneeded=()=>q.result.createObjectStore("p",{keyPath:"id"});
  q.onsuccess=()=>res(q.result); q.onerror=()=>rej(q.error);
}));
const tx=(mode,fn)=>db().then(d=>new Promise((res,rej)=>{
  const t=d.transaction("p",mode), r=fn(t.objectStore("p"));
  t.oncomplete=()=>res(r&&r.result); t.onerror=()=>rej(t.error); t.onabort=()=>rej(t.error);
}));
const all=()=>tx("readonly",s=>s.getAll()).then(a=>a||[]);
const put=p=>tx("readwrite",s=>s.put(p));
const del=id=>tx("readwrite",s=>s.delete(id));

/* ---------- helpers ---------- */
const J=(s,d)=>{try{return s==null?d:JSON.parse(s)}catch(e){return d}};
const cfg=()=>{const c=J(localStorage.getItem("sync.cfg"),null);return c&&c.token&&c.repo?c:null};
const site=()=>{let s=(localStorage.getItem(SITE_KEY)||"").trim()||DEFAULT_SITE; try{s=JSON.parse(s)}catch(e){} return String(s).replace(/\/+$/,"")};
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const toBlob=(c,type,q)=>new Promise(r=>c.toBlob(r,type,q));
const rand=n=>Array.from(crypto.getRandomValues(new Uint8Array(n)),b=>b.toString(16).padStart(2,"0")).join("").slice(0,n*2);
const b64=blob=>new Promise((res,rej)=>{const f=new FileReader();f.onload=()=>res(String(f.result).split(",")[1]);f.onerror=()=>rej(f.error);f.readAsDataURL(blob)});
const toast=m=>{try{window.toast&&window.toast(m)}catch(e){}};

/* Re-draw = strip everything. Returns {blob, ext, thumb, w, h}. */
async function encode(file){
  const url=URL.createObjectURL(file);
  try{
    const img=await new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=()=>rej(new Error("This photo can't be read"));i.src=url});
    const w0=img.naturalWidth,h0=img.naturalHeight; if(!w0||!h0) throw new Error("This photo can't be read");
    const draw=(max,type,q)=>{
      const k=Math.min(1,max/Math.max(w0,h0)), w=Math.round(w0*k), h=Math.round(h0*k);
      const c=document.createElement("canvas"); c.width=w; c.height=h;
      const x=c.getContext("2d"); x.drawImage(img,0,0,w,h);
      return toBlob(c,type,q).then(b=>{c.width=c.height=0;return {b,w,h}});
    };
    let o=await draw(MAX,"image/webp",.88), ext="webp";
    if(!o.b||o.b.type!=="image/webp"){ o=await draw(MAX,"image/jpeg",.9); ext="jpg"; }   // Safari: no WebP encoder
    if(!o.b) throw new Error("This photo can't be converted");
    const t=await draw(THUMB,"image/jpeg",.7);
    return {blob:o.b,ext,thumb:t.b,w:o.w,h:o.h};
  } finally { URL.revokeObjectURL(url); }
}

/* ---------- GitHub (the same token as cloud sync) ---------- */
function gh(c,path,opt){
  opt=opt||{};
  return fetch("https://api.github.com/repos/"+c.repo+path,Object.assign({cache:"no-store"},opt,{headers:Object.assign({
    Authorization:"Bearer "+c.token,Accept:"application/vnd.github+json","X-GitHub-Api-Version":"2022-11-28"},opt.headers||{})}));
}
const jsonOpt=(method,body)=>({method,body:JSON.stringify(body),headers:{"Content-Type":"application/json"}});
function fail(r,what){return new Error(r.status===401?"Token not accepted":r.status===403?"Token has no write access to the repo":r.status===404?"Repo not found":what+" failed ("+r.status+")")}

/* Empty inbox = one parentless commit holding only a note. As a new branch, or forced over the old one: the photos
   are no longer in the branch's history. */
async function resetInbox(c,exists){
  const note="Photo inbox for the tour book. Photos wait here until the website has imported them, then this branch is emptied.\n";
  let r=await gh(c,"/git/trees",jsonOpt("POST",{tree:[{path:"README.md",mode:"100644",type:"blob",content:note}]})); if(!r.ok) throw fail(r,"Creating inbox");
  const tree=(await r.json()).sha;
  r=await gh(c,"/git/commits",jsonOpt("POST",{message:"Photo inbox",tree,parents:[]})); if(!r.ok) throw fail(r,"Creating inbox");
  const sha=(await r.json()).sha;
  r=exists ? await gh(c,"/git/refs/heads/"+BRANCH,jsonOpt("PATCH",{sha,force:true}))
           : await gh(c,"/git/refs",jsonOpt("POST",{ref:"refs/heads/"+BRANCH,sha}));
  if(!r.ok) throw fail(r,"Creating inbox");
  branchOk=true;
}
async function ensureBranch(c){
  if(branchOk) return;
  const r=await gh(c,"/git/ref/heads/"+BRANCH);
  if(r.ok){ branchOk=true; return; }
  if(r.status!==404) throw fail(r,"Checking inbox");
  await resetInbox(c,false);
}

/* ---------- upload, then empty the inbox once the site has the photos ---------- */
async function upload(){
  if(busy||!navigator.onLine) return;
  const c=cfg(); if(!c) return;
  busy=true; lastErr=""; paintAll();
  try{
    const todo=(await all()).filter(p=>p.state==="queued").sort((a,b)=>a.sort<b.sort?-1:1);
    for(const p of todo){
      await ensureBranch(c);
      const path="inbox/"+p.tour+"/"+p.sort+"-"+p.id+"."+p.ext;
      const r=await gh(c,"/contents/"+path,jsonOpt("PUT",{message:"Photo",branch:BRANCH,content:await b64(p.blob)}));
      if(!r.ok && r.status!==422) throw fail(r,"Uploading");   // 422 = this exact file is already there
      p.state="uploaded"; await put(p); paintAll();
    }
    await cleanup(c);
  }catch(e){ lastErr=e&&e.message||String(e); }
  finally{ busy=false; paintAll(); }
}
async function cleanup(c){
  const mine=(await all()).filter(p=>p.state==="uploaded");
  if(!mine.length) return;
  let ids;
  try{
    const r=await fetch(site()+"/wp-json/tourbook/v1/photo-ids",{cache:"no-store"});
    if(!r.ok) return;
    ids=new Set(((await r.json()).ids||[]).map(String));
  }catch(e){ return; }   // website not reachable (or not set up yet): try again next time
  // Empty the inbox only if EVERY photo in it (also from another phone) is already on the site.
  const r=await gh(c,"/git/trees/"+BRANCH+"?recursive=1");
  if(r.status===404||!r.ok) return;
  const files=((await r.json()).tree||[]).filter(n=>n.type==="blob"&&/^inbox\//.test(n.path));
  const flip=async()=>{ for(const p of mine) if(ids.has(p.id)){ p.state="onsite"; await put(p); } };
  if(!files.length){ await flip(); return; }
  const here=files.map(n=>(n.path.match(/-([a-f0-9]{12})\.(?:webp|jpg)$/)||[])[1]);
  if(here.every(id=>id&&ids.has(id))){ await resetInbox(c,true); toast("Photo inbox emptied"); }
  await flip();
}

/* ---------- adding photos ---------- */
async function add(tour,files){
  files=[...files].filter(f=>/^image\//.test(f.type)||/\.(jpe?g|png|heic|heif|webp)$/i.test(f.name));
  const flip=async()=>{ for(const p of mine) if(ids.has(p.id)){ p.state="onsite"; await put(p); } };
  if(!files.length){ await flip(); return; }
  let n=0, base=Date.now()*1000;
  for(const f of files){
    toast("Preparing photo "+(n+1)+" of "+files.length+"…");
    try{
      const e=await encode(f);
      await put({id:rand(6),tour,sort:(base+n).toString(36),ext:e.ext,blob:e.blob,thumb:e.thumb,w:e.w,h:e.h,state:"queued",at:Date.now()});
      n++;
    }catch(err){ toast(err.message||"A photo failed"); }
  }
  if(n) toast(n+" photo"+(n>1?"s":"")+" ready"+(cfg()?"":" (set up cloud sync to upload)"));
  await paintAll(); upload();
}

/* ---------- UI (the "Photos" card on a tour) ---------- */
let curTour=null, urls=[];
async function paintAll(){ if(curTour) await mount(curTour); }
async function mount(tour){
  curTour=tour;
  const box=document.getElementById("photoBox"); if(!box||box.dataset.tour!==tour) return;
  urls.forEach(u=>URL.revokeObjectURL(u)); urls=[];
  let list=[]; try{ list=(await all()).filter(p=>p.tour===tour).sort((a,b)=>a.sort<b.sort?-1:1); }catch(e){ box.innerHTML='<div class="small muted">Photos are not available in this browser.</div>'; return; }
  const q=list.filter(p=>p.state==="queued").length, up=list.filter(p=>p.state==="uploaded").length, on=list.filter(p=>p.state==="onsite").length;
  const parts=[];
  if(q) parts.push(q+" waiting to upload");
  if(up) parts.push(up+" in the photo inbox, arriving on the website");
  if(on) parts.push(on+" on the website (in the draft)");
  const grid=list.map(p=>{const u=URL.createObjectURL(p.thumb||p.blob);urls.push(u);
    return `<div style="position:relative"><img src="${u}" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px;display:block${p.state==="queued"?";opacity:.55":""}">${p.state==="queued"?`<button type="button" aria-label="Remove" data-rm="${p.id}" style="position:absolute;top:3px;right:3px;border:0;border-radius:50%;width:24px;height:24px;background:rgba(0,0,0,.6);color:#fff;font-size:14px;line-height:24px;padding:0">✕</button>`:""}</div>`}).join("");
  box.innerHTML=
    `<div class="row" style="gap:10px;align-items:center"><span class="grow small muted">${parts.length?esc(parts.join(" · ")):"Photos are cleaned of location and camera data on this phone, resized and sent to your tour book draft."}</span></div>`+
    (grid?`<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:10px 0">${grid}</div>`:"")+
    `<input type="file" id="photoIn" accept="image/*" multiple hidden>`+
    `<button type="button" class="btn block" style="margin-top:10px" data-pick>＋ Add photos</button>`+
    (q&&cfg()&&!busy?`<button type="button" class="btn block" style="margin-top:8px" data-up>Upload now</button>`:"")+
    (busy?`<div class="small muted" style="margin-top:8px">Uploading…</div>`:"")+
    (!cfg()?`<div class="small muted" style="margin-top:8px">Photos upload through cloud sync. <a href="../sync/">Set it up</a> first.</div>`:"")+
    (lastErr?`<div class="small" style="margin-top:8px;color:#d9534f">${esc(lastErr)}</div>`:"")+
    `<details style="margin-top:10px"><summary class="small muted">Website address</summary><input type="text" id="photoSite" value="${esc(site())}" style="margin-top:6px"><div class="small muted" style="margin-top:4px">Where the tour book runs. The app asks it which photos have arrived.</div></details>`;
  box.onclick=async e=>{
    if(e.target.closest("[data-pick]")) return box.querySelector("#photoIn").click();
    if(e.target.closest("[data-up]")) return upload();
    const rm=e.target.closest("[data-rm]"); if(rm){ await del(rm.dataset.rm); mount(tour); }
  };
  box.querySelector("#photoIn").onchange=e=>{const f=e.target.files; if(f&&f.length) add(tour,f); e.target.value=""};
  box.querySelector("#photoSite").onchange=e=>{ try{ localStorage.setItem(SITE_KEY,JSON.stringify(e.target.value.trim())); }catch(x){} };
}
async function dropTour(tour){ try{ for(const p of await all()) if(p.tour===tour) await del(p.id); }catch(e){} }

window.Photos={mount,dropTour,upload};
window.addEventListener("online",()=>setTimeout(upload,500));
window.addEventListener("sync:ok",()=>setTimeout(upload,300));
window.addEventListener("load",()=>setTimeout(upload,3000));
})();
