<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\DependencyInjection;

use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\CanvasStylesProviderPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\NowoPageBuilderKitExtension;
use Nowo\PageBuilderKitBundle\Service\GrapesJsFrontendConfig;
use Nowo\PageBuilderKitBundle\Service\PageRenderProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\SecurityBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * 2.2 host options wired into parameters and service arguments.
 */
#[CoversClass(NowoPageBuilderKitExtension::class)]
final class NowoPageBuilderKitExtensionHostOptionsTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     */
    private function load(array $config): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', ['SecurityBundle' => SecurityBundle::class]);
        new NowoPageBuilderKitExtension()->load([['security' => ['allow_unauthenticated' => true]] + $config], $container);

        return $container;
    }

    #[Test]
    public function defaultsAreOff(): void
    {
        $container = $this->load([]);

        self::assertFalse($container->getParameter('nowo_page_builder_kit.web_ui.deep_links'));
        self::assertNull($container->getParameter('nowo_page_builder_kit.web_ui.embed_layout_template'));
        self::assertNull($container->getParameter('nowo_page_builder_kit.web_ui.canvas_assets_template'));
        self::assertSame('sections', $container->getParameter('nowo_page_builder_kit.web_ui.content_panels'));
        self::assertFalse($container->getParameter('nowo_page_builder_kit.web_ui.list_key_link'));
        self::assertFalse($container->getParameter('nowo_page_builder_kit.public.include_canvas_styles'));
        self::assertTrue($container->getParameter('nowo_page_builder_kit.public.grapes_page_title'));
        self::assertSame([], $container->getParameter('nowo_page_builder_kit.public.html_attributes'));
        self::assertFalse($container->getParameter('nowo_page_builder_kit.public.field_modal.locale_tabs'));
        self::assertSame('per_locale', $container->getParameter('nowo_page_builder_kit.grapesjs.locale_layout'));
        self::assertNull($container->getParameter(CanvasStylesProviderPass::PARAMETER));
        $config = $container->getDefinition(GrapesJsFrontendConfig::class);
        self::assertNull($config->getArgument('$canvasStylesProvider'));
        self::assertSame('kit', $config->getArgument('$loader'));
        self::assertFalse($container->getDefinition(PageRenderProvider::class)->getArgument('$sharedLocaleLayout'));
    }

    #[Test]
    public function everyOptionReachesItsService(): void
    {
        $container = $this->load([
            'web_ui'   => ['deep_links' => true, 'embed_layout_template' => 'embed.html.twig', 'canvas_assets_template' => 'assets.html.twig', 'content_panels' => 'tabs', 'list_key_link' => true],
            'grapesjs' => ['canvas_styles_provider' => 'app.styles', 'locale_layout' => 'shared', 'loader' => 'host', 'block_tokens' => true, 'embed_height' => '90vh'],
            'public'   => ['include_canvas_styles' => true, 'grapes_page_title' => false, 'html_attributes' => ['data-theme' => 'dark'], 'field_modal' => ['locale_tabs' => true]],
        ]);

        self::assertTrue($container->getParameter('nowo_page_builder_kit.web_ui.deep_links'));
        self::assertSame('embed.html.twig', $container->getParameter('nowo_page_builder_kit.web_ui.embed_layout_template'));
        self::assertSame('assets.html.twig', $container->getParameter('nowo_page_builder_kit.web_ui.canvas_assets_template'));
        self::assertSame(['data-theme' => 'dark'], $container->getParameter('nowo_page_builder_kit.public.html_attributes'));
        self::assertSame('app.styles', $container->getParameter(CanvasStylesProviderPass::PARAMETER));
        $config   = $container->getDefinition(GrapesJsFrontendConfig::class);
        $provider = $config->getArgument('$canvasStylesProvider');
        self::assertInstanceOf(Reference::class, $provider);
        self::assertSame('app.styles', (string) $provider);
        self::assertSame('shared', $config->getArgument('$localeLayout'));
        self::assertSame('host', $config->getArgument('$loader'));
        self::assertTrue($config->getArgument('$blockTokens'));
        self::assertSame('90vh', $config->getArgument('$embedHeight'));
        self::assertTrue($container->getDefinition(PageRenderProvider::class)->getArgument('$sharedLocaleLayout'));
    }

    #[Test]
    public function theAssetsTemplateIsIgnoredWithTheKitLoader(): void
    {
        self::assertNull($this->load(['web_ui' => ['canvas_assets_template' => 'assets.html.twig']])->getParameter('nowo_page_builder_kit.web_ui.canvas_assets_template'));
    }
}
