<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Html;

use Nowo\PageBuilderKitBundle\Html\HtmlAttributes;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;

final class HtmlAttributesTest extends TestCase
{
    #[Test]
    public function acceptsOnlySafeNames(): void
    {
        foreach (['data-theme', 'data-x', 'data-a.b_c-1', 'aria-label', 'class', 'dir', 'translate'] as $name) {
            self::assertTrue(HtmlAttributes::isSafeName($name), $name);
        }
        foreach (['onload', 'style', 'lang', 'Data-x', 'data-', 'data-x-', 'xmlns:x', 'aria-', 'class ', 0, null] as $name) {
            self::assertFalse(HtmlAttributes::isSafeName($name), (string) $name);
        }
    }

    #[Test]
    public function listsInvalidNamesAndValues(): void
    {
        $attributes = ['class' => 'a', 'onclick' => 'x', 7 => 'y', 'data-a' => ['no'], 'data-b' => new stdClass(), 'data-c' => 1.5, 'data-d' => null, 'data-e' => true];

        self::assertSame(['onclick', '7'], HtmlAttributes::invalidNames($attributes));
        self::assertSame(['data-a', 'data-b'], HtmlAttributes::invalidValues($attributes));
    }

    #[Test]
    public function rendersEscapedAttributes(): void
    {
        self::assertSame('', HtmlAttributes::render([]));
        self::assertSame(
            ' class="a &quot;b&quot; &lt;c&gt; &amp; &#039;d&#039;" data-on data-empty data-n="3" data-f="1.5"',
            HtmlAttributes::render([
                'class'      => 'a "b" <c> & \'d\'',
                'data-on'    => true,
                'data-off'   => false,
                'data-null'  => null,
                'data-empty' => '',
                'data-n'     => 3,
                'data-f'     => 1.5,
                'data-list'  => ['x'],
                'onload'     => 'alert(1)',
            ]),
        );
    }
}
