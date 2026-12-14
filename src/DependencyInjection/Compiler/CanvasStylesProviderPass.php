<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\DependencyInjection\Compiler;

use LogicException;
use Nowo\PageBuilderKitBundle\Grapes\CanvasStylesProviderInterface;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

use function is_string;
use function sprintf;

/**
 * Checks `grapesjs.canvas_styles_provider` (2.2): the service exists and its class implements
 * {@see CanvasStylesProviderInterface}, so a wrong id fails the build with the option name instead of a TypeError at
 * the first canvas render. A service built by a factory (class known only at run time) is accepted as is.
 */
final class CanvasStylesProviderPass implements CompilerPassInterface
{
    /** Container parameter holding the configured service id (null: no provider). */
    public const string PARAMETER = 'nowo_page_builder_kit.grapesjs.canvas_styles_provider';

    public function process(ContainerBuilder $container): void
    {
        $id = $container->hasParameter(self::PARAMETER) ? $container->getParameter(self::PARAMETER) : null;
        if (!is_string($id) || $id === '') {
            return;
        }

        if (!$container->has($id)) {
            throw new LogicException(sprintf('nowo_page_builder_kit.grapesjs.canvas_styles_provider is "%s", which is not a service.', $id));
        }

        $definition = $container->findDefinition($id);
        $class      = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);
        if (!is_string($class) || $definition->getFactory() !== null || $definition->isSynthetic()) {
            return;
        }

        $reflection = $container->getReflectionClass($class, false);
        if (!$reflection instanceof ReflectionClass || !$reflection->implementsInterface(CanvasStylesProviderInterface::class)) {
            throw new LogicException(sprintf('nowo_page_builder_kit.grapesjs.canvas_styles_provider is "%s" (%s), which does not implement "%s".', $id, $class, CanvasStylesProviderInterface::class));
        }
    }
}
