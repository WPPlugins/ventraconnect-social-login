/* Admin JS for VentraConnect Social Login */
(function(){
  function decodeIconPayload(encoded){
    if (!encoded) { return ''; }
    try {
      return decodeURIComponent(escape(atob(encoded)));
    } catch (e) {
      try { return atob(encoded); } catch (err) { return ''; }
    }
  }

  // Determine current provider from the first checked providers[] checkbox
  function getCurrentProvider(){
    const checked = document.querySelector('input[name="ventraconnect_sl_settings[providers][]"]:checked');
    return checked ? checked.value : (window.wscDefaultProvider || 'google');
  }

  function updatePreviewAndPanes() {
    const provider = getCurrentProvider();
    // Subtab panes per provider
    document.querySelectorAll('.wsc-subtab-panes').forEach(container => {
      const activeTab = container.previousElementSibling ? container.previousElementSibling.querySelector('.wsc-subtab.is-active') : null;
      const type = activeTab ? activeTab.getAttribute('data-type') : 'getting-started';
      container.querySelectorAll('.wsc-subtab-pane').forEach(pane => {
        const match = pane.getAttribute('data-provider') === provider && pane.getAttribute('data-type') === type;
        pane.classList.toggle('is-active', match);
        pane.style.display = match ? '' : 'none';
      });
    });
    // Update preview button
    const previewBtn = document.querySelector('.wsc-preview .wsc-buttons a.wsc-button');
    const previewImg = previewBtn ? previewBtn.querySelector('img') : null;
    const previewSpan = previewBtn ? previewBtn.querySelector('span') : null;
    if (previewBtn && previewImg && previewSpan) {
      const slug = provider;
      previewBtn.classList.remove('wsc-button-google','wsc-button-facebook','wsc-button-twitch','wsc-button-reddit');
      previewBtn.classList.add('wsc-button-' + slug);
      previewImg.src = (window.wscAssetsBase || '') + 'assets/img/provider-icons/' + slug + '.svg';
      previewSpan.textContent = 'Continue with ' + slug.charAt(0).toUpperCase() + slug.slice(1);
    }
  }

  // Listen to providers[] checkbox changes
  document.querySelectorAll('input[name="ventraconnect_sl_settings[providers][]"]').forEach(cb => {
    cb.addEventListener('change', updatePreviewAndPanes);
  });
  // Initial
  updatePreviewAndPanes();
  // Copy buttons (robust: prefer closest code in same row)
  // Robust copy handler: delegated + container-first lookup
document.addEventListener('click', async function (e) {
  const btn = e.target.closest('.wsc-copy');
  if (!btn) return;
  e.preventDefault();

  // Scope search to the nearest container first
  const container = btn.closest('.wsc-row, .wsc-card, .wrap') || document;

  const sel = btn.getAttribute('data-copy');
  let target = null;

  if (sel) {
    // Try inside container first, then global as fallback
    target = container.querySelector(sel) || document.querySelector(sel);
  }
  if (!target) {
    target = container.querySelector('code, input[type="text"], textarea');
  }
  if (!target) return;

  // Get text (CODE nodes decode &amp; → & via textContent)
  const text =
    (target.dataset && target.dataset.copySource) ||
    (target.tagName === 'INPUT' || target.tagName === 'TEXTAREA'
      ? (target.value || '')
      : (target.textContent || '')).trim();

  if (!text) return;

  try {
    await navigator.clipboard.writeText(text);
    const old = btn.textContent;
    btn.textContent = btn.getAttribute('data-copied-label') || 'Copied';
    btn.classList.add('copied');
    setTimeout(() => {
      btn.textContent = btn.getAttribute('data-label') || old || 'Copy';
      btn.classList.remove('copied');
    }, 1500);
  } catch {
    // Fallback for old browsers
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    document.execCommand('copy');
    document.body.removeChild(ta);
  }
});

  // Help toggle
  document.querySelectorAll('.wsc-help-toggle').forEach(t => {
    t.addEventListener('click', function(e){ e.preventDefault(); const id = this.getAttribute('aria-controls'); const panel = document.getElementById(id); if (!panel) return; const open = panel.style.display !== 'none'; panel.style.display = open ? 'none' : 'block'; this.setAttribute('aria-expanded', String(!open)); });
  });

  // Provider sub-tabs
  document.querySelectorAll('.wsc-subtabs').forEach(subtabs => {
    const tabs = subtabs.querySelectorAll('.wsc-subtab');
    const container = subtabs.nextElementSibling; // panes wrapper
    function activate(tab){
      tabs.forEach(x=>x.classList.remove('is-active'));
      tab.classList.add('is-active');
      const type = tab.getAttribute('data-type');
      const provider = getCurrentProvider();
      container.querySelectorAll('.wsc-subtab-pane').forEach(pane => {
        const match = pane.getAttribute('data-provider') === provider && pane.getAttribute('data-type') === type;
        pane.classList.toggle('is-active', match);
        pane.style.display = match ? '' : 'none';
      });
    }
    tabs.forEach(t=>t.addEventListener('click', function(e){ e.preventDefault(); activate(this); }));
    // initial
    const current = subtabs.querySelector('.wsc-subtab.is-active') || tabs[0];
    if (current) activate(current);
  });

  // Providers grid: open Getting Started
  function selectProvider(slug){
    window.wscDefaultProvider = slug;
    // Switch to Providers tab if present
    const nav = document.querySelector('.nav-tab[href="#wsc-tab-providers"]');
    if (nav) { nav.click(); }
    // Activate Getting Started for that provider
    document.querySelectorAll('#wsc-tab-providers .wsc-subtabs .wsc-subtab').forEach(t=>{
      t.classList.toggle('is-active', t.getAttribute('data-type')==='getting-started');
    });
    const container = document.querySelector('#wsc-tab-providers .wsc-subtab-panes');
    if (container){
      container.querySelectorAll('.wsc-subtab-pane').forEach(pane => {
        const match = pane.getAttribute('data-provider') === slug && pane.getAttribute('data-type') === 'getting-started';
        pane.classList.toggle('is-active', match);
        pane.style.display = match ? '' : 'none';
      });
    }
  }
  window.wscSelectProvider = selectProvider;
  document.querySelectorAll('.wsc-provider-card .get-started').forEach(btn => {
    btn.addEventListener('click', function(e){ e.preventDefault(); selectProvider(this.getAttribute('data-provider')); });
  });
  document.querySelectorAll('.wsc-provider-card .configure').forEach(btn => {
    btn.addEventListener('click', function(e){
      // Navigate to deep configuration page (server-rendered)
      const slug = this.getAttribute('data-provider');
      const url = new URL(window.location.href);
      url.searchParams.set('view', 'provider');
      url.searchParams.set('provider', slug);
      window.location.href = url.toString();
      e.preventDefault();
    });
  });

  // Remove legacy inline Provider Setup row on General tab
  const generalProviderRow = document.querySelector('#wsc-tab-general .wsc-subtabs');
  if (generalProviderRow) {
    const tr = generalProviderRow.closest('tr');
    if (tr && tr.parentNode) tr.parentNode.removeChild(tr);
  }

  // New Providers dashboard: left list toggles right pane
  function activateProvider(slug){
    // Sidebar active state
    document.querySelectorAll('.wsc-provider-item').forEach(it => {
      it.classList.toggle('is-active', it.getAttribute('data-provider') === slug);
    });
    // Panes
    document.querySelectorAll('.wsc-provider-pane').forEach(pane => {
      pane.classList.toggle('is-active', pane.getAttribute('data-provider') === slug);
    });
    // Update URL (no reload)
    try {
      const url = new URL(window.location.href);
      url.searchParams.set('provider', slug);
      window.history.replaceState({}, '', url.toString());
    } catch (e) {}
  }
  document.querySelectorAll('.wsc-provider-item').forEach(btn => {
    btn.addEventListener('click', function(){ activateProvider(this.getAttribute('data-provider')); });
  });

  // Reflect Active toggle into left status dot in real time
  document.querySelectorAll('.wsc-provider-pane .wsc-switch-input').forEach(input => {
    input.addEventListener('change', function(){
      const slug = this.closest('.wsc-provider-pane').getAttribute('data-provider');
      const dot = document.querySelector('.wsc-provider-item[data-provider="' + slug + '"] .wsc-dot');
      if (!dot) return;
      dot.classList.toggle('active', this.checked);
      dot.classList.toggle('inactive', !this.checked);
    });
  });

  // Persist active top tab and provider across page reload
  function setActiveTab(id){
    const tabs = Array.from(document.querySelectorAll('.nav-tab'));
    const panes = Array.from(document.querySelectorAll('.wsc-tab'));
    tabs.forEach(t => t.classList.toggle('nav-tab-active', t.getAttribute('href') === '#' + id));
    panes.forEach(p => p.classList.toggle('is-active', p.id === id));
    try { localStorage.setItem('wscActiveTab', id); } catch(e) {}
  }
  // Hook nav clicks
  document.querySelectorAll('.nav-tab').forEach(t => {
    t.addEventListener('click', function(e){ e.preventDefault(); const id = this.getAttribute('href').slice(1); setActiveTab(id); });
  });

  // --- Button Style live preview (per provider) ---
  function findPreviewAnchor(fromEl){
    let root = fromEl.closest('.wsc-provider-pane') || fromEl.closest('.wsc-card') || document;
    return root.querySelector('a.vcs-btn');
  }
  function updateProviderPreviewTheme(anchor, themeValue){
    if (!anchor) return;
    anchor.setAttribute('data-theme', themeValue);
    const iconWrap = anchor.querySelector('.vcs-btn__icon');
    if (!iconWrap) return;
    const encodedIcon = anchor.getAttribute('data-icon-' + themeValue);
    if (encodedIcon !== null) {
      const decoded = decodeIconPayload(encodedIcon);
      if (decoded) {
        iconWrap.innerHTML = decoded;
      }
    }
  }
  function syncThemeOverride(toggle){
    const provider = toggle.getAttribute('data-provider') || '';
    const card = toggle.closest('.wsc-card');
    if (!provider || !card) return;
    const radios = card.querySelectorAll('.vcs-provider-theme[data-provider="' + provider + '"]');
    const active = toggle.checked && !toggle.disabled;
    radios.forEach(radio => {
      radio.disabled = !active;
      if (!active) {
        radio.setAttribute('aria-disabled', 'true');
      } else {
        radio.removeAttribute('aria-disabled');
      }
    });
    const previewAnchor = findPreviewAnchor(toggle);
    const globalTheme = toggle.getAttribute('data-global-theme') || 'light';
    const savedThemeAttr = toggle.getAttribute('data-saved-theme') || '';
    if (!active) {
      updateProviderPreviewTheme(previewAnchor, globalTheme);
      return;
    }
    let targetTheme = savedThemeAttr || globalTheme;
    let checkedRadio = card.querySelector('.vcs-provider-theme[data-provider="' + provider + '"]:checked');
    if (checkedRadio && savedThemeAttr && checkedRadio.value !== savedThemeAttr) {
      const savedRadio = Array.from(radios).find(r => r.value === savedThemeAttr);
      if (savedRadio) {
        savedRadio.checked = true;
        checkedRadio = savedRadio;
      }
    }
    if (!checkedRadio) {
      checkedRadio = Array.from(radios).find(r => r.value === targetTheme);
    }
    if (!checkedRadio && radios.length) {
      checkedRadio = radios[0];
      checkedRadio.checked = true;
    }
    if (checkedRadio) {
      targetTheme = checkedRadio.value;
    }
    toggle.setAttribute('data-saved-theme', targetTheme);
    updateProviderPreviewTheme(previewAnchor, targetTheme);
  }
  document.addEventListener('change', function(e){
    const themeInput = e.target.closest('.vcs-provider-theme');
    if (themeInput && !themeInput.disabled) {
      const a = findPreviewAnchor(themeInput);
      updateProviderPreviewTheme(a, themeInput.value);
      const wrap = themeInput.closest('.wsc-card');
      const toggle = wrap ? wrap.querySelector('.vcs-provider-theme-override[data-provider="' + themeInput.dataset.provider + '"]') : null;
      if (toggle) {
        toggle.setAttribute('data-saved-theme', themeInput.value);
      }
    }
    const overrideToggle = e.target.closest('.vcs-provider-theme-override');
    if (overrideToggle) {
      syncThemeOverride(overrideToggle);
    }
  });
  document.querySelectorAll('.vcs-provider-theme-override').forEach(syncThemeOverride);
  document.addEventListener('input', function(e){
    const textInput = e.target.closest('.vcs-provider-text');
    if (textInput && !textInput.disabled) {
      const a = findPreviewAnchor(textInput);
      if (a) {
        const lbl = a.querySelector('.vcs-btn__label');
        if (lbl) lbl.textContent = textInput.value || lbl.textContent;
        if (a.classList.contains('vcs-btn--compact')) {
          a.setAttribute('aria-label', textInput.value || '');
        }
      }
    }
  });
  // On load, restore last tab
  try {
    const saved = localStorage.getItem('wscActiveTab');
    if (saved && document.getElementById(saved)) { setActiveTab(saved); }
  } catch(e) {}
  // Before submit from provider pane, lock tab+provider so reload stays on Providers
  document.querySelectorAll('.wsc-save-provider').forEach(btn => {
    btn.addEventListener('click', function(){
      try {
        localStorage.setItem('wscActiveTab', 'wsc-tab-providers');
        const slug = this.getAttribute('data-provider') || '';
        if (slug) localStorage.setItem('wscProvider', slug);
      } catch(e) {}
    });
  });
  // On load, if Providers tab is selected via localStorage, ensure correct provider pane is active
  try {
    const savedTab = localStorage.getItem('wscActiveTab');
    if (savedTab === 'wsc-tab-providers'){
      const pv = localStorage.getItem('wscProvider');
      if (pv) activateProvider(pv);
    }
  } catch(e) {}

  // jQuery UI Sortable for providers list (drag handle), init when Providers tab visible
  function initWscSortable(){
    if (!window.jQuery) return;
    (function($){
      const $list = $('.wsc-providers-list');
      if (!$list.length || !$list.is(':visible') || $list.data('sortable-inited')) return;
      if (!$.fn.sortable) return;
      $list.sortable({
        items: '> li',
        axis: 'y',
        tolerance: 'pointer',
        helper: 'clone',
        forcePlaceholderSize: true,
        placeholder: 'ui-sortable-placeholder',
        cancel: 'a, input, select, textarea, label',
        start: function(e, ui){ ui.placeholder.height(ui.item.outerHeight()); },
        update: function(){
          const order = $list.children('li').map(function(){ return $(this).data('provider'); }).get();
          const data = {
            action: 'ventraconnect_sl_save_provider_order',
            nonce: (window.VENTRACONNECT_SL_ADMIN && VENTRACONNECT_SL_ADMIN.nonce) || '',
            order: order
          };
          $.post((window.VENTRACONNECT_SL_ADMIN && VENTRACONNECT_SL_ADMIN.ajax_url) || (window.ajaxurl || ''), data);
        }
      });
      $list.data('sortable-inited', true);
      // Do not block Sortable mousedown; allow drag from full LI
    })(window.jQuery);
  }
  // Init if Providers tab is already active
  if (document.getElementById('wsc-tab-providers')?.classList.contains('is-active')){
    initWscSortable();
  }
  // Init when clicking Providers tab via our nav handler
  document.querySelectorAll('.nav-tab').forEach(t => {
    t.addEventListener('click', function(){
      const id = this.getAttribute('href').slice(1);
      if (id === 'wsc-tab-providers') setTimeout(initWscSortable, 0);
    });
  });

  // Inline Diagnostics: run and render inside the card
  if (window.jQuery){
    (function($){
      $(document).on('click', '.wsc-run-diag', function(e){
        e.preventDefault();
        const $btn = $(this);
        const url = $btn.data('url');
        const $wrap = $btn.closest('.wsc-card');
        const $outWrap = $wrap.find('.wsc-diag-results');
        const $pre = $wrap.find('.wsc-diag-pre');
        if (!$pre.length) return;
        $outWrap.show();
        $pre.text('Running diagnostics...');
        $.get(url, function(resp){
          if (resp && resp.success && resp.data && resp.data.lines){
            $pre.text(resp.data.lines.join('\n'));
          } else if (resp && resp.data && resp.data.message){
            $pre.text('Error: ' + resp.data.message);
          } else {
            $pre.text('Unexpected response.');
          }
        }).fail(function(){ $pre.text('Request failed.'); });
      });
    })(window.jQuery);
  }
  // (Removed) test email buttons for token-based flows — reserved for extensions
  if (window.jQuery){
    (function($){
      $(document).on('click', '.vcs-resync-bulk', function(e){
        e.preventDefault();
        const $btn = $(this);
        if ($btn.hasClass('is-running')) return;
        const ajaxUrl = (window.VENTRACONNECT_SL_ADMIN && VENTRACONNECT_SL_ADMIN.ajax_url) || (window.ajaxurl || '');
        if (!ajaxUrl) return;
        const provider = $btn.data('provider') || '';
        const nonce = $btn.data('nonce') || '';
        const $wrap = $btn.closest('.wsc-resync-tools');
        const $out = $wrap.find('.vcs-resync-output');
        const $pre = $out.find('pre');
        const original = $btn.text();
        const reset = () => { $btn.removeClass('is-running').prop('disabled', false).text(original); };
        $btn.addClass('is-running').prop('disabled', true).text('Resyncing...');
        $out.show();
        $pre.text('Preparing dry-run...');
        $.post(ajaxUrl, { action: 'ventraconnect_sl_profile_resync_bulk', nonce: nonce, provider: provider, dry_run: 1 }).done(function(resp){
          if (!resp || !resp.success || !resp.data) {
            $pre.text((resp && resp.data && resp.data.message) ? resp.data.message : 'Dry-run failed.');
            reset();
            return;
          }
          const total = resp.data.total || 0;
          if (!total) {
            $pre.text('Nothing to resync for this provider.');
            reset();
            return;
          }
          $pre.text('Accounts queued: ' + total + '\nRunning batch...');
          $.post(ajaxUrl, { action: 'ventraconnect_sl_profile_resync_bulk', nonce: nonce, provider: provider, batch: 25 }).done(function(result){
            if (result && result.success && result.data) {
              const data = result.data;
              const processed = data.processed || 0;
              const skipped = data.skipped || 0;
              const remaining = data.remaining || 0;
              let text = 'Processed ' + processed + ' account(s).';
              if (skipped) {
                text += '\nSkipped ' + skipped + ' account(s) with no snapshot.';
              }
              text += remaining ? '\nRemaining (queued for next run): ' + remaining : '\nAll caught up.';
              $pre.text(text);
            } else {
              $pre.text((result && result.data && result.data.message) ? result.data.message : 'Bulk resync failed.');
            }
            reset();
          }).fail(function(){
            $pre.text('Bulk resync request failed.');
            reset();
          });
        }).fail(function(){
          $pre.text('Dry-run request failed.');
          reset();
        });
      });

      $(document).on('click', '.vcs-resync-user', function(e){
        e.preventDefault();
        const $btn = $(this);
        if ($btn.hasClass('is-running')) return;
        const ajaxUrl = window.ajaxurl || '';
        if (!ajaxUrl) return;
        const userId = parseInt($btn.data('user'), 10) || 0;
        if (!userId) return;
        const nonce = $btn.data('nonce') || '';
        const provider = $btn.data('provider') || '';
        const $out = $btn.closest('td').find('.vcs-resync-user-output');
        const original = $btn.text();
        const reset = () => { $btn.removeClass('is-running').prop('disabled', false).text(original); };
        $btn.addClass('is-running').prop('disabled', true).text('Resyncing...');
        $out.show().text('Running resync...');
        $.post(ajaxUrl, { action: 'ventraconnect_sl_profile_resync', nonce: nonce, user_id: userId, provider: provider }).done(function(resp){
          if (resp && resp.success && resp.data) {
            const data = resp.data;
            const fields = (data.fields && data.fields.length) ? data.fields.join(', ') : 'No fields changed';
            const when = data.synced_at || '';
            $out.text('Resync complete. Fields: ' + fields + (when ? ' (at ' + when + ')' : ''));
          } else {
            $out.text((resp && resp.data && resp.data.message) ? resp.data.message : 'Resync failed.');
          }
        }).fail(function(){
          $out.text('Resync request failed.');
        }).always(function(){
          reset();
        });
      });
    })(window.jQuery);
  }
})();
