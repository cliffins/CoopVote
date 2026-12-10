'use strict';
document.getElementById('print-ballot')?.addEventListener('click',()=>window.print());
window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});

document.addEventListener('keydown',event=>{if(event.key==='Escape'&&window.parent!==window){window.parent.postMessage('cv-close-ballot-print',location.origin);}});
