<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\DependencyInjection\Compiler;

use LogicException;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\CanvasStylesProviderPass;
use Nowo\PageBuilderKitBundle\Tests\Fixtures\Grapes\TestCanvasStyles;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

#[CoversClass(CanvasStylesProviderPass::class)]
final class CanvasStylesProviderPassTest extends TestCase
{
    #[Test]
    public function doesNothingWithoutAProvider(): void
    {
        $container = new ContainerBuilder();
        new CanvasStylesProviderPass()->process($container);

        $container->setParameter(CanvasStylesProviderPass::PARAMETER, null);
        new CanvasStylesProviderPass()->process($container);

        self::assertFalse($container->has('app.styles'));
    }

    #[Test]
    public function acceptsAnImplementationAnAliasAFactoryAndASyntheticService(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter('app.styles.class', TestCanvasStyles::class);
        $container->setDefinition('app.styles', new Definition('%app.styles.class%'));
        $container->setAlias('app.styles_alias', 'app.styles');
        $container->setDefinition('app.factory', new Definition(stdClass::class)->setFactory([TestCanvasStyles::class, 'create']));
        $container->setDefinition('app.synthetic', new Definition(stdClass::class)->setSynthetic(true));

        foreach (['app.styles', 'app.styles_alias', 'app.factory', 'app.synthetic'] as $id) {
            $container->setParameter(CanvasStylesProviderPass::PARAMETER, $id);
            new CanvasStylesProviderPass()->process($container);
        }

        $container->setDefinition(TestCanvasStyles::class, new Definition());
        $container->setParameter(CanvasStylesProviderPass::PARAMETER, TestCanvasStyles::class);
        new CanvasStylesProviderPass()->process($container);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function refusesAMissingService(): void
    {
        $container = new ContainerBuilder();
        $container->setParameter(CanvasStylesProviderPass::PARAMETER, 'app.missing');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('"app.missing", which is not a service');
        new CanvasStylesProviderPass()->process($container);
    }

    #[Test]
    public function refusesAServiceThatIsNotAProvider(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.other', new Definition(stdClass::class));
        $container->setParameter(CanvasStylesProviderPass::PARAMETER, 'app.other');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('does not implement');
        new CanvasStylesProviderPass()->process($container);
    }

    #[Test]
    public function refusesAnUnknownClass(): void
    {
        $container = new ContainerBuilder();
        $container->setDefinition('app.ghost', new Definition('App\\Missing\\Ghost'));
        $container->setParameter(CanvasStylesProviderPass::PARAMETER, 'app.ghost');

        $this->expectException(LogicException::class);
        new CanvasStylesProviderPass()->process($container);
    }
}
