// A tiny in-memory GitHub (contents + git data API) for tests: lets two "devices" share one repo, and lets tests
// flip visibility, inject failures and race photo uploads. Synthetic only.
const crypto=require("crypto");
const blobSha=buf=>crypto.createHash("sha1").update(Buffer.concat([Buffer.from("blob "+buf.length+"\0"),buf])).digest("hex");
class FakeGitHub{
  constructor(repo="dummy/app-data"){
    this.repo=repo; this.private=true; this.blobs=new Map(); this.commits=new Map(); this.refs=new Map(); this.trees=new Map(); this.log=[]; this.fail=[]; this.n=0;
    this.exp="2027-03-01 00:00:00 UTC";
    this.refs.set("main",this._commit({},null));
  }
  _commit(tree,parent){ const sha=crypto.createHash("sha1").update(JSON.stringify(tree)+parent+(++this.n)).digest("hex"); this.commits.set(sha,{tree:{...tree},parent}); return sha; }
  _put(buf){ const s=blobSha(buf); this.blobs.set(s,buf); return s; }
  file(path,branch="main"){ const t=this.commits.get(this.refs.get(branch)).tree[path]; return t?this.blobs.get(t):null; }
  json(path){ const f=this.file(path); return f?JSON.parse(f.toString()):null; }
  setFile(path,text,branch="main"){ const h=this.refs.get(branch), c=this.commits.get(h); const tree={...c.tree,[path]:this._put(Buffer.from(text))}; this.refs.set(branch,this._commit(tree,h)); }
  files(branch){ return Object.keys(this.commits.get(this.refs.get(branch)).tree); }
  history(branch){ const out=[]; let h=this.refs.get(branch); while(h){ out.push(h); h=this.commits.get(h).parent; } return out; }
  everInHistory(branch,needle){ return this.history(branch).some(h=>Object.values(this.commits.get(h).tree).some(b=>this.blobs.get(b).includes(needle))); }
  failNext(method,pattern,status,times=1){ for(let i=0;i<times;i++) this.fail.push({method,pattern,status}); }
  handle(method,url,bodyText){
    const u=new URL(url), p=decodeURIComponent(u.pathname), pre="/repos/"+this.repo;
    this.log.push(method+" "+p+u.search);
    const f=this.fail.findIndex(x=>x.method===method&&p.includes(x.pattern)); if(f>=0){ const x=this.fail.splice(f,1)[0]; return [x.status,{message:"injected failure"}]; }
    if(!p.startsWith(pre)) return [404,{message:"Not Found"}];
    const rest=p.slice(pre.length), body=bodyText?JSON.parse(bodyText):null;
    if(rest===""||rest==="/") return [200,{private:this.private,full_name:this.repo}];
    let m;
    if((m=rest.match(/^\/contents\/(.+)$/))){
      const path=m[1], branch=u.searchParams.get("ref")||(body&&body.branch)||"main";
      if(!this.refs.has(branch)) return [404,{message:"No branch"}];
      const head=this.refs.get(branch), tree=this.commits.get(head).tree;
      if(method==="GET"){ if(!tree[path]) return [404,{message:"Not Found"}]; const b=this.blobs.get(tree[path]); return [200,{sha:tree[path],size:b.length,encoding:"base64",content:b.toString("base64")}]; }
      if(method==="PUT"){
        if(tree[path]&&!body.sha) return [422,{message:"Invalid request. \"sha\" wasn't supplied."}];
        if(tree[path]&&body.sha!==tree[path]) return [409,{message:"conflict"}];
        const s=this._put(Buffer.from(body.content,"base64"));
        this.refs.set(branch,this._commit({...tree,[path]:s},head)); return [200,{content:{sha:s}}];
      }
    }
    if((m=rest.match(/^\/git\/ref\/heads\/(.+)$/))){ const b=this.refs.get(m[1]); return b?[200,{object:{sha:b}}]:[404,{message:"Not Found"}]; }
    if(rest==="/git/refs"&&method==="POST"){ const b=body.ref.replace("refs/heads/",""); if(this.refs.has(b)) return [422,{message:"Reference already exists"}]; this.refs.set(b,body.sha); return [201,{}]; }
    if((m=rest.match(/^\/git\/refs\/heads\/(.+)$/))&&method==="PATCH"){
      if(!this.refs.has(m[1])) return [404,{}]; const cur=this.refs.get(m[1]), nc=this.commits.get(body.sha);
      if(!body.force&&nc.parent!==cur) return [422,{message:"Update is not a fast forward"}];
      this.refs.set(m[1],body.sha); return [200,{}];
    }
    if((m=rest.match(/^\/git\/commits\/(.+)$/))&&method==="GET"){ const c=this.commits.get(m[1]); if(!c) return [404,{}]; return [200,{tree:{sha:"T"+m[1]}}]; }
    if(rest==="/git/commits"&&method==="POST"){ const t=body.tree.startsWith("T")?this.commits.get(body.tree.slice(1)).tree:this.trees.get(body.tree); return [201,{sha:this._commit(t,body.parents[0]||null)}]; }
    if((m=rest.match(/^\/git\/trees\/(.+)$/))&&method==="GET"){
      const id=m[1]; let tree; if(id.startsWith("T")) tree=this.commits.get(id.slice(1)).tree; else if(this.refs.has(id)) tree=this.commits.get(this.refs.get(id)).tree; else tree=this.trees.get(id);
      if(!tree) return [404,{}]; return [200,{truncated:false,tree:Object.entries(tree).map(([path,sha])=>({path,type:"blob",sha,size:this.blobs.get(sha).length}))}];
    }
    if(rest==="/git/trees"&&method==="POST"){
      let tree={}; if(body.base_tree) tree={...(body.base_tree.startsWith("T")?this.commits.get(body.base_tree.slice(1)).tree:this.trees.get(body.base_tree))};
      for(const e of body.tree){ if(e.sha===null) delete tree[e.path]; else if(e.content!=null) tree[e.path]=this._put(Buffer.from(e.content)); else tree[e.path]=e.sha; }
      const id=crypto.createHash("sha1").update(JSON.stringify(tree)+(++this.n)).digest("hex"); this.trees.set(id,tree); return [201,{sha:id}];
    }
    return [404,{message:"Not Found "+rest}];
  }
  async attach(ctx){
    const cors={"access-control-allow-origin":"*","access-control-allow-headers":"*","access-control-allow-methods":"*","access-control-expose-headers":"*"};
    await ctx.route("https://api.github.com/**",async route=>{
      const rq=route.request();
      if(rq.method()==="OPTIONS") return route.fulfill({status:204,headers:cors});
      const [status,json]=this.handle(rq.method(),rq.url(),rq.postData());
      return route.fulfill({status,headers:{...cors,"content-type":"application/json","github-authentication-token-expiration":this.exp},body:JSON.stringify(json)});
    });
  }
}
module.exports={FakeGitHub,blobSha};
