(function () {
  'use strict';

  const modalElement = document.getElementById('bulkInquiryModal');
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

  async function openInquiry(slug) {
    window.bootstrap?.Modal.getOrCreateInstance(modalElement).show();
    const data = await fetch('/samples/products/' + encodeURIComponent(slug), { headers: { Accept: 'application/json' } })
      .then(function (response) { return response.ok ? response.json() : null; })
      .catch(function () { return null; });
    const product = data?.product;
    document.querySelector('[data-inquiry-head]').hidden = !product;
    if (!product) return;
    document.querySelector('[data-inquiry-slug]').value = product.slug;
    document.querySelector('[data-inquiry-product]').value = product.name;
    document.querySelector('[data-inquiry-name]').textContent = product.name;
    document.querySelector('[data-inquiry-category]').textContent = product.category;
    const image = document.querySelector('[data-inquiry-image]');
    image.src = product.image ? '/' + String(product.image).replace(/^\//, '') : '';
    image.alt = product.name;
    document.querySelector('[data-inquiry-grade-wrap]').hidden = product.mode !== 'weight';
    if ((product.finishes || [])[0]) document.getElementById('inquiry_finish').value = product.finishes[0];
  }

  document.addEventListener('click', function (event) {
    const button = event.target.closest('[data-open-inquiry]');
    if (!button || !modalElement) return;
    event.preventDefault();
    openInquiry(button.dataset.product);
  });

  document.getElementById('bulk_inquiry_form')?.addEventListener('submit', async function (event) {
    event.preventDefault();
    const form = event.currentTarget;
    const status = form.querySelector('[data-inquiry-status]');
    const button = document.querySelector('[form="bulk_inquiry_form"]');
    if (form.dataset.submitting === 'true') return;
    const files = form.querySelector('input[type="file"]');
    const problem = window.risFileProblem?.(files);
    if (problem) {
      status.classList.remove('is-success');
      status.classList.add('is-error');
      status.textContent = problem;
      files.focus();
      return;
    }
    form.dataset.submitting = 'true';
    button.disabled = true;
    status.classList.remove('is-error', 'is-success');
    status.textContent = 'Sending enquiry…';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
      });
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.message || 'The enquiry could not be sent.');
      status.textContent = data.message;
      status.classList.add('is-success');
      form.reset();
    } catch (error) {
      status.textContent = error.message;
      status.classList.add('is-error');
    } finally {
      form.dataset.submitting = 'false';
      button.disabled = false;
    }
  });
})();
