(function () {
  'use strict';
  function track(name, detail) {
    if (typeof window.gtag === 'function') window.gtag('event', name, detail || {});
  }
  window.risTrack = track;
  document.addEventListener('click', function (event) {
    const target = event.target.closest('[data-track]');
    if (target) track(target.dataset.track, { product_id: target.dataset.product || document.body.dataset.productId || '' });
  });
  const toggle = document.querySelector('.mobile-nav-toggle'), nav = document.getElementById('navbar');
  const closeMenu = () => {
    if (!nav || !toggle) return;
    nav.classList.remove('navbar-mobile');
    nav.querySelectorAll('.dropdown-active').forEach((list) => list.classList.remove('dropdown-active'));
    toggle.classList.add('bi-list');
    toggle.classList.remove('bi-x');
    toggle.setAttribute('aria-expanded', 'false');
    toggle.setAttribute('aria-label', 'Open navigation');
  };
  if (toggle && nav) {
    const update = () => {
      const open = nav.classList.contains('navbar-mobile');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
      if (open) {
        const panel = document.getElementById('header-search-panel');
        const search = document.querySelector('.header-search');
        if (panel) panel.hidden = true;
        if (search) search.setAttribute('aria-expanded', 'false');
      }
    };
    toggle.addEventListener('click', update);
    nav.addEventListener('click', (event) => {
      if (!nav.classList.contains('navbar-mobile')) return;
      if (event.target === nav) closeMenu();
      const link = event.target.closest('a');
      if (link && !link.parentElement.classList.contains('dropdown')) closeMenu();
    });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') closeMenu(); });
    window.addEventListener('resize', () => { if (window.innerWidth > 1199) closeMenu(); });
  }
  const searchButton = document.querySelector('.header-search');
  const searchPanel = document.getElementById('header-search-panel');
  if (searchButton && searchPanel) {
    const searchInput = searchPanel.querySelector('input[type="search"]');
    const setSearchOpen = (open) => {
      searchPanel.hidden = !open;
      searchButton.setAttribute('aria-expanded', String(open));
      if (!open) return;
      if (nav && toggle) {
        nav.classList.remove('navbar-mobile');
        toggle.classList.add('bi-list');
        toggle.classList.remove('bi-x');
        toggle.setAttribute('aria-expanded', 'false');
        toggle.setAttribute('aria-label', 'Open navigation');
      }
      searchInput.focus();
    };
    searchButton.addEventListener('click', (event) => {
      event.stopPropagation();
      setSearchOpen(searchPanel.hidden);
    });
    searchPanel.addEventListener('click', (event) => event.stopPropagation());
    document.addEventListener('click', () => { if (!searchPanel.hidden) setSearchOpen(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !searchPanel.hidden) setSearchOpen(false); });
  }
  // Returns a message when the chosen files are too many or too large, or an empty string.
  window.risFileProblem = (input) => {
    const files = [...input.files], most = Number(input.dataset.maxFiles), megabytes = Number(input.dataset.maxMegabytes);
    if (files.length > most) return 'You can attach up to '+most+' files.';
    const large = files.find((file) => file.size > megabytes * 1048576);
    return large ? large.name+' is too large. Each file must be '+megabytes+' MB or smaller.' : '';
  };
  const textFields = (form) => [...new FormData(form)].filter(([, value]) => typeof value === 'string');
  async function postForm(form, status, label) {
    if (form.dataset.submitting === 'true' || !form.reportValidity()) return;
    const files = form.querySelector('input[type="file"]'), problem = files ? window.risFileProblem(files) : '';
    if (problem) { status.textContent = problem; status.className = 'form-status is-error'; files.focus(); return; }
    const upload = Boolean(files && files.files.length);
    form.dataset.submitting = 'true';
    const button = form.querySelector('[type="submit"]'), previous = button.innerHTML;
    button.disabled = true; button.textContent = 'Sending…';
    status.textContent = 'Sending your '+label+'…'; status.className = 'form-status';
    form.setAttribute('aria-busy', 'true');
    const controller = new AbortController(), timeout = setTimeout(() => controller.abort(), upload ? 180000 : 20000);
    try {
      const response = await fetch(form.action, { method:'POST', body:upload ? new FormData(form) : new URLSearchParams(textFields(form)), headers:{Accept:'application/json'}, signal:controller.signal });
      if(!(response.headers.get('content-type') || '').includes('application/json')) throw new Error('Unexpected server response');
      const result = await response.json();
      if(!response.ok || !result.ok) {
        status.textContent = result.message || 'We could not send this request. Please try again.'; status.classList.add('is-error');
        track(label === 'enquiry' ? 'enquiry_error' : 'newsletter_error',{reason:'server',status_code:response.status}); return;
      }
      status.textContent = result.message; status.classList.add('is-success');
      track(label === 'enquiry' ? 'enquiry_success' : 'newsletter_success',{product_id:document.body.dataset.enquiryProduct || ''}); form.reset(); if (label === 'enquiry') status.focus();
    } catch (error) {
      status.textContent = error.name === 'AbortError' ? 'The request timed out. It may have reached us; please contact us by email before resubmitting.' : 'Unable to connect. Your details are still here. Please try again or email info@royalindianstones.com.'; status.classList.add('is-error');
      track(label === 'enquiry' ? 'enquiry_error' : 'newsletter_error',{reason:error.name === 'AbortError' ? 'timeout' : 'network'});
    } finally {
      clearTimeout(timeout);button.disabled=false;button.innerHTML=previous;form.dataset.submitting='false';form.removeAttribute('aria-busy');
    }
  }
  const contact = document.getElementById('contact_form');
  const homeEnquiry = document.getElementById('home_enquiry_form');
  const bindEnquiry = (form, statusId) => {
    form.addEventListener('submit', e => {e.preventDefault();postForm(form,document.getElementById(statusId),'enquiry');});
    form.addEventListener('input', function started() {track('enquiry_start',{product_id:document.body.dataset.enquiryProduct || ''});form.removeEventListener('input',started);});
  };
  if(contact) {
    bindEnquiry(contact,'contact_status');
    const productId = new URLSearchParams(location.search).get('product');
    if(productId && /^[a-z0-9_-]+$/i.test(productId)) document.body.dataset.enquiryProduct = productId;
  }
  if(homeEnquiry) bindEnquiry(homeEnquiry,'home_enquiry_status');
  const newsletter=document.getElementById('newsletter_form');
  if(newsletter) newsletter.addEventListener('submit', e=>{e.preventDefault();postForm(newsletter,document.getElementById('email_address_status'),'subscription');});
})();
