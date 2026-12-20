// Public build only: stands in for the personal cloud-sync script. Saves to this browser's localStorage, nothing else.
// There is no network code, no account and no cloud copy here.
(function(){
  let paused=null;
  window.Sync={
    commit(values){
      if(paused) throw new Error(paused);
      const before=[];
      try{
        for(const [k,v] of Object.entries(values)){
          const old=localStorage.getItem(k);
          if(old===v) continue;
          before.push([k,old]);
          if(v===null) localStorage.removeItem(k); else localStorage.setItem(k,v);
          if(localStorage.getItem(k)!==v) throw new Error("Local save could not be verified");
        }
      }catch(e){
        for(const [k,old] of before.reverse()){ try{ if(old===null) localStorage.removeItem(k); else localStorage.setItem(k,old); }catch(_){} }
        throw e;
      }
    },
    pause(msg){ paused=msg||"Saving paused"; }
  };
})();
