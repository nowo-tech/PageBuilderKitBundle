<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Service;

use Nowo\PageBuilderKitBundle\Grapes\CanvasStylesProviderInterface;
use Nowo\PageBuilderKitBundle\Grapes\GrapesBlockPackRegistry;

use function array_key_exists;
use function array_values;
use function in_array;
use function is_string;

/**
 * Builds the GrapesJS frontend options consumed by the admin canvas.
 *
 * 2.2: also the canvas stylesheets shared with the public page ({@see self::canvasStyles()}: `canvas_styles`, then the
 * optional runtime {@see CanvasStylesProviderInterface}), the locale layout, the editor loader, the block tokens and the
 * embed height. The defaults keep the 2.1 frontend options byte for byte. Stateless (the provider is asked on every
 * call): safe in worker mode.
 */
final readonly class GrapesJsFrontendConfig
{
    public const string LOCALE_LAYOUT_PER_LOCALE = 'per_locale';

    public const string LOCALE_LAYOUT_SHARED = 'shared';

    public const string LOADER_KIT = 'kit';

    public const string LOADER_HOST = 'host';

    /**
     * @param list<string> $canvasStyles
     * @param array<string, bool> $plugins
     * @param list<array<string, mixed>> $assets
     * @param list<array{name: string, sample: string, label: string}> $twigVariables
     */
    public function __construct(
        private bool $enabled = true,
        private string $cdnVersion = '0.22.9',
        private string $height = 'calc(100vh - 220px)',
        private bool $allowScripts = false,
        private bool $allowCustomCode = true,
        private bool $compoundExamples = true,
        private bool $a11yHelpers = true,
        private bool $showDevices = true,
        private bool $noticeOnUnload = false,
        private string $cssFramework = 'bootstrap5',
        private array $canvasStyles = [],
        private array $plugins = [],
        private array $assets = [],
        private bool $assetEmbedAsBase64 = true,
        private bool $assetsUploadEnabled = false,
        private bool $twigEnabled = true,
        private bool $twigCanvasHelpers = true,
        private array $twigVariables = [],
        private GrapesBlockPackRegistry $blockPackRegistry = new GrapesBlockPackRegistry(),
        private string $moduleBaseUrl = 'https://esm.sh',
        private ?CanvasStylesProviderInterface $canvasStylesProvider = null,
        private string $localeLayout = self::LOCALE_LAYOUT_PER_LOCALE,
        private string $loader = self::LOADER_KIT,
        private bool $blockTokens = false,
        private string $embedHeight = '100%',
    ) {
    }

    /**
     * Stylesheets of the canvas iframe (and of the public page with `public.include_canvas_styles`): the configured
     * `canvas_styles` (as in 2.1), then the provider's URLs that are not already listed.
     *
     * @return list<string>
     */
    public function canvasStyles(): array
    {
        $styles = $this->resolveCanvasStyles();
        if (!$this->canvasStylesProvider instanceof CanvasStylesProviderInterface) {
            return $styles;
        }

        foreach ($this->canvasStylesProvider->styles() as $url) {
            if (is_string($url) && $url !== '' && !in_array($url, $styles, true)) {
                $styles[] = $url;
            }
        }

        return $styles;
    }

    /**
     * Stylesheets of the public page with `public.include_canvas_styles` (2.2.0, ZJU-L1): only the explicit
     * `canvas_styles` and the provider's URLs. Never the framework CDN fallback of {@see canvasStyles()} (a jsdelivr
     * stylesheet without SRI is acceptable in the admin canvas iframe, not on every public page).
     *
     * @return list<string>
     */
    public function publicCanvasStyles(): array
    {
        $styles = array_values($this->canvasStyles);
        if (!$this->canvasStylesProvider instanceof CanvasStylesProviderInterface) {
            return $styles;
        }

        foreach ($this->canvasStylesProvider->styles() as $url) {
            if (is_string($url) && $url !== '' && !in_array($url, $styles, true)) {
                $styles[] = $url;
            }
        }

        return $styles;
    }

    /** Whether the canvas edits one HTML for every locale (`grapesjs.locale_layout: shared`). */
    public function isSharedLocaleLayout(): bool
    {
        return $this->localeLayout === self::LOCALE_LAYOUT_SHARED;
    }

    /** `grapesjs.loader`: `kit` (the kit prints its editor assets) or `host`. */
    public function loader(): string
    {
        return $this->loader;
    }

    /** Whether the block tiles are sized by the `--pbk-block-*` tokens (`grapesjs.block_tokens`). */
    public function blockTokens(): bool
    {
        return $this->blockTokens;
    }

    /** Editor height in embed mode (`grapesjs.embed_height`). */
    public function embedHeight(): string
    {
        return $this->embedHeight;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $embedAsBase64 = $this->assetEmbedAsBase64;
        if ($this->assetsUploadEnabled) {
            // Prefer remote/local URLs over bloating the document with base64.
            $embedAsBase64 = false;
        }

        return [
            'enabled'             => $this->enabled,
            'cdnVersion'          => $this->cdnVersion,
            'height'              => $this->height,
            'allowScripts'        => $this->allowScripts,
            'allowCustomCode'     => $this->allowCustomCode,
            'compoundExamples'    => $this->compoundExamples,
            'a11yHelpers'         => $this->a11yHelpers,
            'showDevices'         => $this->showDevices,
            'noticeOnUnload'      => $this->noticeOnUnload,
            'cssFramework'        => $this->cssFramework,
            'canvasStyles'        => $this->canvasStyles(),
            'plugins'             => $this->normalizePlugins(),
            'assets'              => $this->assets !== [] ? $this->assets : $this->defaultAssets(),
            'assetEmbedAsBase64'  => $embedAsBase64,
            'assetsUploadEnabled' => $this->assetsUploadEnabled,
            'pluginCdnBase'       => $this->moduleBaseUrl,
            'blockPacks'          => $this->blockPackRegistry->toFrontend(),
            'twig'                => [
                'enabled'       => $this->twigEnabled,
                'canvasHelpers' => $this->twigCanvasHelpers,
                'variables'     => $this->twigVariables !== [] ? $this->twigVariables : new GrapesTwigRenderer()->catalogVariables(),
            ],
        ];
    }

    /**
     * @return list<string>
     */
    private function resolveCanvasStyles(): array
    {
        $styles = $this->canvasStyles;
        if ($styles !== []) {
            return array_values($styles);
        }

        return match ($this->cssFramework) {
            'bootstrap', 'bootstrap5', 'tabler' => [
                'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css',
            ],
            'bootstrap4' => [
                'https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css',
            ],
            'foundation' => [
                'https://cdn.jsdelivr.net/npm/foundation-sites@6.8.1/dist/css/foundation.min.css',
            ],
            default => [],
        };
    }

    /**
     * @return array<string, bool>
     */
    private function normalizePlugins(): array
    {
        $defaults = [
            'blocks_basic'     => true,
            'forms'            => true,
            'countdown'        => true,
            'export'           => true,
            'tabs'             => true,
            'custom_code'      => true,
            'touch'            => true,
            'parser_postcss'   => true,
            'tooltip'          => true,
            'style_bg'         => true,
            'typed'            => true,
            'tui_image_editor' => true,
            'navbar'           => true,
            'preset_webpage'   => true,
        ];

        foreach ($defaults as $key => $default) {
            if (array_key_exists($key, $this->plugins)) {
                $defaults[$key] = (bool) $this->plugins[$key];
            }
        }

        if (!$this->allowCustomCode) {
            $defaults['custom_code'] = false;
        }

        return $defaults;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function defaultAssets(): array
    {
        return [
            ['type' => 'image', 'src' => 'https://picsum.photos/seed/pbk1/800/600', 'height' => 600, 'width' => 800, 'name' => 'Photo 1'],
            ['type' => 'image', 'src' => 'https://picsum.photos/seed/pbk2/800/600', 'height' => 600, 'width' => 800, 'name' => 'Photo 2'],
            ['type' => 'image', 'src' => 'https://picsum.photos/seed/pbk3/1200/400', 'height' => 400, 'width' => 1200, 'name' => 'Banner'],
            ['type' => 'image', 'src' => 'https://picsum.photos/seed/pbk4/640/480', 'height' => 480, 'width' => 640, 'name' => 'Card'],
            ['type' => 'image', 'src' => 'https://i.pravatar.cc/150?u=pbk-a', 'height' => 150, 'width' => 150, 'name' => 'Avatar A'],
            ['type' => 'image', 'src' => 'https://i.pravatar.cc/150?u=pbk-b', 'height' => 150, 'width' => 150, 'name' => 'Avatar B'],
            ['type' => 'image', 'src' => 'https://via.placeholder.com/600x400/0f172a/38bdf8?text=PBK', 'height' => 400, 'width' => 600, 'name' => 'Placeholder'],
        ];
    }
}
