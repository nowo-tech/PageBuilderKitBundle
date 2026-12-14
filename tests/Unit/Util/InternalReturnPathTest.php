<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Util;

use Nowo\PageBuilderKitBundle\Util\InternalReturnPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function str_repeat;

final class InternalReturnPathTest extends TestCase
{
    #[Test]
    public function acceptsInternalPaths(): void
    {
        self::assertSame('/', InternalReturnPath::sanitize('/'));
        self::assertSame('/admin/pages?tab=1&x=%2F#top', InternalReturnPath::sanitize('/admin/pages?tab=1&x=%2F#top'));
        $long = '/' . str_repeat('a', InternalReturnPath::MAX_LENGTH - 1);
        self::assertSame($long, InternalReturnPath::sanitize($long));
    }

    /** @return iterable<string, array{mixed}> */
    public static function refused(): iterable
    {
        yield 'null' => [null];
        yield 'array' => [['/admin']];
        yield 'empty' => [''];
        yield 'relative' => ['admin/pages'];
        yield 'scheme-relative' => ['//evil.test/x'];
        yield 'backslash host' => ['/\\evil.test'];
        yield 'backslash later' => ['/admin\\x'];
        yield 'absolute url' => ['https://evil.test/'];
        yield 'javascript' => ['javascript:alert(1)'];
        yield 'space' => ['/admin pages'];
        yield 'tab' => ["/\t/evil.test"];
        yield 'newline' => ["/admin\n"];
        yield 'nul' => ["/admin\0"];
        yield 'non-ascii' => ['/pägina'];
        yield 'too long' => ['/' . str_repeat('a', InternalReturnPath::MAX_LENGTH)];
    }

    #[Test]
    #[DataProvider('refused')]
    public function refusesEverythingElse(mixed $raw): void
    {
        self::assertNull(InternalReturnPath::sanitize($raw));
    }
}
