/**
 * Inline content-field editor (modal) for public / admin editable fields.
 * Built as IIFE into `src/Resources/public/js/page-builder-inline-edit.js`.
 */
import { createBundleLogger } from './logger';

declare const __PAGE_BUILDER_KIT_BUILD_TIME__: string;

createBundleLogger('page-builder-kit/inline-edit', {
  buildTime: typeof __PAGE_BUILDER_KIT_BUILD_TIME__ !== 'undefined' ? __PAGE_BUILDER_KIT_BUILD_TIME__ : undefined,
}).scriptLoaded();

export {};

declare global {
  interface Window {
    __pbkInlineEditInit?: boolean;
  }
}

type FieldInput = HTMLInputElement | HTMLSelectElement | HTMLTextAreaElement;

type SaveResponse = {
  ok?: boolean;
  error?: string;
  message?: string;
  value?: unknown;
};

/**
 * Per-locale values of the open field (2.2 locale tabs): `loaded` from the field API (sent back as `original`),
 * `values` as edited and `dirty` = the locales the user edited (2.2.0, ZJU-M1: a locale only viewed is never posted,
 * so a missing value keeps its default-locale fallback and another editor's later save is not overwritten).
 */
type LocaleState = {
  fieldLocale: string;
  active: string;
  loaded: Record<string, unknown> | null;
  values: Record<string, unknown>;
  dirty: Record<string, boolean>;
};

function initInlineEdit(): void {
  if (window.__pbkInlineEditInit) {
    return;
  }
  window.__pbkInlineEditInit = true;

  const modalEl = document.querySelector<HTMLElement>('[data-pbk-field-modal]');
  if (!modalEl) {
    return;
  }
  const modal = modalEl;

  const titleEl = modal.querySelector<HTMLElement>('[data-pbk-modal-title]');
  const bodyEl = modal.querySelector<HTMLElement>('[data-pbk-modal-body]');
  const errorEl = modal.querySelector<HTMLElement>('[data-pbk-modal-error]');
  const saveBtn = modal.querySelector<HTMLButtonElement>('[data-pbk-modal-save]');
  // 2.2 (public.field_modal.locale_tabs): one tab per locale, switched in place; absent by default.
  const tabsEl = modal.querySelector<HTMLElement>('[data-pbk-locale-tabs]');
  let activeRoot: HTMLElement | null = null;
  let activeOptions: string[] = [];
  let localeState: LocaleState | null = null;

  function showError(msg: string): void {
    if (!errorEl) return;
    errorEl.hidden = !msg;
    errorEl.textContent = msg || '';
  }

  function buildInput(type: string, value: unknown, options: string[]): FieldInput {
    if (type === 'bool') {
      const input = document.createElement('input');
      input.type = 'checkbox';
      input.checked = value === true || value === '1' || value === 'true';
      input.id = 'pbk-field-input';
      return input;
    }
    if (type === 'select') {
      const input = document.createElement('select');
      input.id = 'pbk-field-input';
      for (const opt of options) {
        const o = document.createElement('option');
        o.value = opt;
        o.textContent = opt;
        if (String(value) === String(opt)) o.selected = true;
        input.appendChild(o);
      }
      return input;
    }
    if (type === 'text' || type === 'richtext' || type === 'html' || type === 'raw') {
      const input = document.createElement('textarea');
      input.rows = type === 'text' ? 4 : 8;
      input.value = value == null ? '' : String(value);
      input.id = 'pbk-field-input';
      input.className = 'pbk-field-modal__control';
      return input;
    }
    const input = document.createElement('input');
    input.id = 'pbk-field-input';
    input.className = 'pbk-field-modal__control';
    if (type === 'number') input.type = 'number';
    else if (type === 'url' || type === 'image') input.type = 'url';
    else input.type = 'text';
    if (type === 'icon') input.placeholder = 'bi bi-star';
    input.value = value == null ? '' : String(value);
    return input;
  }

  function readInput(type: string, input: FieldInput): string | boolean {
    if (type === 'bool' && input instanceof HTMLInputElement) {
      return input.checked;
    }
    return input.value;
  }

  function readOptions(root: HTMLElement): string[] {
    try {
      const parsed: unknown = JSON.parse(root.getAttribute('data-pbk-options') || '[]');
      return Array.isArray(parsed) ? parsed.map(String) : [];
    } catch {
      return [];
    }
  }

  function tabList(): HTMLElement[] {
    return tabsEl ? Array.from(tabsEl.querySelectorAll<HTMLElement>('[data-pbk-locale-tab]')) : [];
  }

  /**
   * Selects a locale tab (MWG tablist pattern): `aria-selected`, roving `tabindex`, `focusgroupstart`, the UiKit
   * `tab` / `tab_active` slot classes, and the modal body (role="tabpanel") labelled by the selected tab.
   */
  function markTabs(locale: string): void {
    if (!tabsEl) return;
    const inactive = tabsEl.getAttribute('data-pbk-class-tab');
    const active = tabsEl.getAttribute('data-pbk-class-tab-active');
    tabList().forEach((tab) => {
      const current = tab.getAttribute('data-pbk-locale-tab') === locale;
      if (active !== null && inactive !== null) {
        tab.className = current ? active : inactive;
      }
      tab.setAttribute('aria-selected', current ? 'true' : 'false');
      tab.setAttribute('tabindex', current ? '0' : '-1');
      tab.toggleAttribute('focusgroupstart', current);
      if (current && tab.id) {
        bodyEl?.setAttribute('aria-labelledby', tab.id);
      }
    });
  }

  /** Marks the active locale dirty on the first edit of the control (ZJU-M1). */
  function watchInput(input: FieldInput): FieldInput {
    const mark = () => {
      if (localeState) localeState.dirty[localeState.active] = true;
    };
    input.addEventListener('input', mark);
    input.addEventListener('change', mark);
    return input;
  }

  /** Replaces the modal control with one holding `value` (same type, options and id). */
  function replaceInput(type: string, value: unknown): void {
    bodyEl?.querySelector<FieldInput>('#pbk-field-input')?.replaceWith(watchInput(buildInput(type, value, activeOptions)));
  }

  /** Loads the field in every locale (GET on the save URL) for the locale tabs. */
  function loadLocales(root: HTMLElement, state: LocaleState): void {
    const url = root.getAttribute('data-pbk-save-url');
    if (!url || !tabsEl) return;
    fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } })
      .then(async (res) => {
        if (!res.ok) throw new Error('HTTP ' + res.status);
        return (await res.json()) as { values?: Record<string, unknown> };
      })
      .then((data) => {
        if (localeState !== state || !data || typeof data.values !== 'object' || data.values === null) {
          return;
        }
        const type = root.getAttribute('data-pbk-type') || 'string';
        const input = bodyEl?.querySelector<FieldInput>('#pbk-field-input');
        // Keep what the editor already typed in the field locale; take the stored values of the others.
        state.loaded = { ...data.values };
        state.values = { ...data.values };
        if (input && state.dirty[state.active]) {
          state.values[state.active] = readInput(type, input);
        }
      })
      .catch(() => {
        if (localeState === state) {
          showError(tabsEl.getAttribute('data-pbk-label-load-failed') || 'Load failed');
        }
      });
  }

  function switchLocale(next: string): void {
    const state = localeState;
    if (!state || !state.loaded || !activeRoot || !bodyEl || next === state.active) return;
    const type = activeRoot.getAttribute('data-pbk-type') || 'string';
    const input = bodyEl.querySelector<FieldInput>('#pbk-field-input');
    if (input && state.dirty[state.active]) {
      state.values[state.active] = readInput(type, input);
    }
    state.active = next;
    replaceInput(type, state.values[next] ?? '');
    markTabs(next);
  }

  function openEditor(root: HTMLElement): void {
    if (!titleEl || !bodyEl) return;
    activeRoot = root;
    showError('');
    const type = root.getAttribute('data-pbk-type') || 'string';
    const label = root.getAttribute('data-pbk-label') || root.getAttribute('data-pbk-key') || '';
    const options = readOptions(root);
    activeOptions = options;
    const valueNode = root.querySelector<HTMLElement>('[data-pbk-value]');
    let current: unknown = root.getAttribute('data-pbk-raw-value');
    if (current === null) {
      if (type === 'bool') {
        current = Boolean(
          valueNode && /^(yes|sí|oui|ja|sim)$/i.test((valueNode.textContent || '').trim()),
        );
      } else if (type === 'html' || type === 'richtext' || type === 'raw') {
        current = valueNode ? valueNode.innerHTML : '';
      } else if (type === 'image') {
        const img = valueNode?.querySelector('img');
        current = img ? img.getAttribute('src') : '';
      } else if (type === 'icon') {
        const icon = valueNode?.querySelector('i');
        current = icon ? icon.className : (valueNode?.textContent?.trim() ?? '');
      } else if (type === 'url') {
        const a = valueNode?.querySelector('a');
        current = a ? a.getAttribute('href') : (valueNode?.textContent?.trim() ?? '');
      } else {
        current = valueNode?.textContent?.trim() ?? '';
      }
    }

    titleEl.textContent = label;
    bodyEl.innerHTML = '';
    const labelEl = document.createElement('label');
    labelEl.className = 'pbk-field-modal__label';
    labelEl.setAttribute('for', 'pbk-field-input');
    labelEl.textContent = label;
    const input = buildInput(type, current, options);
    bodyEl.appendChild(labelEl);
    bodyEl.appendChild(input);
    if (tabsEl) {
      const fieldLocale = root.getAttribute('data-pbk-locale') || '';
      localeState = { fieldLocale, active: fieldLocale, loaded: null, values: {}, dirty: {} };
      watchInput(input);
      markTabs(fieldLocale);
      loadLocales(root, localeState);
    }
    modal.hidden = false;
    const dialog = modal as HTMLDialogElement;
    if (typeof dialog.showModal === 'function') {
      dialog.showModal();
    }
    input.focus();
  }

  function applyValueToDom(root: HTMLElement, type: string, value: unknown): void {
    const valueNode = root.querySelector<HTMLElement>('[data-pbk-value]');
    if (!valueNode) return;
    root.setAttribute(
      'data-pbk-raw-value',
      typeof value === 'boolean' ? (value ? '1' : '0') : String(value),
    );
    if (type === 'bool') {
      valueNode.textContent = value ? 'Yes' : 'No';
    } else if (type === 'image') {
      valueNode.innerHTML = value
        ? '<img src="' + escapeAttr(String(value)) + '" alt="" class="pbk-field__img">'
        : '';
    } else if (type === 'icon') {
      valueNode.innerHTML = value
        ? '<i class="' + escapeAttr(String(value)) + '" aria-hidden="true"></i>'
        : '';
    } else if (type === 'url') {
      valueNode.innerHTML = value
        ? '<a href="' + escapeAttr(String(value)) + '">' + escapeHtml(String(value)) + '</a>'
        : '';
    } else if (type === 'html' || type === 'richtext' || type === 'raw') {
      valueNode.innerHTML = value == null ? '' : String(value);
    } else {
      valueNode.textContent = value == null ? '' : String(value);
    }
  }

  function escapeAttr(s: string): string {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/"/g, '&quot;')
      .replace(/</g, '&lt;');
  }

  function escapeHtml(s: string): string {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;');
  }

  function closeModal(): void {
    const dialog = modal as HTMLDialogElement;
    if (typeof dialog.close === 'function') dialog.close();
    modal.hidden = true;
    activeRoot = null;
    localeState = null;
  }

  function save(): void {
    if (!activeRoot || !bodyEl || !saveBtn) return;
    const input = bodyEl.querySelector<FieldInput>('#pbk-field-input');
    if (!input) return;
    const type = activeRoot.getAttribute('data-pbk-type') || 'string';
    const value = readInput(type, input);
    const url = activeRoot.getAttribute('data-pbk-save-url');
    const csrf = activeRoot.getAttribute('data-pbk-csrf');
    const locale = activeRoot.getAttribute('data-pbk-locale');
    const label = activeRoot.getAttribute('data-pbk-label');
    const state = localeState;
    let labels: Record<string, string> = {};
    try {
      const parsed: unknown = JSON.parse(activeRoot.getAttribute('data-pbk-labels') || '{}');
      labels =
        parsed !== null && typeof parsed === 'object' && !Array.isArray(parsed)
          ? Object.fromEntries(
              Object.entries(parsed as Record<string, unknown>).map(([k, v]) => [k, String(v)]),
            )
          : {};
    } catch {
      labels = {};
    }
    if (label && locale && !labels[locale]) {
      labels[locale] = label;
    }
    const required = activeRoot.getAttribute('data-pbk-required') === '1';
    const options = readOptions(activeRoot);

    if (!url) {
      showError('Missing save URL');
      return;
    }

    saveBtn.disabled = true;
    showError('');

    const post = (postLocale: string | null, postValue: unknown, original?: { value: unknown }) =>
      fetch(url, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': csrf ?? '',
        },
        credentials: 'same-origin',
        body: JSON.stringify({
          locale: postLocale,
          value: postValue,
          type,
          label,
          labels,
          required,
          options,
          // 2.2.0 (ZJU-M1): the value this modal loaded; the API answers 409 when another editor changed it since.
          ...(original ? { original: original.value } : {}),
        }),
      }).then(async (res) => {
        const data = (await res.json()) as SaveResponse;
        return { ok: res.ok, status: res.status, data };
      });

    // Locale tabs loaded: save only the locales the user edited (the field locale first), one request each, with the
    // loaded value as `original`. Not atomic: a refused request stops the queue, the earlier locales stay saved.
    const queue: Array<[string | null, unknown, { value: unknown } | undefined]> = [];
    let showsFieldLocale = true;
    if (state && state.loaded) {
      const loaded = state.loaded;
      if (state.dirty[state.active]) {
        state.values[state.active] = value;
      }
      const edited = Object.keys(state.dirty).filter((loc) => state.dirty[loc]);
      edited.sort((a, b) => (a === state.fieldLocale ? -1 : b === state.fieldLocale ? 1 : 0));
      edited.forEach((loc) => queue.push([loc, state.values[loc], { value: loaded[loc] ?? null }]));
      showsFieldLocale = state.dirty[state.fieldLocale] === true;
    } else if (state && !Object.values(state.dirty).some(Boolean)) {
      // 2.2.1 (ZJU-L1): the locale values are still loading (or failed to load) and nothing was edited: the displayed
      // value may be the default-locale fallback, so it is never posted (and there is no `original` to send).
      closeModal();
      return;
    } else {
      queue.push([locale, value, undefined]);
    }

    let shown: unknown = value;
    const run = (index: number): Promise<SaveResponse | null> => {
      if (index >= queue.length) return Promise.resolve(null);
      const [postLocale, postValue, original] = queue[index];
      return post(postLocale, postValue, original).then((result) => {
        if (!result.ok) return result.data;
        if (index === 0) shown = result.data.value;
        return run(index + 1);
      });
    };

    run(0)
      .then((failure) => {
        saveBtn.disabled = false;
        if (failure) {
          showError(failure.message || failure.error || 'Save failed');
          return;
        }
        if (activeRoot && showsFieldLocale) {
          applyValueToDom(activeRoot, type, shown);
        }
        closeModal();
      })
      .catch(() => {
        saveBtn.disabled = false;
        showError('Network error');
      });
  }

  document.addEventListener('click', (ev) => {
    const target = ev.target;
    // A modal removed from the page (re-rendered fragment) no longer edits anything.
    if (!(target instanceof Element) || !modal.isConnected) return;
    const btn = target.closest('[data-pbk-edit]');
    if (!btn) return;
    const root = btn.closest<HTMLElement>('[data-pbk-field]');
    if (!root) return;
    ev.preventDefault();
    openEditor(root);
  });

  saveBtn?.addEventListener('click', (ev) => {
    ev.preventDefault();
    save();
  });

  modal.querySelectorAll('[data-pbk-modal-close]').forEach((btn) => {
    btn.addEventListener('click', (ev) => {
      ev.preventDefault();
      const dialog = modal as HTMLDialogElement;
      if (typeof dialog.close === 'function') {
        dialog.close();
      }
      modal.hidden = true;
      activeRoot = null;
    });
  });

  modal.addEventListener('close', () => {
    activeRoot = null;
    localeState = null;
    showError('');
  });

  tabsEl?.addEventListener('click', (ev) => {
    const target = ev.target;
    if (!(target instanceof Element)) return;
    const tab = target.closest('[data-pbk-locale-tab]');
    if (!tab) return;
    ev.preventDefault();
    switchLocale(tab.getAttribute('data-pbk-locale-tab') || '');
  });

  // Arrow keys / Home / End move between the tabs where focusgroup is not supported; selection follows focus (the
  // values are already loaded, switching is instant).
  tabsEl?.addEventListener('keydown', (ev) => {
    const tabs = tabList();
    const index = tabs.indexOf(ev.target as HTMLElement);
    if (index < 0) return;
    const keys: Record<string, number> = { ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1 };
    if (!(ev.key in keys)) return;
    ev.preventDefault();
    const next = tabs[(keys[ev.key] + tabs.length) % tabs.length];
    next.focus();
    switchLocale(next.getAttribute('data-pbk-locale-tab') || '');
  });

  // The modal form never submits natively (saves go through fetch). Replaces the former inline
  // `onsubmit="return false;"` so pages work under a strict CSP without 'unsafe-inline'.
  modal.querySelectorAll<HTMLFormElement>('form[data-pbk-field-form]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      ev.preventDefault();
    });
  });
}

initInlineEdit();
