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
        // 2.2.1: dots inside a segment, and dot segments after ? or #, are not path traversal.
        self::assertSame('/admin/.well-known/x..y/v1.2', InternalReturnPath::sanitize('/admin/.well-known/x..y/v1.2'));
        self::assertSame('/admin?next=../x#./y', InternalReturnPath::sanitize('/admin?next=../x#./y'));
        self::assertSame('/admin/%252e%252e/x', InternalReturnPath::sanitize('/admin/%252e%252e/x'));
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
        yield 'dot segment' => ['/admin/./pages'];
        yield 'dot-dot segment' => ['/admin/../../logout'];
        yield 'trailing dot-dot' => ['/admin/..'];
        yield 'encoded dot' => ['/admin/%2e/pages'];
        yield 'encoded dot-dot upper' => ['/admin/%2E%2E/logout'];
        yield 'mixed dot-dot' => ['/admin/.%2e/logout'];
        yield 'dot-dot before query' => ['/admin/..?x=1'];
        yield 'too long' => ['/' . str_repeat('a', InternalReturnPath::MAX_LENGTH)];
    }

    #[Test]
    #[DataProvider('refused')]
    public function refusesEverythingElse(mixed $raw): void
    {
        self::assertNull(InternalReturnPath::sanitize($raw));
    }
}
