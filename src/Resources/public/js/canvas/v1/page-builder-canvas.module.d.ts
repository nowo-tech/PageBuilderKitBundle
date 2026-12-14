/**
 * Page Builder Kit — public canvas module, import path v1 (2.2+, `grapesjs.loader: host`).
 * Hand-written declarations of js/canvas/v1/page-builder-canvas.module.js; the exports below stay stable for every 2.x
 * release (a breaking change ships under a new `v2` path).
 *
 *   import { bootCanvas } from '<public bundles path>/nowopagebuilderkit/js/canvas/v1/page-builder-canvas.module.js';
 *   import grapesjs from 'grapesjs';
 *   bootCanvas({ loadStack: async () => ({ grapesjs, plugins: [], pluginsOpts: {} }) });
 */

/** GrapesJS module or plugin (typed loosely: the host brings its own GrapesJS typings if it wants them). */
export type GrapesModule = any; // eslint-disable-line @typescript-eslint/no-explicit-any

/** GrapesJS editor instance. */
export type GrapesEditor = any; // eslint-disable-line @typescript-eslint/no-explicit-any

/** The `data-pbk-grapes-config` JSON of the canvas page (GrapesJsFrontendConfig::toArray()). */
export type GrapesFrontendConfig = Record<string, unknown>;

export type ModuleImporter = (url: string) => Promise<GrapesModule>;

export type GrapesStack = {
  grapesjs: GrapesModule;
  plugins: GrapesModule[];
  pluginsOpts: Record<PropertyKey, Record<string, unknown>>;
};

export type StackLoader = (config: GrapesFrontendConfig) => Promise<GrapesStack>;

export type CanvasBootOptions = {
  /** The host's GrapesJS stack (default: the kit ESM loader from `pluginCdnBase`). */
  loadStack?: StackLoader;
  /** ESM importer of the kit loader (default: native dynamic import). */
  importer?: ModuleImporter;
};

/** Boots `#page-builder-canvas` (no-op without it). */
export function bootCanvas(options?: CanvasBootOptions): Promise<void>;

/** Writes a boot error into the canvas status line. */
export function reportBootError(err: unknown): void;

/** The kit ESM loader (GrapesJS + enabled plugins from `pluginCdnBase`). */
export function loadGrapesStack(config: GrapesFrontendConfig, importer?: ModuleImporter): Promise<GrapesStack>;

/** Selects and scrolls to `[data-pbk-section="<id>"]`; false when the id is invalid or not found. */
export function focusSection(editor: GrapesEditor, section: string): boolean;

/** Native dynamic import of a module's default export. */
export function importDefault(url: string): Promise<GrapesModule>;

/** @deprecated internal entry kept for the kit's own build; use bootCanvas(). */
export function boot(importer?: ModuleImporter, options?: CanvasBootOptions): Promise<void>;
