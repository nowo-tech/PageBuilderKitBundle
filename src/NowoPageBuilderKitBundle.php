<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle;

use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\AfterCommitMiddlewarePass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\AssetStoragePortsPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\CanvasStylesProviderPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\CsrfProtectionPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\GrapesBlockPackPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\PageBuilderEntityManagerPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\PageBuilderMappingDriverPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\PageBuilderPrivateEntityManagerPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\PageBuilderRemovedPortsPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\TwigPathsPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\WidgetPackPass;
use Nowo\PageBuilderKitBundle\DependencyInjection\Compiler\WidgetTypePass;
use Nowo\PageBuilderKitBundle\DependencyInjection\NowoPageBuilderKitExtension;
use Nowo\PageBuilderKitBundle\Locale\BuilderLocales;
use Nowo\PageBuilderKitBundle\Locale\BuilderLocalesLegacyBinding;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class NowoPageBuilderKitBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new TwigPathsPass());
        $container->addCompilerPass(new WidgetTypePass());
        $container->addCompilerPass(new WidgetPackPass());
        $container->addCompilerPass(new GrapesBlockPackPass());
        $container->addCompilerPass(new CsrfProtectionPass());
        // 2.0 (W1-1): the ports removed in 2.0 fail the build, before any pass drops a definition (1000) and once the
        // #[AsDecorator] attributes and autoconfigured tags are applied (99).
        $container->addCompilerPass(new PageBuilderRemovedPortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1000);
        $container->addCompilerPass(new PageBuilderRemovedPortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 99);
        // 1.15: the asset storage port (storage=service class; host definitions are loaded here). 2.0: at 1000, before
        // Symfony's ResolveClassPass, so a configured storage that cannot be loaded gets a message naming the port.
        $container->addCompilerPass(new AssetStoragePortsPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1000);
        // 2.2: grapesjs.canvas_styles_provider names a service implementing CanvasStylesProviderInterface.
        $container->addCompilerPass(new CanvasStylesProviderPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 1000);

        // Before DoctrineBundle's MiddlewaresPass: the after-commit middleware on the bundle connection only (1.14).
        $container->addCompilerPass(new AfterCommitMiddlewarePass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);

        // The private manager (2.0: the only mode with transaction: bundle and no dedicated manager), its source and its
        // middleware's connection.
        $container->addCompilerPass(new PageBuilderPrivateEntityManagerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);

        // Before the mapping passes: a clear error for an unknown doctrine.entity_manager (1.14).
        $container->addCompilerPass(new PageBuilderEntityManagerPass(checkOnly: true), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);

        // On doctrine.entity_manager when set, else the default entity manager. 1.16: attribute mapping (default) or the
        // shipped XML mapping (doctrine.mapping_type: xml).
        $container->addCompilerPass(new PageBuilderMappingDriverPass(__DIR__ . '/Entity'));

        // After the mapping pass above (and DoctrineBundle's auto_mapping): keep the entities on one manager (1.14).
        $container->addCompilerPass(new PageBuilderEntityManagerPass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, -10);
    }

    public function boot(): void
    {
        if ($this->container?->has(BuilderLocales::class) === true
            && $this->container->has(BuilderLocalesLegacyBinding::class)) {
            /** @var BuilderLocales $locales */
            $locales = $this->container->get(BuilderLocales::class);
            /** @var BuilderLocalesLegacyBinding $binding */
            $binding = $this->container->get(BuilderLocalesLegacyBinding::class);
            $binding->bind($locales);
        }
    }

    public function getContainerExtension(): ExtensionInterface
    {
        if (!$this->extension instanceof ExtensionInterface) {
            // @igor-ignore - Boot-time Symfony Bundle extension cache (not request state).
            $this->extension = new NowoPageBuilderKitExtension();
        }

        return $this->extension;
    }
}
