/**
 * 2.2 public.field_modal.locale_tabs: the field modal loads every locale, switches tabs in place and saves the changed
 * locales through the existing field API.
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
        <nav><a href="#" class="tab" data-pbk-locale-tab="en">EN</a><a href="#" class="tab" data-pbk-locale-tab="es">ES</a><span>gap</span></nav>
      </div>
      <div data-pbk-modal-body></div>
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
    expect(tab('en').getAttribute('aria-current')).toBe('true');
    expect(fetchMock).toHaveBeenCalledWith('/save/title', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
    await flush();

    input().value = 'Hello!';
    const click = new MouseEvent('click', { bubbles: true, cancelable: true });
    tab('es').dispatchEvent(click);
    expect(click.defaultPrevented).toBe(true);
    expect(input().value).toBe('Hola');
    expect(tab('es').className).toBe('tab tab--on');
    expect(tab('en').getAttribute('aria-current')).toBeNull();
    tab('es').click();
    (document.querySelector('[data-pbk-locale-tabs] span') as HTMLElement).click();
    input().value = 'Hola!';

    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();

    const posts = fetchMock.mock.calls.slice(1).map((call) => JSON.parse(call[1].body));
    expect(posts.map((p) => [p.locale, p.value])).toEqual([['en', 'Hello!'], ['es', 'Hola!']]);
    expect(document.querySelector('[data-pbk-value]')?.textContent).toBe('Hello!');
    expect(dialog.hasAttribute('open')).toBe(false);
  });

  it('saves only the field locale when the others did not change, and stops at a refused save', async () => {
    const fetchMock = vi.fn()
      .mockResolvedValueOnce(json({ values: { en: 'Hello', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ ok: true, value: 'Hi' }))
      .mockResolvedValueOnce(json({ values: { en: 'Hi', es: 'Hola' } }))
      .mockResolvedValueOnce(json({ error: 'Too long' }, false, 422));
    vi.stubGlobal('fetch', fetchMock);
    await boot(modal());

    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    await flush();
    input().value = 'Hi';
    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();
    expect(fetchMock).toHaveBeenCalledTimes(2);

    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    await flush();
    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();
    expect(document.querySelector('[data-pbk-modal-error]')?.textContent).toBe('Too long');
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
    input().value = 'One';
    (document.querySelector('[data-pbk-modal-save]') as HTMLElement).click();
    await flush();
    await flush();
    expect(JSON.parse(fetchMock.mock.calls[1][1].body).locale).toBe('en');

    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    dialog.close();
    await flush();
    expect(document.querySelector('[data-pbk-modal-error]')?.textContent).toBe('');
  });

  it('skips the load without a save URL', async () => {
    const fetchMock = vi.fn();
    vi.stubGlobal('fetch', fetchMock);
    await boot(modal().replace('data-pbk-save-url="/save/title" ', ''));
    (document.querySelector('[data-pbk-edit]') as HTMLElement).click();
    expect(fetchMock).not.toHaveBeenCalled();
  });
});
