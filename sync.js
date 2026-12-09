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
  debrief:      {name:"Tour debrief",  file:"debrief.json",    pre:["avy."], skip:["avy.draft.v1"]},
};
const conf = APPS[APP];
const TOMB_DAYS = 120;

const origSet = Storage.prototype.setItem, origRem = Storage.prototype.removeItem;
const rawGet = k => { try{ return LS.getItem(k); }catch(e){ return null; } };
const rawSet = (k,v) => { try{ origSet.call(LS,k,v); }catch(e){} };
const rawDel = k => { try{ origRem.call(LS,k); }catch(e){} };
const J = (s,d) => { try{ return s==null ? d : JSON.parse(s); }catch(e){ return d; } };
const cfg = () => { const c = J(rawGet("sync.cfg"), null); return c && c.token && c.repo ? c : null; };
const getSt = a => J(rawGet("sync.st."+a), {}) || {};
const putSt = (a,s) => rawSet("sync.st."+a, JSON.stringify(s));
const mine = k => !!conf && conf.pre.some(p => String(k).startsWith(p)) && !(conf.skip||[]).includes(String(k));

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
  return fetch("https://api.github.com/repos/"+c.repo+path, Object.assign({cache:"no-store"}, opt, {headers:Object.assign({
    Authorization:"Bearer "+c.token, Accept:"application/vnd.github+json", "X-GitHub-Api-Version":"2022-11-28"}, opt.headers||{})}));
}
function httpErr(r, what){
  const m = r.status===401 ? "Token not accepted (expired or wrong?)"
          : r.status===403 ? "Token has no write access to this repo"
          : r.status===404 ? "Repo not found, or the token can't see it"
          : what+" failed ("+r.status+")";
  const e = new Error(m); e.status = r.status; return e;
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
  let text;
  if(m.encoding==="base64" && m.content) text = b64dec(m.content);
  else { const r2 = await api(c, "/contents/"+file, {headers:{Accept:"application/vnd.github.raw"}}); if(!r2.ok) throw httpErr(r2,"Reading"); text = await r2.text(); }
  return {sha:m.sha, doc:J(text, null)};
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
  if(doc){ for(const k in doc.data||{}) o[k]=JSON.stringify(doc.data[k]); for(const k in doc.raw||{}) o[k]=doc.raw[k]; }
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
async function applyLocal(m, local){
  let changed = false;
  applying = true;
  try{
    for(const k in m.ls) if(norm(local.ls[k])!==norm(m.ls[k])){ rawSet(k, m.ls[k]); changed=true; }
    for(const k in local.ls) if(!(k in m.ls)){ rawDel(k); changed=true; }
    if(conf.idb && conf.idb.some(s => canon(byId(local.idb[s]))!==canon(m.idb[s]))){ await adapter.import(m.idb); changed=true; }
  } finally { if(!changed) applying = false; }   // stay "applying" until the reload so stale app state can't be marked as a change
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
  for(let attempt=0; attempt<3; attempt++){
    const st = getSt(APP), t0 = Date.now(), first = !st.sha;
    const {sha, doc:remote} = await readRemote(c, conf.file);
    if(!first && sha && sha===st.sha && !pending(st)){ st.at=Date.now(); delete st.err; putSt(APP,st); status("ok"); fire(); return; }
    const local = await snapshot();
    const m = merge(local, remote, st, first);
    const changed = await applyLocal(m, local);
    const doc = toDoc(m);
    let newSha = sha;
    if(!sameDoc(doc, remote)){
      try{ newSha = await writeRemote(c, conf.file, doc, sha); }
      catch(e){ if(e.conflict) continue; throw e; }
    }
    const s2 = getSt(APP); clearDirty(s2, t0); s2.sha=newSha; s2.at=Date.now(); delete s2.err; putSt(APP,s2);
    status("ok"); fire();
    if(changed) reloadSoon();
    return;
  }
  throw new Error("Kept clashing with another device, will retry");
}
function fire(){ try{ window.dispatchEvent(new Event("sync:ok")); }catch(e){} }   // lets an app react after a good sync (Debrief photo upload)
function reloadSoon(){
  const n = +(sessionStorage.getItem("sync.reloads")||0), t = +(sessionStorage.getItem("sync.reloadT")||0);
  const recent = Date.now()-t < 30000;
  if(recent && n>=2){ applying=false; return; }   // safety net against reload loops
  sessionStorage.setItem("sync.reloads", recent ? n+1 : 1); sessionStorage.setItem("sync.reloadT", Date.now());
  location.reload();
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
