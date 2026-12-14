/**
 * Page Builder Kit — GrapesJS canvas entry (`grapesjs.loader: kit`, the default).
 * Built with Vite from this file → src/Resources/public/js/page-builder-canvas.js: the canvas module
 * (./page-builder-canvas-module.ts) booted with the kit ESM loader. A host bundle (`grapesjs.loader: host`) imports
 * the versioned module build instead (js/canvas/v1/page-builder-canvas.module.js) and calls `bootCanvas()` itself.
 */
import { boot, reportBootError } from './page-builder-canvas-module';

export * from './page-builder-canvas-module';

boot().catch(reportBootError);
