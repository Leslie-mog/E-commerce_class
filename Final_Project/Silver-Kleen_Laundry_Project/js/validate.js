/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial suggestions for inline field messages, whitespace collapsing, and file-size checks that mirror the server.
 *
 * Independently developed:
 * - Ghana phone, person name, and password rules kept in step with the PHP validators.
 * - Sunday closure on the drop-off date, and forms that still submit when JavaScript is off.
 */
/*
 * Silver Kleen – client-side validation and page behaviour.
 *
 * Validation is layered: HTML attributes (required, type, min/max…) work even with JavaScript off,
 * this file adds clear inline messages, and every rule is enforced again in PHP on the server.
 */
(function () {
  'use strict';

  // Rules shared with the PHP validators in core/core.php.
  const RULES = {
    'person-name': {
      test: (v) => /^[A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ .'-]*[A-Za-zÀ-ÖØ-öø-ÿ.]$/.test(v) && v.replace(/[^A-Za-zÀ-ÖØ-öø-ÿ]/g, '').length >= 2,
      message: 'Use letters only (spaces, apostrophes and hyphens are fine).'
    },
    'phone-gh': {
      test: (v) => /^(\+233|0)[2-5][0-9]{8}$/.test(v.replace(/[\s-]/g, '')),
      message: 'Enter a Ghana number such as 024 123 4567 or +233 24 123 4567.'
    },
    password: {
      test: (v) => v.length >= 8 && v.length <= 72 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v) && v === v.trim(),
      message: 'Use 8–72 characters with an uppercase letter, a lowercase letter and a number (no spaces at the ends).'
    },
    label: {
      test: (v) => /^[\p{L}0-9][\p{L}0-9 &'(),./+-]*$/u.test(v) && /\p{L}/u.test(v),
      message: 'Use letters, numbers and simple punctuation, starting with a letter or number.'
    },
    search: { test: () => true, message: '' }
  };
  const EMAIL = /^[^\s@]+@[^\s@]+\.[A-Za-z]{2,}$/;
  const TEXT_TYPES = ['text', 'search', 'email', 'tel', ''];

  /** Collapses runs of whitespace and trims, mirroring clean_text() in PHP. */
  function normalise(value) {
    return value.replace(/\s+/g, ' ').trim();
  }

  function formatBytes(bytes) {
    return bytes >= 1048576 ? Math.round(bytes / 1048576) + ' MB' : Math.round(bytes / 1024) + ' KB';
  }

  /** Returns an error message for one field, or '' when it is valid. */
  function check(field) {
    const d = field.dataset;
    const type = (field.getAttribute('type') || '').toLowerCase();
    if (field.disabled || ['hidden', 'submit', 'button'].includes(type)) return '';

    if (type === 'radio') {
      if (!field.required) return '';
      const group = field.form.querySelectorAll('input[type="radio"][name="' + CSS.escape(field.name) + '"]');
      return [...group].some((r) => r.checked) ? '' : (d.msgRequired || 'Choose an option.');
    }

    if (type === 'file') {
      const files = [...field.files];
      if (field.required && files.length === 0) return d.msgRequired || 'Choose a file.';
      const accept = (field.accept || '').split(',').map((s) => s.trim()).filter(Boolean);
      for (const file of files) {
        if (accept.length && !accept.includes(file.type)) return '“' + file.name + '” is not an allowed file type.';
        if (d.maxBytes && file.size > Number(d.maxBytes)) return '“' + file.name + '” is larger than ' + formatBytes(Number(d.maxBytes)) + '.';
      }
      return '';
    }

    const isText = field.tagName === 'TEXTAREA' || (field.tagName === 'INPUT' && TEXT_TYPES.includes(type));
    const raw = field.value;
    const value = type === 'password' ? raw : (isText ? normalise(raw) : raw.trim());

    if (value === '') {
      if (field.required) return d.msgRequired || (raw !== '' ? 'This field cannot be only spaces.' : 'This field is required.');
      return '';
    }

    const min = field.getAttribute('minlength');
    const max = field.getAttribute('maxlength');
    if (min && value.length < Number(min)) return 'Use at least ' + min + ' characters.';
    if (max && value.length > Number(max)) return 'Use at most ' + max + ' characters.';

    if (type === 'email' && !EMAIL.test(value)) return d.msgType || 'Enter a valid email address, for example name@example.com.';

    if (type === 'number') {
      if (!/^-?\d+(\.\d+)?$/.test(value)) return d.msgType || 'Enter a number.';
      const n = Number(value);
      if (field.min !== '' && n < Number(field.min)) return d.msgRange || 'Must be at least ' + field.min + '.';
      if (field.max !== '' && n > Number(field.max)) return d.msgRange || 'Must be at most ' + field.max + '.';
      const step = field.getAttribute('step');
      if (step && step !== 'any') {
        const decimals = (step.split('.')[1] || '').length;
        if ((value.split('.')[1] || '').length > decimals) return decimals ? 'Use at most ' + decimals + ' decimal places.' : 'Use a whole number.';
      }
    }

    if (type === 'date') {
      if (!/^\d{4}-\d{2}-\d{2}$/.test(value) || isNaN(Date.parse(value))) return 'Choose a valid date.';
      if (field.min && value < field.min) return 'Choose a date from ' + field.min + ' onwards.';
      if (field.max && value > field.max) return 'Choose a date on or before ' + field.max + '.';
      if (d.closedDays !== undefined) {
        const day = new Date(value + 'T12:00:00').getDay();
        if (d.closedDays.split(',').includes(String(day))) return 'We are closed on Sundays. Choose Monday to Saturday.';
      }
    }

    if (d.rule && RULES[d.rule] && !RULES[d.rule].test(value)) return d.msgRule || RULES[d.rule].message;

    if (d.match) {
      const other = field.form.querySelector('[name="' + CSS.escape(d.match) + '"]');
      if (other && other.value !== raw) return 'The passwords do not match.';
    }
    return '';
  }

  /** Shows or clears the inline message under a field. */
  function show(field, message) {
    const holder = field.closest('.field') || field.closest('label') || field.parentElement;
    let note = holder.querySelector(':scope > .field-error');
    if (field.type === 'radio') field = field.closest('.choice-list') || field;
    if (message) {
      if (!note) {
        note = document.createElement('small');
        note.className = 'field-error';
        note.id = 'err-' + Math.random().toString(36).slice(2, 9);
        holder.appendChild(note);
      }
      note.textContent = message;
      field.setAttribute('aria-invalid', 'true');
      field.setAttribute('aria-errormessage', note.id);
    } else {
      if (note) note.remove();
      field.removeAttribute('aria-invalid');
    }
  }

  function fieldsOf(form) {
    return [...form.elements].filter((el) => ['INPUT', 'SELECT', 'TEXTAREA'].includes(el.tagName));
  }

  /** Validates a whole form; focuses the first problem. Returns true when everything passes. */
  function validateForm(form) {
    let first = null;
    const seenRadios = new Set();
    for (const field of fieldsOf(form)) {
      if (field.type === 'radio') {
        if (seenRadios.has(field.name)) continue;
        seenRadios.add(field.name);
      }
      const message = check(field);
      show(field, message);
      if (message && !first) first = field;
    }
    if (first) {
      first.focus({ preventScroll: false });
      return false;
    }
    return true;
  }

  // Our messages replace the browser's own bubbles once JavaScript is running.
  document.querySelectorAll('form[data-validate]').forEach((form) => form.setAttribute('novalidate', ''));

  // Capture phase: runs before any AJAX submit handler, so invalid data is never sent.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.matches('[data-validate]') && !validateForm(form)) {
      event.preventDefault();
      event.stopImmediatePropagation();
      return;
    }
    // Tidy whitespace before sending (passwords are left exactly as typed).
    fieldsOf(form).forEach((f) => {
      if ((f.tagName === 'TEXTAREA' || TEXT_TYPES.includes((f.getAttribute('type') || '').toLowerCase())) && f.tagName !== 'SELECT') f.value = normalise(f.value);
    });
    // Prevent double submissions on normal (non-AJAX) forms.
    if (!form.matches('[data-ajax], [data-ajax-cart], [data-catalog-form]')) {
      if (form.dataset.submitting) { event.preventDefault(); return; }
      form.dataset.submitting = 'true';
      const button = form.querySelector('[type="submit"], button:not([type])');
      if (button) { button.disabled = true; button.dataset.label = button.textContent; button.textContent = 'Please wait…'; }
    }
  }, true);

  // Live feedback once the user leaves a field, and again as they correct it.
  document.addEventListener('focusout', (event) => {
    const field = event.target;
    const form = field.form;
    if (!form || !form.matches('[data-validate]') || !['INPUT', 'TEXTAREA', 'SELECT'].includes(field.tagName)) return;
    if (field.value !== '' || field.hasAttribute('aria-invalid')) show(field, check(field));
  });
  document.addEventListener('input', (event) => {
    const field = event.target;
    if (field.hasAttribute && field.hasAttribute('aria-invalid')) show(field, check(field));
    if (field.dataset && field.dataset.counter !== undefined) updateCounter(field);
  });
  document.addEventListener('change', (event) => {
    const field = event.target;
    if (field.form && field.form.matches('[data-validate]') && (field.type === 'file' || field.type === 'radio' || field.tagName === 'SELECT' || field.type === 'date')) show(field, check(field));
  });

  // Character counters for long text areas.
  function updateCounter(field) {
    let counter = field.parentElement.querySelector('.char-count');
    if (!counter) { counter = document.createElement('small'); counter.className = 'char-count'; field.after(counter); }
    counter.textContent = field.value.length + ' / ' + field.maxLength;
  }
  document.querySelectorAll('[data-counter]').forEach(updateCounter);

  // Restore buttons if the page is shown again from the back/forward cache.
  window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach((form) => {
      delete form.dataset.submitting;
      const button = form.querySelector('[data-label]');
      if (button) { button.disabled = false; button.textContent = button.dataset.label; }
    });
  });

  // Confirmation for destructive forms that are not handled by AJAX.
  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.dataset.confirm && !form.matches('[data-ajax]') && !window.confirm(form.dataset.confirm)) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);

  // Mobile menu.
  const toggle = document.querySelector('.menu-toggle');
  const nav = document.getElementById('main-nav');
  if (toggle && nav) {
    const setOpen = (open) => {
      document.body.classList.toggle('menu-open', open);
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    };
    toggle.addEventListener('click', () => setOpen(!document.body.classList.contains('menu-open')));
    nav.addEventListener('click', (event) => { if (event.target.closest('a')) setOpen(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });
    window.matchMedia('(min-width: 961px)').addEventListener('change', (mq) => { if (mq.matches) setOpen(false); });
  }

  // Dismissible flash messages (errors stay until closed; successes fade after a while).
  document.querySelectorAll('.flash').forEach((flash) => {
    flash.querySelector('.flash-close')?.addEventListener('click', () => flash.remove());
    if (flash.classList.contains('flash-success')) setTimeout(() => flash.classList.add('is-leaving'), 6000);
    flash.addEventListener('transitionend', () => { if (flash.classList.contains('is-leaving')) flash.remove(); });
  });

  // Paystack inline checkout (payment page only).
  const payButton = document.getElementById('paystack-button');
  if (payButton && window.SilverKleenPayment) {
    payButton.addEventListener('click', () => {
      const cfg = window.SilverKleenPayment;
      if (!window.PaystackPop) { alert('Paystack could not load. Check your connection or choose Pay at the counter.'); return; }
      payButton.disabled = true;
      payButton.textContent = 'Opening Paystack…';
      const handler = new PaystackPop();
      const done = (tx) => {
        payButton.textContent = 'Confirming payment…';
        window.location.href = cfg.callbackUrl + '?ref=' + encodeURIComponent(tx.reference);
      };
      const cancelled = () => { payButton.disabled = false; payButton.textContent = 'Try paying again'; };
      // Both callback names are passed so this works with Paystack inline v1 and v2.
      handler.newTransaction({
        key: cfg.publicKey, email: cfg.email, currency: 'GHS', amount: cfg.amount,
        callback: done, onSuccess: done, onClose: cancelled, onCancel: cancelled
      });
    });
  }

  // Image slideshows: the homepage hero arch and any section with several admin images.
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const groups = [...document.querySelectorAll('[data-slideshow], .orbit-portrait')];
  groups.forEach((group, groupIndex) => {
    const slides = [...group.querySelectorAll('img.hero-slide')];
    if (slides.length < 2 || reduceMotion) return;
    let current = 0;
    setTimeout(() => setInterval(() => {
      slides[current].classList.remove('is-active');
      current = (current + 1) % slides.length;
      slides[current].classList.add('is-active');
    }, 6000), groupIndex * 900); // stagger so sections don't all change at once
  });

  // Live preview of chosen images before uploading (admin forms).
  document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.type !== 'file' || !(input.matches('[data-preview]') || input.dataset.previewTarget)) return;
    const images = [...input.files].filter((f) => f.type.startsWith('image/'));
    if (input.dataset.previewTarget) {
      const target = document.querySelector(input.dataset.previewTarget);
      if (!target || !images[0]) return;
      let img = target.querySelector('img');
      if (!img) { img = document.createElement('img'); target.prepend(img); target.querySelector('.service-initial')?.remove(); }
      img.src = URL.createObjectURL(images[0]);
      return;
    }
    let strip = input.parentElement.querySelector('.preview-strip');
    if (!strip) { strip = document.createElement('div'); strip.className = 'preview-strip'; input.after(strip); }
    strip.innerHTML = '';
    images.slice(0, 12).forEach((file) => {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      img.alt = file.name;
      strip.appendChild(img);
    });
  });

  // Customers: tap a service photo to see it larger.
  document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-zoom]');
    if (!trigger) return;
    let dialog = document.getElementById('photo-viewer');
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.id = 'photo-viewer';
      dialog.className = 'photo-viewer';
      dialog.innerHTML = '<button type="button" class="photo-viewer-close" aria-label="Close photo">×</button><img alt=""><p></p>';
      document.body.appendChild(dialog);
      dialog.addEventListener('click', (e) => { if (e.target === dialog || e.target.closest('.photo-viewer-close')) dialog.close(); });
    }
    dialog.querySelector('img').src = trigger.dataset.zoom;
    dialog.querySelector('img').alt = trigger.dataset.caption || '';
    dialog.querySelector('p').textContent = trigger.dataset.caption || '';
    dialog.showModal();
  });

  // Expose the validator for cart.js.
  window.SilverKleenValidate = validateForm;
})();
