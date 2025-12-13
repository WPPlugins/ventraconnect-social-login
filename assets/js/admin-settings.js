// Admin Settings behaviors for VentraConnect Social Login

// Settings tabs: switch panes and toggle Save button visibility.
(function(){
  if (typeof document === 'undefined') { return; }
  const tabs = document.querySelectorAll('.nav-tab');
  const panes = document.querySelectorAll('.wsc-tab');
  const navWrap = document.querySelector('.nav-tab-wrapper');

  function activate(tab){
    if (!tab) return;
    tabs.forEach(function(x){ x.classList.remove('nav-tab-active'); });
    panes.forEach(function(p){ p.classList.remove('is-active'); });
    tab.classList.add('nav-tab-active');
    const target = document.querySelector(tab.getAttribute('href'));
    if (target) { target.classList.add('is-active'); }

    // Toggle Save button: only show on General
    const save = document.getElementById('wsc-save-actions');
    if (save) {
      const href = tab.getAttribute('href');
      const hide = (href !== '#wsc-tab-general');
      save.style.display = hide ? 'none' : '';
    }

    // No cross-group toggling needed; Woo/Comments use their own forms.
    // Reflect in URL hash without scroll jump
    if (window.history && history.replaceState) {
      try {
        const url = new URL(window.location.href);
        url.hash = tab.getAttribute('href');
        history.replaceState(null, '', url.toString());
      } catch (e) {
        // Older browsers may not support URL()
      }
    }
  }

  if (navWrap) {
    navWrap.addEventListener('click', function(e){
      const link = e.target.closest('.nav-tab');
      if (!link) { return; }
      e.preventDefault();
      activate(link);
    });
  } else {
    tabs.forEach(function(t){
      t.addEventListener('click', function(e){
        e.preventDefault();
        activate(this);
      });
    });
  }

  window.addEventListener('hashchange', function(){
    const link = document.querySelector('.nav-tab[href="' + window.location.hash + '"]');
    if (link) { activate(link); }
  });

  // The main form posts only General/Providers; other tabs include their own forms.
  // Activate tab from hash if present
  let initial = document.querySelector('.nav-tab.nav-tab-active');
  const hash = window.location.hash;
  if (hash) {
    const fromHash = document.querySelector('.nav-tab[href="' + hash + '"]');
    if (fromHash) { initial = fromHash; }
  }
  if (!initial && tabs.length) { initial = tabs[0]; }
  if (initial) { activate(initial); }
})();

// General tab: update admin previews when global theme changes.
(function(){
  if (typeof document === 'undefined') { return; }

  function decodeIconPayload(encoded){
    if (!encoded) { return ''; }
    try {
      return decodeURIComponent(escape(window.atob(encoded)));
    } catch (e) {
      try {
        return window.atob(encoded);
      } catch (err) {
        return '';
      }
    }
  }

  function updateGeneralPreviews(theme){
    document.querySelectorAll('.vcs-admin-general-preview a').forEach(function(a){
      if (!a) { return; }
      a.setAttribute('data-theme', theme);
      const iconWrap = a.querySelector('.vcs-btn__icon');
      if (!iconWrap) { return; }
      const encoded = a.getAttribute('data-icon-' + theme) || '';
      const decoded = decodeIconPayload(encoded) || '';
      if (decoded) {
        iconWrap.innerHTML = decoded;
      }
    });
  }

  const themeInputs = document.querySelectorAll('input[name="ventraconnect_sl_settings[global_theme]"]');
  themeInputs.forEach(function(r){
    r.addEventListener('change', function(){
      if (this.checked) {
        updateGeneralPreviews(this.value);
      }
    });
  });
  let initial = null;
  if (Array.prototype.find) {
    initial = Array.prototype.find.call(themeInputs, function(input){ return input.checked; });
  } else {
    for (let i = 0; i < themeInputs.length; i++) {
      if (themeInputs[i].checked) {
        initial = themeInputs[i];
        break;
      }
    }
  }
  if (initial) {
    updateGeneralPreviews(initial.value);
  }
})();

