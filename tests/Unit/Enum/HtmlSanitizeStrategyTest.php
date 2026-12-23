<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Enum;

use Nowo\PageBuilderKitBundle\Enum\HtmlSanitizeStrategy;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlSanitizeStrategy::class)]
final class HtmlSanitizeStrategyTest extends TestCase
{
    #[Test]
    public function valuesReturnsAllCaseValues(): void
    {
        self::assertSame(
            ['none', 'strip', 'allowlist', 'service'],
            HtmlSanitizeStrategy::values(),
        );
    }

    #[Test]
    public function casesMatchKnownStrategies(): void
    {
        self::assertSame(HtmlSanitizeStrategy::None, HtmlSanitizeStrategy::from('none'));
        self::assertSame(HtmlSanitizeStrategy::Strip, HtmlSanitizeStrategy::from('strip'));
        self::assertSame(HtmlSanitizeStrategy::Allowlist, HtmlSanitizeStrategy::from('allowlist'));
        self::assertSame(HtmlSanitizeStrategy::Service, HtmlSanitizeStrategy::from('service'));
    }
}
