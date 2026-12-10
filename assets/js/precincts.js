(async()=>{'use strict';const $=id=>document.getElementById(id),user=await CoopVote.guard('admin');if(!user)return;
// Reload a pre-update template once its new form markup is available.
if(!$('precinct-confirm')||!$('save-precinct')){setTimeout(()=>location.reload(),2500);return;}
const can=p=>user.responsibilities.includes(p);let data=null,election=Number(new URLSearchParams(location.search).get('election')||0),page=0,busy=false,loading=false,revision=0,pendingAction=null,actionButton=null;const selected=new Set();
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
function message(s){$('page-error').textContent=s;$('page-error').hidden=!s;}
function toast(s){$('toast').textContent=s;CoopVote.presentToast($('toast'),4000,()=>{$('toast').hidden=true;});}
function menu(open){$('sidebar').classList.toggle('open',open);$('sidebar-overlay').hidden=!open;$('menu-toggle').setAttribute('aria-expanded',String(open));}
$('menu-toggle').onclick=()=>menu(!$('sidebar').classList.contains('open'));$('sidebar-overlay').onclick=()=>menu(false);$('logout').onclick=()=>CoopVote.logout();document.addEventListener('keydown',e=>{if(e.key==='Escape')menu(false);});
const name=id=>data.precincts.find(p=>Number(p.precinct_id)===Number(id))?.name||'Unassigned';
function ready(){return !!data && Number(data.selectedElectionId)===election && !loading;}
function controls(){
 const locked=busy||loading,valid=ready(),editable=valid&&data.editable,manager=can('manage_elections'),voterManager=can('manage_voters');
 document.querySelectorAll('main button,main input,main select,dialog button,dialog input').forEach(el=>{el.disabled=locked;});
 $('main').setAttribute('aria-busy',String(locked));
 $('policy-toggle').disabled=locked||!editable||!manager||(!Number(data?.election?.precinct_required)&&!!data?.readiness);
 $('add-precinct').disabled=locked||!editable||!manager;
 $('assign-precinct').disabled=locked||!editable||!voterManager||!data?.precincts.length;
 $('assign-save').disabled=locked||!editable||!voterManager||!selected.size||selected.size>100||!$('assign-precinct').value;
 const devicesEditable=valid&&manager&&['draft','published'].includes(data.election?.status);
 $('device-precinct').disabled=locked||!devicesEditable||!data?.precincts.length;
 $('device-label').disabled=locked||!devicesEditable;
 $('register-device').disabled=locked||!devicesEditable||!$('device-precinct').value||!$('device-label').value.trim();
 $('save-precinct').disabled=locked||!editable||!manager||!$('precinct-name').value.trim()||!$('precinct-location').value.trim();
 document.querySelectorAll('[data-voter]').forEach(el=>el.disabled=locked||!editable||!voterManager);
 const visible=[...document.querySelectorAll('[data-voter]')];
 $('select-page').disabled=locked||!editable||!voterManager||!visible.length;
 $('select-page').checked=visible.length>0&&visible.every(el=>selected.has(Number(el.dataset.voter)));
 $('select-page').indeterminate=visible.some(el=>selected.has(Number(el.dataset.voter)))&&!$('select-page').checked;
 $('prev').disabled=locked||!valid||page===0;$('next').disabled=locked||!valid||(page+1)*25>=filtered().length;
 document.querySelectorAll('[data-edit],[data-delete]').forEach(el=>{
  const id=Number(el.dataset.edit||el.dataset.delete),p=data?.precincts.find(p=>Number(p.precinct_id)===id);
  el.disabled=locked||!editable||!manager||(!!el.dataset.delete&&(!p||Number(p.assigned)>0||data.devices.some(d=>Number(d.precinct_id)===id)));
 });
 document.querySelectorAll('[data-revoke]').forEach(el=>el.disabled=locked||!devicesEditable);
 $('selected-count').textContent=selected.size+' selected'+(selected.size>100?' · Select up to 100 voters at a time.':'');
 if(actionButton){actionButton.disabled=locked;actionButton.setAttribute('aria-busy',String(busy));}
}
function filtered(){return (data?.voters||[]).filter(v=>(($('voter-filter').value!=='unassigned'||!v.precinct_id)&&(v.full_name+' '+v.member_no).toLowerCase().includes($('voter-search').value.toLowerCase())));}
async function load(){
 const version=++revision;loading=true;message('');controls();
 try{const result=await CoopVote.api('precincts/overview&electionId='+election,{cache:'no-store'});if(version!==revision)return false;data=result;election=Number(result.selectedElectionId);selected.forEach(id=>{if(!data.voters.some(v=>Number(v.user_id)===id))selected.delete(id);});render();return true;}
 catch(e){if(version===revision){data=null;message(e.message);}return false;}
 finally{if(version===revision){loading=false;controls();}}
}
async function write(action,body,done,button){
 if(busy||loading||!ready())return;busy=true;revision++;message('');$('dialog-error').textContent='';$('confirm-error').textContent='';actionButton=button||null;controls();
 try{await CoopVote.api('precincts/'+action,{method:'POST',body:{electionId:election,...body}});if(done)done();const refreshed=await load();toast(refreshed?'Saved successfully.':'Saved. Refresh the page to load the latest records.');}
 catch(e){const target=$('precinct-dialog').open?$('dialog-error'):$('precinct-confirm').open?$('confirm-error'):null;if(target)target.textContent=e.message;else message(e.message);}
 finally{busy=false;if(actionButton)actionButton.removeAttribute('aria-busy');actionButton=null;controls();}
}
function confirmAction(title,text,label,action,body,danger=false,done=null){
 if(busy||loading||!ready())return;pendingAction={action,body,done};$('precinct-confirm-title').textContent=title;$('precinct-confirm-message').textContent=text;$('confirm-submit').textContent=label;$('confirm-submit').className=danger?'danger-outline':'primary';$('confirm-error').textContent='';$('precinct-confirm').showModal();controls();
}
$('confirm-cancel').onclick=()=>{if(!busy)$('precinct-confirm').close();};
$('precinct-confirm').addEventListener('close',()=>{pendingAction=null;});
$('precinct-confirm-form').onsubmit=e=>{e.preventDefault();if(!pendingAction)return;const action=pendingAction;write(action.action,action.body,()=>{$('precinct-confirm').close();action.done?.();},$('confirm-submit'));};
for(const id of ['precinct-dialog','precinct-confirm'])$(id).addEventListener('cancel',e=>{if(busy)e.preventDefault();});
document.addEventListener('click',e=>{if(busy&&e.target.closest('.sidebar a')){e.preventDefault();toast('Wait for the current action to finish.');}},true);
function rows(){const all=filtered();page=Math.min(page,Math.max(0,Math.ceil(all.length/25)-1));const visible=all.slice(page*25,page*25+25);
$('voter-rows').innerHTML=visible.map(v=>`<tr><td><input type="checkbox" data-voter="${v.user_id}" aria-label="Select ${esc(v.full_name)}" ${selected.has(Number(v.user_id))?'checked':''} ${data.editable?'':'disabled'}></td><td>${esc(v.full_name)}</td><td>${esc(v.member_no)}</td><td>${esc(name(v.precinct_id))}</td><td>${Number(v.has_voted)?'Voted':'Not yet voted'}</td></tr>`).join('')||'<tr><td colspan="5" class="empty-cell">No matching voters.</td></tr>';
$('page-label').textContent=`${all.length? page*25+1:0}–${Math.min((page+1)*25,all.length)} of ${all.length}`;$('prev').disabled=page===0;$('next').disabled=(page+1)*25>=all.length;$('select-page').disabled=!data.editable||!visible.length;$('select-page').checked=visible.length>0&&visible.every(v=>selected.has(Number(v.user_id)));$('selected-count').textContent=selected.size+' selected';controls();}
function render(){
 $('election-select').innerHTML=data.elections.map(e=>`<option value="${e.election_id}" ${Number(e.election_id)===election?'selected':''}>${esc(e.title)} · ${esc(e.status)}</option>`).join('')||'<option>No elections</option>';
 const enabled=Number(data.election?.precinct_required)===1;$('mode-badge').textContent=enabled?'Precinct voting ON':'Precinct voting OFF';$('policy-toggle').textContent=!data.editable?'Setup locked':enabled?'Disable precinct voting':'Enable precinct voting';$('policy-toggle').disabled=!data.editable||(!enabled&&!!data.readiness);
 $('setup-note').textContent=data.editable?'Set up precincts, assign voters, and register voting browsers before enabling precinct voting.':!data.election?'Create a draft election in Election Management to set up precincts.':data.election.status==='published'?'This election is already published. Precinct setup is locked. Select a draft election to add precincts or assign voters.':'Precinct setup is locked for this election. Select a draft election with no recorded votes to make changes.';
 $('readiness').hidden=!data.editable;$('readiness').textContent=data.readiness||'Ready: eligible voters are assigned and their precincts have registered browsers.';
 $('add-precinct').disabled=!data.editable;$('precinct-cards').innerHTML=data.precincts.map(p=>`<article class="precinct-card"><h3>${esc(p.name)}</h3><p class="hint">${esc(p.location)}</p><div class="precinct-counts"><span><strong>${p.assigned}</strong>Assigned</span><span><strong>${p.voted}</strong>Voted</span><span><strong>${Math.max(0,p.assigned-p.voted)}</strong>Remaining</span></div><progress value="${p.voted}" max="${Math.max(1,p.assigned)}" aria-label="Turnout for ${esc(p.name)}"></progress>${can('manage_elections')?`<div class="card-actions"><button type="button" data-edit="${p.precinct_id}" ${data.editable?'':'disabled'}>Edit</button><button type="button" data-delete="${p.precinct_id}" ${data.editable&&!Number(p.assigned)&&!data.devices.some(d=>Number(d.precinct_id)===Number(p.precinct_id))?'':'disabled'}>Delete</button></div>`:''}</article>`).join('')||`<div class="precinct-empty"><h3>No precincts configured</h3><p class="hint">${data.editable?'Select Add precinct to set up the first voting location.':data.election?'No precincts were configured for this election. Select a draft election to set up precinct voting.':'Create an election first, then return here to set up its precincts.'}</p></div>`;
 const options=data.precincts.map(p=>`<option value="${p.precinct_id}">${esc(p.name)}</option>`).join('');for(const id of ['assign-precinct','device-precinct']){const value=$(id).value;$(id).innerHTML='<option value="">Choose a precinct</option>'+options;$(id).value=value;}
 $('current-device').textContent=data.currentDevice?'This browser: '+data.currentDevice.label+' · '+data.currentDevice.name:'This browser is not registered.';
 $('register-device').disabled=!data.precincts.length||!['draft','published'].includes(data.election?.status);
 $('device-rows').innerHTML=data.devices.map(d=>`<tr><td>${esc(d.label)}${Number(data.currentDevice?.device_id)===Number(d.device_id)?' (this browser)':''}</td><td>${esc(name(d.precinct_id))}</td><td>${Number(d.active)?'Registered':'Revoked'}</td><td>${can('manage_elections')&&Number(d.active)?`<button type="button" data-revoke="${d.device_id}" data-precinct="${d.precinct_id}">Revoke</button>`:'—'}</td></tr>`).join('')||'<tr><td colspan="4" class="empty-cell">No registered browsers.</td></tr>';rows();CoopVoteNavigation.filterLinks(user);controls();
}
function dialog(p=null){if(busy||loading||!ready()||!data.editable)return;$('precinct-id').value=p?.precinct_id||'';$('precinct-name').value=p?.name||'';$('precinct-location').value=p?.location||'';$('dialog-error').textContent='';$('precinct-dialog-title').textContent=p?'Edit precinct':'Add precinct';$('precinct-dialog').showModal();controls();$('precinct-name').focus();}
$('add-precinct').onclick=()=>dialog();$('close-dialog').onclick=()=>{if(!busy)$('precinct-dialog').close();};$('precinct-form').onsubmit=e=>{e.preventDefault();write('save',{precinctId:$('precinct-id').value?Number($('precinct-id').value):null,name:$('precinct-name').value.trim(),location:$('precinct-location').value.trim()},()=>$('precinct-dialog').close(),$('save-precinct'));};
$('precinct-cards').onclick=e=>{const edit=e.target.closest('[data-edit]'),del=e.target.closest('[data-delete]');if(edit&&!edit.disabled)dialog(data.precincts.find(p=>Number(p.precinct_id)===Number(edit.dataset.edit)));if(del&&!del.disabled)confirmAction('Delete precinct','Delete '+name(del.dataset.delete)+'? Only an unused precinct can be deleted.','Delete precinct','delete',{precinctId:Number(del.dataset.delete)},true);};
$('register-form').onsubmit=e=>{e.preventDefault();confirmAction('Register this browser','Register '+$('device-label').value.trim()+' for '+name($('device-precinct').value)+'? Use the actual precinct computer and keep it at that location.','Register browser','register',{precinctId:Number($('device-precinct').value),label:$('device-label').value.trim()},false,()=>{$('device-label').value='';});};
$('device-rows').onclick=e=>{const b=e.target.closest('[data-revoke]');if(b&&!b.disabled)confirmAction('Revoke browser','This browser will no longer be allowed to submit precinct votes.','Revoke browser','revoke',{precinctId:Number(b.dataset.precinct),deviceId:Number(b.dataset.revoke)},true);};
$('policy-toggle').onclick=()=>{if(!ready())return;const enabled=!Number(data.election.precinct_required);confirmAction(enabled?'Enable precinct voting':'Disable precinct voting',enabled?'When this election opens, voters must use a registered browser at their assigned precinct.':'Remove precinct restrictions from this draft election?',enabled?'Enable voting restriction':'Disable restriction','policy',{enabled});};
$('assign-form').onsubmit=e=>{e.preventDefault();write('assign',{precinctId:Number($('assign-precinct').value),userIds:[...selected]},()=>selected.clear(),$('assign-save'));};
$('voter-rows').onchange=e=>{const b=e.target.closest('[data-voter]');if(b){b.checked?selected.add(Number(b.dataset.voter)):selected.delete(Number(b.dataset.voter));rows();}};
$('select-page').onchange=()=>{document.querySelectorAll('[data-voter]').forEach(b=>{$('select-page').checked?selected.add(Number(b.dataset.voter)):selected.delete(Number(b.dataset.voter));});rows();};
$('voter-search').oninput=()=>{page=0;rows();};$('voter-filter').onchange=()=>{page=0;rows();};$('prev').onclick=()=>{page--;rows();};$('next').onclick=()=>{page++;rows();};
$('election-select').onchange=()=>{if(busy)return;election=Number($('election-select').value);selected.clear();page=0;for(const id of ['assign-precinct','device-precinct'])$(id).value='';$('device-label').value='';load();};$('refresh').onclick=()=>{if(!busy&&!loading)load();};
document.querySelectorAll('[data-tab]').forEach(b=>b.onclick=()=>{if(busy||loading)return;document.querySelectorAll('[data-tab]').forEach(x=>x.setAttribute('aria-pressed',String(x===b)));for(const tab of ['precincts','voters','devices'])$('tab-'+tab).hidden=tab!==b.dataset.tab;});for(const id of ['assign-precinct','device-precinct','device-label','precinct-name','precinct-location'])$(id).addEventListener('input',controls);await load();
})();
