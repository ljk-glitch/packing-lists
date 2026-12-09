const esc = s => String(s==null?"":s).replace(/[&<>"']/g, c => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function tokenRow(on){
  if(!on) return "";
  const t = J(localStorage.getItem("sync.tok"), null);
  if(!t) return "";
  let txt, bad = false;
  if(t.classic){ txt = "Classic token with wide access. Replace it with a fine-grained one"; bad = true; }
  else if(!t.exp){ txt = "Never expires. Replace it with one that expires in 90 days"; bad = true; }
  else { const d = Math.ceil((t.exp-Date.now())/864e5); txt = d<0 ? "Expired" : d<=14 ? "Expires in "+d+" days, make a new one soon" : "Expires "+new Date(t.exp).toLocaleDateString("en-GB",{day:"numeric",month:"short",year:"numeric"}); bad = d<=14; }
  return `<div class="row"><span>Token</span><span class="${bad?"bad":""}">${esc(txt)}</span></div>`;
}
const $ = s => document.querySelector(s);
const J = (s,d) => { try{ return s==null?d:JSON.parse(s); }catch(e){ return d; } };
const cfg = () => J(localStorage.getItem("sync.cfg"), null);
function ago(t){
  if(!t) return "";
  const m = Math.round((Date.now()-t)/60000);
  return m<1 ? "just now" : m<60 ? m+" min ago" : m<1440 ? Math.round(m/60)+" h ago" : new Date(t).toLocaleDateString("en-GB",{day:"numeric",month:"short"});
}
function renderStatus(){
  const on = !!cfg();
  $("#off").hidden = !on;
  $("#status").innerHTML = Object.entries(Sync.apps).map(([id,a])=>{
    const s = J(localStorage.getItem("sync.st."+id), {}) || {};
    let txt = !on ? "Off" : s.err && (!s.at || s.errAt > s.at) ? `<span class="bad">${esc(s.err)}</span>` : s.at ? "Synced "+ago(s.at) : "Open the app once";
    return `<div class="row"><span>${esc(a.name)}</span><span>${txt}</span></div>`;
  }).join("")+tokenRow(on);
}
function msg(t, cls){ $("#msg").className = cls||""; $("#msg").textContent = t; }
const c0 = cfg(); if(c0){ $("#repo").value = c0.repo; $("#tok").value = c0.token; }
renderStatus();

$("#f").onsubmit = async e => {
  e.preventDefault();
  const repo = $("#repo").value.trim().replace(/^https?:\/\/github\.com\//,"").replace(/\.git$|\/$/g,"");
  const token = $("#tok").value.trim();
  if(!/^[\w.-]+\/[\w.-]+$/.test(repo)) return msg("Repo should look like name/app-data", "bad");
  if(!token) return msg("Paste your token first", "bad");
  if(/^gh[pousr]_/.test(token)) return msg("That is a classic token with broad access. Make a fine-grained token that only covers app-data (see the steps below).", "bad");
  $("#go").disabled = true; msg("Checking…");
  try{
    const r = await fetch("https://api.github.com/repos/"+repo, {cache:"no-store", headers:{Authorization:"Bearer "+token, Accept:"application/vnd.github+json"}});
    if(r.status===401) throw new Error("GitHub didn't accept this token. Copy it again?");
    if(r.status===404) throw new Error("Can't see that repo. Check the name, and that the token has access to it.");
    if(!r.ok) throw new Error("GitHub answered "+r.status+". Try again in a minute.");
    const j = await r.json();
    if(!j.private) throw new Error("That repo is public, so anyone could read your data. Make it private on GitHub first.");
    const prev = cfg();
    if(prev && prev.repo!==repo) Object.keys(Sync.apps).forEach(id=>localStorage.removeItem("sync.st."+id)); // new repo: start fresh
    localStorage.setItem("sync.cfg", JSON.stringify({repo, token}));
    msg("✓ Connected to "+repo+". Now open each app once to sync it.", "ok");
    renderStatus();
  }catch(err){ msg(navigator.onLine ? err.message : "You're offline. Connect and try again.", "bad"); }
  $("#go").disabled = false;
};
let arm = false;
$("#off").onclick = () => {
  if(!arm){ arm = true; $("#off").textContent = "Tap again to turn off"; setTimeout(()=>{ arm=false; $("#off").textContent="Turn off sync on this device"; }, 3000); return; }
  localStorage.removeItem("sync.cfg"); $("#tok").value = ""; msg("Sync is off on this device. Your data stays here and in the repo.");
  renderStatus();
};
