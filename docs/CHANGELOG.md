# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## Table of contents

- [[Unreleased]](#unreleased)
- [[2.2.3] - 2026-12-31](#223---2026-12-31)
- [[2.2.2] - 2026-12-17](#222---2026-12-17)
- [[2.2.1] - 2026-12-15](#221---2026-12-15)
- [[2.2.0] - 2026-12-14](#220---2026-12-14)
- [[2.1.1] - 2026-12-13](#211---2026-12-13)
- [[2.1.0] - 2026-11-23](#210---2026-11-23)
- [[2.0.0] - 2026-11-23](#200---2026-11-23)
- [[1.19.0] - 2026-11-20](#1190---2026-11-20)
- [[1.18.0] - 2026-11-20](#1180---2026-11-20)
- [[1.17.0] - 2026-11-19](#1170---2026-11-19)
- [[1.16.1] - 2026-11-17](#1161---2026-11-17)
- [[1.16.0] - 2026-11-13](#1160---2026-11-13)
- [[1.15.2] - 2026-11-13](#1152---2026-11-13)
- [[1.15.1] - 2026-11-12](#1151---2026-11-12)
- [[1.15.0] - 2026-11-12](#1150---2026-11-12)
- [[1.14.1] - 2026-11-11](#1141---2026-11-11)
- [[1.14.0] - 2026-11-11](#1140---2026-11-11)
- [[1.13.1] - 2026-10-31](#1131---2026-10-31)
- [[1.13.0] - 2026-10-30](#1130---2026-10-30)
- [[1.12.1] - 2026-10-30](#1121---2026-10-30)
- [[1.12.0] - 2026-10-30](#1120---2026-10-30)
- [[1.11.1] - 2026-10-29](#1111---2026-10-29)
- [[1.11.0] - 2026-10-29](#1110---2026-10-29)
- [[1.10.2] - 2026-10-28](#1102---2026-10-28)
- [[1.10.1] - 2026-10-28](#1101---2026-10-28)
- [[1.10.0] - 2026-10-28](#1100---2026-10-28)
- [[1.9.1] - 2026-10-24](#191---2026-10-24)
- [[1.9.0] - 2026-10-22](#190---2026-10-22)
- [[1.8.1] - 2026-10-18](#181---2026-10-18)
- [[1.8.0] - 2026-10-13](#180---2026-10-13)
- [[1.7.0] - 2026-10-13](#170---2026-10-13)
- [[1.6.1] - 2026-10-13](#161---2026-10-13)
- [[1.6.0] - 2026-10-09](#160---2026-10-09)
- [[1.5.1] - 2026-10-09](#151---2026-10-09)
- [[1.5.0] - 2026-10-07](#150---2026-10-07)
- [[1.4.4] - 2026-10-06](#144---2026-10-06)
- [[1.4.3] - 2026-10-02](#143---2026-10-02)
- [[1.4.2] - 2026-10-02](#142---2026-10-02)
- [[1.4.1] - 2026-10-02](#141---2026-10-02)
- [[1.4.0] - 2026-10-02](#140---2026-10-02)
- [[1.3.0] - 2026-09-28](#130---2026-09-28)
- [[1.2.0] - 2026-09-27](#120---2026-09-27)
- [[1.1.1] - 2026-09-27](#111---2026-09-27)
- [[1.1.0] - 2026-09-27](#110---2026-09-27)
- [[1.0.0] - 2026-09-27](#100---2026-09-27)

## [Unreleased]

## [2.2.3] - 2026-12-31

### Fixed

- **`security.allow_unauthenticated` takes a literal value.** It chooses the access checker while the container is
  built, so the value of an environment variable (`%env(bool:NAME)%`) was not taken into account. The build now stops
  with a message that names the option. A literal, or a `%parameter%` that holds a literal, works as before. See
  [UPGRADING](UPGRADING.md#to-223).
- **Options given as an environment variable** follow it at run time: the switches of `grapesjs` (`allow_scripts`,
  `allow_custom_code`, `assets_upload.enabled`, `twig.*` and the editor options), `revisions`, `web_ui.deep_links`,
  `web_ui.list_key_link` and `public.*`, and the numbers `revisions.max_per_page` and `grapesjs.assets_upload.max_bytes`.
  Before, a switch counted as `true` and a number as `0`. Look at two of them before you update:
  `grapesjs.assets_upload.s3.private` now decides who can read new files, and `revisions.max_per_page` now removes the oldest
  revisions of a page when it is saved. See [UPGRADING](UPGRADING.md#to-223).

### Documentation

- CONFIGURATION.md: [environment variables](CONFIGURATION.md#environment-variables).

## [2.2.2] - 2026-12-17

### Changed

- Browser scripts: `scriptLoaded()` in `logger.ts` now prints each script name once per page (page-wide registry `globalThis.__nowoScriptBanners`, safe against a clobbered global), so a script evaluated twice no longer logs twice (REQ-ASSETS-005). The four built scripts under `src/Resources/public/js/` are rebuilt (`build-info.json` updated). No behaviour change otherwise.

## [2.2.1] - 2026-12-15

### Fixed

- Field modal locale tabs (`public.field_modal.locale_tabs`): pressing Save without any edit while the locale values are
  still loading, or after their load failed, no longer posts the displayed value (which may be the default-locale
  fallback) without `original`. With nothing edited the modal now closes without a request, as it already did once the
  values were loaded (ZJY-L1). Code comments that labelled the 2.2.0 ZJU changes as 2.2.1 were relabelled (ZJY-I5).

## [2.2.0] - 2026-12-14

### Added

Host options to embed the kit editor in a host screen and to style the public page (podologiapriego-web requests
PBK-ADMIN and PBK-PUBLIC). Every option is opt-in: with the default configuration the admin and public pages render
byte for byte as in 2.1.1.

- `web_ui.deep_links`: the canvas, content and SEO pages honour `?embed=1` (embed mode: `web_ui.embed_layout_template`,
  `grapesjs.embed_height`, no SEO / versions / preview / back-to-list, `data-pbk-embed` on the page root),
  `?return=<path>` (a Back action; internal paths only — `Util\InternalReturnPath` refuses `//`, backslashes, schemes,
  whitespace, control characters and `.` / `..` path segments, also percent-encoded as `%2e`) and `?section=<prefix>` (the canvas selects `[data-pbk-section]` through
  `data-pbk-focus-section`; the content page shows only that section's values). The options survive the
  canvas ↔ content ↔ SEO links, the locale tabs and the redirects after a save.
- `grapesjs.locale_layout: shared`: one canvas HTML for every locale — no locale tabs (a notice links to Content),
  saves never write `localeContent` (the document API drops it) and the public page ignores stored per-locale forks.
- `grapesjs.canvas_styles_provider`: a service implementing the new `Grapes\CanvasStylesProviderInterface`
  (`styles(): list<string>`) whose URLs are appended after `canvas_styles` at run time (checked at build time by
  `CanvasStylesProviderPass`).
- `grapesjs.loader: host` + `web_ui.canvas_assets_template`: the host bundles GrapesJS; the canvas ships as an ES module
  at the stable path `js/canvas/v1/page-builder-canvas.module.js` (+ `.d.ts`; `bootCanvas({loadStack})`).
- `grapesjs.block_tokens`: block tiles sized by `--pbk-block-min-height` (3.25rem), `--pbk-block-icon-size` (1.5rem)
  and `--pbk-block-media-height` (2rem).
- `web_ui.content_panels: tabs`: Values | Schema tabs (`?panel=`, Values first, unusable tab hidden) and value cards
  with a required mark and a Details disclosure (type, key, `[[fields.key]]` token).
- `web_ui.list_key_link`: the page key in the list links to its main editor.
- `public.include_canvas_styles`, `public.grapes_page_title` (false: no kit header on GrapesJS pages, modifiers
  `pbk-public--grapes` / `pbk-page--grapes`), `public.html_attributes` (validated names, escaped values; Twig filter
  `pbk_html_attrs`) and `public.field_modal.locale_tabs` (one tab per locale in the inline field modal: an MWG tablist,
  `role="tab"` buttons with `aria-selected`, `focusgroup="tablist nomemory"` with an arrow-key fallback, and the modal
  body as the `role="tabpanel"`). The public page links only the explicit `canvas_styles` and the provider's URLs,
  never the framework CDN fallback the canvas iframe uses when `canvas_styles` is empty.
- `GET /pages/{pageKey}/fields/{fieldKey}` (`admin_page_builder_field_get`, content capability, `no-store`): the value
  of one field in every configured locale, used by the field modal locale tabs; 404 unless
  `public.field_modal.locale_tabs` is true.
- The field `POST` accepts an optional `original` (the value the editor loaded): when the stored value of that locale
  changed since and is not the posted value, it answers 409 `PAGE_BUILDER_STALE_EDIT` (`fields: ["locale.key"]`) and
  writes nothing. Without `original` it saves as before. The locale-tabs modal posts only the locales the user
  edited (a per-locale dirty flag set by `input` / `change`), each with its `original`; a modal with no edit closes
  without a request. The saves are one request per locale, not atomic (see CONCURRENCY).
- Translations (de, en, es, fr, it, nl, pt) for the new labels.

### Changed

- The canvas TypeScript is split into `page-builder-canvas-module.ts` (no side effect but the "script loaded" line) and
  the `page-builder-canvas.ts` entry that boots it; `js/page-builder-canvas.js` behaves as before.
- The inline editor ignores clicks once its modal is no longer in the page (a re-rendered fragment).

### Fixed

- `<html lang>` of the public page falls back to `default_locale` instead of `en` when the page tree has no locale.

## [2.1.1] - 2026-12-13

### Changed

- Dependency updates (2026-12) and the code/test fixes the new tool versions require; no runtime change.
- PHP 8.6 and Symfony 8.2 support in CI (both stable, no allowed failures): `composer.json` allows PHP below 8.7 (was below 8.6) and `.github/workflows/forward-compat.yml` runs PHP 8.6 / Symfony 8.1 and PHP 8.5 / Symfony 8.2 cells.
- Demo: Symfony 8.2.

## [2.1.0] - 2026-11-23

### Added

- **Console**: each shipped script (`page-builder-canvas.js`, `page-builder-inline-edit.js`, `page-builder-admin.js`) logs one line on load, `📦 [page-builder-kit/<script>] script loaded, build: 2026-11-23 14:05 UTC`, with the house `createBundleLogger`. The build time is read from the committed `build-info.json` (`{sourceHash, builtAt}`): it is reused while the sources are unchanged and renewed only when they change, so rebuilding unchanged sources never rewrites the committed assets (no wall-clock stamp, no user data). Quiet switch: `<html data-nowo-console="quiet">` or `globalThis.NOWO_CONSOLE = 'quiet'` prints nothing; the default is unchanged.

## [2.0.0] - 2026-11-23

2.0.0 (major, REQ-ARCH-001 rules 1, 3 and 6): removes only what 1.x deprecated. An application that runs 1.19 without
deprecation notices from this bundle upgrades without code changes, except for application code that relied on a page
builder write flushing its own pending changes (see UPGRADING "To 2.0.0", "Before you upgrade").

### Removed

- **BREAKING:** the 1.x mode in which page builder writes (`doctrine.transaction: bundle` without `entity_manager`, or
  with `entity_manager` naming the default manager) flushed the application's default entity manager (deprecated in
  1.19): its two deprecation notices (`NowoPageBuilderKitExtension::PRIVATE_ENTITY_MANAGER_UNSET_DEPRECATION`,
  `::PRIVATE_ENTITY_MANAGER_FALSE_DEPRECATION`, `::NAMED_DEFAULT_MANAGER_NOTICE_PARAMETER`), the host-flush probe
  (`nowo_page_builder_kit.host_flush_probe`, `NowoPageBuilderKitExtension::HOST_FLUSH_PROBE_SERVICE`,
  `::registerHostFlushProbe()`, `PageBuilderPrivateEntityManagerPass::SHARED_BOUNDARY_LISTENER`) and its calls in
  `Persistence\PageBuilderTransaction`, whose `$hostFlushProbe` and `$resetsHostFlushProbe` constructor arguments are
  kept, ignored (deprecated, removed in 3.0).
- **BREAKING:** `doctrine.private_entity_manager: false` now fails the container build with a message that says what to
  do (deprecated in 1.19).
- **BREAKING:** `Media\PageBuilderAssetStorageInterface` and its service alias, `LocalFilesystemAssetStorage::store()`
  and `AwsS3AssetStorage::store(UploadedFile)`, and the bridge in `AssetUploadHandler` (deprecated in 1.15):
  `PageBuilderAssetUploadStorageInterface::storeUpload(AssetUpload)` is the only asset storage port.
  `AssetStoragePortsPass::DEPRECATION` is gone with the alias.
- **BREAKING:** `Service\GrapesTwigContextProviderInterface` (deprecated in 1.15, runtime notice since 1.19) and its
  selection in `PageRenderProvider` (`PageRenderProvider::CONTEXT_PROVIDER_DEPRECATION`):
  `GrapesTwigPageContextProviderInterface` is the only Twig context provider port; `PageRenderProvider` refuses any
  other object with an `InvalidArgumentException`.
- **BREAKING:** the layout bridge `admin/_legacy_layout.html.twig` (`PageBuilderKitPages::LEGACY_ADMIN_BRIDGE`, the
  bridge variables `nowo_page_builder_legacy_layout` / `nowo_page_builder_legacy_blocks`), the 1.x default layout
  `admin/layout.html.twig`, `PageBuilderKitPages::legacyLayoutTemplate()` and the Twig functions
  `nowo_page_builder_layout_template()` / `nowo_page_builder_css_framework()` (deprecated in 1.12, "removal in 2.0"): a
  `web_ui.layout_template` that does not render the UiKit canonical blocks now fails the admin page with a
  `LogicException` that says what to do, instead of being wrapped. The two `Twig\PageBuilderKitExtension` constructor
  arguments that fed the functions are kept, ignored (removed in 3.0). The 1.x default value of
  `web_ui.layout_template` still means `null`.
- **BREAKING:** `web_ui.css_framework` (deprecated in 1.12) and `doctrine.connection` (deprecated and ignored since
  1.8): a leftover key fails the build naming the fix; the `nowo_page_builder_kit.web_ui.css_framework` and
  `nowo_page_builder_kit.doctrine.connection` container parameters are gone with them. Without
  `grapesjs.canvas_styles`, the GrapesJS canvas iframe gets what the 1.x default (`tailwind`) gave it: no extra
  stylesheet.

### Changed

- **BREAKING:** with `doctrine.transaction: bundle` (the default) and no dedicated `doctrine.entity_manager` (or one
  naming the application's default manager), the bundle reads and writes its entities through its private entity
  manager (transaction-doctrine's `PrivateEntityManager`, same connection, mapping, listeners and tables; the 1.19
  opt-in): a page builder write never flushes the application's manager, and no longer refuses to start while that
  manager holds pending changes. The private manager is dropped at every request, Messenger message and console command
  boundary and at `kernel.reset`. `doctrine.entity_manager: <dedicated manager>` and `doctrine.transaction: host` (the
  DDD options) are unchanged.
- **BREAKING:** a page loaded by the application's own manager and handed to a bundle write (`DocumentService`
  `saveDocument()` / `publish()` / `unpublish()` / `duplicatePage()`, the revision, template and content-field
  services) is re-loaded by id in the private manager (never inserted again); `DocumentService::flushPage()` and
  `saveTranslation()` refuse such a page with a `LogicException` before anything is written (lesson W1-2). A NEW page
  the application persisted through its own manager is refused by every bundle write (also `PageRevisionStore`
  `snapshot()` / `prune()`) with a `LogicException` before anything is written: the private manager would insert it
  and the application's next flush would insert it a second time.
- **BREAKING:** a service still tied to a removed port fails the container build (`PageBuilderRemovedPortsPass`,
  lesson W1-1): a class that implements `PageBuilderAssetStorageInterface` or `GrapesTwigContextProviderInterface`
  (Symfony would otherwise drop it without a word), an alias or a decorator of a removed id, a tagged Twig context
  provider without `GrapesTwigPageContextProviderInterface`, or a `grapesjs.assets_upload.service` without
  `PageBuilderAssetUploadStorageInterface`.
- `doctrine.private_entity_manager: true` is accepted and deprecated (no effect; still refused with `entity_manager` or
  `transaction: host`, as in 1.19; removed in 3.0). 1.19's "Preparing for 2.0" said the key is removed: UPGRADING
  "To 2.0.0" corrects that.
- CI: pushes and pull requests of the `1.x` maintenance branch run the workflow.
- Demo: the configuration drops `doctrine.private_entity_manager: true` (the 2.0 default); the
  `examples/acme-grapes-block-pack` example accepts `^1.4 || ^2.0` (it uses no removed SPI).
- Demo: runs in UiKit's demo platform shell (`nowo-tech/ui-kit-bundle` ^2.60); the demo's own header is gone and the pages use the shell page headers and section cards. The demo stylesheet entry (`assets/app.css`) and the host admin layout bridge are gone; the toolbar of the page views is the page header. Demo only, no bundle change.
- CI: a new `release-gates` job runs `make rector-dry`, `validate-phpdoc`, `validate-translations` and `check-twig-extra` (full mode only, one matrix cell each), so a gate cannot fail only at release time. CI only, no change to the shipped bundle.

### Security

- After 2.0.0 is released, the 1.x line receives security fixes for 6 months: fixes rated Moderate and above are
  backported to the last 1.x minor (1.19); Low ones are fixed in 2.x only.

### Fixed

- Translations: the de, fr, it, nl and pt admin catalogues still held English copies for the page sections screen (title, hint, save and saved messages, "Invalid CSRF token.", empty states, column width), the SEO form (SEO title, Open Graph fields, canonical URL, "Save SEO", "SEO settings saved."), the skip link and the revisions "Diff" label; the es catalogue kept "Meta description" and "Diff". All are translated now.
- Rector: the private static helper `PageContentController::strings()` is an instance method; the test files and the thread-stack fixture use `new X()->m()`, typed constants, a plain `instanceof` assert and no redundant `(string)` cast. Private and test code only, no public API or behaviour change.

### Tests

- A regression test checks that no message of the es, de, fr, it, nl and pt catalogues is an English copy, apart from language-neutral values (at most two words, such as "Editor" or "Live").

## [1.19.0] - 2026-11-20

### Added

- `doctrine.private_entity_manager` (REQ-ARCH-001 rule 6, zero-config): `true` makes the bundle read and write its
  entities through a private entity manager of its own, created on the connection, mapping and event manager of the
  default entity manager. Same tables, no other configuration. A page builder write (the admin, `PagePublisherInterface`,
  `DocumentService`, revisions, templates, content fields) then never flushes the application's pending changes, and a
  failed bundle write closes only the private manager (replaced on the next use). The private manager is dropped at
  every request, Messenger message and console command boundary (FrankenPHP worker mode with the kernel reset off
  included, with or without NowoTransactionDoctrineBundle) and at `kernel.reset`. Built on the private entity manager
  kit of `nowo-tech/transaction-doctrine` 1.9. It requires `transaction: bundle` and no `entity_manager` (the build
  fails otherwise). The demo opts in.
- Host-flush probe: with `transaction: bundle`, no `entity_manager` and `private_entity_manager` unset or `false`, each
  bundle flush of the default entity manager first reports every application entity class with pending changes, once
  per class and request / message / command: *"Your pending changes to App\X were flushed by NowoPageBuilderKitBundle;
  2.0 no longer does."* (`E_USER_DEPRECATED`). Read-only: nothing is flushed, cleared or reset by it, and a probe failure
  never breaks the write. NowoTransactionDoctrineBundle's shared probe is used when that bundle is registered; the
  bundle then leaves its reset to that bundle's unit-of-work boundaries, so it never clears what other bundles reported
  in the same request, message or command. The probe also runs when `entity_manager` names the default entity manager.

### Deprecated

- Leaving `doctrine.private_entity_manager` unset (with `transaction: bundle` and no `entity_manager`) triggers a
  deprecation notice when the container is built: 2.0 always uses the private manager. Setting it to `false` triggers
  its own notice: `false` is removed in 2.0. Both notices are also triggered when `entity_manager` names the default
  entity manager (the bundle then flushes that manager exactly as when it is unset). A dedicated `entity_manager:
  <name>` and `transaction: host` stay in 2.0 and get no notice. See UPGRADING "To 1.19.0".
- A Twig context provider that implements only `GrapesTwigContextProviderInterface` (deprecated since 1.15, removed in
  2.0) now triggers a runtime notice, once per provider class when the render service is built: implement
  `GrapesTwigPageContextProviderInterface`. The deprecated `PageBuilderAssetStorageInterface::store(UploadedFile)` keeps
  its 1.15 notice.

### Changed

- Demo: aligned with UiKit (`demo-nav-*` test ids on the shared `demo-masthead`, `· Symfony 8` brand and title suffix).
- Requires `nowo-tech/transaction-doctrine` ^1.9.1 (host-flush probe and private entity manager kit; 1.9.1 guards
  the probe and fixes its false positives on backed-enum columns; 1.8.1 fixed GHSA-9wh3-m3m5-jffx and
  GHSA-65w2-9r4h-848g).

### Fixed

- Demo: every demo page except `/login` answered 500 on a fresh database since 1.17.0 ("The host entity manager has
  pending changes"). The demo seeder added the Spanish translation without flushing it, then saved the document in a
  write unit, which refuses to start over unflushed changes (REQ-RUNTIME-003, see UPGRADING "To 1.17.0"). The seeder
  now flushes its translation changes first. The bundle itself is not affected.
- Configuration tree split for headroom on PHP 8.3+ thread stacks of 512 KiB (FrankenPHP Alpine images): the tree was one long fluent chain that still compiled at 512 KiB but failed at 384 KiB ("Maximum call stack size ... reached during compilation"). It is now built by one private method per section, with the same builder calls in the same order, so the tree, its defaults, validation and reference dumps are unchanged. A test compiles the sources and builds the tree under a 512 KiB stack.

## [1.18.0] - 2026-11-20

### Added

- **Version token for the document (REQ-RUNTIME-003 rule 4).** `DocumentService::documentToken()` is a hash of the stored
  structure and widget props (no schema change). `GET /pages/{pageKey}/document` returns it as `token`; the canvas keeps
  it, sends it back as `baseToken` with each save and takes the new one from the answer. A save whose token is no longer
  the stored one is refused under the page lock, before anything is written: 409 `{"error": "stale_edit", "code":
  "PAGE_BUILDER_STALE_EDIT", "message": "…", "token": "<current>"}` (a domain conflict: no `X-Conflict-Code`). A save
  without `baseToken` (your code, `saveDocument()` without the new argument, imports, revision restores) replaces the
  document as before. `DocumentService::saveDocument()` takes an optional `$baseToken` and throws
  `PageStaleEditException`
- The classic sections editor posts the token of the document it showed (`base_token`). A save from a document another
  editor changed since is refused, so it no longer overwrites the other locales or fields of that save (flash and
  redirect back to the editor)
- Content form, same field: a field the editor changed, which another editor changed to another value meanwhile, is not
  overwritten. The whole save is refused (flash and redirect, nothing written). The same value on both sides, and fields
  the editor did not change, are not conflicts
- SEO form, field by field: the form posts the values it showed (`originals`). Under the page lock only the fields the
  editor changed are written (`DocumentService::saveTranslation()`); fields another editor changed stay. Both editors
  changing the same field to different values refuses the save (flash and redirect, nothing written)
- Translation `admin.stale_edit` (every locale)

### Fixed

- The version token is canonical: nested keys and locale order no longer change it, so the token of a save answer is the one the next save finds under the lock (MySQL re-orders JSON keys)
- A refused SEO save applies none of its fields (conflicts are decided before any field is applied) and puts the translation back to the stored row
- The canvas no longer publishes after a failed save (a stale editor, or any other save error): publish stops with the
  save message
- The SEO form no longer writes back the old value of a field it did not change over another editor's committed value

## [1.17.0] - 2026-11-19

### Added

- Concurrency (REQ-RUNTIME-003): `conflict_response.status` (409 default, or 503), `conflict_response.retry_after` and `conflict_response.commit_tracking` (`bundle` | `off`). A deadlock, lock wait timeout or serialization failure on the bundle's admin routes answers 409 with `X-Conflict-Code: CONFLICT_001` and `Retry-After` when nothing was committed, or `CONFLICT_002` without `Retry-After` when part of the request may be (transaction-doctrine's request mark, and a commit ledger of the bundle's connection). JSON requests keep the `{"error": …}` shape with `code` and `message` added. Unset, the options follow nowo-tech/transaction-doctrine's `conflict_response`.
- Two editors adding the same missing page translation at once answer 409 with `X-Error-Code: PAGE_BUILDER_CONCURRENT_EDIT` (a domain code, never a `CONFLICT_*` code) instead of a 500.
- `PageBuilderTransaction::run()` and `lockPage()`: the bundle's write units (one transaction of nowo-tech/transaction-doctrine's runner) and the page row lock; `replaceClosedManager()` after a failed write outside a unit.
- `ContentFieldsService::mergeValues()`, `saveSchemaWithField()` and `saveSchemaWithoutField()`: the content form's intent, merged onto the values and schema read under the page lock.
- `docs/CONCURRENCY.md`: write paths, codes, host options, residual risks.
- CI jobs "Real databases (MySQL 8.4, MariaDB 11.4, PostgreSQL 16)" on DBAL 3 and 4, with two-connection and two-process race tests, and "Dependency floor (nowo-tech/transaction-* lowest, demo lock)"; `make test-with-db` runs the race tests locally.

### Changed

- Every page, content, revision and template write is one write unit of nowo-tech/transaction-doctrine's runner on the bundle's manager (`forHostEntityManager()` on your manager, `forEntityManager()` on a manager of the bundle's own): its revision snapshot, pruning and document flushes commit together or not at all, and its events are dispatched right after the commit.
- Without `doctrine.entity_manager`, a write unit refuses to start (`LogicException`) while your entity manager holds unflushed changes. A manager closed by a failed write is replaced through the registry; an open one is never cleared or reset.
- Requires `nowo-tech/transaction-doctrine` `^1.6` and `nowo-tech/transaction-contract` `^1.0`.
- `PageBuilderConflictListener` runs at `kernel.exception` priority 64 (before the framework's error listener logs the exception).
- A host whose manager has a `postLoad` listener that changes entities (decryption, e.g. nowo-tech/doctrine-encrypt-bundle) must set `doctrine.entity_manager` to a manager of the bundle's own (see UPGRADING).

### Fixed

- Two editors saving content fields of the same page at the same time lost one editor's value (the second save wrote the structure it had read before the first one committed; since 1.4.0). Content, document, publish and revision writes now lock the page's document row and read it again first.
- The content form wrote back every locale's values, every field of its locale (unchecked bools as false) and the whole schema it had read when the page was shown: a value saved meanwhile (another locale, another field, a bool turned on, for example inline from the canvas), or a field added meanwhile, was lost (since 1.4.0). The form now posts what it showed and only the editor's changes are written, under the lock; adding a field key another editor added meanwhile is refused.
- A failed SEO save (a duplicate translation, a deadlock) closed the entity manager and left it closed: in a kept-alive worker every later request failed (since 1.0.0). The closed manager is now replaced through the registry (outside a write unit; inside one the runner recovers).
- A failure in the middle of a save, duplicate, import or "create from template" left part of it stored (a revision without the document since 1.1.0, a page without its copied content or translations since 1.0.0). Each is now one transaction.
- Two editors creating the same page key, or saving the same new template key, at once answered a 500 for the second one; it now gets the domain error ("already exists").
- A lock conflict on the admin routes answered a 500.
- On doctrine/dbal 3 (DoctrineBundle 2) the bundle failed to load: the after-commit middleware declared `exec(): int|string`, which DBAL 3's driver connection refuses. It now declares `int`, valid on DBAL 3 and 4; the race tests run on both.

## [1.16.1] - 2026-11-17

### Added

- HTTP tests of every admin and public controller and of the repositories through a real kernel and SQLite (`tests/Integration/Http`); `phpunit.xml.dist` no longer excludes `src/Controller` and `src/Repository`, and the element coverage gate stays above 99 % (REQ-TEST-003).

### Fixed

- The vendored `grapes.min.css` came from GrapesJS 0.23.9 (the `grapesjs` devDependency bump of #51) while the editor itself is imported at `grapesjs.cdn_version` 0.22.9, so stylesheet and script versions differed. `grapesjs` is pinned back to the exact `0.22.9` (package.json and `pnpm-lock.yaml`) and the CSS is rebuilt from it; a unit test now fails when the package.json pin, the lockfile, the `cdn_version` default, `GrapesJsFrontendConfig` or the canvas fallback drift apart. The inline-edit and admin IIFE bundles are emitted with `"use strict"` again (Vite 8 dropped it).

### Changed

- Demo: the shell is UiKit's admin layout with its default theme and masthead (no Bootstrap CDN, no Bootstrap Icons CDN); the demo login is a FormKit form (profile `demo`) themed by UiKit's form theme; the demo requires `nowo-tech/ui-kit-bundle` ^2.53 and `nowo-tech/form-kit-bundle` ^2.23; the e2e Playwright image matches the lockfile (v1.65.0); screenshots re-captured (REQ-DEMO-014/015). No bundle runtime change.
- Spec Kit: `specs/001-baseline/code-inventory.md` maps the 27 files added since 1.8.1 (write events, entity manager / unit of work / outbox persistence layer, after-commit middleware, asset and render ports) and recounts the summary (210/210 production files); `spec.md` documents that existing behaviour as FR-ORM-003, FR-ORM-004, FR-ARC-001 and FR-EVT-001 (REQ-SPECKIT-001/003)
- CI: Dependabot npm updates for the bundle assets (`/`), `demo/symfony8` and `demo/symfony8/e2e` (REQ-GH-002)

### Fixed

- A blank required SEO field (`title`, `slug`) on the admin SEO form answered HTTP 500 because `null` reached the `string` setter before `NotBlank` ran; both fields now use `empty_data: ''`, so validation runs and the form answers 422 with the error message.

## [1.16.0] - 2026-11-13

### Added

- **XML mapping of the six entities (REQ-ARCH-001 rule 2):** `src/Resources/config/doctrine-xml/*.orm.xml`, the same
  tables, columns, indexes, constraints, associations and lifecycle callbacks as the attributes
  (`XmlMappingParityTest` compares the metadata and the schema with both naming strategies). New option
  `doctrine.mapping_type` (`attribute` by default, unchanged; `xml`) registers it on `doctrine.entity_manager` (or the
  default manager) for hosts whose managers load XML mapping only; `NowoPageBuilderKitExtension::XML_MAPPING_DIR`
  points at the directory for hosts that map it themselves.
- **`docs/ARCHITECTURE.md`:** ports, SPI and events table, the standard Symfony and DDD host paths, the REQ-ARCH-001
  status per rule, and what waits for 2.0 (the rule 6 default: `transaction: bundle` without `entity_manager` flushes
  the host's default manager).

## [1.15.2] - 2026-11-13

### Fixed

- **Unit boundary tracker: per-worker message depth, request stack (audit NX CR1–CR3).**
  `Persistence\UnitOfWorkBoundaries` kept one process-wide "message in flight" flag and judged a main request
  outermost without looking at other main requests. A Messenger worker run in-process inside a message handler ended
  the outer message (its handled / stopped events reset the flag), so the inner worker's messages and a main request
  handled later in the outer handler cleared the bundle's own manager and discarded the outer unit's unflushed write
  events (CR1); a main request handled in-process inside another main request cleared the outer one (CR2); a message
  skipped by a `WorkerMessageReceivedEvent` listener (`shouldHandle(false)`) stayed in flight until the worker
  stopped (CR3). The tracker now keeps a stack of the running workers (`WorkerStartedEvent` / `WorkerRunningEvent` /
  `WorkerStoppedEvent`), each with its own message in flight, and a stack of the main requests in flight (popped by
  their own `kernel.finish_request` / `kernel.terminate`, so unbalanced events heal); a skipped message ends at the end
  of its received event or at its worker's next `WorkerRunningEvent`. Message boundaries clear only outside another
  message. No configuration change. `symfony/messenger` is a new dev dependency (worker tests).
- **Unit boundary tracker: aborted worker runs, skip read, nested terminate (audit OB).** A Messenger run aborted by an
  exception thrown out of `Worker::run()` (a throwing received, handled or running listener) left its worker "in
  flight", so inside a long-running command every later worker's messages stopped clearing (OB-M1) and the worker stack
  grew with every aborted run (OB-L1); the tracker now holds weak references to the worker and to the received event of
  the message in flight, and drops a run as soon as either is gone. The `shouldHandle(false)` read at the end of a
  received event no longer ends an outer message when a listener already ended the skipped one (OB-L2). The
  `kernel.terminate` of a main request handled in-process inside another one no longer clears the outer request nor
  resets the tracker (OB-L3). Note: in hosts with Messenger, DoctrineBundle's own subscriber clears every manager after
  each message, so a worker run inside a handler keeps the bundle's pending events and memos, not the identity map.
  Audit OB2-L1: a main request also drops the requests left in flight when the oldest one is not the kernel's main
  request (host code left the `RequestStack` unbalanced, then a request threw out of `HttpKernel::handle()`), so the
  next requests keep clearing instead of never clearing again for the rest of the worker's life.
- DoctrineBundle 3.4: bundle entities resolved to the default manager when a dedicated manager is configured.
  DoctrineBundle 3.4 `auto_discover_entities` (on by default for a manager without `mappings` and `auto_mapping`, with
  `ContainerBuilder::findTaggedResourceIds()` and doctrine/orm 3.6+) gives that manager's metadata driver chain a
  default attribute driver, which claims every `#[ORM\Entity]` class. With `doctrine.entity_manager` set,
  `getManagerForClass()` then answered the host's default manager, and the bundle repositories (and any host
  `EntityType`, `UniqueEntity` or `MapEntity` on the entities) queried its database. `PageBuilderEntityManagerPass` now
  also registers a driver that maps nothing for the bundle entity namespace on every other manager
  (`ExcludedEntityNamespaceDriver`, first in the chain, only the public `addDriver()` of the
  `doctrine.orm.<manager>_metadata_driver` chain), so the entities resolve to the configured manager on DoctrineBundle
  2.x, 3.3 and 3.4+. Without the option nothing changes. Affected in practice: 1.14.0 to 1.15.1 (every release with
  `doctrine.entity_manager`; all allow `doctrine/doctrine-bundle` `^3.0`) with DoctrineBundle 3.4.0 or later.

## [1.15.1] - 2026-11-12

### Fixed

- **Own entity manager cleared mid-unit (REQ-RUNTIME-002 rule 4).** With `doctrine.entity_manager`,
  `Persistence\OwnEntityManagerSubscriber` cleared the bundle's manager on every `console.terminate` and
  `kernel.terminate`. A command run in-process from another command or from a Messenger handler, or a
  `kernel.terminate` inside a command, therefore cleared it in the middle of the outer unit of work; with
  `transaction: host` the host's pending (unflushed) bundle writes were discarded. It now clears (or recreates a closed
  manager) only at the OUTERMOST boundary, the same policy as ContactFormBundle 1.7.1. The manager is injected as an
  `IGNORE_ON_UNINITIALIZED_REFERENCE` iterator, so a boundary never builds it; the registry is a plain reference.
- When `doctrine.entity_manager` names the host's default manager, the bundle no longer registers the subscriber: the
  host's manager is the host's to clear (rule 7).
- **Write events discarded mid-unit (same bug class).** `Persistence\PageBuilderTransaction` discarded the events of
  unflushed writes at every `kernel.terminate`, `kernel.exception`, `console.error` and `console.terminate`. With
  `transaction: host`, a nested command, a command run from a handler or a controller, or a request handled inside a
  command or a message dropped the outer unit's write events: the host's later flush wrote the pages but no
  `Page*Event` was dispatched. Unflushed events are now discarded at the OUTERMOST boundary only; nested boundaries still
  dispatch what was committed. `kernel.exception` is no longer a boundary (FrameworkBundle's ErrorListener at -128
  stops its propagation; `kernel.terminate` follows every main request, failed or not), and an unknown command run
  in-process (`console.error` without a command) counts only when nothing else runs.
- **New internal `Persistence\UnitOfWorkBoundaries`** judges "outermost" for both. It keeps a stack of frames, one per
  running command, keyed by the Command and its input (a command that runs itself in-process gets one frame per
  run); each frame remembers whether its command started as the outermost unit and saves the message / request
  state of that moment, restored when the frame is removed. Main requests in flight are counted (nested main
  requests do not end the outer one early) and reset at a top-level `kernel.terminate`; a Messenger message in flight
  ends with handled, failed, `WorkerMessageSkipEvent` (only `messenger:failed:retry` dispatches it) and
  `WorkerStoppedEvent`. The state changes at priority `PHP_INT_MAX`, before any other listener can throw, and the
  clear / discard runs later on the remembered verdict. A throwing `console.terminate` listener no longer leaves the
  process "inside a command"; a command whose `console.error` listener throws (Symfony then never dispatches its
  terminate) stays marked and is dropped at the next request, message, command or worker stop; a message or request
  left open inside a command (a throwing `WorkerMessageReceivedEvent` or `kernel.exception` listener) does not outlive
  it; a terminate without a matching frame never ends another command. Every handler drops failed frames first and
  then applies its own change, so a restored flag never overrides the event being handled.
- Safety net: the start of an outermost main request dispatches committed events and discards unflushed ones left by
  a previous request whose runtime never called `kernel.terminate`. Without this a long-lived process could stop
  clearing the bundle's manager for good (stale identity map across requests).

### Tests

- Unit cases for a nested command, a command inside a handler, a handler inside a command, a request inside a command
  or a message and a command inside a request, for both the manager subscriber and the write-event boundary; a
  real-dispatcher kernel test with `transaction: host` asserting the outer unit's pages and events survive.
- In-process `Application::run()` kernel tests: a throwing `console.terminate` listener and a throwing `console.error`
  listener, after which HTTP requests still clear the bundle's manager; an unknown nested command keeps the outer
  command's write events; a self-recursive command and a nested command whose error listener throws, throwing
  listeners at `PHP_INT_MIN` / `PHP_INT_MAX`, a message or request left open inside a command, and a failed command
  inside a failed message with and without a worker stop. They fail on 1.15.0.
- Kept-alive kernel worker test without the services resetter: 1,000 requests alternating two tenants, fresh
  per-tenant data, empty unit of work after each request, memory margin 4 MiB.

### Documentation

- `docs/FRANKENPHP-WORKER-AUDIT.md` header at 1.15.1 with an "Own entity manager boundaries" section; README states
  "safe with kernel reset false".

## [1.15.0] - 2026-11-12

### Added

- **Framework-free asset storage port (REQ-ARCH-001 rule 3).** `Media\PageBuilderAssetUploadStorageInterface::
  storeUpload(AssetUpload): AssetUploadResult`. `Media\AssetUpload` is a bundle VO (`openStream()`, `moveTo()`,
  `getClientName()`, `getClientExtension()`, `getSize()`, `getMimeType()` detected on the server); its values live in an
  internal `WeakMap`, so VarDumper, `var_export()`, `print_r()`, `json_encode()` and `(array)` casts show no temporary
  path or client name, and it cannot be cloned or serialized. The built-in local and S3 storages implement it with
  the same checks as `store()`, and read the size (`filesize()`) and the MIME type (finfo) from the file on disk, so a
  direct `storeUpload()` caller cannot bypass `max_bytes` or `allowed_mime` with a null size or a MIME type of its
  choice (the VO's type is used only when finfo has no answer, as before).
- `AssetStoragePortsPass`: with `storage: service` the new port's alias points at the service when it implements it,
  the deprecated alias (marked deprecated) only when it implements that one; the upload handler uses the host service
  of the new port (alias, decorator or `service`), else the deprecated one.
- **Entity-free Twig context port (rule 1).** `Service\GrapesTwigPageContextProviderInterface::getPageContext(
  PageContext, string)`, autoconfigured with the same tag; `Service\PageContext` VO (id, uuid, page key, status,
  published at, title, slug).
- Tests: old-versus-new equivalence for 10 uploads on the local and S3 storages and through the handler (upload
  error, size limit, server-side MIME allowlist, MIME/extension mismatch, polyglot `.php`, spoofed client type, SVG,
  `..` in the name): same exceptions, stored content, MIME, extension, name and image size; Twig context old versus
  new (same HTML); `lint:container` kernels for built-in local and S3, new port only, deprecated port only, both, a
  decorator, `storage: service` with each kind of service, and a DDD host adapter of its own domain service.

### Deprecated

- `Media\PageBuilderAssetStorageInterface` and its alias, `LocalFilesystemAssetStorage::store()` and
  `AwsS3AssetStorage::store()` (use `storeUpload()`); a storage implementing only the old interface still works and
  triggers a runtime deprecation per upload. Removed in 2.0.
- `Service\GrapesTwigContextProviderInterface` (use `GrapesTwigPageContextProviderInterface`). Removed in 2.0.

Upload validation is unchanged (the MIME resolution of an HTTP upload moved into `AssetUploadData`, same result).
REQ-RUNTIME-002: no new service state (the VO data is a `WeakMap` keyed by the per-request VO; Igor 155/155 OK); the
1.14.1 trace boundary subscriber is unchanged.

## [1.14.1] - 2026-11-11

Next patch: 1.14.1.

### Fixed

- **Debug trace survived across units of work when the services resetter does not run (REQ-RUNTIME-002).**
  `PageBuilderKitTrace` (the Web Profiler buffer, only built with `kernel.debug` and `debug.collector: true`) was
  cleared only by `kernel.reset`. With the stock Symfony kernel, `FRANKENPHP_RESET_KERNEL=false` still runs
  `services_resetter` before every request, so a standard host was not affected. The trace kept growing and showed
  the entries of earlier units of work only where the resetter does not run: a host that removes, replaces or bypasses
  `services_resetter` (or drives `http_kernel` directly), Messenger consumers started with `--no-reset`, and
  long-running console commands. The new `PageBuilderKitTraceBoundarySubscriber` clears it at the main
  `kernel.request`, at Messenger `WorkerMessageReceivedEvent` / `WorkerMessageHandledEvent` /
  `WorkerMessageFailedEvent` and at `console.terminate`. It holds the trace through a lazy iterator of an
  `IGNORE_ON_UNINITIALIZED_REFERENCE` reference, so a boundary never builds the trace. `ResetInterface` stays.
  Affected: 1.1.0 to 1.14.0, debug mode with the collector enabled only; no production data is exposed.

### Changed

- `docs/FRANKENPHP-WORKER-AUDIT.md`: the bundle no longer asks hosts to keep `services_resetter`; it lists the boundary
  events and the worker test `PageBuilderKitTraceWorkerTest` (one kernel, 1,000 requests and 1,000 messages, two
  users, 4 MiB memory margin).

## [1.14.0] - 2026-11-11

Services use the manager that maps the bundle entities (or a dedicated doctrine.entity_manager); seven write events with IDs dispatched only after the outermost commit and dropped on rollback; opt-in host transaction mode. See [UPGRADING](https://github.com/nowo-tech/PageBuilderKitBundle/blob/v1.14.0/docs/UPGRADING.md#to-1140).

### Added

- `doctrine.entity_manager` (default `null`): the Doctrine entity manager that maps the bundle entities. When set, the
  entities are mapped on that manager ONLY (`PageBuilderEntityManagerPass` removes them from every other manager,
  including an `auto_mapping: true` default), every bundle read and write uses it, and the build fails with a clear
  message when the manager does not exist or does not map the entities. The bundle then also owns that manager: it
  recovers it (reset) at the next request or message when a failed write closed it, and clears it at the end of each
  request, message and command (FrankenPHP worker mode without kernel reset).
- `doctrine.transaction: bundle|host` (default `bundle`). `host` is the opt-in mode for DDD hosts: when the host calls
  the bundle services the bundle never flushes, the host's use case owns the transaction, and the write events are
  dispatched after the host commit. The bundle's own admin UI keeps flushing its writes (it is a use case of its own).
- ID-only write events in `Nowo\PageBuilderKitBundle\Event` (scalars only, no Doctrine/Symfony types), dispatched
  after the commit, never inside a flush or an open transaction: `PageCreatedEvent`, `PageDocumentSavedEvent`
  (`change`: `document` | `content_fields`), `PageMetadataSavedEvent` (translations / SEO), `PagePublishedEvent`,
  `PageUnpublishedEvent`, `PageRevisionRestoredEvent`, `PageTemplateChangedEvent` (`saved` | `imported` | `deleted`).
- `PagePublisherInterface` (implemented by `DocumentService`, autowirable): key-based write port
  (`createPageByKey()`, `saveDocumentByKey()`, `publishByKey()`, `unpublishByKey()`), no entity in the signature.
- `PageBuilderPendingEventsInterface` (`dispatchPending()`, `countPending()`) for hosts that commit in the middle of a
  long process.
- The events follow the **real** transaction of the bundle's connection (`AfterCommitMiddleware` + a per-transaction
  outbox, the InstanceSettings 1.11 / LegalKit 1.10 design): held while a transaction is open, dropped when it (or the
  savepoint that held them) rolls back, dispatched after the outermost commit at the next point where DBAL reports no
  open transaction. A rolled-back write never produces an event, in `bundle` mode inside a host transaction and in
  `host` mode; a committed write keeps its event when the request, message or command fails later.
- CI runs `composer igor` (worker-state audit, REQ-CS-008).

### Fixed

- Rule 6: `DocumentService`, `ContentFieldsService`, `PageRevisionStore`, `PageTemplateService`, the SEO admin form and
  `BuilderPageStatusQuery` used the autowired *default* entity manager. They now use the manager that maps the bundle
  entities (`doctrine.entity_manager`, else `getManagerForClass()`); in a standard host this is still the default
  manager, so nothing changes there.

## [1.13.1] - 2026-10-31

Twig templates pass twig-cs-fixer (formatting only, rendered HTML unchanged); twig lint in CI and release-check. See [UPGRADING](UPGRADING.md#to-1131).

### Fixed

- **Twig lint clean:** the 25 pre-existing `twig-cs-fixer` errors (widget/page `include` tag → `include()` function, hash brace spacing, trailing commas) are fixed with byte-identical rendered HTML; `make release-check` and CI now run `composer twig:lint`.

## [1.13.0] - 2026-10-30

Page forms are FormKit types with a bundle FormKit profile; requires nowo-tech/form-kit-bundle (REQ-TWIG-005 rule 11). See [UPGRADING](UPGRADING.md#to-1130).

### Changed

- Forms (REQ-TWIG-005 rule 11): the 13 page form types (`BuilderPageCreateType`, `BuilderPageSeoType`,
  `ContentSchemaAddType`, `ContentSchemaRemoveType`, `ContentValuesType`, `CsrfPostType`, `InlineFieldModalType`,
  `PageDuplicateType`, `RevisionCreateType`, `SectionsEditType`, `TemplateApplyType`, `TemplateImportType`,
  `TemplateSaveType`) are FormKit Types (`#[FormKitConfig('page_builder_kit')]` + `FormOptionsTrait`); their fields
  are resolved through the FormKit profile `page_builder_kit`. Field names, CSRF field names and token ids are unchanged.
- The seeded FormKit profile `page_builder_kit` disables the convention help / placeholder keys and keeps checkboxes and
  hidden inputs free of `nowo-ui-input`.
- `nowo-tech/form-kit-bundle` constraint raised to `^2.16` (required; register `NowoFormKitBundle`).

## [1.12.1] - 2026-10-30

Security: Bundle routes are opt-in again: controllers are no longer autoconfigured, so a host's routing.controllers import does not expose them (REQ-SF-004 rule 7). See [UPGRADING](UPGRADING.md#to-1121).

### Security

- **Bundle routes registered without being imported (REQ-SF-004 rule 7):** on Symfony >= 7.3 the `#[Route]` controllers were autoconfigured with the `routing.controller` tag, so a host whose `config/routes.yaml` has the default `controllers: { resource: routing.controllers }` exposed the public renderer `/p/{pageKey}` and the admin routes without `web_ui.path_prefix` (e.g. `/pages`, `/assets/upload`) even when it never imported `@NowoPageBuilderKitBundle/Resources/config/routing.yaml`. The controllers are now registered explicitly (`autoconfigure: false`, `controller.service_arguments` + `container.service_subscriber`); the routes exist only where the host imports `routing.yaml`. Regression test with a kernel that only loads `routing.controllers`.

## [1.12.0] - 2026-10-30

PageBuilderKit: UiKit page contract (scaffolds, confirm dialogs, vendored GrapesJS CSS); SEC-004 BO: stored XSS in hydrate_binds fixed (DOM-based), hardened sanitizers, gadget attributes dropped, service strategy fail-closed See [UPGRADING](UPGRADING.md#to-1120).

Security fix for stored XSS in bind-slot hydration (M1, GHSA); admin pages on the UiKit page contract (REQ-UI-003);
TypeScript test suite with a coverage gate (REQ-TEST-003). See
[UPGRADING](UPGRADING.md#unreleased).

### Added

- `Ui\PageBuilderKitPageFactory` (UiKit view models of the eight admin pages) and `Ui\PageBuilderKitPages` (layout and
  per-page template resolution, 1.x layout bridge).
- `web_ui.templates.<page>` per-page template overrides (`index`, `canvas`, `content`, `seo`, `sections`, `revisions`,
  `revision_diff`, `templates`; unknown ids fail the container compilation).
- `docs/TEMPLATES.md`: pages, scaffolds, view models, data blocks, unique page, overridable subpaths, freeze rule.
- UiKit `PageContractTestCase` contract test (15 page fixtures, strict missing translations) plus render tests of the
  1.x layout, the bridge, the dialogs and the canvas hooks.
- Vitest suite for every TypeScript source (canvas, inline edit, admin media picker, shared types) with a coverage gate
  (≥ 99 % lines / statements, ≥ 98 % functions, ≥ 96 % branches), `make test-ts` (typecheck + coverage + global TS
  percentage, in `release-check`), CI job "Frontend (Vitest + Vite build)" that also checks the committed build.
- Vendored GrapesJS editor styles (`css/grapes.min.css` from grapesjs 0.22.9, `css/grapick.min.css` from grapick
  0.1.13) served by the bundle asset package.
- 25 translation keys in the seven catalogues (columns, dialogs, locale tabs, status line).

### Changed

- **Template contract:** the admin pages extend UiKit scaffolds (pages / versions / templates → `page/list`, content
  fields → `page/settings`, SEO / classic sections → `page/form`, version diff → `page/show`); the GrapesJS canvas is a
  unique page extending `nowo_ui_kit.layouts.admin`. The page variable `page` is now the view model; the `BuilderPage`
  entity is passed as `builder_page`. The other 1.x variables are kept.
- `web_ui.layout_template` defaults to `null` (= `nowo_ui_kit.layouts.admin`); the 1.x default value is normalised to
  `null`. A 1.x layout without the UiKit canonical blocks is wrapped in the deprecated bridge
  `admin/_legacy_layout.html.twig`.
- `admin/layout.html.twig` (deprecated) no longer prints `<html>` nor loads Bootstrap from `cdn.jsdelivr.net`: it
  extends the UiKit admin layout. The canvas no longer links GrapesJS / grapick styles from `unpkg.com`.
- Duplicate, restore, apply-template, delete-template and remove-field use the UiKit confirm `<dialog>` (duplicate and
  apply ask their fields inside it); `page-builder-admin.js` no longer handles `data-pbk-confirm` / `window.confirm()`.
- The content-page media library is the UiKit `dialog` partial (native `<dialog>`, no Bootstrap modal) and its inline
  script moved to `page-builder-admin.js` (no inline `<script>`; library names rendered as text, only http(s) /
  root-relative image URLs accepted).
- Flash messages are translated when the controllers add them (any host layout prints them as is).
- Form types carry no Bootstrap classes or inline styles; editor-defined labels, placeholders and select options are
  printed as given instead of being looked up in the catalogue; the duplicate form shows the new page key.
- FormKit profile `page_builder_kit` defaults are theme-neutral (`nowo-ui-input`, no `form-control` / `mb-2`).
- `page-builder-canvas.js` swaps the UiKit slot classes it reads from `data-pbk-class-*` (status badge, active locale
  tab) and marks the status line with `data-pbk-state` instead of Bootstrap utility classes.
- `nowo-tech/ui-kit-bundle` constraint `^1.4 || ^2.2` → `^2.17.3`; `twig/twig` `^3.8` → `^3.19`.
- `make assets` builds inside the PHP container (Node 22 + pnpm 9.14.2 added to the dev image).

### Security

- **M1 (Moderate, CWE-79, GHSA; affected `>= 1.5.0, < 1.12.0`):** `nowo_page_builder_hydrate_binds()` /
  `PublicBindHydrator` sliced the hardened page HTML with a regex at the first `</span>`; a `</span>` inside an
  attribute value or a comment turned inert markup into live elements for users with the `content` capability
  (stored XSS against content editors). Bind slots are now found on the HTML5 tree (`Dom\HTMLDocument`) and the input
  always passes the final gate, so the function output is safe without `|raw`. SEC-004 re-audit 2026-10-30
  (Appendix BO); regression tests with the auditor's 130-payload corpus.
- `PublicHtmlHardener` (final gate) drops comments, `form=`, `xml:base` and front-end framework gadget attributes
  (`x-*`, `:*`, `@*`, `#*`, `hx-*`, `v-*`, `ng-*` / `ng:*` / `ng_*`, `data-turbo*`).
- The persist sanitizers (`allowlist` strategy, GrapesJS HTML pass) drop comments / processing instructions; the
  GrapesJS pass also blocks `style`, `math`, `template`, `portal`, `frame(set)`, `noscript`, SVG `animate*` / `set` /
  `foreignObject`, `srcdoc`, `xml:base`, `shadowrootmode` and uses the shared URL policy (`vbscript:`,
  `data:text/html`, …).
- `html.sanitize.strategy: service` without `html.sanitize.service` now fails at container compilation (fail closed;
  the runtime fallback is the allowlist instead of no sanitizing).
- `twig/twig` floor `^3.19` (CVE-2025-24374).
- Content-page media picker: URLs with a backslash (`/\host`) are refused.
- Asset upload: the CSRF token is read from the `X-CSRF-TOKEN` header or the POST body only (no longer `?_token`).
- New `grapesjs.module_base_url` (default `https://esm.sh`) to self-host the GrapesJS ESM modules; the esm.sh
  residual and CSP guidance are documented in `docs/SECURITY.md`.

### Deprecated

- `web_ui.css_framework` (the admin pages use `nowo_ui_kit.css_framework`; it only seeds the default GrapesJS canvas
  iframe styles — set `grapesjs.canvas_styles`).
- Twig functions `nowo_page_builder_layout_template()` and `nowo_page_builder_css_framework()`, `admin/layout.html.twig`
  and the bridge `admin/_legacy_layout.html.twig` (removal in 2.0).

## [1.11.1] - 2026-10-29

PageBuilderKit: GrapesJS project JSON sanitised on save and canvas load See [UPGRADING](UPGRADING.md#to-1111).

### Security

- The GrapesJS project JSON (`grapes`, top level and per locale) is now sanitised on save and when the canvas loads it: `on*`, `srcdoc`, `formaction` attributes, script-scheme / non-image `data:` URLs, `script` / `iframe` / `object` / `embed` / `form` / `link` / `meta` / `base` components and `script*` props (unless `grapesjs.allow_scripts`) are removed. `loadProjectData()` renders components without HTML parsing, so a stored handler ran in the next editor's admin session (REQ-SEC-004 re-audit L1, CWE-79).

## [1.11.0] - 2026-10-29

PageBuilderKit: import requires layout/publish; fail closed without form CSRF See [UPGRADING](UPGRADING.md#to-1110).

### Security

- Page import (`POST …/pages/import`) now also requires the `layout` capability, plus `publish` when the payload sets `publish: true`; a templates-only role could overwrite and publish any page (REQ-SEC-004 re-audit L3, CWE-863).
- New `CsrfProtectionPass`: the container refuses to compile when the admin controllers are registered without a CSRF token manager or with `framework.form.csrf_protection` disabled; the create-page, SEO and sections forms relied on it and failed open (REQ-SEC-004 re-audit L4, CWE-352).

## [1.10.2] - 2026-10-28

PageBuilderKit: url / image content fields refuse javascript:, vbscript: and non-image data: URLs (stored XSS). See [UPGRADING](UPGRADING.md#to-1102).

### Security

- **Stored XSS through `url` / `image` content fields (Medium, [GHSA-pgpr-xrgq-c8xp](https://github.com/nowo-tech/PageBuilderKitBundle/security/advisories/GHSA-pgpr-xrgq-c8xp)).** Content field values were stored without a scheme
  check and printed in `href` / `src`: a user with the `content` capability (default `ROLE_EDITOR`) could save
  `javascript:…` through the inline save API and run script for visitors or admins who clicked the link (since 1.4.0).
  `ContentFieldsNormalizer` now drops `javascript:`, `vbscript:` and non-image `data:` URLs, and the templates
  (`public/_editable_field`, the button / image widgets, the admin image preview) print them through the new
  `pbk_safe_url` filter, which also neutralises rows saved before this release. The policy is `Security\Html\SafeUrl`,
  shared with the HTML sanitizer.

## [1.10.1] - 2026-10-28

Performance: admin page lists fetch-join the page document (no 1 + N queries). See [UPGRADING](UPGRADING.md#to-1101).

### Performance

- **Admin page lists without 1 + N queries.** `BuilderPage::$document` is the inverse side of a one-to-one, which
  Doctrine cannot lazy-load: `findAllOrdered()` / `findOrderedSlice()` issued one extra query per listed page. Both
  now fetch-join the document (one query); an integration test pins the query count.

## [1.10.0] - 2026-10-28

Security: empty role lists deny instead of granting everyone (every list empty fails compilation). See [UPGRADING](UPGRADING.md#to-1100).

### Security

- An empty `security.layout_roles` / `content_roles` / `publish_roles` / `templates_roles` (or `access_roles`) list now
  **grants nothing**. Before, `ConfigurablePageBuilderKitAccessChecker` treated an empty capability list as "allow"
  (`emptyAllows`), so e.g. `layout_roles: []` gave layout — and through it content, publish and templates — to every
  user reaching the admin, even with a non-empty `access_roles`. The `Configuration` help and the class docblock that
  described this as "no extra gate beyond access_roles" were wrong and are fixed.
- The container refuses to compile (`LogicException`) when `access_roles` and every `*_roles` list are empty while
  `security.allow_unauthenticated` is `false` and no `security.access_checker` is set. See [UPGRADING](UPGRADING.md#unreleased).

### Fixed

- Upload size check in `LocalFilesystemAssetStorage` / `AwsS3AssetStorage` compares only an integer `UploadedFile::getSize()` (it returns `int|false` in current symfony/http-foundation; PHPStan flagged the `!== null` guard as always true).

## [1.9.1] - 2026-10-24

Bundle views render form bodies through the child loop (REQ-TWIG-003). See [UPGRADING](UPGRADING.md#to-191).

### Changed

- `admin/pages/sections.html.twig` renders each widget's props through a child loop over its sub-form (`form.widgets[widget.id]`) instead of one `form_row(form.widgets[id][field])` per entry of `widget.fields`; the field order is unchanged (`SectionsEditType` adds them in `widget.fields` order) (REQ-TWIG-003).

## [1.9.0] - 2026-10-22

Wave-2 REQ compliance: structured logging, paginated admin list, injectable clock, autoconfigured services, split test suites. See [UPGRADING](UPGRADING.md#to-190).

### Added

- Structured logging (`Psr\Log\LoggerInterface`, autowired) for asset uploads, page import (start / finish / failure) and publishing, without content; policy in `docs/SECURITY.md#logging` (REQ-OBS-001).
- Admin page list is paginated (50 per page, `?page=`), with `BuilderPageRepository::findOrderedSlice()` / `countAll()` and translated pagination labels (REQ-PERF-001).

### Changed

- `DocumentService::publish()` dates `publishedAt` with the optional injected `Psr\Clock\ClockInterface` (REQ-DI-001); runtime dependencies `psr/clock`, `psr/log`.
- Services rely on autoconfiguration: manual `controller.service_arguments`, `form.type` and the trace `kernel.reset` tags removed (REQ-SF-003).
- PHPUnit suites split into `unit` and `integration`; the controller coverage exclusion is documented (covered end to end by the demo Playwright suite) (REQ-TEST-002/003).
- Rector uses the PHP 8.4 sets (package floor) with at most 2 workers (REQ-CS-003); `release-check` runs `check-no-raw-html-form` (REQ-MAKE-002).
- `composer.json`: `support.docs` added, keyword stuffing removed (`elementor`, `nowo`) (REQ-PKG-004).
- Demo: the database bootstrap retries until MySQL accepts connections (clean `make up` failed with "Connection refused"); the Playwright image follows `@playwright/test` 1.64.1 from the lock. README coverage 99.58% as measured.
- `.scripts/check-no-cursor-coauthor.sh` accepts git worktrees (REQ-GIT-001).
- Dependencies refreshed (Composer and pnpm/npm lock files of the bundle and its demos, campaign 2026-10-19).
- `.php-cs-fixer.dist.php`: `new ParallelConfig(2)` (REQ-CS-001).
- Documentation: wave-1 REQ compliance — versioned `.cursor/` (Engram `mcp.json`, rules incl. `01-git-commits.mdc`, Spec Kit skills; only `sandbox.json` stays ignored), README documentation list order (duplicate Builder manual removed) and Roadmap moved after License, CODEOWNERS header, CONTRIBUTING Cursor Agent settings, TOCs for long docs, full GitHub Spec Kit manual, inventory refresh (165/165).

## [1.8.1] - 2026-10-18

Allows nowo-tech/ui-kit-bundle 2.x (^1.4 || ^2.2) so hosts can move to UiKit 2.2. See [UPGRADING](UPGRADING.md#to-181).

### Changed

- Allows nowo-tech/ui-kit-bundle 2.x (`^1.4 || ^2.2`); the dev lock and the demo lock use 2.2.0. Templates are unchanged (compatibility release). With UiKit 2.x `nowo-ui.css` ships in `@layer nowo-ui`, so unlayered host/framework CSS wins equal-specificity conflicts with kit rules in the admin pages; to keep the 1.x cascade, override the admin layout `stylesheets` block and link `css/nowo-ui.unlayered.css` (UiKit 2.x only).

## [1.8.0] - 2026-10-13

### Deprecated

- `doctrine.connection`: the option was only stored as the `nowo_page_builder_kit.doctrine.connection` parameter and never wired to Doctrine. It is now deprecated (setting it triggers a deprecation notice) and documented as ignored; map the bundle entities on the entity manager you need in `doctrine.orm.entity_managers` instead.

## [1.7.0] - 2026-10-13

### Security

- Asset uploads: the stored extension is now always derived from the detected MIME type (local and S3 storage). Uploads whose file-name extension does not match the detected type are rejected, so a GIF/PHP polyglot named `x.php` can no longer be written as an executable `.php` file under `public/uploads/page-builder/`.
- Asset uploads: `image/svg+xml` was removed from the default `assets_upload.allowed_mime` (scriptable SVG served same-origin is stored XSS). Add it back explicitly if you need SVG uploads.
- Document API: the `_redirect` form field rejects protocol-relative (`//evil.com`), backslash (`/\evil.com`) and control-character targets (open redirect).
- Admin access: the media library route `admin_page_builder_assets_list` now requires the **layout** capability, like `admin_page_builder_asset_upload` (previously any editor could list uploaded assets).

## [1.6.1] - 2026-10-13

### Changed

- Development: `composer.json` pins `config.platform.php` to 8.4.1 so the committed lock stays installable on the minimum PHP; CI overrides the platform per matrix cell.
- Repository: `.twig-cs-fixer.cache` is now git-ignored.

### Dependencies

- `nowo-tech/form-kit-bundle` 2.7.0 → 2.7.1 (development lock; #3).
- `nowo-tech/ui-kit-bundle` 1.10.0 → 1.11.0 (development lock; #4).
- `igor-php/igor-php` 0.9.7 → 0.10.1 (require-dev constraint + development lock; #5).
- `doctrine/orm` 3.7.4 → 3.7.5 (development lock; #6).

## [1.6.0] - 2026-10-09

### Security

- **Twig error fallback XSS (GrapesJS pages).** `GrapesDocumentSanitizer` HTML-decodes everything inside `{{ }}`, `{% %}` and `{# #}` so Twig can compile it. When the editor HTML had a Twig syntax/sandbox error (or Twig was disabled), `GrapesTwigRenderer` returned that decoded *source*, so `{{ &lt;script&gt;… }}` reached the page as a live `<script>`. The fallback now returns the sanitized markup with Twig tokens left encoded (inert text).
- **Twig output re-decoding.** The post-render sanitize pass no longer restores Twig delimiters, so an autoescaped context/field value such as `{{ <img onerror=…> }}` can no longer be decoded back into markup.
- **HTML5 final gate.** Public editor HTML (Grapes pages, `/p/{pageKey}` preview, classic `text` / `html` widgets, inline HTML fields) now always passes `PublicHtmlHardener` (PHP 8.4 `Dom\HTMLDocument`, the browser parsing algorithm) right before `|raw`-style output: drops `script`, `style`, `iframe`, `object`, `embed`, `form`, `math`, `template`, `noscript`, `xmp`, `noembed`, SVG `animate`/`set`/`foreignObject`, … plus `on*`, `srcdoc`, `formaction`, `action` and `javascript:` / `vbscript:` / non-image `data:` URLs (including `srcset` candidates and HTML5 entity obfuscation such as `&colon;` / `&Tab;`). Grapes CSS escapes `<` (`\3C `) so nested `</sty</stylele>` cannot close the `<style>` element.
- **CSP.** Inline `<script>` / `<style>` in kit templates carry `nonce` from the request attribute `csp_nonce` (nowo-tech kit convention). Inline `onsubmit` handlers were removed (inline-edit modal form, template delete and revision restore confirmations).

### Added

- `Nowo\PageBuilderKitBundle\Html\PublicHtmlHardener` service (`harden()`, `hardenCss()`; honours `grapesjs.allow_scripts`).
- Twig filters `|pbk_harden_html` and `|pbk_harden_css` (registered by `PageBuilderKitExtension`).
- `GrapesDocumentSanitizer::sanitizeHtml(string $html, bool $restoreTwigDelimiters = true)` — pass `false` for markup that will be printed.
- `js/page-builder-admin.js` (`form[data-pbk-confirm]` confirmation listener) and a `submit` listener for the inline-edit modal form.
- `PageRenderProvider` optional constructor argument `?PublicHtmlHardener $publicHtmlHardener`.

## [1.5.1] - 2026-10-09

### Security

- `AllowlistPageBuilderHtmlSanitizer`: the internal wrapper is identified by reference. Any input element with `id="pbk-root"` used to skip sanitizing (`<script id="pbk-root">`, `<img id="pbk-root" onerror>` and `<meta id="pbk-root" http-equiv=refresh>` survived).
- URL attributes (`href`, `src`) ignore ASCII whitespace / control characters before checking the scheme (`java\tscript:` and `jav&#x09;ascript:` were accepted) and also reject `vbscript:` and non-image `data:` URLs.

### Dependencies

- Bundle lockfile: `nowo-tech/form-kit-bundle` 2.6.1, `nowo-tech/ui-kit-bundle` 1.9.1; dev `phpstan/phpstan` 2.3.1, `nowo-tech/phpstan-frankenphp` 1.2.3.
- Demo (`demo/symfony8`): `nowo-tech/form-kit-bundle` 2.6.1, `nowo-tech/ui-kit-bundle` 1.9.1, `aws/aws-sdk-php` 3.400.0; regenerated `config/reference.php`.

### Notes

- Backward compatible for hosts on `^1.5`. **No** Doctrine schema changes. See [UPGRADING.md](UPGRADING.md#151).

## [1.5.0] - 2026-10-07

### Added

- `Nowo\PageBuilderKitBundle\Service\PublicBindHydrator` (+ `PublicBindHydratorInterface`) — wraps public Grapes `<span data-pbk-bind="key">` slots with the inline-edit pencil/modal (`public/_editable_field.html.twig`, `InlineFieldModalType`) for users with the `content` capability; visitors get the HTML back untouched. No page SELECT.
- `Nowo\PageBuilderKitBundle\Content\ContentFieldDefinitionProviderInterface` — host catalogue of field `key` / `type` / `label` per page key. Default `NullContentFieldDefinitionProvider` (empty); alias the interface to a host service to override.
- `Nowo\PageBuilderKitBundle\Util\ContentSectionFilter` — static `sanitize()` and `filterSchema()` for `?section=` deep-links.
- `Nowo\PageBuilderKitBundle\Repository\BuilderPageStatusQueryInterface` / `BuilderPageStatusQuery` — `findStatusByPageKey()` returns the `PageStatus` scalar without hydrating the document.
- Twig functions `nowo_page_builder_hydrate_binds(html, pageKey)`, `nowo_page_builder_sanitize_section(raw)` and `nowo_page_builder_filter_schema_by_section(schema, section)`.

### Notes

- Backward compatible for hosts on `^1.4`. **No** Doctrine schema changes. `BuilderPageRepositoryInterface` is unchanged. See [UPGRADING.md](UPGRADING.md#150).

## [1.4.4] - 2026-10-06

### Added

- `Nowo\PageBuilderKitBundle\Html\PublicHtmlNormalizer` — strips invalid `</source>` around `<picture>` images, adds a 1×1 GIF `src` on skeleton lazy images, and optional host WebP `<picture>` upgrades (host asset paths stay out of the kit).

### Notes

- Backward compatible for hosts on `^1.4`. **No** Doctrine schema changes. Optional: inject the autowired service after Grapes public HTML render. See [UPGRADING.md](UPGRADING.md#144).

## [1.4.3] - 2026-10-02

### Added

- **Form types:** admin mutations (templates, revisions, sections, content schema/values, CSRF-only actions) + demo `DemoLoginType`; public inline modal shell `InlineFieldModalType`.

### Changed

- **Twig (REQ-TWIG-003/005):** all bundle/demo form-submitting templates use `form_start` + children loop + `form_end` (no raw `<form`/`<input`).
- **Coverage:** PHP Clover **elements ≥99%** (local ~99.73%); `coverage-check-100.php` gate aligned to ≥99% (REQ-TEST-003 / CI).
- **README:** Tests section reports element coverage; Phase 9 marked done.

### Notes

- Backward compatible for hosts on `^1.4`. **No** Doctrine schema changes. Controllers that still read `Request` for CSRF remain compatible with empty form block prefixes.

## [1.4.2] - 2026-10-02

### Added

- **Example Grapes pack:** [`examples/acme-grapes-block-pack/`](../examples/acme-grapes-block-pack/) — copy-ready Composer package + cookbook link.
- **Tests:** unit coverage for `DocumentStructureValidator`, `ClassicPageTreeBuilder`, `ContentFieldsService`, content-field / capability enums (PHP lines ≥90%).

### Changed

- **Canvas TypeScript:** removed `@ts-nocheck` from `page-builder-canvas.ts`; typed boot helpers via `grapes-types.ts` (`ContentFieldCanvasConfig`, `TwigCanvasVariable`, …). Rebuilt public canvas JS.

### Notes

- Backward compatible for hosts on `^1.4`. **No** Doctrine schema changes. Optional: rebuild canvas assets if vendoring bundle JS. See [UPGRADING.md](UPGRADING.md#142).

## [1.4.1] - 2026-10-02

### Added

- **Cookbook:** [docs/COOKBOOK.md](COOKBOOK.md) — Grapes block packs + template sharing recipes (linked from README / USAGE / WIDGET_AUTHORS).
- **Admin UX:** list badges Grapes vs legacy; Sections editor warning banner (`admin.sections.legacy_*`).
- **Engine extraction:** `DocumentStructureValidator`, `ClassicPageTreeBuilder`; Grapes locale sanitize via `GrapesDocumentSanitizer::sanitizeLocaleContent()`.
- **Frontend types:** `grapes-types.ts` for canvas config/structure helpers (canvas editor surface still `@ts-nocheck`).

### Notes

- Backward compatible for hosts on `^1.4`. **No** Doctrine schema changes. Optional: rebuild canvas assets if vendoring bundle JS. See [UPGRADING.md](UPGRADING.md#141).
## [1.4.0] - 2026-10-02

### Added

- **Template apply SEO (optional):** `include_seo` copies `BuilderPageTranslation` meta/OG/canonical/robots from template snapshot `structure.templateSeoByLocale` (saved with the template; stripped from live pages). Default **off** (BC).
- **Web Profiler:** effective capabilities (`access`/`layout`/`content`/`publish`/`templates`) + render `fieldKeys`.
- **Demo CSRF WebTestCase:** HTTP kernel tests for document + content-field save (403 missing token / 200 valid).
- **Frontend DX:** bundle assets via **pnpm + Vite + TypeScript**; demo uses **Pentatrion Vite** (`vite_entry_*`).
- **Phase 7 media + tags + nesting:** media library list (`GET …/assets`) + content picker; Grapes Asset Manager seed; Dynamic tag trait on text/link/image; composite nesting safety cap **32**. Spec: [`specs/008-phase7-media-tags-nesting/spec.md`](../specs/008-phase7-media-tags-nesting/spec.md).
- **Demo S3 mock:** Compose service `s3` (Adobe S3Mock); `assets_upload.storage: s3` via `App\Demo\DemoS3Helper` (host port 9190).
- **Phase 6b content wave 2:** nested composites (depth 2), Twig-free slots `[[fields.path]]`, Grapes **Content fields** blocks, image upload + page reference select in content admin. Spec: [`specs/007-phase6b-content-wave2/spec.md`](../specs/007-phase6b-content-wave2/spec.md).
- **Demo `/fields` use case** + expanded Playwright e2e/screenshots for [BUILDER-MANUAL.md](BUILDER-MANUAL.md).
- **Phase 6 content hardening:** field types `repeater`, `group`, `reference`; nested subfields (one level); required validation on publish; template apply options `include_field_schema` / `include_field_values`. Spec: [`specs/006-phase6-content-hardening/spec.md`](../specs/006-phase6-content-hardening/spec.md).
- **Content fields (Phase 5 MVP):** `structure.fields` schema + `structure.fieldValues[locale]`; Twig context `fields.*`; admin UI `/pages/{pageKey}/content` (+ schema for layout editors). Spec: [`specs/005-content-fields-i18n/spec.md`](../specs/005-content-fields-i18n/spec.md).
- **Inline editable field component:** `nowo_page_builder_field(pageKey, key, { type, label, labels, … })` — public value for everyone; pencil + modal when `canContent()`; types include `html`, `raw`, `number`, `icon`, ….
- **Translatable field labels:** schema `labels[locale]` with fallback (`locale` → `default_locale` → singular `label` → key); admin content UI edits label per locale tab.
- **Capabilities:** `canLayout()` / `canContent()` / `canPublish()` / `canTemplates()` (+ Twig `nowo_page_builder_can()`); roles `layout_roles`… **or** custom `access_checker`; `PageBuilderKitAccessGuard` for controllers.
- CSRF coverage for document save (403/200) and XSS sanitizer matrix tests.
- FrankenPHP worker audit refreshed for v1.3 + Phase 5 surface.
- Spec Kit: `specs/005-content-fields-i18n/spec.md` + inventory updates.

### Changed

- Classic schema v1 / Sections editor documented as **legacy**; Grapes + content fields are the primary path.
- Demo `s3-init`: treat HTTP **409** (bucket exists) as success; retry loop for S3Mock race on first boot.

### Fixed

- Packagist/dist installs: ensure `demo/` is never shipped (`composer.json` `archive.exclude` + `.gitattributes` `export-ignore` + `make check-composer-archive`).

### Security

- Fine-grained admin route gating by capability (roles `*_roles` or custom `access_checker` / `PageBuilderKitAccessGuard`).

### Notes

- Backward compatible for hosts on `^1.3`. **No** Doctrine schema changes. Optional: content fields, capability roles, media library, template `include_seo`. See [UPGRADING.md](UPGRADING.md#140).

## [1.3.0] - 2026-09-28

### Security

- Default `html.sanitize.strategy` is **`allowlist`** (was `none`). Set `none` only for fully trusted staff editors. See [SECURITY.md](SECURITY.md) and [UPGRADING.md](UPGRADING.md#130).

## [1.2.0] - 2026-09-27

### Added

- Visual side-by-side HTML/CSS (and classic JSON) panels on revision diff (`DocumentDiff` panels + admin UI).
- Template JSON **export/import** for sharing templates across projects (`PageTemplateService`, admin `/templates/export`, `/templates/import`).
- GrapesJS **block packs** (`GrapesBlockPackInterface`, `GrapesBlockPackRegistry`, canvas `blockPacks`) — analogous to classic widget packs; see [WIDGET_AUTHORS.md](WIDGET_AUTHORS.md#grapesjs-block-packs).
- Demo: `DemoGrapesBlockPack`, composite route `/multi-render` (collector shows ≥3 renders), labeled demo revisions for Versions/Diff UI.
- Web Profiler toolbar/menu: layout SVG icon instead of the `PBK` text label.

### Changed

- Spec Kit follow-ups marked shipped ([SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md#follow-ups-optional)).
- Demo use-case matrix documents composite (non-seeded) routes such as `multi-render`.

### Notes

- Backward compatible for hosts on `^1.1`. **No** Doctrine schema changes. Optional: register Grapes block packs; use template export/import for cross-project sharing. See [UPGRADING.md](UPGRADING.md#120).

## [1.1.1] - 2026-09-27

### Changed

- Spec Kit: formal closure of Phase 2–4 documentation — `specs/002-phase2-grapesjs`, `specs/003-phase3-revisions-templates`, `specs/004-phase4-external-widgets`, refreshed canonical `code-inventory.md`.
- Index updates in [SPEC-KIT.md](SPEC-KIT.md), [SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md), and [WIDGET_AUTHORS.md](WIDGET_AUTHORS.md).

### Notes

- Documentation-only release; **no runtime or schema changes**. Hosts on `^1.1` need no upgrade steps. See [UPGRADING.md](UPGRADING.md#111).

## [1.1.0] - 2026-09-27

### Added

- **Web Profiler DataCollector** (`debug.collector`, REQ-DEBUG-001): toolbar panel with renders, public outcomes, admin actions, Twig/timing diagnostics (dev only, FrankenPHP-safe reset).
- **Draft preview** on `/p/{pageKey}` for users who pass `PageBuilderKitAccessCheckerInterface` (banner); anonymous visitors still get 404 for drafts.
- **Revision diff** UI/API (`…/revisions/{id}/diff`) via `DocumentDiff` / `PageRevisionService::diff()`.
- **Duplicate page**, JSON **export/import** (`DocumentImportExportService`, `formatVersion: 1`).
- **Page templates** library (`BuilderPageTemplate`, admin `/templates`).
- **Widget packs** (`WidgetPackInterface`, `WidgetPackRegistry`) + [WIDGET_AUTHORS.md](WIDGET_AUTHORS.md).
- Admin SEO / create forms: Bootstrap 5 form theme + card sections for clearer layout.
- **REQ-DEMO-013:** Playwright e2e; demo screenshots capture full viewport context including the Symfony Web Profiler toolbar (`docs/images/demo/overview.png`, `interaction.png`).

### Changed

- **Doctrine ORM SortDirection:** replace string `'ASC'`/`'DESC'` in `#[ORM\OrderBy]` and QueryBuilder ordering with `SortDirection` instances; require `doctrine/orm` `^3.7`.
- Spec Kit roadmap aligned with shipped Phase 3/4 and DX collector ([SPEC-DRIVEN-DEVELOPMENT.md](SPEC-DRIVEN-DEVELOPMENT.md)).

### Notes

- Hosts upgrading from 1.0.0 need a Doctrine schema update for `pb_page_template`. See [UPGRADING.md](UPGRADING.md#110).

## [1.0.0] - 2026-09-27

First public release of **Page Builder Kit Bundle**.

### Added

- GrapesJS admin canvas (CDN/ESM) with preset-webpage and official plugins (forms, navbar, countdown, export, tabs, custom-code, touch, postcss, tooltip, style-bg, typed, tui-image-editor).
- Document schema **v2** (`engine: grapesjs`, `html` / `css` / `grapes` / `localeContent`) plus legacy classic schema **v1** (sections → columns → widgets).
- Classic **Sections editor** for per-locale widget props on a shared section tree.
- Widget types (classic): `heading`, `text`, `html`, `image`, `button`, `spacer`, nesting via `container`.
- `DocumentService`, CSRF-protected document JSON API, **publish** / **unpublish** (draft), public `/p/{pageKey}`.
- Configurable admin URL prefix: `web_ui.path_prefix` (default `/admin/page-builder`).
- Optional `doctrine.table_prefix` for shared databases.
- Optional **page revisions** (`revisions.*`): snapshots on save/publish, Versions admin UI, restore + JSON API.
- Public **edit pencil** when `PageBuilderKitAccessCheckerInterface` allows (`nowo_page_builder_can_edit()`).
- Sandboxed **Twig in Grapes HTML** (`{{ }}`, `{% if %}`, `{% for %}`, `{% set %}`) + host `GrapesTwigContextProviderInterface`.
- Page-level **SEO / Open Graph / robots** + admin SEO screen; GrapesJS **a11y** helpers.
- GrapesJS Asset Manager **uploads** (`grapesjs.assets_upload`: local or AWS S3).
- Twig helpers: `nowo_page_builder_render()`, layout/CSS framework, revisions-enabled flag.
- Security: access roles / custom checker / allow-unauthenticated (demo), HTML sanitize strategies.
- Symfony 8 FrankenPHP demo (port **8137**) with use-case matrix (`/showcase`).
- Docs: INSTALLATION, CONFIGURATION, USAGE (incl. i18n routing patterns), ARCHITECTURE (Mermaid), SECURITY, SPEC Kit baseline.

### Notes

- Classic Stimulus/SortableJS canvas client is not shipped; schema v1 remains readable/renderable and editable via Sections.
- Host apps own pretty multilingual URLs; `/p/{pageKey}` is a convenience renderer (see USAGE).
