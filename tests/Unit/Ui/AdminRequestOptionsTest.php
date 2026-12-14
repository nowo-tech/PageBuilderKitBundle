<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Ui;

use Nowo\PageBuilderKitBundle\Ui\AdminRequestOptions;
use Nowo\PageBuilderKitBundle\Ui\PublicPageOptions;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

final class AdminRequestOptionsTest extends TestCase
{
    #[Test]
    public function defaultsAreOff(): void
    {
        $options = new AdminRequestOptions();

        self::assertFalse($options->embed);
        self::assertNull($options->returnPath);
        self::assertNull($options->section);
        self::assertNull($options->panel);
        self::assertSame([], $options->query());
    }

    #[Test]
    public function deepLinksOffIgnoreTheQuery(): void
    {
        $request = new Request(['embed' => '1', 'return' => '/admin', 'section' => 'hero', 'panel' => 'schema']);

        self::assertEquals(new AdminRequestOptions(), AdminRequestOptions::fromRequest($request, false));
        self::assertEquals(new AdminRequestOptions(panel: 'schema'), AdminRequestOptions::fromRequest($request, false, true));
    }

    #[Test]
    public function readsAndValidatesTheQuery(): void
    {
        $options = AdminRequestOptions::fromRequest(new Request(['embed' => '1', 'return' => '/admin/x?a=1', 'section' => ' Hero ', 'panel' => 'values']), true, true);

        self::assertTrue($options->embed);
        self::assertSame('/admin/x?a=1', $options->returnPath);
        self::assertSame('hero', $options->section);
        self::assertSame('values', $options->panel);
        self::assertSame(['embed' => '1', 'return' => '/admin/x?a=1', 'section' => 'hero'], $options->query());
        self::assertSame(['embed' => '1', 'return' => '/admin/x?a=1'], $options->query(false));

        $bad = AdminRequestOptions::fromRequest(new Request(['embed' => 'yes', 'return' => '//evil.test', 'section' => '../x', 'panel' => 'other']), true, true);
        self::assertEquals(new AdminRequestOptions(), $bad);
    }

    #[Test]
    public function withPanelKeepsTheOtherOptions(): void
    {
        $options = new AdminRequestOptions(true, '/back', 'hero', 'values');

        self::assertEquals(new AdminRequestOptions(true, '/back', 'hero', 'schema'), $options->withPanel('schema'));
    }

    #[Test]
    public function publicPageOptionsDefaults(): void
    {
        $options = new PublicPageOptions();

        self::assertFalse($options->includeCanvasStyles);
        self::assertTrue($options->grapesPageTitle);
        self::assertSame([], $options->htmlAttributes);
        self::assertSame('en', $options->defaultLocale);
    }
}
