<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Integration\Switches;

use Nowo\PageBuilderKitBundle\Html\PublicHtmlHardener;
use Nowo\PageBuilderKitBundle\Media\AssetUpload;
use Nowo\PageBuilderKitBundle\Media\AssetUploadHandler;
use Nowo\PageBuilderKitBundle\Media\PageBuilderAssetUploadStorageInterface;
use Nowo\PageBuilderKitBundle\Security\AllowAllPageBuilderKitAccessChecker;
use Nowo\PageBuilderKitBundle\Security\ConfigurablePageBuilderKitAccessChecker;
use Nowo\PageBuilderKitBundle\Security\PageBuilderKitAccessCheckerInterface;
use Nowo\PageBuilderKitBundle\Service\GrapesDocumentSanitizer;
use Nowo\PageBuilderKitBundle\Service\GrapesJsFrontendConfig;
use Nowo\PageBuilderKitBundle\Service\GrapesTwigRenderer;
use Nowo\PageBuilderKitBundle\Service\InlineContentFieldRenderer;
use Nowo\PageBuilderKitBundle\Service\PageRevisionStore;
use Nowo\PageBuilderKitBundle\Ui\PageBuilderKitPages;
use Nowo\PageBuilderKitBundle\Ui\PublicPageOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Exception\EnvNotFoundException;
use Symfony\Component\Filesystem\Filesystem;

use function assert;
use function base64_decode;

/**
 * Options written as `%env(...)%` on a real kernel (compiled and dumped, debug off): the value counts at run time, or the
 * build says that the option takes a literal.
 */
final class EnvSwitchesTest extends TestCase
{
    private const string SWITCH = '%env(bool:NOWO_TEST_SWITCH)%';

    private const string NUMBER = '%env(int:NOWO_TEST_SWITCH)%';

    protected function setUp(): void
    {
        (new Filesystem())->remove(SwitchesKernel::root());
    }

    protected function tearDown(): void
    {
        self::setVariable(null);
        (new Filesystem())->remove(SwitchesKernel::root());
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string|null, string}>
     */
    public static function refusals(): iterable
    {
        yield 'variable' => [['security' => ['allow_unauthenticated' => self::SWITCH]], null, 'test'];
        yield 'variable and access_checker' => [['security' => ['allow_unauthenticated' => self::SWITCH, 'access_checker' => 'app.checker']], null, 'test'];
        yield 'variable left by when@<env>' => [[], 'literal_overrides_variable', 'other'];
        yield 'variable set by when@<env>' => [[], 'variable_overrides_literal', 'variable'];
        yield 'parameter that holds a variable' => [[], 'parameter_variable', 'test'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('refusals')]
    public function testAllowUnauthenticatedRefusesAVariable(array $config, ?string $file, string $environment): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('"nowo_page_builder_kit.security.allow_unauthenticated" must be a literal true or false');
        $this->container($config, $file, $environment);
    }

    /**
     * @return iterable<string, array{string, string, class-string}>
     */
    public static function literals(): iterable
    {
        yield 'true replaces the variable' => ['literal_overrides_variable', 'on', AllowAllPageBuilderKitAccessChecker::class];
        yield 'false replaces the variable' => ['literal_overrides_variable', 'off', ConfigurablePageBuilderKitAccessChecker::class];
        yield 'other environment' => ['variable_overrides_literal', 'other', ConfigurablePageBuilderKitAccessChecker::class];
        yield 'parameter that holds false' => ['parameter_literal', 'test', ConfigurablePageBuilderKitAccessChecker::class];
        yield 'parameter that holds true' => ['parameter_literal', 'on', AllowAllPageBuilderKitAccessChecker::class];
    }

    /**
     * @param class-string $checker
     */
    #[DataProvider('literals')]
    public function testALiteralChoosesTheAccessChecker(string $file, string $environment, string $checker): void
    {
        self::assertInstanceOf($checker, $this->container([], $file, $environment)->get(PageBuilderKitAccessCheckerInterface::class));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function switches(): iterable
    {
        yield 'grapesjs.allow_scripts in GrapesDocumentSanitizer' => [['grapesjs' => ['allow_scripts' => self::SWITCH]], GrapesDocumentSanitizer::class, 'allowScripts'];
        yield 'grapesjs.allow_scripts in PublicHtmlHardener' => [['grapesjs' => ['allow_scripts' => self::SWITCH]], PublicHtmlHardener::class, 'allowScripts'];
        yield 'grapesjs.allow_scripts in GrapesJsFrontendConfig' => [['grapesjs' => ['allow_scripts' => self::SWITCH]], GrapesJsFrontendConfig::class, 'allowScripts'];
        yield 'grapesjs.allow_custom_code in GrapesJsFrontendConfig' => [['grapesjs' => ['allow_custom_code' => self::SWITCH]], GrapesJsFrontendConfig::class, 'allowCustomCode'];
        yield 'grapesjs.enabled in GrapesJsFrontendConfig' => [['grapesjs' => ['enabled' => self::SWITCH]], GrapesJsFrontendConfig::class, 'enabled'];
        yield 'grapesjs.compound_examples in GrapesJsFrontendConfig' => [['grapesjs' => ['compound_examples' => self::SWITCH]], GrapesJsFrontendConfig::class, 'compoundExamples'];
        yield 'grapesjs.a11y_helpers in GrapesJsFrontendConfig' => [['grapesjs' => ['a11y_helpers' => self::SWITCH]], GrapesJsFrontendConfig::class, 'a11yHelpers'];
        yield 'grapesjs.show_devices in GrapesJsFrontendConfig' => [['grapesjs' => ['show_devices' => self::SWITCH]], GrapesJsFrontendConfig::class, 'showDevices'];
        yield 'grapesjs.notice_on_unload in GrapesJsFrontendConfig' => [['grapesjs' => ['notice_on_unload' => self::SWITCH]], GrapesJsFrontendConfig::class, 'noticeOnUnload'];
        yield 'grapesjs.asset_embed_as_base64 in GrapesJsFrontendConfig' => [['grapesjs' => ['asset_embed_as_base64' => self::SWITCH]], GrapesJsFrontendConfig::class, 'assetEmbedAsBase64'];
        yield 'grapesjs.block_tokens in GrapesJsFrontendConfig' => [['grapesjs' => ['block_tokens' => self::SWITCH]], GrapesJsFrontendConfig::class, 'blockTokens'];
        yield 'grapesjs.twig.enabled in GrapesTwigRenderer' => [['grapesjs' => ['twig' => ['enabled' => self::SWITCH]]], GrapesTwigRenderer::class, 'enabled'];
        yield 'grapesjs.twig.enabled in GrapesJsFrontendConfig' => [['grapesjs' => ['twig' => ['enabled' => self::SWITCH]]], GrapesJsFrontendConfig::class, 'twigEnabled'];
        yield 'grapesjs.twig.strict_variables in GrapesTwigRenderer' => [['grapesjs' => ['twig' => ['strict_variables' => self::SWITCH]]], GrapesTwigRenderer::class, 'strictVariables'];
        yield 'grapesjs.twig.canvas_helpers in GrapesJsFrontendConfig' => [['grapesjs' => ['twig' => ['canvas_helpers' => self::SWITCH]]], GrapesJsFrontendConfig::class, 'twigCanvasHelpers'];
        yield 'grapesjs.assets_upload.enabled in AssetUploadHandler' => [['grapesjs' => ['assets_upload' => ['enabled' => self::SWITCH]]], AssetUploadHandler::class, 'enabled'];
        yield 'grapesjs.assets_upload.enabled in GrapesJsFrontendConfig' => [['grapesjs' => ['assets_upload' => ['enabled' => self::SWITCH]]], GrapesJsFrontendConfig::class, 'assetsUploadEnabled'];
        yield 'grapesjs.assets_upload.s3.private in the S3 storage' => [['grapesjs' => ['assets_upload' => ['enabled' => true, 'storage' => 's3', 's3' => ['helper_service' => 'app.s3_helper', 'private' => self::SWITCH]]]], PageBuilderAssetUploadStorageInterface::class, 'private'];
        yield 'revisions.enabled in PageRevisionStore' => [['revisions' => ['enabled' => self::SWITCH]], PageRevisionStore::class, 'enabled'];
        yield 'revisions.on_save in PageRevisionStore' => [['revisions' => ['on_save' => self::SWITCH]], PageRevisionStore::class, 'onSave'];
        yield 'revisions.on_publish in PageRevisionStore' => [['revisions' => ['on_publish' => self::SWITCH]], PageRevisionStore::class, 'onPublish'];
        yield 'web_ui.deep_links in PageBuilderKitPages' => [['web_ui' => ['deep_links' => self::SWITCH]], PageBuilderKitPages::class, 'deepLinks'];
        yield 'web_ui.list_key_link in PageBuilderKitPages' => [['web_ui' => ['list_key_link' => self::SWITCH]], PageBuilderKitPages::class, 'listKeyLink'];
        yield 'public.include_canvas_styles in PublicPageOptions' => [['public' => ['include_canvas_styles' => self::SWITCH]], PublicPageOptions::class, 'includeCanvasStyles'];
        yield 'public.grapes_page_title in PublicPageOptions' => [['public' => ['grapes_page_title' => self::SWITCH]], PublicPageOptions::class, 'grapesPageTitle'];
        yield 'public.field_modal.locale_tabs in InlineContentFieldRenderer' => [['public' => ['field_modal' => ['locale_tabs' => self::SWITCH]]], InlineContentFieldRenderer::class, 'localeTabs'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('switches')]
    public function testASwitchFollowsTheVariable(array $config, string $service, string $property): void
    {
        self::setVariable('0');
        self::assertFalse($this->property($config, $service, $property));
        self::setVariable('1');
        self::assertTrue($this->property($config, $service, $property), 'same container');
        self::setVariable('yess');
        self::assertFalse($this->property($config, $service, $property), 'text that is not a boolean');
        self::setVariable(null);
        $this->expectException(EnvNotFoundException::class);
        $this->property($config, $service, $property);
    }

    /**
     * Only a true value keeps the files of an upload private: an empty value or another text is a public file.
     */
    #[TestWith(['1', true])]
    #[TestWith(['true', true])]
    #[TestWith(['0', false])]
    #[TestWith(['false', false])]
    #[TestWith(['', false])]
    #[TestWith(['yess', false])]
    public function testAnUploadToS3IsPrivateOnlyWithATrueVariable(string $value, bool $private): void
    {
        self::setVariable($value);
        $container = $this->container(['grapesjs' => ['assets_upload' => ['enabled' => true, 'storage' => 's3', 's3' => ['helper_service' => 'app.s3_helper', 'private' => self::SWITCH]]]]);
        $storage   = $container->get(PageBuilderAssetUploadStorageInterface::class);
        $helper    = $container->get('app.s3_helper');
        assert($storage instanceof PageBuilderAssetUploadStorageInterface && $helper instanceof RecordingS3Helper);
        $file = SwitchesKernel::root() . '/pixel.gif';
        (new Filesystem())->dumpFile($file, base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7', true));

        $storage->storeUpload(new AssetUpload($file, 'pixel.gif', mimeType: 'image/gif'));

        self::assertSame([$private], $helper->private);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string, string}>
     */
    public static function numbers(): iterable
    {
        yield 'revisions.max_per_page in PageRevisionStore' => [['revisions' => ['max_per_page' => self::NUMBER]], PageRevisionStore::class, 'maxPerPage'];
        yield 'grapesjs.assets_upload.max_bytes in PageBuilderAssetUploadStorageInterface' => [['grapesjs' => ['assets_upload' => ['max_bytes' => self::NUMBER]]], PageBuilderAssetUploadStorageInterface::class, 'maxBytes'];
    }

    /**
     * @param array<string, mixed> $config
     */
    #[DataProvider('numbers')]
    public function testANumberFollowsTheVariable(array $config, string $service, string $property): void
    {
        self::setVariable('1');
        self::assertEquals(1, $this->property($config, $service, $property));
        self::setVariable('0');
        self::assertEquals(0, $this->property($config, $service, $property), 'same container');
    }

    /**
     * @param array<string, mixed> $config
     */
    private function property(array $config, string $service, string $property): mixed
    {
        $object = $this->container($config)->get($service);
        self::assertIsObject($object);

        return (new ReflectionProperty($object, $property))->getValue($object);
    }

    /**
     * Services of a fresh kernel. The container is built once per test, then read from its dump.
     *
     * @param array<string, mixed> $config
     */
    private function container(array $config, ?string $file = null, string $environment = 'test'): ContainerInterface
    {
        $kernel = new SwitchesKernel($config, $file, $environment);
        $kernel->boot();
        $container = $kernel->getContainer()->get('test.service_container');
        assert($container instanceof ContainerInterface);

        return $container;
    }

    private static function setVariable(?string $value): void
    {
        $_ENV['NOWO_TEST_SWITCH'] = $value; // @phpstan-ignore frankenphp.worker.noEnvMutation
    }
}
