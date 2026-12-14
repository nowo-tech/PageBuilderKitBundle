/**
 * 2.2: the versioned canvas module (bootCanvas with a host stack loader), the shared locale layout and the
 * ?section= focus.
 */
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { bootCanvas, focusSection } from '../src/page-builder-canvas-module';

/* eslint-disable @typescript-eslint/no-explicit-any */
function flush(): Promise<void> {
  return new Promise((resolve) => setTimeout(resolve, 0));
}

function fakeEditor(extra: Record<string, unknown> = {}): any {
  return {
    BlockManager: { add: vi.fn() },
    DomComponents: { addType: vi.fn(), getType: vi.fn(() => undefined) },
    AssetManager: { add: vi.fn() },
    on: vi.fn(),
    stopCommand: vi.fn(),
    loadProjectData: vi.fn(),
    setComponents: vi.fn(),
    setStyle: vi.fn(),
    getProjectData: vi.fn(() => ({ pages: [2] })),
    getHtml: vi.fn(() => '<p>shared</p>'),
    getCss: vi.fn(() => ''),
    ...extra,
  };
}

function mount(attrs: string, structure: unknown): void {
  document.body.innerHTML = `
    <div id="page-builder-canvas" data-pbk-save-url="/save" data-pbk-csrf="tok" data-pbk-default-locale="en" ${attrs}>
      <button type="button" data-pbk-action="save">Save</button>
      <a href="#gjs" data-pbk-locale-tab="en">EN</a>
      <a href="#gjs" data-pbk-locale-tab="es">ES</a>
      <div id="gjs"></div>
      <p data-pbk-status></p>
    </div>`;
  const root = document.getElementById('page-builder-canvas') as HTMLElement;
  root.setAttribute('data-pbk-grapes-config', JSON.stringify({ showDevices: false, twig: { enabled: false } }));
  root.setAttribute('data-pbk-structure', JSON.stringify(structure));
}

function hostStack(editor: any) {
  const grapesjs = { init: vi.fn(() => editor) };
  const loadStack = vi.fn(async () => ({ grapesjs, plugins: [], pluginsOpts: {} }));
  return { grapesjs, loadStack };
}

describe('bootCanvas', () => {
  beforeEach(() => {
    vi.stubGlobal('fetch', vi.fn());
  });

  afterEach(() => {
    vi.unstubAllGlobals();
    vi.restoreAllMocks();
    document.body.innerHTML = '';
  });

  it('boots with the host stack loader instead of the kit importer', async () => {
    const editor = fakeEditor();
    const { grapesjs, loadStack } = hostStack(editor);
    const importer = vi.fn();
    mount('', { version: 2, engine: 'grapesjs', html: '<p>en</p>', css: '', grapes: {}, localeContent: {} });

    await bootCanvas({ loadStack, importer: importer as any });

    expect(loadStack).toHaveBeenCalledTimes(1);
    expect(importer).not.toHaveBeenCalled();
    expect(grapesjs.init).toHaveBeenCalledTimes(1);
    expect(editor.setComponents).toHaveBeenCalledWith('<p>en</p>');
  });

  it('returns without the canvas root (default options)', async () => {
    document.body.innerHTML = '';
    await expect(bootCanvas()).resolves.toBeUndefined();
  });

  it('edits one shared document: no locale tabs, no localeContent on save', async () => {
    const editor = fakeEditor();
    const { loadStack } = hostStack(editor);
    mount('data-pbk-locale-layout="shared"', { version: 2, engine: 'grapesjs', html: '', css: '', grapes: { pages: [1] }, localeContent: { es: { html: '<p>es</p>', css: '', grapes: {} } } });

    await bootCanvas({ loadStack });
    expect(editor.loadProjectData).toHaveBeenCalledWith({ pages: [1] });

    // Locale tabs are ignored in shared mode.
    (document.querySelector('[data-pbk-locale-tab="es"]') as HTMLElement).click();
    expect(editor.setComponents).not.toHaveBeenCalledWith('<p>es</p>');

    (fetch as any).mockResolvedValueOnce({ ok: true, status: 200, json: () => Promise.resolve({ ok: true }) });
    (document.querySelector('[data-pbk-action="save"]') as HTMLElement).click();
    await flush();
    const body = JSON.parse((fetch as any).mock.calls[0][1].body);
    expect(body.structure.localeContent).toEqual({});
    expect(body.structure.html).toBe('<p>shared</p>');
    expect(body.structure.grapes).toEqual({ pages: [2] });
  });

  it('falls back to the default locale fork, then to an empty document, in shared mode', async () => {
    const editor = fakeEditor();
    const { loadStack } = hostStack(editor);
    mount('data-pbk-locale-layout="shared"', { version: 2, engine: 'grapesjs', html: '', css: '', grapes: {}, localeContent: { en: { html: '<p>fork</p>', css: 'p{}', grapes: {} } } });
    await bootCanvas({ loadStack });
    expect(editor.setComponents).toHaveBeenCalledWith('<p>fork</p>');

    const second = fakeEditor();
    mount('data-pbk-locale-layout="shared"', { version: 2, engine: 'grapesjs', html: '<p>top</p>', localeContent: {} });
    await bootCanvas({ loadStack: hostStack(second).loadStack });
    expect(second.setComponents).toHaveBeenCalledWith('<p>top</p>');

    const third = fakeEditor();
    mount('data-pbk-locale-layout="shared"', { version: 2, engine: 'grapesjs', localeContent: {} });
    await bootCanvas({ loadStack: hostStack(third).loadStack });
    expect(third.setComponents).toHaveBeenCalledWith('');
  });

  it('focuses the requested section once the editor is ready', async () => {
    const target = { id: 'hero' };
    let ready: (() => void) | null = null;
    const editor = fakeEditor({
      getWrapper: () => ({ find: vi.fn(() => [target]) }),
      select: vi.fn(),
      Canvas: { scrollTo: vi.fn() },
      onReady: vi.fn((fn: () => void) => { ready = fn; }),
    });
    mount('data-pbk-focus-section="hero"', { version: 2, engine: 'grapesjs', localeContent: {} });
    await bootCanvas({ loadStack: hostStack(editor).loadStack });
    expect(editor.select).not.toHaveBeenCalled();
    (ready as unknown as () => void)();
    expect(editor.select).toHaveBeenCalledWith(target);
    expect(editor.Canvas.scrollTo).toHaveBeenCalledWith(target, { behavior: 'smooth', block: 'start' });

    // Without onReady (older GrapesJS) the focus runs at once.
    const legacy = fakeEditor({ getWrapper: () => ({ find: () => [target] }), select: vi.fn() });
    mount('data-pbk-focus-section="hero"', { version: 2, engine: 'grapesjs', localeContent: {} });
    await bootCanvas({ loadStack: hostStack(legacy).loadStack });
    expect(legacy.select).toHaveBeenCalledWith(target);
  });
});

describe('focusSection', () => {
  it('rejects invalid ids, missing sections and editor errors', () => {
    const editor = fakeEditor({ getWrapper: vi.fn(() => ({ find: () => [] })), select: vi.fn() });
    expect(focusSection(editor, 'Bad id"]')).toBe(false);
    expect(editor.getWrapper).not.toHaveBeenCalled();
    expect(focusSection(editor, 'hero')).toBe(false);
    expect(focusSection(fakeEditor({ getWrapper: () => ({ find: () => null }) }), 'hero')).toBe(false);
    expect(focusSection(fakeEditor({ getWrapper: () => { throw new Error('no frame'); } }), 'hero')).toBe(false);
    const found = fakeEditor({ getWrapper: () => ({ find: () => [{}] }), select: vi.fn(), Canvas: {} });
    expect(focusSection(found, 'hero_1')).toBe(true);
  });
});
