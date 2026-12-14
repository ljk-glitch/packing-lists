/* Tour photos for the debrief app.
   Add photos on the phone -> every photo is re-drawn on a canvas (this removes ALL metadata: GPS, camera, time),
   shrunk to 3000 px on the long side and saved as WebP (JPEG if Safari cannot make WebP). It is kept in this phone's
   IndexedDB until it is uploaded to the "photo-inbox" branch of the private sync repo. The tour book plugin collects
   the photos from there. Once the website confirms a photo (its id AND the content fingerprint match), that file is
   removed from the inbox with a normal commit that never touches photos uploaded in the meantime. The photo bytes stay in
   the branch's Git history (and in GitHub's copy) until you delete the "photo-inbox" branch on GitHub.
   Uses the repo + token of cloud sync (localStorage "sync.cfg"). Nothing raw ever leaves the phone. */
(function(){
"use strict";
const MAX=3000, THUMB=320, MAX_FILE=40*1024*1024, MAX_PIXELS=120e6, ACK_BATCH=40, BRANCH="photo-inbox", SITE_KEY="avy.photoSite", DEFAULT_SITE="https://loriskaufmann.ch";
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
/* the website address: https origin only (no credentials, port or path); anything else falls back to the default */
const origin=v=>{try{const u=new URL(String(v).trim());return u.protocol==="https:"&&!u.username&&!u.password&&!u.port&&(u.pathname==="/"||u.pathname==="")&&!u.search&&!u.hash?u.origin:""}catch(e){return""}};
const site=()=>{let s=localStorage.getItem(SITE_KEY)||""; try{s=JSON.parse(s)}catch(e){} return origin(s)||DEFAULT_SITE};
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const toBlob=(c,type,q)=>new Promise(r=>c.toBlob(r,type,q));
const rand=n=>Array.from(crypto.getRandomValues(new Uint8Array(n)),b=>b.toString(16).padStart(2,"0")).join("").slice(0,n*2);
const b64=blob=>new Promise((res,rej)=>{const f=new FileReader();f.onload=()=>res(String(f.result).split(",")[1]);f.onerror=()=>rej(f.error);f.readAsDataURL(blob)});
const toast=m=>{try{window.toast&&window.toast(m)}catch(e){}};

/* Re-draw = strip everything. Returns {blob, ext, thumb, w, h}. */
async function encode(file){
  const url=URL.createObjectURL(file);
  try{
    if(file.size>MAX_FILE) throw new Error("This photo is too large (over 40 MB)");
    const img=await new Promise((res,rej)=>{const i=new Image();i.onload=()=>res(i);i.onerror=()=>rej(new Error("This photo can't be read"));i.src=url});
    const w0=img.naturalWidth,h0=img.naturalHeight; if(!w0||!h0) throw new Error("This photo can't be read");
    if(w0*h0>MAX_PIXELS) throw new Error("This photo has too many pixels (over 120 megapixels)");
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
  return fetch("https://api.github.com/repos/"+c.repo+path,Object.assign({cache:"no-store",credentials:"omit",referrerPolicy:"no-referrer"},opt,{headers:Object.assign({
    Authorization:"Bearer "+c.token,Accept:"application/vnd.github+json","X-GitHub-Api-Version":"2022-11-28"},opt.headers||{})}));
}
const jsonOpt=(method,body)=>({method,body:JSON.stringify(body),headers:{"Content-Type":"application/json"}});
function fail(r,what){return new Error(r.status===401?"Token not accepted":r.status===403?"Token has no write access to the repo":r.status===404?"Repo not found":what+" failed ("+r.status+")")}

/* The inbox starts as one parentless commit holding only a note. Nothing is ever force-pushed. */
async function createInbox(c){
  const note="Photo inbox for the tour book. Photos wait here until the website has imported them, then they are removed.\n";
  let r=await gh(c,"/git/trees",jsonOpt("POST",{tree:[{path:"README.md",mode:"100644",type:"blob",content:note}]})); if(!r.ok) throw fail(r,"Creating inbox");
  const tree=(await r.json()).sha;
  r=await gh(c,"/git/commits",jsonOpt("POST",{message:"Photo inbox",tree,parents:[]})); if(!r.ok) throw fail(r,"Creating inbox");
  const sha=(await r.json()).sha;
  r=await gh(c,"/git/refs",jsonOpt("POST",{ref:"refs/heads/"+BRANCH,sha}));
  if(!r.ok&&r.status!==422) throw fail(r,"Creating inbox");   // 422: another device created it a moment ago, fine
  branchOk=true;
}
async function ensureBranch(c){
  if(branchOk) return;
  const r=await gh(c,"/git/ref/heads/"+BRANCH);
  if(r.ok){ branchOk=true; return; }
  if(r.status!==404) throw fail(r,"Checking inbox");
  await createInbox(c);
}

/* git's own fingerprint of a file ("blob <size>\0<bytes>", SHA-1): the same value GitHub lists and the website computes */
async function gitSha(blob){
  const buf=new Uint8Array(await blob.arrayBuffer()), head=new TextEncoder().encode("blob "+buf.length+"\0");
  const all=new Uint8Array(head.length+buf.length); all.set(head); all.set(buf,head.length);
  return Array.from(new Uint8Array(await crypto.subtle.digest("SHA-1",all)),b=>b.toString(16).padStart(2,"0")).join("");
}

/* One photo into the inbox. "Already exists" is only success when the file there is byte-for-byte this photo. */
async function putPhoto(c,p){
  const path="inbox/"+p.tour+"/"+p.sort+"-"+p.id+"."+p.ext, body=jsonOpt("PUT",{message:"Photo",branch:BRANCH,content:await b64(p.blob)});
  for(let attempt=0;attempt<3;attempt++){
    const r=await gh(c,"/contents/"+path,body);
    if(r.ok) return;
    if(r.status===409){ await new Promise(res=>setTimeout(res,400*(attempt+1))); continue; }   // the branch moved under us (another upload): try again
    if(r.status===422){
      const ex=await gh(c,"/contents/"+path+"?ref="+BRANCH);
      if(ex.ok){
        const j=await ex.json();
        if(j&&j.sha===await gitSha(p.blob)) return;                       // this exact photo is already there
        throw new Error("A different file with the same name is already in the inbox");
      }
      let msg=""; try{ msg=(await r.json()).message||"" }catch(e){}
      throw new Error("GitHub refused the photo (422)"+(msg?": "+String(msg).slice(0,120):""));
    }
    throw fail(r,"Uploading");
  }
  throw new Error("Uploading kept clashing with another upload, will retry");
}

/* ---------- upload, then clean up what the website has confirmed ---------- */
async function upload(){
  if(busy||!navigator.onLine) return;
  const c=cfg(); if(!c) return;
  busy=true; lastErr=""; paintAll();
  try{
    const todo=(await all()).filter(p=>p.state==="queued").sort((a,b)=>a.sort<b.sort?-1:1);
    if(todo.length||localStorage.getItem(CLEAN_FLAG)||(await all()).some(p=>p.state==="uploaded")){
      if(window.Sync&&Sync.checkPrivate) await Sync.checkPrivate(c);   // never send photos if the repo went public
    }
    for(const p of todo){
      await ensureBranch(c);
      await putPhoto(c,p);
      p.state="uploaded"; await put(p); paintAll();
    }
    await cleanup(c);
  }catch(e){ lastErr=e&&e.message||String(e); }
  finally{ busy=false; paintAll(); }
}
/* Ask the website about specific photo ids (it never lists them). Each answer is {id: git fingerprint of what it imported}. */
async function ackFetch(ids){
  const out={};
  for(let i=0;i<ids.length;i+=ACK_BATCH){
    const r=await fetch(site()+"/wp-json/tourbook/v1/photo-ack?ids="+ids.slice(i,i+ACK_BATCH).join(","),{cache:"no-store",credentials:"omit",referrerPolicy:"no-referrer"});
    if(!r.ok||!/json/i.test(r.headers.get("content-type")||"")) throw new Error("The website did not answer the photo check (is the tour book plugin up to date?)");
    const j=await r.json(), a=j&&j.ack;
    if(!a||typeof a!=="object"||Array.isArray(a)) throw new Error("The website sent an unexpected answer to the photo check");
    for(const k of Object.keys(a)) if(/^[a-f0-9]{12}$/.test(k)&&typeof a[k]==="string"&&/^[a-f0-9]{40}$/.test(a[k])&&ids.includes(k)) out[k]=a[k];
  }
  return out;
}
/* Removes from the inbox only the files the website has confirmed (same id, same fingerprint), in one ordinary commit on top of
   the head we looked at. If anything was uploaded meanwhile the update is refused and nothing is lost; the next run tries again. */
const CLEAN_FLAG="photos.cleanPending";   // device-only
async function cleanup(c){
  const mine=(await all()).filter(p=>p.state==="uploaded");
  if(!mine.length&&!localStorage.getItem(CLEAN_FLAG)) return;   // nothing waiting, and no earlier removal left unfinished
  let r=await gh(c,"/git/ref/heads/"+BRANCH); if(r.status===404||!r.ok) return;
  const head=(await r.json()).object.sha;
  r=await gh(c,"/git/commits/"+head); if(!r.ok) return;
  const base=(await r.json()).tree.sha;
  r=await gh(c,"/git/trees/"+base+"?recursive=1"); if(!r.ok) return;
  const t=await r.json(); if(t.truncated) return;
  const files=(t.tree||[]).filter(n=>n.type==="blob"&&/^inbox\/[A-Za-z0-9_-]{1,40}\/[a-z0-9]{1,12}-[a-f0-9]{12}\.(?:webp|jpg)$/.test(n.path)).map(n=>({path:n.path,sha:n.sha,id:n.path.match(/-([a-f0-9]{12})\.(?:webp|jpg)$/)[1]}));
  let ack; try{ ack=await ackFetch([...new Set([...files.map(f=>f.id),...mine.map(p=>p.id)])]); }catch(e){ lastErr=e.message; return; }   // website unreachable / not set up yet: try again next time
  const done=files.filter(f=>ack[f.id]===f.sha);
  for(const p of mine){ const sha=p.sha||(p.sha=await gitSha(p.blob)); if(ack[p.id]===sha){ p.state="onsite"; await put(p); } }
  if(!done.length){ localStorage.removeItem(CLEAN_FLAG); return; }
  try{ localStorage.setItem(CLEAN_FLAG,"1"); }catch(e){}   // photos are confirmed on the site but still sit in the inbox: keep retrying on every run until the removal commit works
  r=await gh(c,"/git/trees",jsonOpt("POST",{base_tree:base,tree:done.map(f=>({path:f.path,mode:"100644",type:"blob",sha:null}))})); if(!r.ok) return;
  const tree=(await r.json()).sha;
  r=await gh(c,"/git/commits",jsonOpt("POST",{message:"Remove imported photos",tree,parents:[head]})); if(!r.ok) return;
  const commit=(await r.json()).sha;
  r=await gh(c,"/git/refs/heads/"+BRANCH,jsonOpt("PATCH",{sha:commit,force:false}));
  if(r.ok){ localStorage.removeItem(CLEAN_FLAG); toast("Imported photos removed from the inbox"); }
}

/* ---------- adding photos ---------- */
async function add(tour,files){
  files=[...files].filter(f=>/^image\//.test(f.type)||/\.(jpe?g|png|heic|heif|webp)$/i.test(f.name));
  if(!files.length) return;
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
    return `<div style="position:relative"><img src="${u}" alt="" style="width:100%;aspect-ratio:1;object-fit:cover;border-radius:8px;display:block${p.state==="queued"?";opacity:.55":""}">${p.state==="queued"?`<button type="button" aria-label="Remove" data-rm="${esc(p.id)}" style="position:absolute;top:3px;right:3px;border:0;border-radius:50%;width:24px;height:24px;background:rgba(0,0,0,.6);color:#fff;font-size:14px;line-height:24px;padding:0">✕</button>`:""}</div>`}).join("");
  box.innerHTML=
    `<div class="row" style="gap:10px;align-items:center"><span class="grow small muted">${parts.length?esc(parts.join(" · ")):"Photos are cleaned of location and camera data on this phone, resized and sent to your tour book draft."}</span></div>`+
    (grid?`<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:6px;margin:10px 0">${grid}</div>`:"")+
    `<p class="small" style="margin:8px 0">Add only photos cleared for public viewing. Uploads can start automatically. Anyone with the WordPress file link may see a photo, even on a draft.</p>`+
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
  box.querySelector("#photoSite").onchange=e=>{ try{ const o=origin(e.target.value); if(!o){ toast("The website address must be an https address like https://example.com"); e.target.value=site(); return; } localStorage.setItem(SITE_KEY,JSON.stringify(o)); }catch(x){} };
}
async function dropTour(tour){ try{ for(const p of await all()) if(p.tour===tour) await del(p.id); }catch(e){} }

window.Photos={mount,dropTour,upload,_t:{encode,gitSha,putPhoto,cleanup,ackFetch,origin}};
window.addEventListener("online",()=>setTimeout(upload,500));
window.addEventListener("sync:ok",()=>setTimeout(upload,300));
window.addEventListener("load",()=>setTimeout(upload,3000));
})();
