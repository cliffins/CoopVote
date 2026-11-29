'use strict';
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict');
const {chromium}=require(process.argv[2]||'playwright');
const root=path.resolve(__dirname,'../..');
const source=fs.readFileSync(path.join(root,'admin/voter-management.php'),'utf8');
const mode=source.slice(source.indexOf('    function setVoterMinimumAge('),source.indexOf('    /* The office opens accounts'));
assert.ok(mode.includes('function setVoterMinimumAge'));
const field=source.match(/<input type="date" id="f-dob"[^>]*>/)[0];
(async()=>{
 const browser=await chromium.launch({headless:true,args:['--no-sandbox']});let checks=0;
 try{
 for(const zone of ['Asia/Manila','America/Los_Angeles','Pacific/Auckland']){
  const page=await browser.newPage({timezoneId:zone});
  await page.route('**/*',r=>r.abort());
  await page.clock.install({time:new Date('2026-11-13T15:59:00Z')});
  await page.setContent('<div id="voter-modal">'+field+'<p id="dob-age-hint">Voters must be at least 16 years old.</p></div>');
  await page.addScriptTag({content:fs.readFileSync(path.join(root,'assets/js/validation.js'),'utf8')});
  await page.addScriptTag({content:mode});
  await page.evaluate(()=>{document.getElementById('f-dob').required=true;setVoterMinimumAge(true);});
  assert.equal(await page.locator('#f-dob').getAttribute('max'),'2010-11-13');checks++;
  for(const [birth,expected] of [['2010-11-13',true],['2010-11-14',false],['1990-01-01',true],['',false]]){
   await page.locator('#f-dob').fill(birth);
   assert.equal(await page.evaluate(()=>CoopVoteValidation.validate('#voter-modal')),expected);
   if(birth==='2010-11-14')assert.match(await page.locator('#f-dob').evaluate(f=>f.validationMessage),/at least 16/);
   checks++;
  }
  await page.clock.setSystemTime(new Date('2026-11-13T16:00:00Z'));
  await page.locator('#f-dob').fill('2010-11-14');
  assert.equal(await page.evaluate(()=>CoopVoteValidation.validate('#voter-modal')),true);
  assert.equal(await page.locator('#f-dob').getAttribute('max'),'2010-11-14');checks++;
  await page.evaluate(()=>setVoterMinimumAge(false));
  await page.locator('#f-dob').fill('2020-01-01');
  assert.equal(await page.evaluate(()=>CoopVoteValidation.validate('#voter-modal')),true);
  assert.equal(await page.locator('#dob-age-hint').isVisible(),false);checks++;
  await page.evaluate(()=>setVoterMinimumAge(true));
  assert.equal(await page.evaluate(()=>CoopVoteValidation.validate('#voter-modal')),false);
  assert.equal(await page.locator('#dob-age-hint').isVisible(),true);checks++;
  assert.equal(await page.evaluate(()=>CoopVoteValidation.birthDateMax(16,new Date('2024-02-29T04:00:00Z'))),'2008-02-29');checks++;
  await page.close();
 }
 }finally{await browser.close();}
 console.log('PASS '+checks+' browser age checks across three device timezones; birthday rollover and add/edit modes verified.');
})().catch(e=>{console.error(e);process.exitCode=1;});
