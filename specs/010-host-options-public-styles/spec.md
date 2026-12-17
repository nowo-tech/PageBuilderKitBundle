# Phase 10 — Host options and public styles (2.2.0, 2.2.1)

**Package:** `nowo-tech/page-builder-kit-bundle`  
**Status:** **Shipped** (2.2.0 options; 2.2.1 ZJY-L1 fix). Written down 2026-12-17 from [CHANGELOG 2.2.0](../../docs/CHANGELOG.md#220---2026-12-14) and [2.2.1](../../docs/CHANGELOG.md#221---2026-12-15).  
**Depends on:** [Phase 9](../009-product-polish-compliance/spec.md)  
**Inventory:** [`../001-baseline/code-inventory.md`](../001-baseline/code-inventory.md)

## Overview

A host can embed the kit editor in its own screen and style the public page. Every option is opt-in: with the default
configuration the admin and public pages render byte for byte as in 2.1.1.

## User scenarios (`US-P10-*`)

### US-P10-01 — Embed the editor in a host screen (Priority: P1) — shipped

**Given** `web_ui.deep_links` is on, **When** the host links to the canvas, content or SEO page with `?embed=1`,
`?return=<path>` and `?section=<prefix>`, **Then** the page renders in embed mode with a Back action to an internal path
only and focuses the requested section; the options survive the canvas, content and SEO links, the locale tabs and the
redirects after a save.

### US-P10-02 — Style the public page and edit a field in every locale (Priority: P1) — shipped

**Given** `public.include_canvas_styles`, `public.html_attributes` and `public.field_modal.locale_tabs`, **When** a visitor
with the inline-edit right opens the field modal, **Then** one tab per locale loads the value of every locale, only the
edited locales are saved, each with its `original`, and a stale value answers 409 `PAGE_BUILDER_STALE_EDIT`.

## Functional requirements (`FR-P10-*`)

| ID | Requirement |
| --- | --- |
| FR-P10-ADM-001 | `web_ui.deep_links`: `?embed=1` (embed layout template, `grapesjs.embed_height`, `data-pbk-embed`), `?return=<path>` and `?section=<prefix>`; options carried through links and redirects. |
| FR-P10-SEC-001 | `Util\InternalReturnPath` accepts internal paths only: it refuses `//`, backslashes, schemes, whitespace, control characters and `.` / `..` segments (also percent-encoded). |
| FR-P10-ADM-002 | Typed admin request options (`Ui\AdminRequestOptions`) read once per request; `grapesjs.locale_layout: shared` (no locale tabs, saves never write `localeContent`). |
| FR-P10-CANVAS-001 | `grapesjs.canvas_styles_provider`: a service implementing `Grapes\CanvasStylesProviderInterface` whose URLs are appended after `canvas_styles`, checked at build time by `CanvasStylesProviderPass`. |
| FR-P10-CANVAS-002 | `grapesjs.loader: host`: the canvas ships as the ES module `js/canvas/v1/page-builder-canvas.module.js` (+ `.d.ts`, `bootCanvas({loadStack})`) at a stable path; `page-builder-canvas-module.ts` has no side effect but the "script loaded" line (and the page-wide `__nowoScriptBanners` registry, REQ-ASSETS-005). |
| FR-P10-PUB-001 | `Ui\PublicPageOptions`: `public.include_canvas_styles`, `public.grapes_page_title` and the modifiers `pbk-public--grapes` / `pbk-page--grapes`; the public page links only explicit `canvas_styles` and the provider's URLs. |
| FR-P10-PUB-002 | `public.html_attributes`: validated names, escaped values, Twig filter `pbk_html_attrs` (`Html\HtmlAttributes`). |
| FR-P10-FIELD-001 | `public.field_modal.locale_tabs`: tablist modal (`_field_modal_locale_tabs.html.twig`), `GET /pages/{pageKey}/fields/{fieldKey}` (404 unless on), field `POST` with `original` and 409 `PAGE_BUILDER_STALE_EDIT`; a modal with no edit, or whose values are still loading or failed to load, closes without a request (2.2.1, ZJY-L1). |

## Success criteria

- Default configuration renders as 2.1.1; PHP and TS coverage gates unchanged; `make release-check` green.
