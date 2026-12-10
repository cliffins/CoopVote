/* Registered voting browsers only. Server enforces the same inactivity deadline. */
(()=>{'use strict';let expires=Number(window.CoopVoteKioskExpiry)*1000,lastSent=0,pending=false,ended=false;
 const style=document.createElement('link');style.rel='stylesheet';style.href=CoopVote.ROOT+'assets/css/precincts.css?v=20261202-precinct';document.head.append(style);
 CoopVote.api('voter/precinct-status').then(state=>{if(!state.required)return;const host=document.querySelector('.content,.module-content');if(!host)return;const notice=document.createElement('aside');notice.className='cv-precinct-notice';notice.setAttribute('role','status');notice.textContent=state.name?'Your precinct: '+state.name+' · '+state.location+'. '+(state.allowed?'Registered voting browser confirmed.':'Use a registered computer at this precinct to vote.'):state.message;host.prepend(notice);}).catch(()=>{});
 if(!window.CoopVoteKioskExpiry)return;
 const bar=document.createElement('div');bar.className='cv-precinct-session';bar.setAttribute('role','status');
 const text=document.createElement('span');text.textContent='Shared voting computer · Finish and log out after printing.';
 const finish=document.createElement('button');finish.type='button';finish.textContent='Finish and Log Out';bar.append(text,finish);document.body.append(bar);
 async function end(){if(ended)return;ended=true;document.querySelectorAll('dialog[open]').forEach(d=>d.close());document.querySelectorAll('iframe').forEach(f=>f.src='about:blank');document.body.replaceChildren();sessionStorage.clear();
   const lock=document.createElement('main');lock.className='cv-precinct-notice';const status=document.createElement('p');status.textContent='Ending your session…';lock.append(status);document.body.append(lock);
   async function logout(){try{await CoopVote.api('auth/logout',{method:'POST'});window.CoopVoteNavigation?.clear();location.replace(CoopVote.ROOT+'login.php?bye=1');}catch(error){status.textContent='This voting screen is locked. Reconnect to finish signing out before the next voter uses this computer.';if(!lock.querySelector('button')){const retry=document.createElement('button');retry.type='button';retry.textContent='Retry sign out';retry.onclick=logout;lock.append(retry);}}}
   await logout();
 }
 finish.onclick=end;
 async function activity(){if(ended||pending||Date.now()-lastSent<15000)return;if(Date.now()>=expires)return end();pending=true;lastSent=Date.now();try{const r=await CoopVote.api('voter/kiosk-activity',{method:'POST',body:{}});if(r.expiresAt)expires=r.expiresAt*1000;}catch(e){if(e.status===401)end();}finally{pending=false;}}
 for(const event of ['pointerdown','keydown','touchstart'])document.addEventListener(event,e=>{if(e.isTrusted)activity();},{passive:true});
 // Activity inside the same-origin print frame counts; no ballot data crosses the boundary.
 document.querySelectorAll('iframe').forEach(f=>f.addEventListener('load',()=>{try{for(const name of ['pointerdown','keydown'])f.contentDocument.addEventListener(name,e=>{if(e.isTrusted)activity();},{passive:true});}catch(e){}}));
 setInterval(()=>{const left=Math.ceil((expires-Date.now())/1000);if(left<=0)end();else text.textContent=left<=30?'Signing out in '+left+' seconds. Select this page to continue.':'Shared voting computer · Finish and log out after printing.';},1000);
 window.addEventListener('pageshow',e=>{if(e.persisted)location.reload();});
})();
