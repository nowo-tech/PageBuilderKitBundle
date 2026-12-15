/**
 * 2.2 public.field_modal.locale_tabs: the field modal loads every locale, switches tabs in place and saves the edited
 * locales through the existing field API. 2.2.0 (ZJU-M1 / ZJU-L2): only the locales the user edited are posted, each
 * with the loaded value as `original`, and the tabs follow the MWG tablist pattern.
 */
import { afterEach, describe, expect, it, vi } from 'vitest';

/* eslint-disable @typescript-eslint/no-explicit-any */
function flush(): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, 0));
}

function modal(tabAttrs = 'data-pbk-class-tab="tab" data-pbk-class-tab-active="tab tab--on" data-pbk-label-load-failed="Could not load"'): string {
  return `
  <dialog data-pbk-field-modal hidden>
    <form data-pbk-field-form>
      <h2 data-pbk-modal-title></h2>
      <div data-pbk-locale-tabs ${tabAttrs}>
        <div role="tablist"><button type="button" role="tab" id="pbk-field-tab-en" class="tab" data-pbk-locale-tab="en">EN</button><button type="button" role="tab" id="pbk-field-tab-es" class="tab" data-pbk-locale-tab="es">ES</button><span>gap</span></div>
      </div>
      <div data-pbk-modal-body role="tabpanel" aria-labelledby="pbk-field-tab-en"></div>
      <p data-pbk-modal-error hidden></p>
      <button type="submit" data-pbk-modal-save>Save</button>
    </form>
  </dialog>
  <span data-pbk-field data-pbk-key="title" data-pbk-type="string" data-pbk-save-url="/save/title" data-pbk-csrf="tok" data-pbk-locale="en">
    <span data-pbk-value>Hello</span><button type="button" data-pbk-edit>Edit</button></span>`;
}

async function boot(html: string): Promise<HTMLDialogElement> {
  document.body.innerHTML = html;
  const dialog = document.querySelector('[data-pbk-field-modal]') as HTMLDialogElement;
  dialog.showModal = vi.fn(function (this: HTMLDialogElement) { this.setAttribute('open', ''); });
  dialog.close = vi.fn(function (this: HTMLDialogElement) { this.removeAttribute('open'); this.dispatchEvent(new Event('close')); });
  window.__pbkInlineEditInit = false;
  vi.resetModules();
  await import('../src/page-builder-inline-edit');
  return dialog;
}

function input(): HTMLInputElement {
  return document.getElementById('pbk-field-input') as HTMLInputElement;
}

function tab(locale: string): HTMLElement {
  return document.querySelector(`[data-pbk-locale-tab="${locale}"]`) as HTMLElement;
}

/** Types into the modal control like a user: sets the value and fires `input`. */
function type(value: string): void {
  input().value = value;
  input().dispatchEvent(new Event('input', { bubbles: true }));
}

function field(attrs: string): string {
  return modal().replace(
    'data-pbk-type="string" data-pbk-save-url="/save/title"',
    attrs + ' data-pbk-save-url="/save/title"',
  );
}

function save(): void {
  (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
}

function edit(): void {
  (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
}

function posts(fetchMock: ReturnType<typeof vi.fn>): Array<Record<string, unknown>> {
  return fetchMock.mock.calls.filter((call) => call[1]?.method === 'POST').map((call) => JSON.parse(call[1].body));
}

function json(data: unknown, ok = true, status = 200): unknown {
  return { ok, status, json: () => Promise.resolve(data) };
}

describe('field modal locale tabs', () => {
  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
  });

  it('loads every locale, switches tabs and saves the changed locales', async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(json({ ok: true, values: { en: 'Hello', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hello!' }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hola!' }));
    vi.stubGlobal('fetch', fetchMock);
    const dialog = await boot(modal());

    // Tabs before the values arrived do nothing.
    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    tab('es').click();
    expect(input().value).toBe('Hello');
    expect(tab('en').className).toBe('tab tab--on');
    expect(tab('en').getAttribute('aria-selected')).toBe('true');
    expect(tab('en').getAttribute('tabindex')).toBe('0');
    expect(tab('en').hasAttribute('focusgroupstart')).toBe(true);
    expect(tab('es').getAttribute('aria-selected')).toBe('false');
    expect(tab('es').getAttribute('tabindex')).toBe('-1');
    expect(fetchMock).toHaveBeenCalledWith('/save/title', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    await flush();

    type('Hello!');
    const click = new MouseEvent('click', { bubbles: true, cancelable: true });
    tab('es').dispatchEvent(click);
    expect(click.defaultPrevented).toBe(true);
    expect(input().value).toBe('Hola');
    expect(tab('es').className).toBe('tab tab--on');
    expect(tab('en').getAttribute('aria-selected')).toBe('false');
    expect(tab('es').hasAttribute('focusgroupstart')).toBe(true);
    expect(document.querySelector('[data-pbk-modal-body]')?.getAttribute('aria-labelledby')).toBe('pbk-field-tab-es');
    tab('es').click();
    (document.querySelector('[data-pbk-locale-tabs] span') as HTMLElement).click();
    type('Hola!');

    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();

    expect(posts(fetchMock).map((p) => [p.locale, p.value, p.original])).toEqual([['en', 'Hello!', 'Hello'], ['es', 'Hola!', 'Hola']]);
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Hello!');
    expect(dialog.hasAttribute('open')).toBe(false);
  });

  it('saves only the edited locale, closes without a request when nothing was edited, and stops at a refused save', async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(json({ values: { en: 'Hello', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hi' }))
      .mockResolvedValueOnce(json({ values: { en: 'Hi', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ values: { en: 'Hi', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hola!' }))
      .mockResolvedValueOnce(json({ values: { en: 'Hi', es: 'Hola!' } }))
      .mockResolvedValueOnce(json({ error: 'stale_edit', message: 'Another editor changed this value' }, false, 409));
    vi.stubGlobal('fetch', fetchMock);
    const dialog = await boot(modal());

    edit();
    await flush();
    type('Hi');
    save();
    await flush();
    await flush();
    expect(fetchMock).toHaveBeenCalledTimes(2);

    // Viewed only: no request, the modal closes, the page keeps its value.
    edit();
    await flush();
    tab('es').click();
    save();
    await flush();
    expect(fetchMock).toHaveBeenCalledTimes(3);
    expect(dialog.hasAttribute('open')).toBe(false);
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Hi');

    // Another locale only: the page (field locale) keeps its value.
    edit();
    await flush();
    tab('es').click();
    type('Hola!');
    save();
    await flush();
    await flush();
    expect(posts(fetchMock).slice(-1)[0]).toMatchObject({ locale: 'es', value: 'Hola!', original: 'Hola' });
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Hi');

    edit();
    await flush();
    type('Hey');
    save();
    await flush();
    await flush();
    expect(document.querySelector('[data-pbk-modal-error]')?.textContent).toBe('Another editor changed this value');
  });

  it('never posts a viewed null, number, select or bool locale (ZJU-M1)', async () => {
    const cases: Array<[string, Record<string, unknown>, (el: HTMLInputElement) => void, unknown]> = [
      ['data-pbk-type="string"', { en: 'Hello', es: null }, (el) => { el.value = 'Hey'; }, 'Hey'],
      ['data-pbk-type="number" data-pbk-raw-value="5"', { en: 5, es: 7 }, (el) => { el.value = '6'; }, '6'],
      ['data-pbk-type="select" data-pbk-options=\'["a","b"]\' data-pbk-raw-value="b"', { en: 'b', es: null }, (el) => { el.value = 'a'; }, 'a'],
      ['data-pbk-type="bool" data-pbk-raw-value="1"', { en: true, es: null }, (el) => { el.checked = false; }, false],
    ];
    for (const [attrs, values, change, expected] of cases) {
      const fetchMock = vi.fn()
        .mockResolvedValueOnce(json({ values }))
        .mockResolvedValueOnce(json({ ok: true, value: expected }));
      vi.stubGlobal('fetch', fetchMock);
      await boot(field(attrs));

      edit();
      await flush();
      // View the other locale and come back: nothing is dirty yet.
      tab('es').click();
      tab('en').click();
      change(input());
      input().dispatchEvent(new Event('change', { bubbles: true }));
      save();
      await flush();
      await flush();

      expect(posts(fetchMock), attrs).toEqual([
        expect.objectContaining({ locale: 'en', value: expected, original: values.en }),
      ]);
    }
  });

  it('keeps an edit typed before the values arrived and moves between tabs with the keyboard', async () => {
    let resolveLoad: (value: unknown) => void = () => {};
    const fetchMock = vi.fn()
      .mockReturnValueOnce(new Promise((resolve) => { resolveLoad = resolve; }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Early' }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hola!' }));
    vi.stubGlobal('fetch', fetchMock);
    await boot(modal());

    edit();
    type('Early');
    resolveLoad(json({ values: { en: 'Hello', es: 'Hola' } }));
    await flush();
    await flush();

    const key = (target: HTMLElement, name: string) => {
      const ev = new KeyboardEvent('keydown', { key: name, bubbles: true, cancelable: true });
      target.dispatchEvent(ev);
      return ev;
    };
    expect(key(tab('en'), 'ArrowRight').defaultPrevented).toBe(true);
    expect(tab('es').getAttribute('aria-selected')).toBe('true');
    expect(document.activeElement).toBe(tab('es'));
    expect(input().value).toBe('Hola');
    key(tab('es'), 'ArrowRight');
    expect(tab('en').getAttribute('aria-selected')).toBe('true');
    expect(input().value).toBe('Early');
    key(tab('en'), 'End');
    key(tab('es'), 'Home');
    key(tab('en'), 'ArrowLeft');
    expect(tab('es').getAttribute('aria-selected')).toBe('true');
    expect(key(tab('es'), 'Enter').defaultPrevented).toBe(false);
    expect(key(document.querySelector('[data-pbk-locale-tabs] span') as HTMLElement, 'ArrowRight').defaultPrevented).toBe(false);
    type('Hola!');
    save();
    await flush();
    await flush();

    expect(posts(fetchMock).map((p) => [p.locale, p.value, p.original])).toEqual([['en', 'Early', 'Hello'], ['es', 'Hola!', 'Hola']]);
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Early');
  });

  it('shows the load error, ignores bad payloads and keeps the single-locale save', async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(json({}, false, 500))
      .mockResolvedValueOnce(json({ ok: true, value: 'One' }))
      .mockResolvedValueOnce(json({ values: null }));
    vi.stubGlobal('fetch', fetchMock);
    const dialog = await boot(modal('data-pbk-class-tab="tab"'));

    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    await flush();
    await flush();
    expect(document.querySelector('[data-pbk-modal-error]')?.textContent).toBe('Load failed');
    expect(tab('en').className).toBe('tab');
    type('One');
    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();
    expect(JSON.parse(fetchMock.mock.calls[1][1].body).locale).toBe('en');

    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    dialog.close();
    await flush();
    expect(document.querySelector('[data-pbk-modal-error]')?.textContent).toBe('');
  });

  it('closes an unedited Save without a request while the values are loading (ZJU-L1)', async () => {
    const fetchMock = vi.fn().mockReturnValueOnce(new Promise(() => {}));
    vi.stubGlobal('fetch', fetchMock);
    const dialog = await boot(modal());

    edit();
    await flush();
    save();
    await flush();
    expect(posts(fetchMock)).toHaveLength(0);
    expect(fetchMock).toHaveBeenCalledTimes(1);
    expect(dialog.close).toHaveBeenCalled();
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Hello');
  });

  it('closes an unedited Save without a request after the values failed to load (ZJU-L1)', async () => {
    const fetchMock = vi.fn().mockResolvedValueOnce(json({}, false, 500));
    vi.stubGlobal('fetch', fetchMock);
    const dialog = await boot(modal());

    edit();
    await flush();
    await flush();
    save();
    await flush();
    expect(posts(fetchMock)).toHaveLength(0);
    expect(dialog.close).toHaveBeenCalled();
  });

  it('skips the load without a save URL', async () => {
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);
    await boot(modal().replace('data-pbk-save-url="/save/title" ', ''));
    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
