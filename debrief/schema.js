/* Tour Debrief: data vocabulary, validation and merge rules.
   Every record that enters the app (local storage, a file import, a pasted backup, the cloud sync copy, the Nolio API)
   goes through cleanTour() first. It builds a NEW object from an explicit list of fields, so nothing unexpected
   (extra fields, "__proto__", markup in an enum, a script in an id) can pass through. Loaded in the browser as
   window.DebriefSchema and in Node (tests) via require(). No dependencies. */
(function(root){
"use strict";

/* ---------- vocabulary (labels are shown in the UI; the KEYS are what may be stored) ---------- */
const V={
  ASPECTS:["N","NE","E","SE","S","SW","W","NW"],
  DANGER:[null,{n:"Low",c:"var(--d1)"},{n:"Moderate",c:"var(--d2)"},{n:"Considerable",c:"var(--d3)"},{n:"High",c:"var(--d4)"},{n:"Very high",c:"var(--d5)"}],
  PROBLEMS:{newsnow:"New snow",wind:"Wind slab",pwl:"Persistent weak layer",wet:"Wet snow",glide:"Gliding snow"},
  WIND:{calm:"Calm",light:"Light",moderate:"Moderate",strong:"Strong",storm:"Stormy"},
  VIS:{good:"Good",flat:"Flat light",poor:"Poor / whiteout"},
  TEMP:{cold:"Cold",stable:"Stable",warming:"Warming fast",rain:"Rain on snow"},
  NEWSNOW:{"0":"None",lt10:"< 10 cm","10to30":"10–30 cm",gt30:"> 30 cm"},
  SIGNS:{whumpf:"Whumpfs",cracks:"Shooting cracks",avalanches:"Fresh avalanches",drifts:"Fresh wind drifts",warming:"Rapid warming / wet",none:"None noticed"},
  STEEP:{lt30:"< 30°","30":"30–34°","35":"35–39°","40":"40–44°","45":"45°+"},
  TRAPS:{gully:"Gully / depression",cliff:"Cliffs below",convex:"Convex rolls",glacier:"Crevasses",none:"None"},
  GROUP:{"1":"Solo","2":"2","3":"3","4":"4","5":"5+"},
  PLAN:{asplanned:"As planned",safer:"Changed to safer",turned:"Turned back",bigger:"Went bigger"},
  GUT:{"1":"Relaxed","2":"Fine","3":"Unsure","4":"Uneasy","5":"Scared"},
  VOICED:{yes:"Yes",no:"No, kept quiet",nothing:"Had none"},
  REASONS:{felt:"Felt fine",tests:"Snow tests were good",nosigns:"No signs of instability",bulletin:"Bulletin was favourable",terrain:"Low-consequence terrain",spacing:"Good spacing / one at a time",stable:"Stable weather",known:"Knew current conditions",group:"Group agreed"},
  TURN:{signs:"Signs of instability",tests:"Poor snow test results",wind:"Wind loading",warming:"Warming / wet snow",worse:"Worse than expected",vis:"Poor visibility",time:"Time / turnaround time",tired:"Fatigue",uneasy:"Someone in the group uneasy",gut:"Gut feeling",terrain:"Terrain too exposed",bulletin:"Bulletin / core zone"},
  HUMAN:{familiar:"Familiar terrain",acceptance:"Wanted to impress",commit:"Committed to the plan",expert:"Trusted the leader",tracks:"Tracks / powder fever",social:"Other groups there",time:"Time pressure",tired:"Fatigue"},
  OUTCOME:{none:"Nothing happened",minor:"Small sign / slough",close:"Close call",caught:"Caught / involved"},
  HINDSIGHT:{yes:"Yes",mostly:"Mostly",no:"No"},
};

/* ---------- limits ---------- */
const LIM={
  json:25*1024*1024,      // one backup file / pasted text / sync copy
  tours:5000, tourBytes:600*1024, stageTourBytes:3*1024*1024, // a record with stages may be bigger
  stages:30, stageTrkChars:150000,
  trkChars:400000, trkPoints:20000,
  peaks:40, tombs:20000, hist:60,
  tombDays:365,
};

const ID_RE=/^[A-Za-z0-9_-]{1,40}$/;
const DANGEROUS=["__proto__","constructor","prototype"];
const isId=s=>typeof s==="string"&&ID_RE.test(s)&&!DANGEROUS.includes(s);
const own=(o,k)=>Object.prototype.hasOwnProperty.call(o,k);
const isObj=v=>!!v&&typeof v==="object"&&!Array.isArray(v);

/* any object key in the data that could poison prototypes: the whole record is refused */
function hasDangerousKey(v,depth){
  if(depth>8) return true;
  if(Array.isArray(v)){ for(const x of v) if(x&&typeof x==="object"&&hasDangerousKey(x,depth+1)) return true; return false; }
  if(v&&typeof v==="object"){
    for(const k of Object.keys(v)){ if(DANGEROUS.includes(k)) return true; if(v[k]&&typeof v[k]==="object"&&hasDangerousKey(v[k],depth+1)) return true; }
  }
  return false;
}

/* ---------- field cleaners ---------- */
const CTRL=/[\u0000-\u0008\u000b\u000c\u000e-\u001f\u007f\u2028\u2029\u202a-\u202e\u2066-\u2069]/g;
function str(v,max){ if(typeof v!=="string") return ""; return v.replace(CTRL,"").slice(0,max); }
function oneLine(v,max){ return str(v,max).replace(/[\r\n\t]+/g," "); }
function numStr(v,max,dec){ // numbers are kept as strings, like the form's inputs
  if(typeof v==="number") v=String(v); if(typeof v!=="string") return "";
  const s=v.trim().replace(",","."); if(!/^\d{1,7}(\.\d{1,3})?$/.test(s)) return "";
  const x=parseFloat(s); if(!isFinite(x)||x<0||x>max) return "";
  return dec?String(x):String(Math.round(x));
}
function int(v,lo,hi){ const x=typeof v==="number"?v:NaN; return Number.isInteger(x)&&x>=lo&&x<=hi?x:null; }
const enumOf=(map,v)=>typeof v==="string"&&own(map,v)?v:"";
const enumList=(map,v)=>{ const out=[]; if(Array.isArray(v)) for(const x of v.slice(0,40)) if(typeof x==="string"&&own(map,x)&&!out.includes(x)) out.push(x); return out; };
const aspectList=v=>{ const out=[]; if(Array.isArray(v)) for(const x of v.slice(0,16)) if(typeof x==="string"&&V.ASPECTS.includes(x)&&!out.includes(x)) out.push(x); return out; };
function date(v){ if(typeof v!=="string"||!/^\d{4}-\d{2}-\d{2}$/.test(v)) return ""; const d=new Date(v+"T12:00:00Z"); return isFinite(d)&&d.toISOString().slice(0,10)===v&&+v.slice(0,4)>=1990&&+v.slice(0,4)<=2100?v:""; }
const coord=(v,lim)=>typeof v==="number"&&isFinite(v)&&Math.abs(v)<=lim?Math.round(v*1e5)/1e5:null;

/* encoded GPS track: only the polyline alphabet, bounded length, and it must decode to a sane point count */
function cleanTrk(t,maxChars){
  if(!isObj(t)||typeof t.p!=="string"||t.p.length>(maxChars||LIM.trkChars)||!/^[\x3f-\x7e]*$/.test(t.p)) return null;
  const t0=t.t0==null?0:int(t.t0,0,4e9); if(t0===null) return null;
  const n=trackPointCount(t.p); if(n<2||n>LIM.trkPoints) return null;
  return {v:1,t0,p:t.p};
}
function trackPointCount(p){ let n=0,i=0; while(i<p.length){ let b; do{ b=p.charCodeAt(i++)-63; }while(b>=0x20&&i<p.length); n++; } return Math.floor(n/4); }
function cleanPeaks(v){
  const out=[]; if(!Array.isArray(v)) return out;
  for(const p of v.slice(0,LIM.peaks)){
    if(!isObj(p)) continue; const n=oneLine(p.n,100).trim(); if(!n) continue;
    const o={n,e:p.e==null?null:int(Math.round(+p.e||0),0,9000)||null};
    const la=coord(p.lat,90), lo=coord(p.lon,180); if(la!==null&&lo!==null){ o.lat=la; o.lon=lo; }
    out.push(o);
  }
  return out;
}
function cleanRegions(v){ const out=[]; if(!Array.isArray(v)) return out; for(const x of v.slice(0,8)){ const r=oneLine(x,80).trim(); if(r&&!out.includes(r)) out.push(r); } return out; }
const regionList=t=>t&&Array.isArray(t.regions)&&t.regions.length?t.regions:(t&&t.region?[t.region]:[]);
/* Average speed in km/h = distance / time in use (moving time unless switched to elapsed), never a mean of speeds. */
function avgSpeed(dist,dur){ const d=parseFloat(dist)||0, m=(x=>x?+x[1]*60+ +x[2]:0)(/^(\d+):(\d{2})$/.exec(dur||"")); return d>0&&m>0?Math.round(d/(m/60)*10)/10:0; }
function cleanNear(p){ if(!isObj(p)) return null; const n=oneLine(p.n,100).trim(); if(!n) return null; return {n,e:p.e==null?null:int(Math.round(+p.e||0),0,9000)||null,d:int(Math.round(+p.d||0),0,100000)||0}; }

/* Multi-day adventure: optional list of stages (one per Nolio activity). Each keeps its own sport, date, numbers and track.
   The tour's own dist/gain/dur/maxElev are the sums of the stages (see stageTotals), dateEnd the last stage date. */
function cleanStage(s){
  if(!isObj(s)||!isId(s.nolio)) return null;
  const o={nolio:s.nolio, sport:typeof s.sport==="string"&&/^[\w-]{1,40}$/.test(s.sport)?s.sport:"", date:date(s.date),
    name:oneLine(s.name,100), dist:numStr(s.dist,5000,1), gain:numStr(s.gain,50000), dur:/^\d{1,3}:\d{2}$/.test(s.dur||"")?s.dur:"",
    maxElev:numStr(s.maxElev,9000), trk:cleanTrk(s.trk,LIM.stageTrkChars), peaks:cleanPeaks(s.peaks)};
  const ps=cleanPeaks(s.passes); if(ps.length) o.passes=ps; // passes crossed (rides)
  const lb=oneLine(s.label,30).trim(); if(lb) o.label=lb;   // public label for the day list, e.g. "evening run"; the stage name itself stays private
  const el=hm(s.el), mv=hm(s.mv); if(el) o.el=el; if(mv) o.mv=mv; // elapsed time (FIT file) and the imported moving time; dur is the one in use
  if(s.sup) o.sup=1; // supplementary training (e.g. an evening run in a cycling week); absent = primary stage
  return o;
}
function cleanStages(v){
  const out=[], seen=new Set(); if(!Array.isArray(v)) return out;
  for(const x of v.slice(0,LIM.stages)){ const c=cleanStage(x); if(c&&!seen.has(c.nolio)){ seen.add(c.nolio); out.push(c); } }
  return out;
}
const hm=v=>/^\d{1,3}:\d{2}$/.test(v||"")?v:"";
const durMin=d=>{ const m=/^(\d+):(\d{2})$/.exec(d||""); return m?+m[1]*60+ +m[2]:0; };
/* Totals of a stage list: plain sums (gaps and transport between stages are never part of a stage), highest point = max,
   calendar days from first to last stage date (rest days count as days). Average speed is distance / moving time, not a mean of speeds. */
function stageTotals(stages){
  let dist=0,gain=0,min=0,hi=0,d0="",d1=""; const sup={};
  const all=stages||[], prim=all.filter(s=>!s.sup), main=prim; // the headline journey = primary stages only
  for(const s of all) if(s.sup){ // supplementary: separate totals per sport, never in the headline
    const k=sup[s.sport||"other"]||(sup[s.sport||"other"]={sport:s.sport||"other",n:0,dist:0,gain:0,min:0}); k.n++; k.dist+=parseFloat(s.dist)||0; k.gain+=parseFloat(s.gain)||0; k.min+=durMin(s.dur);
  }
  for(const s of main){
    dist+=parseFloat(s.dist)||0; gain+=parseFloat(s.gain)||0; min+=durMin(s.dur); hi=Math.max(hi,parseFloat(s.maxElev)||0);
    if(s.date){ if(!d0||s.date<d0) d0=s.date; if(!d1||s.date>d1) d1=s.date; }
  }
  const days=d0?Math.round((Date.parse(d1+"T12:00:00Z")-Date.parse(d0+"T12:00:00Z"))/864e5)+1:0;
  return {dist:dist?String(Math.round(dist*10)/10):"", gain:gain?String(Math.round(gain)):"", dur:min?Math.floor(min/60)+":"+String(min%60).padStart(2,"0"):"",
    maxElev:hi?String(Math.round(hi)):"", date:d0, dateEnd:d1, days,
    sup:Object.values(sup).map(k=>({sport:k.sport,n:k.n,dist:String(Math.round(k.dist*10)/10),gain:String(Math.round(k.gain)),dur:k.min?Math.floor(k.min/60)+":"+String(k.min%60).padStart(2,"0"):""}))};
}
/* every Nolio activity id a tour has used (the single one and all stages) */
const nolioIds=t=>[t&&t.nolio].concat(((t&&t.stages)||[]).map(s=>s.nolio)).filter(Boolean);

const FIELDS=["regions","passes","passesChecked","passesNote","el","mv","stages","dateEnd","id","created","updated","kind","date","name","region","group","partners","danger","dangerSub","problems","coreAspects","coreElev","wind","vis","temp","newsnow","signs","aspects","maxElev","dist","gain","steep","traps","plan","keyDecision","gut","voiced","human","reasons","turnReasons","outcome","story","hindsight","lesson","dur","nolio","nolioName","startCity","trk","trkErr","peaks","peakNear","peaksChecked"];

/* Returns {tour, ignored:[field names dropped]} or null when the record cannot be used. */
function cleanTour(t){
  if(!isObj(t)||hasDangerousKey(t,0)) return null;
  let id=t.id; if(!isId(id)) return null;
  const ign=Object.keys(t).filter(k=>!FIELDS.includes(k));
  const o={
    id, created:int(t.created,0,4e12)||0, updated:int(t.updated,0,4e12)||0,
    kind:t.kind==="run"||t.kind==="ride"?t.kind:"", date:date(t.date),
    name:oneLine(t.name,200), region:oneLine(t.region,200), group:enumOf(V.GROUP,t.group), partners:oneLine(t.partners,200),
    danger:int(typeof t.danger==="string"?+t.danger:t.danger,1,5), dangerSub:["-","=","+"].includes(t.dangerSub)?t.dangerSub:"",
    problems:enumList(V.PROBLEMS,t.problems), coreAspects:aspectList(t.coreAspects), coreElev:numStr(t.coreElev,9000),
    wind:enumOf(V.WIND,t.wind), vis:enumOf(V.VIS,t.vis), temp:enumOf(V.TEMP,t.temp), newsnow:enumOf(V.NEWSNOW,t.newsnow),
    signs:enumList(V.SIGNS,t.signs), aspects:aspectList(t.aspects), maxElev:numStr(t.maxElev,9000), dist:numStr(t.dist,5000,1), gain:numStr(t.gain,50000),
    steep:enumOf(V.STEEP,t.steep), traps:enumList(V.TRAPS,t.traps), plan:enumOf(V.PLAN,t.plan),
    keyDecision:str(t.keyDecision,5000), gut:enumOf(V.GUT,t.gut), voiced:enumOf(V.VOICED,t.voiced),
    human:enumList(V.HUMAN,t.human), reasons:enumList(V.REASONS,t.reasons), turnReasons:enumList(V.TURN,t.turnReasons),
    outcome:enumOf(V.OUTCOME,t.outcome), story:str(t.story,50000), hindsight:enumOf(V.HINDSIGHT,t.hindsight),
    lesson:oneLine(t.lesson,500), dur:/^\d{1,3}:\d{2}$/.test(t.dur||"")?t.dur:"",
    nolio:isId(t.nolio)?t.nolio:"", nolioName:oneLine(t.nolioName,200), startCity:oneLine(t.startCity,100),
    trk:cleanTrk(t.trk), peaks:cleanPeaks(t.peaks), peakNear:cleanNear(t.peakNear),
  };
  const rg=cleanRegions(t.regions); if(rg.length){ o.regions=rg; o.region=oneLine(rg.join(", "),200); } // region = the regions joined, for everything that reads one string
  const ps=cleanPeaks(t.passes); if(ps.length) o.passes=ps;
  if(t.passesChecked) o.passesChecked=1;
  if(typeof t.passesNote==='string'&&t.passesNote) o.passesNote=oneLine(t.passesNote,400); // diagnostics of the pass look-up, never public
  const el=hm(t.el), mv=hm(t.mv); if(el) o.el=el; if(mv) o.mv=mv;
  const st=cleanStages(t.stages);
  if(st.length){ o.stages=st; o.dateEnd=date(t.dateEnd); if(o.dateEnd&&o.date&&o.dateEnd<o.date) o.dateEnd=""; }
  if(t.peaksChecked) o.peaksChecked=1;
  if(t.trkErr) o.trkErr=1;
  if(!o.trk) o.trk=null;
  if(JSON.stringify(o).length>(o.stages?LIM.stageTourBytes:LIM.tourBytes)) return null;
  return {tour:o,ignored:ign};
}

// Do not normalize a legacy journey into fewer activities or an empty headline.
function needsStageReview(t){
  if(!isObj(t)||!Array.isArray(t.stages)||!t.stages.length) return false;
  const stages=cleanStages(t.stages);
  if(stages.length!==t.stages.length || !stages.some(s=>!s.sup)) return true;
  const totals=stageTotals(stages);
  return [t,...t.stages,totals].some(s=>Number(String(s.dist).replace(",","."))>5000 ||
    Number(String(s.gain).replace(",","."))>50000 || parseInt(s.dur,10)>999);
}
/* A list of records. Bad ones are dropped and counted, never repaired into something executable. */
function cleanTours(list){
  const out=[], seen=new Set(); let dropped=0, ignored=0;
  if(!Array.isArray(list)) return {list:out,dropped:0,ignored:0,bad:true};
  for(const t of list.slice(0,LIM.tours)){
    const r=cleanTour(t); if(!r||seen.has(r.tour.id)){ dropped++; continue; }
    seen.add(r.tour.id); out.push(r.tour); ignored+=r.ignored.length;
  }
  return {list:out,dropped:dropped+Math.max(0,list.length-LIM.tours),ignored};
}

/* A backup file or pasted text: size capped, the document shape checked, then every record cleaned. */
function parseBackup(text){
  if(typeof text!=="string") throw new Error("Not a backup");
  if(text.length>LIM.json) throw new Error("This file is too large to be a backup (over 25 MB)");
  let data; try{ data=JSON.parse(text); }catch(e){ throw new Error("That isn't valid JSON"); }
  let list;
  if(Array.isArray(data)) list=data;
  else if(isObj(data)){
    if(own(data,"app")&&data.app!=="tour-debrief") throw new Error("This backup is from a different app");
    if(own(data,"version")&&data.version!==1) throw new Error("This backup has a newer format than this app knows");
    list=data.tours;
  } else throw new Error("Not a backup");
  if(!Array.isArray(list)) throw new Error("No tours found");
  if(list.some(needsStageReview)) throw new Error("Review primary stages, workout IDs and journey limits in a copy before import.");
  const r=cleanTours(list); return r;
}

/* ---------- deletion records and history ---------- */
function cleanTombs(o){
  const out={}; if(!isObj(o)) return out; let n=0;
  const old=Date.now()-LIM.tombDays*864e5;
  for(const k of Object.keys(o)){ if(n>=LIM.tombs) break; const ts=int(o[k],0,4e12); if(isId(k)&&ts!==null&&ts>old){ out[k]=ts; n++; } }
  return out;
}
const upd=t=>t.updated||t.created||0;
/* canonical text, so two copies that say the same thing compare equal */
function canon(v){
  if(Array.isArray(v)) return "["+v.map(canon).join(",")+"]";
  if(v&&typeof v==="object") return "{"+Object.keys(v).sort().filter(k=>v[k]!==undefined).map(k=>JSON.stringify(k)+":"+canon(v[k])).join(",")+"}";
  return JSON.stringify(v===undefined?null:v);
}

/* Record-level merge of two copies of the tour list (this device and the cloud, or two devices).
   - A tour only on one side is kept (unless the other side deleted it later than the last edit).
   - A tour on both sides: the newest `updated` wins; on a tie the longer copy (more data) wins, then the same copy on every device, so devices never flip-flop.
   - A deletion (tombstone) beats an older edit; a later edit beats the deletion.
   `replaced` lists local copies that lost, so the app can keep them in the recoverable history. */
function mergeTours(localTours,remoteTours,localTombs,remoteTombs,now){
  now=now||Date.now();
  const tombs=cleanTombs(Object.assign({},localTombs));
  for(const [k,v] of Object.entries(cleanTombs(remoteTombs))) tombs[k]=Math.max(tombs[k]||0,v);
  const L=new Map(localTours.map(t=>[t.id,t])), R=new Map(remoteTours.map(t=>[t.id,t]));
  const out=[], replaced=[];
  for(const id of new Set([...L.keys(),...R.keys()])){
    const l=L.get(id), r=R.get(id); let win=l||r;
    if(l&&r){
      const ul=upd(l), ur=upd(r);
      if(ul!==ur) win=ul>ur?l:r;
      else { const cl=canon(l), cr=canon(r); win=cl.length!==cr.length?(cl.length>cr.length?l:r):(cl>=cr?l:r); } // same time stamp: the copy with more data wins (an old app version re-saves a tour without the fields it does not know)
      if(win===r&&canon(l)!==canon(r)) replaced.push({rec:l,reason:"replaced by a newer copy from the cloud",at:now});
    }
    const ts=tombs[id];
    if(ts){
      if(ts>upd(win)){ if(l) replaced.push({rec:l,reason:"deleted on another device",at:now}); continue; }
      delete tombs[id]; // edited after it was deleted: the edit wins
    }
    out.push(win);
  }
  out.sort((a,b)=>(a.created||0)-(b.created||0)||(a.id<b.id?-1:1));
  return {tours:out,tombs,replaced};
}

function cleanHistory(h){
  const out=[]; if(!Array.isArray(h)) return out;
  for(const e of h.slice(-LIM.hist)){
    if(!isObj(e)) continue; const r=cleanTour(e.rec); if(!r) continue;
    out.push({rec:r.tour,reason:oneLine(e.reason,80),at:int(e.at,0,4e12)||0});
  }
  return out;
}

/* ---------- sync copy: which stored keys exist and what each may contain ---------- */
const KEYS={
  tours:"avy.tours.v1", tombs:"avy.tombs.v1", meta:"avy.meta.v1", nolio:"avy.nolio.v1", site:"avy.photoSite",
};
const SECRET_KEYS=["avy.nolio.key","nolio.key"];
/* Returns the cleaned value, or undefined when the key or value is not allowed. */
function validateKey(k,v){
  if(SECRET_KEYS.includes(k)) return undefined;     // credentials are never synced
  switch(k){
    case KEYS.tours: {
      if(Array.isArray(v)&&v.some(needsStageReview)) throw new Error("Cloud stages need review. Sync paused.");
      const r=cleanTours(v); return r.bad?undefined:r.list; }
    case KEYS.tombs: return cleanTombs(v);
    case KEYS.meta: return isObj(v)?{lastExport:int(v.lastExport,0,4e12)||0}:undefined;
    case KEYS.nolio: return isObj(v)&&Array.isArray(v.skip)?{skip:v.skip.filter(isId).slice(-300)}:undefined;
    case KEYS.site: { const s=siteUrl(v); return s?s:undefined; }
  }
  return undefined;
}
/* the website address the app asks about photo arrival: https only, no credentials, no path tricks */
function siteUrl(v){
  if(typeof v!=="string"||v.length>200) return "";
  try{ const u=new URL(v.trim()); if(u.protocol!=="https:"||u.username||u.password||u.port||(u.pathname&&u.pathname!=="/")||u.search||u.hash) return ""; return u.origin; }catch(e){ return ""; }
}

/* Merge hook for sync.js: gets the raw text of this device's and the cloud's copy of each key. */
function syncMerge(localLs,remoteLs,now){
  const P=s=>{ try{ return s==null?null:JSON.parse(s); }catch(e){ return null; } };
  const lt=cleanTours(P(localLs[KEYS.tours])||[]).list, rt=cleanTours(P(remoteLs[KEYS.tours])||[]).list;
  const m=mergeTours(lt,rt,P(localLs[KEYS.tombs]),P(remoteLs[KEYS.tombs]),now);
  if(m.tours.length>LIM.tours) throw new Error("Too many tours. Sync paused.");
  const ls={}; ls[KEYS.tours]=JSON.stringify(m.tours); ls[KEYS.tombs]=JSON.stringify(m.tombs);
  return {ls,replaced:m.replaced};
}

/* ---------- FIT files and track points ---------- */
const FIT_MAX=30*1024*1024, FIT_POINTS=250000;
/* Minimal FIT reader: GPS points (lat, lon, altitude, time) from "record" messages.
   Every read is bounds checked; anything odd throws "Invalid FIT file" instead of reading past the end. */
function parseFit(buf){
  const bad=()=>new Error("Invalid FIT file");
  const ab=buf instanceof ArrayBuffer?buf:buf.buffer.slice(buf.byteOffset,buf.byteOffset+buf.byteLength);
  const n=ab.byteLength; if(n>FIT_MAX) throw new Error("FIT file too large"); if(n<14) throw bad();
  const dv=new DataView(ab);
  const hs=dv.getUint8(0); if(hs<12||hs>14||hs>n) throw bad();
  if(String.fromCharCode(dv.getUint8(8),dv.getUint8(9),dv.getUint8(10),dv.getUint8(11))!==".FIT") throw new Error("Not a FIT file");
  const dsz=dv.getUint32(4,true); if(dsz>n-hs) throw bad();
  const end=hs+dsz;
  const defs=new Array(16).fill(null), pts=[]; let p=hs, lastTs=0, msgs=0;
  const info={bytes:n,records:0,withPos:0,err:""}; // what the file held, for the message when no track comes out
  const need=(o,k)=>{ if(o<0||o+k>end) throw bad(); };
  const rd=(o,sz,le,base)=>{ need(o,sz); const t=base&0x1f, s=t===1||t===3||t===5;
    if(sz===1) return s?dv.getInt8(o):dv.getUint8(o);
    if(sz===2) return s?dv.getInt16(o,le):dv.getUint16(o,le);
    if(sz===4) return s?dv.getInt32(o,le):dv.getUint32(o,le);
    return null; };
  function readMsg(d,o,ts){
    need(o,d.size);
    if(d.g===20){
      info.records++;
      const v={};
      for(const f of d.f) if(f.num===253||f.num===0||f.num===1||f.num===2||f.num===78) v[f.num]=rd(o+f.off,f.size,d.le,f.base);
      if(v[253]!=null&&v[253]!==0xFFFFFFFF){ts=v[253];lastTs=ts}
      const lat=v[0],lon=v[1];
      let alt=v[78]!=null&&v[78]!==0xFFFFFFFF?v[78]/5-500:(v[2]!=null&&v[2]!==0xFFFF?v[2]/5-500:null);
      if(lat!=null&&lon!=null&&lat!==0x7FFFFFFF&&lon!==0x7FFFFFFF&&!(lat===0&&lon===0)){
        const la=lat*180/2147483648, lo=lon*180/2147483648;
        if(Math.abs(la)<=90&&Math.abs(lo)<=180&&isFinite(la)&&isFinite(lo)){
          if(alt!=null&&!(alt>=-500&&alt<=9000)) alt=null;                 // a corrupt altitude is dropped, the point stays
          if(pts.length>=FIT_POINTS) throw new Error("FIT file has too many track points");
          pts.push([la,lo,alt,ts!=null?ts+631065600:null]); info.withPos++;
        }
      }
    } else {
      for(const f of d.f) if(f.num===253&&f.size===4){const t=rd(o+f.off,4,d.le,f.base);if(t!==0xFFFFFFFF)lastTs=t}
    }
    return o+d.size;
  }
  try{
  while(p<end){
    if(++msgs>2000000) throw bad();
    const h=dv.getUint8(p++);
    if(h&0x80){ // compressed timestamp header
      const d=defs[(h>>5)&3]; if(!d) throw bad();
      const off=h&0x1f; let ts=(lastTs&~0x1f)+off; if(off<(lastTs&0x1f)) ts+=0x20; lastTs=ts;
      p=readMsg(d,p,ts); continue;
    }
    const loc=h&0x0f;
    if(h&0x40){ // definition
      need(p,5);
      const le=dv.getUint8(p+1)===0, g=dv.getUint16(p+2,le), nf=dv.getUint8(p+4);
      p+=5; need(p,nf*3); const f=[]; let size=0;
      for(let i=0;i<nf;i++){ const sz=dv.getUint8(p+1); f.push({num:dv.getUint8(p),size:sz,base:dv.getUint8(p+2),off:size}); size+=sz; p+=3; }
      if(h&0x20){ need(p,1); const nd=dv.getUint8(p++); need(p,nd*3); for(let i=0;i<nd;i++){ size+=dv.getUint8(p+1); p+=3; } }
      defs[loc]={g,le,f,size};
    } else {
      const d=defs[loc]; if(!d) throw bad();
      p=readMsg(d,p,null);
    }
  }
  }catch(e){ // a damaged tail must not cost the whole track: keep the points read so far (at least 2)
    info.err=String(e&&e.message||e).slice(0,60)+" at byte "+p;
    if(pts.length<2){ const x=new Error((e&&e.message||"Invalid FIT file")+" at byte "+p+" ("+info.records+" records, "+info.withPos+" with a position)"); throw x; }
  }
  pts.info=info;
  return pts;
}

/* Recoverable history on this device only (not synced, not shared): tours that were deleted or replaced. */
const HIST="debrief.hist.v1";
function readHistory(){
  const raw=root.localStorage.getItem(HIST);
  const entries=raw===null?[]:JSON.parse(raw);
  const clean=cleanHistory(entries);
  if(!Array.isArray(entries)||clean.length!==entries.length) throw new Error("Unreadable recovery history");
  return clean;
}
function addHistory(entries){
  try{
    if(entries.length>LIM.hist) return false;
    const cur=readHistory(), seen=new Set(cur.map(e=>canon(e.rec)));
    for(const e of entries){
      const key=canon(e.rec);
      if(!seen.has(key)){cur.push(e);seen.add(key)}
    }
    root.localStorage.setItem(HIST,JSON.stringify(cur.slice(-LIM.hist)));
    return true;
  }catch(e){ return false; }
}

/* Where a pass can be on a track: the high points. A top is confirmed once the track has climbed at least `rise` metres to it and then
   either dropped at least `rise` metres from it, or stayed within `rise` metres below it for `flatM` metres of track (a climb onto a
   plateau, e.g. a pass into a high valley). Hysteresis, so small bumps and GPS noise do not count. Returns point indexes.
   passWindows() cuts the track near every top (default 3 km each way, tops close together share one window) so that a pass look-up
   only asks about those places. Points are [lat,lon,ele,...]; a track without usable elevation returns null (caller falls back). */
function passTops(P,rise,flatM){
  rise=rise||100; flatM=flatM||2000; const n=Array.isArray(P)?P.length:0; if(n<3) return [];
  const el=P.map(p=>+p[2]); if(el.some(e=>!isFinite(e))) return null;
  let lo=el[0],hi=el[0]; for(const e of el){ if(e<lo)lo=e; if(e>hi)hi=e; } if(hi===lo) return null; if(hi-lo<rise) return []; // all elevations equal: no usable elevation
  const cum=[0]; for(let i=1;i<n;i++) cum.push(cum[i-1]+Math.hypot((P[i][0]-P[i-1][0])*111320,(P[i][1]-P[i-1][1])*111320*Math.cos(P[i][0]*Math.PI/180)));
  const out=[]; let mx=el[0],mi=el[0],mxi=0,up=null;
  for(let i=1;i<n;i++){ const e=el[i];
    if(up===null){ if(e>=mi+rise){up=true;mx=e;mxi=i} else if(e<=mx-rise){up=false;mi=e} else { if(e>mx){mx=e;mxi=i} if(e<mi) mi=e; } }
    else if(up){
      if(e>mx){mx=e;mxi=i}
      else if(e<=mx-rise){out.push(mxi);up=false;mi=e}
      else if(cum[i]-cum[mxi]>=flatM){ out.push(mxi); up=false; mi=Math.min(...el.slice(mxi,i+1)); } // plateau: no higher point for flatM metres; a new top needs a new climb of rise metres
    }
    else { if(e<mi) mi=e; else if(e>=mi+rise){up=true;mx=e;mxi=i} }
  }
  if(up===true&&mx-mi>=rise&&mx-Math.min(...el.slice(mxi))>=rise) out.push(mxi); // (a final climb without a descent or plateau is not a crossing)
  return out;
}
function passWindows(P,rise,radiusM){
  const tops=passTops(P,rise); if(tops===null) return null; radiusM=radiusM||3000;
  const hd=(a,b)=>Math.hypot((a[0]-b[0])*111320,(a[1]-b[1])*111320*Math.cos(a[0]*Math.PI/180));
  const rs=[];
  for(const t of tops){ let a=t,b=t; while(a>0&&hd(P[a-1],P[t])<=radiusM) a--; while(b<P.length-1&&hd(P[b+1],P[t])<=radiusM) b++; rs.push([a,b]); }
  rs.sort((x,y)=>x[0]-y[0]); const m=[];
  for(const r of rs){ if(m.length&&r[0]<=m[m.length-1][1]) m[m.length-1][1]=Math.max(m[m.length-1][1],r[1]); else m.push(r.slice()); }
  return m.map(([a,b])=>P.slice(a,b+1));
}
const api={needsStageReview,readHistory,passTops,passWindows,addHistory,oneLine,V,LIM,ID_RE,isId,hasDangerousKey,cleanTour,cleanTours,parseBackup,cleanTombs,cleanHistory,cleanTrk,cleanStages,stageTotals,regionList,avgSpeed,cleanRegions,nolioIds,mergeTours,validateKey,syncMerge,siteUrl,canon,parseFit,KEYS,SECRET_KEYS,FIT_MAX,trackPointCount};
if(typeof module==="object"&&module.exports) module.exports=api; else root.DebriefSchema=api;
if(root.Sync&&root.Sync.register) root.Sync.register({validate:validateKey,merge:syncMerge,secrets:SECRET_KEYS,onReplaced:addHistory});
})(typeof window!=="undefined"?window:globalThis);
