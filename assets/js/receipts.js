'use strict';

function toggleSidebar() {
  document.getElementById('sidebar').classList.toggle('open');
  document.getElementById('overlay').classList.toggle('show');
}
function closeSidebar() {
  document.getElementById('sidebar').classList.remove('open');
  document.getElementById('overlay').classList.remove('show');
}

(() => {
  let saved = null, pending = null, previous = '';
  let cooldownUntil = 0, cooldownTimer = null;
  const list = document.getElementById('receipt-list');
  const status = document.getElementById('receipt-status');
  const refresh = document.getElementById('refresh-receipts');
  const printDialog=document.getElementById('receipt-print-dialog');
  const printFrame=document.getElementById('receipt-print-frame');
  function openPrint(ballotId){
    document.getElementById('receipt-print-loading').hidden=false;
    printFrame.src='print-ballot.php?embedded=1&ballot='+Number(ballotId);
    printDialog.showModal();
  }
  printFrame.addEventListener('load',()=>{document.getElementById('receipt-print-loading').hidden=true;});
  list.addEventListener('click',event=>{const button=event.target.closest('[data-print-ballot]');if(button)openPrint(button.dataset.printBallot);});
  document.getElementById('close-receipt-print').addEventListener('click',()=>printDialog.close());
  printDialog.addEventListener('close',()=>{printFrame.src='about:blank';});
  window.addEventListener('message',event=>{
    if(event.origin===location.origin && event.source===printFrame.contentWindow && event.data==='cv-close-ballot-print')printDialog.close();
  });

  function receiptMarkup(receipt, member) {
    const note=receipt.published?'The admin has published the election results.':'Please wait for the admin to publish the election results.';
    return `<article class="receipt-card">
      <div class="receipt-heading"><h2>${esc(receipt.electionTitle)}</h2><span class="receipt-state">✓ Vote recorded</span></div>
      <dl class="receipt-details">
        <div><dt>Receipt code</dt><dd class="receipt-code">${esc(receipt.receiptCode||'Not available')}</dd></div>
        <div><dt>Submitted at</dt><dd>${esc(receipt.castAt)}</dd></div>
        <div><dt>Voter</dt><dd>${esc(member.name)}</dd></div>
        <div><dt>Member ID</dt><dd>${esc(member.memberId)}</dd></div>
      </dl>
      <div class="receipt-footer"><p class="receipt-note">${note}</p>${receipt.browserPrintAvailable?`<button type="button" class="receipt-button" data-print-ballot="${Number(receipt.id)}">Print my ballot</button>`:'<p class="receipt-note">Ballot details unavailable for browser printing. Your recorded vote is unchanged.</p>'}</div>
    </article>`;
  }

  function loadReceipts(manual = false) {
    if (pending) return pending;
    if(printDialog.open && saved && !manual)return Promise.resolve(saved);
    refresh.disabled = true;
    refresh.textContent = 'Refreshing…';
    refresh.setAttribute('aria-busy', 'true');
    if (!saved) status.textContent = 'Loading your receipts…';
    list.setAttribute('aria-busy', 'true');
    const controller = new AbortController();
    let timeout;
    const deadline = new Promise((resolve, reject) => {
      timeout = setTimeout(() => {
        reject(new Error('Receipt refresh timed out.'));
        controller.abort();
      }, 15000);
    });
    pending = Promise.race([
      CoopVote.api('voter/receipts', { cache: 'no-store', signal: controller.signal }), deadline
    ]).then(data => {
      if (!Array.isArray(data.receipts) || !data.member) throw new Error('Could not read your receipts. Please try again.');
      saved = data;
      const serialized = JSON.stringify(data);
      if (serialized !== previous) {
        const content = document.querySelector('.content'), top = content.scrollTop;
        list.innerHTML = data.receipts.length
          ? data.receipts.map(receipt => receiptMarkup(receipt, data.member)).join('')
          : '<section class="receipt-empty"><h2>No vote receipts yet</h2><p>Your receipt will appear here after you submit a vote.</p><a class="receipt-button" href="ballot.php">Go to Cast My Vote</a></section>';
        content.scrollTop = top;
        previous = serialized;
      }
      const count = data.receipts.length;
      status.textContent = count + (count === 1 ? ' receipt' : ' receipts') + ' · Latest votes first';
      if (manual) CoopVote.toast('Receipts are up to date.', 'success');
    }).catch(error => {
      status.textContent = saved ? 'Showing your last loaded receipts.' : 'No receipts loaded. Select Refresh to try again.';
      if (manual) CoopVote.toast('Could not refresh your receipts. Please try again.', 'error');
      throw error;
    }).finally(() => {
      clearTimeout(timeout);
      pending = null;
      if (manual) {
        cooldownUntil = Date.now() + 5000;
        clearTimeout(cooldownTimer);
        cooldownTimer = setTimeout(() => {
          if (!pending) refresh.disabled = false;
        }, 5000);
      }
      refresh.disabled = Date.now() < cooldownUntil;
      refresh.textContent = 'Refresh';
      refresh.setAttribute('aria-busy', 'false');
      list.setAttribute('aria-busy', 'false');
    });
    return pending;
  }

  // Browser mitigations only: these cannot stop OS screenshots or external cameras.
  document.addEventListener('keydown',event=>{if((event.ctrlKey||event.metaKey)&&['p','s'].includes(event.key.toLowerCase()))event.preventDefault();});
  document.addEventListener('visibilitychange',()=>document.body.classList.toggle('cv-private-screen',document.hidden));
  window.addEventListener('pageshow',event=>{if(event.persisted)location.reload();});
  refresh.addEventListener('click', () => {
    if (pending || Date.now() < cooldownUntil) return;
    loadReceipts(true).catch(() => {});
  });
  CoopVote.guard('member').then(async () => {
    try { await loadReceipts(); } catch (error) { /* The retry message stays on the page. */ }
    CoopVote.watch(loadReceipts, 10000);
  });
})();
