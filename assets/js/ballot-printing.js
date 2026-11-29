(() => {
  'use strict';
  const ready=window.CoopVote?.guard('admin');
  let job = null, code = '', busy = false;
  const $ = id => document.getElementById(id);
  async function call(action, data) {
    const response = await fetch('../api/index.php?r=printing/' + action, {method:'POST', credentials:'same-origin', cache:'no-store', headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify(data)});
    const result = await response.json();
    if(!response.ok || !result.ok) throw new Error(result.error || 'The request could not be completed. Check status before trying again.');
    return result.data;
  }
  function syncControls() {
    const labels={QUEUED:'Not yet printed',AUTHORIZED:'Waiting for the printer',CLAIMED:'Printing in progress',OUTCOME_UNCERTAIN:'Printer inspection required',PRINTED:'Printed — normal printing disabled',DEPOSITED:'Deposited — normal printing disabled'};
    if(job){$('print-status').textContent=`Election ${job.electionId} · ${labels[job.status]||job.status} · Attempt ${job.attempt}`;}
    document.querySelectorAll('.printing-panel button,.printing-panel input,.printing-panel select').forEach(el=>{el.disabled=busy;});
    if($('authorize-print')){$('authorize-print').disabled=busy||!job||job.status!=='QUEUED';$('authorize-print').textContent=job&&['PRINTED','DEPOSITED'].includes(job.status)?'Printed — cannot reprint':'Print Ballot';}
    if($('deposit-print'))$('deposit-print').disabled=busy||!job||job.status!=='PRINTED';
  }
  function clearJob() {job=null;$('print-job').hidden=true;$('print-audit').textContent='';syncControls();}
  function showJob(value) {
    job = value; $('print-job').hidden = false;
    syncControls();
  }
  function event(id,type,fn){$(id)?.addEventListener(type,async e=>{e.preventDefault();if(busy)return;busy=true;syncControls();try{$('printing-message').textContent='';await fn(e);}catch(error){$('printing-message').textContent=error.message;}finally{busy=false;syncControls();}});}
  event('print-lookup','submit',async e=>{
    const lookupCode=e.target.elements.code.value;clearJob();code='';
    const value=await call('lookup',{code:lookupCode});code=lookupCode;showJob(value);e.target.reset();
  });
  event('refresh-print','click',async()=>{const current=code;clearJob();showJob(await call('lookup',{code:current}));});
  event('authorize-print','click',async()=>{showJob(await call('authorize',{jobId:job.jobId}));$('printing-message').textContent='Sent to the authenticated local print agent. Wait for confirmed output; do not retry an uncertain print.';});
  event('deposit-print','click',async()=>{if(confirm('Confirm: the voter privately verified the paper ballot and deposited it in the ballot box.'))showJob(await call('deposit',{jobId:job.jobId,witnessed:true}));});
  event('print-recovery','submit',async e=>{const f=e.target.elements;showJob(await call('recover',{jobId:job.jobId,accounting:f.accounting.value,evidenceRef:f.evidenceRef.value,printerIsolated:f.printerIsolated.checked,spoolCleared:f.spoolCleared.checked}));$('printing-message').textContent=job.status==='QUEUED'?'Two-officer recovery approved. A new printing attempt may now be authorized.':'First approval recorded. A different authorized officer must inspect and approve the same record.';});
  event('view-print-audit','click',async()=>{$('print-audit').textContent=JSON.stringify(await call('audit',{jobId:job.jobId}),null,2);});
  syncControls();
  ready?.then(user=>{
    if(!user)return;
    window.CoopVote.watch(async()=>{
      if(!job||busy||document.hidden||document.activeElement?.matches('input,select,textarea'))return;
      busy=true;syncControls();
      try{showJob(await call('lookup',{code}));}
      catch(error){clearJob();$('printing-message').textContent=error.message;}
      finally{busy=false;syncControls();}
    },5000);
  });
  $('menu-toggle')?.addEventListener('click',()=>{const open=!$('sidebar').classList.contains('open');$('sidebar').classList.toggle('open',open);$('menu-toggle').setAttribute('aria-expanded',String(open));$('sidebar-overlay').hidden=!open;});
  $('sidebar-overlay')?.addEventListener('click',()=>{$('sidebar').classList.remove('open');$('sidebar-overlay').hidden=true;});
  document.addEventListener('keydown',e=>{if(e.key==='Escape'){$('sidebar')?.classList.remove('open');if($('sidebar-overlay'))$('sidebar-overlay').hidden=true;$('menu-toggle')?.setAttribute('aria-expanded','false');}});
  $('logout')?.addEventListener('click',()=>window.CoopVote?.logout());
})();
