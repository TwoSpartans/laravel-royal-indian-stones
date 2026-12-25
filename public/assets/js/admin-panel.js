(function () {
  'use strict';

  const body = document.body;
  const sidebar = document.getElementById('ap-sidebar');
  const main = document.querySelector('.ap-main');
  const backdrop = document.querySelector('[data-menu-backdrop]');
  const toggle = document.querySelector('[data-menu-toggle]');
  const wide = window.matchMedia('(min-width: 1280px)');

  const remember = (value) => {
    try { localStorage.setItem('ap-sidebar', value); } catch (error) { /* Storage can be blocked. */ }
  };

  /* Sidebar: a drawer on small screens, a collapsible column on wide ones. */
  const syncToggle = () => {
    const open = wide.matches ? !body.classList.contains('is-collapsed') : body.classList.contains('is-menu-open');
    toggle?.setAttribute('aria-expanded', String(open));
  };
  const setDrawer = (open) => {
    body.classList.toggle('is-menu-open', open);
    backdrop.hidden = !open;
    main.inert = open;
    syncToggle();
    (open ? sidebar.querySelector('[data-menu-close]') : toggle)?.focus();
  };
  if (sidebar && toggle && backdrop) {
    toggle.addEventListener('click', () => {
      if (!wide.matches) { setDrawer(true); return; }
      remember(body.classList.toggle('is-collapsed') ? 'closed' : 'open');
      syncToggle();
    });
    sidebar.querySelector('[data-menu-close]').addEventListener('click', () => {
      if (!wide.matches) { setDrawer(false); return; }
      body.classList.add('is-collapsed');
      remember('closed');
      syncToggle();
      toggle.focus();
    });
    backdrop.addEventListener('click', () => setDrawer(false));
    wide.addEventListener('change', () => {
      body.classList.remove('is-menu-open');
      backdrop.hidden = true;
      main.inert = false;
      syncToggle();
    });
    syncToggle();
    const current = sidebar.querySelector('[aria-current]');
    if (current && current.offsetTop > sidebar.clientHeight - 120) current.scrollIntoView({ block: 'center' });
  }

  /* Keyboard: "/" opens search, Escape closes menus. */
  document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      if (body.classList.contains('is-menu-open')) setDrawer(false);
      document.querySelectorAll('.ap-account[open]').forEach((menu) => {
        menu.open = false;
        menu.querySelector('summary').focus();
      });
    }
    if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey
      && !event.target.closest('input, textarea, select, [contenteditable="true"]')) {
      const search = document.querySelector('[data-global-search]');
      if (search) { event.preventDefault(); search.focus(); search.select(); }
    }
  });
  document.addEventListener('click', (event) => {
    document.querySelectorAll('.ap-account[open]').forEach((menu) => {
      if (!menu.contains(event.target)) menu.open = false;
    });
  });

  /* Unsaved changes. */
  const unsaved = new Set();
  document.querySelectorAll('form[data-unsaved]').forEach((form) => {
    const mark = () => unsaved.add(form);
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
  });
  window.addEventListener('beforeunload', (event) => {
    if (unsaved.size > 0) event.preventDefault();
  });

  /* Confirmation, then a busy button while the page loads. */
  const dialog = document.getElementById('ap-confirm');
  const progress = document.querySelector('.ap-progress');
  let approved = null;

  const wording = (button, form) => {
    const count = [...form.elements].filter((field) => field.matches('[data-bulk-item]:checked')).length;
    const fill = (text) => (text || '').replaceAll(':count', String(count));
    const source = button?.dataset.confirm ? button.dataset : form.dataset;
    return { title: fill(source.confirm), text: fill(source.confirmText), action: source.confirmAction || 'Delete' };
  };

  document.addEventListener('submit', (event) => {
    const form = event.target;
    if (event.defaultPrevented) return;
    const words = wording(event.submitter, form);
    if (words.title && approved !== form && dialog) {
      event.preventDefault();
      dialog.querySelector('[data-confirm-title]').textContent = words.title;
      dialog.querySelector('[data-confirm-text]').textContent = words.text;
      const accept = dialog.querySelector('[data-confirm-accept]');
      accept.textContent = words.action;
      const submitter = event.submitter;
      dialog.returnValue = '';
      dialog.onclose = () => {
        if (dialog.returnValue !== 'yes') { submitter?.focus(); return; }
        approved = form;
        form.requestSubmit(submitter || undefined);
        approved = null;
      };
      dialog.showModal();
      return;
    }
    if (form.method !== 'dialog') {
      /* The browser will ask about the other form's changes. Staying must leave this one ready to use. */
      if ([...unsaved].some((other) => other !== form)) return;
      unsaved.delete(form);
      progress?.classList.add('is-loading');
      const button = event.submitter;
      if (button) setTimeout(() => { button.setAttribute('aria-busy', 'true'); button.disabled = true; }, 0);
    }
  });
  window.addEventListener('pageshow', () => {
    progress?.classList.remove('is-loading');
    document.querySelectorAll('[aria-busy="true"]').forEach((button) => {
      button.removeAttribute('aria-busy');
      button.disabled = false;
    });
  });

  /* Bulk actions. */
  document.querySelectorAll('[data-bulk]').forEach((bar) => {
    const items = [...document.querySelectorAll('[data-bulk-item]')];
    const masters = [...document.querySelectorAll('[data-bulk-all]')];
    const update = () => {
      const chosen = items.filter((item) => item.checked).length;
      bar.hidden = chosen === 0;
      bar.querySelector('[data-bulk-count]').textContent = chosen + ' selected';
      masters.forEach((master) => {
        master.checked = chosen > 0 && chosen === items.length;
        master.indeterminate = chosen > 0 && chosen < items.length;
      });
    };
    items.forEach((item) => item.addEventListener('change', update));
    masters.forEach((master) => master.addEventListener('change', () => {
      items.forEach((item) => { item.checked = master.checked; });
      update();
    }));
    bar.querySelector('[data-bulk-clear]')?.addEventListener('click', () => {
      items.forEach((item) => { item.checked = false; });
      update();
      items[0]?.focus();
    });
    update();
  });

  /* Password visibility. */
  document.querySelectorAll('[data-show-password]').forEach((button) => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    button.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      button.textContent = show ? 'Hide' : 'Show';
      button.setAttribute('aria-pressed', String(show));
    });
  });
})();
