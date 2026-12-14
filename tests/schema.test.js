// Unit tests for debrief/schema.js (validation, merge, FIT). Synthetic data only.  Run: node tests/schema.test.js
const S=require("../debrief/schema.js");
let fails=0; const ok=(n,c)=>{console.log((c?"PASS ":"FAIL ")+n); if(!c) fails++;};
const T=(o)=>Object.assign({id:"t1",name:"Test tour",date:"2026-01-10",created:1,updated:1},o);

/* ---- malicious ids and strings ---- */
for(const id of ["a'b","x');alert(1);//","<img src=x onerror=alert(1)>","a b","",null,5,"a".repeat(41),"__proto__","../x","a\"b"]){
  const bad = id==="__proto__" ? true : false;       // "__proto__" matches the id pattern; it is only dangerous as an object KEY
  if(id==="__proto__") continue;
  ok("id rejected: "+JSON.stringify(id), S.cleanTour(T({id}))===null);
}
ok("valid id kept", S.cleanTour(T({id:"mk3x9-AB_c"})).tour.id==="mk3x9-AB_c");
const x=S.cleanTour(T({name:"<img src=x onerror=alert(1)>",lesson:"</script><script>alert(1)</script>‮",story:"a\u0000b",region:"x\" onfocus=\""})).tour;
ok("strings stay plain text (escaped at render), control chars removed", x.name.includes("<img")&&!x.lesson.includes("‮")&&!x.story.includes("\u0000"));
ok("unknown field dropped", !("evil" in S.cleanTour(T({evil:"<script>"})).tour));
ok("unknown field reported", S.cleanTour(T({evil:1})).ignored.includes("evil"));
ok("enum garbage -> empty", S.cleanTour(T({wind:"<b>",plan:"constructor",steep:"toString",gut:"__proto__"})).tour.wind===""&&S.cleanTour(T({plan:"constructor"})).tour.plan==="");
ok("enum list filtered", JSON.stringify(S.cleanTour(T({problems:["wind","<x>","wind","toString"]})).tour.problems)==='["wind"]');
ok("danger must be 1-5", S.cleanTour(T({danger:"3"})).tour.danger===3&&S.cleanTour(T({danger:"<x>"})).tour.danger===null&&S.cleanTour(T({danger:99})).tour.danger===null);
ok("numbers are numbers", S.cleanTour(T({gain:"1200"})).tour.gain==="1200"&&S.cleanTour(T({gain:"<x>"})).tour.gain===""&&S.cleanTour(T({maxElev:"99999999"})).tour.maxElev==="");
ok("date format", S.cleanTour(T({date:"2026-13-45"})).tour.date===""&&S.cleanTour(T({date:"<x>"})).tour.date==="");
ok("peaks coords validated", (()=>{const p=S.cleanTour(T({peaks:[{n:"A",e:3000,lat:200,lon:5},{n:"<b>B",e:"x",lat:46.1,lon:8.2}]})).tour.peaks;return !("lat" in p[0])&&p[1].e===null&&p[1].lat===46.1})());
ok("track must be polyline alphabet", S.cleanTour(T({trk:{v:1,t0:0,p:"<script>"}})).tour.trk===null);
ok("track point cap", S.cleanTour(T({trk:{v:1,t0:0,p:"?".repeat(4*S.LIM.trkPoints+8)}})).tour.trk===null);
ok("record size cap", S.cleanTour(T({story:"x".repeat(60000),keyDecision:"y".repeat(5000)})).tour.story.length===50000);

/* ---- prototype keys ---- */
const proto=JSON.parse('{"id":"p1","name":"x","__proto__":{"polluted":1}}');
ok("__proto__ key rejects the record", S.cleanTour(proto)===null);
ok("constructor key nested rejects", S.cleanTour(JSON.parse('{"id":"p2","peaks":[{"n":"a","constructor":{"x":1}}]}'))===null);
ok("Object prototype untouched", ({}).polluted===undefined);
const bk=S.parseBackup('{"app":"tour-debrief","version":1,"tours":[{"id":"ok1","name":"fine"},{"id":"p1","__proto__":{"polluted":1}},{"id":"a\'b"}]}');
ok("backup: good kept, bad dropped and counted", bk.list.length===1&&bk.dropped===2);
ok("tombstones with proto key ignored", Object.keys(S.cleanTombs(JSON.parse('{"__proto__":5,"ok":'+Date.now()+',"a b":'+Date.now()+'}'))).join()==="ok");

/* ---- malformed backups ---- */
const bad=(t)=>{try{S.parseBackup(t);return false}catch(e){return true}};
ok("not json", bad("{nope"));
ok("not an object", bad('"x"')&&bad("5"));
ok("wrong app", bad('{"app":"other","tours":[]}'));
ok("newer version", bad('{"app":"tour-debrief","version":2,"tours":[]}'));
ok("tours not an array", bad('{"app":"tour-debrief","tours":{"a":1}}'));
ok("oversized text", bad(" ".repeat(S.LIM.json+1)));
ok("array backup accepted", S.parseBackup('[{"id":"z1","name":"n"}]').list.length===1);
ok("duplicate ids collapse", S.parseBackup('[{"id":"z1"},{"id":"z1"}]').list.length===1);
ok("record count capped", S.cleanTours(Array.from({length:S.LIM.tours+10},(_,i)=>({id:"i"+i}))).list.length===S.LIM.tours);

/* ---- sync validation of keys ---- */
ok("credential key never accepted", S.validateKey("avy.nolio.key","nolio_sk_DUMMY")===undefined&&S.validateKey("nolio.key","x")===undefined);
ok("unknown avy key rejected", S.validateKey("avy.whatever",{a:1})===undefined);
ok("meta cleaned", JSON.stringify(S.validateKey("avy.meta.v1",{lastExport:5,evil:"<x>"}))==='{"lastExport":5}');
ok("skip list ids filtered", JSON.stringify(S.validateKey("avy.nolio.v1",{skip:["ok","a'b"]}).skip)==='["ok"]');
ok("site url https origin only", S.siteUrl("https://example.org")==="https://example.org"&&S.siteUrl("javascript:alert(1)")===""&&S.siteUrl("http://x.org")===""&&S.siteUrl("https://u:p@x.org")==="");

/* ---- merge: two devices ---- */
const A=T({id:"a",name:"A",updated:10}), B=T({id:"b",name:"B",updated:10}), A2=T({id:"a",name:"A edited on phone 2",updated:20});
let m=S.mergeTours([A],[B],{},{},100);
ok("union of tours added on two devices", m.tours.length===2);
m=S.mergeTours([A],[A2],{},{},100);
ok("newest edit wins", m.tours[0].name==="A edited on phone 2"&&m.replaced.length===1&&m.replaced[0].rec.name==="A");
m=S.mergeTours([A2],[A],{},{},100);
ok("same result on the other device", m.tours[0].name==="A edited on phone 2"&&m.replaced.length===0);
const tie1=T({id:"a",name:"one",updated:5}), tie2=T({id:"a",name:"two",updated:5});
ok("tie: both devices pick the same copy", S.mergeTours([tie1],[tie2],{},{},1).tours[0].name===S.mergeTours([tie2],[tie1],{},{},1).tours[0].name);
{ const full=T({id:"a",name:"A",updated:7,kind:"ride",passes:[{n:"Furkapass",e:2429}],passesChecked:1}), old=T({id:"a",name:"A",updated:7});
  const x=S.mergeTours([full],[old],{},{},1), y=S.mergeTours([old],[full],{},{},1);
  ok("tie: the copy with more data wins on both devices (an old app version cannot strip a newer copy)", x.tours[0].passes&&y.tours[0].passes&&x.replaced.length===0&&y.replaced.length===1); }
m=S.mergeTours([A],[],{},{a:Date.now()},Date.now());
ok("deletion wins over older edit", m.tours.length===0&&m.replaced.some(r=>r.reason.includes("deleted")));
const A3=T({id:"a",name:"late edit",updated:Date.now()});
m=S.mergeTours([A3],[],{},{a:Date.now()-5000},Date.now());
ok("tombstone older than edit: edit wins, tombstone dropped", m.tours.length===1&&!m.tombs.a);
m=S.mergeTours([],[A],{a:Date.now()},{},Date.now());
ok("local deletion not undone by cloud copy", m.tours.length===0);
const old=Date.now()-400*864e5;
ok("old tombstones expire", Object.keys(S.cleanTombs({x:old})).length===0);
const sm=S.syncMerge({"avy.tours.v1":JSON.stringify([A])},{"avy.tours.v1":JSON.stringify([B]),"avy.tombs.v1":"{}"},1);
ok("syncMerge returns merged keys", JSON.parse(sm.ls["avy.tours.v1"]).length===2&&sm.ls["avy.tombs.v1"]==="{}");

/* ---- FIT ---- */
function fit({hs=14,data=null,sig=".FIT",dsz=null,defs=[]}){
  const body=data||Buffer.alloc(0), h=Buffer.alloc(hs); h[0]=hs; h.writeUInt32LE(dsz==null?body.length:dsz,4); h.write(sig,8,"latin1");
  return Buffer.concat([h,body,Buffer.alloc(2)]);
}
function rec(lat,lon,alt){ // definition (local 0, record msg 20: fields lat(0) lon(1) alt(2)) + data
  const d=Buffer.from([0x40,0,0,20,0,3, 0,4,0x85, 1,4,0x85, 2,2,0x84]);
  const b=Buffer.alloc(1+10); b[0]=0; b.writeInt32LE(Math.round(lat*2147483648/180),1); b.writeInt32LE(Math.round(lon*2147483648/180),5); b.writeUInt16LE(Math.round((alt+500)*5),9);
  return [d,b];
}
const good=fit({data:Buffer.concat([rec(46.5,9.8,2500)[0],rec(46.5,9.8,2500)[1],rec(46.51,9.81,2600)[1]])});
const pts=S.parseFit(good);
ok("valid FIT parses", pts.length===2&&Math.abs(pts[1][0]-46.51)<1e-4&&Math.abs(pts[1][2]-2600)<1);
const throws=(b)=>{try{S.parseFit(b);return false}catch(e){return /FIT/.test(e.message)}};
ok("empty/short file", throws(Buffer.alloc(0))&&throws(Buffer.alloc(8)));
ok("bad signature", throws(fit({sig:"XXXX",data:Buffer.alloc(4)})));
ok("data size larger than file", throws(fit({data:Buffer.alloc(4),dsz:0x7fffffff})));
ok("header size nonsense", throws(fit({hs:12,data:Buffer.alloc(0)}).fill(200,0,1)));
ok("truncated definition", throws(fit({data:Buffer.from([0x40,0,0,20,0,200])})));
ok("data before any definition", throws(fit({data:Buffer.from([0,1,2,3])})));
ok("record shorter than definition", throws(fit({data:Buffer.concat([rec(46,9,1000)[0],Buffer.from([0,1,2])])})));
ok("compressed header w/o definition", throws(fit({data:Buffer.from([0x80,1,2])})));
ok("oversized file refused", throws(Buffer.alloc(S.FIT_MAX+1)));
const wild=fit({data:Buffer.concat([rec(46.5,9.8,2500)[0],(()=>{const b=Buffer.alloc(11);b.writeInt32LE(2147483000,1);b.writeInt32LE(5,5);b.writeUInt16LE(65000,9);return b})(),rec(46.5,9.8,1)[1]])});
ok("out of range latitude skipped, point count sane", S.parseFit(wild).length===1);
let rnd=true; for(let i=0;i<300;i++){const b=Buffer.alloc(14+Math.floor(Math.random()*200));for(let j=0;j<b.length;j++)b[j]=Math.floor(Math.random()*256);b[0]=14;b.write(".FIT",8,"latin1");b.writeUInt32LE(b.length-14,4);try{S.parseFit(b)}catch(e){if(!/FIT/.test(e.message))rnd=false}}
ok("300 random inputs fail cleanly (only FIT errors, no crashes)", rnd);

ok("ids that are prototype keys are rejected (__proto__, constructor, prototype)", !S.isId("__proto__")&&!S.isId("constructor")&&!S.isId("prototype")&&S.isId("a_b-1"));

/* ---- multi-day adventures: optional stages ---- */
{
  const enc=v=>{v=v<0?~(v<<1):v<<1;let o="";while(v>=0x20){o+=String.fromCharCode((0x20|(v&0x1f))+63);v>>=5}return o+String.fromCharCode(v+63)};
  let prev=[0,0,0,0],tp=""; for(let i=0;i<30;i++){const c=[Math.round((46.5+i*0.001)*1e5),Math.round((9.8+i*0.0005)*1e5),2000+i*5,i*30];for(let k=0;k<4;k++)tp+=enc(c[k]-prev[k]);prev=c}
  const trk={v:1,t0:0,p:tp};
  const st=(id,date,o)=>Object.assign({nolio:id,sport:"spt_x",date,dist:"20",gain:"1500",dur:"5:10",maxElev:"2800",trk},o||{});
  const plain=S.cleanTour(T({})).tour;
  ok("single-day tour has no stages or end date (unchanged)", !("stages" in plain)&&!("dateEnd" in plain));
  const m=S.cleanTour(T({dateEnd:"2026-01-14",stages:[st("n1","2026-01-10"),st("n2","2026-01-13",{dist:"18.5",gain:"1200",dur:"4:40",maxElev:"3100"}),st("n1","2026-01-10"),{nolio:"<x>"},"junk"]})).tour;
  ok("stages cleaned: duplicates and bad entries dropped", m.stages.length===2&&m.dateEnd==="2026-01-14");
  const tot=S.stageTotals(m.stages);
  ok("totals add up once per stage (distance, gain, time), highest point is the max", tot.dist==="38.5"&&tot.gain==="2700"&&tot.dur==="9:50"&&tot.maxElev==="3100");
  ok("days run from first to last stage date, rest days included", tot.days===4&&tot.date==="2026-01-10"&&tot.dateEnd==="2026-01-13");
  ok("each stage keeps its own track", m.stages.every(x=>x.trk&&x.trk.p===tp)&&m.trk===null);
  ok("end date before start is dropped", S.cleanTour(T({dateEnd:"2025-01-01",stages:[st("n1","2026-01-10")]})).tour.dateEnd==="");
  ok("end date without stages is dropped", !("dateEnd" in S.cleanTour(T({dateEnd:"2026-01-14"})).tour));
  ok("stage list capped", S.cleanTour(T({stages:Array.from({length:60},(_,i)=>st("n"+i,"2026-01-10"))})).tour.stages.length===S.LIM.stages);
  ok("stage track with markup refused", S.cleanTour(T({stages:[st("n1","2026-01-10",{trk:{v:1,t0:0,p:"<script>"}})]})).tour.stages[0].trk===null);
  ok("an activity id used by a tour counts for the stage list too", JSON.stringify(S.nolioIds({nolio:"a",stages:[{nolio:"b"},{nolio:"c"}]}))==='["a","b","c"]');
  const mx=S.cleanTour(T({stages:[st("n1","2026-01-10"),st("n2","2026-01-11"),st("r1","2026-01-10",{sport:"spt_kNYHjuEzDJRiYCX",dist:"8",gain:"100",dur:"0:45",sup:1,maxElev:"5000"}),st("r2","2026-01-11",{sport:"spt_kNYHjuEzDJRiYCX",dist:"6",gain:"50",dur:"0:30",sup:true}),st("r3","2026-01-20",{sport:"spt_kNYHjuEzDJRiYCX",sup:1})]})).tour, tx=S.stageTotals(mx.stages);
  ok("supplementary flag kept (only when set), primary stages have none", mx.stages[2].sup===1&&mx.stages[3].sup===1&&!("sup" in mx.stages[0]));
  ok("headline totals count primary stages only (distance, gain, time, highest point, dates)", tx.dist==="40"&&tx.gain==="3000"&&tx.dur==="10:20"&&tx.maxElev==="2800"&&tx.dateEnd==="2026-01-11"&&tx.days===2, JSON.stringify(tx));
  ok("supplementary totals are separate, per sport, never in the headline", tx.sup.length===1&&tx.sup[0].n===3&&tx.sup[0].dist==="34"&&tx.sup[0].gain==="1650"&&tx.sup[0].dur==="6:25", JSON.stringify(tx.sup));
  ok("all stages kept with their sport, date and track (yearbook)", mx.stages.length===5&&mx.stages.every(x=>x.nolio&&x.sport&&x.date&&x.trk));
  const supOnly=S.stageTotals([{nolio:"a",sport:"s",date:"2026-01-10",dist:"5",sup:1}]);
  ok("A12 no implicit primary when only supplementary stages remain", !supOnly.dist && !supOnly.date && supOnly.sup[0].dist==="5");
  const j=JSON.parse(JSON.stringify(m)); ok("stages survive export and re-import", S.canon(S.cleanTour(j).tour)===S.canon(m));
  const back=S.parseBackup(JSON.stringify({app:"tour-debrief",version:1,tours:[m]})).list[0];
  ok("stages survive backup import", back.stages.length===2&&back.dateEnd==="2026-01-14");
  const merged=S.mergeTours([],[m],{},{}); ok("stages survive the cloud merge", (merged.tours||merged.list||merged)[0]&&JSON.stringify((merged.tours||merged.list||merged)[0].stages)===JSON.stringify(m.stages));
}

/* ---- rides, passes, regions, time in use (debrief-v26) ---- */
{
  const r=S.cleanTour(T({kind:"ride",dist:"120.5",dur:"5:30",el:"6:10",mv:"5:30",passes:[{n:"Grimselpass",e:2164,lat:46.56,lon:8.34},{n:"<b>x</b>",e:"x"}],passesChecked:1,regions:["Uri","Switzerland","Uri","<x>"]})).tour;
  ok("kind ride kept, other kinds dropped", r.kind==="ride"&&S.cleanTour(T({kind:"boat"})).tour.kind==="");
  ok("passes validated like peaks", r.passes.length===2&&r.passes[0].n==="Grimselpass"&&r.passesChecked===1);
  ok("el and mv kept only as h:mm", r.el==="6:10"&&r.mv==="5:30"&&!("el" in S.cleanTour(T({el:"<x>"})).tour));
  ok("regions list de-duplicated, region = joined string", r.regions.length===3&&r.region==="Uri, Switzerland, <x>"&&S.regionList(r).length===3);
  ok("old record with one region still reads as a list", JSON.stringify(S.regionList(S.cleanTour(T({region:"Oberengadin"})).tour))==='["Oberengadin"]');
  ok("average speed = distance / time in use", S.avgSpeed("120.5","5:30")===21.9&&S.avgSpeed("","5:30")===0&&S.avgSpeed("50","")===0);
  const st=S.cleanTour(T({stages:[{nolio:"a1",sport:"spt_B41yRYTUXKNmWr8",date:"2026-06-01",dist:"100",gain:"1500",dur:"4:00",el:"4:40",mv:"4:00",passes:[{n:"Furka",e:2429}]},
    {nolio:"a2",sport:"spt_kNYHjuEzDJRiYCX",date:"2026-06-01",dur:"0:40",sup:1,label:"evening run <b>"+"x".repeat(60)}]})).tour;
  ok("stage keeps passes, el, mv, label (30 chars)", st.stages[0].passes[0].n==="Furka"&&st.stages[0].el==="4:40"&&st.stages[1].label.length===30);
  const x=S.stageTotals(st.stages); ok("totals use the time in use, supplementary stays out", x.dur==="4:00"&&x.sup[0].dur==="0:40");
}


ok("passesNote kept short, one line",(()=>{const t=(S.cleanTour(T({kind:"ride",passesNote:"line1\nline2 "+"x".repeat(300)}))||{}).tour;return !!t&&!!t.passesNote&&t.passesNote.length<=400&&!/\n/.test(t.passesNote)})());

/* pass windows (debrief-v30): synthetic profile, two passes and a flat part */
{ const pts=[]; const prof=[[0,500],[10,1500],[11,1498],[12,1500],[22,600],[40,620],[50,1700],[60,700]];
  let k=0; for(let km=0;km<=60;km+=0.2){ while(k<prof.length-2&&km>prof[k+1][0]) k++; const [a,ea]=prof[k],[b,eb]=prof[k+1]; const e=ea+(eb-ea)*Math.min(1,Math.max(0,(km-a)/(b-a))); pts.push([46.5,8+km/77,Math.round(e),0]); }
  const tops=S.passTops(pts,100); ok("two tops found",tops.length===2&&Math.abs(pts[tops[0]][2]-1500)<=2&&Math.abs(pts[tops[1]][2]-1700)<=2);
  const w=S.passWindows(pts,100,3000); ok("two windows, flat middle left out",w.length===2&&w[0].length<pts.length/2&&w[1].length<pts.length/3);
  ok("flat ride: no windows",S.passWindows(pts.map((p,i)=>[p[0],p[1],600+(i%3)*10,0]),100,3000).length===0);
  ok("no elevation: null (caller falls back)",S.passWindows(pts.map(p=>[p[0],p[1],0,0]),100,3000)===null&&S.passWindows(pts.map(p=>[p[0],p[1],NaN,0]),100,3000)===null);
  // plateau (debrief-v34): climb 600 -> 1800 m, then 4 km almost flat, then down a little (under 100 m): still a top
  const pl=[]; for(let km=0;km<=20;km+=0.2){ const e=km<=8?600+150*km:km<=12?1800-5*(km-8):1780-10*(km-12); pl.push([46.5,8+km/77,Math.round(e),0]); }
  const pt=S.passTops(pl,100); ok("plateau after a climb counts as a top",pt.length===1&&Math.abs(pl[pt[0]][2]-1800)<=2);
  ok("ride ending at the top of a climb: no top",S.passTops(pl.slice(0,41),100).length===0);
  ok("tiny track: no windows",S.passWindows([[46,8,100,0],[46,8.001,200,0]],100,3000).length===0); }

/* the version shown in the Data tab matches the service worker cache name */
{ const fs=require("fs"),path=require("path"); const app=fs.readFileSync(path.join(__dirname,"../debrief/app.js"),"utf8"), sw=fs.readFileSync(path.join(__dirname,"../debrief/sw.js"),"utf8");
  const a=/const APP_VER="(debrief-v\d+)"/.exec(app), c=/debrief-v\d+/.exec(sw); ok("app version equals sw.js cache name",!!a&&!!c&&a[1]===c[0]); }

/* damaged tail keeps the track; a file without positions reports what it held (debrief-v32) */
{ const tail=fit({data:Buffer.concat([rec(46.5,9.8,2500)[0],rec(46.5,9.8,2500)[1],rec(46.51,9.81,2600)[1],rec(46.52,9.82,2700)[1],Buffer.from([0,1,2])])});
  const r=S.parseFit(tail); ok("damaged tail: points before it are kept",r.length===3&&/byte/.test(r.info.err));
  const nogps=fit({data:Buffer.concat([rec(46.5,9.8,2500)[0],(()=>{const b=Buffer.alloc(11);b.writeInt32LE(0x7FFFFFFF,1);b.writeInt32LE(0x7FFFFFFF,5);b.writeUInt16LE(7500,9);return b})()])});
  const q=S.parseFit(nogps); ok("no positions: empty track, counts reported",q.length===0&&q.info.records===1&&q.info.withPos===0); }
console.log(fails?"\n"+fails+" FAILED":"\nall passed"); process.exit(fails?1:0);
