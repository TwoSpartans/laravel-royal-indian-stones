(function () {
  'use strict';

  const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const offline = 'The connection was interrupted. Check your internet and try again.';
  const one = (selector, root) => (root || document).querySelector(selector);
  const all = (selector, root) => Array.from((root || document).querySelectorAll(selector));
  const money = (value) => '$' + Number(value).toLocaleString('en-US', { minimumFractionDigits: Number(value) % 1 ? 2 : 0, maximumFractionDigits: 2 });
  const samples = (count) => count + (count === 1 ? ' sample' : ' samples');

  async function send(url, method, body, signal) {
    let response;
    try {
      response = await fetch(url, {
        method: method || 'GET',
        signal: signal,
        headers: Object.assign({ Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': token }, body ? { 'Content-Type': 'application/json' } : {}),
        body: body ? JSON.stringify(body) : undefined
      });
    } catch (error) {
      if (error.name === 'AbortError') throw error;
      throw new Error(offline);
    }
    const data = await response.json().catch(() => null);
    if (response.ok && data && data.ok !== false) return data;
    const messages = { 419: 'This page has been open for a long time. Reload it and try again.', 429: 'That was a lot of changes at once. Wait a minute and try again.' };
    const error = new Error(messages[response.status] || (data?.errors ? Object.values(data.errors).flat()[0] : null) || (response.status < 500 && data?.message) || 'Something went wrong on our side. Try again.');
    error.fields = data?.errors || {};
    throw error;
  }

  function setBusy(buttons, busy) {
    buttons.forEach((button) => {
      if (busy && !button.dataset.label) {
        button.dataset.label = button.innerHTML;
        button.textContent = button.dataset.busy || button.textContent;
      } else if (!busy && button.dataset.label) {
        button.innerHTML = button.dataset.label;
        delete button.dataset.label;
      }
      button.disabled = busy;
    });
  }

  /* Quantity and weight controls */

  function amountOf(stepper) {
    const { min, max, step } = stepper.dataset;
    const value = Number(one('input', stepper).value);
    if ('zero' in stepper.dataset && !(value > 0)) return 0;
    const snapped = Number(min) + Math.round((Math.min(Number(max), Math.max(Number(min), value || 0)) - Number(min)) / Number(step)) * Number(step);
    return Number(Math.min(Number(max), snapped).toFixed(2));
  }

  function markStepper(stepper) {
    const value = amountOf(stepper);
    const input = one('input', stepper);
    input.classList.toggle('has-amount', 'zero' in stepper.dataset && value > 0);
    one('[data-rs-less]', stepper).setAttribute('aria-disabled', String(value <= ('zero' in stepper.dataset ? 0 : Number(stepper.dataset.min))));
    one('[data-rs-more]', stepper).setAttribute('aria-disabled', String(value >= Number(stepper.dataset.max)));
  }

  function moveStepper(stepper, direction) {
    const input = one('input', stepper);
    const value = amountOf(stepper);
    const min = Number(stepper.dataset.min);
    let next = value + direction * Number(stepper.dataset.step);
    if ('zero' in stepper.dataset && value === 0) next = direction > 0 ? min : 0;
    if (next < min) next = 'zero' in stepper.dataset ? 0 : min;
    next = Number(Math.min(Number(stepper.dataset.max), next).toFixed(2));
    if (next === value && Number(input.value) === value) return;
    input.value = next;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  }

  document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-rs-less],[data-rs-more]');
    if (button) moveStepper(button.closest('[data-rs-stepper]'), button.matches('[data-rs-more]') ? 1 : -1);
  });

  /* The selection: one list, shown beside the stones or in a sheet on small screens */

  const sheet = one('#rs-selection-dialog');
  const timers = new Map();
  let working = Promise.resolve();
  let waiting = 0;

  function showSelection(html, quote) {
    all('[data-sample-cart-count]').forEach((badge) => {
      badge.textContent = quote.item_count;
      badge.hidden = quote.item_count === 0;
    });
    all('.header-sample-cart').forEach((link) => link.setAttribute('aria-label', quote.item_count ? 'Your samples, ' + quote.item_count + ' chosen' : 'Order samples'));

    const chosen = new Set(quote.lines.map((line) => String(line.product_id)));
    all('[data-rs-card]').forEach((card) => {
      card.classList.toggle('is-chosen', chosen.has(card.dataset.rsCard));
      one('[data-rs-card-label]', card).textContent = chosen.has(card.dataset.rsCard) ? 'Chosen. Add more' : 'Choose size and finish';
    });

    const list = one('[data-rs-selection]');
    if (!list) return;
    const focused = list.contains(document.activeElement) ? document.activeElement.getAttribute('aria-label') : null;
    list.outerHTML = html;
    syncSelection();
    if (focused) {
      const next = all('[aria-label]', one('[data-rs-selection]')).find((element) => element.getAttribute('aria-label') === focused);
      (next || one('#rs-selection-dialog[open] h2') || one('#rs-selection-title'))?.focus();
    }
  }

  function syncSelection() {
    const list = one('[data-rs-selection]');
    if (!list) return;
    all('[data-rs-stepper]', list).forEach(markStepper);
    const ready = list.dataset.ready === 'true';
    all('[data-rs-continue]').forEach((link) => { link.hidden = !ready; });
    const bar = one('.rs-browse ~ [data-rs-bar]');
    if (!bar) return;
    bar.hidden = !ready && !one('.is-unavailable', list);
    one('[data-rs-bar-count]').textContent = list.dataset.label;
    one('[data-rs-bar-total]').textContent = list.dataset.total;
  }

  function changeLine(form, body, method) {
    waiting += 1;
    one('[data-rs-selection]').setAttribute('aria-busy', 'true');
    working = working.then(async () => {
      let problem = null;
      let data = null;
      try {
        data = await send(form.action, method, body);
      } catch (error) {
        problem = error.message;
      }
      waiting -= 1;
      if (waiting === 0 && timers.size === 0) {
        if (data) showSelection(data.selection, data.quote);
        one('[data-rs-selection]').removeAttribute('aria-busy');
      }
      if (problem) {
        const message = one('[data-rs-selection-error]');
        if (message) {
          message.textContent = problem;
          message.hidden = false;
        }
        const input = one('[data-rs-stepper] input', form);
        if (input) input.value = input.defaultValue;
      }
      return !problem;
    });
    return working;
  }

  function flushLine(form) {
    clearTimeout(timers.get(form));
    timers.delete(form);
    const input = one('[data-rs-stepper] input', form);
    return changeLine(form, { [input.name]: amountOf(input.closest('[data-rs-stepper]')) }, 'PATCH');
  }

  document.addEventListener('change', (event) => {
    const stepper = event.target.closest('[data-rs-stepper]');
    if (!stepper) return;
    event.target.value = amountOf(stepper);
    markStepper(stepper);
    const form = stepper.closest('[data-rs-line-form]');
    if (!form) return;
    clearTimeout(timers.get(form));
    timers.set(form, setTimeout(() => flushLine(form), 400));
  });

  document.addEventListener('submit', (event) => {
    const form = event.target.closest('[data-rs-line-form]');
    if (!form) return;
    event.preventDefault();
    if (one('[data-rs-stepper]', form)) {
      flushLine(form);
    } else if (!form.dataset.sent) {
      form.dataset.sent = 'true';
      changeLine(form, null, 'DELETE').then((done) => { if (!done) delete form.dataset.sent; });
    }
  });

  document.addEventListener('click', async (event) => {
    const link = event.target.closest('[data-rs-continue]');
    if (!link || (waiting === 0 && timers.size === 0)) return;
    event.preventDefault();
    Array.from(timers.keys()).forEach(flushLine);
    if (await working) window.location.href = link.href;
  });

  one('[data-rs-show-selection]')?.addEventListener('click', () => {
    one('[data-rs-selection-sheet]').append(one('[data-rs-selection]'));
    sheet.showModal();
    sheet.focus();
  });
  sheet?.addEventListener('close', () => one('[data-rs-selection-home]').append(one('[data-rs-selection]')));
  window.matchMedia('(min-width: 992px)').addEventListener('change', (query) => { if (query.matches && sheet?.open) sheet.close(); });

  all('.rs-dialog').forEach((popup) => popup.addEventListener('click', (event) => { if (event.target === popup) popup.close(); }));

  /* Choosing sizes and finishes */

  const dialog = one('#rs-dialog');
  let loading = null;
  let pricing = null;
  let priceTimer = null;

  function fillDialog(name, message, detail) {
    const body = one('[data-rs-dialog-body]', dialog);
    body.replaceChildren(one('#rs-dialog-' + name).content.cloneNode(true));
    if (message) one('[data-rs-message]', body).textContent = message;
    if (detail) one('[data-rs-detail]', body).textContent = detail;
    return body;
  }

  async function openStone(slug) {
    loading?.abort();
    loading = new AbortController();
    fillDialog('loading');
    if (!dialog.open) dialog.showModal();
    dialog.focus();
    try {
      const data = await send('/samples/products/' + encodeURIComponent(slug), 'GET', null, loading.signal);
      const body = one('[data-rs-dialog-body]', dialog);
      body.innerHTML = data.panel;
      if (!one('#rs-dialog-title', body)) one('.rs-dialog-message', body)?.insertAdjacentHTML('afterbegin', '<h2 id="rs-dialog-title"></h2>');
      if (!one('form', body)) one('#rs-dialog-title', body).textContent = data.product.name;
      all('[data-rs-stepper]', body).forEach(markStepper);
      refreshOptions();
    } catch (error) {
      if (error.name === 'AbortError') return;
      one('[data-rs-retry]', fillDialog('error', error.message)).addEventListener('click', () => openStone(slug));
    }
  }

  function chosenItems(form) {
    return all('[data-rs-amount]', form).map((input) => {
      const amount = amountOf(input.closest('[data-rs-stepper]'));
      const size = input.dataset.size;
      return form.dataset.unit === 'weight'
        ? { size: size, amount: amount, item: { finish: input.dataset.finish, sample_size_grade_id: Number(size), weight_kg: amount } }
        : { size: size, amount: amount, item: { finish: input.dataset.finish, sample_size_id: size === 'default' ? null : Number(size), quantity: amount } };
    }).filter((entry) => entry.amount > 0);
  }

  function countOf(form, entries) {
    return form.dataset.unit === 'weight' ? entries.length : entries.reduce((sum, entry) => sum + entry.amount, 0);
  }

  function refreshOptions() {
    const form = one('[data-rs-options]', dialog);
    if (!form) return;
    const entries = chosenItems(form);
    const count = countOf(form, entries);
    const button = one('[data-rs-add]', form);
    const price = one('[data-rs-price]', form);
    all('[data-rs-size-count]', form).forEach((label) => {
      const chosen = countOf(form, entries.filter((entry) => entry.size === label.dataset.rsSizeCount));
      label.textContent = chosen + ' to add';
      label.hidden = chosen === 0;
    });
    one('[data-rs-options-error]', form).hidden = true;
    button.disabled = count === 0;
    button.textContent = count === 0 ? 'Add samples' : 'Add ' + samples(count);
    clearTimeout(priceTimer);
    pricing?.abort();
    if (count === 0) {
      price.textContent = 'Choose at least one finish.';
      return;
    }
    price.textContent = 'Working out the price';
    priceTimer = setTimeout(async () => {
      pricing = new AbortController();
      try {
        const data = await send(dialog.dataset.previewUrl, 'POST', { product_id: Number(form.dataset.product), items: entries.map((entry) => entry.item) }, pricing.signal);
        price.textContent = 'Adds ' + money(data.added) + ' to your order';
      } catch (error) {
        if (error.name !== 'AbortError') price.textContent = error.fields ? error.message : 'We could not get the price. You will see it before you pay.';
      }
    }, 250);
  }

  document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-rs-open]');
    if (opener && dialog && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
      event.preventDefault();
      openStone(opener.dataset.rsOpen);
    }
  });

  ['input', 'change'].forEach((name) => dialog?.addEventListener(name, (event) => {
    if (event.target.matches('[data-rs-size]')) {
      all('[data-rs-finishes]', dialog).forEach((group) => { group.hidden = group.dataset.rsFinishes !== event.target.value; });
    } else if (event.target.matches('[data-rs-amount]')) {
      refreshOptions();
    }
  }));
  dialog?.addEventListener('click', (event) => { if (event.target.closest('[data-rs-close]')) dialog.close(); });
  dialog?.addEventListener('close', () => {
    loading?.abort();
    pricing?.abort();
    clearTimeout(priceTimer);
  });

  dialog?.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-rs-options]');
    if (!form) return;
    event.preventDefault();
    const entries = chosenItems(form);
    const button = one('[data-rs-add]', form);
    if (entries.length === 0 || button.disabled) return;
    const count = countOf(form, entries);
    const name = one('#rs-dialog-title', form).textContent;
    button.disabled = true;
    button.textContent = 'Adding';
    try {
      const data = await send(dialog.dataset.addUrl, 'POST', { product_id: Number(form.dataset.product), items: entries.map((entry) => entry.item) });
      showSelection(data.selection, data.quote);
      if (form.isConnected) {
        fillDialog('added', samples(count) + ' of ' + name + ' added', 'You have ' + samples(data.quote.item_count) + ', ' + money(data.quote.total) + ' in total.');
        one('#rs-dialog-title', dialog).focus();
      }
    } catch (error) {
      if (!form.isConnected) return;
      button.disabled = false;
      button.textContent = 'Add ' + samples(count);
      const message = one('[data-rs-options-error]', form);
      message.textContent = error.message;
      message.hidden = false;
    }
  });

  /* Search and filters */

  const filters = one('[data-rs-filters]');
  const results = one('[data-rs-results]');
  let browsing = null;
  let typing = null;

  function filterUrl() {
    const url = new URL(filters.action);
    new FormData(filters).forEach((value, name) => { if (String(value).trim()) url.searchParams.set(name, String(value).trim()); });
    return url.href;
  }

  function skeletons() {
    return '<div class="rs-results-head"><p role="status">Finding stones</p></div><ul class="rs-cards" aria-hidden="true">' + '<li class="rs-card"><span class="rs-skeleton rs-card-photo"></span><div class="rs-card-body"><span class="rs-skeleton is-title"></span></div></li>'.repeat(6) + '</ul>';
  }

  async function browse(url, history, moveTo) {
    browsing?.abort();
    browsing = new AbortController();
    const signal = browsing.signal;
    const slow = setTimeout(() => { results.innerHTML = skeletons(); }, 150);
    try {
      const response = await fetch(url, { signal: signal, headers: { Accept: 'text/html' } });
      if (!response.ok) throw new Error('failed');
      const page = new DOMParser().parseFromString(await response.text(), 'text/html');
      const next = one('[data-rs-results]', page);
      if (!next) throw new Error('failed');
      clearTimeout(slow);
      results.innerHTML = next.innerHTML;
      if (history) window.history[history + 'State']({}, '', url);
      if (moveTo) {
        filters.scrollIntoView({ block: 'start' });
        const status = one('[role=status]', results);
        status.tabIndex = -1;
        status.focus({ preventScroll: true });
      }
    } catch (error) {
      clearTimeout(slow);
      if (signal.aborted) return;
      results.innerHTML = '<div class="rs-empty" role="alert"><h2>We could not load the stones</h2><p>Check your internet and try again.</p><button type="button" class="ris-button">Try again</button></div>';
      one('button', results).addEventListener('click', () => browse(url, history, moveTo));
    }
    const active = all('select', filters).filter((select) => select.value).length;
    const label = one('[data-rs-filter-count]');
    label.textContent = active;
    label.hidden = active === 0;
  }

  if (filters) {
    if (window.matchMedia('(min-width: 768px)').matches) one('.rs-more-filters').open = true;
    window.matchMedia('(min-width: 768px)').addEventListener('change', (query) => { if (query.matches) one('.rs-more-filters').open = true; });
    filters.addEventListener('submit', (event) => {
      event.preventDefault();
      clearTimeout(typing);
      browse(filterUrl(), 'push');
    });
    filters.addEventListener('input', (event) => {
      clearTimeout(typing);
      typing = setTimeout(() => browse(filterUrl(), event.target.type === 'search' ? 'replace' : 'push'), event.target.type === 'search' ? 350 : 0);
    });
    results.addEventListener('click', (event) => {
      const link = event.target.closest('[data-rs-page],[data-rs-clear]');
      if (!link || event.ctrlKey || event.metaKey) return;
      event.preventDefault();
      if (link.matches('[data-rs-clear]')) all('input,select', filters).forEach((control) => { control.value = ''; });
      browse(link.href, 'push', true);
    });
    window.addEventListener('popstate', () => {
      const query = new URL(window.location.href).searchParams;
      all('input,select', filters).forEach((control) => { control.value = query.get(control.name) || ''; });
      browse(window.location.href);
    });
  }

  /* Forms: messages beside each field */

  function problemWith(control) {
    if (control.required && !control.value.trim()) return control.dataset.emptyMessage || 'Fill in this field.';
    if (control.value.trim() && (control.validity.typeMismatch || control.validity.patternMismatch)) return control.dataset.formatMessage || 'Check this field.';
    return '';
  }

  function check(control) {
    const field = control.closest('[data-rs-field]');
    const problem = problemWith(control);
    const message = one('[data-rs-error]', field);
    field.classList.toggle('is-invalid', problem !== '');
    message.textContent = problem;
    message.hidden = problem === '';
    if (problem) control.setAttribute('aria-invalid', 'true');
    else control.removeAttribute('aria-invalid');
    return problem === '';
  }

  const fieldsOf = (form) => all('[data-rs-field] :is(input,select,textarea)', form).filter((control) => !control.closest('[hidden]'));

  all('[data-rs-details],[data-rs-check]').forEach((form) => {
    form.addEventListener('focusout', (event) => {
      if (event.target.closest('[data-rs-field]') && event.target.value) check(event.target);
    });
    form.addEventListener('input', (event) => {
      if (event.target.closest('.is-invalid')) check(event.target);
    });
    form.addEventListener('submit', (event) => {
      if (form.dataset.sent) {
        event.preventDefault();
        return;
      }
      if (event.submitter?.value !== 'samples') {
        const wrong = fieldsOf(form).filter((control) => !check(control));
        const summary = one('[data-rs-form-error]', form);
        if (summary) {
          one('[data-rs-form-errors]', summary).replaceChildren(...wrong.map((control) => {
            const item = document.createElement('li');
            const link = document.createElement('a');
            link.href = '#' + control.id;
            link.textContent = problemWith(control);
            item.append(link);
            return item;
          }));
          summary.hidden = wrong.length === 0;
        }
        if (wrong.length) {
          event.preventDefault();
          wrong[0].focus();
          return;
        }
      }
      form.dataset.sent = 'true';
    });
  });

  document.addEventListener('click', (event) => {
    const link = event.target.closest('[data-rs-form-errors] a');
    const target = link && one(link.getAttribute('href'));
    if (target) {
      event.preventDefault();
      target.focus();
    }
  });

  const details = one('[data-rs-details]');
  if (details) {
    const codes = JSON.parse(details.dataset.dialCodes);
    const code = one('#phone_country_code');
    const require = (control, needed) => {
      control.required = needed;
      one('[data-rs-optional]', control.closest('[data-rs-field]')).hidden = needed;
      if (control.closest('.is-invalid')) check(control);
    };
    let filled = Object.values(codes).map(String).some((dial) => dial.replace(/\D/g, '') === code.value.replace(/\D/g, '')) ? code.value : '';
    one('#country').addEventListener('change', (event) => {
      const country = event.target.value;
      require(one('#postal_code'), !details.dataset.noPostcode.split(',').includes(country));
      require(one('#state'), details.dataset.stateNeeded.split(',').includes(country));
      if (codes[country] && (code.value === '' || code.value === filled)) {
        filled = code.value = '+' + String(codes[country]).replace(/\D/g, '');
        if (code.closest('.is-invalid')) check(code);
      }
    });
    one('#billing_country').addEventListener('change', (event) => require(one('#billing_postal_code'), !details.dataset.noPostcode.split(',').includes(event.target.value)));
    one('[data-rs-same-billing]').addEventListener('change', (event) => { one('[data-rs-billing]').hidden = event.target.checked; });
    one('[data-rs-keep-draft]')?.addEventListener('click', (event) => {
      event.preventDefault();
      details.requestSubmit(one('[name=go]', details));
    });
    const target = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;
    const wrong = one('.is-invalid :is(input,select,textarea)', details);
    (wrong || target)?.focus();
  }

  /* Placing the order once */

  const once = one('[data-rs-once]');
  const onceButtons = once ? all('[data-busy]').filter((button) => button.form === once) : [];
  once?.addEventListener('submit', (event) => {
    if (once.dataset.sent) {
      event.preventDefault();
      return;
    }
    once.dataset.sent = 'true';
    setBusy(onceButtons, true);
  });
  window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    all('form[data-sent]').forEach((form) => { delete form.dataset.sent; });
    setBusy(onceButtons, false);
    if (one('.rs')) window.location.reload();
  });

  /* Payment */

  const pay = one('[data-rs-pay]');
  if (pay) {
    const payment = JSON.parse(pay.dataset.rsPay);
    const buttons = all('[data-rs-pay],[data-rs-pay-proxy]');
    const status = one('[data-rs-pay-status]');
    const alert = one('[data-rs-pay-error]');
    const labels = buttons.map((button) => button.textContent);
    let received = null;
    const fail = (message) => {
      one('[data-rs-message]', alert).textContent = message;
      alert.hidden = false;
    };

    async function confirmPayment() {
      setBusy(buttons, true);
      alert.hidden = true;
      status.textContent = 'Confirming your payment. Keep this page open.';
      try {
        const data = await send(window.location.pathname, 'POST', received);
        window.location.href = data.redirect;
      } catch (error) {
        setBusy(buttons, false);
        status.textContent = '';
        if (error.fields?.received) {
          buttons.forEach((button) => { button.hidden = true; });
          fail(error.message);
          return;
        }
        if (error.fields?.payment) {
          received = null;
          buttons.forEach((button, index) => { button.textContent = labels[index]; });
          fail(error.message);
          return;
        }
        buttons.forEach((button) => { button.textContent = 'Check payment again'; });
        fail(error.message + ' Do not pay again.');
      }
    }

    function openPayment() {
      if (received) {
        confirmPayment();
        return;
      }
      if (!window.Razorpay) {
        fail('The payment window did not load. Check your internet, then reload this page. Nothing has been charged.');
        return;
      }
      alert.hidden = true;
      setBusy(buttons, true);
      const checkout = new window.Razorpay({
        key: payment.key,
        amount: payment.amount,
        currency: payment.currency,
        name: payment.name,
        description: payment.description,
        order_id: payment.order_id,
        prefill: payment.prefill,
        theme: { color: '#bd4c2c' },
        handler: (response) => {
          received = response;
          confirmPayment();
        },
        modal: {
          ondismiss: () => {
            if (received) return;
            setBusy(buttons, false);
            status.textContent = 'You closed the payment window. Your order is saved, and you can pay when you are ready.';
          }
        }
      });
      checkout.on('payment.failed', () => fail('The payment did not go through. Try again, or use another card.'));
      checkout.open();
    }

    buttons.forEach((button) => button.addEventListener('click', openPayment));
    if ('rsPayNow' in pay.dataset) openPayment();
  }

  /* Confirmation */

  one('[data-rs-copy]')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    const status = one('[data-rs-copy-status]');
    try {
      await navigator.clipboard.writeText(button.dataset.rsCopy);
      button.textContent = 'Copied';
      status.textContent = 'Reference copied';
    } catch {
      window.getSelection().selectAllChildren(one('[data-rs-reference]'));
      button.textContent = 'Press Ctrl or Cmd and C';
      status.textContent = 'The reference is selected. Copy it with your keyboard.';
    }
    setTimeout(() => {
      button.textContent = 'Copy reference';
      status.textContent = '';
    }, 4000);
  });

  syncSelection();
})();
