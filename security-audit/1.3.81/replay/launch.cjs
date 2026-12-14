const {chromium}=require('playwright'), launch=chromium.launch.bind(chromium);
chromium.launch=(o={})=>launch({...o,args:[...(o.args||[]),'--single-process','--no-zygote','--no-proxy-server','--host-resolver-rules=MAP * ~NOTFOUND, EXCLUDE 127.0.0.1, EXCLUDE localhost']});
const single=chromium.launch;
chromium.launch=async options=>{
 const live=new Set();
 return {async newContext(o) {
  const browser=await single(options); live.add(browser);
  const ctx=await browser.newContext(o);
  ctx.close=async()=>{await browser.close();live.delete(browser)};return ctx;
 },async close(){for(const b of live)await b.close();live.clear()}};
};
