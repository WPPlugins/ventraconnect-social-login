// Frontend helper for positioning login buttons; token-based flows removed in free build
(function(){
  function positionLoginButtons(){
    const form = document.getElementById('loginform');
    if (!form) { return; }
    const buttons = form.querySelector('[data-vcs-login-buttons]');
    if (!buttons) { return; }
    const submitRow = form.querySelector('p.submit');
    if (!submitRow) { return; }
    let divider = form.querySelector('.vcs-login-divider[data-vcs-divider]');
    if (!divider) {
      const label = buttons.getAttribute('data-vcs-divider-label') || 'OR';
      divider = document.createElement('div');
      divider.className = 'vcs-login-divider';
      divider.setAttribute('data-vcs-divider', '1');
      divider.setAttribute('role', 'presentation');
      divider.innerHTML = `<span>${label}</span>`;
    }
    submitRow.insertAdjacentElement('afterend', divider);
    divider.insertAdjacentElement('afterend', buttons);
  }

  // Position social buttons after the register submit + any following note paragraphs
  function positionRegisterButtons(){
    const form = document.getElementById('registerform');
    if (!form) { return; }
    const buttons = form.querySelector('[data-vcs-login-buttons]');
    if (!buttons) { return; }
    // already positioned?
    if (buttons.__vcs_positioned) { return; }
    const submitRow = form.querySelector('p.submit');
    if (!submitRow) { return; }
    // find the last paragraph after submit (which includes the confirmation message)
    let ref = submitRow;
    let next = ref.nextElementSibling;
    // Keep moving forward through all paragraph elements that follow the submit button
    while ( next && next.tagName && next.tagName.toLowerCase() === 'p' ) {
      ref = next;
      next = ref.nextElementSibling;
    }
    // create divider if missing within this form
    let divider = form.querySelector('.vcs-login-divider[data-vcs-divider]');
    if (!divider) {
      const label = buttons.getAttribute('data-vcs-divider-label') || 'OR';
      divider = document.createElement('div');
      divider.className = 'vcs-login-divider';
      divider.setAttribute('data-vcs-divider', '1');
      divider.setAttribute('role', 'presentation');
      divider.innerHTML = `<span>${label}</span>`;
    }
    // insert after the reference node (submit + all note paragraphs including confirmation message)
    ref.insertAdjacentElement('afterend', divider);
    divider.insertAdjacentElement('afterend', buttons);
    buttons.__vcs_positioned = true;
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function(){ positionLoginButtons(); positionRegisterButtons(); });
  } else {
    positionLoginButtons();
    positionRegisterButtons();
  }
})();

