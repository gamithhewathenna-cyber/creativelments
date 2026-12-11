/* Creative Elements — Packages page (/packages/) */
(() => {
  const modal = document.getElementById('pkgModal');
  const form  = document.getElementById('pkgEnquiryForm');
  if (!modal || !form) return;

  const success       = document.getElementById('pkgFormSuccess');
  const error         = document.getElementById('pkgFormError');
  const packageSelect = document.getElementById('pkg-package');
  const selectedBox   = document.getElementById('pkgSelected');
  const captchaImage  = document.getElementById('pkgCaptchaImage');
  const captchaInput  = document.getElementById('pkg-captcha');
  const submitBtn     = form.querySelector('[type=submit]');
  const submitLabel   = submitBtn.textContent;
  let lastTrigger = null;

  // ---- Word verification (same /captcha.php challenge as the contact form) ----
  const refreshCaptcha = () => {
    captchaImage.src = '/captcha.php?t=' + Date.now();
    captchaInput.value = '';
  };
  document.getElementById('pkgCaptchaRefresh').addEventListener('click', refreshCaptcha);

  // ---- Selected package summary in the info panel ----
  const updateSelected = () => {
    const option = packageSelect.selectedOptions[0];
    if (!option || !option.value) { selectedBox.hidden = true; return; }
    document.getElementById('pkgSelectedName').textContent  = option.textContent.split(' — ')[0];
    document.getElementById('pkgSelectedPrice').textContent = option.dataset.price || '';
    selectedBox.hidden = false;
  };
  packageSelect.addEventListener('change', updateSelected);

  // ---- Open / close (same behaviour as the site's contact popup) ----
  const openModal = (packageSlug, trigger) => {
    lastTrigger = trigger || null;
    success.style.display = 'none';
    error.style.display   = 'none';
    packageSelect.value = packageSlug || '';
    updateSelected();
    if (!captchaImage.getAttribute('src')) refreshCaptcha();

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('pkg-name').focus({ preventScroll: true }), 50);
  };

  const closeModal = () => {
    modal.classList.remove('open');
    document.body.style.overflow = '';
    if (lastTrigger) lastTrigger.focus({ preventScroll: true });
  };

  document.querySelectorAll('[data-enquire]').forEach((btn) => {
    btn.addEventListener('click', () => openModal(btn.dataset.enquire, btn));
  });
  document.getElementById('pkgModalClose').addEventListener('click', closeModal);
  modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && modal.classList.contains('open')) closeModal();
  });

  // Arriving from a service page's "Talk to Our Team" (/packages/?enquire=seo):
  // open the form with that package already selected.
  const requested = new URLSearchParams(location.search).get('enquire');
  if (requested && [...packageSelect.options].some((o) => o.value === requested)) {
    const card = document.getElementById('package-' + requested);
    openModal(requested, card ? card.querySelector('[data-enquire]') : null);
  }

  // ---- Validation (the server repeats every check — this is only for a friendlier form) ----
  const rules = {
    full_name:     (v) => v.length >= 2 || 'Please enter your full name.',
    business_name: (v) => v.length >= 2 || 'Please enter your business name.',
    email:         (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Please enter a valid email address.',
    phone:         (v) => v.replace(/\D/g, '').length >= 7 || 'Please enter a valid contact number.',
    country:       (v) => v.length >= 2 || 'Please enter your country.',
    website:       (v) => v === '' || /^(https?:\/\/)?[^\s.]+\.[^\s]{2,}$/i.test(v) || 'Please enter a valid website address, or leave it blank.',
    package:       (v) => v !== '' || 'Please select a package.',
    captcha:       (v) => v.length > 0 || 'Please type the word shown.',
  };

  const validateField = (input) => {
    const result = rules[input.name](input.value.trim());
    const message = result === true ? '' : result;
    const group = input.closest('.form-group');
    group.classList.toggle('has-error', !!message);
    group.querySelector('.pkg-field-error').textContent = message;
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
    return !message;
  };

  Object.keys(rules).forEach((name) => {
    const input = form.elements[name];
    input.addEventListener('blur', () => { if (input.value.trim() !== '') validateField(input); });
    ['input', 'change'].forEach((evt) => input.addEventListener(evt, () => {
      if (input.closest('.has-error')) validateField(input);
    }));
  });

  const showError = (message) => {
    error.textContent = message;
    error.style.display = 'block';
    error.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  };

  // ---- Submit ----
  form.addEventListener('submit', async (e) => {
    e.preventDefault();
    success.style.display = 'none';
    error.style.display   = 'none';

    let firstInvalid = null;
    Object.keys(rules).forEach((name) => {
      const input = form.elements[name];
      if (!validateField(input) && !firstInvalid) firstInvalid = input;
    });
    if (firstInvalid) { firstInvalid.focus(); return; }

    const endpoint = form.dataset.endpoint || '/packages/';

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
        updateSelected();
        success.style.display = 'block';
        success.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      } else {
        showError(data.message || 'Something went wrong. Please try again.');
      }
    } catch {
      showError('Network error. Please try again.');
    } finally {
      submitBtn.disabled = false;
      submitBtn.textContent = submitLabel;
      refreshCaptcha(); // every attempt uses up the word
    }
  });
})();
