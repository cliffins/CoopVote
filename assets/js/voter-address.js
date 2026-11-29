/* Three cascading address selectors backed by the local PSGC directory. */
(function () {
  'use strict';
  const field = name => document.getElementById('f-' + name);
  const status = () => document.getElementById('address-status');
  const retry = () => document.getElementById('address-retry');
  let generation = 0, active = false, provinces = null, retryAction = null;
  function fill(name, options, prompt, enabled) {
    const el = field(name);
    el.replaceChildren(new Option(prompt, ''));
    options.forEach(item => el.add(new Option(item.name, item.code)));
    el.disabled = !enabled;
    el.setCustomValidity('');
  }
  function message(text, action = null) {
    status().textContent = text;
    retryAction = action;
    retry().hidden = !action;
    retry().style.display = action ? "" : "none";
  }
  async function loadProvinces() {
    const current = ++generation;
    fill('province', [], 'Loading provinces / areas…', false);
    fill('city', [], 'Select province / area first', false);
    fill('barangay', [], 'Select city / municipality first', false);
    message('Loading address choices…');
    try {
      const options = provinces || await CoopVote.api('voters/address-options');
      if (!active || current !== generation) return;
      provinces = options;
      fill('province', options, 'Select province / area', true);
      message('Select your province / area, city / municipality, then barangay.');
    } catch (_) {
      if (active && current === generation) message('Address choices could not load. Please retry.', loadProvinces);
    }
  }
  async function provinceChanged() {
    const current = ++generation, province = field('province').value;
    fill('city', [], province ? 'Loading cities / municipalities…' : 'Select province / area first', false);
    fill('barangay', [], 'Select city / municipality first', false);
    message(province ? 'Loading cities / municipalities…' : 'Select a province / area.');
    if (!province) return;
    try {
      const options = await CoopVote.api('voters/address-options&province=' + encodeURIComponent(province));
      if (!active || current !== generation) return;
      fill('city', options, 'Select city / municipality', true);
      message('Select your city / municipality.');
    } catch (_) {
      if (active && current === generation) message('Cities could not load. Please retry.', provinceChanged);
    }
  }
  async function cityChanged() {
    const current = ++generation, province = field('province').value, city = field('city').value;
    fill('barangay', [], city ? 'Loading barangays…' : 'Select city / municipality first', false);
    message(city ? 'Loading barangays…' : 'Select your city / municipality.');
    if (!city) return;
    try {
      const options = await CoopVote.api('voters/address-options&province=' + encodeURIComponent(province) + '&city=' + encodeURIComponent(city));
      if (!active || current !== generation) return;
      fill('barangay', options, 'Select barangay', true);
      message('Select your barangay and enter your street, purok or sitio.');
    } catch (_) {
      if (active && current === generation) message('Barangays could not load. Please retry.', cityChanged);
    }
  }
  function reset(creating) {
    active = creating;
    ++generation;
    field('street').disabled = !creating;
    field('street').required = creating;
    ['province', 'city', 'barangay'].forEach(name => { field(name).required = creating; field(name).disabled = true; });
    if (creating) loadProvinces();
  }
  function read() {
    for (const name of ['province', 'city', 'barangay', 'street']) {
      const el = field(name);
      if (el.disabled || !el.value.trim()) {
        CoopVote.toast('Complete the address selections and street / purok / sitio.', 'warn');
        if (!el.disabled) { el.focus(); el.reportValidity(); }
        return null;
      }
    }
    return Object.fromEntries(['province', 'city', 'barangay', 'street'].map(name => [name, field(name).value.trim()]));
  }
  field('province').addEventListener('change', provinceChanged);
  field('city').addEventListener('change', cityChanged);
  retry().addEventListener('click', () => { if (retryAction) retryAction(); });
  window.CoopVoteAddress = { reset, read };
})();
