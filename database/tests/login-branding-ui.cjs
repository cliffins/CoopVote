'use strict';
const fs=require('fs'),path=require('path'),assert=require('assert/strict');
const {chromium}=require(process.argv[2]);
(async()=>{
 const browser=await chromium.launch({args:['--no-sandbox']});let count=0;
 try{
 for(const kind of ['custom','default']){
  const page=await browser.newPage();
  await page.route('**/*',r=>r.abort());
  // No page scripts run: verifies the initial server response independently of the API.
  const html=fs.readFileSync(path.join(process.argv[3],kind+'.html'),'utf8').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi,'');
  await page.setContent(html);
  assert.equal(await page.locator('.brand-icon > img').count(),kind==='custom'?1:0);count++;
  assert.equal(await page.locator('.brand-icon > svg').count(),kind==='custom'?0:1);count++;
  if(kind==='custom'){
   await page.route('https://fixture.test/assets/js/branding.js',r=>r.fulfill({contentType:'text/javascript',body:fs.readFileSync(path.join(__dirname,'../../assets/js/branding.js'),'utf8')}));
   await page.addScriptTag({url:'https://fixture.test/assets/js/branding.js'});
   const logo=await page.locator('.brand-icon > img').getAttribute('src');
   await page.evaluate(logo=>CoopVoteBranding.apply({text:'Demo',coopName:'Demo',logo}),logo);
   assert.equal(await page.locator('.brand-icon > svg').count(),0);count++;
   await page.evaluate(()=>CoopVoteBranding.apply({text:'CoopVote',coopName:'Demo',logo:null}));
   assert.equal(await page.locator('.brand-icon > svg').count(),1);
   assert.equal(await page.locator('.brand-icon > img').count(),0);count++;
   await page.evaluate(logo=>CoopVoteBranding.apply({text:'Demo',coopName:'Demo',logo}),logo);
   assert.equal(await page.locator('.brand-icon > img').count(),1);count++;
  }
  await page.close();
 }
 }finally{await browser.close();}
 console.log('PASS '+count+' browser checks: initial custom/default rendering and async branding changes.');
})().catch(e=>{console.error(e);process.exitCode=1;});
