/* Creative Elements — Packages page (/packages) */
(() => {
  const modal = document.getElementById('pkgModal');
  const form  = document.getElementById('pkgEnquiryForm');
  if (!modal || !form) return;

  const dialog         = modal.querySelector('.pkg-modal-dialog');
  const success        = document.getElementById('pkgFormSuccess');
  const status         = document.getElementById('pkgFormStatus');
  const packageSelect  = document.getElementById('pkg-package');
  const captchaImage   = document.getElementById('pkgCaptchaImage');
  const captchaInput   = document.getElementById('pkg-captcha');
  const submitBtn      = form.querySelector('.pkg-form-submit');
  const submitBtnHtml  = submitBtn.innerHTML;
  let lastTrigger = null;

  // ---- Word verification (same /captcha.php challenge as the contact form) ----
  const refreshCaptcha = () => {
    captchaImage.src = '/captcha.php?t=' + Date.now();
    captchaInput.value = '';
  };
  document.getElementById('pkgCaptchaRefresh').addEventListener('click', refreshCaptcha);

  // ---- Open / close ----
  const openModal = (packageSlug, trigger) => {
    lastTrigger = trigger || null;
    success.hidden = true;
    form.hidden = false;
    status.hidden = true;
    if (packageSlug !== undefined) packageSelect.value = packageSlug;
    if (!captchaImage.getAttribute('src')) refreshCaptcha();

    modal.hidden = false;
    document.body.classList.add('pkg-modal-open');
    requestAnimationFrame(() => modal.classList.add('open'));
    setTimeout(() => document.getElementById('pkg-name').focus({ preventScroll: true }), 50);
  };

  const closeModal = () => {
    modal.classList.remove('open');
    document.body.classList.remove('pkg-modal-open');
    setTimeout(() => { modal.hidden = true; }, 300);
    if (lastTrigger) lastTrigger.focus({ preventScroll: true });
  };

  document.querySelectorAll('[data-enquire]').forEach((btn) => {
    btn.addEventListener('click', () => openModal(btn.dataset.enquire, btn));
  });
  document.getElementById('pkgModalClose').addEventListener('click', closeModal);
  modal.querySelectorAll('[data-modal-close]').forEach((btn) => btn.addEventListener('click', closeModal));
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e) => {
    if (modal.hidden) return;
    if (e.key === 'Escape') closeModal();
    // Keep keyboard focus inside the popup while it's open
    if (e.key === 'Tab') {
      const focusable = dialog.querySelectorAll('button:not([hidden]), input:not([tabindex="-1"]), select, textarea, a[href]');
      const visible = Array.from(focusable).filter((el) => el.offsetParent !== null);
      if (!visible.length) return;
      const first = visible[0];
      const last  = visible[visible.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });

  // ---- Validation (the server repeats every check — this is only for a friendlier form) ----
  const rules = {
    full_name:     (v) => v.length >= 2   || 'Please enter your full name.',
    business_name: (v) => v.length >= 2   || 'Please enter your business name.',
    email:         (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Please enter a valid email address.',
    phone:         (v) => v.replace(/\D/g, '').length >= 7 || 'Please enter a valid contact number.',
    country:       (v) => v.length >= 2   || 'Please enter your country.',
    website:       (v) => v === '' || /^(https?:\/\/)?[^\s.]+\.[^\s]{2,}$/i.test(v) || 'Please enter a valid website address, or leave it blank.',
    package:       (v) => v !== ''        || 'Please select a package.',
    captcha:       (v) => v.length > 0    || 'Please type the word shown.',
  };

  const setFieldError = (input, message) => {
    const field = input.closest('.pkg-field');
    field.classList.toggle('has-error', !!message);
    field.querySelector('.pkg-field-error').textContent = message || '';
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
  };

  const validateField = (input) => {
    const rule = rules[input.name];
    if (!rule) return true;
    const result = rule(input.value.trim());
    setFieldError(input, result === true ? '' : result);
    return result === true;
  };

  Object.keys(rules).forEach((name) => {
    const input = form.elements[name];
    input.addEventListener('blur', () => { if (input.value.trim() !== '') validateField(input); });
    input.addEventListener('input', () => { if (input.closest('.has-error')) validateField(input); });
    input.addEventListener('change', () => { if (input.closest('.has-error')) validateField(input); });
  });

  const showStatus = (message, type) => {
    status.textContent = message;
    status.classList.toggle('is-info', type === 'info');
    status.hidden = false;
    status.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  };

  // ---- Submit ----
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    status.hidden = true;

    let firstInvalid = null;
    Object.keys(rules).forEach((name) => {
      const input = form.elements[name];
      if (!validateField(input) && !firstInvalid) firstInvalid = input;
    });
    if (firstInvalid) { firstInvalid.focus(); return; }

    // Frontend-approval phase: the enquiry handler is built in the backend phase.
    const endpoint = form.dataset.endpoint;
    if (!endpoint) {
      showStatus('Preview: the form is not connected yet. Enquiries will be saved and emailed once the backend is built.', 'info');
      return;
    }

    submitBtn.disabled = true;
    submitBtn.textContent = 'Sending…';
    try {
      const res  = await fetch(endpoint, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
      });
      const data = await res.json();
      if (data.ok) {
        form.reset();
        form.hidden = true;
        success.hidden = false;
        success.querySelector('button').focus({ preventScroll: true });
      } else {
        showStatus(data.message || 'Something went wrong. Please try again.');
      }
    } catch {
      showStatus('Network error. Please check your connection and try again.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.innerHTML = submitBtnHtml;
      refreshCaptcha(); // every attempt uses up the word
    }
  });
})();
