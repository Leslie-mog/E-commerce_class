/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the fetch wrapper, toast, and button lock so a form is not sent twice.
 *
 * Independently developed:
 * - Basket add, quantity, and remove update the badge and line totals without a reload.
 * - Catalogue search, filter, and sort, and admin saves, all fall back to a normal page load.
 */
/*
 * Silver Kleen – AJAX enhancements.
 *
 * Forms marked data-ajax / data-ajax-cart are sent with fetch() and answered with a toast,
 * so the page does not reload. Without JavaScript the same forms post normally and the
 * server answers with a flash message, so nothing depends on this file.
 */
(function () {
  'use strict';

  const toastRoot = document.createElement('div');
  toastRoot.className = 'toast-stack';
  toastRoot.setAttribute('aria-live', 'polite');
  document.body.appendChild(toastRoot);

  /** Small notification in the corner of the screen. */
  function toast(message, success = true) {
    const node = document.createElement('div');
    node.className = 'toast ' + (success ? 'toast-success' : 'toast-error');
    node.setAttribute('role', success ? 'status' : 'alert');
    node.textContent = message;
    toastRoot.appendChild(node);
    requestAnimationFrame(() => node.classList.add('is-visible'));
    setTimeout(() => { node.classList.remove('is-visible'); setTimeout(() => node.remove(), 300); }, success ? 3000 : 5500);
  }

  /** Posts a form and returns the JSON reply; the submit button is locked meanwhile (no double sends). */
  async function send(form) {
    const button = form.querySelector('[type="submit"], button:not([type])');
    const label = button ? button.innerHTML : '';
    if (form.dataset.busy) return { success: false, skipped: true };
    form.dataset.busy = 'true';
    if (button) { button.disabled = true; button.setAttribute('aria-busy', 'true'); }
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
        credentials: 'same-origin'
      });
      let result;
      try { result = await response.json(); }
      catch (e) { result = { success: false, message: 'Your session may have ended. Please refresh the page and sign in again.' }; }
      toast(result.message || (result.success ? 'Saved.' : 'That did not work. Please try again.'), !!result.success);
      return result;
    } catch (e) {
      toast('You appear to be offline. Check your connection and try again.', false);
      return { success: false };
    } finally {
      delete form.dataset.busy;
      if (button) { button.disabled = false; button.removeAttribute('aria-busy'); button.innerHTML = label; }
    }
  }

  function setBasketCount(count) {
    document.querySelectorAll('[data-basket-count]').forEach((badge) => {
      badge.textContent = count;
      badge.classList.remove('bump'); void badge.offsetWidth; badge.classList.add('bump');
    });
  }

  function money(value) { return 'GHS ' + Number(value).toFixed(2); }

  /** Re-fetches the current page and swaps one region, keeping scroll position. */
  async function refresh(selector) {
    const response = await fetch(window.location.href, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
    const fresh = page.querySelector(selector);
    const current = document.querySelector(selector);
    if (!fresh || !current) return;
    fresh.querySelectorAll('form[data-validate]').forEach((f) => f.setAttribute('novalidate', ''));
    current.replaceWith(fresh);
  }

  document.addEventListener('submit', async (event) => {
    const form = event.target;

    // Basket: add / update / remove.
    if (form.matches('[data-ajax-cart]')) {
      event.preventDefault();
      const result = await send(form);
      if (!result.success) return;
      if (result.data && result.data.count !== undefined) setBasketCount(result.data.count);
      if (result.data && result.data.total !== undefined) document.querySelectorAll('[data-cart-total]').forEach((n) => { n.textContent = money(result.data.total); });
      const row = form.closest('[data-cart-row]');
      if (row && form.matches('[data-remove]')) {
        row.classList.add('is-removing');
        setTimeout(() => {
          row.remove();
          if (!document.querySelector('[data-cart-row]')) window.location.reload();
        }, 250);
      } else if (row) {
        const qty = Number(form.querySelector('[name="qty"]').value);
        const line = row.querySelector('[data-line-total]');
        if (line) line.textContent = money(Number(line.dataset.unitPrice) * qty);
      }
      return;
    }

    // Admin forms: save, then refresh the admin area so lists stay in sync.
    if (form.matches('[data-ajax]')) {
      event.preventDefault();
      if (form.dataset.confirm && !window.confirm(form.dataset.confirm)) return;
      const result = await send(form);
      if (result.success) {
        if (!form.closest('.list-row, .admin-service, .media-tile, .inline-form')) form.reset();
        try { await refresh('[data-ajax-admin]'); } catch (e) { window.location.reload(); }
      }
      return;
    }

    // Catalogue: search, filter and sort without a full reload.
    if (form.matches('[data-catalog-form]')) {
      event.preventDefault();
      updateCatalog(form);
    }
  });

  async function updateCatalog(form) {
    const url = new URL(form.action, window.location.origin);
    for (const [key, value] of new FormData(form)) {
      const clean = String(value).replace(/\s+/g, ' ').trim();
      if (clean !== '' && !(key === 'sort' && clean === 'recommended')) url.searchParams.set(key, clean);
    }
    const results = document.querySelector('[data-catalog-results]');
    results.classList.add('is-loading');
    try {
      const response = await fetch(url, { headers: { 'X-Requested-With': 'fetch' }, credentials: 'same-origin' });
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const fresh = page.querySelector('[data-catalog-results]');
      if (fresh) results.replaceWith(fresh); else window.location.href = url;
      window.history.replaceState({}, '', url.pathname + url.search);
    } catch (e) {
      window.location.href = url; // fall back to a normal page load
    }
  }

  // Filters apply as soon as they change; typing in search waits for a short pause.
  const catalogForm = document.querySelector('[data-catalog-form]');
  if (catalogForm) {
    catalogForm.addEventListener('change', (event) => { if (event.target.name !== 'q') updateCatalog(catalogForm); });
    let timer;
    catalogForm.querySelector('[name="q"]')?.addEventListener('input', () => {
      clearTimeout(timer);
      timer = setTimeout(() => updateCatalog(catalogForm), 400);
    });
  }

  // Quantity boxes save themselves when changed.
  document.addEventListener('change', (event) => {
    const input = event.target;
    if (input.matches('.qty-form [name="qty"]')) {
      const value = Math.round(Number(input.value));
      input.value = Math.min(99, Math.max(1, isNaN(value) ? 1 : value));
      input.form.requestSubmit();
    }
  });
})();
