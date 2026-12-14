<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\DependencyInjection;

use Nowo\PageBuilderKitBundle\Enum\HtmlSanitizeStrategy;
use Nowo\PageBuilderKitBundle\Html\HtmlAttributes;
use Nowo\PageBuilderKitBundle\Ui\PageBuilderKitPages;
use Nowo\TransactionDoctrine\Symfony\Conflict\ConflictResponsePolicy;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;

use function array_diff_key;
use function array_key_exists;
use function array_keys;
use function implode;
use function in_array;
use function is_string;
use function preg_match;
use function sprintf;
use function str_ends_with;
use function str_starts_with;
use function trim;

final class Configuration implements ConfigurationInterface
{
    public const string ALIAS = 'nowo_page_builder_kit';

    /**
     * @var list<string> CSS stacks the removed `web_ui.css_framework` accepted (1.x). Kept as a public constant; the
     *                   GrapesJS canvas default still uses one of them ({@see NowoPageBuilderKitExtension::CANVAS_CSS_FRAMEWORK}).
     */
    public const array CSS_FRAMEWORKS = [
        'bootstrap',
        'bootstrap4',
        'bootstrap5',
        'tabler',
        'tailwind',
        'foundation',
        'custom',
        'none',
    ];

    /**
     * `web_ui` keys removed in 2.0 => what replaces them. A leftover key fails the build with this text instead of
     * Symfony's generic "Unrecognized option".
     */
    public const array REMOVED_WEB_UI_KEYS = [
        'css_framework' => 'deprecated since 1.12; the admin pages use "nowo_ui_kit.css_framework", and the GrapesJS canvas iframe takes its stylesheets from "nowo_page_builder_kit.grapesjs.canvas_styles" (without it, none: the 1.x default "tailwind" added no canvas stylesheet)',
    ];

    /** `doctrine` keys removed in 2.0 => what replaces them. */
    public const array REMOVED_DOCTRINE_KEYS = [
        'connection' => 'deprecated and ignored since 1.8; remove it (to put the bundle tables on another connection, map the bundle entities on that entity manager in doctrine.orm.entity_managers and set doctrine.entity_manager)',
    ];

    /** Deprecation of `doctrine.private_entity_manager` (any value) since 2.0; the key is removed in 3.0 (rule Q4). */
    public const string PRIVATE_ENTITY_MANAGER_DEPRECATION = 'The "%node%" option at "%path%" has no effect since 2.0 (with transaction: bundle and no dedicated entity_manager, the private entity manager is the only mode): remove it. The key is removed in 3.0.';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::ALIAS);
        /** @var ArrayNodeDefinition $root */
        $root = $treeBuilder->getRootNode();

        $this->addConfigPart($root);
        $this->addConflictResponseToHtmlSections($root);
        $this->addRevisionsToDebugSections($root);
        $this->addGrapesjsSection($root);

        $root
            ->validate()
                ->ifTrue(static fn (array $v): bool => ($v['grapesjs']['loader'] ?? 'kit') === 'host' && trim((string) ($v['web_ui']['canvas_assets_template'] ?? '')) === '')
                ->thenInvalid('nowo_page_builder_kit.grapesjs.loader: host requires web_ui.canvas_assets_template (a template with the blocks "stylesheets" and "scripts" that load the host canvas bundle).')
            ->end();

        return $treeBuilder;
    }

    /**
     * Adds a part of the tree.
     */
    private function addConfigPart(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->scalarNode('default_locale')->defaultValue('es')->end()
                ->arrayNode('locales')
                    ->scalarPrototype()->end()
                    ->defaultValue(['es', 'en'])
                ->end()
                ->arrayNode('security')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('access_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_EDITOR'])
                            ->info('Shortcut: any listed role grants every page-builder capability (REQ-UI-002). Empty list → grants nothing.')
                        ->end()
                        ->arrayNode('layout_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_EDITOR'])
                            ->info('Canvas / structure / revisions. Empty list → grants nothing (only access_roles holders get layout). Every list empty → container compile error.')
                        ->end()
                        ->arrayNode('content_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_EDITOR'])
                            ->info('Content fields + SEO. Layout editors also pass. Empty list → grants nothing beyond access_roles / layout_roles.')
                        ->end()
                        ->arrayNode('publish_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_EDITOR'])
                            ->info('Publish / unpublish. Layout editors also pass. Empty list → grants nothing beyond access_roles / layout_roles.')
                        ->end()
                        ->arrayNode('templates_roles')
                            ->scalarPrototype()->end()
                            ->defaultValue(['ROLE_EDITOR'])
                            ->info('Templates admin. Layout editors also pass. Empty list → grants nothing beyond access_roles / layout_roles.')
                        ->end()
                        ->scalarNode('access_checker')
                            ->defaultNull()
                            ->info('Optional service id implementing PageBuilderKitAccessCheckerInterface (custom guard).')
                        ->end()
                        ->booleanNode('allow_unauthenticated')->defaultFalse()->end()
                    ->end()
                ->end()
                ->arrayNode('web_ui')
                    ->addDefaultsIfNotSet()
                    ->beforeNormalization()
                        ->ifArray()
                        ->then(static function (array $v): array {
                            $v = self::refuseRemovedKeys($v, self::REMOVED_WEB_UI_KEYS, 'web_ui');
                            // The 1.x default layout value (REQ-UI-003, removed in 2.0): null = nowo_ui_kit.layouts.admin.
                            if (($v['layout_template'] ?? null) === PageBuilderKitPages::LEGACY_DEFAULT_LAYOUT) {
                                $v['layout_template'] = null;
                            }

                            return $v;
                        })
                    ->end()
                    ->children()
                        ->scalarNode('path_prefix')
                            ->defaultValue('/admin/page-builder')
                            ->info('URL prefix for all admin UI and document API routes. Public /p/{pageKey} is unaffected. Host should firewall this path.')
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => !is_string($v)
                                    || $v === ''
                                    || !str_starts_with($v, '/')
                                    || str_ends_with($v, '/'))
                                ->thenInvalid('web_ui.path_prefix must be a non-empty path starting with "/" and without a trailing slash (e.g. /admin/page-builder).')
                            ->end()
                        ->end()
                        ->scalarNode('layout_template')
                            ->defaultNull()
                            ->info('Layout the admin pages extend (REQ-UI-003). Null (default) = nowo_ui_kit.layouts.admin. The layout must render the UiKit canonical blocks: since 2.0 a 1.x layout that renders only {% block admin %} fails at render (the 1.x bridge was removed).')
                        ->end()
                        ->arrayNode('templates')
                            ->info('Per-page template overrides (REQ-UI-003), page id => template. Ids: ' . implode(', ', array_keys(PageBuilderKitPages::TEMPLATES)) . '. Prefer a thin {% extends \'@!NowoPageBuilderKitBundle/...\' %} that overrides one data block.')
                            ->useAttributeAsKey('page')
                            ->scalarPrototype()->cannotBeEmpty()->end()
                            ->defaultValue([])
                            ->validate()
                                ->ifTrue(static fn (array $v): bool => array_diff_key($v, PageBuilderKitPages::TEMPLATES) !== [])
                                ->then(static function (array $v): array {
                                    throw new InvalidConfigurationException(sprintf('Unknown nowo_page_builder_kit.web_ui.templates page id(s) "%s"; allowed: %s.', implode('", "', array_keys(array_diff_key($v, PageBuilderKitPages::TEMPLATES))), implode(', ', array_keys(PageBuilderKitPages::TEMPLATES))));
                                })
                            ->end()
                        ->end()
                        ->booleanNode('deep_links')
                            ->defaultFalse()
                            ->info('2.2: true makes the canvas, content and SEO pages honour ?embed=1 (embed mode), ?return=<internal path> (a Back action, validated: same-origin path only) and ?section=<prefix> (canvas focus, content filter). false (default): the query parameters are ignored, as before.')
                        ->end()
                        ->scalarNode('embed_layout_template')
                            ->defaultNull()
                            ->info('2.2 (with deep_links): layout of the admin pages in embed mode (?embed=1), rendering the UiKit canonical blocks. Null: the normal layout. In embed mode the page root carries data-pbk-embed (style the host shell with body:has([data-pbk-embed])).')
                        ->end()
                        ->scalarNode('canvas_assets_template')
                            ->defaultNull()
                            ->info('2.2: template with the blocks "stylesheets" and "scripts" printed by the canvas page instead of the kit GrapesJS assets when grapesjs.loader is "host" (e.g. vite_entry_*_tags(\'page-builder-canvas\')). Required with loader: host.')
                        ->end()
                        ->enumNode('content_panels')
                            ->values(['sections', 'tabs'])
                            ->defaultValue('sections')
                            ->info('2.2: sections (default) = schema and values stacked on the content page. tabs = a UiKit tab row Values | Schema (?panel=values|schema, Values first; a tab the user cannot use is hidden) and value cards with the field type, key and [[fields.key]] token in a Details area and required marks.')
                        ->end()
                        ->booleanNode('list_key_link')
                            ->defaultFalse()
                            ->info('2.2: true links the page key of the list to its main editor: the canvas for GrapesJS pages when the user has the layout capability, else the content page.')
                        ->end()
                    ->end()
                ->end()
            ->end();

        $this->addPublicSection($rootNode);
    }

    /**
     * Adds the `public` section (2.2): options of the public page `/p/{pageKey}` and the inline field modal.
     */
    private function addPublicSection(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('public')
                    ->addDefaultsIfNotSet()
                    ->info('2.2: public page /p/{pageKey} and inline field modal. Every default keeps the 2.1 output.')
                    ->children()
                        ->booleanNode('include_canvas_styles')
                            ->defaultFalse()
                            ->info('true prints the canvas stylesheets (grapesjs.canvas_styles, then grapesjs.canvas_styles_provider) on the public page, so it matches the canvas iframe.')
                        ->end()
                        ->booleanNode('grapes_page_title')
                            ->defaultTrue()
                            ->info('false renders GrapesJS pages without the kit header (.pbk-page__header) and adds the modifiers pbk-public--grapes (body) and pbk-page--grapes (article). Classic pages keep the header.')
                        ->end()
                        ->arrayNode('html_attributes')
                            ->info('Attributes printed on <html> of the public page, name => value ("" or true: bare attribute, false / null: omitted). Names: data-*, aria-*, class, dir, translate. Values are escaped.')
                            ->useAttributeAsKey('name')
                            ->normalizeKeys(false)
                            ->variablePrototype()->end()
                            ->defaultValue([])
                            ->validate()
                                ->ifTrue(static fn (array $v): bool => HtmlAttributes::invalidNames($v) !== [])
                                ->then(static function (array $v): never {
                                    throw new InvalidConfigurationException(sprintf('Invalid nowo_page_builder_kit.public.html_attributes name(s) "%s"; allowed: data-*, aria-*, class, dir, translate (lowercase).', implode('", "', HtmlAttributes::invalidNames($v))));
                                })
                            ->end()
                            ->validate()
                                ->ifTrue(static fn (array $v): bool => HtmlAttributes::invalidValues($v) !== [])
                                ->then(static function (array $v): never {
                                    throw new InvalidConfigurationException(sprintf('nowo_page_builder_kit.public.html_attributes "%s" must be a string, a number, a boolean or null.', implode('", "', HtmlAttributes::invalidValues($v))));
                                })
                            ->end()
                        ->end()
                        ->arrayNode('field_modal')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->booleanNode('locale_tabs')
                                    ->defaultFalse()
                                    ->info('true renders one tab per configured locale in the inline field modal (UiKit tabs partial); each locale is loaded and saved through the field API. The active tab starts at the field locale.')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `conflict_response` to `html` settings.
     */
    private function addConflictResponseToHtmlSections(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('conflict_response')
                    ->info('1.17 (REQ-RUNTIME-003): answer of a lock conflict (deadlock, lock wait timeout, serialization failure) on the bundle\'s routes. Unset: nowo-tech/transaction-doctrine\'s conflict_response when that bundle is registered, else 409 with Retry-After 1.')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->integerNode('status')
                            ->info('409 (default, CONFLICT_001 / CONFLICT_002) or 503. Null: follow transaction-doctrine, else 409.')
                            ->defaultNull()
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && !in_array($v, ConflictResponsePolicy::STATUSES, true))
                                ->thenInvalid('nowo_page_builder_kit.conflict_response.status must be 409 or 503, got %s.')
                            ->end()
                        ->end()
                        ->integerNode('retry_after')
                            ->info('Retry-After seconds of a CONFLICT_001 answer when the failure carries no hint. Null: follow transaction-doctrine, else 1.')
                            ->defaultNull()
                            ->min(0)
                        ->end()
                        ->enumNode('commit_tracking')
                            ->info('bundle: transaction-doctrine\'s commit-tracking middleware on the connection of the bundle entities tells CONFLICT_002 (on doctrine/dbal 3 a wrapped Connection::commit() returns null). off: no middleware; CONFLICT_002 relies on transaction-doctrine\'s request mark only.')
                            ->values(['bundle', 'off'])
                            ->defaultValue('bundle')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('seo')
                    ->addDefaultsIfNotSet()
                    ->info('Defaults for page-level SEO / Open Graph when translation fields are empty.')
                    ->children()
                        ->scalarNode('site_name')->defaultValue('')->end()
                        ->scalarNode('default_og_image')->defaultValue('')->end()
                        ->scalarNode('canonical_base_url')
                            ->defaultValue('')
                            ->info('e.g. https://example.com — builds /p/{slug} when translation.canonicalUrl is empty.')
                        ->end()
                        ->scalarNode('default_robots')->defaultValue('index,follow')->end()
                    ->end()
                ->end()
                ->arrayNode('doctrine')
                    ->addDefaultsIfNotSet()
                    ->beforeNormalization()
                        ->ifArray()
                        ->then(static fn (array $v): array => self::refuseRemovedKeys($v, self::REMOVED_DOCTRINE_KEYS, 'doctrine'))
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $v): bool => ($v['private_entity_manager'] ?? null) === false)
                        ->then(static function (array $v): never {
                            throw new InvalidConfigurationException(self::privateEntityManagerFalseMessage(is_string($v['entity_manager'] ?? null) ? $v['entity_manager'] : null, ($v['transaction'] ?? 'bundle') === 'host'));
                        })
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $v): bool => ($v['private_entity_manager'] ?? null) === true && ($v['entity_manager'] ?? null) !== null)
                        ->thenInvalid('nowo_page_builder_kit.doctrine.private_entity_manager: true cannot be combined with doctrine.entity_manager: the private manager is created on the default entity manager. Use one of the two.')
                    ->end()
                    ->validate()
                        ->ifTrue(static fn (array $v): bool => ($v['private_entity_manager'] ?? null) === true && ($v['transaction'] ?? 'bundle') === 'host')
                        ->thenInvalid('nowo_page_builder_kit.doctrine.private_entity_manager: true requires doctrine.transaction: bundle (with transaction: host your use case flushes your own entity manager, which would never write the private manager\'s changes).')
                    ->end()
                    ->children()
                        ->scalarNode('table_prefix')->defaultValue('')->end()
                        ->scalarNode('entity_manager')
                            ->defaultNull()
                            ->info('Doctrine entity manager that maps the bundle entities (1.14, the DDD option). Null (default): the default entity manager, through the bundle\'s private entity manager with transaction: bundle (2.0: the bundle never flushes your manager); naming the default manager is the same as null. When it names a dedicated manager, the bundle entities are mapped on that manager ONLY, every read and write uses it, and the bundle recovers (resets) it when a failed write closed it; the build fails when the manager does not exist.')
                            ->validate()
                                ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || trim($v) === ''))
                                ->thenInvalid('doctrine.entity_manager must be a non-empty entity manager name or null.')
                            ->end()
                        ->end()
                        ->booleanNode('private_entity_manager')
                            ->defaultNull()
                            ->setDeprecated('nowo-tech/page-builder-kit-bundle', '2.0', self::PRIVATE_ENTITY_MANAGER_DEPRECATION)
                            ->info('Deprecated since 2.0, removed in 3.0 (REQ-ARCH-001 rule 6). With transaction: bundle and no dedicated entity_manager the bundle always reads and writes its entities through a private entity manager of its own, created on the connection, mapping and event manager of the default entity manager (same tables, nothing to configure), so a page builder write never flushes the application\'s pending changes. true: accepted, no effect (still refused with entity_manager or transaction: host, as in 1.19). false: refused (the 1.x mode that flushed the application\'s manager was removed in 2.0).')
                        ->end()
                        ->enumNode('transaction')
                            ->values(['bundle', 'host'])
                            ->defaultValue('bundle')
                            ->info('bundle (default): the bundle flushes its writes on its entity manager. host: the bundle never flushes; the host use case owns the transaction and the write events are dispatched after the host commit (1.14, DDD hosts).')
                        ->end()
                        ->enumNode('mapping_type')
                            ->values(['attribute', 'xml'])
                            ->defaultValue('attribute')
                            ->info('Mapping driver of the bundle entities (1.16): attribute (default, unchanged) or xml (src/Resources/config/doctrine-xml/*.orm.xml, the same tables, columns, indexes and constraints) for hosts whose managers only load XML mapping. Registered on doctrine.entity_manager (or the default entity manager).')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('html')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('sanitize')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->enumNode('strategy')
                                    ->values(HtmlSanitizeStrategy::values())
                                    ->defaultValue(HtmlSanitizeStrategy::Allowlist->value)
                                ->end()
                                ->scalarNode('service')
                                    ->defaultNull()
                                    ->info('Service id implementing PageBuilderHtmlSanitizerInterface when strategy=service.')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `revisions` to `debug` settings.
     */
    private function addRevisionsToDebugSections(ArrayNodeDefinition $rootNode): void
    {
        $rootNode
            ->children()
                ->arrayNode('revisions')
                    ->addDefaultsIfNotSet()
                    ->info('Optional document version history (BuilderPageRevision snapshots).')
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultFalse()
                            ->info('When true, page saves/publishes can create revision snapshots.')
                        ->end()
                        ->integerNode('max_per_page')
                            ->defaultValue(50)
                            ->min(1)
                            ->info('Oldest revisions are pruned when this limit is exceeded.')
                        ->end()
                        ->booleanNode('on_save')
                            ->defaultTrue()
                            ->info('Snapshot the previous live document before each admin save.')
                        ->end()
                        ->booleanNode('on_publish')
                            ->defaultTrue()
                            ->info('Snapshot the live document when publishing (labeled).')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('debug')
                    ->addDefaultsIfNotSet()
                    ->info('Developer tooling (Web Profiler DataCollector). Only active when kernel.debug is true.')
                    ->children()
                        ->booleanNode('collector')
                            ->defaultTrue()
                            ->info('When true and kernel.debug is true, register the Page Builder Kit toolbar panel.')
                        ->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds a part of the tree.
     */
    private function addGrapesjsPart(ArrayNodeDefinition $grapesjs): void
    {
        $grapesjs
            ->children()
                ->booleanNode('enabled')->defaultTrue()->end()
                ->scalarNode('cdn_version')->defaultValue('0.22.9')->end()
                ->scalarNode('module_base_url')
                    ->defaultValue('https://esm.sh')
                    ->info('ESM base the admin canvas imports GrapesJS (<base>/grapesjs@<cdn_version>) and its plugins from. Self-host a mirror (https:// URL or root-relative path) to drop the esm.sh dependency; allow it in script-src.')
                    ->validate()
                        ->ifTrue(static fn (mixed $v): bool => !is_string($v) || preg_match('#^(https://[^/\s\\\\]+|/(?![/\\\\]))[^\s\\\\]*\z#', $v) !== 1)
                        ->thenInvalid('grapesjs.module_base_url must be an https:// URL or a root-relative path (got %s).')
                    ->end()
                ->end()
                ->scalarNode('height')->defaultValue('calc(100vh - 220px)')->end()
                ->scalarNode('embed_height')
                    ->defaultValue('100%')
                    ->info('2.2: editor height in embed mode (web_ui.deep_links and ?embed=1).')
                ->end()
                ->enumNode('locale_layout')
                    ->values(['per_locale', 'shared'])
                    ->defaultValue('per_locale')
                    ->info('2.2: per_locale (default) = one canvas HTML per locale (locale tabs, localeContent). shared = one HTML and CSS for every locale: no locale tabs, saves never write localeContent and the public page ignores stored per-locale forks; translate copy with content fields (nowo_page_builder_field).')
                ->end()
                ->scalarNode('canvas_styles_provider')
                    ->defaultNull()
                    ->info('2.2: id of a service implementing CanvasStylesProviderInterface; its styles() are appended after canvas_styles at runtime (hashed Vite / AssetMapper URLs). Used by the canvas iframe and by public.include_canvas_styles.')
                    ->validate()
                        ->ifTrue(static fn (mixed $v): bool => $v !== null && (!is_string($v) || trim($v) === ''))
                        ->thenInvalid('grapesjs.canvas_styles_provider must be a service id or null.')
                    ->end()
                ->end()
                ->enumNode('loader')
                    ->values(['kit', 'host'])
                    ->defaultValue('kit')
                    ->info('2.2: kit (default) = the canvas page prints the kit GrapesJS stylesheets and js/page-builder-canvas.js. host = it prints web_ui.canvas_assets_template instead; the host bundle imports the canvas module (Resources/public/js/canvas/v1/page-builder-canvas.module.js) and calls bootCanvas({loadStack}).')
                ->end()
                ->booleanNode('block_tokens')
                    ->defaultFalse()
                    ->info('2.2: true sizes the GrapesJS block tiles with the CSS custom properties --pbk-block-min-height (3.25rem), --pbk-block-icon-size (1.5rem) and --pbk-block-media-height (2rem) of page-builder.css. false: GrapesJS sizes, as before.')
                ->end()
                ->booleanNode('allow_scripts')
                    ->defaultFalse()
                    ->info('When true, GrapesJS custom script blocks may be persisted and rendered. XSS risk — keep false unless editors are fully trusted.')
                ->end()
                ->booleanNode('allow_custom_code')
                    ->defaultTrue()
                    ->info('Expose Custom HTML / grapesjs-custom-code plugin.')
                ->end()
                ->booleanNode('compound_examples')
                    ->defaultTrue()
                    ->info('Expose built-in compound example blocks (Hero, Feature grid, CTA, …).')
                ->end()
                ->booleanNode('a11y_helpers')
                    ->defaultTrue()
                    ->info('Expose accessibility traits (aria-*, role, alt) and landmark / skip-link blocks in GrapesJS.')
                ->end()
                ->booleanNode('show_devices')->defaultTrue()->end()
                ->booleanNode('notice_on_unload')->defaultFalse()->end()
                ->booleanNode('asset_embed_as_base64')->defaultTrue()->end()
            ->end();
    }

    /**
     * Adds the `assets_upload` to `canvas_styles` settings.
     */
    private function addGrapesjsAssetsUploadToCanvasStylesSections(ArrayNodeDefinition $grapesjs): void
    {
        $grapesjs
            ->children()
                ->arrayNode('assets_upload')
                    ->addDefaultsIfNotSet()
                    ->info('GrapesJS Asset Manager upload to local disk or third-party storage (e.g. AWS S3).')
                    ->children()
                        ->booleanNode('enabled')->defaultFalse()->end()
                        ->enumNode('storage')
                            ->values(['local', 's3', 'service'])
                            ->defaultValue('local')
                            ->info('local = public filesystem; s3 = core/aws-s3-bundle helper; service = custom PageBuilderAssetUploadStorageInterface (the only port since 2.0).')
                        ->end()
                        ->scalarNode('service')
                            ->defaultNull()
                            ->info('Service id implementing PageBuilderAssetUploadStorageInterface when storage=service (2.0: a service that does not implement it fails the build).')
                        ->end()
                        ->integerNode('max_bytes')->defaultValue(5_242_880)->min(1)->end()
                        ->arrayNode('allowed_mime')
                            ->info('Detected (finfo) MIME allowlist. image/svg+xml is not allowed by default: SVG served same-origin can run scripts (stored XSS); add it only with a CSP / separate asset origin.')
                            ->scalarPrototype()->end()
                            ->defaultValue([
                                'image/jpeg',
                                'image/png',
                                'image/gif',
                                'image/webp',
                            ])
                        ->end()
                        ->arrayNode('local')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('directory')
                                    ->defaultValue('%kernel.project_dir%/public/uploads/page-builder')
                                ->end()
                                ->scalarNode('public_prefix')
                                    ->defaultValue('/uploads/page-builder')
                                ->end()
                            ->end()
                        ->end()
                        ->arrayNode('s3')
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode('helper_service')
                                    ->defaultValue('core_aws_s3.service.helper')
                                    ->info('Service id of AwsS3Helper (or compatible).')
                                ->end()
                                ->scalarNode('folder')->defaultValue('page-builder')->end()
                                ->booleanNode('private')
                                    ->defaultFalse()
                                    ->info('false → public-read ACL for <img> URLs in canvas/public render.')
                                ->end()
                                ->scalarNode('public_base_url')
                                    ->defaultValue('')
                                    ->info('Optional CDN / CloudFront base URL prepended to the object key.')
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('twig')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('enabled')
                            ->defaultTrue()
                            ->info('Evaluate {{ Twig }} variables inside GrapesJS HTML on public render (sandboxed).')
                        ->end()
                        ->booleanNode('strict_variables')
                            ->defaultFalse()
                            ->info('When true, missing Twig variables throw; when false they render empty.')
                        ->end()
                        ->booleanNode('canvas_helpers')
                            ->defaultTrue()
                            ->info('Expose Twig variable insert blocks in the GrapesJS Block Manager.')
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('canvas_styles')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                    ->info('CSS URLs injected into the GrapesJS canvas iframe. Empty = no extra stylesheet (as with tailwind, the 1.x default of the web_ui.css_framework key removed in 2.0).')
                ->end()
            ->end();
    }

    /**
     * Adds the `assets` to `plugins` settings.
     */
    private function addGrapesjsAssetsToPluginsSections(ArrayNodeDefinition $grapesjs): void
    {
        $grapesjs
            ->children()
                ->arrayNode('assets')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode('type')->defaultValue('image')->end()
                            ->scalarNode('src')->isRequired()->end()
                            ->scalarNode('name')->defaultNull()->end()
                            ->integerNode('width')->defaultNull()->end()
                            ->integerNode('height')->defaultNull()->end()
                        ->end()
                    ->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('plugins')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('preset_webpage')->defaultTrue()->end()
                        ->booleanNode('blocks_basic')->defaultTrue()->end()
                        ->booleanNode('forms')->defaultTrue()->end()
                        ->booleanNode('navbar')->defaultTrue()->end()
                        ->booleanNode('countdown')->defaultTrue()->end()
                        ->booleanNode('export')->defaultTrue()->end()
                        ->booleanNode('tabs')->defaultTrue()->end()
                        ->booleanNode('custom_code')->defaultTrue()->end()
                        ->booleanNode('touch')->defaultTrue()->end()
                        ->booleanNode('parser_postcss')->defaultTrue()->end()
                        ->booleanNode('tooltip')->defaultTrue()->end()
                        ->booleanNode('style_bg')->defaultTrue()->end()
                        ->booleanNode('typed')->defaultTrue()->end()
                        ->booleanNode('tui_image_editor')->defaultTrue()->end()
                    ->end()
                ->end()
            ->end();
    }

    /**
     * Adds the `grapesjs` section; its large children have their own methods.
     */
    private function addGrapesjsSection(ArrayNodeDefinition $rootNode): void
    {
        $grapesjs = $rootNode->children()->arrayNode('grapesjs');
        $grapesjs
            ->addDefaultsIfNotSet();
        $this->addGrapesjsPart($grapesjs);
        $this->addGrapesjsAssetsUploadToCanvasStylesSections($grapesjs);
        $this->addGrapesjsAssetsToPluginsSections($grapesjs);
    }

    /**
     * Build error of `doctrine.private_entity_manager: false` (2.0 removed the 1.x mode it kept).
     */
    public static function privateEntityManagerFalseMessage(?string $entityManager, bool $hostTransaction = false): string
    {
        $message = 'nowo_page_builder_kit.doctrine.private_entity_manager: false is no longer supported: 2.0 removed the mode in which page builder writes flush your application\'s default entity manager. Remove the key.';
        if ($hostTransaction) {
            $message .= ' doctrine.transaction: host stays: your use case keeps owning the flush.';
        } elseif ($entityManager !== null && $entityManager !== '') {
            $message .= sprintf(' doctrine.entity_manager "%s" stays: a dedicated manager keeps working as in 1.x; if it names your default entity manager, 2.0 uses the private entity manager on it.', $entityManager);
        } else {
            $message .= ' The bundle then writes through its private entity manager (same connection and tables), which never flushes your pending changes; or set doctrine.entity_manager to a dedicated manager, or doctrine.transaction: host.';
        }

        return $message . ' See UPGRADING.md "To 2.0.0".';
    }

    /**
     * Fails on a key removed in 2.0, naming what replaces it.
     *
     * @param array<mixed> $values
     * @param array<string, string> $removed key => what replaces it
     *
     * @return array<mixed>
     */
    private static function refuseRemovedKeys(array $values, array $removed, string $path): array
    {
        foreach ($removed as $key => $replacement) {
            if (array_key_exists($key, $values)) {
                throw new InvalidConfigurationException(sprintf('The "%s.%s.%s" option was removed in 2.0: %s. See UPGRADING.md "To 2.0.0".', self::ALIAS, $path, $key, $replacement));
            }
        }

        return $values;
    }
}
