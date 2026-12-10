/* Philippine wall-time constraints shared by election scheduling and approval. */
(function () {
  'use strict';
  const wall = ms => new Date(ms + 8 * 3600000).toISOString().slice(0,16);
  const future = () => wall((Math.floor(Date.now()/60000)+1)*60000);
  function format(value) {
    if (!/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}/.test(value || '')) return '';
    const hour = Number(value.slice(11,13));
    return value.slice(0,10) + ' ' + (hour % 12 || 12) + ':' + value.slice(14,16) + (hour >= 12 ? ' PM' : ' AM');
  }
  function endMinimum(start) {
    const day=(start||'').slice(0,10);
    const next= /^\d{4}-\d{2}-\d{2}$/.test(day) ? Date.parse(day+'T00:00:00Z')+86400000 : NaN;
    const afterStart=Number.isFinite(next)?new Date(next).toISOString().slice(0,10)+'T00:00':'';
    return [future(),afterStart].sort().pop();
  }
  function validateEnd(input,start) {
    input.min=endMinimum(start);
    input.setCustomValidity('');
    if(input.value && start && input.value.slice(0,10)<=start.slice(0,10))
      input.setCustomValidity('Choose an end date at least one calendar day after the start date (Philippine time).');
    else if(input.value && (!Number.isFinite(Date.parse(input.value+'+08:00')) || Date.parse(input.value+'+08:00')<=Date.now()))
      input.setCustomValidity('Choose a future end date and time (Philippine time).');
    return input.validity.valid;
  }
  // Native datetime inputs allow keyboard values outside min. Reject completed
  // invalid selections, while allowing partial typing until change/blur.
  document.addEventListener('change', event => {
    const input = event.target;
    if (!(input instanceof HTMLInputElement) || input.type !== 'datetime-local' || input.disabled || !input.min || !input.value) return;
    input.min = [input.min, future()].sort().pop();
    if (input.value < input.min) {
      input.value = '';
      input.setCustomValidity('Choose a date and time within the available schedule.');
      input.dispatchEvent(new Event('input', {bubbles:true}));
    }
  }, true);
  function refreshMinimums() {
    document.querySelectorAll('input[type="datetime-local"][min]').forEach(input => {
      if (!input.disabled) input.min = [input.min, future()].sort().pop();
    });
    document.dispatchEvent(new Event('cv:schedule-clock'));
  }
  // A form left open must not keep yesterday's or the previous minute's limits.
  setInterval(refreshMinimums, 1000);
  window.addEventListener('focus', refreshMinimums);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refreshMinimums(); });
  document.addEventListener('pointerdown', event => {
    if (event.target instanceof HTMLInputElement && event.target.type === 'datetime-local') refreshMinimums();
  }, true);
  window.CoopVoteSchedule=Object.freeze({future,endMinimum,validateEnd,format});
})();
