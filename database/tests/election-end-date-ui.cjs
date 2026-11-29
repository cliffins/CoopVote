'use strict';
const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const source=fs.readFileSync(require('node:path').join(__dirname,'../../admin/election-management.php'),'utf8');
const helper=source.slice(source.indexOf('    function updateElectionEndMinimum()'),source.indexOf('    let electionValidationShown'));
let count=0;
for(const zone of ['UTC','Asia/Manila','America/Los_Angeles','Pacific/Auckland']){
 process.env.TZ=zone;
 let now=Date.parse('2026-11-16T10:12:30+08:00');
 class Clock extends Date{static now(){return now;}}
 const fields={'f-start':{value:''},'f-end':{min:'',disabled:false,removeAttribute(k){delete this[k];}},'edit-id':{value:''}};
 const context={Date:Clock,Number,Math,document:{getElementById:id=>fields[id]}};
 vm.createContext(context);vm.runInContext(helper,context);
 function check(start,expected){fields['f-start'].value=start;context.updateElectionEndMinimum();assert.equal(fields['f-end'].min,expected,zone);count++;}
 check('','2026-11-16T10:13');
 check('2026-11-17T12:30','2026-11-17T12:31');
 check('2026-11-17T23:59','2026-11-18T00:00');
 check('2026-12-31T23:59','2027-01-01T00:00');
 check('2026-11-15T10:00','2026-11-16T10:13');
 check('','2026-11-16T10:13');
 now=Date.parse('2026-11-16T10:14:01+08:00');check('','2026-11-16T10:15');
 fields['edit-id'].value='31';check('2026-11-15T10:00','2026-11-15T10:01');
 fields['f-end'].disabled=true;check('2026-11-17T10:00',undefined);
}
assert.match(source,/function openCreate\(\)[\s\S]*?updateElectionEndMinimum\(\)/);
assert.match(source,/\['input', 'change', 'focusin'\][\s\S]*?updateElectionEndMinimum\(\)/);
assert.match(source,/function validateElectionDetails\([^)]*\)[\s\S]*?updateElectionEndMinimum\(\)/);
console.log('PASS '+count+' end-date minimum checks across four timezones; open, input, focus and validation refresh the limit.');
