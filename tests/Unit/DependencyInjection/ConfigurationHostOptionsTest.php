<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\DependencyInjection;

use Nowo\PageBuilderKitBundle\DependencyInjection\Configuration;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\Processor;

/**
 * 2.2 host options (PBK-ADMIN / PBK-PUBLIC): every default keeps the 2.1 behaviour.
 */
#[CoversClass(Configuration::class)]
final class ConfigurationHostOptionsTest extends TestCase
{
    /**
     * @param array<string, mixed> $config
     *
     * @return array<string, mixed>
     */
    private function process(array $config): array
    {
        return new Processor()->processConfiguration(new Configuration(), [$config]);
    }

    #[Test]
    public function defaultsAreOff(): void
    {
        $config = $this->process([]);

        self::assertFalse($config['web_ui']['deep_links']);
        self::assertNull($config['web_ui']['embed_layout_template']);
        self::assertNull($config['web_ui']['canvas_assets_template']);
        self::assertSame('sections', $config['web_ui']['content_panels']);
        self::assertFalse($config['web_ui']['list_key_link']);
        self::assertSame('100%', $config['grapesjs']['embed_height']);
        self::assertSame('per_locale', $config['grapesjs']['locale_layout']);
        self::assertNull($config['grapesjs']['canvas_styles_provider']);
        self::assertSame('kit', $config['grapesjs']['loader']);
        self::assertFalse($config['grapesjs']['block_tokens']);
        self::assertSame([
            'include_canvas_styles' => false,
            'grapes_page_title'     => true,
            'html_attributes'       => [],
            'field_modal'           => ['locale_tabs' => false],
        ], $config['public']);
    }

    #[Test]
    public function acceptsEveryOption(): void
    {
        $config = $this->process([
            'web_ui' => [
                'deep_links'             => true,
                'embed_layout_template'  => 'admin/embed.html.twig',
                'canvas_assets_template' => 'admin/canvas_assets.html.twig',
                'content_panels'         => 'tabs',
                'list_key_link'          => true,
            ],
            'grapesjs' => [
                'embed_height'           => '80vh',
                'locale_layout'          => 'shared',
                'canvas_styles_provider' => 'app.canvas_styles',
                'loader'                 => 'host',
                'block_tokens'           => true,
            ],
            'public' => [
                'include_canvas_styles' => true,
                'grapes_page_title'     => false,
                'html_attributes'       => ['data-theme' => 'light', 'class' => 'site', 'data-on' => true, 'data-n' => 2, 'data-off' => null],
                'field_modal'           => ['locale_tabs' => true],
            ],
        ]);

        self::assertSame('host', $config['grapesjs']['loader']);
        self::assertSame('app.canvas_styles', $config['grapesjs']['canvas_styles_provider']);
        self::assertSame(['data-theme' => 'light', 'class' => 'site', 'data-on' => true, 'data-n' => 2, 'data-off' => null], $config['public']['html_attributes']);
        self::assertTrue($config['public']['field_modal']['locale_tabs']);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function invalid(): iterable
    {
        yield 'host loader without template' => [['grapesjs' => ['loader' => 'host']], 'requires web_ui.canvas_assets_template'];
        yield 'host loader with blank template' => [['grapesjs' => ['loader' => 'host'], 'web_ui' => ['canvas_assets_template' => ' ']], 'requires web_ui.canvas_assets_template'];
        yield 'blank provider' => [['grapesjs' => ['canvas_styles_provider' => ' ']], 'service id or null'];
        yield 'unsafe attribute name' => [['public' => ['html_attributes' => ['onload' => 'x', 'style' => 'y']]], '"onload", "style"'];
        yield 'array attribute value' => [['public' => ['html_attributes' => ['data-x' => ['a']]]], '"data-x" must be a string'];
        yield 'unknown panel mode' => [['web_ui' => ['content_panels' => 'accordion']], 'content_panels'];
        yield 'unknown locale layout' => [['grapesjs' => ['locale_layout' => 'mixed']], 'locale_layout'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[Test]
    #[DataProvider('invalid')]
    public function refusesInvalidOptions(array $config, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->process($config);
    }
}
