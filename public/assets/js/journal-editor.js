/* The blog page editor: live preview, choosing stories and stones, and saving without leaving the page. */
(() => {
  const root = document.querySelector('[data-journal-editor]');
  if (!root) return;

  const form = root.querySelector('[data-journal-form]');
  const note = form.querySelector('[data-save-note]');
  const saveButton = form.querySelector('button[type="submit"]');
  const preview = root.querySelector('[data-preview]');
  const stage = root.querySelector('[data-preview-stage]');
  const frame = root.querySelector('[data-preview-frame]');
  const previewNote = root.querySelector('[data-preview-note]');
  const chooser = document.getElementById('journal-chooser');
  const calm = window.matchMedia('(prefers-reduced-motion: reduce)');
  const photoTargets = { cover: '[data-part="cover"] picture', maker_photo: '[data-part="people"] picture' };

  /* ---------- Saved or not ---------- */
  const isUpload = (name) => name in photoTargets;
  const entries = (withPhotos = true) => [...new FormData(form).entries()]
    .filter(([name, value]) => name !== '_token' && name !== '_method' && (value instanceof File ? withPhotos && value.size > 0 : withPhotos || !name.startsWith('remove_')))
    .map(([name, value]) => [name, value instanceof File ? `${value.name}:${value.size}:${value.lastModified}` : value]);
  const state = () => JSON.stringify(entries());
  let saved = null;
  let saving = false;

  const say = (text, tone) => {
    note.textContent = text;
    note.className = `ap-save-note is-${tone}`;
  };
  const isDirty = () => state() !== saved;
  const showState = () => {
    if (saving) return;
    if (isDirty()) say('Unsaved changes', 'dirty');
    else say('All changes are saved', 'saved');
  };
  window.addEventListener('beforeunload', (event) => {
    if (saving || isDirty()) event.preventDefault();
  });

  /* ---------- Edit and Preview tabs on narrow screens ---------- */
  const tabs = [...root.querySelectorAll('[data-view-tab]')];
  const showView = (view) => {
    root.dataset.view = view;
    tabs.forEach((tab) => {
      const chosen = tab.dataset.viewTab === view;
      tab.setAttribute('aria-selected', String(chosen));
      tab.tabIndex = chosen ? 0 : -1;
    });
    fit();
    if (view === 'preview') scrollToPart(currentPart);
  };
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => showView(tab.dataset.viewTab));
    tab.addEventListener('keydown', (event) => {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      event.preventDefault();
      const next = tabs[(index + 1) % tabs.length];
      showView(next.dataset.viewTab);
      next.focus();
    });
  });

  /* ---------- Preview size ---------- */
  let device = 1440;
  function fit() {
    const room = stage.clientWidth;
    if (!room) return;
    const scale = Math.min(1, room / device);
    frame.style.width = `${device}px`;
    frame.style.height = `${stage.clientHeight / scale}px`;
    frame.style.transform = `scale(${scale})`;
    frame.style.left = `${Math.max(0, (room - device * scale) / 2)}px`;
    if (page()?.documentElement) page().documentElement.style.scrollbarWidth = device > 1000 ? 'thin' : 'none';
  }
  root.querySelectorAll('[data-device]').forEach((button) => button.addEventListener('click', () => {
    device = Number(button.dataset.device);
    root.querySelectorAll('[data-device]').forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
    fit();
    requestAnimationFrame(() => scrollToPart(currentPart, false));
  }));
  new ResizeObserver(fit).observe(stage);

  /* ---------- Live preview ---------- */
  let currentPart = 'cover';
  let shownParts = [];
  let timer = null;
  let request = null;
  const photoUrls = {};

  const page = () => frame.contentDocument;
  const partHtml = (main) => [...main.children].map((part) => part.outerHTML);

  function prepare() {
    const main = page()?.querySelector('main');
    if (!main) return false;
    const style = page().createElement('style');
    style.textContent = 'a,button,input,select,textarea,label{pointer-events:none!important}html{scroll-behavior:auto!important}';
    page().head.append(style);
    shownParts = partHtml(main);
    settle();
    return true;
  }

  /* Links stay visible but cannot be opened, and a photo that is not saved yet is shown from this computer. */
  function settle() {
    page().querySelectorAll('a, button, input, summary, [tabindex]').forEach((item) => item.setAttribute('tabindex', '-1'));
    Object.entries(photoUrls).forEach(([name, url]) => {
      const picture = url && page().querySelector(photoTargets[name]);
      const image = picture?.querySelector('img');
      if (!image) return;
      picture.querySelectorAll('source').forEach((source) => source.remove());
      image.removeAttribute('srcset');
      image.src = url;
      image.alt = form.elements[name === 'cover' ? 'cover_image_alt' : 'maker_image_alt'].value;
    });
  }

  function scrollToPart(name, smooth = true) {
    const part = page()?.querySelector(`[data-part="${name}"]`);
    if (!part) return;
    const header = page().querySelector('header');
    const offset = name === 'cover' ? 400 : (header?.offsetHeight || 0) + 12;
    frame.contentWindow.scrollTo({
      top: Math.max(0, part.getBoundingClientRect().top + frame.contentWindow.scrollY - offset),
      behavior: smooth && !calm.matches ? 'smooth' : 'auto',
    });
  }

  async function refresh(part = currentPart) {
    request?.abort();
    request = new AbortController();
    const { signal } = request;
    const data = new FormData(form);
    ['_method', ...Object.keys(photoTargets)].forEach((name) => data.delete(name));
    previewNote.textContent = 'Updating…';
    try {
      const response = await fetch(preview.dataset.previewUrl, { method: 'POST', body: data, signal, redirect: 'error', headers: { Accept: 'text/html' } });
      if (!response.ok) throw new Error(String(response.status));
      const fresh = new DOMParser().parseFromString(await response.text(), 'text/html').querySelector('main');
      const main = page()?.querySelector('main');
      if (!fresh || !main) throw new Error('The preview is empty.');
      const html = partHtml(fresh);
      const parts = [...fresh.children];
      const before = shownParts.length;
      if (html.length === before) {
        parts.forEach((item, index) => {
          if (html[index] !== shownParts[index]) main.children[index].replaceWith(page().adoptNode(item));
        });
      } else {
        main.replaceChildren(...parts.map((item) => page().adoptNode(item)));
      }
      const changed = html.length !== before || html.some((text, index) => text !== shownParts[index]);
      shownParts = html;
      settle();
      previewNote.textContent = isDirty() ? 'Showing your changes. Only you see them.' : 'Showing the saved page';
      if (changed) scrollToPart(part);
    } catch (error) {
      if (error.name !== 'AbortError') previewNote.textContent = 'The preview could not update. Check your connection, or sign in again in a new tab.';
    }
  }
  const refreshSoon = (part) => {
    currentPart = part || currentPart;
    clearTimeout(timer);
    timer = setTimeout(() => refresh(currentPart), 450);
  };

  const partOf = (element) => element.closest('[data-editor-part]')?.dataset.editorPart;
  frame.addEventListener('load', () => {
    if (!prepare()) { previewNote.textContent = 'The preview could not open. Reload this page to try again.'; return; }
    fit();
    if (isDirty()) refresh();
  });
  if (page()?.readyState === 'complete' && page().querySelector('main')) prepare();

  root.querySelectorAll('[data-editor-part]').forEach((part) => {
    part.querySelector('summary').addEventListener('click', () => {
      if (part.open) return;
      currentPart = part.dataset.editorPart;
      scrollToPart(currentPart);
    });
    part.addEventListener('focusin', () => {
      const name = partOf(part);
      if (name === currentPart) return;
      currentPart = name;
      scrollToPart(name);
    });
  });

  /* ---------- Messages next to wrong fields ---------- */
  const fieldFor = (name) => [...form.elements].find((field) => field.name === name && field.type !== 'hidden');
  const describe = (field, id, add) => {
    const ids = new Set((field.getAttribute('aria-describedby') || '').split(' ').filter(Boolean));
    if (add) ids.add(id); else ids.delete(id);
    if (ids.size) field.setAttribute('aria-describedby', [...ids].join(' ')); else field.removeAttribute('aria-describedby');
  };
  const message = (text) => {
    const line = document.createElement('p');
    line.className = 'ap-error';
    const icon = document.createElement('i');
    icon.className = 'bi bi-exclamation-circle';
    icon.setAttribute('aria-hidden', 'true');
    line.append(icon, text);
    return line;
  };
  const countErrors = () => root.querySelectorAll('[data-editor-part]').forEach((part) => {
    const count = part.querySelectorAll('.ap-error').length;
    const badge = part.querySelector('[data-part-errors]');
    badge.hidden = count === 0;
    badge.textContent = count === 1 ? '1 to correct' : `${count} to correct`;
  });
  const clearError = (box) => {
    box?.querySelectorAll('.ap-error').forEach((line) => line.remove());
    box?.querySelectorAll('[aria-invalid]').forEach((field) => {
      field.removeAttribute('aria-invalid');
      describe(field, `${field.id}-error`, false);
    });
    box?.querySelectorAll('.is-wrong').forEach((item) => item.classList.remove('is-wrong'));
    countErrors();
  };
  const showErrors = (errors) => {
    form.querySelectorAll('.ap-field, .ap-check-field').forEach(clearError);
    let first = null;
    Object.entries(errors).forEach(([key, texts]) => {
      const [name, index] = key.split('.');
      const picker = form.querySelector(`[data-picker="${name}"]`);
      const field = picker ? picker.querySelector('[data-picker-open]') : fieldFor(name);
      if (!field) return;
      const box = picker || field.closest('.ap-field, .ap-check-field') || field.parentElement;
      const line = message(texts[0]);
      if (![...box.querySelectorAll('.ap-error')].some((other) => other.textContent === line.textContent)) box.append(line);
      if (picker) {
        picker.querySelectorAll('[data-picked] > li')[index]?.classList.add('is-wrong');
      } else {
        line.id = `${field.id}-error`;
        field.setAttribute('aria-invalid', 'true');
        describe(field, line.id, true);
      }
      box.closest('details').open = true;
      if (!first || field.compareDocumentPosition(first) & Node.DOCUMENT_POSITION_FOLLOWING) first = field;
    });
    countErrors();
    if (first) {
      showView('edit');
      first.focus({ preventScroll: true });
      first.scrollIntoView({ block: 'center', behavior: calm.matches ? 'auto' : 'smooth' });
    }
  };

  /* ---------- Changes in the form ---------- */
  const syncSwitches = () => form.querySelectorAll('[data-part-state]').forEach((badge) => {
    const on = fieldFor(badge.dataset.partState).checked;
    badge.textContent = on ? 'On' : 'Off';
    badge.classList.toggle('is-good', on);
  });
  const syncLink = () => {
    const chosen = form.querySelector('[name="maker_link"]:checked')?.value;
    form.querySelectorAll('[data-link-choice]').forEach((box) => { box.hidden = box.dataset.linkChoice !== chosen; });
  };
  form.addEventListener('input', (event) => {
    if (event.target.type === 'file') return;
    clearError(event.target.closest('.ap-field, .ap-check-field'));
    syncSwitches();
    syncLink();
    showState();
    refreshSoon(partOf(event.target));
  });
  form.addEventListener('change', (event) => {
    if (event.target.type !== 'file') return;
    const { name, files } = event.target;
    clearError(event.target.closest('.ap-field'));
    if (photoUrls[name]) URL.revokeObjectURL(photoUrls[name]);
    photoUrls[name] = files[0] ? URL.createObjectURL(files[0]) : null;
    if (files[0]) fieldFor(`remove_${name}`).checked = false;
    showState();
    shownParts = shownParts.map(() => '');
    refreshSoon(partOf(event.target));
  });

  /* ---------- Choosing stories and stones ---------- */
  const search = chooser.querySelector('[data-chooser-search]');
  const list = chooser.querySelector('[data-chooser-list]');
  const chooserNote = chooser.querySelector('[data-chooser-note]');
  let picker = null;
  let results = null;

  const idsIn = (box) => [...box.querySelectorAll('[data-picked] > li')].map((item) => Number(item.dataset.id));
  const usedIds = (box) => {
    if (box.dataset.source !== form.querySelector('[data-picker="edit_posts"]').dataset.source) return new Set(idsIn(box));
    const linksToStory = form.querySelector('[name="maker_link"]:checked')?.value === 'story';
    return new Set(['edit_posts', ...(linksToStory || box.dataset.picker === 'maker_story' ? ['maker_story'] : [])]
      .flatMap((name) => idsIn(form.querySelector(`[data-picker="${name}"]`))));
  };
  const syncPicker = (box) => {
    const items = [...box.querySelectorAll('[data-picked] > li')];
    const limit = Number(box.dataset.limit);
    items.forEach((item, index) => {
      const up = item.querySelector('[data-move="-1"]');
      const down = item.querySelector('[data-move="1"]');
      if (up) up.disabled = index === 0;
      if (down) down.disabled = index === items.length - 1;
    });
    const line = box.querySelector('[data-picker-note]');
    const fills = box.dataset.picker === 'edit_posts' && items.length < limit ? ' The newest stories fill the other places.' : '';
    line.textContent = items.length === 0 ? line.dataset.empty : limit === 1 ? '' : `${items.length} of ${limit} chosen.${fills}`;
    const open = box.querySelector('[data-picker-open]');
    open.disabled = limit > 1 && items.length >= limit;
    open.lastChild.textContent = limit === 1 && items.length ? ' Choose another one' : ` ${box.dataset.choose}`;
  };
  const picked = (box) => {
    clearError(box);
    syncPicker(box);
    showState();
    refreshSoon(partOf(box));
  };
  const icon = (name) => {
    const mark = document.createElement('i');
    mark.className = `bi ${name}`;
    mark.setAttribute('aria-hidden', 'true');
    return mark;
  };
  const photo = (item) => {
    const box = document.createElement('span');
    box.className = 'journal-picked-photo';
    if (item.image) {
      const image = new Image();
      image.alt = '';
      image.loading = 'lazy';
      image.src = item.image;
      box.append(image);
    } else {
      box.append(icon('bi-image'));
    }
    return box;
  };
  const words = (item) => {
    const box = document.createElement('span');
    box.className = 'journal-picked-text';
    const title = document.createElement('strong');
    title.textContent = item.title;
    const detail = document.createElement('small');
    detail.textContent = item.detail;
    box.append(title, detail);
    return box;
  };
  const tool = (label, mark, data) => {
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'ap-icon-btn';
    button.setAttribute('aria-label', label);
    Object.assign(button.dataset, data);
    button.append(icon(mark));
    return button;
  };
  const addItem = (box, item) => {
    const row = document.createElement('li');
    row.dataset.id = item.id;
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = box.dataset.input;
    input.value = item.id;
    const tools = document.createElement('span');
    tools.className = 'journal-picked-tools';
    if (Number(box.dataset.limit) > 1) {
      tools.append(tool(`Move ${item.title} up`, 'bi-arrow-up', { move: '-1' }), tool(`Move ${item.title} down`, 'bi-arrow-down', { move: '1' }));
    }
    const remove = tool(`Remove ${item.title}`, 'bi-x-lg', { drop: '' });
    remove.classList.add('is-danger');
    tools.append(remove);
    row.append(input, photo(item), words(item), tools);
    const target = box.querySelector('[data-picked]');
    if (Number(box.dataset.limit) === 1) target.replaceChildren(row); else target.append(row);
  };

  const load = async () => {
    results?.abort();
    results = new AbortController();
    const { signal } = results;
    chooserNote.textContent = 'Loading…';
    try {
      const response = await fetch(`${picker.dataset.source}?q=${encodeURIComponent(search.value.trim())}`, { signal, redirect: 'error', headers: { Accept: 'application/json' } });
      if (!response.ok) throw new Error(String(response.status));
      const { data } = await response.json();
      const used = usedIds(picker);
      list.replaceChildren(...data.map((item) => {
        const row = document.createElement('li');
        const button = document.createElement('button');
        button.type = 'button';
        button.append(photo(item), words(item));
        if (used.has(item.id)) {
          button.disabled = true;
          button.querySelector('small').textContent = 'Already chosen';
        }
        button.addEventListener('click', () => {
          const box = picker;
          addItem(box, item);
          chooser.close();
          picked(box);
        });
        row.append(button);
        return row;
      }));
      chooserNote.textContent = data.length === 0 ? 'Nothing found. Try another word.' : data.length === 24 ? 'Showing the first 24. Search to find others.' : '';
    } catch (error) {
      if (error.name !== 'AbortError') chooserNote.textContent = 'The list did not load. Check your connection and try again.';
    }
  };
  let searchTimer = null;
  search.addEventListener('input', () => { clearTimeout(searchTimer); searchTimer = setTimeout(load, 250); });
  search.addEventListener('keydown', (event) => { if (event.key === 'Enter') event.preventDefault(); });
  chooser.querySelector('[data-chooser-close]').addEventListener('click', () => chooser.close());
  chooser.addEventListener('click', (event) => { if (event.target === chooser) chooser.close(); });
  chooser.addEventListener('close', () => {
    const open = picker?.querySelector('[data-picker-open]');
    (open?.disabled ? picker.querySelector('[data-picked] > li:last-child [data-drop]') : open)?.focus();
  });

  form.querySelectorAll('[data-picker]').forEach((box) => {
    syncPicker(box);
    box.querySelector('[data-picker-open]').addEventListener('click', () => {
      picker = box;
      chooser.querySelector('[data-chooser-title]').textContent = box.dataset.choose;
      search.value = '';
      list.replaceChildren();
      chooser.showModal();
      search.focus();
      load();
    });
    box.querySelector('[data-picked]').addEventListener('click', (event) => {
      const button = event.target.closest('button');
      const item = button?.closest('li');
      if (!item) return;
      if ('drop' in button.dataset) {
        item.remove();
        picked(box);
        box.querySelector('[data-picker-open]').focus();
        return;
      }
      if (button.dataset.move === '-1') item.previousElementSibling?.before(item);
      else item.nextElementSibling?.after(item);
      picked(box);
      (button.disabled ? item.querySelector('[data-move]:not(:disabled)') : button)?.focus();
    });
  });

  /* ---------- Save ---------- */
  const afterSave = (photos, sentFiles) => {
    Object.entries(photos).forEach(([name, photoState]) => {
      const input = fieldFor(name);
      const file = input.files[0];
      const box = input.closest('[data-photo]');
      const image = box.querySelector('[data-photo-image]');
      image.dataset.saved = photoState.url;
      if (!file || file === sentFiles[name]) {
        input.value = '';
        image.src = photoState.url;
        box.querySelector('[data-photo-note]').textContent = '';
        fieldFor(`remove_${name}`).checked = false;
        if (photoUrls[name]) URL.revokeObjectURL(photoUrls[name]);
        photoUrls[name] = null;
      }
      form.querySelector(`[data-photo-remove="${name}"]`).hidden = !photoState.own;
    });
  };
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (saving) return;
    saving = true;
    say('Saving…', 'dirty');
    saveButton.setAttribute('aria-busy', 'true');
    const data = new FormData(form);
    const sentFiles = Object.fromEntries(Object.keys(photoTargets).map((name) => [name, fieldFor(name).files[0]]));
    const sent = JSON.stringify(entries(false));
    let problem = null;
    try {
      const response = await fetch(form.action, { method: 'POST', body: data, redirect: 'error', headers: { Accept: 'application/json' } });
      if (response.ok) {
        const { photos } = await response.json();
        form.querySelectorAll('.ap-field, .ap-check-field').forEach(clearError);
        root.closest('main').querySelectorAll('.ap-alert.is-bad').forEach((alert) => alert.remove());
        afterSave(photos, sentFiles);
        saved = sent;
        shownParts = shownParts.map(() => '');
        refresh();
      } else if (response.status === 422) {
        const { errors } = await response.json();
        problem = 'Not saved. Correct the marked fields.';
        showErrors(errors);
      } else if (response.status === 401 || response.status === 403 || response.status === 419) {
        problem = 'Not saved. Sign in again in a new tab, then save here.';
      } else {
        problem = response.status === 413 ? 'Not saved. Use smaller photos.' : 'Not saved. Try again in a moment.';
      }
    } catch (error) {
      problem = 'Not saved. Check your connection and try again.';
    }
    saving = false;
    saveButton.removeAttribute('aria-busy');
    if (problem) say(problem, 'error'); else showState();
  });

  /* A form that came back with mistakes was not saved yet. */
  syncLink();
  syncSwitches();
  countErrors();
  saved = root.querySelector('.ap-error') ? '' : state();
  showState();
  if (root.querySelector('.ap-error')) say('Not saved. Correct the marked fields.', 'error');
  root.classList.add('is-ready');
  fit();
})();
