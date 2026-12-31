# Configuration

All options live under the root key `nowo_page_builder_kit`.

## Table of contents

- [Full YAML tree](#full-yaml-tree)
- [Top-level options](#top-level-options)
- [Environment variables](#environment-variables)
- [revisions](#revisions)
- [debug](#debug)
- [security](#security)
- [web_ui](#web_ui)
- [doctrine](#doctrine)
- [conflict_response](#conflict_response)
- [html.sanitize](#htmlsanitize)
- [grapesjs](#grapesjs)
  - [Official plugins (loaded via esm.sh)](#official-plugins-loaded-via-esmsh)
  - [Twig variables in GrapesJS HTML](#twig-variables-in-grapesjs-html)
  - [Embedding the editor (2.2)](#embedding-the-editor-22)
  - [Host-bundled canvas (2.2)](#host-bundled-canvas-22)
- [public](#public)
- [SEO & Open Graph](#seo--open-graph)
- [Accessibility helpers](#accessibility-helpers)
  - [Asset uploads](#asset-uploads)
- [Twig integration](#twig-integration)
- [Examples](#examples)

## Full YAML tree

```yaml
nowo_page_builder_kit:
    default_locale: es
    locales: [es, en]
    security:
        access_roles: [ROLE_EDITOR]
        layout_roles: [ROLE_EDITOR]
        content_roles: [ROLE_EDITOR]
        publish_roles: [ROLE_EDITOR]
        templates_roles: [ROLE_EDITOR]
        access_checker: null
        allow_unauthenticated: false
    web_ui:
        path_prefix: /admin/page-builder
        layout_template: null          # null = nowo_ui_kit.layouts.admin (REQ-UI-003)
        templates: {}                  # per-page overrides, e.g. { index: 'admin/pbk/index.html.twig' }
        deep_links: false              # 2.2: honour ?embed=1, ?return=<path>, ?section=<prefix>
        embed_layout_template: null    # 2.2: layout of the embed mode (null: layout_template)
        canvas_assets_template: null   # 2.2: required with grapesjs.loader: host
        content_panels: sections       # 2.2: sections | tabs (Values | Schema)
        list_key_link: false           # 2.2: page key links to its main editor
    public:                            # 2.2: public page /p/{pageKey} and inline field modal
        include_canvas_styles: false
        grapes_page_title: true
        html_attributes: {}            # e.g. { data-theme: light }
        field_modal:
            locale_tabs: false
    seo:
        site_name: ''
        default_og_image: ''
        canonical_base_url: ''
        default_robots: 'index,follow'
    doctrine:
        table_prefix: ''
        entity_manager: null    # 1.14: a dedicated manager (DDD option); null: the private manager on the default one (2.0)
        transaction: bundle     # 1.14: bundle | host (host: the bundle never flushes, DDD hosts)
        mapping_type: attribute # 1.16: attribute | xml (the shipped XML mapping, same tables and columns)
        # private_entity_manager: deprecated since 2.0, no effect (false fails the build); removed in 3.0
    conflict_response:          # 1.17: lock conflicts on the bundle's routes (see CONCURRENCY.md)
        status: null            # 409 (default) | 503; null follows nowo-tech/transaction-doctrine
        retry_after: null       # seconds for CONFLICT_001; null follows transaction-doctrine, else 1
        commit_tracking: bundle # bundle | off
    html:
        sanitize:
            strategy: allowlist # none | strip | allowlist | service
            service: null
    revisions:
        enabled: false
        max_per_page: 50
        on_save: true
        on_publish: true
    debug:
        collector: true   # Web Profiler panel; only when kernel.debug is true
    grapesjs:
        enabled: true
        cdn_version: '0.22.9'
        module_base_url: 'https://esm.sh'   # ESM mirror of GrapesJS + plugins (https:// URL or root-relative path)
        height: 'calc(100vh - 220px)'
        allow_scripts: false
        allow_custom_code: true
        compound_examples: true
        a11y_helpers: true
        show_devices: true
        notice_on_unload: false
        asset_embed_as_base64: true
        assets_upload:
            enabled: false
            storage: local   # local | s3 | service
            max_bytes: 5242880
            local:
                directory: '%kernel.project_dir%/public/uploads/page-builder'
                public_prefix: /uploads/page-builder
            s3:
                helper_service: core_aws_s3.service.helper
                folder: page-builder
                private: false
                public_base_url: ''
        canvas_styles: []   # CSS URLs of the canvas iframe; empty → none
        canvas_styles_provider: null  # 2.2: service id (CanvasStylesProviderInterface), appended at run time
        locale_layout: per_locale     # 2.2: per_locale | shared
        loader: kit                   # 2.2: kit | host
        block_tokens: false           # 2.2: --pbk-block-* tokens size the block tiles
        embed_height: '100%'          # 2.2: editor height in embed mode
        assets: []          # empty → stock picsum/pravatar placeholders
        plugins:
            preset_webpage: true
            blocks_basic: true
            forms: true
            navbar: true
            countdown: true
            export: true
            tabs: true
            custom_code: true
            touch: true
            parser_postcss: true
            tooltip: true
            style_bg: true
            typed: true
            tui_image_editor: true
```

PHP default and Flex recipe use `html.sanitize.strategy: allowlist`. Set `none` only when every editor is fully trusted. Keep `grapesjs.allow_scripts: false` unless editors are fully trusted (XSS risk).

## Top-level options

| Key | Type | Default | Description |
| --- | --- | --- | --- |
| `default_locale` | string | `es` | Default locale for fallback and `BuilderLocales`. |
| `locales` | list<string> | `[es, en]` | Locales persisted for widget props and admin UI. |
| `security` | map | see YAML | Access control for admin routes. |
| `web_ui` | map | see YAML | Admin URL prefix, layout and per-page template overrides (UiKit page contract). |
| `seo` | map | see YAML | Defaults for page-level meta / Open Graph / robots. |
| `doctrine` | map | see YAML | Table prefixing and connection name for host alignment. |
| `html` | map | see YAML | Rich-text sanitization for widgets that store HTML. |
| `revisions` | map | see YAML | Optional document version history (`BuilderPageRevision`). |
| `debug` | map | see YAML | Web Profiler DataCollector (dev only). |
| `grapesjs` | map | see YAML | GrapesJS canvas engine options. |

## Environment variables

The switches and numbers of `grapesjs`, `revisions`, `web_ui` and `public` accept `%env(bool:NAME)%` or `%env(int:NAME)%` and
follow the variable at run time. The range of a number is not checked for a variable: `revisions.max_per_page` below 1 keeps
every revision, and `assets_upload.max_bytes` of 0 or less refuses every file. With a variable in
`grapesjs.assets_upload.enabled` the storage is registered whatever its value, so its options must be valid.

`grapesjs.assets_upload.s3.private` as a variable is `false` (new files are publicly readable) when the text is empty or is not a
boolean.

`security.allow_unauthenticated` needs a literal value (see [security](#security)). `debug.collector` is read while the container
is built: a variable there counts as `true` when `kernel.debug` is on.

## revisions

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `false` | Master switch for version snapshots and the admin Versions UI. |
| `max_per_page` | `50` | Oldest revisions are pruned when exceeded. |
| `on_save` | `true` | Snapshot the previous live document before each admin save. |
| `on_publish` | `true` | Snapshot the live document when publishing (labeled `Published …`). |

Admin: `/admin/page-builder/pages/{pageKey}/revisions` · JSON: `…/revisions.json` · Diff: `…/revisions/{id}/diff`. Twig: `nowo_page_builder_revisions_enabled()`.

## debug

| Key | Default | Description |
| --- | --- | --- |
| `collector` | `true` | When `kernel.debug` is also true, registers the **Page Builder Kit** Web Debug Toolbar panel (`nowo_page_builder_kit`). Shows renders (engine, Twig apply/error, context key names, timings), public `/p/{pageKey}` outcomes, and admin actions. Disabled automatically in production. Set `false` to opt out in `dev`. |

No HTML/CSS document dumps are collected (size / PII). FrankenPHP-safe via `kernel.reset` on the request-scoped trace.

## security

| Key | Default | Description |
| --- | --- | --- |
| `access_roles` | `[ROLE_EDITOR]` | Shortcut: any matching role grants **every** capability (`canLayout` / `canContent` / …). Empty list → grants nothing. |
| `layout_roles` | `[ROLE_EDITOR]` | Canvas, structure, revisions, field schema. Empty list → grants nothing (only `access_roles` holders get layout). |
| `content_roles` | `[ROLE_EDITOR]` | Content forms + SEO. Layout editors also pass. Empty list → grants nothing beyond `access_roles` / `layout_roles`. |
| `publish_roles` | `[ROLE_EDITOR]` | Publish / unpublish. Layout editors also pass. Empty list → grants nothing beyond `access_roles` / `layout_roles`. |
| `templates_roles` | `[ROLE_EDITOR]` | Templates admin. Layout editors also pass. Empty list → grants nothing beyond `access_roles` / `layout_roles`. |
| `access_checker` | `null` | Optional service id implementing `PageBuilderKitAccessCheckerInterface` (**custom guard**). |
| `allow_unauthenticated` | `false` | When `true`, registers allow-all checker + guard. Demos only. Configuration file only, literal `true` or `false`, or a `%parameter%` that holds one: it chooses the access checker while the container is built, so `%env(bool:NAME)%` is refused, also when `access_checker` is set. Use `when@dev` or `config/packages/dev/` to set it per environment. |

**Empty lists deny (fail closed).** An empty role list never means "everyone": it grants nothing, and when `access_roles` and every `*_roles` list are empty (with no `access_checker` and `allow_unauthenticated: false`) the container refuses to compile with a `LogicException`. Up to 1.9.1 an empty `*_roles` list granted that capability to every user reaching the admin.

Access is **roles by default** or a **custom guard** via `access_checker` (same pattern as BlogKit / MarketingKit / RoutingKit). Controllers can inject `PageBuilderKitAccessGuard` (`assertLayout()`, …). The admin subscriber maps routes to `canLayout()` / `canContent()` / `canPublish()` / `canTemplates()`.

Example — content editors without canvas:

```yaml
nowo_page_builder_kit:
    security:
        access_roles: []          # empty = no shortcut role (grants nothing by itself)
        layout_roles: [ROLE_PBK_LAYOUT]
        content_roles: [ROLE_PBK_CONTENT]
        publish_roles: [ROLE_PBK_LAYOUT]
        templates_roles: [ROLE_PBK_LAYOUT]
```

Custom guard:

```yaml
nowo_page_builder_kit:
    security:
        access_checker: App\Security\PageBuilderAccessChecker
```

Twig: `nowo_page_builder_can('content')`, `nowo_page_builder_can_edit()`.

## web_ui

| Key | Default | Description |
| --- | --- | --- |
| `path_prefix` | `/admin/page-builder` | URL prefix for **all admin** routes (list, canvas, sections, SEO, versions, document API, asset upload). Must start with `/` and must **not** end with `/`. Public `/p/{pageKey}` is unchanged. |
| `layout_template` | `null` | Layout the admin pages extend (REQ-UI-003). `null` = UiKit `nowo_ui_kit.layouts.admin` (set it once for every Nowo bundle). The layout must render the UiKit canonical blocks: since 2.0 a 1.x layout that renders only `{% block admin %}` fails the admin pages with a `LogicException` naming the fix (the 1.x bridge was removed). The 1.x default value `@NowoPageBuilderKitBundle/admin/layout.html.twig` (that template was removed in 2.0) is normalised to `null`. |
| `templates` | `{}` | Per-page template overrides, page id ⇒ template. Ids: `index`, `canvas`, `content`, `seo`, `sections`, `revisions`, `revision_diff`, `templates` (others fail the compilation). Use a thin `{% extends '@!NowoPageBuilderKitBundle/admin/pages/<page>.html.twig' %}` that overrides one data block — see [TEMPLATES](TEMPLATES.md). |

| `deep_links` | `false` | 2.2. `true`: the canvas, content and SEO pages honour `?embed=1` (embed mode), `?return=<path>` (a **Back** action) and `?section=<prefix>` (canvas focus + content filter); the options survive the canvas ↔ content ↔ SEO links and the redirects after a save. `false`: the parameters are ignored (2.1 behaviour). See [Embedding the editor](#embedding-the-editor-22). |
| `embed_layout_template` | `null` | 2.2. Layout of the admin pages in embed mode (it must render the UiKit canonical blocks). `null`: `layout_template`. In embed mode the page root also carries `data-pbk-embed="1"`, so a host can restyle its normal shell with `body:has([data-pbk-embed])`. |
| `canvas_assets_template` | `null` | 2.2. Template with the blocks `stylesheets` and `scripts`, printed by the canvas page instead of the kit editor assets when `grapesjs.loader` is `host`. Required (non-empty) with `loader: host`, ignored otherwise. |
| `content_panels` | `sections` | 2.2. `sections`: schema and values stacked (2.1). `tabs`: a UiKit tab row **Values \| Schema** (`?panel=values\|schema`, Values first and default; a tab the user cannot use is hidden) and value cards with a required mark and a **Details** disclosure (type, key, `[[fields.key]]` token). UiKit theme slots only. |
| `list_key_link` | `false` | 2.2. `true`: the page key in the list links to its main editor — the canvas for GrapesJS pages when the user has the layout capability, else the content page. |

`web_ui.css_framework` (deprecated since 1.12) was **removed in 2.0**: a leftover key fails the build. The admin pages
take the CSS stack from `nowo_ui_kit.css_framework` (theme slots); the GrapesJS canvas iframe takes its stylesheets from
`grapesjs.canvas_styles` (empty: no extra stylesheet, as with the 1.x default `tailwind`).

**Host integration (UiKit page contract).** The admin pages are UiKit scaffolds (see [TEMPLATES](TEMPLATES.md)), so the
host configures the shell and the look once in UiKit, not here:

```yaml
nowo_ui_kit:
    css_framework: bootstrap5          # or tailwind | foundation | tabler | custom | none
    layouts:
        admin: 'layouts/admin.html.twig'   # your admin layout, or a bridge using @NowoUiKit/layout/_bridge.html.twig
    theme:
        bundles:
            NowoPageBuilderKitBundle: { classes: { table: 'table table-sm' } }   # optional per-bundle exception
```

CSS stack per host (no bundle template is copied; markup switches through the UiKit theme slots):

```yaml
# Bootstrap 5 host (Tabler: tabler)
nowo_ui_kit: { css_framework: bootstrap5, icon_set: bootstrap-icons }
```

```yaml
# Tailwind host: map the slots you want to restyle
nowo_ui_kit:
    css_framework: tailwind
    icon_set: svg_inline
    theme: { classes: { btn_primary: 'rounded bg-indigo-600 px-3 py-1.5 text-white', table: 'min-w-full text-sm' } }
```

```yaml
# Foundation host
nowo_ui_kit: { css_framework: foundation, icon_set: none }
```

```yaml
# Own design system: semantic nowo-ui-* classes + tokens only
nowo_ui_kit:
    css_framework: custom
    row_actions_display: text
    theme: { tokens: { primary: 'var(--brand)', radius: '0.5rem' } }
```

- **Row actions** (edit, content, SEO, export, duplicate, versions; diff / restore; export / create page / delete;
  remove field) follow `nowo_ui_kit.row_actions_display` (`icon`, `text`, `icon_text`) through the UiKit `action`
  partial.
- **Dialogs**: duplicate, restore, create-from-template, delete and remove use the UiKit confirm `<dialog>`; the media
  library of the content page is the UiKit `dialog` partial. Both need the UiKit `scripts` partial in the layout (the
  UiKit document layout and `@NowoUiKit/layout/_bridge.html.twig` include it).
- **Form themes**: the admin forms are FormKit Types themed by the FormKit profile
  `nowo_form_kit.profiles.page_builder_kit`, which the bundle prepends unless the host defines that key itself
  (REQ-TWIG-005 rule 11, the "Form theme" row of the UiKit page contract). The seeded profile is theme-neutral:
  translation domain `NowoPageBuilderKitBundle`, `nowo-ui-input` on fields (none on checkboxes / hidden inputs), no
  convention help / placeholder keys (`auto_help` / `auto_placeholder` off; labels and help are explicit on the types).
  The bundle pages set no `form_themes`; the widget markup comes from the host form theme (`twig.form_themes`, e.g. the
  UiKit theme, `bootstrap_5_layout.html.twig`, a Tailwind or Foundation theme). To change the field classes, define
  the whole profile in the host:

```yaml
# config/packages/nowo_form_kit.yaml
nowo_form_kit:
    profiles:
        page_builder_kit:
            alias: page_builder_kit
            translation_domain: NowoPageBuilderKitBundle
            auto_placeholder: false
            auto_help: false
            defaults:
                attr: { class: 'form-control' }
                row_attr: { class: 'mb-3' }
            field_types:
                checkbox: { attr: { class: '' } }
                hidden: { attr: { class: '' } }
```

Example — mount admin under `/cms`:

```yaml
nowo_page_builder_kit:
    web_ui:
        path_prefix: /cms
```

Then list is `/cms/pages`, canvas `/cms/pages/{pageKey}/canvas`, upload `/cms/assets/upload`. Prefer this over adding a second `prefix:` on the Symfony route import (which would stack). Firewall the same path in `security.access_control`.

## doctrine

| Key | Default | Description |
| --- | --- | --- |
| `table_prefix` | `''` | Prefix applied to bundle entity tables (`pb_page`, `pb_document`, …) through `TablePrefixListener`. Use when several apps/tenants share one database. |
| `entity_manager` | `null` | **1.14** (the DDD option). Doctrine entity manager that maps the bundle entities. `null` (or the name of your default manager): with `transaction: bundle` the bundle reads and writes through its **private entity manager** (2.0), created on the connection, mapping and event manager of your default entity manager (same tables, nothing else to configure): a page builder write never flushes your pending changes, a failed one closes only the private manager, and the private manager is dropped at the end of each request / message / command. An entity of yours that points at a bundle entity takes it from your manager with `getReference()`. A dedicated manager: the entities are mapped on that manager **only** (also removed from an `auto_mapping: true` default, and kept off a default metadata driver such as DoctrineBundle 3.4 `auto_discover_entities`), every bundle read and write uses it, the bundle recovers it when a failed write closed it and clears it at the end of each request / message / command. The build fails when the manager does not exist or does not map the entities. |
| `private_entity_manager` | `null` | **Deprecated since 2.0, removed in 3.0.** 1.19's opt-in to the private manager, which 2.0 always uses. `true`: accepted, no effect (a deprecation notice; still refused with `entity_manager` or `transaction: host`). `false`: refused (the build fails: the 1.x mode that flushed your default manager was removed). See UPGRADING "To 2.0.0". |
| `transaction` | `bundle` | **1.14.** `bundle`: the bundle flushes its writes on its entity manager. `host`: the bundle never flushes when the host calls its services (its own admin UI still does); the host's use case owns the transaction and the write events are dispatched after the host commit (see USAGE "Standard Symfony and DDD / hexagonal hosts"). |
| `mapping_type` | `attribute` | **1.16.** Mapping driver of the six bundle entities, registered on `entity_manager` (or the default manager): `attribute` (unchanged) or `xml` (`src/Resources/config/doctrine-xml/*.orm.xml`, the same tables, columns, indexes and constraints) for managers that load XML mapping only. |

Example — tables become `tenant_a_pb_page`, etc.:

```yaml
nowo_page_builder_kit:
    doctrine:
        table_prefix: 'tenant_a_'
```

After changing `table_prefix`, generate a new migration (or `doctrine:schema:update` in dev). Existing data is **not** renamed automatically.

## conflict_response

**1.17 (REQ-RUNTIME-003).** Answer of a lock conflict (deadlock, lock wait timeout, serialization failure) on the
bundle's routes. See [CONCURRENCY.md](CONCURRENCY.md) for the codes and the JSON shape.

| Key | Default | Description |
| --- | --- | --- |
| `status` | `null` | `409` or `503`. `null` (with `retry_after` also null): follow `nowo_transaction_doctrine.conflict_response` when nowo-tech/transaction-doctrine's Symfony bundle is registered, else 409. |
| `retry_after` | `null` | Seconds of the `Retry-After` header of a `CONFLICT_001` answer (`CONFLICT_002` never carries it). `null`: follow transaction-doctrine, else 1. |
| `commit_tracking` | `bundle` | `bundle`: transaction-doctrine's commit-tracking DBAL middleware on the connection of the bundle entities tells `CONFLICT_002` from `CONFLICT_001`. On doctrine/dbal 3 a wrapped `Connection::commit()` returns `null` instead of `true` (the after-commit middleware wraps it too). `off`: no middleware; `CONFLICT_002` then relies on transaction-doctrine's request mark only. |

## html.sanitize

| Key | Default | Description |
| --- | --- | --- |
| `strategy` | `allowlist` | `allowlist` (default), `strip`, `service`, or `none` (trusted editors only) |
| `service` | `null` | Host service implementing `PageBuilderHtmlSanitizerInterface` when `strategy: service` |

Sanitization runs when `DocumentService` saves widget props and when widgets sanitize merged props for public render.

## grapesjs

| Key | Default | Description |
| --- | --- | --- |
| `enabled` | `true` | Feature flag for the GrapesJS canvas. |
| `cdn_version` | `0.22.9` | GrapesJS core version imported from `module_base_url` (`<base>/grapesjs@<cdn_version>`). The editor CSS is the vendored 0.22.9 copy: keep both in sync. |
| `module_base_url` | `https://esm.sh` | ESM base the canvas imports GrapesJS and the enabled plugins from (`<base>/<package>@<version>`). Set it to your own mirror (an `https://` URL or a root-relative path) to remove the esm.sh dependency and keep third-party hosts out of `script-src` — see [SECURITY](SECURITY.md#content-security-policy-nonce). Other schemes, protocol-relative URLs and backslashes are rejected. |
| `height` | `calc(100vh - 220px)` | Editor container height. |
| `allow_scripts` | `false` | Persist/render `<script>` blocks. **XSS risk**. |
| `allow_custom_code` | `true` | Enable Custom HTML + `grapesjs-custom-code` plugin. |
| `compound_examples` | `true` | Built-in PBK compound DomComponents (Hero, CTA, …). |
| `a11y_helpers` | `true` | A11y traits (`aria-*`, `role`, `alt`) + landmark / skip-link blocks. |
| `show_devices` | `true` | Desktop / Tablet / Mobile device manager. |
| `notice_on_unload` | `false` | Browser “unsaved changes” prompt. |
| `asset_embed_as_base64` | `true` | Embed dropped files as base64 when upload is disabled. Forced `false` when `assets_upload.enabled`. |
| `assets_upload` | map | See [Asset uploads](#asset-uploads). |
| `canvas_styles` | `[]` | CSS URLs injected into the canvas iframe (what the edited page looks like). Empty → no extra stylesheet (as with `tailwind`, the 1.x default of the `web_ui.css_framework` key removed in 2.0); list your front-end stylesheets here. The editor's own styles are local assets (`css/grapes.min.css`, `css/grapick.min.css`); the GrapesJS scripts are loaded at run time from `module_base_url` at `cdn_version`. |
| `canvas_styles_provider` | `null` | 2.2. Id of a service implementing `Nowo\PageBuilderKitBundle\Grapes\CanvasStylesProviderInterface` (`styles(): list<string>`). Its URLs are appended after `canvas_styles` (duplicates skipped) on every render — for hashed Vite / AssetMapper builds. A wrong id or a class that does not implement the interface fails the container build. |
| `locale_layout` | `per_locale` | 2.2. `per_locale`: one canvas HTML per locale (locale tabs, `localeContent`). `shared`: one HTML and CSS for every locale — no locale tabs (a notice links to **Content**), a save never writes `localeContent` (the server also drops it) and the public page ignores a stored per-locale fork. Translate the copy with content fields. |
| `loader` | `kit` | 2.2. `kit`: the canvas page prints `css/grapes.min.css`, `css/grapick.min.css` and `js/page-builder-canvas.js`. `host`: it prints the blocks of `web_ui.canvas_assets_template` instead (`page-builder.css` is always printed); the host bundle imports the canvas module — see [Host-bundled canvas](#host-bundled-canvas-22). |
| `block_tokens` | `false` | 2.2. `true`: the block tiles are sized by the CSS custom properties `--pbk-block-min-height` (`3.25rem`), `--pbk-block-icon-size` (`1.5rem`) and `--pbk-block-media-height` (`2rem`), scoped to `.pbk-canvas--block-tokens`; override them on `:root` or `.pbk-canvas`. `false`: GrapesJS sizes. |
| `embed_height` | `100%` | 2.2. Editor height in embed mode (instead of `height`). |
| `assets` | `[]` | Initial Asset Manager entries (`type`, `src`, `name`, `width`, `height`). Empty → stock demo images. |
| `plugins.*` | mostly `true` | Toggle official plugins (see below). |

### Official plugins (loaded via esm.sh)

| Flag | Package | Adds |
| --- | --- | --- |
| `preset_webpage` | `grapesjs-preset-webpage` | Full webpage UI (panels, import HTML modal, blocks layout) |
| `blocks_basic` | `grapesjs-blocks-basic` | Column / flex grid blocks |
| `forms` | `grapesjs-plugin-forms` | Form inputs, select, checkbox, … |
| `navbar` | `grapesjs-navbar` | Navbar component |
| `countdown` | `grapesjs-component-countdown` | Countdown component |
| `export` | `grapesjs-plugin-export` | Export template |
| `tabs` | `grapesjs-tabs` | Tabs component |
| `custom_code` | `grapesjs-custom-code` | Custom code block |
| `touch` | `grapesjs-touch` | Touch support |
| `parser_postcss` | `grapesjs-parser-postcss` | Better CSS parsing |
| `tooltip` | `grapesjs-tooltip` | Tooltip component |
| `style_bg` | `grapesjs-style-bg` | Background / gradient style sector (Grapick) |
| `typed` | `grapesjs-typed` | Typed.js text animation block |
| `tui_image_editor` | `grapesjs-tui-image-editor` | TOAST UI image editor on assets |

Also available from GrapesJS core (always on): Block / Style / Layer / Trait / Selector managers, devices, Asset Manager, built-in RTE, undo/redo commands.

### Twig variables in GrapesJS HTML

| Key | Default | Description |
| --- | --- | --- |
| `twig.enabled` | `true` | Evaluate `{{ … }}` / `{% … %}` inside saved Grapes HTML on public render. |
| `twig.strict_variables` | `false` | Missing variables throw when `true`. |
| `twig.canvas_helpers` | `true` | Block Manager category **Twig** with insert helpers. |

Built-in context: `title`, `slug`, `pageKey`, `locale`, `status`, `page.*`, `seo.*`.

Host extras — implement `GrapesTwigPageContextProviderInterface` (auto-tagged; 1.15, entity-free; since 2.0 the only
port: the entity-based `GrapesTwigContextProviderInterface` was removed, and a tagged service without this interface
fails the build):

```php
final class AppGrapesTwigContextProvider implements GrapesTwigPageContextProviderInterface
{
    public function getPageContext(PageContext $page, string $locale): array
    {
        return ['productName' => 'Acme'];
    }
}
```

### Embedding the editor (2.2)

With `web_ui.deep_links: true` a host can open the canvas, content or SEO page of one page inside its own screen
(an iframe or a dialog) and come back:

| Query | Effect |
| --- | --- |
| `?embed=1` | Embed mode: the layout is `web_ui.embed_layout_template` (when set), the editor height `grapesjs.embed_height`; SEO, revisions, preview and the back-to-list link are hidden (the canvas keeps a **Content** link). The page root carries `data-pbk-embed="1"`. |
| `?return=/admin/site/home` | A **Back** action to that path. Only an internal path is accepted: one leading `/`, printable ASCII, no `//`, no backslash, no scheme, no whitespace or control character, at most 2048 bytes; anything else is ignored (never an open redirect). |
| `?section=hero` | Canvas: the editor selects and scrolls to `[data-pbk-section="hero"]` (`data-pbk-focus-section`), the header names the section; the whole page is still saved. Content: only the fields `hero` / `hero_*` (values only, no schema). Same rule as `ContentSectionFilter` (`[a-z0-9_]+`). |

The three options travel together through the canvas ↔ content links, the locale tabs and the redirects after a save.

### Host-bundled canvas (2.2)

`grapesjs.loader: host` lets the host bundle GrapesJS and its plugins with its own bundler. The kit ships its canvas
as an ES module at a **stable, versioned path**:

```
public/bundles/nowopagebuilderkit/js/canvas/v1/page-builder-canvas.module.js   (+ .d.ts)
```

The `v1` path keeps its exports (`bootCanvas`, `loadGrapesStack`, `focusSection`, `reportBootError`) for every 2.x
release; a breaking change ships under `v2`. The module does not boot itself:

```ts
import grapesjs from 'grapesjs';
import presetWebpage from 'grapesjs-preset-webpage';
import { bootCanvas } from '../../public/bundles/nowopagebuilderkit/js/canvas/v1/page-builder-canvas.module.js';

bootCanvas({ loadStack: async () => ({ grapesjs, plugins: [presetWebpage], pluginsOpts: {} }) });
```

```twig
{# templates/admin/page_builder_canvas_assets.html.twig (web_ui.canvas_assets_template) #}
{% block stylesheets %}{{ vite_entry_link_tags('page-builder-canvas') }}{% endblock %}
{% block scripts %}{{ vite_entry_script_tags('page-builder-canvas') }}{% endblock %}
```

## public

2.2. Options of the public page `/p/{pageKey}` and of the inline field modal. Every default renders the 2.1 output.

| Key | Default | Description |
| --- | --- | --- |
| `include_canvas_styles` | `false` | `true`: the public page links the canvas stylesheets (`grapesjs.canvas_styles`, then `grapesjs.canvas_styles_provider`), so it looks like the canvas iframe. Only those explicit URLs: when `canvas_styles` is empty the canvas iframe falls back to the `css_framework` CDN stylesheet (jsdelivr, no SRI), and that fallback is **never** printed on the public page — list your own (self-hosted) stylesheet instead. |
| `grapes_page_title` | `true` | `false`: GrapesJS pages render without the kit header (`.pbk-page__header` / `<h1>`) and get the modifiers `pbk-public--grapes` (body) and `pbk-page--grapes` (article). Classic pages keep the header. |
| `html_attributes` | `{}` | Attributes of the public `<html>`, name ⇒ value. Names: `data-*`, `aria-*`, `class`, `dir`, `translate` (lowercase); `on*`, `style`, `lang` and anything else fail the build. Values: string / number (escaped), `true` or `""` (bare attribute), `false` / `null` (omitted). |
| `field_modal.locale_tabs` | `false` | `true`: the inline field modal (`nowo_page_builder_field`) shows one tab per configured locale (UiKit `tabs` partial); the active tab starts at the field locale. Each locale is loaded with `GET {save URL}` (content capability; this endpoint answers 404 while the option is false) and only the locales the user edited are saved through the existing `POST` field API (CSRF, `original` stale check, one request per locale: not atomic). |

`<html lang>` of the public page falls back to `default_locale` (was `en`) when the page tree carries no locale — a fix
(the kit controller always sets the request locale, so only a host that renders the template itself is affected).

## SEO & Open Graph

Page-level SEO lives on `BuilderPageTranslation` (not in the Grapes HTML body — the sanitizer strips `<meta>` / `<link>` from canvas HTML).

| Key | Default | Description |
| --- | --- | --- |
| `seo.site_name` | `''` | `og:site_name` fallback. |
| `seo.default_og_image` | `''` | `og:image` when translation has none. |
| `seo.canonical_base_url` | `''` | Builds `{base}/p/{slug}` when `canonicalUrl` is empty. |
| `seo.default_robots` | `index,follow` | `robots` meta fallback. |

Admin: `/admin/page-builder/pages/{pageKey}/seo`. Public template includes `@NowoPageBuilderKitBundle/public/_seo_meta.html.twig` via `page_tree.seo`.

## Accessibility helpers

With `grapesjs.a11y_helpers: true` (default), the canvas exposes category **A11y** (skip link, main/nav/aside/footer landmarks, decorative icon, figure+figcaption) and adds traits `aria-label`, `role`, `alt`, etc. on common component types.

### Asset uploads

| Key | Default | Description |
| --- | --- | --- |
| `assets_upload.enabled` | `false` | Enable `POST …/assets/upload` and `GET …/assets` (library) for GrapesJS + content admin. |
| `assets_upload.storage` | `local` | `local` \| `s3` \| `service`. |
| `assets_upload.service` | `null` | Custom storage id when `storage=service`: implements `PageBuilderAssetUploadStorageInterface` (1.15; since 2.0 the only port: a service without it fails the build). |
| `assets_upload.max_bytes` | `5242880` | Max upload size. |
| `assets_upload.allowed_mime` | jpeg/png/gif/webp | Allowlist checked against the **detected** (finfo) MIME type. The stored extension is always derived from that MIME type (`jpg`/`png`/`gif`/`webp`/`avif`/`svg`, otherwise `bin`); uploads whose file-name extension does not match (e.g. a GIF polyglot named `x.php`) are rejected. `image/svg+xml` is **not** in the default list: SVG served from your origin can run scripts (stored XSS). Add it only if uploads come from fully trusted users or are served from a separate origin / with a restrictive CSP. |
| `assets_upload.local.directory` | `%kernel.project_dir%/public/uploads/page-builder` | Disk path. |
| `assets_upload.local.public_prefix` | `/uploads/page-builder` | URL prefix returned as `src`. |
| `assets_upload.s3.helper_service` | `core_aws_s3.service.helper` | `AwsS3Helper` (or compatible) service id. |
| `assets_upload.s3.folder` | `page-builder` | Object key prefix. |
| `assets_upload.s3.private` | `false` | `false` → public-read ACL. |
| `assets_upload.s3.public_base_url` | `''` | Optional CDN/CloudFront base URL. |

Suggest: `core/aws-s3-bundle`. Custom backends implement `PageBuilderAssetUploadStorageInterface` (1.15).

Or pass ad-hoc Twig context:

```php
$pageRenderProvider->getRenderedTree('home', 'es', ['promo' => 'Summer']);
// Twig: {{ nowo_page_builder_render('home', app.request.locale, { promo: 'Summer' }) }}
```

Sandbox allows tags `if` / `for` / `set` only (no `include` / `embed` / `extends`). HTML is sanitized before and after Twig.

New pages use schema **v2** (`engine: grapesjs`). Legacy **v1** remains readable.

## Twig integration

The bundle registers Twig functions (not globals):

| Function | Meaning |
| --- | --- |
| `nowo_page_builder_render(pageKey, locale?)` | Rendered page tree for Twig |
| `nowo_page_builder_widget_types()` | Registered widget type metadata |

Host overrides under `templates/bundles/NowoPageBuilderKitBundle/` take precedence over bundle templates (`TwigPathsPass`).

## Examples

**Custom locales:**

```yaml
nowo_page_builder_kit:
    default_locale: en
    locales: [en, es, fr]
```

**Role-based editor access:**

```yaml
nowo_page_builder_kit:
    security:
        access_roles: [ROLE_EDITOR, ROLE_ADMIN]
        # optional split (BlogKit-style):
        # layout_roles: [ROLE_PBK_LAYOUT]
        # content_roles: [ROLE_PBK_CONTENT]
```

**Custom access checker (guard):**

```yaml
nowo_page_builder_kit:
    security:
        access_checker: App\Security\PageBuilderAccessChecker
```

`App\Security\PageBuilderAccessChecker` must implement `PageBuilderKitAccessCheckerInterface` (`canAccess`, `canLayout`, `canContent`, `canPublish`, `canTemplates`, `can`). Controllers may inject `PageBuilderKitAccessGuard`.

**Production HTML allowlist:**

```yaml
nowo_page_builder_kit:
    html:
        sanitize:
            strategy: allowlist
```

See also [USAGE.md](USAGE.md) and [SECURITY.md](SECURITY.md).
