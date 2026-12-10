/* Calendar selection for election schedules; unavailable days are actual disabled buttons. */
(function () {
  'use strict';
  const selector = '#f-start, #f-end, #reopen-end, input[name="proposedEnd"]';
  const pad = value => String(value).padStart(2, '0');
  const dateText = date => date.toISOString().slice(0, 10);
  const bound = input => [input.min || '', CoopVoteSchedule.future()].sort().pop();
  let source = null, selected = '', month = '', lastMinimum = '';
  const dialog = document.createElement('dialog');
  dialog.id = 'cv-schedule-calendar';
  dialog.setAttribute('aria-labelledby', 'cv-calendar-title');
  dialog.setAttribute('aria-describedby', 'cv-calendar-hint');
  dialog.innerHTML = `<header><h2 id="cv-calendar-title">Choose date and time</h2><p id="cv-calendar-hint">Philippine time (UTC+8). Gray dates are unavailable.</p></header>
    <div class="cv-calendar-month"><button type="button" data-action="previous" aria-label="Previous month">‹</button><strong id="cv-calendar-month-label" aria-live="polite"></strong><button type="button" data-action="next" aria-label="Next month">›</button></div>
    <div class="cv-calendar-week" aria-hidden="true"><span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span></div>
    <div class="cv-calendar-days" role="group" aria-label="Choose a date"></div>
    <p id="cv-calendar-selection" aria-live="polite"></p>
    <div class="cv-calendar-time"><label>Hour<select id="cv-calendar-hour"></select></label><label>Minute<select id="cv-calendar-minute"></select></label><label>AM / PM<select id="cv-calendar-period"><option value="AM">AM</option><option value="PM">PM</option></select></label></div>
    <p id="cv-calendar-limit"></p><footer><button type="button" data-action="cancel">Cancel</button><button type="button" data-action="apply">Use date &amp; time</button></footer>`;
  document.body.append(dialog);
  const $ = query => dialog.querySelector(query);
  const hour = $('#cv-calendar-hour'), minute = $('#cv-calendar-minute'), period = $('#cv-calendar-period');
  for (let h = 1; h <= 12; h++) hour.add(new Option(String(h), pad(h)));
  for (let m = 0; m < 60; m++) minute.add(new Option(pad(m), pad(m)));
  const hour24 = (value = hour.value, half = period.value) => pad(Number(value) % 12 + (half === 'PM' ? 12 : 0));
  const time24 = () => hour24() + ':' + minute.value;
  const candidate = () => selected + 'T' + time24();
  function setTime(value) {
    const h = Number(value.slice(0,2));
    hour.value = pad(h % 12 || 12); minute.value = value.slice(3,5); period.value = h >= 12 ? 'PM' : 'AM';
  }
  function renderTime(adjust = false) {
    if (!source) return;
    const min = bound(source), earliest = selected === min.slice(0,10) ? min.slice(11,16) : '00:00';
    if (adjust && time24() < earliest) setTime(earliest);
    for (const option of period.options) option.disabled = selected < min.slice(0,10) || (option.value === 'AM' ? '11:59' : '23:59') < earliest;
    for (const option of hour.options) option.disabled = selected < min.slice(0,10) || hour24(option.value) + ':59' < earliest;
    for (const option of minute.options) option.disabled = selected < min.slice(0,10) || hour24() + ':' + option.value < earliest;
    $('[data-action="apply"]').disabled = !selected || !hour.value || !minute.value || candidate() < min;
    $('#cv-calendar-selection').textContent = selected ? 'Selected date: ' + selected : 'Choose a date.';
    $('#cv-calendar-limit').textContent = 'Earliest allowed: ' + CoopVoteSchedule.format(min) + ' (Philippine time).';
  }
  function renderDays() {
    if (!source) return;
    const min = bound(source), minDay = min.slice(0,10), date = new Date(month + '-01T00:00:00Z');
    $('#cv-calendar-month-label').textContent = new Intl.DateTimeFormat('en', {month:'long',year:'numeric',timeZone:'UTC'}).format(date);
    $('[data-action="previous"]').disabled = month <= min.slice(0,7);
    $('[data-action="next"]').disabled = month >= '9999-12';
    const days = $('.cv-calendar-days'); days.replaceChildren();
    for (let i=0; i<date.getUTCDay(); i++) { const blank = document.createElement('span'); blank.setAttribute('aria-hidden','true'); days.append(blank); }
    const count = new Date(Date.UTC(date.getUTCFullYear(),date.getUTCMonth()+1,0)).getUTCDate();
    for (let day=1; day<=count; day++) {
      const value = month + '-' + pad(day), button = document.createElement('button');
      button.type = 'button'; button.textContent = String(day); button.dataset.day = value;
      button.disabled = value < minDay;
      button.setAttribute('aria-label', value + (button.disabled ? ', unavailable' : ''));
      button.setAttribute('aria-pressed', String(value === selected));
      days.append(button);
    }
    renderTime();
  }
  function open(input) {
    if (input.disabled || dialog.open) return;
    source = input;
    const min = bound(input), initial = input.value && input.value >= min ? input.value : min;
    selected = initial.slice(0,10); month = selected.slice(0,7); lastMinimum = min;
    setTime(initial.slice(11,16));
    const label = document.querySelector('label[for="' + input.id + '"]');
    $('#cv-calendar-title').textContent = label?.textContent.trim() || 'New closing date and time';
    renderDays(); input.setAttribute('aria-expanded','true'); dialog.showModal();
    $('.cv-calendar-days button[aria-pressed="true"]:not(:disabled)')?.focus();
  }
  function finishClose() {
    const input = source; source = null;
    if (input) { input.setAttribute('aria-expanded','false'); if (input.isConnected) input.focus({preventScroll:true}); }
  }
  function close() { dialog.close(); finishClose(); }
  // A queued close event must not reset a newly opened picker for another field.
  dialog.addEventListener('close', () => { if (!dialog.open) finishClose(); });
  dialog.addEventListener('keydown', event => {
    if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(); return; }
    if (!event.target.dataset.day || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown','Home','End'].includes(event.key)) return;
    event.preventDefault();
    const buttons = [...$('.cv-calendar-days').querySelectorAll('button:not(:disabled)')], index = buttons.indexOf(event.target);
    const delta = {ArrowLeft:-1,ArrowRight:1,ArrowUp:-7,ArrowDown:7}[event.key];
    const next = event.key === 'Home' ? 0 : event.key === 'End' ? buttons.length-1 : Math.max(0,Math.min(buttons.length-1,index+delta));
    buttons[next]?.focus();
  });
  dialog.addEventListener('click', event => {
    const button = event.target.closest('button'); if (!button || button.disabled || !source) return;
    if (button.dataset.day) { selected = button.dataset.day; renderTime(true); renderDays(); $('[data-day="' + selected + '"]')?.focus(); return; }
    const action = button.dataset.action;
    if (action === 'cancel') { close(); return; }
    if (action === 'previous' || action === 'next') {
      const date = new Date(month + '-01T00:00:00Z'); date.setUTCMonth(date.getUTCMonth() + (action === 'next' ? 1 : -1));
      month = dateText(date).slice(0,7); renderDays(); return;
    }
    if (action === 'apply') {
      renderTime(); if (button.disabled) return;
      source.value = candidate(); source.dispatchEvent(new Event('input',{bubbles:true})); source.dispatchEvent(new Event('change',{bubbles:true})); close();
    }
  });
  hour.addEventListener('change', () => { renderTime(true); });
  minute.addEventListener('change', () => renderTime());
  period.addEventListener('change', () => renderTime(true));
  document.addEventListener('cv:schedule-clock', () => {
    if (!dialog.open || !source) return;
    if (!source.isConnected || source.disabled) { close(); return; }
    const min = bound(source);
    if (min !== lastMinimum) { lastMinimum = min; renderDays(); }
  });
  function attach() {
    document.querySelectorAll(selector).forEach(input => {
      if (input.dataset.scheduleCalendar || input.type !== 'datetime-local') return;
      input.dataset.scheduleCalendar = 'true'; input.inputMode = 'none';
      input.setAttribute('aria-haspopup','dialog'); input.setAttribute('aria-controls',dialog.id); input.setAttribute('aria-expanded','false');
      input.title = 'Choose a date and time from the calendar';
      input.addEventListener('click', event => { event.preventDefault(); open(input); });
      input.addEventListener('keydown', event => {
        if (event.key === 'Tab' || event.ctrlKey || event.metaKey) return;
        event.preventDefault();
        if (['Enter',' ','ArrowDown','ArrowUp'].includes(event.key)) open(input);
      });
      for (const type of ['beforeinput','paste','drop']) input.addEventListener(type,event=>event.preventDefault());
    });
  }
  attach();
  new MutationObserver(records => { if (records.some(record => [...record.addedNodes].some(node => node.nodeType === 1 && (node.matches?.(selector) || node.querySelector?.(selector))))) attach(); }).observe(document.body,{childList:true,subtree:true});
})();
