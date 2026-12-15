"use strict";
/* ---------- vocab (the allowed values live in schema.js, which also validates every record) ---------- */
const S=window.DebriefSchema;
const {ASPECTS,DANGER,PROBLEMS,WIND,VIS,TEMP,NEWSNOW,SIGNS,STEEP,TRAPS,GROUP,PLAN,GUT,VOICED,REASONS,TURN,HUMAN,OUTCOME,HINDSIGHT}=S.V;
const SLF_REGIONS=[["Waadtland & Freiburg", ["Préalpes vaudoises", "Pays-d'Enhaut", "Aigle - Leysin", "Bex - Villars", "Jaun", "Gruyère", "Vouvry", "Monthey - Val d'Illiez"]], ["Berner Oberland", ["Westliche Berner Voralpen", "Östliche Berner Voralpen", "Hohgant", "Niedersimmental", "Gstaad", "Wildhorn", "Lenk", "Iffigen", "Adelboden", "Engstligen", "Obersimmental", "Kandersteg", "Blüemlisalp", "Lauterbrunnen", "Jungfrau - Schilthorn", "Brienz - Interlaken", "Grindelwald", "Schreckhorn", "Hasliberg - Rosenlaui", "Guttannen", "Gadmertal", "Grimselpass"]], ["Zentralschweiz", ["Pilatus", "Schwarzenberg", "Glaubenberg", "Engelberg", "Melchtal", "Gersau", "Rothenthurm", "Ybrig", "Stoos", "Bisistal"]], ["Uri", ["Schächental", "Uri Rotstock", "Meiental", "Maderanertal", "Nördliches Urseren", "Südliches Urseren"]], ["Glarus", ["Glarus Nord", "Glarus Süd-Grosstal", "Glarus Süd-Sernftal", "Glarus Mitte"]], ["St. Gallen & Appenzell", ["Appenzeller Alpen", "Toggenburg", "Alpstein - Alvier", "Flumserberg", "Sarganserland", "Liechtenstein"]], ["Unterwallis", ["Emosson", "Génépi", "Val d'Entremont - Val Ferret", "Conthey - Fully", "Martigny - Verbier", "Haut Val de Bagnes", "Montana", "Val d'Hérens", "Arolla", "Val d'Anniviers", "Mountet"]], ["Oberwallis", ["Leukerbad - Lötschental", "Turtmanntal", "Konkordiagebiet", "Riederalp", "Leuk", "Untere Vispertäler", "Zermatt", "Saas Fee", "Monte Rosa", "Mattmark", "Nördliches Simplongebiet", "Südliches Simplongebiet", "Reckingen", "Binntal", "Nördliches Obergoms", "Südliches Obergoms"]], ["Nordbünden", ["Nördliches Prättigau", "Südliches Prättigau", "Westliche Silvretta", "Calanda", "Schanfigg", "Davos", "Flims"]], ["Surselva", ["Nördliches Tujetsch", "Südliches Tujetsch", "Val Sumvitg", "Obersaxen - Safiental", "Zervreila"]], ["Mittelbünden", ["Domleschg - Lenzerheide", "Schams", "Rheinwald", "Albulatal", "Savognin", "Avers", "Bivio"]], ["Engadin", ["Corvatsch", "Bernina", "Zuoz", "St. Moritz", "Val Chamuera", "Samnaun", "Östliche Silvretta", "Sur Tasna", "Val Suot", "Val dal Spöl", "Val S-charl"]], ["Bündner Südtäler", ["Val Bregaglia", "Alta Valposchiavo", "Bassa Valposchiavo", "Val Müstair"]], ["Tessin & Moesano", ["Val Bedretto", "Alta Leventina", "Val Blenio", "Alta Valle Maggia", "Bassa Leventina", "Bassa Valle Maggia", "Riviera", "Luganese", "Alto Moesano", "Basso Moesano"]], ["Jura", ["Saint-Cergue", "Vallée de Joux", "Yverdon - Bevaix", "Val de Travers", "Val de Ruz - Colombier", "Bienne - Neuchâtel", "Vallon de Saint-Imier"]]];
const REGION_RENAMED={"Vaud Prealps": "Préalpes vaudoises", "Pays d'Enhaut": "Pays-d'Enhaut", "Western Bernese Prealps": "Westliche Berner Voralpen", "Eastern Bernese Prealps": "Östliche Berner Voralpen", "Grimsel Pass": "Grimselpass", "Northern Urseren": "Nördliches Urseren", "Southern Urseren": "Südliches Urseren", "Northern Glarus": "Glarus Nord", "Southern Glarus-Grosstal": "Glarus Süd-Grosstal", "Southern Glarus-Sernftal": "Glarus Süd-Sernftal", "Central Glarus": "Glarus Mitte", "Appenzell Alps": "Appenzeller Alpen", "Konkordia region": "Konkordiagebiet", "Lower Visp valleys": "Untere Vispertäler", "Northern Simplon region": "Nördliches Simplongebiet", "Southern Simplon region": "Südliches Simplongebiet", "Northern Obergoms": "Nördliches Obergoms", "Southern Obergoms": "Südliches Obergoms", "Northern Prättigau": "Nördliches Prättigau", "Southern Prättigau": "Südliches Prättigau", "Western Silvretta": "Westliche Silvretta", "Eastern Silvretta": "Östliche Silvretta", "Northern Tujetsch": "Nördliches Tujetsch", "Southern Tujetsch": "Südliches Tujetsch", "Obersaxen - Safien Valley": "Obersaxen - Safiental", "Upper Valle Leventina": "Alta Leventina", "Lower Valle Leventina": "Bassa Leventina", "Upper Valle Maggia": "Alta Valle Maggia", "Lower Valle Maggia": "Bassa Valle Maggia", "Lugano area": "Luganese", "Upper Val Poschiavo": "Alta Valposchiavo", "Lower Val Poschiavo": "Bassa Valposchiavo"};

/* ---------- storage ---------- */
const APP_VER="debrief-v38"; // keep equal to the cache name in sw.js (tests/schema.test.js checks it); shown in the Data tab
const KEY=S.KEYS.tours, TOMBS=S.KEYS.tombs, DRAFT="avy.draft.v1", META=S.KEYS.meta, HIST="debrief.hist.v1", REJECT="debrief.rejected.v1";
/* Where a failure is shown: a toast, and a bar at the top of the Tours tab that stays until dismissed. */
const notes={};
function note(key,msg){ notes[key]=msg; try{toast(msg)}catch(e){} }
const ls={get(k,d){try{const v=localStorage.getItem(k);return v?JSON.parse(v):d}catch(e){return d}},
          set(k,v){try{localStorage.setItem(k,JSON.stringify(v));return true}
            catch(e){note("storage","This device's storage is full or blocked, so the last change was NOT saved. Export a backup and free some space.");return false}},
          del(k){try{localStorage.removeItem(k)}catch(e){}}};
// An unreadable store is never a first run. Keep its exact bytes and disable sync.
let protectedStore=false, loadedRaw=null, loadedTombs=null;
function protectStore(){
  protectedStore=true;
  const msg="Stored data could not be read. The original is unchanged. Saving and sync are paused. Preserve the local data before recovery.";
  note("rejected",msg);
  window.Sync?.pause(msg);
}
function loadTours(){
  let data;
  try{
    loadedRaw=localStorage.getItem(KEY);
    data=loadedRaw===null?[]:JSON.parse(loadedRaw);
    if(!Array.isArray(data)) throw new Error();
  }catch(e){protectStore();return []}
  if(data.some(S.needsStageReview)){
    protectStore();
    note("stages","Review primary stages, duplicate workout IDs and journey limits in a copy of the original before recovery.");
    return [];
  }
  const r=S.cleanTours(data);
  if(r.dropped){
    try{
      // Only normalize partially readable lists after securing a complete copy.
      const previous=localStorage.getItem(REJECT);
      if(previous!==null && previous!==loadedRaw) throw new Error();
      localStorage.setItem(REJECT,loadedRaw);
      if(!r.list.length || localStorage.getItem(REJECT)!==loadedRaw) throw new Error();
      note("rejected","Some stored tours could not be read. The full original was set aside on this device.");
    }catch(e){protectStore()}
  }
  return r.list;
}
function loadTombs(){
  try{
    loadedTombs=localStorage.getItem(TOMBS);
    const t=loadedTombs===null?{}:JSON.parse(loadedTombs);
    if(!t || typeof t!=="object" || Array.isArray(t)) throw new Error();
    return S.cleanTombs(t);
  }catch(e){protectStore(); return {}}
}
let tours=loadTours(), tombs=loadTombs();
tours.forEach(t=>{if(t.region&&REGION_RENAMED[t.region])t.region=REGION_RENAMED[t.region]});
if(!protectedStore && loadedRaw!==null && loadedRaw!==JSON.stringify(tours)){
  try{ const raw=JSON.stringify(tours); window.Sync.commit({[KEY]:raw}); loadedRaw=raw; }
  catch(e){protectStore()}
}
let meta=ls.get(META,{}); if(!meta||typeof meta!=="object"||Array.isArray(meta)) meta={};
// The in-memory list advances only after all related writes have succeeded.
function save(next=tours,deleted=tombs,copies=[],restoreIndex=-1,clearDraft=false){
  try{
    if(protectedStore) return protectStore(),false;
    if(localStorage.getItem(KEY)!==loadedRaw || localStorage.getItem(TOMBS)!==loadedTombs){
      note("storage","Data changed in another tab. This change was NOT saved. Keep your edits and reopen before retrying.");
      return false;
    }
    if(next.length>S.LIM.tours || copies.length>S.LIM.hist){
      note("storage","Too many records for a safe change. Back up first and work in smaller batches.");
      return false;
    }
    const writes={};
    if(copies.length || restoreIndex>=0){
      const h=S.readHistory();
      if(restoreIndex>=0) h.splice(restoreIndex,1);
      const merged=h.concat(copies).slice(-S.LIM.hist);
      writes[HIST]=JSON.stringify(merged);
    }
    writes[KEY]=JSON.stringify(next);
    writes[TOMBS]=JSON.stringify(deleted);
    if(clearDraft) writes[DRAFT]=null;
    window.Sync.commit(writes);
    loadedRaw=writes[KEY]; loadedTombs=writes[TOMBS];
    tours=next; tombs=deleted;
    delete notes.storage;
    return true;
  }catch(e){
    note("storage","Changes were NOT saved. Check device storage and recovery data before retrying.");
    return false;
  }
}
function saveMeta(){ ls.set(META,meta); }
try{ navigator.storage && navigator.storage.persist && navigator.storage.persist(); }catch(e){}
/* Deleted or replaced tours stay recoverable on this device (Data tab → Recently removed). */
const history=()=>S.cleanHistory(ls.get(HIST,[]));
const copyEntry=(rec,reason)=>({rec,reason,at:Date.now()});

/* ---------- helpers ---------- */
const $=s=>document.querySelector(s);
const esc=s=>String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
const uid=()=>Date.now().toString(36)+Math.random().toString(36).slice(2,7);
const today=()=>{const d=new Date();return d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0")};
const fmtDate=s=>{if(!s)return"";const d=new Date(s+"T12:00:00");return d.toLocaleDateString(undefined,{weekday:"short",day:"numeric",month:"short",year:"numeric"})};
const num=v=>{const x=parseFloat(String(v??"").replace(",","."));return isFinite(x)&&x>0?x:0};
const fmtM=v=>Math.round(v).toLocaleString("de-CH");
const fmtKm=v=>(Math.round(v*10)/10).toLocaleString("de-CH");
const pct=(a,b)=>b?Math.round(100*a/b):0;
const arr=v=>Array.isArray(v)?v:[];
function toast(msg){const t=$("#toast");t.textContent=msg;t.classList.add("show");clearTimeout(toast._t);toast._t=setTimeout(()=>t.classList.remove("show"),2200)}
function seasonOf(date){const d=new Date(date+"T12:00:00");const y=d.getFullYear();return d.getMonth()>=8?y:y-1} // season starts Sept
const seasonLabel=y=>y+"/"+String((y+1)%100).padStart(2,"0");
const steep35=t=>t.steep==="35"||t.steep==="40"||t.steep==="45";
const continued=t=>t.plan==="asplanned"||t.plan==="bigger";
const hadSigns=t=>arr(t.signs).some(s=>s!=="none");
function inCore(t){
  const a=arr(t.coreAspects), s=arr(t.aspects);
  if(!a.length||!s.length) return null;
  const hit=s.some(x=>a.includes(x));
  if(!hit) return false;
  if(t.coreElev&&t.maxElev) return Number(t.maxElev)>=Number(t.coreElev);
  return true;
}

/* ---------- routing ---------- */
let view={name:"tours"};
function go(name,arg){view={name,arg};render();window.scrollTo(0,0)}
$("#tabs").addEventListener("click",e=>{const b=e.target.closest("button");if(!b)return;
  const t=b.dataset.tab; if(t==="new") go("form",null); else go(t);});

function render(){
  document.querySelectorAll("#tabs button").forEach(b=>b.classList.toggle("on",b.dataset.tab===view.name));
  const app=$("#app");
  if(view.name==="tours") app.innerHTML=viewTours();
  else if(view.name==="form") { app.innerHTML=viewForm(view.arg,view.keep); bindForm(); }
  else if(view.name==="detail"){ app.innerHTML=viewDetail(view.arg); if(window.Photos) Photos.mount(view.arg); }
  else if(view.name==="patterns") app.innerHTML=viewPatterns();
  else if(view.name==="data") app.innerHTML=viewData();
}

/* ---------- tours list ---------- */
function badge(t){if(t.kind==="ride")return `<div class="badge na" title="Ride">🚴</div>`;if(t.kind==="run")return `<div class="badge na" title="Run / hike">🏃</div>`;const d=DANGER[t.danger];return d?`<div class="badge" style="background:${d.c}">${t.danger}${t.dangerSub==="+"?"+":t.dangerSub==="-"?"−":""}</div>`:`<div class="badge na">?</div>`}
function viewTours(){
  const list=[...tours].sort((a,b)=>(b.date||"").localeCompare(a.date||"")||(b.created||0)-(a.created||0));
  let h=`<a class="hub-link" href="../apps/" style="display:inline-block;padding:0 0 8px;font-size:14px;font-weight:600;color:inherit;opacity:.6;text-decoration:none">‹ All apps</a><div class="top"><div><h1>Tour debrief</h1><div class="sub">${tours.length?`${tours.length} tour${tours.length>1?"s":""} logged`:"Reflect after every tour"}</div></div></div>`;
  h+=noticeBar();
  const backup=backupNudge(); if(backup) h+=backup;
  h+=nolioBanner();
  if(!list.length){
    return h+`<div class="empty card"><svg viewBox="0 0 64 64"><path d="M6 52 L26 16 L35 30 L41 22 L58 52 Z" fill="var(--surface2)" stroke="var(--line)" stroke-width="2"/><path d="M26 16 L31 25 L27 23 L23 28 Z" fill="var(--warn)"/></svg>
      <h3 style="margin-top:10px">No debriefs yet</h3><p class="muted">After a tour, take three minutes: what did the bulletin say, what did you see, what did you decide, and why.</p>
      <button class="btn primary" data-act="newForm">Debrief a tour</button></div>`;
  }
  h+=`<input type="search" class="search" id="q" placeholder="Search tours and notes" data-input="filter" style="width:100%;min-height:44px;padding:10px 13px;border-radius:12px;border:1px solid var(--line);background:var(--surface2)">`;
  let lastSeason=null;
  for(const t of list){
    const s=t.date?seasonOf(t.date):null;
    if(s!==lastSeason){h+=`<h2 data-sh="${s}">Season ${s?seasonLabel(s):"undated"}</h2>`;lastSeason=s}
    const flags=[];
    if(t.outcome==="close"||t.outcome==="caught") flags.push(`<span class="flag">${OUTCOME[t.outcome]}</span>`);
    else if(t.hindsight==="no") flags.push(`<span class="flag w">Would change</span>`);
    const probs=arr(t.problems).map(p=>PROBLEMS[p]).join(", ");
    const hay=[t.name,t.region,t.partners,t.story,t.lesson,t.keyDecision,arr(t.peaks).map(p=>p.n).join(" ")].join(" ").toLowerCase();
    h+=`<button class="tour" data-hay="${esc(hay)}" data-season="${s}" data-act="detail" data-arg="${esc(t.id)}">${badge(t)}<div class="grow"><div class="row"><b class="grow ellipsis">${esc(t.name||"Untitled tour")}</b>${flags.join("")}</div>
      <div class="small muted ellipsis">${fmtDate(t.date)}${t.dateEnd?" – "+fmtDate(t.dateEnd):""}${t.region?" · "+esc(t.region):""}${num(t.gain)?" · ↑"+fmtM(num(t.gain))+" m":""}${probs?" · "+probs:""}</div></div></button>`;
  }
  return h;
}
function filterTours(q){
  q=q.trim().toLowerCase();const shown=new Set();
  document.querySelectorAll(".tour").forEach(b=>{const on=!q||b.dataset.hay.includes(q);b.classList.toggle("hidden",!on);if(on)shown.add(b.dataset.season)});
  document.querySelectorAll("[data-sh]").forEach(h=>h.classList.toggle("hidden",!shown.has(h.dataset.sh)));
}
function backupNudge(){
  if(tours.length<3) return "";
  const last=meta.lastExport||0, days=Math.floor((Date.now()-last)/864e5);
  const newer=tours.some(t=>(t.updated||t.created||0)>last);
  if(!newer||(last&&days<21)) return "";
  return `<div class="note row" style="margin-bottom:12px"><span class="grow">${last?`Last backup ${days} days ago.`:"No backup yet."} Safari can clear site data, so export a copy now and then.</span><button class="btn" data-act="export">Back up</button></div>`;
}

/* ---------- form ---------- */
let F={}; // working copy
function blank(){return{id:null,date:today(),name:"",region:"",group:"",partners:"",danger:null,dangerSub:"",problems:[],coreAspects:[],coreElev:"",
  wind:"",vis:"",temp:"",newsnow:"",signs:[],aspects:[],maxElev:"",dist:"",gain:"",steep:"",traps:[],plan:"",keyDecision:"",gut:"",voiced:"",human:[],reasons:[],turnReasons:[],outcome:"",story:"",hindsight:"",lesson:"",dur:"",nolio:"",startCity:"",trk:null,kind:"",peaks:[],peakNear:null,stages:[],dateEnd:"",regions:[],passes:[]}}
function chips(key,opts,multi,extraCls=""){
  return `<div class="chips" data-key="${key}" data-multi="${multi?1:0}">`+Object.entries(opts).map(([v,l])=>{
    const on=multi?arr(F[key]).includes(v):String(F[key])===v;
    return `<button type="button" class="chip ${extraCls}${on?" on":""}" data-v="${v}">${l}</button>`}).join("")+`</div>`;
}
function dangerChips(){
  let h=`<div class="chips" data-key="danger" data-multi="0">`;
  for(let i=1;i<=5;i++){const on=String(F.danger)===String(i);h+=`<button type="button" class="chip dl${on?" on":""}" data-v="${i}" ${on?`style="background:${DANGER[i].c}"`:""}>${i}<small>${DANGER[i].n}</small></button>`}
  return h+`</div>`;
}
function rose(key,cls){
  const sel=arr(F[key]);let p="";
  ASPECTS.forEach((a,i)=>{
    const a0=(i*45-22.5-90)*Math.PI/180,a1=(i*45+22.5-90)*Math.PI/180,r=56,r0=14,c=60;
    const P=(ang,rr)=>(c+rr*Math.cos(ang)).toFixed(1)+" "+(c+rr*Math.sin(ang)).toFixed(1);
    const on=sel.includes(a);
    p+=`<path class="${on?cls:""}" data-v="${a}" d="M${P(a0,r0)} L${P(a0,r)} A${r} ${r} 0 0 1 ${P(a1,r)} L${P(a1,r0)} A${r0} ${r0} 0 0 0 ${P(a0,r0)} Z"/>`;
    const m=(i*45-90)*Math.PI/180;p+=`<text class="${on?"on":""}" x="${(c+38*Math.cos(m)).toFixed(1)}" y="${(c+38*Math.sin(m)).toFixed(1)}">${a}</text>`;
  });
  return `<svg viewBox="0 0 120 120" class="rose" data-rose="${key}" data-cls="${cls}">${p}</svg>`;
}
function rosePick(key,cls,caption){
  return `<div class="rosepick">${rose(key,cls)}<div class="small muted">${caption}<div style="margin-top:10px"><button type="button" class="btn ghost small" data-roseall="${key}">All aspects</button></div></div></div>`;
}
function viewForm(id,keep){
  const existing=id&&tours.find(t=>t.id===id);
  if(keep){}
  else if(existing) F=JSON.parse(JSON.stringify(Object.assign(blank(),existing)));
  else { const d=ls.get(DRAFT,null), c=d&&!d.id?S.cleanTour(Object.assign({},d,{id:"draft"})):null; F=c?Object.assign(blank(),c.tour,{id:null}):blank(); }
  const regions=[...new Set(tours.map(t=>t.region).filter(Boolean))];
  const sec=(n,title,body,ski)=>`<section class="sect${ski?" ski":""}"><h3><span class="num">${n}</span>${title}</h3>${body}</section>`;
  const fld=(label,body,hint)=>`<div class="field"><span class="flabel">${label}${hint?`<span class="hint">${hint}</span>`:""}</span>${body}</div>`;
  return `<div class="top"><div><h1>${existing?"Edit debrief":"New debrief"}</h1><div class="sub">Only the tour name is required. Skip anything you don't know.</div></div></div>
  <form id="f" autocomplete="off" class="${F.kind==="run"||F.kind==="ride"?"summer":""}">
  ${sec(1,"The tour",
    (nolioKey()?`<div class="field"><button type="button" class="btn block" data-act="pickNolio">${F.nolio?"↻ Refill from Nolio":"Fill from Nolio"}</button><div id="nolioPick" class="stack hidden" style="margin-top:8px"></div></div>`:"")+
    fld("Type",chips("kind",{"":"⛷️ Ski tour",run:"🏃 Run / hike",ride:"🚴 Ride"},false))+
    fld("Tour",`<input type="text" name="name" placeholder="e.g. Piz Belvair from Chamues-ch" value="${esc(F.name)}">`)+
    fld("Date",`<input type="date" name="date" value="${esc(F.date)}">`+(F.dateEnd?`<div class="small muted" style="margin-top:6px">to ${esc(fmtDate(F.dateEnd))}</div>`:""),arr(F.stages).length?"first day, from the stages":"")+
    (arr(F.stages).length?fld("Stages",stagesCard(F,true),"multi-day adventure"):"")+
    fld("Region",regionField(regions),"SLF region or country, several allowed")+
    fld("Group size",chips("group",GROUP,false))+
    fld("Partners",`<input type="text" name="partners" placeholder="optional" value="${esc(F.partners)}">`))}
  ${sec(2,"What the bulletin said",
    fld("Danger level",dangerChips()+`<div style="margin-top:8px">${chips("dangerSub",{"-":"low end (−)","=":"middle (=)","+":"high end (+)"},false)}</div>`)+
    fld("Avalanche problems",chips("problems",PROBLEMS,true))+
    fld("Core zone aspects",rosePick("coreAspects","core","Tap the aspects the bulletin flagged as most critical."))+
    fld("Core zone above",`<input type="number" inputmode="numeric" name="coreElev" placeholder="e.g. 2200" value="${esc(F.coreElev)}">`,"metres"),1)}
  ${sec(3,"Weather & snow",
    fld("Wind",chips("wind",WIND,false))+
    fld("Visibility",chips("vis",VIS,false))+
    fld("Temperature",chips("temp",TEMP,false))+
    fld("New snow (last 3 days)",chips("newsnow",NEWSNOW,false)),1)}
  ${sec(4,"What you saw",
    fld("Signs of instability",chips("signs",SIGNS,true)),1)}
  ${sec(5,"Where you went",
    `<div class="ski">${fld("Aspects you skied",rosePick("aspects","on","Tap every aspect you spent time on, up or down."))}</div>`+
    `<div class="row" style="gap:10px"><div class="grow">${fld("Distance",`<input type="number" inputmode="decimal" step="0.1" name="dist" placeholder="km" value="${esc(F.dist)}">`,"km")}</div>
     <div class="grow">${fld("Elevation gain",`<input type="number" inputmode="numeric" name="gain" placeholder="m" value="${esc(F.gain)}">`,"m")}</div></div>`+
    `<div class="row" style="gap:10px"><div class="grow">${fld("Highest point",`<input type="number" inputmode="numeric" name="maxElev" placeholder="e.g. 2822" value="${esc(F.maxElev)}">`,"m")}</div>
     <div class="grow">${fld("Duration",`<input type="text" inputmode="numeric" name="dur" placeholder="h:mm" value="${esc(F.dur)}">`+durToggle(F,"form"),"h:mm")}</div></div>`+
    `<div id="fPeaks" class="${F.kind==="ride"?"hidden":""}">`+fld("Summits",peaksField(),"from the GPS track")+`</div><div id="fPass">`+fld("Passes",passesField(),"crossed, from the GPS track")+`</div>`+
    (F.trk&&!arr(F.stages).length?`<div class="note row" style="margin-bottom:14px"><span class="grow">📍 GPS track attached${F.nolio?" from Nolio":""}</span><button type="button" class="btn ghost small" data-act="dropTrack">Remove</button></div>`:"")+
    `<div class="ski">${fld("Steepest slope",chips("steep",STEEP,false))+fld("Terrain traps",chips("traps",TRAPS,true))}</div>`)}
  ${sec(6,"Decisions",
    fld("Compared to the plan",chips("plan",PLAN,false))+
    fld("Key decision point",`<textarea name="keyDecision" placeholder="Where did you stop and decide? What tipped it?">${esc(F.keyDecision)}</textarea>`)+
    fld("How did it feel in the moment?",chips("gut",GUT,false))+
    fld("Did you voice concerns?",chips("voiced",VOICED,false))+
    `<div id="fTurn">`+fld("Why did you turn back or change plan?",chips("turnReasons",TURN,true))+`</div>`+
    `<div id="fGoOn">`+fld("Why did you go on?",`<div class="small muted" style="margin:-2px 0 8px">Your assessment</div>${chips("reasons",REASONS,true)}<div class="small muted" style="margin:14px 0 8px">Pressures and traps <span style="opacity:.8">(be honest)</span></div>${chips("human",HUMAN,true)}`)+`</div>`,1)}
  ${sec(7,"Outcome & lessons",
    `<div class="ski">${fld("What happened",chips("outcome",OUTCOME,false))+fld("Would you decide the same again?",chips("hindsight",HINDSIGHT,false))}</div>`+
    fld("One lesson",`<input type="text" name="lesson" placeholder="The one thing to take to the next tour" value="${esc(F.lesson)}">`))}
  ${sec(8,"Notes",
    `<div class="field"><textarea name="story" class="notes" placeholder="Anything in your own words: snow tests, conversations, route details, what you'd tell a friend going there next week…">${esc(F.story)}</textarea></div>`)}
  <div class="savebar">
    ${existing?`<button type="button" class="btn" data-act="detail" data-arg="${esc(existing.id)}">Cancel</button>`:`<button type="button" class="btn" id="clearDraft">Clear</button>`}
    <button type="submit" class="btn primary grow">Save debrief</button>
  </div>
  </form>`;
}
function syncPlan(){
  const p=F.plan, turned=p==="turned"||p==="safer", went=p==="asplanned"||p==="bigger";
  $("#fTurn").classList.toggle("hidden",went);
  const lab=$("#fGoOn .flabel"); if(lab) lab.firstChild.textContent=turned?"Why did you ski what you did before turning?":"Why did you go on?";
}
const EU_COUNTRIES=["Albania","Andorra","Austria","Belarus","Belgium","Bosnia and Herzegovina","Bulgaria","Croatia","Cyprus","Czechia","Denmark","Estonia","Finland","France","Germany","Greece","Hungary","Iceland","Ireland","Italy","Kosovo","Latvia","Liechtenstein","Lithuania","Luxembourg","Malta","Moldova","Monaco","Montenegro","Netherlands","North Macedonia","Norway","Poland","Portugal","Romania","San Marino","Serbia","Slovakia","Slovenia","Spain","Sweden","Switzerland","Turkey","Ukraine","United Kingdom"];
function setRegions(list){ F.regions=S.cleanRegions(list); F.region=F.regions.join(", "); }
function regionField(used){ // chosen regions as removable chips, one picker to add more (SLF regions, then countries)
  const cur=S.regionList(F), all=new Set(SLF_REGIONS.flatMap(g=>g[1]).concat(EU_COUNTRIES));
  const recent=[...new Map([...tours].sort((a,b)=>(b.date||"").localeCompare(a.date||"")).flatMap(t=>S.regionList(t).map(r=>[r,1]))).keys()].filter(r=>r&&all.has(r)&&!cur.includes(r)).slice(0,5);
  const other=used.filter(r=>!all.has(r)&&!cur.includes(r));
  const opt=r=>cur.includes(r)?"":`<option value="${esc(r)}">${esc(r)}</option>`;
  return `<div class="chips">${cur.map((r,i)=>`<button type="button" class="chip on" data-act="regionDrop" data-arg="${i}">${esc(r)} ✕</button>`).join("")}</div>`+
    `<select name="regionAdd" class="sel" style="margin-top:${cur.length?8:0}px"><option value="">${cur.length?"Add another…":"Choose…"}</option>`+
    (recent.length?`<optgroup label="Recent">${recent.map(opt).join("")}</optgroup>`:"")+
    SLF_REGIONS.map(g=>`<optgroup label="${esc(g[0])}">${g[1].map(opt).join("")}</optgroup>`).join("")+
    `<optgroup label="Countries">${EU_COUNTRIES.map(opt).join("")}</optgroup>`+
    (other.length?`<optgroup label="Earlier entries">${other.map(opt).join("")}</optgroup>`:"")+`</select>`;
}
function regionAdd(v){ const r=S.oneLine(v,80).trim(); if(!r) return; setRegions(S.regionList(F).concat(r)); persistDraft(); view.keep=true; render(); view.keep=false; }
function regionDrop(i){ setRegions(S.regionList(F).filter((_,j)=>j!==i)); persistDraft(); view.keep=true; render(); view.keep=false; }
function persistDraft(){ if(!F.id && !protectedStore) ls.set(DRAFT,F); }
function bindForm(){
  const f=$("#f");
  const upd=e=>{const n=e.target.name;if(n==="regionAdd"){regionAdd(e.target.value);return}if(n){F[n]=e.target.value;persistDraft()}};
  f.addEventListener("input",upd);f.addEventListener("change",upd);
  f.addEventListener("click",e=>{
    const all=e.target.closest("[data-roseall]");
    if(all){const k=all.dataset.roseall;F[k]=arr(F[k]).length===8?[]:[...ASPECTS];redrawRose(k);persistDraft();return}
    const chip=e.target.closest(".chip");
    if(chip){
      const box=chip.parentElement,k=box.dataset.key,v=chip.dataset.v,multi=box.dataset.multi==="1";
      if(multi){
        let cur=arr(F[k]);
        const exclusive=v==="none";
        if(cur.includes(v)) cur=cur.filter(x=>x!==v);
        else cur=exclusive?[v]:[...cur.filter(x=>x!=="none"),v];
        F[k]=cur;
        box.querySelectorAll(".chip").forEach(c=>c.classList.toggle("on",cur.includes(c.dataset.v)));
      } else {
        F[k]=String(F[k])===v?"":v;
        box.querySelectorAll(".chip").forEach(c=>{const on=String(F[k])===c.dataset.v;c.classList.toggle("on",on);
          if(k==="danger") c.style.background=on?DANGER[c.dataset.v].c:""});
      }
      if(k==="plan") syncPlan();
      if(k==="kind"){ f.classList.toggle("summer",F.kind==="run"||F.kind==="ride"); $("#fPeaks").classList.toggle("hidden",F.kind==="ride"); view.keep=true; render(); view.keep=false; }
      persistDraft();return;
    }
    const wedge=e.target.closest(".rose path");
    if(wedge){const k=wedge.closest("svg").dataset.rose,v=wedge.dataset.v;let cur=arr(F[k]);
      F[k]=cur.includes(v)?cur.filter(x=>x!==v):[...cur,v];redrawRose(k);persistDraft();}
  });
  syncPlan();
  const clr=$("#clearDraft");
  if(clr) clr.onclick=()=>{ls.del(DRAFT);go("form",null);toast("Cleared")};
  f.addEventListener("submit",e=>{
    e.preventDefault();
    if(!String(F.name).trim()){toast("Give the tour a name");f.name.focus();return}
    F.danger=F.danger?Number(F.danger):null;
    if(String(F.dur||"").trim()&&!/^\d{1,3}:\d{2}$/.test(String(F.dur).trim())){toast("Duration should look like 3:45");f.dur.focus();return}
    F.dur=String(F.dur||"").trim();
    if(arr(F.stages).length && !validJourney(F.stages)) return;
    const now=Date.now(), id=F.id||uid(), c=S.cleanTour(Object.assign({},F,{id,created:F.created||now,updated:now}));
    if(!c){toast("This debrief is too large or invalid to save");return}
    const next=tours.slice(), i=next.findIndex(t=>t.id===id), deleted={...tombs};
    if(i>=0) next[i]=c.tour; else next.push(c.tour);
    delete deleted[id];
    if(!save(next,deleted,[],-1,!F.id)) return;
    toast("Debrief saved");
    go("detail",id);
  });
}
function redrawRose(k){const svg=document.querySelector(`[data-rose="${k}"]`);const tmp=document.createElement("div");tmp.innerHTML=rose(k,svg.dataset.cls);svg.replaceWith(tmp.firstChild)}

/* ---------- detail ---------- */
function viewDetail(id){
  const t=tours.find(x=>x.id===id);
  if(!t) return `<p>Not found.</p>`;
  const L=(map,v)=>map[v]||"";
  const M=(map,v)=>arr(v).map(x=>map[x]).filter(Boolean).join(", ");
  const rows=[
    ["Group",[L(GROUP,t.group),t.partners].filter(Boolean).join(" · ")],
    ["Danger",t.danger?`${t.danger}${t.dangerSub&&t.dangerSub!=="="?t.dangerSub:""} ${DANGER[t.danger].n}`:""],
    ["Problems",M(PROBLEMS,t.problems)],
    ["Core zone",[arr(t.coreAspects).join(" "),t.coreElev?`above ${t.coreElev} m`:""].filter(Boolean).join(", ")],
    ["Wind",L(WIND,t.wind)],["Visibility",L(VIS,t.vis)],["Temperature",L(TEMP,t.temp)],["New snow",L(NEWSNOW,t.newsnow)],
    ["Signs",M(SIGNS,t.signs)],
    ["Aspects",arr(t.aspects).join(" ")],["Distance",num(t.dist)?fmtKm(num(t.dist))+" km":""],["Gain",num(t.gain)?fmtM(num(t.gain))+" m":""],["Summits",summitLine(t)],["Passes",passLine(t)],["Pass look-up",t.passesNote||""],["Avg speed",t.kind==="ride"&&S.avgSpeed(t.dist,t.dur)?S.avgSpeed(t.dist,t.dur)+" km/h":""],["Not reached",t.peakNear?`${t.peakNear.n}${t.peakNear.e?" ("+t.peakNear.e+" m)":""}, ${t.peakNear.d} m from track`:""],["Highest",t.maxElev?t.maxElev+" m":""],["Duration",t.dur?t.dur+(timeMode(t)?" ("+timeMode(t)+")":""):""],["Start",t.startCity?String(t.startCity).replace(/, CH$/,""):""],["Steepest",L(STEEP,t.steep)],["Traps",M(TRAPS,t.traps)],
    ["Plan",L(PLAN,t.plan)+((t.plan==="turned"||t.plan==="safer")&&arr(t.peaks).length?` (after reaching ${arr(t.peaks).map(p=>p.n).join(", ")})`:"")],["Felt",L(GUT,t.gut)],["Voiced",L(VOICED,t.voiced)],["Turned because",M(TURN,t.turnReasons)],["Reasons",M(REASONS,t.reasons)],["Pulled by",M(HUMAN,t.human)],
    ["Outcome",L(OUTCOME,t.outcome)],["Same again?",L(HINDSIGHT,t.hindsight)]
  ].filter(r=>r[1]);
  const core=inCore(t);
  let h=`<div class="top"><div class="row" style="align-items:center">${badge(t)}<div><h1 style="font-size:24px">${esc(t.name)}</h1><div class="sub">${fmtDate(t.date)}${t.dateEnd?" – "+fmtDate(t.dateEnd):""}${t.region?" · "+esc(t.region):""}</div></div></div></div>`;
  if(core!==null) h+=`<div class="note" style="margin-bottom:12px">${core?"⚠️ You were in the bulletin's core zone (aspect and elevation).":"You stayed outside the bulletin's core zone."}</div>`;
  if(t.lesson) h+=`<div class="ins good" style="margin-bottom:12px"><div><div class="small muted">Lesson</div><b>${esc(t.lesson)}</b></div></div>`;
  h+=`<div class="card"><dl class="kv">${rows.map(r=>`<dt>${r[0]}</dt><dd>${esc(r[1])}</dd>`).join("")||"<dd class='muted'>No details logged.</dd>"}</dl></div>`;
  if(arr(t.stages).length) h+=`<h2>Stages</h2>`+stagesCard(t,false);
  if(primaryStages(t).some(s=>s.trk)) h+=`<h2>Track</h2><div class="card">${trackSvg(primaryStages(t).map(s=>s.trk).filter(Boolean),t.peaks)}${rideStageIdx(t).length?`<button class="btn block" style="margin-top:10px" data-act="detectPass" data-arg="${esc(t.id)}">${t.passesNote?"↻ Find passes again":"Find passes on these tracks"}</button>`:""}<button class="btn block" style="margin-top:10px" data-act="gpx" data-arg="${esc(t.id)}">Download GPX</button></div>`;
  else if(t.trk) h+=`<h2>Track</h2><div class="card">${trackSvg(t.trk,t.peaks)}${t.kind==="ride"?(!t.passesChecked?`<button class="btn block" style="margin-top:10px" data-act="detectPass" data-arg="${esc(t.id)}">Find passes on this track</button>`:""):!t.peaksChecked?`<button class="btn block" style="margin-top:10px" data-act="detect" data-arg="${esc(t.id)}">Find summits on this track</button>`:""}<button class="btn block" style="margin-top:10px" data-act="gpx" data-arg="${esc(t.id)}">Download GPX</button></div>`;
  h+=`<h2>Photos</h2><div class="card" id="photoBox" data-tour="${t.id}"></div>`;
  if(t.keyDecision) h+=`<h2>Key decision</h2><div class="card">${esc(t.keyDecision).replace(/\n/g,"<br>")}</div>`;
  if(t.story) h+=`<h2>Notes</h2><div class="card">${esc(t.story).replace(/\n/g,"<br>")}</div>`;
  h+=`<div class="row" style="margin-top:18px"><button class="btn danger" data-act="delTour" data-arg="${esc(t.id)}">Delete</button><span class="grow"></span><button class="btn" data-act="tours">Back</button><button class="btn primary" data-act="form" data-arg="${esc(t.id)}">Edit</button></div>`;
  return h;
}
function delTour(id){
  if(!confirm("Delete this debrief? You can still restore it from Data → Recently removed.")) return;
  const t=tours.find(x=>x.id===id);
  if(!t || !save(tours.filter(x=>x.id!==id),{...tombs,[id]:Date.now()},[copyEntry(t,"deleted here")])) return;
  if(window.Photos) Photos.dropTour(id); toast("Deleted"); go("tours");
}

/* ---------- patterns ---------- */
let pFilter="all";
function analyse(T){
  const out=[], n=T.length;
  const frac=(sub,base)=>({a:sub.length,b:base.length,p:pct(sub.length,base.length)});

  // 1. Signs seen, carried on
  const signs=T.filter(hadSigns);
  if(signs.length>=2){const c=signs.filter(continued);const f=frac(c,signs);
    out.push({tone:f.p>=50?"bad":"good",k:`${f.a}/${f.b}`,t:`You noticed warning signs on ${f.b} tours and carried on as planned (or bigger) on ${f.a} of them.`,
      d:f.p>=50?"Whumpfs, cracks and fresh avalanches are the snowpack talking. Worth asking: what would it take for you to turn around?":"When the snowpack talks, you tend to listen."});}

  // 2. Uneasy but continued
  const uneasy=T.filter(t=>Number(t.gut)>=4);
  if(uneasy.length>=2){const c=uneasy.filter(continued);const quiet=uneasy.filter(t=>t.voiced==="no");
    out.push({tone:c.length/uneasy.length>=.5?"warn":"good",k:`${c.length}/${uneasy.length}`,t:`On ${uneasy.length} tours you felt uneasy or worse. You continued as planned on ${c.length}${quiet.length?` and kept quiet about it on ${quiet.length}`:""}.`,
      d:quiet.length?"Saying it out loud is often all a group needs to reconsider.":""});}

  // 3. Problem-specific steepness
  const base35=pct(T.filter(steep35).length,T.filter(t=>t.steep).length);
  for(const [p,label] of Object.entries(PROBLEMS)){
    const sub=T.filter(t=>arr(t.problems).includes(p)&&t.steep);
    if(sub.length<3) continue;
    const s=sub.filter(steep35).length, sp=pct(s,sub.length);
    if(sp-base35>=15) out.push({tone:"warn",k:`${sp}%`,t:`On ${label.toLowerCase()} days you were in 35°+ terrain on ${s} of ${sub.length} tours, more than your overall ${base35}%.`,d:"The problem type didn't hold you back. Is that a choice you're making on purpose?"});
    else if(base35-sp>=15) out.push({tone:"good",k:`${sp}%`,t:`On ${label.toLowerCase()} days you stepped back: 35°+ on only ${s} of ${sub.length} tours (overall ${base35}%).`});
  }

  // 4. Danger level vs steepness
  const d3=T.filter(t=>t.danger>=3&&t.steep), d12=T.filter(t=>t.danger&&t.danger<=2&&t.steep);
  if(d3.length>=3&&d12.length>=3){const a=pct(d3.filter(steep35).length,d3.length),b=pct(d12.filter(steep35).length,d12.length);
    if(a>=b) out.push({tone:"warn",k:`${a}%`,t:`At level 3+ you skied 35°+ slopes on ${a}% of tours, as often or more than at levels 1–2 (${b}%).`,d:"Your terrain choice doesn't seem to adapt to the danger level."});
    else out.push({tone:"good",k:`${b-a}pt`,t:`You dial it back at level 3+: 35°+ on ${a}% of tours vs ${b}% at levels 1–2.`});}

  // 5. Core zone
  const cz=T.map(inCore).filter(x=>x!==null);
  if(cz.length>=3){const inn=cz.filter(Boolean).length;
    out.push({tone:pct(inn,cz.length)>=50?"warn":"info",k:`${inn}/${cz.length}`,t:`You were in the bulletin's core zone (critical aspect and elevation) on ${inn} of ${cz.length} tours where you logged both.`});}

  // 6. Wind
  const windy=T.filter(t=>t.wind==="strong"||t.wind==="storm");
  if(windy.length>=3){const s=windy.filter(steep35).length;
    if(s) out.push({tone:"warn",k:`${s}/${windy.length}`,t:`On strong-wind days you still reached 35°+ terrain on ${s} of ${windy.length} tours.`,d:"Strong wind builds fresh slabs fast, often faster than the bulletin can say."});}

  // 7. Human factors
  const hf={};T.forEach(t=>arr(t.human).forEach(h=>hf[h]=(hf[h]||0)+1));
  const top=Object.entries(hf).sort((a,b)=>b[1]-a[1]);
  if(top.length&&top[0][1]>=2) out.push({tone:"info",k:`${top[0][1]}×`,t:`Your most common pull: “${HUMAN[top[0][0]]}”${top[1]&&top[1][1]>=2?`, then “${HUMAN[top[1][0]]}”`:""}.`,d:"Naming it in the moment is the best way to weaken it."});

  // 7b. Assessment reasons
  const rf={};T.forEach(t=>arr(t.reasons).forEach(r=>rf[r]=(rf[r]||0)+1));
  const rtop=Object.entries(rf).sort((a,b)=>b[1]-a[1]);
  if(rtop.length&&rtop[0][1]>=2) out.push({tone:"info",k:`${rtop[0][1]}×`,t:`Your most common reason to go on: “${REASONS[rtop[0][0]]}”${rtop[1]&&rtop[1][1]>=2?`, then “${REASONS[rtop[1][0]]}”`:""}.`});
  const feltOnly=T.filter(t=>arr(t.reasons).length&&arr(t.reasons).every(r=>r==="felt"||r==="group"));
  if(feltOnly.length>=2) out.push({tone:"warn",k:`${feltOnly.length}`,t:`On ${feltOnly.length} tours your only reasons to continue were a feeling or group agreement, with no observation or test behind them.`,d:"Feeling fine is real information, but it's the easiest one to fool."});
  const contra=T.filter(t=>hadSigns(t)&&arr(t.reasons).some(r=>r==="nosigns"||r==="felt"));
  if(contra.length) out.push({tone:"warn",k:`${contra.length}`,t:`On ${contra.length} tour${contra.length>1?"s":""} you logged warning signs but gave “felt fine” or “no signs” as a reason to go on.`,d:"Worth a second look: what did you see, and how did you explain it away?"});

  // 8. Close calls: what they share
  const cc=T.filter(t=>t.outcome==="close"||t.outcome==="caught");
  if(cc.length>=2){
    const common=[];
    const share=(fn,label)=>{const k=cc.filter(fn).length;if(k>=Math.max(2,Math.ceil(cc.length*.6)))common.push(`${label} (${k}/${cc.length})`)};
    Object.entries(PROBLEMS).forEach(([p,l])=>share(t=>arr(t.problems).includes(p),l.toLowerCase()));
    Object.entries(HUMAN).forEach(([p,l])=>share(t=>arr(t.human).includes(p),"“"+l.toLowerCase()+"”"));
    Object.entries(REASONS).forEach(([p,l])=>share(t=>arr(t.reasons).includes(p),"“"+l.toLowerCase()+"”"));
    share(hadSigns,"warning signs seen"); share(t=>Number(t.group)>=4,"groups of 4+"); share(t=>t.voiced==="no","concerns not voiced"); share(steep35,"35°+ slopes");
    out.push({tone:"bad",k:`${cc.length}`,t:`${cc.length} close calls so far.${common.length?" They have in common: "+common.join(", ")+".":" No single common factor yet."}`});
  }

  // 9. Hindsight
  const hs=T.filter(t=>t.hindsight);
  if(hs.length>=4){const no=hs.filter(t=>t.hindsight==="no").length;
    out.push({tone:no?"info":"good",k:`${pct(hs.length-no,hs.length)}%`,t:`You'd make the same call again on ${hs.length-no} of ${hs.length} tours.`});}

  // 9b. Turnaround reasons
  const tf={};T.forEach(t=>arr(t.turnReasons).forEach(r=>tf[r]=(tf[r]||0)+1));
  const ttop=Object.entries(tf).sort((a,b)=>b[1]-a[1]);
  if(ttop.length&&ttop[0][1]>=2) out.push({tone:"good",k:`${ttop[0][1]}×`,t:`What most often turns you around: “${TURN[ttop[0][0]]}”${ttop[1]&&ttop[1][1]>=2?`, then “${TURN[ttop[1][0]]}”`:""}.`});
  const soft=T.filter(t=>arr(t.turnReasons).some(r=>r==="gut"||r==="uneasy"));
  if(soft.length>=2) out.push({tone:"good",k:`${soft.length}`,t:`You turned around on a gut feeling or because someone was uneasy ${soft.length} times.`,d:"Listening to that without needing hard proof is a strong habit."});

  // 10. Turnarounds
  const turned=T.filter(t=>t.plan==="turned"||t.plan==="safer").length;
  if(n>=5) out.push({tone:turned?"good":"info",k:`${turned}`,t:turned?`You turned back or chose safer terrain ${turned} time${turned>1?"s":""} in ${n} tours.`:`You haven't turned back or downsized once in ${n} tours.`,d:turned?"":"That can be great planning, or a sign the plan never gets questioned on the day."});

  return out;
}
function bars(items,max){return `<div class="bars">`+items.map(i=>`<div class="bar"><span class="lab">${i.l}</span><span class="trk">${i.parts.map(p=>`<span class="fill" style="width:${max?100*p.v/max:0}%;background:${p.c}"></span>`).join("")}</span><span class="v">${i.v}</span></div>`).join("")+`</div>`}
function aspectRose(T){
  const cnt={},cc={};ASPECTS.forEach(a=>{cnt[a]=0;cc[a]=0});
  T.forEach(t=>arr(t.aspects).forEach(a=>{cnt[a]++;if(t.outcome==="close"||t.outcome==="caught"||t.hindsight==="no")cc[a]++}));
  const max=Math.max(1,...Object.values(cnt));let p="";
  ASPECTS.forEach((a,i)=>{
    const wedge=(rr,fill)=>{const a0=(i*45-20-90)*Math.PI/180,a1=(i*45+20-90)*Math.PI/180,c=80;
      const P=(ang)=>(c+rr*Math.cos(ang)).toFixed(1)+" "+(c+rr*Math.sin(ang)).toFixed(1);
      return rr>0?`<path d="M80 80 L${P(a0)} A${rr} ${rr} 0 0 1 ${P(a1)} Z" fill="${fill}"/>`:""};
    p+=wedge(66,"var(--surface2)")+wedge(66*cnt[a]/max,"var(--accent)")+wedge(66*cc[a]/max,"var(--bad)");
    const m=(i*45-90)*Math.PI/180;p+=`<text x="${(80+75*Math.cos(m)).toFixed(1)}" y="${(80+75*Math.sin(m)).toFixed(1)}" font-size="10" font-weight="700" fill="var(--muted)" text-anchor="middle" dominant-baseline="middle">${a}</text>`;
  });
  return `<svg viewBox="0 0 160 160" style="width:220px;max-width:100%;display:block;margin:0 auto">${p}</svg>
  <div class="legend" style="justify-content:center"><span><i style="background:var(--accent)"></i>Tours on aspect</span><span><i style="background:var(--bad)"></i>Close call or regret</span></div>`;
}
function mileage(T){
  const L=T.filter(t=>num(t.gain)||num(t.dist));
  if(!L.length) return "";
  const gain=L.reduce((s,t)=>s+num(t.gain),0), dist=L.reduce((s,t)=>s+num(t.dist),0);
  const big=[...L].sort((a,b)=>num(b.gain)-num(a.gain))[0], far=[...L].sort((a,b)=>num(b.dist)-num(a.dist))[0];
  const ev=Math.floor(gain/8849*10)/10;
  let h=`<h2>Vertical and distance</h2><div class="stats"><div class="stat"><b>${fmtM(gain)}</b><span>m climbed</span></div><div class="stat"><b>${dist?fmtKm(dist):"–"}</b><span>km</span></div><div class="stat"><b>${fmtM(gain/L.length)}</b><span>m per tour</span></div></div>`;
  h+=`<div class="card stack" style="margin-top:8px">`;
  if(num(big.gain)) h+=`<div class="row"><span class="grow">🏔️ Biggest day: <b>${esc(big.name)}</b><div class="small muted">${fmtDate(big.date)}</div></span><b>${fmtM(num(big.gain))} m</b></div>`;
  if(num(far.dist)&&far!==big) h+=`<div class="row"><span class="grow">🥾 Longest: <b>${esc(far.name)}</b><div class="small muted">${fmtDate(far.date)}</div></span><b>${fmtKm(num(far.dist))} km</b></div>`;
  if(gain>=1000) h+=`<div class="small muted">${ev>=1?`That's ${ev}× Everest from sea level.`:`That's ${Math.round(100*gain/8849)}% of the way up Everest from sea level.`}</div>`;
  h+=`</div>`;
  const by={};L.filter(t=>t.date&&num(t.gain)).forEach(t=>{const k=t.date.slice(0,7);by[k]=(by[k]||0)+num(t.gain)});
  const months=Object.keys(by).sort().slice(-8);
  if(months.length>=2){const items=months.map(k=>({l:new Date(k+"-15T12:00:00").toLocaleDateString(undefined,{month:"short",year:"2-digit"}),v:fmtM(by[k]),parts:[{v:by[k],c:"var(--accent)"}]}));
    h+=`<div class="card" style="margin-top:8px"><div class="small muted" style="margin-bottom:4px">Elevation gain per month</div>${bars(items,Math.max(...months.map(k=>by[k])))}</div>`;}
  return h;
}
function areaOf(r){const g=SLF_REGIONS.find(g=>g[1].includes(r));return g?g[0]:null}
function regionStats(T){
  const by={};T.forEach(t=>S.regionList(t).forEach(r=>{const o=by[r]||(by[r]={n:0,g:0});o.n++;o.g+=num(t.gain)})); // a multi-region tour counts once in each region
  const top=Object.entries(by).sort((a,b)=>b[1].n-a[1].n||b[1].g-a[1].g).slice(0,8);
  if(!top.length) return "";
  const areas=new Set(T.flatMap(t=>S.regionList(t).map(areaOf)).filter(Boolean));
  const items=top.map(([r,o])=>({l:esc(r),v:o.n+"×",parts:[{v:o.n,c:"var(--accent)"}]}));
  let h=`<h2>Regions</h2><div class="card">${bars(items,top[0][1].n)}`;
  const withGain=top.filter(x=>x[1].g).sort((a,b)=>b[1].g-a[1].g);
  if(withGain.length) h+=`<div class="small muted" style="margin-top:8px">Most vertical: <b style="color:var(--text)">${esc(withGain[0][0])}</b>, ${fmtM(withGain[0][1].g)} m</div>`;
  h+=`<div class="small muted" style="margin-top:4px">${Object.keys(by).length} region${Object.keys(by).length>1?"s":""}${areas.size?` in ${areas.size} of ${SLF_REGIONS.length} areas`:""}</div></div>`;
  return h;
}
function summitStats(T){
  const by={};T.forEach(t=>arr(t.peaks).forEach(p=>{const o=by[p.n]||(by[p.n]={n:p.n,e:p.e,c:0,last:""});o.c++;if((t.date||"")>o.last)o.last=t.date||""}));
  const L=Object.values(by).sort((a,b)=>(b.e||0)-(a.e||0));
  if(!L.length) return "";
  return `<h2>Summits</h2><div class="card stack"><div class="small muted">${L.length} different summit${L.length>1?"s":""}, ${L.reduce((s,p)=>s+p.c,0)} ascents</div>`+
    L.slice(0,12).map(p=>`<div class="row"><span class="grow">▲ ${esc(p.n)}${p.c>1?` <span class="small muted">${p.c}×</span>`:""}<div class="small muted">${fmtDate(p.last)}</div></span><b>${p.e?fmtM(p.e)+" m":""}</b></div>`).join("")+
    (L.length>12?`<div class="small muted">+ ${L.length-12} more</div>`:"")+`</div>`;
}
function viewPatterns(){
  const seasons=[...new Set(tours.filter(t=>t.date).map(t=>seasonOf(t.date)))].sort((a,b)=>b-a);
  if(pFilter!=="all"&&!seasons.includes(Number(pFilter))) pFilter="all";
  let T=pFilter==="all"?tours:tours.filter(t=>t.date&&seasonOf(t.date)===Number(pFilter));
  let h=`<div class="top"><div><h1>Your patterns</h1><div class="sub">What your own debriefs say about how you decide</div></div></div>`;
  if(seasons.length>1) h+=`<div class="seg" style="margin-bottom:14px"><button class="${pFilter==="all"?"on":""}" data-act="pf" data-arg="all">All</button>${seasons.slice(0,3).map(s=>`<button class="${String(pFilter)===String(s)?"on":""}" data-act="pf" data-arg="${s}">${seasonLabel(s)}</button>`).join("")}</div>`;
  h+=mileage(T);
  h+=regionStats(T);
  h+=summitStats(T);
  const runs=T.length; T=T.filter(t=>t.kind!=="run"&&t.kind!=="ride"); // decisions below are about avalanche terrain
  if(runs>T.length) h+=`<div class="small muted" style="margin-top:8px">Vertical and regions include ${runs-T.length} run${runs-T.length>1?"s":""}, hike${runs-T.length>1?"s":""} or ride${runs-T.length>1?"s":""}; the rest of this page is ski tours only.</div>`;
  if(T.length<3){
    return h+`<div class="empty card"><h3>Patterns need a few tours</h3><p class="muted">Log at least 3 debriefs and this page starts showing how your decisions line up with conditions. ${T.length?`You have ${T.length} so far.`:""}</p><button class="btn primary" data-act="newForm">Debrief a tour</button></div>`;
  }
  const cc=T.filter(t=>t.outcome==="close"||t.outcome==="caught").length;
  const dl=T.filter(t=>t.danger);const avg=dl.length?(dl.reduce((s,t)=>s+t.danger,0)/dl.length).toFixed(1):"–";
  h+=`<h2>Decisions</h2><div class="stats"><div class="stat"><b>${T.length}</b><span>tours</span></div><div class="stat"><b>${avg}</b><span>avg danger</span></div><div class="stat"><b style="color:${cc?"var(--bad)":"inherit"}">${cc}</b><span>close calls</span></div></div>`;
  const ins=analyse(T);
  h+=`<h2>What stands out</h2>`;
  h+=ins.length?ins.map(i=>`<div class="ins ${i.tone}"><div class="k">${i.k}</div><div><div>${i.t}</div>${i.d?`<div class="small muted" style="margin-top:4px">${i.d}</div>`:""}</div></div>`).join("")
    :`<div class="note">Nothing stands out yet. Fill in more of each debrief (signs, steepness, how it felt) and patterns will appear.</div>`;
  // by danger level
  const byD=[1,2,3,4,5].map(d=>{const s=T.filter(t=>t.danger===d);return{l:`${d} ${DANGER[d].n}`,v:s.length,parts:[{v:s.filter(steep35).length,c:"var(--warn)"},{v:s.length-s.filter(steep35).length,c:DANGER[d].c}]}}).filter(x=>x.v);
  if(byD.length){h+=`<h2>Tours by danger level</h2><div class="card">${bars(byD,Math.max(...byD.map(x=>x.v)))}<div class="legend"><span><i style="background:var(--warn)"></i>Reached 35°+</span><span><i style="background:var(--d2)"></i>Stayed below</span></div></div>`;}
  if(T.some(t=>arr(t.aspects).length)) h+=`<h2>Aspects you skied</h2><div class="card">${aspectRose(T)}</div>`;
  const pr=Object.entries(PROBLEMS).map(([k,l])=>{const s=T.filter(t=>arr(t.problems).includes(k));const c=s.filter(t=>t.outcome==="close"||t.outcome==="caught").length;return{l,v:s.length,parts:[{v:c,c:"var(--bad)"},{v:s.length-c,c:"var(--accent)"}]}}).filter(x=>x.v);
  if(pr.length) h+=`<h2>Avalanche problems you toured in</h2><div class="card">${bars(pr,Math.max(...pr.map(x=>x.v)))}<div class="legend"><span><i style="background:var(--bad)"></i>Close call</span><span><i style="background:var(--accent)"></i>Other tours</span></div></div>`;
  const lessons=[...T].filter(t=>t.lesson).sort((a,b)=>(b.date||"").localeCompare(a.date||""));
  if(lessons.length) h+=`<h2>Your lessons</h2>`+lessons.map(t=>`<div class="lesson"><b>${esc(t.lesson)}</b><div class="small muted">${esc(t.name)} · ${fmtDate(t.date)}</div></div>`).join("");
  h+=`<p class="note" style="margin-top:20px">A mirror for your own decisions, not avalanche advice. Patterns from a few tours can be chance. Always check the SLF bulletin and get proper training.</p>`;
  return h;
}

/* ---------- data ---------- */
function syncOn(){ try{ const c=JSON.parse(localStorage.getItem("sync.cfg")||"null"); return !!(c&&c.token&&c.repo) }catch(e){ return false } }
function viewData(){
  const last=meta.lastExport?new Date(meta.lastExport).toLocaleDateString(undefined,{day:"numeric",month:"short",year:"numeric"}):"never";
  const hist=history();
  return `<div class="top"><div><h1>Your data</h1><div class="sub">Stored in Safari on this device${syncOn()?", with a copy in your private GitHub repo":""}</div></div></div>${noticeBar()}
  <div class="card stack">
    <div><b>${tours.length}</b> debrief${tours.length===1?"":"s"} stored · last backup: ${last}</div>
    <div class="small muted">App version: ${APP_VER}</div>
    <button class="btn primary block" data-act="export">Export backup (.json)</button>
    <button class="btn block" data-act="copy">Copy backup as text</button>
    <button class="btn block" data-act="pickFile">Import backup</button>
  </div>
  <p class="note" style="margin-top:14px">${syncOn()
    ?"Cloud sync is on: your debriefs are also saved as a file in your private GitHub repo, with every earlier version kept in its history, and merged tour by tour between your devices. Deleting a tour here deletes it from the repo's current file, but older commits still contain it. Safari may delete website data after a few weeks without a visit, so export a backup now and then."
    :"Cloud sync is off, so everything exists only on this device. Safari may delete website data after a few weeks without a visit. Export a backup to Files or iCloud Drive every so often."} Importing merges by tour, keeping the newest version of each. The backup file never contains your Nolio key or sync token.</p>
  ${nolioCard()}
  <h2>Recently removed</h2>
  <div class="card stack">${hist.length?hist.slice().reverse().slice(0,12).map(e=>`<div class="row"><div class="grow" style="min-width:0"><div class="ellipsis">${esc(e.rec.name||"Untitled tour")}</div><div class="small muted ellipsis">${esc(e.reason)}${e.at?" · "+new Date(e.at).toLocaleDateString(undefined,{day:"numeric",month:"short"}):""}</div></div><button class="btn" data-act="restore" data-arg="${hist.indexOf(e)}">Restore</button></div>`).join(""):`<div class="small muted">Tours you delete, or that another device replaces, wait here on this device so nothing is lost by accident.</div>`}</div>
  <h2>Paste a backup</h2>
  <div class="card stack"><textarea id="pasteBox" placeholder="Paste exported JSON here"></textarea><button class="btn block" data-act="importPaste">Import pasted text</button></div>
  <h2>Where data is sent</h2>
  <div class="card small stack" style="line-height:1.5">
    <div><b>GitHub</b> (api.github.com): only if you turn on cloud sync or photo upload. Your debriefs and photos go to your private repo, using your token. Needs that repo to stay private; the app re-checks this.</div>
    <div><b>Nolio</b> (www.nolio.io and its file host): only if you added a Nolio key. Sends the key to read your workouts and downloads their GPS files.</div>
    <div><b>swisstopo</b> (api3.geo.admin.ch) and <b>OpenStreetMap Overpass</b> mirrors: sent the outline of a tour's GPS track (coordinates, not your name) to find summits.</div>
    <div><b>Your tour book website</b> (default loriskaufmann.ch): asked which uploaded photo ids it has received.</div>
    <div>Nothing is sent for ads or analytics. Full list: DATA-TRANSFERS.md in the project repo.</div>
  </div>
  <h2>Danger zone</h2>
  <button class="btn danger block" data-act="wipe">Delete all debriefs</button>`;
}
function noticeBar(){
  const k=Object.keys(notes); if(!k.length) return "";
  return k.map(x=>`<div class="note row" style="margin-bottom:12px;border-color:var(--bad);color:var(--text)"><span class="grow">⚠︎ ${esc(notes[x])}</span><button class="btn ghost small" data-act="dismissNote" data-arg="${esc(x)}" aria-label="Dismiss">✕</button></div>`).join("");
}
// Backups hold tours only: the Nolio key, the sync token and every other credential are never part of a backup.
function payload(){return JSON.stringify({app:"tour-debrief",version:1,exported:new Date().toISOString(),tours},null,1)}
function markExported(){meta.lastExport=Date.now();saveMeta()}
function exportJSON(){
  const blob=new Blob([payload()],{type:"application/json"});
  const name=`tour-debrief-${today()}.json`;
  try{
    const file=new File([blob],name,{type:"application/json"});
    if(navigator.canShare&&navigator.canShare({files:[file]})){navigator.share({files:[file],title:name}).then(()=>{markExported();toast("Backup shared");render()}).catch(()=>{});return}
  }catch(e){}
  const a=document.createElement("a");a.href=URL.createObjectURL(blob);a.download=name;document.body.appendChild(a);a.click();
  setTimeout(()=>{URL.revokeObjectURL(a.href);a.remove()},1000);markExported();toast("Backup downloaded");render();
}
function copyJSON(){navigator.clipboard.writeText(payload()).then(()=>{markExported();toast("Copied");render()},()=>toast("Copy failed"))}
function importText(txt){
  let r; try{r=S.parseBackup(String(txt||""))}catch(e){toast(e.message||"That isn't a backup");return}
  if(!r.list.length){toast(r.dropped?"None of the "+r.dropped+" records in this file could be used":"No tours found");return}
  let added=0,updated=0;
  const next=tours.slice(), deleted={...tombs}, copies=[];
  for(const t of r.list){
    if(t.region&&REGION_RENAMED[t.region]) t.region=REGION_RENAMED[t.region];
    const i=next.findIndex(x=>x.id===t.id);
    if(i<0){next.push(t);added++;delete deleted[t.id]}
    else if((t.updated||0)>(next[i].updated||0)){copies.push(copyEntry(next[i],"replaced by an import"));next[i]=t;updated++}
  }
  if(!save(next,deleted,copies)) return;
  toast(`Imported: ${added} new, ${updated} updated`+(r.dropped?`, ${r.dropped} skipped as unreadable`:"")+(r.ignored?`, ${r.ignored} unknown field${r.ignored>1?"s":""} ignored`:""));go("tours");
}
$("#importFile").addEventListener("change",e=>{const f=e.target.files[0];e.target.value="";if(!f)return;if(f.size>S.LIM.json){toast("That file is too large to be a backup (over 25 MB)");return}f.text().then(importText,()=>toast("Could not read that file"))});
function wipe(){
  if(!confirm("Delete ALL debriefs on this device? Cloud sync will delete them on your other devices too. They stay in Data → Recently removed on this device.")) return;
  const now=Date.now(), deleted={...tombs};
  for(const t of tours) deleted[t.id]=now;
  if(!save([],deleted,tours.map(t=>copyEntry(t,"deleted here")))) return;
  toast("All deleted");go("tours");
}
function restoreCopy(i){
  const h=history(), e=h[i]; if(!e) return;
  const next=tours.slice(), deleted={...tombs}, copies=[];
  const j=next.findIndex(t=>t.id===e.rec.id);
  const updated=Math.max(Date.now(),(deleted[e.rec.id]||0)+1,(next[j]?.updated||0)+1);
  const rec={...e.rec,updated};
  if(j>=0){copies.push(copyEntry(next[j],"replaced by a restore"));next[j]=rec} else next.push(rec);
  delete deleted[rec.id];
  if(!save(next,deleted,copies,i)) return;
  toast("Restored"); render();
}

/* ---------- Nolio: FIT track + region ---------- */
const parseFit=S.parseFit; // bounds-checked reader, see schema.js
// Douglas-Peucker in local metres, keeps shape within tol metres
function simplify(pts,tol){
  if(pts.length<3) return pts.slice();
  const k=111320, c=Math.cos(pts[0][0]*Math.PI/180);
  const X=pts.map(q=>q[1]*k*c), Y=pts.map(q=>q[0]*k);
  const keep=new Uint8Array(pts.length); keep[0]=keep[pts.length-1]=1;
  const st=[[0,pts.length-1]];
  while(st.length){
    const [a,b]=st.pop(); let md=0,mi=-1;
    const dx=X[b]-X[a],dy=Y[b]-Y[a],L=dx*dx+dy*dy;
    for(let i=a+1;i<b;i++){
      let t=L?((X[i]-X[a])*dx+(Y[i]-Y[a])*dy)/L:0; t=Math.max(0,Math.min(1,t));
      const ex=X[a]+t*dx-X[i],ey=Y[a]+t*dy-Y[i],d=ex*ex+ey*ey;
      if(d>md){md=d;mi=i}
    }
    if(mi>0&&md>tol*tol){keep[mi]=1;st.push([a,mi],[mi,b])}
  }
  return pts.filter((_,i)=>keep[i]);
}
// compact text encoding (polyline-style varints): lat,lon at 1e-5°, elevation m, seconds from start
function encTrack(pts){
  const t0=pts[0][3]||0; let prev=[0,0,0,0], s="";
  const enc=v=>{v=v<0?~(v<<1):v<<1;let o="";while(v>=0x20){o+=String.fromCharCode((0x20|(v&0x1f))+63);v>>=5}return o+String.fromCharCode(v+63)};
  for(const q of pts){
    const cur=[Math.round(q[0]*1e5),Math.round(q[1]*1e5),Math.round(q[2]??prev[2]),q[3]?q[3]-t0:prev[3]];
    for(let i=0;i<4;i++) s+=enc(cur[i]-prev[i]);
    prev=cur;
  }
  return {v:1,t0,p:s};
}
function decTrack(trk){
  if(!trk||!trk.p) return [];
  const s=trk.p, out=[], cur=[0,0,0,0]; let i=0, j=0;
  while(i<s.length){
    let r=0,sh=0,b; do{b=s.charCodeAt(i++)-63;r|=(b&0x1f)<<sh;sh+=5}while(b>=0x20);
    cur[j]+=(r&1)?~(r>>1):(r>>1);
    if(++j===4){out.push([cur[0]/1e5,cur[1]/1e5,cur[2],trk.t0?trk.t0+cur[3]:null]);j=0}
  }
  return out;
}
function trackStats(raw){
  let hi=null, hiAt=null;
  // smooth altitude a little (moving average of 5) before taking the high point
  for(let i=0;i<raw.length;i++){
    let s=0,c=0; for(let k=Math.max(0,i-2);k<=Math.min(raw.length-1,i+2);k++) if(raw[k][2]!=null){s+=raw[k][2];c++}
    if(c&&(hi===null||s/c>hi)){hi=s/c;hiAt=raw[i]}
  }
  return {hi:hi===null?null:Math.round(hi),hiAt};
}
let _regions=null;
async function loadRegions(){ if(!_regions) _regions=fetch("regions.json").then(r=>r.json()).catch(()=>{_regions=null;return []}); return _regions; }
function inRing(lon,lat,r){let c=false;for(let i=0,j=r.length-1;i<r.length;j=i++){const a=r[i],b=r[j];if((a[1]>lat)!==(b[1]>lat)&&lon<(b[0]-a[0])*(lat-a[1])/(b[1]-a[1])+a[0])c=!c}return c}
async function regionAt(lat,lon){
  if(lat==null||lon==null) return "";
  const R=await loadRegions();
  for(const [name,rings] of R) if(rings.some(r=>inRing(lon,lat,r))) return name;
  return "";
}

/* ---------- Nolio: workouts → debriefs ---------- */
const NOLIO_API="https://www.nolio.io/api/v2/", NOLIO_SKI="spt_FtGBUhCPwm4igvW"; // Ski mountaineering
const NKEY="nolio.key", NCACHE="nolio.cache", NSKIP="avy.nolio.v1"; // skipped ids sync to the private data repo; the key and the cache stay on this device
// The key is a credential: it lives under "nolio.key" on this device only. Older versions stored it as "avy.nolio.key",
// which cloud sync copied to the private repo. Move it back out here; sync removes the old copy from the repo.
try{const old=localStorage.getItem("avy.nolio.key");if(old){if(!localStorage.getItem(NKEY))localStorage.setItem(NKEY,old);localStorage.removeItem("avy.nolio.key")}}catch(e){}
const nolioKey=()=>{try{return localStorage.getItem(NKEY)||""}catch(e){return""}};
const own=(o,k)=>Object.prototype.hasOwnProperty.call(o,k);
const mval=m=>({value:m&&typeof m==="object"&&isFinite(+m.value)&&+m.value>=0&&+m.value<1e7?+m.value:0});
// Anything from the Nolio API (or the cache of it) is reduced to the few fields used, with checked types.
function cleanW(w){
  if(!w||typeof w!=="object"||!S.isId(w.id)) return null;
  const o={id:w.id,name:S.oneLine(w.name,200),sport:typeof w.sport==="string"&&/^[\w-]{1,40}$/.test(w.sport)?w.sport:"",
    date_start:/^\d{4}-\d{2}-\d{2}$/.test(w.date_start||"")?w.date_start:"",start_city:S.oneLine(w.start_city,100)};
  for(const k of ["distance","total_distance","elevation_gain","duration","total_duration"]) if(w[k]) o[k]=mval(w[k]);
  const la=+w.start_latitude, lo=+w.start_longitude;
  if(w.start_latitude!=null&&isFinite(la)&&isFinite(lo)&&Math.abs(la)<=90&&Math.abs(lo)<=180){ o.start_latitude=la; o.start_longitude=lo; }
  if(typeof w.file_url==="string"){ try{ const u=new URL(w.file_url); if(u.protocol==="https:"&&!u.username&&!u.password) o.file_url=u.href }catch(e){} }
  return o;
}
const kindOf=sp=>runName(sp)?"run":rideName(sp)?"ride":"";
const runName=sp=>typeof sp==="string"&&own(NOLIO_RUN,sp)?NOLIO_RUN[sp]:"";
let nCache=(c=>({at:Number.isFinite(c&&c.at)?c.at:0,list:Array.isArray(c&&c.list)?c.list.slice(0,100).map(cleanW).filter(Boolean):[]}))(ls.get(NCACHE,null)), nBusy=false;
const fmtDur=s=>{s=Math.round(Number(s)||0);if(!s)return"";const h=Math.floor(s/3600),m=Math.round((s%3600)/60);return m===60?`${h+1}:00`:`${h}:${String(m).padStart(2,"0")}`};
const isoDay=d=>d.getFullYear()+"-"+String(d.getMonth()+1).padStart(2,"0")+"-"+String(d.getDate()).padStart(2,"0");
const daysAgo=n=>isoDay(new Date(Date.now()-n*864e5));
async function nolioGet(path,params){
  const u=new URL(NOLIO_API+path); Object.entries(params||{}).forEach(([k,v])=>u.searchParams.set(k,v));
  const r=await fetch(u.href,{headers:{Authorization:"Bearer "+nolioKey(),Accept:"application/json"}});
  let j=null; try{j=await r.json()}catch(e){}
  if(!r.ok){const e=new Error((j&&j.error&&j.error.message)||("Nolio error "+r.status));e.status=r.status;throw e}
  return j;
}
const NOLIO_XC=["spt_60FFcXVtSoasCgj","spt_8Wkfia7SvLrqmHc","spt_R2d5EkFA0al5mZB"]; // XC classic, skate, double poling
const NOLIO_RIDE={"spt_B41yRYTUXKNmWr8":"Road ride","spt_jOetU543JVoHN6Q":"MTB ride","spt_huuRRDBcLJEfV4W":"Gravel ride"}; // outdoor rides only: Home Trainer and Elliptical never
const rideName=sp=>typeof sp==="string"&&own(NOLIO_RIDE,sp)?NOLIO_RIDE[sp]:"";
const NOLIO_RUN={"spt_kNYHjuEzDJRiYCX":"Run","spt_YprHS7jgV5vdsz0":"Trail run","spt_H5vx5Of2XbeazSo":"Hike"}; // treadmill never
const NHI="nolio.hi"; let nHi=(o=>{const r={};if(o&&typeof o==="object"&&!Array.isArray(o))for(const k of Object.keys(o).slice(0,300))if(S.isId(k)&&Number.isFinite(o[k])&&o[k]>=0&&o[k]<9000)r[k]=o[k];return r})(ls.get(NHI,{})); // high point per run, from its FIT file (device only)
const gainOf=w=>w.elevation_gain?w.elevation_gain.value:0, kmOf=w=>(w.total_distance||w.distance)?(w.total_distance||w.distance).value:0;
// Ski: every ski mountaineering workout, XC ski from 600 m up (the watch has no skimo mode).
// Runs and hikes: the big ones only, 1000 m+ climbing, 25 km+, or a high point above 2000 m (peak bagging).
const isTourish=w=>w.sport===NOLIO_SKI||(NOLIO_XC.includes(w.sport)&&gainOf(w)>=600)||
  (!!runName(w.sport)&&(gainOf(w)>=1000||kmOf(w)>=25||(nHi[w.id]||0)>2000));
const needsHi=w=>!!runName(w.sport)&&!isTourish(w)&&gainOf(w)>=300&&!own(nHi,w.id);
// FIT download: https only, refuses anything over the size limit before and while reading.
async function fetchFit(url){
  const ac=new AbortController(), tm=setTimeout(()=>ac.abort(),90000); // a stuck download must end with a message
  let r; try{ r=await fetch(url,{credentials:"omit",referrerPolicy:"no-referrer",signal:ac.signal}) }catch(e){ throw new Error(e&&e.name==="AbortError"?"FIT download timed out after 90 s":(e&&e.message||"FIT download failed")) } finally{ clearTimeout(tm) }
  if(!r.ok) throw new Error("FIT download failed ("+r.status+")");
  const len=+r.headers.get("content-length"); if(len>S.FIT_MAX) throw new Error("FIT file too large");
  const buf=await r.arrayBuffer(); if(buf.byteLength>S.FIT_MAX) throw new Error("FIT file too large"); return buf;
}
async function fitHigh(id){ // high point of one workout, from its FIT file
  const d=cleanW(await nolioGet("real/trainings/"+encodeURIComponent(id)+"/")); if(!d||!d.file_url) return 0;
  return trackStats(parseFit(await fetchFit(d.file_url))).hi||0;
}
async function nolioCandidates(){
  const all=await nolioRecent(30);
  for(const w of all.filter(needsHi).slice(0,6)){try{nHi[w.id]=await fitHigh(w.id)}catch(e){}}
  const keep=new Set(all.map(w=>w.id)); for(const k in nHi) if(!keep.has(k)) delete nHi[k];
  ls.set(NHI,nHi);
  return all.filter(isTourish);
}
async function nolioRecent(days){ // every sport: the watch may log a tour as XC skiing until it's changed in Nolio
  const from=new Date(Date.now()-days*864e5);
  const j=await nolioGet("real/trainings/",{date_from:isoDay(from),limit:100,
    fields:"id,name,sport,date_start,hour_start,duration,distance,elevation_gain,start_city"});
  return arr(j&&j.data).slice(0,100).map(cleanW).filter(Boolean);
}
async function checkNolio(force){
  if(!nolioKey()||nBusy||!navigator.onLine) return;
  if(!force&&Date.now()-(nCache.at||0)<10*60e3) return;
  nBusy=true;
  try{ nCache={at:Date.now(),list:await nolioCandidates()}; ls.set(NCACHE,nCache); delete notes.nolio; if(view.name==="tours") render(); }
  catch(e){ if(e.status===401||e.status===403) note("nolio","Nolio did not accept the key. Check or replace it under Data."); else if(force||nCache.list.length||!e.status) note("nolio",navigator.onLine?"Could not read Nolio ("+(e.status?"error "+e.status:"no answer")+"). Tours from the watch are not being checked right now.":"Offline, Nolio not checked."); }
  finally{ nBusy=false; }
  backfillSummits();
}
const nSkip=()=>arr(ls.get(NSKIP,{skip:[]}).skip);
function nolioPending(){
  if(!nolioKey()) return [];
  const used=new Set(tours.flatMap(S.nolioIds)), skip=new Set(nSkip());
  return arr(nCache.list).filter(w=>isTourish(w)&&!used.has(w.id)&&!skip.has(w.id));
}
function skipNolio(id){const s=nSkip();ls.set(NSKIP,{skip:id==="all"?[...new Set([...s,...nolioPending().map(w=>w.id)])]:[...s,id].slice(-300)});render()}
const wLine=w=>[fmtDate(w.date_start),w.race?"Race":"",NOLIO_XC.includes(w.sport)?"logged as XC ski":runName(w.sport)||rideName(w.sport),w.start_city?String(w.start_city).replace(/, CH$/,""):"",w.distance?fmtKm(w.distance.value)+" km":"",w.elevation_gain?"↑"+fmtM(w.elevation_gain.value)+" m":""].filter(Boolean).join(" · ");
function nolioBanner(){
  const p=nolioPending(); if(!p.length) return "";
  return `<div class="card stack" style="margin-bottom:12px;border-left:4px solid var(--accent)"><div class="row"><b class="grow">New tour${p.length>1?"s":""} in Nolio</b>${p.length>1?`<button class="btn ghost small" data-act="skipNolio" data-arg="all">Skip all</button>`:""}</div>`+
    p.slice(0,3).map(w=>`<div class="row"><div class="grow" style="min-width:0"><div class="ellipsis">${esc(w.name||"Ski tour")}</div><div class="small muted ellipsis">${esc(wLine(w))}</div></div>
      <button class="btn ghost" aria-label="Skip" data-act="skipNolio" data-arg="${esc(w.id)}">✕</button><button class="btn primary" data-act="debriefNolio" data-arg="${esc(w.id)}">Debrief</button></div>`).join("")+(p.length>3?`<div class="small muted">+ ${p.length-3} more, they show up here once you've done these</div>`:"")+`</div>`;
}
// Everything the debrief can take from one Nolio workout, track included
async function nolioPatch(id,opt){ // opt.quick: no peak/pass look-up (it can take minutes, the caller does it separately)
  const w=cleanW(await nolioGet((/^cmp_/.test(id)?"real/competitions/":"real/trainings/")+encodeURIComponent(id)+"/")); // races (Nolio competitions) are a separate collection
  if(!w) throw new Error("Nolio sent a workout this app cannot read");
  const P={nolio:w.id,sport:w.sport,kind:kindOf(w.sport),date:w.date_start||"",nolioName:w.name||"",startCity:w.start_city||""};
  if(w.total_distance||w.distance) P.dist=String(Math.round((w.total_distance||w.distance).value*10)/10);
  if(w.elevation_gain) P.gain=String(Math.round(w.elevation_gain.value));
  if(w.total_duration||w.duration){ P.dur=fmtDur((w.total_duration||w.duration).value); P.mv=P.dur; } // Nolio's duration is the default (moving) time
  let at=w.start_latitude!=null?[w.start_latitude,w.start_longitude]:null;
  if(w.file_url){
    try{
      const raw=parseFit(await fetchFit(w.file_url)), fi=raw.info||{};
      if(raw.length<=1) P.trkMsg=`the file has ${fi.records||0} records, ${fi.withPos||0} with a GPS position (${Math.round((fi.bytes||0)/1024)} kB)`;
      else if(fi.err) P.trkWarn=fi.err;
      if(raw.length>1){
        let k=raw.findIndex(q=>q[2]!=null);           // fill missing altitudes from neighbours
        if(k>=0){for(let i=0;i<raw.length;i++){if(raw[i][2]==null)raw[i][2]=raw[k][2];else k=i}}
        const st=trackStats(raw);
        if(st.hi!=null){P.maxElev=String(st.hi);at=[st.hiAt[0],st.hiAt[1]]}
        const ts=raw.map(q=>q[3]).filter(v=>v!=null); if(ts.length>1&&ts[ts.length-1]>ts[0]) P.el=fmtDur(ts[ts.length-1]-ts[0]); // elapsed: first to last timestamp
        P.trk=encTrack(simplify(raw,5));
        if(opt&&opt.quick){} else if(P.kind==="ride"){ try{const r=await findSummits(P.trk,true);P.passes=r.peaks;P.passesChecked=1;P.passesNote=r.note}catch(e){P.passesNote=S.oneLine("Automatic pass lookup failed: "+String(e&&e.message||e),400)} } // rides: passes instead of summits
        else try{const r=await findSummits(P.trk);P.peaks=r.peaks;P.peakNear=r.near;P.peaksChecked=1}catch(e){}
      }
    }catch(e){P.trkErr=1;P.trkMsg=String(e&&e.message||e).slice(0,60)}
  } else P.trkMsg="Nolio has no file for this workout";
  if(at) P.region=await regionAt(at[0],at[1]);
  return P;
}
function applyPatch(T,P){ // measured values win; your own words stay
  for(const k of ["nolio","date","dist","gain","dur","mv","el","maxElev","trk","startCity","peaks","peakNear","peaksChecked","passes","passesChecked","passesNote"]) if(P[k]!==undefined&&P[k]!=="") T[k]=P[k];
  if(!String(T.name||"").trim()) T.name=arr(P.peaks).length?P.peaks.map(p=>p.n).join(" – "):(P.nolioName||"");
  if(P.kind!=null) T.kind=P.kind;
  if(!S.regionList(T).length&&P.region){ T.regions=[P.region]; T.region=P.region; }
  return T;
}
async function debriefNolio(id){
  const d=ls.get(DRAFT,null);
  if(d&&!d.id&&(String(d.name||"").trim()||d.story)&&d.nolio!==id&&!confirm("Replace your unsaved debrief draft with this Nolio tour?")) return;
  toast("Loading from Nolio…");
  let P; try{P=await nolioPatch(id)}catch(e){toast(e.status===401?"Nolio key not accepted":"Could not load from Nolio");return}
  if(!ls.set(DRAFT,applyPatch(blank(),P))) return;
  go("form",null);
  toast(P.trk?"Filled from Nolio, GPS track attached":"Filled from Nolio");
}
// Historical browser (Fill from Nolio): any month, season or date range, paged with the API's cursor (100 per request,
// one more request per tap on "Load more"). Filters run on the device. The FIT file and the summit lookup only run
// for the one activity you tap (nolioPatch), never for the list.
let NB=null;
const NB_STYLE='style="min-height:44px;padding:10px 13px;border-radius:12px;border:1px solid var(--line);background:var(--surface2);width:100%;box-sizing:border-box"';
const nbKind=w=>w.race?"race":w.sport===NOLIO_SKI||NOLIO_XC.includes(w.sport)?"ski":w.sport==="spt_H5vx5Of2XbeazSo"?"hike":runName(w.sport)?"run":rideName(w.sport)?"ride":"other";
const validDay=v=>typeof v==="string"&&/^\d{4}-\d{2}-\d{2}$/.test(v)&&v>="2000-01-01"&&v<=today();
function nbRanges(){
  const o=[["Last 60 days",daysAgo(60),""]], y=new Date().getFullYear(), now=today();
  for(let yr=y;yr>=y-2;yr--){ o.push(["Summer "+yr,yr+"-06-01",yr+"-09-30"]); o.push(["Winter "+(yr-1)+"/"+String(yr).slice(2),(yr-1)+"-12-01",yr+"-04-30"]); }
  for(let i=0;i<24;i++){ const d=new Date(y,new Date().getMonth()-i,1); o.push([d.toLocaleDateString(undefined,{month:"long",year:"numeric"}),isoDay(d),isoDay(new Date(d.getFullYear(),d.getMonth()+1,0))]); }
  return o.filter(r=>r[1]<=now);
}
const CMP_FIELDS="id,name,sport,date_start,hour_start,duration,distance,elevation_gain"; // competitions have no start_city: Nolio answers 400 for it and the whole race list failed (debrief-v38)
async function nbLoad(reset){
  if(!NB||(!reset&&NB.busy)) return;
  if(reset) NB=Object.assign({},NB,{list:[],races:[],after:"",more:false,busy:false}); // a new object drops any answer still on its way
  const N=NB; N.busy=true; N.err=""; nbDraw();
  try{
    const q={limit:100,date_from:N.from,fields:"id,name,sport,date_start,hour_start,duration,distance,elevation_gain,start_city"};
    if(N.to) q.date_to=N.to; if(N.after) q.starting_after=N.after;
    const j=await nolioGet("real/trainings/",q), d=arr(j&&j.data).slice(0,100), last=d.length&&d[d.length-1]&&d[d.length-1].id;
    if(N!==NB) return;
    const seen=new Set(N.list.map(w=>w.id)), repeats=seen.has(last);
    for(const w of d.map(cleanW).filter(Boolean)) if(!seen.has(w.id)){N.list.push(w);seen.add(w.id)}
    N.more=!!(j&&j.has_more)&&S.isId(last)&&!repeats;
    if(j?.has_more&&!N.more) N.err="Training results are incomplete. The page did not advance.";
    N.after=N.more?last:"";
    if(!q.starting_after){ // Competition pagination is unconfirmed. Flag incomplete coverage.
      try{ const c=await nolioGet("real/competitions/",{limit:100,date_from:N.from,fields:CMP_FIELDS}); if(N!==NB) return;
        N.raceWarning=(!Array.isArray(c?.data)||c.has_more||c.data.length>=100)?"Competition results may be incomplete. Only the first page was checked.":"";
        N.races=arr(c&&c.data).slice(0,100).map(cleanW).filter(Boolean).map(w=>Object.assign(w,{race:true}));
        if(N.to) N.races=N.races.filter(w=>w.date_start&&w.date_start<=N.to); }catch(e){ if(N===NB){N.races=[];N.raceWarning="Competitions could not be retrieved. Results are incomplete."} }
    }
  }catch(e){ if(N!==NB) return; N.err=e.status===401||e.status===403?"Nolio key not accepted. Check it under Data.":e.status===429?"Nolio asked to slow down. Try again in a while.":"Could not reach Nolio."; }
  N.busy=false; nbDraw();
}
function nbDraw(){
  const box=$("#nbList"); if(!box||!NB) return;
  const used=new Set(tours.flatMap(S.nolioIds)), inForm=new Set(arr(F.stages).map(s=>s.nolio)), q=NB.q.trim().toLowerCase();
  const rows=NB.list.concat(arr(NB.races)).sort((a,b)=>String(b.date_start).localeCompare(String(a.date_start))).filter(w=>(w.distance||w.elevation_gain)&&(NB.type==="all"||nbKind(w)===NB.type)&&(!NB.hide||!used.has(w.id))&&(!q||(w.name+" "+w.start_city).toLowerCase().includes(q)));
  const multi=NB.multi, sel=NB.sel||[];
  box.innerHTML=(multi&&sel.length?`<button type="button" class="btn primary block" data-act="nbBuild">Add ${sel.length} selected as stages</button>`:"")+rows.map(w=>{
    const on=sel.includes(w.id), blocked=multi&&(used.has(w.id)||inForm.has(w.id));
    return `<button type="button" class="tour" ${blocked?"disabled":""} data-act="${multi?"nbToggle":"fillNolio"}" data-arg="${esc(w.id)}">${multi?`<span aria-hidden="true">${on?"☑":"☐"}</span>`:""}<div class="grow" style="min-width:0"><b class="ellipsis">${esc(w.name||"Workout")}</b><div class="small muted ellipsis">${esc(wLine(w))}${used.has(w.id)?" · already documented":inForm.has(w.id)?" · already a stage":""}</div></div></button>`}).join("")+
    (NB.busy?`<div class="small muted">Loading…</div>`:NB.err?`<div class="small muted">${esc(NB.err)}</div>`:!rows.length?`<div class="small muted">${NB.list.length?"Nothing matches these filters.":NB.raceWarning?"No matching workouts on this page.":"No workouts in this period."}</div>`:"")+
    (NB.raceWarning?`<div class="small muted" role="status">${esc(NB.raceWarning)}</div>`:"")+
    (!NB.busy&&NB.more?`<button type="button" class="btn block" data-act="nbMore">Load more (${NB.list.length} loaded)</button>`:"");
}
function nbRange(v){
  const r=NB.ranges[+v], cu=$("#nbCustom");
  if(v==="c"){ cu.classList.remove("hidden"); nbCustom(); return; }
  if(!r) return; cu.classList.add("hidden"); NB.from=r[1]; NB.to=r[2]; nbLoad(true);
}
function nbCustom(){
  const a=$("#nbFrom").value, b=$("#nbTo").value;
  if(!validDay(a)||(b&&!validDay(b))||(b&&b<a)) return; // wait for a valid pair
  NB.from=a; NB.to=b; nbLoad(true);
}
async function pickNolio(){
  const box=$("#nolioPick"); if(!box) return;
  if(!box.classList.contains("hidden")){box.classList.add("hidden");return}
  box.classList.remove("hidden");
  const ranges=nbRanges(); NB={ranges,from:ranges[0][1],to:"",type:"all",q:"",hide:true,multi:false,sel:[],list:[],after:"",more:false,busy:false,err:""};
  box.innerHTML=`<select id="nbRange" class="sel" ${NB_STYLE}>${ranges.map((r,i)=>`<option value="${i}">${esc(r[0])}</option>`).join("")}<option value="c">Custom range…</option></select>
    <div id="nbCustom" class="row hidden"><input type="date" id="nbFrom" aria-label="From" min="2000-01-01" max="${esc(today())}" ${NB_STYLE}><input type="date" id="nbTo" aria-label="To" min="2000-01-01" max="${esc(today())}" ${NB_STYLE}></div>
    <div class="row"><select id="nbType" class="sel" aria-label="Type" ${NB_STYLE}>${[["all","All types"],["ski","Ski"],["run","Run"],["hike","Hike"],["ride","Ride"],["race","Race"],["other","Other"]].map(t=>`<option value="${t[0]}">${t[1]}</option>`).join("")}</select>
      <input type="search" id="nbQ" placeholder="Search name" aria-label="Search name" autocomplete="off" maxlength="60" ${NB_STYLE}></div>
    <label class="small row"><input type="checkbox" id="nbHide" checked> Hide already documented</label>
    <label class="small row"><input type="checkbox" id="nbMulti"> Select several activities (multi-day adventure)</label>
    <div id="nbList" class="stack"></div>`;
  nbLoad(true);
}
// Multi-day adventure: every selected Nolio activity becomes one stage (own sport, date, numbers, track).
// The tour's totals are the sums of its stages, so everything that reads dist/gain/dur/maxElev keeps working.
function nbToggle(id){
  const i=NB.sel.indexOf(id); if(i>=0) NB.sel.splice(i,1); else if(NB.sel.length<S.LIM.stages) NB.sel.push(id); else toast("Up to "+S.LIM.stages+" stages");
  nbDraw();
}
const primaryStages=t=>arr(t.stages).filter(s=>!s.sup);
function validJourney(stages){
  if(!stages.some(s=>!s.sup)){ toast("Keep at least one primary stage.");return false }
  const total=S.stageTotals(stages);
  if(+total.dist>5000 || +total.gain>50000 || parseInt(total.dur,10)>999){
    toast("This journey exceeds the supported totals. No stages were changed.");return false;
  }
  return true;
}
function applyStages(T){
  const st=arr(T.stages); if(!st.length){T.dateEnd="";return T}
  const x=S.stageTotals(st);
  T.dist=x.dist; T.gain=x.gain; T.dur=x.dur; T.maxElev=x.maxElev; if(x.date) T.date=x.date; T.dateEnd=x.dateEnd>x.date?x.dateEnd:"";
  T.trk=null; T.nolio=""; T.trkErr=0;
  const pr=primaryStages(T), seen=new Set(); T.peaks=pr.flatMap(s=>arr(s.peaks)).filter(p=>!seen.has(p.n)&&seen.add(p.n)); // headline = primary stages only
  T.peaksChecked=1; T.peakNear=null;
  const ks=[...new Set(pr.map(s=>kindOf(s.sport)))];
  // Only explicitly winter activities qualify for the untrimmed ski default.
  T.kind=ks.length===1 && ks[0]?ks[0]:pr.every(s=>s.sport===NOLIO_SKI||NOLIO_XC.includes(s.sport))?"":"run";
  const seenP=new Set(); T.passes=pr.flatMap(s=>arr(s.passes)).filter(p=>!seenP.has(p.n)&&seenP.add(p.n)); T.passesChecked=T.kind==="ride"||T.passes.length?1:0;
  return T;
}
async function nbBuild(){
  if(!NB||!NB.sel.length) return;
  const ids=NB.sel.slice(), byId=new Map(NB.list.map(w=>[w.id,w])), got=[]; let region="";
  const original=F, current=arr(F.stages).slice();
  if(F.nolio && !current.length){
    // Older solo records stored a category but no sport ID. Never guess a Nolio ID.
    if(F.trk && F.trk.p.length>S.LIM.stageTrkChars){toast("Original track is too large for a stage. Original kept.");return}
    const source=byId.get(F.nolio)||nCache.list.find(w=>w.id===F.nolio);
    current.push({...F,sport:source?.sport||"",name:F.nolioName||F.name});
  }else if(F.trk || F.nolio){
    toast("Keep this original track in its own tour. Nothing was added.");return;
  }
  if(current.length+ids.length>S.LIM.stages || ids.some(id=>current.some(s=>s.nolio===id))){
    toast("Choose distinct activities, up to 30 stages in total.");return;
  }
  for(let i=0;i<ids.length;i++){
    toast(`Loading stage ${i+1} of ${ids.length} from Nolio…`);
    let P; try{P=await nolioPatch(ids[i])}catch(e){toast(e.status===401?"Nolio key not accepted":"Could not load all stages from Nolio, nothing was added");return}
    if(F!==original || P.nolio!==ids[i]){toast("The activity changed. Nothing was added.");return}
    if(!region&&P.region) region=P.region;
    if(!P.trk&&P.trkMsg) toast(`Stage ${i+1}: no track (${P.trkMsg}). Reload it later from the stage list.`);
    if(P.trk&&P.trk.p.length>S.LIM.stageTrkChars){P.trk=null;toast("A stage track was too long to keep, its numbers are kept")}
    got.push({nolio:P.nolio,sport:P.sport||"",date:P.date||(byId.get(ids[i])||{}).date_start||"",name:P.nolioName||"",dist:P.dist||"",gain:P.gain||"",dur:P.dur||"",mv:P.mv||"",el:P.el||"",maxElev:P.maxElev||"",trk:P.trk||null,peaks:arr(P.peaks),passes:arr(P.passes)});
  }
  const combined=S.cleanStages(current.concat(got));
  if(combined.length!==current.length+got.length || (F.trk && !combined[0]?.trk)){
    toast("A stage could not be preserved. Nothing was added.");return;
  }
  if(!validJourney(combined)) return;
  F.stages=combined.sort((a,b)=>(a.date||"")<(b.date||"")?-1:(a.date||"")>(b.date||"")?1:0);
  applyStages(F); if(!S.regionList(F).length&&region){ F.regions=[region]; F.region=region; }
  persistDraft(); NB=null; view.keep=true; render(); view.keep=false; toast(`${F.stages.length} stages, ${S.stageTotals(F.stages).days} days`);
}
function stageMove(a){
  const [i,d]=String(a).split(":").map(Number), j=i+d; if(!(i>=0&&j>=0&&j<arr(F.stages).length)) return;
  const st=F.stages.slice(); [st[i],st[j]]=[st[j],st[i]]; F.stages=st; persistDraft(); view.keep=true; render(); view.keep=false;
}
function stageSup(i){ // primary <-> supplementary training; the headline totals follow
  const next=arr(F.stages).map((s,j)=>{if(j!==i)return s;const n=Object.assign({},s);if(n.sup)delete n.sup;else n.sup=1;return n});
  if(!validJourney(next))return;
  F.stages=next;
  applyStages(F); persistDraft(); view.keep=true; render(); view.keep=false;
}
function stageDrop(i){
  const next=arr(F.stages).filter((_,j)=>j!==i);
  if(!validJourney(next))return;
  F.stages=next; applyStages(F); persistDraft(); view.keep=true; render(); view.keep=false;
}
const sportName=sp=>runName(sp)||rideName(sp)||(sp===NOLIO_SKI?"Ski mountaineering":NOLIO_XC.includes(sp)?"XC ski":"");
const stageLine=s=>[fmtDate(s.date),(s.sup?"Supplementary · ":"")+sportName(s.sport),s.dist?fmtKm(+s.dist)+" km":"",s.gain?"↑"+fmtM(+s.gain)+" m":"",s.dur||""].filter(Boolean).join(" · ");
/* Time in use: Nolio's duration (moving time) by default; Loris can switch a day, or a single tour, to the elapsed time (first to last timestamp
   of the track) or type any h:mm. dur always holds the time in use, so totals, average speed and the website just read dur. */
const elapsedOf=o=>{ if(!o) return ""; if(o.el) return o.el; if(!o.trk||!o.trk.t0) return ""; const P=decTrack(o.trk); return P.length>1&&P[P.length-1][3]>P[0][3]?fmtDur(P[P.length-1][3]-P[0][3]):""; };
const timeMode=o=>{ const el=elapsedOf(o); if(!o||!o.dur||!el) return ""; if(o.dur===el) return o.mv&&o.mv!==el?"elapsed":""; return o.mv&&o.dur!==o.mv?"adjusted":""; };
function durToggle(o,key){ const el=elapsedOf(o), mov=o.dur===el?o.mv:o.dur; if(!el||!mov||el===mov) return "";
  return `<button type="button" class="btn ghost small" style="margin-top:6px" data-act="durSwitch" data-arg="${key}">${o.dur===el?"Elapsed "+esc(el)+" · back to moving "+esc(mov):"Moving time · switch to elapsed "+esc(el)}</button>`; }
function switchTime(o){ const el=elapsedOf(o); if(!el) return; o.el=o.el||el; if(o.dur!==el&&!o.mv) o.mv=o.dur; o.dur=o.dur===el?(o.mv||o.dur):el; }
function durSwitch(a){ if(a==="form") switchTime(F); else { const i=parseInt(a,10); if(!(i>=0&&F.stages&&F.stages[i])) return; F.stages=F.stages.map((s,j)=>{if(j!==i)return s;const n=Object.assign({},s);switchTime(n);return n}); applyStages(F); }
  persistDraft(); view.keep=true; render(); view.keep=false; }
function stageDur(i,v){ v=String(v).trim(); if(!/^\d{1,3}:\d{2}$/.test(v)){toast("Time should look like 4:30");return} i=+i; if(!(i>=0&&F.stages&&F.stages[i])) return;
  F.stages=F.stages.map((s,j)=>{if(j!==i)return s;const n=Object.assign({},s);if(!n.mv&&n.dur&&n.dur!==elapsedOf(n)) n.mv=n.dur; n.dur=v;return n}); applyStages(F); persistDraft(); view.keep=true; render(); view.keep=false; }
async function stageTrack(i){ // a stage saved without a track: fetch its FIT file again (no pass look-up here: press Detect afterwards)
  i=+i; const s=F.stages&&F.stages[i]; if(!(i>=0&&s&&s.nolio)) return; const id=s.nolio;
  const show=m=>{ TRKNOTE[id]=m; view.keep=true; render(); view.keep=false; };
  show("Loading the track from Nolio…"); toast("Loading the track from Nolio…");
  try{
    let P; try{P=await nolioPatch(id,{quick:true})}catch(e){ return void show((e.status===401?"Nolio key not accepted":"Could not reach Nolio")+" ("+String(e&&e.message||e).slice(0,60)+")") }
    if(!P.trk) return void show("No track: "+(P.trkMsg||"the file has no GPS points"));
    if(P.trk.p.length>S.LIM.stageTrkChars) return void show("The track is too long to keep");
    const k=F.stages.findIndex(x=>x.nolio===id); if(k<0) return;
    F.stages=F.stages.map((x,j)=>j!==k?x:Object.assign({},x,{trk:P.trk},P.el&&!x.el?{el:P.el}:{}));
    delete TRKNOTE[id]; applyStages(F); persistDraft(); view.keep=true; render(); view.keep=false; toast("Track stored for stage "+(k+1)+". Press Detect from track to look up its passes.");
  }catch(e){ show("Unexpected error: "+String(e&&e.message||e).slice(0,80)); }
}
function stageLabel(i,v){ i=+i; if(!(i>=0&&F.stages&&F.stages[i])) return; const lb=S.oneLine(v,30).trim();
  F.stages=F.stages.map((s,j)=>{if(j!==i)return s;const n=Object.assign({},s);if(lb) n.label=lb; else delete n.label;return n}); persistDraft(); }
function stagesCard(T,edit){
  const st=arr(T.stages); if(!st.length) return "";
  const x=S.stageTotals(st);
  return `<div class="card stack"><div class="small muted">${x.days} day${x.days>1?"s":""}, ${st.length} recorded stage${st.length>1?"s":""}${edit?". Totals follow the stages.":""}</div>`+
    st.map((s,i)=>`<div class="row" ${s.sup?'style="opacity:.8"':""}><div class="grow" style="min-width:0"><div class="ellipsis"><b>${esc(s.name||"Stage "+(i+1))}</b></div><div class="small muted ellipsis">${esc(stageLine(s))}${timeMode(s)?" ("+timeMode(s)+")":""}</div></div>`+
      (edit?`<button type="button" class="btn ghost small" aria-label="${s.sup?"Make primary stage":"Mark as supplementary training"}" data-act="stageSup" data-arg="${i}">${s.sup?"Primary":"Suppl."}</button><button type="button" class="btn ghost small" aria-label="Move up" data-act="stageMove" data-arg="${i}:-1">↑</button><button type="button" class="btn ghost small" aria-label="Move down" data-act="stageMove" data-arg="${i}:1">↓</button><button type="button" class="btn ghost small" aria-label="Remove stage" data-act="stageDrop" data-arg="${i}">✕</button>`:"")+`</div>`+
      (edit&&!s.trk&&s.nolio?`<div class="row small" style="margin:2px 0"><span class="muted grow">No GPS track stored for this stage.${TRKNOTE[s.nolio]?" "+esc(TRKNOTE[s.nolio]):""}</span><button type="button" class="btn ghost small" data-act="stageTrack" data-arg="${i}">Reload track from Nolio</button></div>`:"")+
      (edit?`<div class="row small" style="gap:8px;margin:2px 0 6px"><label class="muted">Time <input type="text" inputmode="numeric" size="5" value="${esc(s.dur||"")}" placeholder="h:mm" data-stagedur="${i}" aria-label="Time in use for stage ${i+1}" style="min-height:36px;padding:4px 8px;border-radius:10px;border:1px solid var(--line);background:var(--surface2)"></label>${durToggle(s,String(i)).replace('margin-top:6px','margin-top:0')}`+
        (s.sup?`<label class="muted grow">Public label <input type="text" maxlength="30" value="${esc(s.label||"")}" placeholder="e.g. evening run" data-stagelabel="${i}" aria-label="Public label for stage ${i+1}" style="min-height:36px;padding:4px 8px;border-radius:10px;border:1px solid var(--line);background:var(--surface2);width:60%"></label>`:"")+`</div>`:"")).join("")+
    (x.sup.length?`<div class="small muted">Supplementary: ${esc(x.sup.map(k=>`${sportName(k.sport)||"other"} ${k.n}× · ${fmtKm(+k.dist)} km${+k.gain?" · ↑"+fmtM(+k.gain)+" m":""}${k.dur?" · "+k.dur:""}`).join("; "))}</div>`:"")+`</div>`;
}
async function fillNolio(id){
  if(arr(F.stages).length){toast("Use the stage selector to add to this journey.");return}
  toast("Loading from Nolio…");
  let P; try{P=await nolioPatch(id)}catch(e){toast("Could not load from Nolio");return}
  applyPatch(F,P); persistDraft(); view.keep=true; render(); view.keep=false;
  toast(P.trk?"Filled from Nolio, GPS track attached":"Filled from Nolio");
}
function dropTrack(){F.trk=null;persistDraft();view.keep=true;render();view.keep=false}
// GPS track: small outline drawing + GPX file
function trackSvg(trk,peaks){
  const segs=(Array.isArray(trk)?trk:[trk]).map(decTrack).filter(q=>q.length>1), P=[].concat(...segs); if(P.length<2) return "";
  const c=Math.cos(P[0][0]*Math.PI/180), xs=P.map(p=>p[1]*c), ys=P.map(p=>-p[0]);
  const x0=Math.min(...xs),x1=Math.max(...xs),y0=Math.min(...ys),y1=Math.max(...ys), s=Math.max(x1-x0,y1-y0)||1, W=300, pad=10;
  const X=v=>(pad+(v-x0)/s*(W-2*pad)+((W-2*pad)-(x1-x0)/s*(W-2*pad))/2).toFixed(1), Y=v=>(pad+(v-y0)/s*(W-2*pad)+((W-2*pad)-(y1-y0)/s*(W-2*pad))/2).toFixed(1);
  let hi=0; P.forEach((p,i)=>{if(p[2]>P[hi][2])hi=i});
  return `<svg viewBox="0 0 ${W} ${W}" style="width:100%;max-width:320px;display:block;margin:0 auto">${(o=>segs.map((g,k)=>{const pts=g.map((p,i)=>X(xs[o+i])+","+Y(ys[o+i])).join(" ");o+=g.length;return `<polyline fill="none" stroke="var(--accent)" ${k%2?'stroke-opacity=".6" ':""}stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" points="${pts}"/>`}).join(""))(0)}
    <circle cx="${X(xs[0])}" cy="${Y(ys[0])}" r="5" fill="var(--good)"/>${arr(peaks).filter(p=>p.lat).map(p=>`<path d="M${X(p.lon*c)} ${(Y(-p.lat)-7)} l6 10 h-12 z" fill="var(--warn)"/><text x="${X(p.lon*c)}" y="${(Y(-p.lat)-11)}" font-size="11" font-weight="700" text-anchor="middle" fill="var(--text)">${esc(p.n)}</text>`).join("")||`<path d="M${X(xs[hi])} ${(Y(ys[hi])-7)} l6 10 h-12 z" fill="var(--warn)"/>`}</svg>`;
}
function gpxFor(t){
  const x=s=>esc(s), segs=arr(t.stages).length?primaryStages(t).filter(s=>s.trk).map(s=>decTrack(s.trk)):[decTrack(t.trk)]; // one <trkseg> per stage: stages are never joined
  const pt=p=>`<trkpt lat="${p[0].toFixed(5)}" lon="${p[1].toFixed(5)}"><ele>${p[2]}</ele>${p[3]?`<time>${new Date(p[3]*1000).toISOString().replace(".000","")}</time>`:""}</trkpt>`;
  return `<?xml version="1.0" encoding="UTF-8"?>\n<gpx version="1.1" creator="Tour debrief" xmlns="http://www.topografix.com/GPX/1/1">\n<trk><name>${x(t.name)}</name>`+
    segs.map(P=>`<trkseg>\n`+P.map(pt).join("\n")+`\n</trkseg>`).join("\n")+`</trk>\n</gpx>\n`;
}
function downloadGpx(id){
  const t=tours.find(x=>x.id===id); if(!t||(!t.trk&&!primaryStages(t).some(s=>s.trk))) return;
  const name=`${t.date||"tour"} ${String(t.name||"tour").replace(/[\\/:*?"<>|]+/g," ").trim()}.gpx`, blob=new Blob([gpxFor(t)],{type:"application/gpx+xml"});
  try{const file=new File([blob],name,{type:"application/gpx+xml"});
    if(navigator.canShare&&navigator.canShare({files:[file]})){navigator.share({files:[file],title:name}).catch(()=>{});return}}catch(e){}
  const a=document.createElement("a");a.href=URL.createObjectURL(blob);a.download=name;document.body.appendChild(a);a.click();setTimeout(()=>{URL.revokeObjectURL(a.href);a.remove()},1000);
}
function nolioCard(){
  const k=nolioKey();
  return `<h2>Nolio</h2><div class="card stack">
    ${k?`<div>Connected with key ending <b>…${esc(k.slice(-4))}</b>. New ski mountaineering workouts (XC ski from 600 m of climbing) and big runs or hikes (1000 m+, 25 km+, or above 2000 m) show up on the Tours tab, ready to debrief, with distance, gain, high point, region and GPS track filled in.</div>
      <div class="row"><button class="btn grow" data-act="testNolio">Check now</button><button class="btn danger" data-act="removeNolio">Remove key</button></div>`
    :`<div class="small muted">Paste a Nolio API key to fill debriefs from your watch: in Nolio open Settings, Personal application, and create an API key that can read your trainings. The key stays on this device only: it is never synced to GitHub and never part of a backup. Use a key that can only read.</div>
      <input type="password" id="nolioKeyIn" placeholder="nolio_sk_…" autocomplete="off" style="min-height:44px;padding:10px 13px;border-radius:12px;border:1px solid var(--line);background:var(--surface2)">
      <button class="btn primary block" data-act="setNolio">Connect Nolio</button>`}
  </div>`;
}
async function setNolio(k){
  k=String(k||"").trim();
  if(k&&!/^[\x21-\x7e]{8,300}$/.test(k)){ toast("That doesn't look like an API key"); return; }
  try{ if(k) localStorage.setItem(NKEY,k); else localStorage.removeItem(NKEY); }catch(e){ note("storage","Could not store the key on this device."); return; }
  nCache={at:0,list:[]}; ls.set(NCACHE,nCache);
  if(k){ await testNolio(true); } else toast("Nolio key removed");
  render();
}
async function testNolio(first){
  try{const l=await nolioCandidates();nCache={at:Date.now(),list:l};ls.set(NCACHE,nCache);
    toast(`Nolio connected: ${l.length} tour${l.length===1?"":"s"} in the last 30 days`);}
  catch(e){toast(e.status===401||e.status===403?"Nolio did not accept this key":"Could not reach Nolio");if(first&&e.status===401){try{localStorage.removeItem(NKEY)}catch(_){}}}
  render();
}
document.addEventListener("visibilitychange",()=>{if(document.visibilityState==="visible")checkNolio()});
window.addEventListener("online",()=>checkNolio());

/* ---------- Summits: peaks along the GPS track ---------- */
// Swiss tours: swisstopo's official names (swissNAMES3D) and heights. Elsewhere, or if swisstopo fails: OpenStreetMap via Overpass,
// trying several public servers, each with a time limit (the main Overpass server is often overloaded or refuses requests).
const OVERPASS=["https://overpass-api.de/api/interpreter","https://maps.mail.ru/osm/tools/overpass/api/interpreter"]; // private.coffee and kumi.systems dropped 2026-12-14: both answered with a database error
const SUMMIT_M=80, NEAR_M=400, PASS_M=120; // passes: the track must come within 120 m of the pass point (a pass is a saddle, the road or trail may cross it a little off the mapped point) // reached when the track passes within 80 m; a "near miss" within 400 m
const GEO="https://api3.geo.admin.ch/rest/services";
// Every answer from swisstopo / Overpass is cached for this visit (same track, same question: no second request),
// and lookups run a few at a time, so a long track cannot fire hundreds of requests at once.
const _jc=new Map();
async function getJSON(url,opt,ms){
  const key=url+(opt&&opt.body?"\n"+opt.body:""); if(_jc.has(key)) return _jc.get(key);
  const ac=new AbortController(), tm=setTimeout(()=>ac.abort(),ms||15000);
  try{
    const r=await fetch(url,Object.assign({signal:ac.signal,credentials:"omit",referrerPolicy:"no-referrer"},opt||{})); if(!r.ok){const e=new Error("HTTP "+r.status);e.status=r.status;throw e}
    const len=+r.headers.get("content-length"); if(len>8e6) throw new Error("Answer too large");
    const j=await r.json(); if(_jc.size>400) _jc.delete(_jc.keys().next().value); _jc.set(key,j); return j;
  } finally{clearTimeout(tm)}
}
async function pool(items,limit,fn){ const q=[...items]; await Promise.all(Array.from({length:Math.min(limit,q.length)},async()=>{while(q.length) await fn(q.shift())})); }
const LOOKUP_PARALLEL=4;
const bboxOf=P=>{let s=90,w=180,n=-90,e=-180; P.forEach(p=>{s=Math.min(s,p[0]);n=Math.max(n,p[0]);w=Math.min(w,p[1]);e=Math.max(e,p[1])}); return {s,w,n,e}};
const inCH=b=>b.s>45.8&&b.n<47.85&&b.w>5.9&&b.e<10.55;
function toLV95(lat,lon){ // swisstopo's approximate formulas, about 1 m
  const f=(lat*3600-169028.66)/1e4, l=(lon*3600-26782.5)/1e4;
  return [2600072.37+211455.93*l-10938.51*l*f-0.36*l*f*f-44.54*l*l*l, 1200147.07+308807.95*f+3745.25*l*l+76.63*f*f-194.56*l*l*f+119.79*f*f*f];
}
async function swissPeaks(P,re,tolM){
  re=re||/gipfel|h(ue|ü)gel/i; tolM=tolM||NEAR_M;
  const b=bboxOf(P), k=111320, c=Math.cos(b.s*Math.PI/180);
  const pad=.006, ext=[b.w-pad,b.s-pad,b.e+pad,b.n+pad];
  const wpx=Math.max(50,Math.round((ext[2]-ext[0])*k*c/10)), hpx=Math.max(50,Math.round((ext[3]-ext[1])*k/10)); // about 10 m per pixel
  const line=simplify(P,25).map(p=>[+p[1].toFixed(5),+p[0].toFixed(5)]);
  const common=`${GEO}/api/MapServer/identify?sr=4326&layers=all:ch.swisstopo.swissnames3d&returnGeometry=false&limit=200`;
  const along=common+`&geometryType=esriGeometryPolyline&tolerance=${Math.round(tolM/10)}&mapExtent=${ext.map(v=>v.toFixed(5)).join(",")}&imageDisplay=${wpx},${hpx},96&geometry=${encodeURIComponent(JSON.stringify({paths:[line]}))}`;
  const box=common+`&geometryType=esriGeometryEnvelope&tolerance=0&geometry=${ext.map(v=>v.toFixed(5)).join(",")}`;
  const ids=new Map();
  let pageFirst=null; const collect=async base=>{ let seen=0;
    for(let off=0;off<2000;off+=200){
      const j=await getJSON(base+"&offset="+off,null,20000), R=arr(j.results); if(off===0&&R.length>=200) LOOK.cap=(LOOK.cap||0)+1; if(off>0&&R.length&&R[0]&&R[0].featureId!=null&&pageFirst===R[0].featureId) LOOK.noOffset=(LOOK.noOffset||0)+1; if(off===0) pageFirst=R[0]&&R[0].featureId;
      R.forEach(f=>{const a=f.attributes||f.properties||{}; if(re.test(a.objektart||"")&&typeof a.name==="string"&&/^\d{1,12}$/.test(String(f.featureId))&&!ids.has(f.featureId)) ids.set(f.featureId,{name:a.name,off:a.status==="offiziell",road:/^strassen/i.test(a.objektart||"")})});
      seen+=R.length; if(R.length<200) break;
    }
    return seen;
  };
  let seen=0; try{seen=await collect(along)}catch(e){}
  if(!seen){ids.clear();await collect(box)} // names near the track; else every name in the track's box
  const out=[];
  await pool([...ids].slice(0,150),LOOKUP_PARALLEL,async([id,{name,off,road}])=>{
    try{
      const j=await getJSON(`${GEO}/api/MapServer/ch.swisstopo.swissnames3d/${id}?geometryFormat=geojson&sr=4326`,null,15000);
      const g=(j.feature||j).geometry; let co=g&&g.coordinates; if(!co) return; while(Array.isArray(co[0])) co=co[0];
      out.push({lat:co[1],lon:co[0],tags:{name},id,off,road});
    }catch(e){}
  });
  // one peak can carry names in several languages: keep one name per spot
  const uniq=[]; out.sort((a,b)=>(b.off-a.off)||(a.id-b.id)).forEach(p=>{if(!uniq.some(q=>!!q.road===!!p.road&&Math.hypot((q.lat-p.lat)*k,(q.lon-p.lon)*k*c)<30)) uniq.push(p)});
  await pool(uniq,LOOKUP_PARALLEL,async p=>{
    try{const [E,N]=toLV95(p.lat,p.lon); const h=await getJSON(`${GEO}/height?easting=${E.toFixed(1)}&northing=${N.toFixed(1)}&sr=2056`,null,10000); if(h.height) p.tags.ele=String(h.height)}catch(e){}
  });
  return uniq;
}
async function osmPeaks(P,pass){
  const b=bboxOf(P);
  const q=`[out:json][timeout:25];node${pass?'["mountain_pass"="yes"]':'["natural"~"^(peak|volcano)$"]'}["name"](${(b.s-.005).toFixed(4)},${(b.w-.007).toFixed(4)},${(b.n+.005).toFixed(4)},${(b.e+.007).toFixed(4)});out;`;
  for(const url of OVERPASS){
    try{const j=await getJSON(url,{method:"POST",body:"data="+encodeURIComponent(q),headers:{"Content-Type":"application/x-www-form-urlencoded"}},30000); if(j&&Array.isArray(j.elements)) return j.elements}catch(e){}
  }
  throw new Error("Peak lookup failed");
}
async function osmPassesIn(ws){ // named mountain_pass nodes in the boxes of all windows, one Overpass request
  const bb=ws.slice(0,60).map(bboxOf).map(b=>`node["mountain_pass"="yes"]["name"](${(b.s-.005).toFixed(4)},${(b.w-.007).toFixed(4)},${(b.n+.005).toFixed(4)},${(b.e+.007).toFixed(4)});`).join("");
  const q=`[out:json][timeout:25];(${bb});out;`;
  for(const url of OVERPASS){
    try{const j=await getJSON(url,{method:"POST",body:"data="+encodeURIComponent(q),headers:{"Content-Type":"application/x-www-form-urlencoded"}},30000); if(j&&Array.isArray(j.elements)) return j.elements}catch(e){}
  }
  throw new Error("Pass lookup failed");
}
async function peaksNear(P){
  let ch=null;
  if(inCH(bboxOf(P))){ try{ch=await swissPeaks(P); if(ch.length) return ch}catch(e){} }
  try{return await osmPeaks(P)}catch(e){ if(ch) return ch; throw e } // swisstopo answered "no peaks" and OSM is down: trust swisstopo
}
/* Passes (rides): only the places where a pass can be are looked up: windows of 3 km around every high point of the track (see S.passTops). swisstopo's "Pass" names for Swiss tracks, OpenStreetMap mountain_pass nodes elsewhere or if swisstopo fails.
   A long ride is looked up in pieces of about 20 km, because swisstopo answers at most 2000 names per question. Limits: only named
   passes are found, and a pass is "crossed" when the track comes within PASS_M of the mapped point. */
const PASS_RE=/^(strassen)?pass$/i, SADDLE_RE=/^pass$/i; // rides: both; run/hike/ski tour (opt-in): saddles only. // swisstopo names a road pass twice: "Pass" on the saddle and "Strassenpass" where the road crosses (Susten, Furka: the saddle point is 120-150 m off the road)
function trackChunks(P,km){ const out=[]; let cur=[P[0]], d=0; for(let i=1;i<P.length;i++){ d+=Math.hypot((P[i][0]-P[i-1][0])*111.32,(P[i][1]-P[i-1][1])*111.32*Math.cos(P[i][0]*Math.PI/180)); cur.push(P[i]); if(d>=km&&i<P.length-1){ out.push(cur); cur=[P[i]]; d=0; } } if(cur.length>1||!out.length) out.push(cur); return out; }
let LOOK={};
const TRKNOTE={}; // stage Nolio id -> why its track could not be loaded (shown in the stage list, not stored)
/* Passes are looked up piece by piece: swisstopo per ~20 km of track where the piece lies in Switzerland, OpenStreetMap per piece
   where swisstopo gave nothing or failed. One failing piece does not stop the others; the look-up only fails when nothing at all
   could be asked. LOOK counts what happened so the note shows it, also after a failure. */
const retry=async f=>{ try{ return await f() }catch(e){ await new Promise(r=>setTimeout(r,1200)); return await f() } }; // one automatic second try: the first call often fails on a slow phone connection
const PASS_RISE=100, PASS_WIN_M=3000, PASS_DUP_M=300; // a top = climbed and dropped at least 100 m; look-up window = 3 km each way
async function passesNear(P,saddle){
  LOOK={parts:0,tops:0,sOk:0,sFail:0,sNames:0,oOk:0,oFail:0,oNodes:0,err:"",cap:0,noOffset:0,lost:0}; // lost: windows no source answered in full
  const all=new Map(), add=(arr_,pre)=>arr_.forEach(p=>{const k=pre+(p.id!=null?p.id:p.lat+","+p.lon); if(!all.has(k)) all.set(k,p)});
  let ws=S.passWindows(P,PASS_RISE,PASS_WIN_M);
  if(ws===null){ ws=trackChunks(P,20); LOOK.err="no elevation, whole track checked"; } // no usable elevation: the old way, in ~20 km parts
  LOOK.parts=ws.length; LOOK.tops=ws===null?0:ws.length; const need=[];
  for(const c of ws){
    if(!inCH(bboxOf(c))){ need.push(c); continue; }
    let names=0, failed=0; // asked in pieces of at most ~6 km, so one answer stays far below swisstopo's 200-name page
    for(const sub of trackChunks(c,6)){
      try{ const r=await retry(()=>swissPeaks(sub,saddle?SADDLE_RE:PASS_RE,PASS_M)); LOOK.sOk++; names+=r.length; LOOK.sNames+=r.length; add(r,"s"); }
      catch(e){ failed++; LOOK.sFail++; LOOK.err=String(e&&e.message||e).slice(0,30); }
    }
    if(!names||failed) need.push(c); // swisstopo named nothing, or a piece failed: ask OpenStreetMap too
  }
  // OpenStreetMap for every window, in one request per track: swisstopo has no names outside Switzerland, and near the border
  // (Stelvio next to Umbrail) a window counts as Swiss although part of it is not. If it fails, the look-up counts as incomplete and earlier passes stay.
  if(ws.length){
    try{ const o=await retry(()=>osmPassesIn(ws)); LOOK.oOk++; LOOK.oNodes+=o.length;
      const sw=[...all.values()], k=111320; // the same pass from both sources (within 300 m): swisstopo's name wins
      add(o.filter(n=>!sw.some(p=>Math.hypot((p.lat-n.lat)*k,(p.lon-n.lon)*k*Math.cos(n.lat*Math.PI/180))<=PASS_DUP_M)),"o"); }
    catch(e){ LOOK.oFail++; LOOK.lost+=Math.max(1,need.length); LOOK.err=String(e&&e.message||e).slice(0,30); }
  }
  if(ws.length&&!LOOK.sOk&&!LOOK.oOk) throw new Error("No pass source answered");
  return [...all.values()];
}
const passNote=(res,n)=>S.oneLine(`Looked up ${new Date().toISOString().slice(0,16).replace("T"," ")}: ${LOOK.parts} high-point window(s); swisstopo ${LOOK.sOk} ok/${LOOK.sFail} failed (${LOOK.sNames} names); OSM ${LOOK.oOk} ok/${LOOK.oFail} failed (${LOOK.oNodes} nodes)${LOOK.err?"; last error "+LOOK.err:""}${LOOK.cap?"; "+LOOK.cap+" part(s) hit the 200-name page cap":""}${LOOK.noOffset?"; paging ignored in "+LOOK.noOffset:""}; ${res.length} candidate(s), nearest ${res.length?Math.round(Math.min(...res.map(p=>p.d)))+" m ("+res.reduce((a,b)=>b.d<a.d?b:a).n+")":"-"}; limit ${PASS_M} m; ${n} crossed`,400);
async function findSummits(trk,pass){
  const P=decTrack(trk); if(P.length<2) return {peaks:[],near:null};
  const els=await (pass?passesNear(P,pass==="saddle"):peaksNear(P)), k=111320;
  const res=[];
  for(const el of els.slice(0,300)){
    if(!el||!el.tags||typeof el.tags.name!=="string"||!isFinite(el.lat)||!isFinite(el.lon)||Math.abs(el.lat)>90||Math.abs(el.lon)>180) continue; // external data: skip anything malformed
    const c=Math.cos(el.lat*Math.PI/180); let best=1e9, bi=0;
    for(let i=0;i<P.length;i++){
      // distance from the peak to each track segment, so straight simplified stretches still count
      const a=P[i], b=P[Math.min(i+1,P.length-1)];
      const ax=(a[1]-el.lon)*k*c, ay=(a[0]-el.lat)*k, bx=(b[1]-el.lon)*k*c, by=(b[0]-el.lat)*k;
      const dx=bx-ax, dy=by-ay, L=dx*dx+dy*dy; let t=L?-(ax*dx+ay*dy)/L:0; t=Math.max(0,Math.min(1,t));
      const d=Math.hypot(ax+t*dx,ay+t*dy); if(d<best){best=d;bi=i}
    }
    const ele=parseFloat(String(el.tags.ele||"").replace(",","."))||null;
    res.push({road:!!el.road,n:S.oneLine(el.tags.name,100).trim(),e:ele&&ele>0&&ele<9000?Math.round(ele):null,lat:+el.lat.toFixed(5),lon:+el.lon.toFixed(5),d:Math.round(best),i:bi});
  }
  let hit=res.filter(p=>p.n&&p.d<=(pass?PASS_M:SUMMIT_M));
  if(pass){ const best=new Map(); hit.forEach(p=>{const q=best.get(p.n); if(!q||(p.road!==q.road?p.road:p.d<q.d)) best.set(p.n,p)}); hit=[...best.values()]; } // one pass, one entry: rides prefer the road point (Strassenpass), else the nearest
  const peaks=hit.sort((a,b)=>a.i-b.i).map(({n,e,lat,lon})=>({n,e,lat,lon}));
  // closest summit not reached, e.g. after turning back or leaving skis at a depot
  const miss=pass?null:res.filter(p=>p.n&&p.d>SUMMIT_M&&p.d<=NEAR_M).sort((a,b)=>(b.e||0)-(a.e||0)||a.d-b.d)[0];
  const top=peaks.reduce((m,p)=>Math.max(m,p.e||0),0);
  const near=miss&&(!peaks.length||(miss.e||0)>top)?{n:miss.n,e:miss.e,d:miss.d}:null;
  const note=pass?passNote(res,peaks.length):null;
  return {peaks:peaks.slice(0,S.LIM.peaks),near,note,look:pass?Object.assign({},LOOK):null};
}
const passLine=t=>arr(t.passes).map(p=>p.n+(p.e?` (${p.e} m)`:"")).join(" · ");
const summitLine=t=>arr(t.peaks).map(p=>p.n+(p.e?` (${p.e} m)`:"")).join(" · ");
async function detectSummits(target){ // target: "form" (working copy) or a saved tour id
  const T=target==="form"?F:tours.find(x=>x.id===target); if(!T||!T.trk) return;
  toast("Looking for summits…");
  let r; try{r=await findSummits(T.trk)}catch(e){toast(navigator.onLine?"Could not reach the peak databases. Try again in a minute.":"You're offline. Try again with a connection.");return}
  T.peaks=r.peaks; T.peakNear=r.near; T.peaksChecked=1;
  if(target==="form"){persistDraft();view.keep=true;render();view.keep=false}
  else {T.updated=Date.now();if(!save())return;render()}
  toast(r.peaks.length?`${r.peaks.length} summit${r.peaks.length>1?"s":""} found`:"No summit on this track");
}
const rideStageIdx=T=>arr(T.stages).map((s,i)=>s.trk&&kindOf(s.sport)==="ride"?i:-1).filter(i=>i>=0);
const passStageIdx=T=>T.kind==="ride"?rideStageIdx(T):arr(T.stages).map((s,i)=>s.trk&&!s.sup?i:-1).filter(i=>i>=0); // other kinds: opt-in, primary stages
const failNote=e=>S.oneLine(`Pass look-up failed: ${String(e&&e.message||e).slice(0,40)}; ${LOOK.parts||0} window(s); swisstopo ${LOOK.sOk||0} ok/${LOOK.sFail||0} failed; OSM ${LOOK.oOk||0} ok/${LOOK.oFail||0} failed${LOOK.err?"; last error "+LOOK.err:""}`,400);
const keepOld=(now,old)=>{ const seen=new Set(arr(now).map(p=>p.n)); return arr(now).concat(arr(old).filter(p=>!seen.has(p.n))).slice(0,S.LIM.peaks); }; // a look-up part failed: earlier passes stay
const lookSum=ls=>{ const z={parts:0,sOk:0,sFail:0,oOk:0,oFail:0,lost:0}; ls.forEach(l=>{ if(l) for(const k in z) z[k]+=l[k]||0 }); return z; };
async function detectStagePasses(T,target){ // multi-day: every stage with a track is looked up on its own (rides; other kinds opt-in)
  const idx=passStageIdx(T), how=T.kind==="ride"||"saddle"; if(!idx.length){toast("No stage with a GPS track");return}
  const st=arr(T.stages).map(x=>Object.assign({},x)), counts=[], looks=[]; let lastFail="";
  for(let k=0;k<idx.length;k++){
    toast(`Looking for passes… stage ${k+1} of ${idx.length}`);
    const s=st[idx[k]];
    try{ const r=await findSummits(s.trk,how); looks.push(r.look); s.passes=r.look&&r.look.lost?keepOld(r.peaks,s.passes):r.peaks; counts.push(r.look&&r.look.lost?arr(s.passes).length+"*":r.peaks.length); }
    catch(e){ counts.push("fail"); looks.push(LOOK); lastFail=failNote(e); }
  }
  if(counts.every(c=>c==="fail")){ T.passesNote=lastFail; if(target==="form"){persistDraft();view.keep=true;render();view.keep=false} else {T.updated=Date.now();if(!save())return;render()} toast(navigator.onLine?"Could not reach the pass databases. See the note under Passes.":"You're offline. Try again with a connection."); return }
  T.stages=S.cleanStages(st); applyStages(T);
  const z=lookSum(looks), bad=z.lost+counts.filter(c=>c==="fail").length;
  T.passesNote=S.oneLine(`Looked up ${new Date().toISOString().slice(0,16).replace("T"," ")}: ${idx.length} stage(s), passes per stage ${counts.join("/")}${bad?" (* = a part failed, earlier passes kept)":""}; all stages: ${z.parts} high-point window(s); swisstopo ${z.sOk} ok/${z.sFail} failed; OSM ${z.oOk} ok/${z.oFail} failed; ${bad} window(s) or stage(s) without an answer; limit ${PASS_M} m`,400);
  if(target==="form"){persistDraft();view.keep=true;render();view.keep=false}
  else {T.updated=Date.now();if(!save())return;render()}
  toast(bad?`${arr(T.passes).length} passes. Some look-ups failed, press again.`:arr(T.passes).length?`${T.passes.length} pass${T.passes.length>1?"es":""} found`:"No pass on these tracks");
}
async function detectPasses(target){
  const T=target==="form"?F:tours.find(x=>x.id===target); if(!T) return;
  if(arr(T.stages).length) return detectStagePasses(T,target);
  if(!T.trk) return;
  toast("Looking for passes…");
  let r; try{r=await findSummits(T.trk,T.kind==="ride"||"saddle")}catch(e){ T.passesNote=failNote(e); if(target==="form"){persistDraft();view.keep=true;render();view.keep=false} else {T.updated=Date.now();if(!save())return;render()} toast(navigator.onLine?"Could not reach the pass databases. See the note under Passes.":"You're offline. Try again with a connection.");return}
  const lost=r.look&&r.look.lost; T.passes=lost?keepOld(r.peaks,T.passes):r.peaks; T.passesChecked=1; T.passesNote=r.note+(lost?"; "+lost+" window(s) without an answer, earlier passes kept":"");
  if(target==="form"){persistDraft();view.keep=true;render();view.keep=false}
  else {T.updated=Date.now();if(!save())return;render()}
  toast(lost?`${arr(T.passes).length} passes. Some look-ups failed, press again.`:r.peaks.length?`${r.peaks.length} pass${r.peaks.length>1?"es":""} found`:"No pass on this track");
}
function dropPass(i){F.passes=arr(F.passes).filter((_,j)=>j!==i);persistDraft();view.keep=true;render();view.keep=false}
function addPass(){const inp=$("#passIn"),n=S.oneLine(inp&&inp.value||"",100).trim();if(!n||arr(F.passes).length>=S.LIM.peaks)return;const e0=parseInt(($("#passEle")||{}).value),e=e0>0&&e0<9000?e0:null;
  F.passes=[...arr(F.passes),{n,e}];persistDraft();view.keep=true;render();view.keep=false}
function passesField(){
  const inp='min-height:44px;padding:10px 13px;border-radius:12px;border:1px solid var(--line);background:var(--surface2)';
  let h=`<div class="chips">`+arr(F.passes).map((p,i)=>`<button type="button" class="chip on" data-act="dropPass" data-arg="${i}">⛰ ${esc(p.n)}${p.e?` <small style="display:inline">${esc(p.e)} m</small>`:""} ✕</button>`).join("")+`</div>`;
  h+=`<div class="row" style="margin-top:8px"><input type="text" id="passIn" placeholder="Add a pass" class="grow" style="${inp};min-width:0"><input type="number" id="passEle" inputmode="numeric" placeholder="m" style="width:80px;${inp}"><button type="button" class="btn" data-act="addPass">Add</button></div>`;
  if(F.passesNote) h+=`<p class="muted" style="font-size:12px;margin:6px 0 0">${esc(F.passesNote)}</p>`;
  if(F.trk||passStageIdx(F).length) h+=`<button type="button" class="btn ghost small" style="margin-top:6px" data-act="detectPass" data-arg="form">${F.passesChecked?"↻ Detect again from track":F.kind==="ride"?"Detect from track":"Find passes (saddles) on the track"}</button>`;
  return h;
}
// Summits for saved tours that have a track but were never checked (e.g. saved before summit detection).
// Turning back says nothing about summits: a tour can reach a peak and turn around later, so every tour is checked.
let sBusy=false, sFailAt=0;
async function backfillSummits(){
  if(sBusy||!navigator.onLine||Date.now()-sFailAt<5*60e3) return;
  const todo=tours.filter(t=>t.trk&&!t.peaksChecked&&t.kind!=="ride").map(t=>t.id); if(!todo.length) return;
  sBusy=true; let changed=0;
  try{
    for(const id of todo){
      let r; try{r=await findSummits(tours.find(x=>x.id===id).trk)}catch(e){sFailAt=Date.now();note("summits","Summit lookup is not reachable right now (swisstopo / OpenStreetMap). The app tries again later.");break} // peak database unreachable: try next time
      const T=tours.find(x=>x.id===id); if(!T||T.peaksChecked) continue;
      const got=new Set(r.peaks.map(p=>p.n.toLowerCase()));
      T.peaks=[...r.peaks,...arr(T.peaks).filter(p=>!got.has(String(p.n).toLowerCase()))]; // keep summits typed in by hand
      T.peakNear=r.near; T.peaksChecked=1; T.updated=Date.now(); changed++;
      if(view.name==="form"&&F&&F.id===id&&!F.peaksChecked){F.peaks=[...T.peaks];F.peakNear=T.peakNear;F.peaksChecked=1;persistDraft()} // open in the editor: keep them on save
    }
  } finally { sBusy=false; }
  if(changed){ if(!save())return; if(view.name!=="form") render(); delete notes.summits; toast(`Summits added to ${changed} tour${changed>1?"s":""}`); }
}
function dropPeak(i){F.peaks=arr(F.peaks).filter((_,j)=>j!==i);persistDraft();view.keep=true;render();view.keep=false}
function addPeak(){const inp=$("#peakIn"),n=S.oneLine(inp&&inp.value||"",100).trim();if(!n||arr(F.peaks).length>=S.LIM.peaks)return;const e0=parseInt(($("#peakEle")||{}).value),e=e0>0&&e0<9000?e0:null;
  F.peaks=[...arr(F.peaks),{n,e}];persistDraft();view.keep=true;render();view.keep=false}
function peaksField(){
  const P=arr(F.peaks);
  let h=`<div class="chips">`+P.map((p,i)=>`<button type="button" class="chip on" data-act="dropPeak" data-arg="${i}">▲ ${esc(p.n)}${p.e?` <small style="display:inline">${esc(p.e)} m</small>`:""} ✕</button>`).join("")+`</div>`;
  if(F.peakNear) h+=`<div class="small muted" style="margin-top:6px">Not reached: ${esc(F.peakNear.n)}${F.peakNear.e?` (${esc(F.peakNear.e)} m)`:""}, ${esc(F.peakNear.d)} m from your track</div>`;
  h+=`<div class="row" style="margin-top:8px"><input type="text" id="peakIn" placeholder="Add a summit" class="grow" style="min-height:44px;padding:10px 13px;border-radius:12px;border:1px solid var(--line);background:var(--surface2);min-width:0">
    <input type="number" id="peakEle" inputmode="numeric" placeholder="m" style="width:80px;min-height:44px;padding:10px;border-radius:12px;border:1px solid var(--line);background:var(--surface2)"><button type="button" class="btn" data-act="addPeak">Add</button></div>`;
  if(F.trk) h+=`<button type="button" class="btn ghost small" style="margin-top:6px" data-act="detect" data-arg="form">${F.peaksChecked?"↻ Detect again from track":"Detect from track"}</button>`;
  return h;
}

// Cloud sync changed the stored data but could not reload the page (reload-loop guard): re-read it, so stale tours in memory never overwrite it.
window.addEventListener("sync:applied",()=>{ tours=loadTours(); tombs=loadTombs(); meta=ls.get(META,{})||{}; if(view.name!=="form") render(); });

/* ---------- events: one listener per kind instead of inline handlers (the page's security policy forbids those) ---------- */
const ACTS={
  newForm:()=>go("form",null), tours:()=>go("tours"),
  detail:a=>S.isId(a)&&go("detail",a), form:a=>S.isId(a)&&go("form",a),
  detect:a=>(a==="form"||S.isId(a))&&detectSummits(a), gpx:a=>S.isId(a)&&downloadGpx(a), delTour:a=>S.isId(a)&&delTour(a),
  pf:a=>{if(a==="all"||/^\d{4}$/.test(a)){pFilter=a;render()}},
  export:exportJSON, copy:copyJSON, pickFile:()=>$("#importFile").click(), importPaste:()=>importText(($("#pasteBox")||{}).value), wipe,
  restore:a=>{const i=parseInt(a,10);if(i>=0)restoreCopy(i)},
  skipNolio:a=>(a==="all"||S.isId(a))&&skipNolio(a), debriefNolio:a=>S.isId(a)&&debriefNolio(a), fillNolio:a=>S.isId(a)&&fillNolio(a),
  nbMore:()=>nbLoad(false), nbToggle:a=>S.isId(a)&&nbToggle(a), nbBuild, stageMove:a=>stageMove(a), stageSup:a=>{const i=parseInt(a,10);if(i>=0)stageSup(i)}, stageDrop:a=>{const i=parseInt(a,10);if(i>=0)stageDrop(i)}, pickNolio, testNolio:()=>testNolio(), removeNolio:()=>setNolio(""), setNolio:()=>setNolio(($("#nolioKeyIn")||{}).value),
  regionDrop:a=>{const i=parseInt(a,10);if(i>=0)regionDrop(i)}, durSwitch:a=>(a==="form"||/^\d{1,2}$/.test(a))&&durSwitch(a), stageTrack:a=>/^\d{1,2}$/.test(a)&&stageTrack(a), detectPass:a=>(a==="form"||S.isId(a))&&detectPasses(a), dropPass:a=>{const i=parseInt(a,10);if(i>=0)dropPass(i)}, addPass,
  dropTrack, dropPeak:a=>{const i=parseInt(a,10);if(i>=0)dropPeak(i)}, addPeak,
  dismissNote:a=>{if(own(notes,a)){delete notes[a];render()}},
};
document.addEventListener("click",e=>{
  const el=e.target.closest&&e.target.closest("[data-act]"); if(!el) return;
  const name=el.dataset.act; if(own(ACTS,name)) ACTS[name](el.dataset.arg);
});
document.addEventListener("change",e=>{ const t=e.target; if(!NB||!t||!t.closest||!t.closest("#nolioPick")) return;
  if(t.id==="nbRange") nbRange(t.value); else if(t.id==="nbFrom"||t.id==="nbTo") nbCustom(); else if(t.id==="nbType"){NB.type=t.value;nbDraw()} else if(t.id==="nbHide"){NB.hide=t.checked;nbDraw()} else if(t.id==="nbMulti"){NB.multi=t.checked;NB.sel=[];nbDraw()} });
document.addEventListener("change",e=>{ const t=e.target; if(!t||!t.dataset||!F) return;
  if(t.dataset.stagedur!==undefined) stageDur(t.dataset.stagedur,t.value); else if(t.dataset.stagelabel!==undefined) stageLabel(t.dataset.stagelabel,t.value); });
document.addEventListener("keydown",e=>{ if(e.key==="Enter"&&e.target&&e.target.id==="nbQ") e.preventDefault(); });
document.addEventListener("input",e=>{ const t=e.target; if(t&&t.id==="nbQ"&&NB){NB.q=String(t.value).slice(0,60);nbDraw()} });
document.addEventListener("input",e=>{ const t=e.target; if(t&&t.dataset&&t.dataset.input==="filter") filterTours(t.value); });

render();
checkNolio();
backfillSummits();
window.addEventListener("online",()=>backfillSummits());
if("serviceWorker" in navigator && location.protocol==="https:") navigator.serviceWorker.register("sw.js").catch(()=>{});
