<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Fixtures\Grapes;

use Nowo\PageBuilderKitBundle\Grapes\CanvasStylesProviderInterface;

/**
 * Canvas styles provider of the tests (2.2 `grapesjs.canvas_styles_provider`).
 */
final class TestCanvasStyles implements CanvasStylesProviderInterface
{
    public static function create(): self
    {
        return new self();
    }

    public function styles(): array
    {
        return ['/build/host-canvas.css'];
    }
}
