'use strict';
// Isolated rendering of the production form and validation code. No API or database access.
// Usage: PLAYWRIGHT_BROWSERS_PATH=... node database/tests/election-validation-browser.cjs /path/to/playwright /tmp/output
const fs = require('node:fs');
const path = require('node:path');
const assert = require('node:assert/strict');
const { chromium } = require(process.argv[2] || 'playwright');
const root = path.resolve(__dirname, '../..');
const output = process.argv[3] || '/tmp/coopvote-election-validation';
fs.mkdirSync(output, {recursive:true});
const source = fs.readFileSync(path.join(root,'admin/election-management.php'),'utf8');
let html = source.replace(/<\?php[\s\S]*?\?>|<\?=[\s\S]*?\?>/g,'').replace(/<script\b[^>]*>[\s\S]*?<\/script>/gi,'');
html = html.replace(/<link\b[^>]*>/gi, tag => {
 const match = tag.match(/href="\.\.\/([^"?]+)(?:\?[^"\s]*)?"/);
 return match && match[1].endsWith('.css') ? '<style>'+fs.readFileSync(path.join(root,match[1]),'utf8')+'</style>' : '';
});
const helpers = source.slice(source.indexOf('    function validateElectionStart()'), source.indexOf('    /* ─────────────────────────────────────────\n       ADD POSITION'));
assert.ok(helpers.includes('function saveElection()'));
const clearForm = source.slice(source.indexOf('    function clearForm()'), source.indexOf('    function openEdit()'));
const showStep = source.slice(source.indexOf('    function showElectionStep('),source.indexOf('    function validateElectionStart()'));
(async () => {
 const browser = await chromium.launch({headless:true,args:['--no-sandbox']});
 const results = [];
 try {
 for (const width of [1366,390]) {
  const page = await browser.newPage({viewport:{width,height:900},timezoneId:'America/Los_Angeles'});
  await page.route('**/*', route=>route.abort());
  await page.clock.install({time:new Date('2026-11-14T00:30:30+08:00')});
  await page.setContent(html);
  await page.addScriptTag({content:fs.readFileSync(path.join(root,'assets/js/validation.js'),'utf8')});
  await page.addScriptTag({content:`
    let electionSaving=false, electionFormStep=1, selectedElectionId=0;
    window.apiCalls=0; window.nativePopups=0;
    HTMLInputElement.prototype.reportValidity=function(){ window.nativePopups++; return this.validity.valid; };
    const CoopVote={api:async()=>{window.apiCalls++; throw Object.assign(new Error('Check the form.'), {fields:{startDate:'Choose a future start date and time (Philippine time).'}});}};
    function chosenPositions(){return ['President'];}
    function esc(value){return String(value);}
    function showToast(){throw new Error('Unexpected toast instead of inline validation');}
    function setElectionFormStatus(){}
    function renderPositionChecks(){}
    function openModal(){document.getElementById('election-modal').classList.add('show');}
    function closeModal(){}
    function loadElections(){}
    ${showStep}\n${helpers}\n${clearForm}
    openCreate();
  `});
  async function check(name, fn){await fn(); results.push({width,test:name,status:'PASS'});}
  await check('No errors on opening',async()=>assert.equal(await page.locator('.election-field-error:visible').count(),0));
  await page.locator('#election-next').click();
  await check('Empty fields have inline errors; title focused first',async()=>{
   assert.equal(await page.locator('.election-field-error:visible').count(),3);
   assert.equal(await page.evaluate(()=>document.activeElement.id),'f-title');
  });
  await page.locator('#f-title').fill('Demo election');
  await page.locator('#f-start').fill('2026-11-14T08:00');
  await page.locator('#f-end').fill('2026-10-29T08:00');
  await check('Future start accepted; earlier end identified correctly',async()=>{
   assert.equal(await page.locator('#f-start-error').isVisible(),false);
   assert.match(await page.locator('#f-end-error').innerText(),/after the start/);
   assert.equal(await page.locator('#f-end').getAttribute('aria-invalid'),'true');
  });
  await page.locator('#election-next').click();
  await check('End error receives focus and remains beneath its field',async()=>{
   assert.equal(await page.evaluate(()=>document.activeElement.id),'f-end');
   const input=await page.locator('#f-end').boundingBox(), error=await page.locator('#f-end-error').boundingBox();
   assert.ok(error.y >= input.y+input.height);
   assert.ok(error.x >= 0 && error.x+error.width <= width);
  });
  await page.screenshot({path:path.join(output,`inline-end-error-${width}.png`)});
  await page.locator('#f-end').fill('2026-11-15T08:00');
  await check('Correcting a date clears stale text and invalid state',async()=>{
   assert.equal(await page.locator('.election-field-error:visible').count(),0);
   assert.equal(await page.locator('#f-end').getAttribute('aria-invalid'),null);
  });
  await page.locator('#election-next').click();
  await check('Valid details proceed to review',async()=>assert.equal(await page.locator('#election-positions-step').isVisible(),true));
  await page.clock.setSystemTime(new Date('2026-11-14T09:00:00+08:00'));
  await page.locator('#election-save').click();
  await check('Save rechecks elapsed start and returns to details without API calls',async()=>{
   assert.equal(await page.locator('#election-details-step').isVisible(),true);
   assert.match(await page.locator('#f-start-error').innerText(),/future/);
   assert.equal(await page.evaluate(()=>window.apiCalls),0);
  });
  await page.locator('#f-start').fill('2026-11-14T10:00');
  await page.locator('#election-next').click();
  await page.locator('#election-save').click();
  await check('Server field errors return to details inline and reenable Save',async()=>{
   assert.equal(await page.locator('#election-details-step').isVisible(),true);
   assert.match(await page.locator('#f-start-error').innerText(),/future/);
   assert.equal(await page.locator('#election-save').isDisabled(),false);
   assert.equal(await page.evaluate(()=>window.apiCalls),1);
  });
  await page.evaluate(()=>openCreate());
  await check('Reopening clears all errors; no native validation popups',async()=>{
   assert.equal(await page.locator('.election-field-error:visible').count(),0);
   assert.equal(await page.evaluate(()=>window.nativePopups),0);
  });
  await page.close();
 }
 } finally {await browser.close();}
 fs.writeFileSync(path.join(output,'results.json'),JSON.stringify(results,null,2));
 console.log(`PASS ${results.length} browser checks on desktop and mobile. Artifacts: ${output}`);
})().catch(error=>{console.error(error);process.exitCode=1;});
