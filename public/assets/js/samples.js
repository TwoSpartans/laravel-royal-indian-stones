(function () {
  'use strict';

  const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    || document.querySelector('input[name="_token"]')?.value
    || '';

  function money(value) {
    return '$' + Number(value || 0).toFixed(2);
  }

  function setCount(count) {
    document.querySelectorAll('[data-sample-cart-count]').forEach(function (el) {
      el.textContent = String(count || 0);
      el.hidden = !count;
    });
    document.querySelectorAll('.header-sample-cart').forEach(function (el) {
      el.setAttribute('aria-label', count ? 'Sample cart, ' + count + ' items' : 'Sample cart');
    });
  }

  async function jsonFetch(url, options) {
    const response = await fetch(url, Object.assign({
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': csrf
      }
    }, options || {}));
    const data = await response.json().catch(function () { return {}; });
    if (!response.ok || data.ok === false) {
      const firstError = data.errors ? Object.values(data.errors)[0] : null;
      throw new Error((Array.isArray(firstError) ? firstError[0] : firstError) || data.message || 'Request failed');
    }
    return data;
  }

  function choiceButton(label, value, selected) {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'sample-choice' + (selected ? ' is-selected' : '');
    button.setAttribute('aria-pressed', selected ? 'true' : 'false');
    button.dataset.value = value;
    button.textContent = label;
    return button;
  }

  const sampleModalEl = document.getElementById('sampleSelectionModal');
  const addedModalEl = document.getElementById('sampleAddedModal');
  const inquiryModalEl = document.getElementById('bulkInquiryModal');
  const sampleForm = document.getElementById('sample_selection_form');
  let currentProduct = null;
  let selectedFinish = '';
  let selectedGrade = null;

  function modal(el) {
    return el && window.bootstrap ? bootstrap.Modal.getOrCreateInstance(el) : null;
  }

  function renderChoices(container, values, selected, onSelect) {
    if (!container) return;
    container.innerHTML = '';
    values.forEach(function (value, index) {
      const button = choiceButton(value, value, selected ? value === selected : index === 0);
      button.addEventListener('click', function () {
        container.querySelectorAll('.sample-choice').forEach(function (item) {
          item.classList.remove('is-selected');
          item.setAttribute('aria-pressed', 'false');
        });
        button.classList.add('is-selected');
        button.setAttribute('aria-pressed', 'true');
        onSelect(value);
      });
      container.appendChild(button);
    });
    if (!selected && values[0]) onSelect(values[0]);
  }

  function estimatePrice() {
    if (!currentProduct) return;
    const priceEl = document.querySelector('[data-sample-price]');
    if (currentProduct.mode === 'standard') {
      const qty = Math.max(1, Number(document.getElementById('sample_quantity').value || 1));
      const first = Number(currentProduct.pricing.first || 100);
      const additional = Number(currentProduct.pricing.additional || 50);
      priceEl.textContent = money(first + ((qty - 1) * additional));
      return;
    }
    if (!selectedGrade) {
      priceEl.textContent = money(0);
      return;
    }
    const weight = Number(document.getElementById('sample_weight').value || selectedGrade.min_weight_kg);
    const extra = Math.max(0, weight - Number(selectedGrade.included_kg || 3));
    priceEl.textContent = money(Number(selectedGrade.base_price) + (extra * Number(selectedGrade.additional_price_per_kg)));
  }

  async function openSample(slug) {
    const status = document.querySelector('[data-sample-status]');
    status.hidden = false;
    status.textContent = 'Loading sample options…';
    modal(sampleModalEl)?.show();
    try {
      const data = await jsonFetch('/samples/products/' + encodeURIComponent(slug));
      currentProduct = data.product;
      if (!currentProduct.enabled) {
        status.textContent = 'Sample ordering is not available for this stone.';
        return;
      }
      status.hidden = true;
      document.querySelector('[data-sample-head]').hidden = false;
      document.querySelector('[data-sample-name]').textContent = currentProduct.name;
      document.querySelector('[data-sample-category]').textContent = currentProduct.category;
      document.querySelector('[data-sample-product-id]').value = currentProduct.product_id;
      const image = document.querySelector('[data-sample-image]');
      image.src = currentProduct.image ? '/' + String(currentProduct.image).replace(/^\//, '') : '';
      image.alt = currentProduct.name;
      document.querySelector('[data-sample-disclaimer]').textContent = currentProduct.disclaimer || '';
      const representative = document.querySelector('[data-sample-representative]');
      if (representative) representative.hidden = !currentProduct.representative_material;
      const standard = document.querySelector('[data-sample-standard]');
      const weight = document.querySelector('[data-sample-weight]');
      standard.hidden = currentProduct.mode !== 'standard';
      weight.hidden = currentProduct.mode !== 'weight';
      if (currentProduct.mode === 'standard') {
        document.querySelector('[data-sample-dimensions]').textContent = currentProduct.sample_dimensions || '';
        renderChoices(document.querySelector('[data-sample-finishes]'), currentProduct.finishes || [], '', function (value) {
          selectedFinish = value;
        });
      } else {
        document.querySelector('[data-sample-weight-disclaimer]').textContent = currentProduct.weight_disclaimer || '';
        const grades = currentProduct.grades || [];
        const gradeBox = document.querySelector('[data-sample-grades]');
        gradeBox.innerHTML = '';
        grades.forEach(function (grade, index) {
          const button = choiceButton(grade.name + (grade.range_label ? ' · ' + grade.range_label : ''), String(grade.id), index === 0);
          button.addEventListener('click', function () {
            gradeBox.querySelectorAll('.sample-choice').forEach(function (item) {
              item.classList.remove('is-selected');
              item.setAttribute('aria-pressed', 'false');
            });
            button.classList.add('is-selected');
            button.setAttribute('aria-pressed', 'true');
            selectedGrade = grade;
            selectedFinish = (grade.finishes || [])[0] || '';
            document.querySelector('[data-sample-dimensions]').textContent = grade.range_label || '';
            const weightInput = document.getElementById('sample_weight');
            const weightStepper = weightInput?.closest('[data-sample-stepper]');
            weightInput.min = grade.min_weight_kg;
            weightInput.max = grade.max_weight_kg;
            weightInput.step = grade.weight_increment_kg;
            weightInput.value = grade.min_weight_kg;
            if (weightStepper) {
              weightStepper.dataset.min = grade.min_weight_kg;
              weightStepper.dataset.max = grade.max_weight_kg;
              weightStepper.dataset.step = grade.weight_increment_kg;
            }
            document.querySelector('[data-sample-weight-help]').textContent = 'Minimum ' + grade.min_weight_kg + ' kg, in ' + grade.weight_increment_kg + ' kg steps.';
            renderChoices(document.querySelector('[data-sample-weight-finishes]'), grade.finishes || [], selectedFinish, function (value) {
              selectedFinish = value;
            });
            estimatePrice();
          });
          gradeBox.appendChild(button);
        });
        if (grades[0]) gradeBox.querySelector('.sample-choice')?.click();
      }
      estimatePrice();
    } catch (error) {
      status.hidden = false;
      status.textContent = error.message || 'Sample options could not be loaded.';
    }
  }

  async function openInquiry(slug) {
    modal(inquiryModalEl)?.show();
    const data = await jsonFetch('/samples/products/' + encodeURIComponent(slug)).catch(function () { return null; });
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
    const sampleBtn = event.target.closest('[data-open-sample]');
    if (sampleBtn) {
      event.preventDefault();
      openSample(sampleBtn.dataset.product);
    }
    const inquiryBtn = event.target.closest('[data-open-inquiry]');
    if (inquiryBtn) {
      event.preventDefault();
      openInquiry(inquiryBtn.dataset.product);
    }
  });

  document.getElementById('sample_quantity')?.addEventListener('input', estimatePrice);
  document.getElementById('sample_weight')?.addEventListener('input', estimatePrice);

  sampleForm?.addEventListener('submit', async function (event) {
    event.preventDefault();
    const status = document.querySelector('[data-sample-form-status]');
    const submit = document.querySelector('[data-sample-submit]');
    submit.disabled = true;
    status.textContent = 'Adding sample…';
    const body = new FormData();
    body.append('product_id', currentProduct.product_id);
    body.append('finish', selectedFinish);
    if (currentProduct.mode === 'standard') {
      body.append('quantity', document.getElementById('sample_quantity').value || '1');
    } else {
      body.append('sample_size_grade_id', selectedGrade?.id || '');
      body.append('weight_kg', document.getElementById('sample_weight').value || '');
    }
    try {
      const data = await jsonFetch('/samples/cart', { method: 'POST', body: body });
      setCount(data.quote?.item_count || 0);
      modal(sampleModalEl)?.hide();
      modal(addedModalEl)?.show();
      status.textContent = '';
    } catch (error) {
      status.textContent = error.message;
      status.classList.add('is-error');
    } finally {
      submit.disabled = false;
    }
  });

  document.getElementById('bulk_inquiry_form')?.addEventListener('submit', async function (event) {
    event.preventDefault();
    const form = event.currentTarget;
    const status = form.querySelector('[data-inquiry-status]');
    const button = document.querySelector('[form="bulk_inquiry_form"]');
    if (form.dataset.submitting === 'true') return;
    form.dataset.submitting = 'true';
    button.disabled = true;
    status.textContent = 'Sending inquiry…';
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf }
      });
      const data = await response.json();
      if (!response.ok || !data.ok) throw new Error(data.message || 'The inquiry could not be sent.');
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

  const billingToggle = document.querySelector('input[type="checkbox"][name="billing_same_as_shipping"]');
  const billingFields = document.querySelector('[data-billing-fields]');
  function syncBilling() {
    if (!billingToggle || !billingFields) return;
    billingFields.hidden = billingToggle.checked;
  }
  billingToggle?.addEventListener('change', syncBilling);
  syncBilling();

  function clampStepper(stepper, value) {
    const min = Number(stepper.dataset.min || 1);
    const max = Number(stepper.dataset.max || 50);
    const step = Number(stepper.dataset.step || 1);
    let next = Number(value);
    if (!Number.isFinite(next)) next = min;
    next = Math.min(max, Math.max(min, next));
    const steps = Math.round((next - min) / step);
    return Number((min + (steps * step)).toFixed(2));
  }

  function bindSteppers(root, onChange) {
    (root || document).querySelectorAll('[data-sample-stepper]').forEach(function (stepper) {
      if (stepper.dataset.bound === 'true') return;
      stepper.dataset.bound = 'true';
      const input = stepper.querySelector('[data-stepper-input]');
      stepper.querySelector('[data-stepper-dec]')?.addEventListener('click', function () {
        input.value = clampStepper(stepper, Number(input.value) - Number(stepper.dataset.step || 1));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        if (onChange) onChange(stepper, input);
      });
      stepper.querySelector('[data-stepper-inc]')?.addEventListener('click', function () {
        input.value = clampStepper(stepper, Number(input.value) + Number(stepper.dataset.step || 1));
        input.dispatchEvent(new Event('change', { bubbles: true }));
        if (onChange) onChange(stepper, input);
      });
      input?.addEventListener('change', function () {
        input.value = clampStepper(stepper, input.value);
        if (onChange) onChange(stepper, input);
      });
    });
  }

  bindSteppers(document.getElementById('sampleSelectionModal'), function () { estimatePrice(); });

  const cartPage = document.querySelector('[data-sample-cart-page]');
  if (cartPage) {
    const status = cartPage.querySelector('[data-cart-status]');
    let pending = false;

    function renderSummary(quote) {
      const groups = cartPage.querySelector('[data-cart-groups]');
      const shipping = cartPage.querySelector('[data-cart-shipping]');
      const total = cartPage.querySelector('[data-cart-total]');
      if (groups) {
        groups.innerHTML = (quote.groups || []).map(function (group) {
          return '<div class="sample-summary-row"><span>' + group.label + '</span><strong>$' + Number(group.amount).toFixed(2) + '</strong></div><p class="sample-help">' + group.formula + '</p>';
        }).join('');
      }
      if (shipping) shipping.textContent = quote.shipping_is_free ? 'Free' : '$' + Number(quote.shipping || 0).toFixed(2);
      if (total) total.textContent = '$' + Number(quote.total || 0).toFixed(2) + ' USD';
      setCount(quote.item_count || 0);
    }

    async function updateLine(line, value) {
      if (pending) return;
      pending = true;
      line.classList.add('is-updating');
      const errorEl = line.querySelector('[data-line-error]');
      if (errorEl) { errorEl.hidden = true; errorEl.textContent = ''; }
      const stepper = line.querySelector('[data-sample-stepper]');
      const payload = stepper?.dataset.kind === 'weight' ? { weight_kg: value } : { quantity: value };
      try {
        const data = await jsonFetch('/samples/cart/' + line.dataset.cartLine, {
          method: 'PATCH',
          headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrf,
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: JSON.stringify(payload)
        });
        renderSummary(data.quote || {});
        if (status) status.textContent = '';
      } catch (error) {
        if (errorEl) {
          errorEl.hidden = false;
          errorEl.textContent = error.message;
        }
      } finally {
        pending = false;
        line.classList.remove('is-updating');
      }
    }

    bindSteppers(cartPage, function (stepper, input) {
      const line = stepper.closest('[data-cart-line]');
      if (line) updateLine(line, input.value);
    });

    cartPage.querySelectorAll('[data-cart-remove]').forEach(function (button) {
      button.addEventListener('click', async function () {
        if (pending) return;
        pending = true;
        button.disabled = true;
        try {
          const data = await jsonFetch('/samples/cart/' + button.dataset.cartRemove, {
            method: 'DELETE',
            headers: {
              Accept: 'application/json',
              'X-CSRF-TOKEN': csrf,
              'X-Requested-With': 'XMLHttpRequest'
            }
          });
          if (!data.quote || !data.quote.lines || data.quote.lines.length === 0) {
            window.location.reload();
            return;
          }
          button.closest('[data-cart-line]')?.remove();
          renderSummary(data.quote);
        } catch (error) {
          if (status) {
            status.textContent = error.message;
            status.classList.add('is-error');
          }
          button.disabled = false;
        } finally {
          pending = false;
        }
      });
    });
  }

  const payButton = document.getElementById('razorpay_pay');
  payButton?.addEventListener('click', function () {
    const payment = JSON.parse(payButton.dataset.payment || '{}');
    const status = document.getElementById('payment_status');
    if (!window.Razorpay || !payment.order_id) {
      status.textContent = 'Payment could not be started.';
      return;
    }
    const checkout = new Razorpay({
      key: payment.key,
      amount: payment.amount,
      currency: payment.currency,
      name: payment.name,
      description: payment.description,
      order_id: payment.order_id,
      prefill: payment.prefill,
      handler: async function (response) {
        status.textContent = 'Verifying payment…';
        try {
          const result = await jsonFetch(window.location.pathname, {
            method: 'POST',
            headers: {
              Accept: 'application/json',
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': csrf,
              'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(response)
          });
          window.location.href = result.redirect;
        } catch (error) {
          status.textContent = error.message || 'Payment could not be verified.';
        }
      }
    });
    checkout.on('payment.failed', function () {
      status.textContent = 'Payment failed. You can try again.';
    });
    checkout.open();
  });
})();
