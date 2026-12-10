(async function () {
  'use strict';
  const $=id=>document.getElementById(id), api=(route,method='GET',body)=>CoopVote.api('management/'+route,{method,body});
  const user=await CoopVote.guard(document.body.dataset.managementRole);
  if(!user)return;
  const can=key=>user.responsibilities?.includes(key)===true;
  const isAdmin=user.role==='admin';let accounts=[], overview=null, selected=new URLSearchParams(location.search).get('election')||'', refreshId=0, mutation=false, confirmAction=null;
  $('logout').onclick=()=>CoopVote.logout();
  const tabs=isAdmin?[['officers','Officer Management'],['approvals','Election Approvals'],['themes','Theme & Text Size'],['branding','System Setup']]:[['themes','Theme & Text Size']];
  function closeMenu(){ $('sidebar').classList.remove('open');$('sidebar-overlay').hidden=true;$('menu-toggle').setAttribute('aria-expanded','false');$('sidebar').inert=window.matchMedia('(max-width:900px)').matches; }
  $('menu-toggle').onclick=()=>{const open=!$('sidebar').classList.contains('open');$('sidebar').classList.toggle('open',open);$('sidebar').inert=!open&&window.matchMedia('(max-width:900px)').matches;$('sidebar-overlay').hidden=!open;$('menu-toggle').setAttribute('aria-expanded',String(open));if(open)$('sidebar').querySelector('a')?.focus({preventScroll:true});};
  $('sidebar-overlay').onclick=closeMenu;
  document.addEventListener('keydown',e=>{if(e.key==='Escape'&&$('sidebar').classList.contains('open')){closeMenu();$('menu-toggle').focus();}});
  window.matchMedia('(max-width:900px)').addEventListener('change',closeMenu);closeMenu();
  function toast(message){$('toast').textContent=message;CoopVote.presentToast($('toast'),4500,()=>{$('toast').hidden=true;});}
  function error(message){$('page-error').textContent=message;$('page-error').hidden=!message;}
  function active(){return document.body.dataset.managementPage;}
  async function route(){
    const tab=active();$('heading').textContent=tabs.find(t=>t[0]===tab)[1];document.title='CoopVote '+$('heading').textContent;
    ['themes','officers','approvals','branding'].forEach(id=>$(id).hidden=id!==tab);
    $('section-label').textContent=['themes','branding'].includes(tab)?'Settings':'Management';
    CoopVoteAppearance.navigation(user);closeMenu();
    await refresh();
  }
  const renderedData=new Map();
  let pendingReads=0;
  function deferBackgroundRefresh(tab){
    if(mutation||document.hidden||document.querySelector('dialog[open]')
        ||document.activeElement?.matches('input,textarea,select,[contenteditable="true"]'))return true;
    if(tab==='branding')return imageLoading||brandingHasChanges()||candidateDisplayHasChanges();
    if(tab==='approvals')return (overview&&Number($('threshold').value)!==Number(overview.requiredApprovals))
      ||!!$('request-form')?.elements.proposedEnd?.value||!!$('action-request-form')?.elements.reason?.value;
    return false;
  }
  async function refresh({background=false}={}){
    const tab=active();
    if(background&&(pendingReads||deferBackgroundRefresh(tab)))return false;
    const revision=++refreshId;
    pendingReads++;
    if(!background)error('');
    try {
      const data=tab==='themes'?{theme:CoopVoteAppearance.current()}
        :tab==='branding'?await Promise.all([CoopVote.api('branding'),CoopVote.api('candidates/display-settings')]).then(([identity,display])=>({identity,display})):await api({officers:'accounts',approvals:'overview'}[tab]);
      // Editing can begin while a slow request is in flight.
      if(revision!==refreshId||tab!==active()||(background&&deferBackgroundRefresh(tab)))return false;
      const serialized=JSON.stringify(data);
      if(!background||renderedData.get(tab)!==serialized){
        const scrollers=background?[document.scrollingElement,...document.querySelectorAll('main,.table-wrap')].filter(Boolean).map(el=>[el,el.scrollTop,el.scrollLeft]):[];
        if(tab==='themes'){renderThemes(data.theme);}
        else if(tab==='officers'){accounts=data;renderAccounts();}
        else if(tab==='branding'){if(!brandingHasChanges())loadBranding(data.identity);if(!candidateDisplayHasChanges())loadCandidateDisplay(data.display);window.CoopVoteBranding?.apply(data.identity);}
        else{overview=data;renderApprovals();}
        scrollers.forEach(([el,top,left])=>{el.scrollTop=top;el.scrollLeft=left;});
        renderedData.set(tab,serialized);
      }
      error('');
      return true;
    }catch(e){
      if(revision===refreshId)error(e.message);
      if(background)throw e; // Let the shared scheduler back off and retry.
      return false;
    }finally{pendingReads--;}
  }
  // Preserve button contents (including theme previews) through errors and retries.
  function busyControls(busy){
    document.querySelectorAll('main button, main input, main select, main textarea, dialog button, dialog input, dialog textarea').forEach(control=>{
      if(busy){control.dataset.wasDisabled=String(control.disabled);control.disabled=true;}
      else if(control.dataset.wasDisabled!==undefined){control.disabled=control.dataset.wasDisabled==='true';delete control.dataset.wasDisabled;}
    });
  }
  async function run(button,work,after,message){
    if(mutation||!button)return;mutation=true;busyControls(true);button.setAttribute('aria-busy','true');
    const target=button.closest('form')?.querySelector('.form-error');if(target)target.textContent='';
    // Ignore any read that began before this write, so it cannot redraw stale controls.
    refreshId++;
    try{const result=await work();if(after)after(result);if(message)toast(message);await refresh();}
    catch(e){const form=button.closest('form'), target=form?.querySelector('.form-error');if(target)target.textContent=e.message;else toast(e.message);}
    finally{mutation=false;busyControls(false);button.removeAttribute('aria-busy');syncPasswordButton();syncRequirementButton();syncBrandingButton();syncCandidateDisplayButton();}
  }
  document.addEventListener('click',e=>{if(mutation&&e.target.closest('.sidebar a')){e.preventDefault();toast('Wait for the current action to finish.');}},true);
  const previews={navy:['#0b1931','#162a52','#c9a84c'],light:['#f2f5fa','#d6e1f0','#735615'],forest:['#102820','#20483a','#c8c879'],ocean:['#102b38','#1d4b5d','#84d2de'],plum:['#291f35','#493856','#d5b1cd'],slate:['#242b34','#394652','#b7c9df']};
  function renderThemes(current){
    $('theme-grid').innerHTML=Object.entries(previews).map(([key,p])=>`<button type="button" class="theme-choice" data-theme="${key}" aria-pressed="${key===current}"><span class="theme-preview" aria-hidden="true" style="--preview-bg:${p[0]};--preview-card:${p[1]};--preview-accent:${p[2]}"><span class="preview-nav"><i></i><i></i><i></i><i></i></span><span class="preview-content"><span class="preview-heading"></span><span class="preview-metrics"><i></i><i></i><i></i></span><span class="preview-table"><i></i><i></i><i></i></span></span></span><span class="theme-caption"><strong>${key[0].toUpperCase()+key.slice(1)}</strong><span class="theme-state">${key===current?'Selected':'Choose'}</span></span></button>`).join('');
    $('theme-grid').querySelectorAll('button').forEach(b=>{
      if(b.dataset.theme==='navy'){
        b.querySelector('strong').textContent='Default (Navy)';
      }
      b.onclick=()=>chooseTheme(b,current);
    });
  }
  function chooseTheme(button,current){
    const theme=button.dataset.theme;
    if(mutation||theme===current)return;
    const saved=CoopVoteAppearance.remember(theme);
    renderThemes(CoopVoteAppearance.current());
    toast(saved?'Theme saved for this browser.':'Theme applied for this page. Browser storage is unavailable.');
  }
  window.addEventListener('storage',event=>{
    if((event.key==='cv.theme.device'||event.key===null)&&active()==='themes')renderThemes(CoopVoteAppearance.current());
  });
  const responsibilityGroups = [
    ['Overview & reports', ['view_dashboard','view_monitor','view_results','view_reports']],
    ['Voters & candidates', ['manage_voters','manage_candidates']],
    ['Election setup & approvals', ['manage_elections','approve_open','approve_close','approve_release']],
    ['Administration', ['manage_officers','manage_security','manage_settings']]
  ];
  const responsibilityTitles = {
    view_dashboard:'Dashboard',view_monitor:'Vote monitoring',view_results:'Election results',view_reports:'Reports',
    manage_voters:'Voter records',manage_candidates:'Candidate records',manage_elections:'Election setup',
    approve_open:'Open elections',approve_close:'Close voting',approve_release:'Publish results',
    manage_officers:'Officer accounts',manage_security:'Security & backups',manage_settings:'System setup'
  };
  function groupedResponsibilities(keys) {
    const groups=responsibilityGroups.map(([title,ordered])=>({title,keys:ordered.filter(key=>keys.includes(key))})).filter(group=>group.keys.length);
    const known=new Set(responsibilityGroups.flatMap(([,ordered])=>ordered));
    const remaining=keys.filter(key=>!known.has(key));
    if(remaining.length)groups.push({title:'Other responsibilities',keys:remaining});
    return groups;
  }
  function responsibilitySummary(account) {
    return `<button type="button" class="responsibility-view-button" data-responsibilities="${Number(account.id)}" aria-haspopup="dialog" aria-controls="responsibility-dialog" aria-label="View responsibilities for ${esc(account.name)}"><span class="responsibility-total">${account.responsibilities.length}</span><span>Responsibilities</span><span aria-hidden="true">↗</span></button>`;
  }
  function showResponsibilities(account) {
    if(mutation||!account)return;
    $('responsibility-account-name').textContent=account.name;
    $('responsibility-view-count').textContent=`${account.responsibilities.length} assigned`;
    $('responsibility-view-content').innerHTML=account.responsibilities.length?groupedResponsibilities(account.responsibilities).map(group=>`<section class="responsibility-view-group"><h3>${esc(group.title)}</h3><ul>${group.keys.map(key=>`<li>${esc(user.responsibilityLabels?.[key]||responsibilityTitles[key]||key)}</li>`).join('')}</ul></section>`).join(''):'<p class="hint">No module responsibilities assigned.</p>';
    $('responsibility-dialog').showModal();
  }
  function updateResponsibilityCount() {
    const total=$('responsibility-options').querySelectorAll('input[name="responsibilities"]').length;
    const selected=$('responsibility-options').querySelectorAll('input[name="responsibilities"]:checked').length;
    $('responsibility-count').textContent=`${selected} of ${total} selected`;
  }
  function renderResponsibilities(selected) {
    const labels=user.responsibilityLabels||{};
    $('responsibility-options').innerHTML=groupedResponsibilities(Object.keys(labels)).map((group,index)=>`<section class="responsibility-group" aria-labelledby="responsibility-group-${index}"><h3 id="responsibility-group-${index}">${esc(group.title)}</h3><div class="responsibility-grid">${group.keys.map(key=>`<label class="responsibility-option"><input type="checkbox" name="responsibilities" value="${esc(key)}" ${selected.includes(key)?'checked':''}><span class="responsibility-copy"><strong>${esc(responsibilityTitles[key]||labels[key])}</strong><span class="responsibility-description">${esc(labels[key])}</span></span></label>`).join('')}</div></section>`).join('');
    updateResponsibilityCount();
  }
  $('responsibility-options').addEventListener('change',updateResponsibilityCount);
  function renderAccounts(){
    const query=$('officer-search').value.trim().toLocaleLowerCase(),status=$('officer-status').value;
    const visible=accounts.filter(a=>(!status||a.status===status)&&(!query||[a.name,a.username,a.email].join(' ').toLocaleLowerCase().includes(query)));
    $('officer-count').textContent=visible.length+' of '+accounts.length+' accounts';
    $('accounts').innerHTML=visible.map(a=>`<tr><td>${esc(a.name)}${a.id===user.id?' (you)':''}${responsibilitySummary(a)}</td><td>${esc(a.username)}</td><td>${esc(a.email)}<div class="officer-verification-note">${a.verification==='verified'?'Email verified':a.verification==='pending'?'Pending verification':'Existing account — verification rollout pending'}${a.pendingEmail && a.purpose==='email_change'?`<br>Pending new email: ${esc(a.pendingEmail)}`:''}${a.canResend && a.deliveryStatus==='failed'?'<br>Email delivery failed. Use Resend Verification.':''}</div>${a.canResend?`<button type="button" class="verification-action" data-resend="${a.id}">Resend Verification</button>`:''}${a.canCancelEmailChange?`<button type="button" class="verification-action" data-cancel-email="${a.id}">Cancel Email Change</button>`:''}</td><td><span class="status ${a.status==='active'?'good':''}">${esc(a.status)}</span></td><td><div class="row-actions officer-actions"><button type="button" class="officer-action" data-edit="${a.id}">Edit</button>${a.id!==user.id && (a.status==='active'||a.status==='pending_verification'||a.canActivate)?`<button type="button" class="officer-action ${a.status==='active'?'danger-outline':''}" data-status="${a.id}">${a.status==='active'||a.status==='pending_verification'?'Deactivate':'Activate'}</button>`:''}</div></td></tr>`).join('')||'<tr><td colspan="5" class="empty-cell">No officers match your filters.</td></tr>';
    $('accounts').querySelectorAll('.status').forEach(b=>{const active=b.classList.contains('good');b.className='badge '+(active?'badge-green':'badge-muted');b.textContent=active?'Active':b.textContent==='pending_verification'?'Pending Verification':'Deactivated';});
    $('accounts').querySelectorAll('[data-responsibilities]').forEach(b=>b.onclick=()=>showResponsibilities(accounts.find(a=>a.id===Number(b.dataset.responsibilities))));
    $('accounts').querySelectorAll('[data-edit]').forEach(b=>{
      b.className='icon-btn edit';b.title='Edit officer';b.setAttribute('aria-label','Edit officer');
      b.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L9 17l-4 1 1-4Z"/></svg>';
      b.onclick=()=>openOfficer(accounts.find(a=>a.id===Number(b.dataset.edit)));
    });
    $('accounts').querySelectorAll('tr').forEach(row=>row.querySelectorAll('td').forEach((cell,i)=>{if(cell.colSpan===1)cell.dataset.label=['Name','Username','Email','Status','Actions'][i];}));
    $('accounts').querySelectorAll('[data-resend]').forEach(b=>b.onclick=()=>run(b,()=>api('accounts/'+b.dataset.resend+'/resend-verification','POST',{}),data=>toast(data.message)));
    $('accounts').querySelectorAll('[data-cancel-email]').forEach(b=>b.onclick=()=>ask('Cancel Email Change','Keep the current email and invalidate the pending verification link?',false,()=>api('accounts/'+b.dataset.cancelEmail+'/cancel-email-change','POST',{}),'Pending email change cancelled.'));
    $('accounts').querySelectorAll('[data-status]').forEach(b=>{
      const a=accounts.find(a=>a.id===Number(b.dataset.status)),status=(a.status==='active'||a.status==='pending_verification')?'deactivated':'active',label=status==='active'?'Activate':'Deactivate';
      b.className='icon-btn '+(status==='active'?'activate':'deactivate');b.title=label+' officer';b.setAttribute('aria-label',label+' '+a.name);
      b.innerHTML='<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v10M6.3 5.7a9 9 0 1 0 11.4 0"/></svg>';
      b.onclick=()=>ask(label+' Officer',`${label} ${a.name}'s Administrator account?`,false,()=>api('accounts/'+a.id,'POST',{status}),status==='active'?'Officer activated.':'Officer deactivated.',status!=='active');
    });
  }
  function openOfficer(a){if(mutation)return;const f=$('officer-form');f.reset();f.querySelector('.form-error').textContent='';f.elements.id.value=a?.id||'';f.elements.name.value=a?.name||'';f.elements.username.value=a?.username||'';f.elements.username.disabled=!!a;f.elements.email.value=a?.email||'';$('officer-title').textContent=a?'Edit Officer':'Add Officer';$('save-officer').textContent=a?'Save Changes':'Create Officer';renderResponsibilities(a?.responsibilities||[]);$('officer-dialog').showModal();}
  $('add-officer').onclick=()=>openOfficer();
  $('officer-search').addEventListener('input',renderAccounts);
  $('officer-status').onchange=renderAccounts;
  $('officer-form').elements.name.addEventListener('input',e=>{e.target.value=e.target.value.replace(/[^\p{L}\p{M} .'’\-]/gu,'');});
  $('officer-form').onsubmit=e=>{
    e.preventDefault();const f=e.currentTarget,id=f.elements.id.value;f.querySelector('.form-error').textContent='';
    const body={name:f.elements.name.value.trim(),username:f.elements.username.value.trim(),email:f.elements.email.value.trim(),responsibilities:[...f.querySelectorAll('[name=responsibilities]:checked')].map(el=>el.value)};
    if(!body.name||!body.email||(!id&&!body.username)){f.querySelector('.form-error').textContent='Complete all required fields.';return;}
    run(e.submitter,()=>api('accounts'+(id?'/'+id:''),id?'PUT':'POST',body),data=>{
      $('officer-dialog').close();toast(data.message);
    });
  };
  document.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>{if(!mutation)$(b.dataset.close).close();});
  document.querySelectorAll('dialog').forEach(d=>d.addEventListener('cancel',e=>{if(mutation)e.preventDefault();}));
  function ask(title,message,reason,work,success,danger=false){
    if(mutation)return;$('confirm-form').reset();$('confirm-form').querySelector('.form-error').textContent='';
    $('confirm-title').textContent=title;$('confirm-message').textContent=message;$('reason-label').hidden=!reason;$('confirm-form').elements.note.required=reason;
    $('confirm-action').textContent=title;$('confirm-action').className=danger?'danger-outline':'primary';
    confirmAction={work,success};$('confirm-dialog').showModal();
  }
  $('confirm-dialog').addEventListener('close',()=>{confirmAction=null;});
  $('confirm-form').onsubmit=e=>{e.preventDefault();const note=e.currentTarget.elements.note.value.trim();if(e.currentTarget.elements.note.required&&!note){e.currentTarget.querySelector('.form-error').textContent='Enter a reason for rejection.';return;}const action=confirmAction;if(action)run(e.submitter,()=>action.work(note),()=>$('confirm-dialog').close(),action.success);};
  function setPasswordVisibility(button,visible){
    const input=$(button.dataset.passwordTarget);
    input.type=visible?'text':'password';
    button.setAttribute('aria-label',(visible?'Hide ':'Show ')+button.dataset.passwordLabel);
    button.setAttribute('aria-pressed',String(visible));
    button.querySelector('.password-eye-slash').toggleAttribute('hidden',!visible);
  }
  function hidePasswords(){ $('password-form').querySelectorAll('.password-visibility').forEach(button=>setPasswordVisibility(button,false)); }
  $('password-form').querySelectorAll('.password-visibility').forEach(button=>{
    button.onclick=()=>{if(!mutation)setPasswordVisibility(button,$(button.dataset.passwordTarget).type==='password');};
  });
  $('password-form').addEventListener('reset',hidePasswords);
  function passwordIssue(){
    const f=$('password-form'), password=f.elements.newPassword.value;
    if(!f.elements.currentPassword.value.trim())return 'Enter your current password.';
    const strength=[/\p{Lu}/u,/\p{Ll}/u,/\p{N}/u,/[\p{P}\p{S}]/u].filter(r=>r.test(password)).length;
    if([...password].length<8||new TextEncoder().encode(password).length>72||strength<3)return 'Use 8 or more characters and at least 3 character types.';
    return password===f.elements.confirmPassword.value?'':'New passwords do not match.';
  }
  function updatePasswordStrength(){
    const password=$('password-form').elements.newPassword.value;
    const types=[/\p{Lu}/u,/\p{Ll}/u,/\p{N}/u,/[\p{P}\p{S}]/u].filter(r=>r.test(password)).length;
    const valid=[...password].length>=8&&new TextEncoder().encode(password).length<=72&&types>=3;
    const strong=valid&&[...password].length>=12&&types===4;
    const score=!password?0:valid?(strong?4:3):1;
    const label=!password?'Enter a password':new TextEncoder().encode(password).length>72?'Too long — maximum 72 bytes':valid?(strong?'Strong password':'Good password'):'Weak — use 8+ characters and 3 character types';
    const meter=$('password-meter');meter.setAttribute('aria-valuenow',String(score));meter.setAttribute('aria-valuetext',label);
    meter.parentElement.dataset.level=!password?'empty':valid?'good':'weak';
    $('password-strength-fill').style.width=(score*25)+'%';$('password-strength-text').textContent=label;
  }
  function syncPasswordButton(){ $('save-password').disabled=mutation||!!passwordIssue();updatePasswordStrength(); }
  $('password-form').addEventListener('input',()=>{const f=$('password-form');f.querySelector('.form-error').textContent=f.elements.currentPassword.value&&f.elements.newPassword.value&&f.elements.confirmPassword.value?passwordIssue():'';syncPasswordButton();});
  $('cancel-password').onclick=()=>{if(mutation)return;$('password-form').reset();$('password-form').querySelector('.form-error').textContent='';syncPasswordButton();};
  $('password-form').onsubmit=e=>{e.preventDefault();const f=e.currentTarget,issue=passwordIssue();if(issue){f.querySelector('.form-error').textContent=issue;return;}const body={currentPassword:f.elements.currentPassword.value,newPassword:f.elements.newPassword.value};run(e.submitter,()=>CoopVote.api('voter/change-password',{method:'POST',body}),()=>f.reset(),'Password updated.');};
  function syncRequirementButton(){ $('save-requirement').disabled=mutation||!overview||Number($('threshold').value)===Number(overview.requiredApprovals)||!can('manage_officers'); }
  $('threshold').onchange=syncRequirementButton;
  function renderApprovals(){
    $('threshold').innerHTML=Array.from({length:Math.max(overview.requiredApprovals,Math.min(...Object.values(overview.eligibleOfficers)))},(_,i)=>`<option value="${i+1}">${i+1}</option>`).join('');$('threshold').value=overview.requiredApprovals;$('admin-count').textContent=`Authorized active officers — Opening: ${overview.eligibleOfficers.open}; Early closing: ${overview.eligibleOfficers.close}; Publication: ${overview.eligibleOfficers.release}.`;$('threshold').disabled=!can('manage_officers');
    syncRequirementButton();
    const elections=overview.elections;if(!elections.some(e=>String(e.id)===selected))selected=String(elections.find(e=>['Draft','Closed'].includes(e.status))?.id||elections[0]?.id||'');
    $('election-select').innerHTML=elections.map(e=>`<option value="${e.id}">${esc(e.title)} — ${esc(e.status)}</option>`).join('');$('election-select').value=selected;renderReview();
  }
  $('approval-config').onsubmit=e=>{e.preventDefault();if(!overview||Number($('threshold').value)===Number(overview.requiredApprovals))return;run(e.submitter,()=>api('config','PUT',{requiredApprovals:Number($('threshold').value)}),null,'Approval requirement saved.');};
  $('election-select').onchange=e=>{selected=e.target.value;renderReview();};
  $('approval-action').value=['open','close','release'].includes(new URLSearchParams(location.search).get('action'))?new URLSearchParams(location.search).get('action'):'open';
  $('approval-action').onchange=renderReview;
  function renderReview(){
    const e=overview.elections.find(e=>String(e.id)===selected);if(!e){$('review').textContent='No elections available.';return;}
    renderActionHistory(e);
    if($('approval-action').value!=='open'){renderActionReview(e,$('approval-action').value);return;}
    const r=e.request, eligible=['Draft','Upcoming','Closed'].includes(e.status), reviewed=r?.decisions.some(d=>Number(d.admin_id)===user.id), ready=r&&!r.stale&&!r.rejections&&r.approvals>=Number(r.required_approvals), resubmit=!r||r.stale||r.rejections;
    const status=!eligible?e.status:!r?'Not submitted':r.stale?'Election changed':r.rejections?'Rejected':ready?(e.openingConflict?'Approved — waiting for voting slot':'Approved to open'):'Awaiting approvals';
    $('review').innerHTML=`<div class="review-summary"><div class="section-heading"><h2>${esc(e.title)}</h2><span class="status ${ready?'good':r?.rejections?'bad':'warning'}">${esc(status)}</span></div><div class="review-dates"><span>Starts: ${esc(e.start)}</span><span>Ends: ${esc(e.end)}</span></div>
    ${e.openingConflict?`<p class="hint" role="status">${esc(e.openingConflict)}</p>`:''}
    <p>Positions: ${e.positions.map(p=>esc(p.position_name)).join(', ')||'None'}</p><div class="review-candidates">${e.candidates.map(c=>`<article class="review-candidate"><strong>${esc(c.name)}</strong><p>${esc(c.position)}${c.active?'':' · Withdrawn'}</p><p class="hint">${esc(c.platform||'')}</p></article>`).join('')||'<p>No candidates added.</p>'}</div>
    ${r?`<div><strong>${r.approvals} of ${r.required_approvals} approvals</strong><progress max="${r.required_approvals}" value="${Math.min(r.approvals,r.required_approvals)}" aria-label="Admin approvals"></progress></div>${r.proposed_end?`<p>Proposed reopening deadline: ${esc(r.proposed_end)}</p>`:''}<ul class="decision-list">${r.decisions.map(d=>`<li><strong>${esc(d.name)} — ${d.decision==='approve'?'Approved':'Rejected'}</strong><p class="hint">${esc(d.decided_at)}</p>${d.note?`<p>${esc(d.note)}</p>`:''}</li>`).join('')}</ul>`:''}
    ${!can('approve_open')?'<p class="hint">You may view this review. Opening approval is not assigned to your account.</p>':''}
    ${r?.stale?'<p>The election changed or its deadline passed. Submit it again for review.</p>':''}
    ${eligible&&resubmit&&can('approve_open')?`<form id="request-form" class="request-form">${e.status==='Closed'?'<label>New closing date and time<input name="proposedEnd" type="datetime-local" required><span class="hint">Philippine time (UTC+8). Choose a future deadline on a date after the election start date.</span></label>':''}<p class="form-error" role="alert"></p><div class="form-actions single-action"><button type="submit" class="primary">${r?'Resubmit for Approval':'Submit for Approval'}</button></div></form>`:''}
    ${eligible&&r&&!resubmit&&can('approve_open')?`<div class="review-actions"><div class="toolbar-actions">${!reviewed?`<button type="button" class="${ready?'':'primary'}" id="approve">Approve</button><button type="button" class="danger-outline" id="reject">Reject</button>`:'<span class="hint">Your decision is recorded.</span>'}</div>${ready?`<button type="button" class="primary" id="open-election">${e.status==='Closed'?'Reopen Election':'Open Election'}</button>`:''}</div>`:''}</div>`;
    if($('request-form')) {
      const form=$('request-form'),end=form.elements.proposedEnd;
      if(end) {
        const update=()=>{
          const valid=CoopVoteSchedule.validateEnd(end,e.start);
          form.querySelector('.form-error').textContent=end.value&&!valid?end.validationMessage:'';
          end.setAttribute('aria-invalid',String(!!end.value&&!valid));
          return valid;
        };
        ['input','change','focus'].forEach(type=>end.addEventListener(type,update));
        update();
      }
      form.onsubmit=event=>{
        event.preventDefault();
        if(end && !CoopVoteSchedule.validateEnd(end,e.start)){end.reportValidity();return;}
        const body=end?{proposedEnd:end.value}:{};
        run(event.submitter,()=>api('elections/'+e.id+'/submit','POST',body),null,'Election submitted for approval.');
      };
    }
    if($('approve'))$('approve').onclick=()=>ask('Approve Election',`Approve ${e.title} for opening?`,false,()=>api('elections/'+e.id+'/decide','POST',{requestId:r.request_id,decision:'approve'}),'Election approved.');
    if($('reject'))$('reject').onclick=()=>ask('Reject Election',`Explain what needs to change in ${e.title}.`,true,note=>api('elections/'+e.id+'/decide','POST',{requestId:r.request_id,decision:'reject',note}),'Election rejected.',true);
    if($('open-election')) { $('open-election').disabled=!!e.openingConflict; $('open-election').title=e.openingConflict||''; }
    if($('open-election'))$('open-election').onclick=()=>ask(e.status==='Closed'?'Reopen Election':'Open Election',`Open ${e.title} for voting now?`,false,()=>CoopVote.api('elections/'+e.id+'/'+(e.status==='Closed'?'reopen':'activate'),{method:'PATCH',body:e.status==='Closed'?{endDate:r.proposed_end.replace(' ','T').slice(0,16)}:{}}),'Election is open for voting.');
  }
  function renderActionHistory(e){
    $('action-history').innerHTML=e.actionHistory?.length?e.actionHistory.map(r=>`<article class="action-history-entry"><strong>${r.action==='close'?'Early closing':'Results publication'} — ${esc(r.state)}</strong><p>Requested by ${esc(r.requester)} · ${esc(r.created_at)}</p><p>${esc(r.reason)}</p>${r.executed_at?`<p>Executed: ${esc(r.executed_at)}</p>`:''}<ul>${r.decisions.map(d=>`<li>${esc(d.name)}: ${esc(d.decision)} · ${esc(d.decided_at)}${d.note?' — '+esc(d.note):''}</li>`).join('')}</ul></article>`).join(''):'<p class="hint">No completed or superseded requests yet.</p>';
  }
  function renderActionReview(e,action){
    const label=action==='close'?'Early closing':'Results publication',allowed=can('approve_'+action),r=e.actionRequests[action];
    const eligible=action==='close'?e.status==='Active':e.status==='Closed'&&!e.resultsReleased;
    const ready=r&&!r.stale&&!r.rejections&&r.approvals>=Number(r.required_approvals),resubmit=!r||r.stale||r.rejections;
    const decided=r?.decisions.some(d=>Number(d.admin_id)===user.id);
    const status=!eligible?'Unavailable in this election state':!r?'Not submitted':r.stale?'Outdated request':r.rejections?'Rejected':ready?'Approved — ready to execute':'Awaiting approvals';
    $('review').innerHTML=`<div class="review-summary"><div class="section-heading"><h2>${esc(e.title)}</h2><span class="status ${ready?'good':'warning'}">${esc(status)}</span></div><h3>${label}</h3><p class="hint">${action==='close'?'Early closing ends voting before its scheduled deadline. Scheduled expiry remains automatic.':'Publication makes the approved results available to members after closure and integrity checks.'}</p>
    ${r?`<p>Requested by <strong>${esc(r.requester)}</strong> · ${esc(r.created_at)}</p><p><strong>Reason:</strong> ${esc(r.reason)}</p><p><strong>${r.approvals} of ${r.required_approvals} authorized approvals</strong></p><progress max="${r.required_approvals}" value="${Math.min(r.approvals,r.required_approvals)}" aria-label="Action approvals"></progress><ul class="decision-list">${r.decisions.map(d=>`<li><strong>${esc(d.name)} — ${d.decision==='approve'?'Approved':'Rejected'}</strong><p>${esc(d.decided_at)}${!d.eligible?' · No longer authorized':''}</p>${d.note?`<p>${esc(d.note)}</p>`:''}</li>`).join('')}</ul>`:''}
    ${!allowed?'<p class="hint">This approval responsibility is not assigned to your account.</p>':''}
    ${eligible&&allowed&&resubmit?`<form id="action-request-form"><label>Reason for ${action==='close'?'early closing':'publication'}<textarea name="reason" rows="3" maxlength="1000" required></textarea></label><p class="form-error" role="alert"></p><button class="primary" type="submit">${r?'Resubmit':'Request'} ${action==='close'?'Closing':'Publication'} Approval</button></form>`:''}
    ${eligible&&allowed&&r&&!resubmit?`<div class="review-actions">${!decided?'<div class="toolbar-actions"><button type="button" class="primary" id="action-approve">Approve</button><button type="button" class="danger-outline" id="action-reject">Reject</button></div>':'<p class="hint">Your decision is recorded.</p>'}${ready?`<button type="button" class="primary" id="execute-action">${action==='close'?'Close Voting Now':'Publish Results'}</button>`:''}</div>`:''}</div>`;
    const route='elections/'+e.id+'/'+action;
    if($('action-request-form'))$('action-request-form').onsubmit=event=>{event.preventDefault();const reason=event.currentTarget.elements.reason.value.trim();run(event.submitter,()=>api(route+'/submit','POST',{reason}),null,'Approval request submitted.');};
    if($('action-approve'))$('action-approve').onclick=()=>ask('Approve '+label,`Approve ${label.toLowerCase()} for ${e.title}?`,false,()=>api(route+'/decide','POST',{requestId:r.request_id,decision:'approve'}),'Approval recorded.');
    if($('action-reject'))$('action-reject').onclick=()=>ask('Reject '+label,'Explain why this request should not proceed.',true,note=>api(route+'/decide','POST',{requestId:r.request_id,decision:'reject',note}),'Rejection recorded.',true);
    if($('execute-action'))$('execute-action').onclick=()=>ask(action==='close'?'Close Voting Now':'Publish Results',`Execute the approved ${label.toLowerCase()} for ${e.title}?`,false,()=>CoopVote.api('elections/'+e.id+'/'+action,{method:'PATCH'}),action==='close'?'Voting closed.':'Results published.',action==='close');
  }
  let savedCandidateDisplay=null;
  function candidateDisplayHasChanges(){return savedCandidateDisplay!==null&&$('show-year-section').checked!==savedCandidateDisplay;}
  function syncCandidateDisplayButton(){
    $('show-year-section').disabled=mutation||savedCandidateDisplay===null;
    $('candidate-display-save').disabled=mutation||!candidateDisplayHasChanges();
  }
  function loadCandidateDisplay(data){
    savedCandidateDisplay=data.showYearSection===true;
    $('show-year-section').checked=savedCandidateDisplay;
    syncCandidateDisplayButton();
  }
  $('show-year-section').onchange=syncCandidateDisplayButton;
  $('candidate-display-form').onsubmit=e=>{
    e.preventDefault();if(mutation||!candidateDisplayHasChanges())return;
    run(e.submitter,()=>CoopVote.api('candidates/display-settings',{method:'PUT',body:{showYearSection:$('show-year-section').checked}}),loadCandidateDisplay,'Candidate display settings saved.');
  };
  let brandingLogo=null, savedBranding=null, imageRevision=0, imageLoading=false;
  function loadBranding(data){
    savedBranding={text:data.text.trim(),coopName:(data.coopName||'Santiago City Multi-Purpose Cooperative').trim(),logo:data.logo||null};
    imageRevision++;imageLoading=false;brandingLogo=savedBranding.logo;
    $('branding-text').value=savedBranding.text;$('branding-coop-name').value=savedBranding.coopName;$('branding-file').value='';
    previewBranding();
  }
  function brandingHasChanges(){
    return !!savedBranding && ($('branding-text').value.trim()!==savedBranding.text || $('branding-coop-name').value.trim()!==savedBranding.coopName || brandingLogo!==savedBranding.logo);
  }
  function syncBrandingButton(){
    $('branding-save').disabled=mutation||imageLoading||!$('branding-text').value.trim()||!$('branding-coop-name').value.trim()||!brandingHasChanges();
  }
  function previewBranding(){
    $('branding-preview-text').textContent=$('branding-text').value.trim()||'Logo text';
    $('branding-preview-coop').textContent=$('branding-coop-name').value.trim()||'Cooperative name';
    $('branding-preview-default').toggleAttribute('hidden',!!brandingLogo);
    const img=$('branding-preview-image');img.hidden=!brandingLogo;
    if(brandingLogo)img.src=brandingLogo;else img.removeAttribute('src');
    syncBrandingButton();
  }
  $('branding-text').oninput=previewBranding;
  $('branding-coop-name').oninput=previewBranding;
  function resetBranding(){
    if(mutation)return;
    imageRevision++;imageLoading=false;
    return run($('branding-remove'),()=>CoopVote.api('branding',{method:'PUT',body:{text:'CoopVote',coopName:'Santiago City Multi-Purpose Cooperative',logo:null}}),data=>{
      loadBranding(data);window.CoopVoteBranding?.apply(data);
    },'Default branding restored.');
  }
  $('branding-remove').onclick=resetBranding;
  $('branding-file').onchange=async e=>{
    const file=e.target.files[0],revision=++imageRevision;if(!file)return;
    const error=$('branding-form').querySelector('.form-error');error.textContent='';
    imageLoading=true;previewBranding();
    try{
      if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>5*1024*1024)throw Error('Choose a PNG, JPEG or WebP image under 5 MB.');
      const bitmap=await createImageBitmap(file);
      const scale=Math.min(1,256/Math.max(bitmap.width,bitmap.height));
      const canvas=document.createElement('canvas');canvas.width=Math.max(1,Math.round(bitmap.width*scale));canvas.height=Math.max(1,Math.round(bitmap.height*scale));
      canvas.getContext('2d').drawImage(bitmap,0,0,canvas.width,canvas.height);bitmap.close();
      const logo=canvas.toDataURL('image/webp',.8);
      if(logo.length>60000)throw Error('Choose a simpler logo image.');
      if(revision===imageRevision)brandingLogo=logo;
    }catch(err){if(revision===imageRevision){error.textContent=err.message;e.target.value='';}}
    finally{if(revision===imageRevision){imageLoading=false;previewBranding();}}
  };
  $('branding-form').onsubmit=e=>{
    e.preventDefault();if(mutation||imageLoading||!brandingHasChanges())return;
    const text=$('branding-text').value.trim(),coopName=$('branding-coop-name').value.trim();if(!text||!coopName)return;
    run(e.submitter,()=>CoopVote.api('branding',{method:'PUT',body:{text,logo:brandingLogo,coopName}}),data=>{loadBranding(data);window.CoopVoteBranding?.apply(data);},'Branding saved.');
  };
  await route();
  if(active()==='officers' && new URLSearchParams(location.search).get('action')==='add'){
    const url=new URL(location.href);url.searchParams.delete('action');history.replaceState(null,'',url);openOfficer();
  }
  CoopVote.watch(()=>refresh({background:true}),10000);
})();
