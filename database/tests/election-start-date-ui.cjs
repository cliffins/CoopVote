'use strict';
// Exercise the actual form function with a fixed clock, without accessing production.
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../../admin/election-management.php'),'utf8');
const helper=source.slice(source.indexOf('    function validateElectionStart()'),source.indexOf('    let electionValidationShown'));
assert.ok(helper.includes('function validateElectionStart()'));
assert.match(source,/function nextElectionStep\(\)[\s\S]*?!validateElectionDetails\(\)/);
assert.match(source,/function saveElection\(\)[\s\S]*?!validateElectionDetails\(\)/);
let checks=0;
for(const zone of ['UTC','Asia/Manila','America/Los_Angeles','Pacific/Auckland']){
 process.env.TZ=zone;
 const now=Date.parse('2026-11-14T00:30:30+08:00');
 class Clock extends Date { static now(){return now;} }
 const field={value:'',min:'',message:'',setCustomValidity(text){this.message=text;},removeAttribute(name){delete this[name];},focus(){},reportValidity(){return !this.message;}};
 const edit={value:''};
 const context={Date:Clock,Number,Math,document:{getElementById:id=>id==='f-start'?field:edit},showElectionStep:step=>{context.step=step;}};
 vm.createContext(context);vm.runInContext(helper,context);
 for(const value of ['2026-11-13T23:59','2026-11-14T00:29','2026-11-14T00:30','2026-11-14T00:30:30']){
  field.value=value;context.step=2;assert.equal(context.validateElectionStart(),false,zone+' rejects '+value);assert.equal(context.step,2);assert.match(field.message,/future/);checks++;
 }
 field.value='2026-11-14T00:31';assert.equal(context.validateElectionStart(),true);assert.equal(field.min,'2026-11-14T00:31');assert.equal(field.message,'');checks++;
 field.value='2026-11-14T08:00';assert.equal(context.validateElectionStart(),true);checks++;
 field.value='';assert.equal(context.validateElectionStart(),true);checks++;
 field.value='2026-11-13T23:00';edit.value='26';assert.equal(context.validateElectionStart(),true);assert.equal(field.min,undefined);checks++;
}
for(const match of source.matchAll(/<script\b[^>]*>([\s\S]*?)<\/script>/gi))if(match[1].trim()&&!match[1].includes('<?'))new vm.Script(match[1]);
console.log('PASS '+checks+' date-validation cases across four device timezones; both wizard actions enforce validation; inline scripts parse.');
