/* Cloud sync for all apps on this site.
   Saves each app's data as one JSON file in a PRIVATE GitHub repo of the user's,
   loads the newest save when an app opens, and saves back shortly after every change.
   The token and repo name live only in this browser (localStorage "sync.cfg"), never in this public repo.
   Usage: <script src="../sync.js" data-app="gels"></script> in <head>, before the app's own script. */
(function(){
"use strict";
const LS = window.localStorage;
const me = document.currentScript;
const APP = me && me.dataset.app;
const ROOT = new URL("./", me ? me.src : location.href).href;
const APPS = {
  packing:      {name:"Packing lists", file:"packing.json",    pre:["pk."]},
  gels:         {name:"Gel Lab",       file:"gel-lab.json",    pre:["gel."]},
  "race-notes": {name:"Race Notes",    file:"race-notes.json", pre:["rn."], skip:["rn.draft"], idb:["races","notes","lessons"]},
  debrief:      {name:"Tour debrief",  file:"debrief.json",    pre:["avy."], skip:["avy.draft.v1","avy.nolio.key"], strict:true},
};
const conf = APPS[APP];
const TOMB_DAYS = 120;
const MAX_DOC = 25*1024*1024;             // a cloud copy bigger than this is refused
const CHECK_MS = 10*60e3;                 // how long a "the repo is private" answer is trusted
/* Per-app rules registered by the app (the debrief app registers its schema): {validate(key,value), merge(localLs,remoteLs,now), secrets:[...], onReplaced(list)} */
let hooks = null;
const SECRET_RE = /(^|[._-])(key|token|secret|password|passwd|credential|auth|pat)s?([._-]|$)/i;
const BAD_KEYS = ["__proto__","constructor","prototype"];
const safeKey = k => typeof k==="string" && /^[A-Za-z0-9._-]{1,80}$/.test(k) && !BAD_KEYS.includes(k);
const isSecret = k => SECRET_RE.test(k) || !!(hooks&&hooks.secrets&&hooks.secrets.includes(k));
const safeId = s => /^[A-Za-z0-9_-]{1,64}$/.test(String(s));
/* object nesting with a dangerous key anywhere: refused */
function dangerous(v,d){ if(d>12) return true; if(Array.isArray(v)) return v.some(x=>x&&typeof x==="object"&&dangerous(x,d+1)); if(v&&typeof v==="object") return Object.keys(v).some(k=>BAD_KEYS.includes(k)||(v[k]&&typeof v[k]==="object"&&dangerous(v[k],d+1))); return false; }

const origSet = Storage.prototype.setItem, origRem = Storage.prototype.removeItem;
const rawGet = k => { try{ return LS.getItem(k); }catch(e){ return null; } };
const rawSet = (k,v) => { try{ origSet.call(LS,k,v); }catch(e){} };
const rawDel = k => { try{ origRem.call(LS,k); }catch(e){} };
const J = (s,d) => { try{ return s==null ? d : JSON.parse(s); }catch(e){ return d; } };
const cfg = () => { const c = J(rawGet("sync.cfg"), null); return c && c.token && c.repo ? c : null; };
const getSt = a => J(rawGet("sync.st."+a), {}) || {};
const putSt = (a,s) => rawSet("sync.st."+a, JSON.stringify(s));
/* Strict writes for applying a merged result: a failed write (storage full or blocked) must stop the run, never look like success. */
const mustSet = (k,v) => origSet.call(LS,k,v);
const mustDel = k => origRem.call(LS,k);
const mine = k => !!conf && safeKey(k) && conf.pre.some(p => String(k).startsWith(p)) && !(conf.skip||[]).includes(String(k)) && !isSecret(String(k));

/* canonical JSON (sorted keys) so equal data compares equal */
function canon(v){
  if(Array.isArray(v)) return "["+v.map(canon).join(",")+"]";
  if(v && typeof v==="object") return "{"+Object.keys(v).sort().filter(k=>v[k]!==undefined).map(k=>JSON.stringify(k)+":"+canon(v[k])).join(",")+"}";
  return JSON.stringify(v===undefined ? null : v);
}
const norm = s => { if(s==null) return null; try{ return canon(JSON.parse(s)); }catch(e){ return "raw:"+s; } };
const byId = arr => (arr||[]).slice().sort((a,b)=> String(a.id)<String(b.id) ? -1 : String(a.id)>String(b.id) ? 1 : 0);

/* ---------- change tracking ---------- */
let applying = false, timer = null;
function markLs(k){ if(applying) return; const s=getSt(APP); (s.dirty||(s.dirty={}))[k]=Date.now(); putSt(APP,s); soon(); }
if(conf){
  Storage.prototype.setItem = function(k,v){
    const track = this===LS && mine(k) && rawGet(k)!==String(v);
    origSet.call(this,k,v);
    if(track) markLs(String(k));
  };
  Storage.prototype.removeItem = function(k){
    const track = this===LS && mine(k) && rawGet(k)!==null;
    origRem.call(this,k);
    if(track) markLs(String(k));
  };
}
function soon(ms){ clearTimeout(timer); timer = setTimeout(()=>sync(), ms==null ? 4000 : ms); }

/* ---------- GitHub contents API ---------- */
const b64enc = str => { const b=new TextEncoder().encode(str); let s=""; for(let i=0;i<b.length;i+=0x8000) s+=String.fromCharCode.apply(null, b.subarray(i,i+0x8000)); return btoa(s); };
const b64dec = s => { const bin=atob(s.replace(/\s/g,"")); const b=new Uint8Array(bin.length); for(let i=0;i<bin.length;i++) b[i]=bin.charCodeAt(i); return new TextDecoder().decode(b); };
function api(c, path, opt){
  opt = opt||{};
  return fetch("https://api.github.com/repos/"+c.repo+path, Object.assign({cache:"no-store", credentials:"omit", referrerPolicy:"no-referrer"}, opt, {headers:Object.assign({
    Authorization:"Bearer "+c.token, Accept:"application/vnd.github+json", "X-GitHub-Api-Version":"2022-11-28"}, opt.headers||{})})).then(r => { noteToken(r); return r; });
}
/* GitHub tells every call when the token expires (fine-grained tokens) and whether it is a broad classic token. */
function noteToken(r){
  try{
    const exp = r.headers.get("github-authentication-token-expiration");
    const classic = r.headers.has("x-oauth-scopes");
    const st = J(rawGet("sync.tok"), {}) || {};
    const next = {exp: exp ? new Date(exp.replace(" UTC","Z").replace(" ","T")).getTime() || 0 : 0, classic, at: Date.now()};
    if(!st.at || st.exp!==next.exp || st.classic!==next.classic) rawSet("sync.tok", JSON.stringify(next));
  }catch(e){}
}
function httpErr(r, what){
  const m = r.status===401 ? "Token not accepted (expired or wrong?)"
          : r.status===403 ? "Token has no write access to this repo"
          : r.status===404 ? "Repo not found, or the token can't see it"
          : what+" failed ("+r.status+")";
  const e = new Error(m); e.status = r.status; return e;
}
/* The repo must stay private. Checked before every sync that is not within CHECK_MS of a good answer, and by photo uploads. */
async function checkPrivate(c, force){
  const s = getSt("_vis");
  if(!force && s.repo===c.repo && s.ok && Date.now()-s.at < CHECK_MS) return;
  const r = await api(c, "");
  if(!r.ok) throw httpErr(r, "Checking the repo");
  const j = await r.json();
  if(j.private!==true){
    putSt("_vis", {repo:c.repo, ok:false, at:Date.now()});
    const e = new Error("The sync repo is PUBLIC now, so syncing is paused. Make it private on GitHub to continue."); e.pub = true; throw e;
  }
  putSt("_vis", {repo:c.repo, ok:true, at:Date.now()});
}
async function readRemote(c, file){
  const r = await api(c, "/contents/"+file);
  if(r.status===404){
    const repo = await api(c, ""); // tell "file not there yet" apart from "no access"
    if(!repo.ok) throw httpErr(repo, "Reading");
    return {sha:null, doc:null};
  }
  if(!r.ok) throw httpErr(r, "Reading");
  const m = await r.json();
  if(typeof m.size==="number" && m.size>MAX_DOC) throw new Error("The cloud copy is too large (over 25 MB), sync paused");
  let text;
  if(m.encoding==="base64" && m.content) text = b64dec(m.content);
  else { const r2 = await api(c, "/contents/"+file, {headers:{Accept:"application/vnd.github.raw"}}); if(!r2.ok) throw httpErr(r2,"Reading"); text = await r2.text(); }
  if(text.length>MAX_DOC) throw new Error("The cloud copy is too large (over 25 MB), sync paused");
  let doc; try{ doc = JSON.parse(text); }catch(e){ doc = undefined; }
  return {sha:m.sha, doc, text};
}
async function writeRemote(c, file, doc, sha){
  const when = new Date().toLocaleString("en-GB",{day:"numeric",month:"short",hour:"2-digit",minute:"2-digit"});
  const body = {message:conf.name+" · "+when, content:b64enc(JSON.stringify(doc,null,1))};
  if(sha) body.sha = sha;
  const r = await api(c, "/contents/"+file, {method:"PUT", body:JSON.stringify(body), headers:{"Content-Type":"application/json"}});
  if(r.status===409 || (r.status===422 && sha)){ const e=new Error("conflict"); e.conflict=true; throw e; }
  if(!r.ok) throw httpErr(r, "Saving");
  return (await r.json()).content.sha;
}

/* ---------- the cloud copy is untrusted input ----------
   Whatever is in the repo file (an old version, a hand edit, something a stolen token wrote) is checked before it touches
   this device: allowed keys only, no dangerous object keys, no credentials, and the app's own schema when it registered one.
   A file that is not a valid backup is NEVER overwritten silently: sync stops with a message instead. */
function cleanRemote(doc){
  if(doc===null) return null;                                   // no file yet
  if(!doc || typeof doc!=="object" || Array.isArray(doc) || doc.app!==APP) throw new Error("The cloud copy is damaged or from another app, sync paused (nothing was changed)");
  const out = {app:APP, data:{}, raw:{}, t:{}, idb:null, tomb:null};
  const dd = doc.data && typeof doc.data==="object" && !Array.isArray(doc.data) ? doc.data : {};
  for(const k of Object.keys(dd)){
    if(!mine(k)) continue;
    const v = dd[k];
    if(!(hooks && hooks.validate) && dangerous(v,0)) continue;   // with an app schema, each record is checked (and refused) on its own
    if(hooks && hooks.validate){ const c = hooks.validate(k, v); if(c===undefined) continue; out.data[k] = c; }
    else if(conf.strict) continue;
    else out.data[k] = v;
  }
  const rw = doc.raw && typeof doc.raw==="object" && !Array.isArray(doc.raw) ? doc.raw : {};
  if(!conf.strict) for(const k of Object.keys(rw)) if(mine(k) && typeof rw[k]==="string" && rw[k].length<2e6) out.raw[k] = rw[k];
  const tt = doc.t && typeof doc.t==="object" && !Array.isArray(doc.t) ? doc.t : {};
  for(const k of Object.keys(tt)) if(safeKey(k) && Number.isFinite(tt[k]) && tt[k]>=0) out.t[k] = tt[k];
  if(conf.idb){
    out.idb = {}; out.tomb = {};
    for(const s of conf.idb){
      const arrIn = doc.idb && Array.isArray(doc.idb[s]) ? doc.idb[s] : [];
      out.idb[s] = arrIn.filter(x => x && typeof x==="object" && safeId(x.id) && !dangerous(x,0)).slice(0,20000);
      const tm = doc.tomb && doc.tomb[s] && typeof doc.tomb[s]==="object" ? doc.tomb[s] : {};
      out.tomb[s] = {}; for(const id of Object.keys(tm)) if(safeId(id) && Number.isFinite(tm[id])) out.tomb[s][id] = tm[id];
    }
  }
  return out;
}

/* ---------- local snapshot, merge, apply ---------- */
let adapter = null;
async function snapshot(){
  const ls = {};
  for(let i=0;i<LS.length;i++){ const k=LS.key(i); if(mine(k)) ls[k]=LS.getItem(k); }
  const idb = conf.idb ? await adapter.export() : {};
  return {ls, idb};
}
function docLs(doc){
  const o = {};
  if(doc){ for(const k of Object.keys(doc.data||{})) if(safeKey(k)) o[k]=JSON.stringify(doc.data[k]); for(const k of Object.keys(doc.raw||{})) if(safeKey(k)) o[k]=doc.raw[k]; }
  return o;
}
function merge(local, remote, st, first){
  const now = Date.now(), old = now - TOMB_DAYS*864e5;
  const out = {ls:docLs(remote), t:Object.assign({}, remote&&remote.t), idb:{}, tomb:{}};
  for(const k in out.ls) if(!mine(k)) delete out.ls[k];
  const dirty = st.dirty||{};
  if(first) for(const k in local.ls) if(!(k in out.ls) && !(k in out.t)){ out.ls[k]=local.ls[k]; out.t[k]=dirty[k]||now; }
  for(const k in dirty){
    if(!mine(k) || (first && k in out.ls) || (out.t[k]||0) > dirty[k]) continue;   // remote is newer
    if(k in local.ls) out.ls[k]=local.ls[k]; else delete out.ls[k];
    out.t[k]=dirty[k];
  }
  let replaced = [];
  if(hooks && hooks.merge){   // record-level merge (e.g. tour by tour) instead of "last write wins" for the whole key
    const r = hooks.merge(local.ls, docLs(remote), now);
    for(const k in r.ls){ if(!mine(k)) continue; if(remote && docLs(remote)[k]!==r.ls[k]) out.t[k]=now; else if(!(k in out.t)) out.t[k]=now; out.ls[k]=r.ls[k]; }
    replaced = r.replaced||[];
  }
  out.replaced = replaced;
  for(const k in out.t) if(!(k in out.ls) && out.t[k] < old) delete out.t[k];
  for(const s of conf.idb||[]){
    const rem = new Map(((remote&&remote.idb||{})[s]||[]).map(x=>[String(x.id),x]));
    const tomb = Object.assign({}, (remote&&remote.tomb||{})[s]);
    const loc = new Map((local.idb[s]||[]).map(x=>[String(x.id),x]));
    const d = (st.idirty||{})[s]||{};
    if(first) for(const [id,x] of loc) if(!rem.has(id) && !tomb[id]) rem.set(id,x);
    for(const id in d){
      if(first && rem.has(id)) continue;
      if(loc.has(id)){ rem.set(id, loc.get(id)); delete tomb[id]; }
      else { rem.delete(id); tomb[id]=d[id]; }
    }
    for(const id in tomb) if(tomb[id] < old) delete tomb[id];
    out.idb[s] = byId([...rem.values()]); out.tomb[s] = tomb;
  }
  return out;
}
function toDoc(m){
  const doc = {app:APP, saved:new Date().toISOString(), data:{}, raw:{}, t:m.t};
  for(const k of Object.keys(m.ls).sort()){ const v=m.ls[k]; try{ doc.data[k]=JSON.parse(v); }catch(e){ doc.raw[k]=v; } }
  if(conf.idb){ doc.idb=m.idb; doc.tomb=m.tomb; doc.note="Audio recordings are not synced, only text."; }
  return doc;
}
const sameDoc = (a,b) => !!b && ["data","raw","t","idb","tomb"].every(k => canon(a[k]||{})===canon(b[k]||{}));
/* Writes the merged result into this device. Returns whether anything changed. Throws on failure; the caller restores change tracking. */
async function applyLocal(m, local){
  let changed = false;
  applying = true;
  if(m.replaced && m.replaced.length && hooks && hooks.onReplaced) try{ hooks.onReplaced(m.replaced); }catch(e){}   // keep what is about to be overwritten
  for(const k in m.ls) if(norm(local.ls[k])!==norm(m.ls[k])){ mustSet(k, m.ls[k]); changed=true; }
  for(const k in local.ls) if(!(k in m.ls)){ mustDel(k); changed=true; }
  if(conf.idb && conf.idb.some(s => canon(byId(local.idb[s]))!==canon(m.idb[s]))){ await adapter.import(m.idb); changed=true; }
  return changed;
}
function clearDirty(s, upTo){
  for(const k in s.dirty||{}) if(s.dirty[k] <= upTo) delete s.dirty[k];
  for(const st in s.idirty||{}){ for(const id in s.idirty[st]) if(s.idirty[st][id] <= upTo) delete s.idirty[st][id]; }
}
const pending = s => Object.keys(s.dirty||{}).length + Object.values(s.idirty||{}).reduce((n,o)=>n+Object.keys(o).length, 0);

/* ---------- the sync run ---------- */
let busy = null, again = false, lastCheck = 0;
function sync(){
  if(!conf) return Promise.resolve();
  if(busy){ again = true; return busy; }
  busy = run().catch(e => { const s=getSt(APP); s.err=e.message||String(e); s.errAt=Date.now(); putSt(APP,s); status(navigator.onLine ? "err" : "offline"); })
    .finally(() => { busy = null; if(again){ again=false; soon(500); } });
  return busy;
}
async function run(){
  const c = cfg();
  if(!c){ status("off"); return; }
  if(conf.idb && !adapter){ return; }
  if(!navigator.onLine){ status("offline"); return; }
  status("busy");
  lastCheck = Date.now();
  await checkPrivate(c);
  for(let attempt=0; attempt<3; attempt++){
    const st = getSt(APP), t0 = Date.now(), first = !st.sha;
    const {sha, doc:rawRemote} = await readRemote(c, conf.file);
    const remote = cleanRemote(rawRemote);
    if(!first && sha && sha===st.sha && !pending(st) && sameDoc(toDoc(remote?docMerged(remote):{ls:{},t:{},idb:{},tomb:{}}), rawRemote)){ st.at=Date.now(); delete st.err; putSt(APP,st); status("ok"); fire(); return; }
    const local = await snapshot();
    const m = merge(local, remote, st, first);
    const doc = toDoc(m);
    let newSha = sha;
    // 1. save to the cloud first; only then change this device, so a failed save leaves local data untouched
    if(!sameDoc(doc, rawRemote)){
      try{ await checkPrivate(c, true); newSha = await writeRemote(c, conf.file, doc, sha); }
      catch(e){ if(e.conflict) continue; throw e; }
    }
    // 2. apply the merged result locally. Tracking stays paused only if a reload is really coming.
    let changed = false, reloading = false;
    try{
      changed = await applyLocal(m, local);
      const s2 = getSt(APP); clearDirty(s2, t0); s2.sha=newSha; s2.at=Date.now(); delete s2.err; mustSet("sync.st."+APP, JSON.stringify(s2));   // if this cannot be stored the run fails and dirty marks stay
      status("ok"); fire();
      if(changed){ reloading = reloadSoon(); if(!reloading){ applying=false; try{ window.dispatchEvent(new Event("sync:applied")); }catch(e){} } }   // no reload (loop guard): the app must re-read its data
    } finally { if(!reloading) applying = false; }
    return;
  }
  throw new Error("Kept clashing with another device, will retry");
}
// remote copy as it would look if nothing was merged (used to detect "nothing to do")
function docMerged(remote){ return {ls:docLs(remote), t:remote.t||{}, idb:remote.idb||{}, tomb:remote.tomb||{}}; }
function fire(){ try{ window.dispatchEvent(new Event("sync:ok")); }catch(e){} }   // lets an app react after a good sync (Debrief photo upload)
function reloadSoon(){   // returns true when a reload was started
  const n = +(sessionStorage.getItem("sync.reloads")||0), t = +(sessionStorage.getItem("sync.reloadT")||0);
  const recent = Date.now()-t < 30000;
  if(recent && n>=2) return false;   // safety net against reload loops
  sessionStorage.setItem("sync.reloads", recent ? n+1 : 1); sessionStorage.setItem("sync.reloadT", Date.now());
  location.reload();
  return true;
}

/* ---------- status chip next to "‹ All apps" ---------- */
let state = "idle";
const LABEL = {off:"☁︎ Set up sync", busy:"☁︎ Syncing…", ok:"☁︎ Synced", offline:"☁︎ Offline, syncs later", err:"⚠︎ Sync problem", idle:"☁︎"};
function status(s){ state = s; paint(); }
function paint(){
  if(!conf) return;
  const hub = document.querySelector(".hub-link"); if(!hub) return;
  let el = document.getElementById("syncChip");
  if(!el){ el = document.createElement("a"); el.id = "syncChip"; el.href = ROOT+"sync/"; el.style.cssText = "display:inline-block;margin-left:14px;font-size:13px;font-weight:600;color:inherit;opacity:.55;text-decoration:none;white-space:nowrap"; }
  if(el.previousElementSibling!==hub){ hub.after(el); el.style.padding = hub.style.padding; }
  const s = state==="ok" && pending(getSt(APP)) ? "busy" : state;
  if(el.textContent!==LABEL[s]) el.textContent = LABEL[s];
  el.style.color = s==="err" ? "#d9534f" : "inherit";
}

/* ---------- public API (used by Race Notes and the /sync/ page) ---------- */
window.Sync = {
  apps: APPS,
  register(h){ hooks = h; },
  checkPrivate(c){ return checkPrivate(c||cfg(), true); },   // photo uploads call this before sending anything
  adapter(a){ adapter = a; },
  idbChanged(store, id){
    if(!conf || !conf.idb || !conf.idb.includes(store) || applying) return;
    const s = getSt(APP); const d = (s.idirty||(s.idirty={})); (d[store]||(d[store]={}))[String(id)] = Date.now(); putSt(APP,s); soon();
  },
  now(){ return sync(); },
};
if(!conf) return;

/* ---------- triggers ---------- */
document.addEventListener("DOMContentLoaded", () => { paint(); new MutationObserver(() => { if(!document.getElementById("syncChip")) paint(); }).observe(document.body, {childList:true, subtree:true}); });
window.addEventListener("load", () => { status(cfg() ? "idle" : "off"); sync(); });
window.addEventListener("online", () => soon(300));
document.addEventListener("visibilitychange", () => {
  if(document.visibilityState==="hidden"){ if(pending(getSt(APP))) soon(0); }
  else if(Date.now()-lastCheck > 20000) soon(200);
});
})();
