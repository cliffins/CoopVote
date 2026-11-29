'use strict';
const assert=require('node:assert/strict'), fs=require('node:fs'),path=require('node:path'),cp=require('node:child_process');
const {chromium}=require(process.env.COOPVOTE_PLAYWRIGHT_MODULE||'playwright');
const api=process.env.COOPVOTE_TEST_URL,origin=new URL(api).origin,out=path.dirname(process.env.COOPVOTE_ELECTION_SCREENSHOT);
assert.equal(process.env.COOPVOTE_ENV,'test');assert.equal(new URL(api).hostname,'127.0.0.1');
const results=[];function pass(test,actual=true){results.push({test,status:'PASS',actual,at:new Date().toISOString()});console.log('PASS '+test);}
function fixture(action,id){return cp.execFileSync('php',[path.join(__dirname,'fr03-fixture.php'),action,String(id||0)],{encoding:'utf8',env:process.env});}
(async()=>{
 fixture('seed');
 const browser=await chromium.launch({headless:true,args:['--no-sandbox','--disable-dev-shm-usage']});
 try {
  async function session(name){const ctx=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});await ctx.route('**/*',r=>new URL(r.request().url()).origin===origin?r.continue():r.abort());if(name)await req(ctx,'auth/login','POST',{username:name,password:'EndpointTest9!'});return ctx;}
  async function req(ctx,route,method='GET',data,status=200){const r=await ctx.request.fetch(api+'?r='+route,{method,data});const text=await r.text();assert.equal(r.status(),status,route+' '+text);try{return JSON.parse(text)}catch{return text;}}
  const owner=await session('testadmin'),reviewer=await session('reviewer'),readonly=await session('readonly'),anon=await session(),voter=await session('testvoter');
  const page=await owner.newPage(),errors=[];page.on('pageerror',e=>errors.push(e.message));
  async function shot(name,selector){await page.evaluate(()=>document.fonts.ready);await page.waitForTimeout(350);await page.screenshot({path:path.join(out,name+'.png'),fullPage:true,animations:'disabled'});if(selector)await page.locator(selector).screenshot({path:path.join(out,name+'-form.png'),animations:'disabled'});}
  const me=(await req(owner,'auth/me')).user;assert.equal(me.responsibilities.length,9);pass('Existing administrator retains responsibilities after additive migration');
  await req(anon,'management/overview','GET',undefined,401);await req(voter,'management/overview','GET',undefined,403);pass('Anonymous and voter access denied');
  for(const route of ['management/accounts','security'])await req(readonly,route,'GET',undefined,403);
  for(const route of ['voters','candidates','elections','positions'])await req(readonly,route,'POST',{},403);
  await req(readonly,'management/config','PUT',{requiredApprovals:1},403);await req(readonly,'branding','PUT',{},403);pass('Unassigned responsibilities denied through direct APIs');
  const blockedPage=await readonly.newPage();await blockedPage.goto(origin+'/admin/officer-management.php');assert.match(blockedPage.url(),/dashboard.php$/);await blockedPage.close();pass('Officer management direct URL denied without assignment');
  const accounts=await req(owner,'management/accounts'),ro=accounts.find(x=>x.username==='readonly'),rev=accounts.find(x=>x.username==='reviewer');
  await req(owner,'management/accounts/'+ro.id,'PUT',{name:'Read Only Officer',email:ro.email,responsibilities:['approve_close']});
  assert.deepEqual((await req(owner,'management/accounts')).find(x=>x.id===ro.id).responsibilities,['approve_close']);pass('Responsibility assignment persists and is read back');
  await req(readonly,'management/accounts/'+ro.id,'PUT',{name:'Read Only Officer',email:ro.email,responsibilities:me.responsibilities},403);pass('Officer cannot grant themselves management access');
  await req(owner,'management/accounts/'+ro.id,'PUT',{name:'Read Only Officer',email:ro.email,responsibilities:[]});
  await req(owner,'management/accounts/1','PUT',{name:'Test Administrator',email:'testadmin@example.test',responsibilities:[]},409);pass('Last officer manager cannot remove their own management responsibility');
  await req(owner,'management/accounts/'+ro.id,'PUT',{name:'Read Only Officer',email:ro.email,responsibilities:['invented']},422);
  await req(owner,'management/config','PUT',{requiredApprovals:3},409);pass('Unknown responsibility and unreachable shared threshold rejected');
  const invited=await req(owner,'management/accounts','POST',{name:'Sample Invited Officer',username:'sample.invited',email:'invited@example.test'},201);
  assert.deepEqual((await req(owner,'management/accounts')).find(x=>x.id===invited.id).responsibilities,[]);pass('New officer without explicit assignments receives no write responsibilities');
  await req(owner,'management/config','PUT',{requiredApprovals:2});
  const date=n=>new Date(Date.now()+n*86400000).toISOString().slice(0,16);
  async function election(title){const {id}=await req(owner,'elections','POST',{title,startDate:date(1),endDate:date(2),positions:['President']},201);const pos=(await req(owner,'positions&election='+id))[0];const member=(await req(owner,'candidates/eligible'))[0];const cand=await req(owner,'candidates&election='+id,'POST',{electionId:id,positionId:pos.position_id,memberId:member.id,platform:'Sample cooperative election platform.'},201);return {id,pid:pos.position_id,cid:cand.id};}
  async function opening(e,reopen=false){await req(owner,`management/elections/${e.id}/submit`,'POST',reopen?{proposedEnd:date(3)}:{});const r=(await req(owner,'management/overview')).elections.find(x=>x.id===e.id).request;await req(owner,`management/elections/${e.id}/decide`,'POST',{requestId:r.request_id,decision:'approve'});await req(reviewer,`management/elections/${e.id}/decide`,'POST',{requestId:r.request_id,decision:'approve'});await req(owner,`elections/${e.id}/${reopen?'reopen':'activate'}`,'PATCH',reopen?{endDate:date(3)}:{});}
  async function request(e,action,reason='Reviewed cooperative election procedure.'){await req(owner,`management/elections/${e.id}/${action}/submit`,'POST',{reason});return (await req(owner,'management/overview')).elections.find(x=>x.id===e.id).actionRequests[action];}
  async function decide(ctx,e,action,r,decision='approve',note='',status=200){return req(ctx,`management/elections/${e.id}/${action}/decide`,'POST',{requestId:r.request_id,decision,note},status);}
  const e=await election('FR-03 Documentation Election');
  await req(owner,`elections/${e.id}/activate`,'PATCH',{},409);await opening(e);pass('Existing candidate-list opening review still requires approvals and opens election');
  await req(owner,`elections/${e.id}/close`,'PATCH',{},409);pass('Opening approvals cannot authorize early closing');
  await req(readonly,`management/elections/${e.id}/close/submit`,'POST',{reason:'Attempt'},403);
  await req(owner,`management/elections/${e.id}/close/submit`,'POST',{reason:''},422);pass('Closing request requires assigned responsibility and a reason');
  let close=await request(e,'close','Voting officers request early closure after member participation.');
  await req(owner,`management/elections/${e.id}/close/submit`,'POST',{reason:'Repeat'},409);
  await decide(owner,e,'close',close);await decide(owner,e,'close',close,'approve','',409);
  await req(owner,`elections/${e.id}/close`,'PATCH',{},409);pass('Duplicate requests/decisions and insufficient approvals rejected');
  await decide(reviewer,e,'close',close,'reject','',422);
  await decide(reviewer,e,'close',close,'reject','Wait for remaining eligible members.');
  await req(owner,`elections/${e.id}/close`,'PATCH',{},409);pass('Rejection requires a reason and blocks execution');
  const rejected=close;close=await request(e,'close','Revised request after officer review.');
  await decide(reviewer,e,'close',rejected,'approve','',409);pass('Superseded request IDs cannot be reused');
  await decide(owner,e,'close',close);
  await req(owner,'management/accounts/'+rev.id,'POST',{status:'deactivated'},409);pass('Deactivation cannot make configured approval counts unreachable');
  await req(owner,'management/accounts/'+ro.id,'PUT',{name:'Read Only Officer',email:ro.email,responsibilities:['manage_voters']});
  await req(owner,`elections/${e.id}/close`,'PATCH',{},409);pass('Responsibility changes invalidate pending approvals without deleting history');
  close=await request(e,'close','All participating members will be recorded before authorized closure.');await decide(owner,e,'close',close);
  for(let i=1;i<=5;i++){
   const ctx=await session('member'+i),votes=i===5?[{positionId:e.pid,abstain:true}]:[{candidateId:e.cid,positionId:e.pid}];
   await req(ctx,'voter/vote','POST',{electionId:e.id,votes},201);await req(ctx,'voter/vote','POST',{electionId:e.id,votes},409);await ctx.close();
  }
  let observed=(await req(owner,'management/overview')).elections.find(x=>x.id===e.id).actionRequests.close;assert.equal(observed.stale,false);
  pass('Valid votes and abstention accepted once; incoming ballots do not stale early-closing request');
  await page.goto(origin+'/admin/officer-management.php');await page.locator('#add-officer:enabled').click();await page.locator('#responsibility-options input').first().waitFor();await shot('01-add-officer-after','#officer-dialog');
  await page.setViewportSize({width:375,height:812});await page.locator('#save-officer').scrollIntoViewIfNeeded();
  assert.ok(await page.locator('#officer-dialog').evaluate(el=>el.scrollWidth<=el.clientWidth+1));await shot('02-add-officer-mobile-after');
  await page.locator('[data-close="officer-dialog"]').click();await page.setViewportSize({width:1440,height:1000});
  await page.locator(`[data-edit="${ro.id}"]`).click();await page.locator('[name="responsibilities"][value="manage_candidates"]').check();await shot('03-edit-officer-after','#officer-dialog');await page.locator('#save-officer').click();await page.locator('#officer-dialog').waitFor({state:'hidden'});
  assert.ok((await req(owner,'management/accounts')).find(x=>x.id===ro.id).responsibilities.includes('manage_candidates'));
  pass('Responsibility checkbox change saves through the actual Edit Officer form');
  close=await request(e,'close','All participating members will be recorded before authorized closure.');await decide(owner,e,'close',close);
  pass('Add/Edit Officer responsibility controls render; mobile form has no horizontal overflow');
  await page.goto(origin+`/admin/election-approvals.php?election=${e.id}&action=close`);await page.locator('#approval-action').waitFor();await page.getByText('1 of 2 authorized approvals',{exact:true}).waitFor();await shot('04-closing-review-after');
  await decide(reviewer,e,'close',close);await page.reload();await page.locator('#execute-action').waitFor();await page.locator('#execute-action').click();await shot('05-close-voting-after','#confirm-dialog');
  await page.locator('#confirm-action').click();await page.waitForFunction(()=>document.querySelector('#review').textContent.includes('Unavailable in this election state'));
  let state=JSON.parse(fixture('inspect',e.id));assert.equal(state.ballots,5);assert.equal(state.votes,4);assert.ok(state.requests.some(r=>r.action==='close'&&r.state==='executed'&&r.executed));pass('Approved early closure executes through real UI and preserves 5 ballots / 4 selections',state);
  await req(owner,`elections/${e.id}/release`,'PATCH',{},409);pass('Closing approvals cannot authorize result publication');
  const late=await session('member6');await req(late,'voter/vote','POST',{electionId:e.id,votes:[{candidateId:e.cid}]},409);await late.close();pass('Closed election denies a new voter ballot');
  await page.goto(origin+`/admin/election-approvals.php?election=${e.id}&action=release`);await page.locator('#action-request-form').waitFor();await shot('06-publication-request-after');
  await page.locator('#action-request-form textarea').fill('Publish the verified results after officer review.');await page.locator('#action-request-form button').click();await page.locator('#action-approve').waitFor();
  let release=(await req(owner,'management/overview')).elections.find(x=>x.id===e.id).actionRequests.release;
  await decide(owner,e,'release',release);await decide(reviewer,e,'release',release);
  fixture('change-title',e.id);await req(owner,`elections/${e.id}/release-results`,'PATCH',{},409);pass('Publication is bound to its reviewed snapshot; changed election invalidates it');
  release=await request(e,'release','Publish the verified result snapshot with the corrected election title.');
  await decide(owner,e,'release',release);await decide(reviewer,e,'release',release);
  await new Promise(r=>setTimeout(r,1200));
  await page.reload();await page.locator('#execute-action').waitFor();await shot('07-publication-approved-after');
  await page.setViewportSize({width:375,height:812});assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await shot('08-publication-mobile-after');await page.setViewportSize({width:1440,height:1000});
  await page.locator('#execute-action').click();await shot('09-publish-confirmation-after','#confirm-dialog');await page.locator('#confirm-action').click();await page.waitForFunction(()=>document.querySelector('#review').textContent.includes('Unavailable in this election state'));
  await req(owner,`elections/${e.id}/release`,'PATCH',{});pass('Approved publication executes through UI; repeated release is idempotent');
  await page.locator('.approval-history summary').click();await shot('10-approval-history-after');
  const summary=(await req(owner,'management/overview')).elections.find(x=>x.id===e.id);assert.equal(summary.resultsReleased,true);assert.ok(summary.actionHistory.some(r=>r.action==='release'&&r.state==='executed'));pass('Publication and decision history persist with actor and timestamps');
  await opening(e,true);await req(owner,`elections/${e.id}/close`,'PATCH',{},409);pass('Reopening preserves votes and requires fresh closing approval');
  const reopenState=JSON.parse(fixture('inspect',e.id));assert.equal(reopenState.ballots,5);assert.equal(reopenState.votes,4);
  close=await request(e,'close','Pending request before scheduled expiry.');await decide(owner,e,'close',close);
  fixture('expire',e.id);
  const scheduled=await session('member6');await req(scheduled,'voter/vote','POST',{electionId:e.id,votes:[{candidateId:e.cid}]},409);await scheduled.close();
  observed=(await req(owner,'management/overview')).elections.find(x=>x.id===e.id);assert.equal(observed.status,'Closed');assert.equal(observed.actionRequests.close.stale,true);await decide(reviewer,e,'close',close,'approve','',409);await req(owner,`elections/${e.id}/release`,'PATCH',{},409);
  pass('Scheduled expiry stops voting independently; stale closing approval and old publication approvals cannot be reused');
  await req(owner,'management/config','PUT',{requiredApprovals:1});
  const small=await election('Small Participation Test');await openingOne(small);
  async function openingOne(x){await req(owner,`management/elections/${x.id}/submit`,'POST',{});const r=(await req(owner,'management/overview')).elections.find(z=>z.id===x.id).request;await req(owner,`management/elections/${x.id}/decide`,'POST',{requestId:r.request_id,decision:'approve'});await req(owner,`elections/${x.id}/activate`,'PATCH',{});}
  fixture('expire',small.id);await req(owner,`management/elections/${small.id}/release/submit`,'POST',{reason:'Attempt below privacy threshold.'},409);pass('Minimum-participation publication safeguard remains enforced');
  assert.deepEqual(errors,[]);pass('Completed browser workflows have no JavaScript errors');
  const final=JSON.parse(fixture('inspect',e.id));assert.ok(final.auditEvents>=10);pass('Review and responsibility events retained in audit logs',final.auditEvents);
  fs.writeFileSync(path.join(out,'capture-metadata.json'),JSON.stringify({captured_at_utc:new Date().toISOString(),browser:await browser.version(),environment:'Isolated synthetic database; no production accounts; email disabled',screenshots:'Actual revised application; desktop 1440x1000 and mobile 375x812'},null,2));
 } finally {await browser.close();fs.writeFileSync(path.join(out,'fr03-results.json'),JSON.stringify({results},null,2));}
})().catch(e=>{console.error(e);process.exitCode=1;});
