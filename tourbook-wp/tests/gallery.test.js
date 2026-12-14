// Against the disposable "June traverse" from the release evidence fixtures.
const { chromium }=require("playwright");
const assert=require("node:assert/strict");
const base="http://localhost:8080", url=base+"/tours/june-traverse/";
(async()=>{
  const b=await chromium.launch();
  try{
    for(const phone of [false,true]){
      const c=await b.newContext({viewport:phone?{width:390,height:844}:{width:1440,height:990},hasTouch:phone});
      await c.route("**/*",r=>r.request().url().startsWith(base+"/")?r.continue():r.abort());
      const p=await c.newPage();p.setDefaultTimeout(5000);await p.goto(url);
      await p.evaluate(()=>document.fonts.ready);
      const type=await p.evaluate(()=>{
        const day=getComputedStyle(document.querySelector(".tb-date"));
        const body=getComputedStyle([...document.querySelectorAll(".tb-report p")].find(x=>x.innerText.includes("We followed")));
        return [day.lineHeight,body.fontFamily,body.fontSize,...[".tb-stats span",".tb-facts dt"].map(s=>getComputedStyle(document.querySelector(s)).color)];
      });
      assert.equal(type[0],"15.4px");assert.match(type[1],/^"News Cycle"/);assert.equal(type[2],phone?"15px":"18px");
      assert(type.slice(3).every(v=>v==="rgb(107, 107, 107)"));
      console.log("PASS A18",phone?"mobile":"desktop",JSON.stringify(type));
      const a=p.locator(".tb-gal a,.tb-mosaic a,.tb-photos a").first();
      const box=p.getByRole("dialog",{name:"Photo gallery"});
      await a.focus();await p.keyboard.press("Enter");await box.waitFor();
      assert.equal(await box.getAttribute("aria-modal"),"true");
      assert(await box.locator(".tb-x").evaluate(x=>x===document.activeElement));
      for(const key of ["Shift+Tab","Tab","Tab","Tab","Tab","Shift+Tab"]){
        await p.keyboard.press(key);assert(await box.evaluate(x=>x.contains(document.activeElement)));
      }
      const pic=box.locator("img"), start=await pic.getAttribute("src");
      await p.keyboard.press("ArrowRight");assert.notEqual(await pic.getAttribute("src"),start);
      await p.keyboard.press("ArrowLeft");assert.equal(await pic.getAttribute("src"),start);
      if(phone){
        await box.evaluate(el=>{
          const touch=(type,x)=>el.dispatchEvent(new TouchEvent(type,{[type==="touchstart"?"touches":"changedTouches"]:[new Touch({identifier:1,target:el,clientX:x,clientY:50})]}));
          touch("touchstart",250);touch("touchend",80);
        });
        assert.notEqual(await pic.getAttribute("src"),start);
      }
      await p.keyboard.press("Escape");assert.equal(await box.count(),0);
      assert(await a.evaluate(x=>x===document.activeElement));assert.equal(p.url(),url);
      await a.locator("img").click();await box.getByRole("button",{name:"Close"}).click();
      assert(await a.evaluate(x=>x===document.activeElement));
      console.log("PASS A19",phone?"touch and simulated swipe":"desktop","Enter, label, focus, two-way Tab, arrows, Escape, pointer close, opener restored");
      await c.close();
    }
  }finally{await b.close()}
})().catch(e=>{console.error(e);process.exitCode=1});

