<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Service;

use Nowo\PageBuilderKitBundle\Grapes\CanvasStylesProviderInterface;
use Nowo\PageBuilderKitBundle\Service\GrapesJsFrontendConfig;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * 2.2: canvas styles provider, locale layout, loader, block tokens and embed height.
 */
#[CoversClass(GrapesJsFrontendConfig::class)]
final class GrapesJsFrontendConfigHostOptionsTest extends TestCase
{
    #[Test]
    public function defaultsKeepThe21Options(): void
    {
        $config = new GrapesJsFrontendConfig(canvasStyles: ['/app.css']);

        self::assertSame(['/app.css'], $config->canvasStyles());
        self::assertSame(['/app.css'], $config->toArray()['canvasStyles']);
        self::assertFalse($config->isSharedLocaleLayout());
        self::assertSame(GrapesJsFrontendConfig::LOADER_KIT, $config->loader());
        self::assertFalse($config->blockTokens());
        self::assertSame('100%', $config->embedHeight());
    }

    #[Test]
    public function appendsTheProviderStylesOnEveryCall(): void
    {
        $provider = new class implements CanvasStylesProviderInterface {
            public int $calls = 0;

            public function styles(): array
            {
                ++$this->calls;

                return ['/app.css', '/build/site-' . $this->calls . '.css', ''];
            }
        };
        $config = new GrapesJsFrontendConfig(
            canvasStyles: ['/app.css'],
            canvasStylesProvider: $provider,
            localeLayout: GrapesJsFrontendConfig::LOCALE_LAYOUT_SHARED,
            loader: GrapesJsFrontendConfig::LOADER_HOST,
            blockTokens: true,
            embedHeight: '80vh',
        );

        self::assertSame(['/app.css', '/build/site-1.css'], $config->canvasStyles());
        self::assertSame(['/app.css', '/build/site-2.css'], $config->toArray()['canvasStyles']);
        self::assertTrue($config->isSharedLocaleLayout());
        self::assertSame('host', $config->loader());
        self::assertTrue($config->blockTokens());
        self::assertSame('80vh', $config->embedHeight());
    }

    #[Test]
    public function publicStylesNeverUseTheFrameworkCdnFallback(): void
    {
        $bare = new GrapesJsFrontendConfig(cssFramework: 'bootstrap5');
        self::assertSame(['https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css'], $bare->canvasStyles());
        self::assertSame([], $bare->publicCanvasStyles());

        $explicit = new GrapesJsFrontendConfig(cssFramework: 'bootstrap5', canvasStyles: ['/app.css']);
        self::assertSame(['/app.css'], $explicit->publicCanvasStyles());

        $provider = new class implements CanvasStylesProviderInterface {
            public function styles(): array
            {
                return ['/build/site.css', '', '/build/site.css'];
            }
        };
        $provided = new GrapesJsFrontendConfig(cssFramework: 'foundation', canvasStylesProvider: $provider);
        self::assertSame(['/build/site.css'], $provided->publicCanvasStyles());
        self::assertContains('/build/site.css', $provided->canvasStyles());
    }
}
