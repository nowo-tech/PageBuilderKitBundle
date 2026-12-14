<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Unit\Ui;

use Nowo\PageBuilderKitBundle\Enum\PageBuilderCapability;
use Nowo\PageBuilderKitBundle\Enum\PageStatus;
use Nowo\PageBuilderKitBundle\Security\PageBuilderKitAccessCheckerInterface;
use Nowo\PageBuilderKitBundle\Tests\Support\PageFixtures;
use Nowo\PageBuilderKitBundle\Ui\AdminRequestOptions;
use Nowo\PageBuilderKitBundle\Ui\PageBuilderKitPageFactory;
use Nowo\PageBuilderKitBundle\Ui\PageBuilderKitPages;
use Nowo\UiKitBundle\View\Action;
use Nowo\UiKitBundle\View\Label;
use Nowo\UiKitBundle\View\SettingsSection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\Request;

use function array_map;
use function in_array;

/**
 * 2.2 host options of the admin pages: deep links (embed / return / section), content tabs, list key links.
 */
#[CoversClass(PageBuilderKitPageFactory::class)]
#[CoversClass(PageBuilderKitPages::class)]
final class PageBuilderKitPageFactoryHostOptionsTest extends TestCase
{
    #[Test]
    public function pagesExposeTheOptions(): void
    {
        $default = new PageBuilderKitPages();
        self::assertFalse($default->deepLinks());
        self::assertFalse($default->contentTabs());
        self::assertFalse($default->listKeyLink());
        self::assertNull($default->canvasAssetsTemplate());
        self::assertSame($default->layout(), $default->pageLayout(true));

        $pages = new PageBuilderKitPages('host/layout.html.twig', [], null, 'host/embed.html.twig', true, 'tabs', true, 'host/assets.html.twig');
        self::assertTrue($pages->deepLinks());
        self::assertTrue($pages->contentTabs());
        self::assertTrue($pages->listKeyLink());
        self::assertSame('host/assets.html.twig', $pages->canvasAssetsTemplate());
        self::assertSame('host/embed.html.twig', $pages->pageLayout(true));
        self::assertSame('host/layout.html.twig', $pages->pageLayout());
        self::assertSame('host/layout.html.twig', new PageBuilderKitPages('host/layout.html.twig', [], null, '')->pageLayout(true));
    }

    #[Test]
    public function requestOptionsFollowTheConfiguration(): void
    {
        $request = new Request(['embed' => '1', 'return' => '/admin', 'section' => 'hero', 'panel' => 'schema']);

        self::assertEquals(new AdminRequestOptions(), PageFixtures::factory()->requestOptions($request));
        $factory = PageFixtures::factory(new PageBuilderKitPages(null, [], null, null, true, 'tabs', false, 'a.html.twig'));
        self::assertEquals(new AdminRequestOptions(true, '/admin', 'hero', 'schema'), $factory->requestOptions($request));
        self::assertTrue($factory->contentTabs());
        self::assertSame('a.html.twig', $factory->canvasAssetsTemplate());
    }

    #[Test]
    public function theEmbeddedCanvasKeepsOnlyTheContentLink(): void
    {
        $page    = PageFixtures::page(1, 'home', PageStatus::Draft, 'grapesjs');
        $factory = PageFixtures::factory(new PageBuilderKitPages(null, [], null, 'embed.html.twig', true));

        $embedded = $factory->canvas($page, new AdminRequestOptions(true, null, 'hero'));
        self::assertSame(['admin.pages.content'], $this->labels($embedded->header->actions));
        self::assertSame('/admin_page_builder_content?pageKey=home&embed=1&section=hero', $embedded->header->actions[0]->href);
        self::assertNull($embedded->header->back);
        self::assertSame('admin.canvas.title_section', $this->key($embedded->header->title));
        self::assertSame(['%key%' => 'home', '%section%' => 'hero'], $embedded->header->title instanceof Label ? $embedded->header->title->params : null);
        self::assertSame('admin.canvas.section_hint', $this->key($embedded->header->intro));
        self::assertSame('embed.html.twig', $embedded->layout);
        self::assertSame(['data-testid' => 'pbk-canvas-page', 'data-pbk-embed' => '1'], $embedded->attributes);

        $back = $factory->canvas($page, new AdminRequestOptions(false, '/admin/site'));
        self::assertNotNull($back->header->back);
        self::assertSame('/admin/site', $back->header->back->href);
        self::assertSame('admin.back', $this->key($back->header->back->label));
        self::assertSame(['data-testid' => 'pbk-canvas-page'], $back->attributes);
        self::assertSame('admin.canvas.title', $this->key($back->header->title));
        self::assertSame('/admin_page_builder_list', $factory->canvas($page)->header->back?->href);
    }

    #[Test]
    public function aSectionDeepLinkHidesTheSchema(): void
    {
        $page    = PageFixtures::page(1, 'home', PageStatus::Draft, 'grapesjs');
        $factory = PageFixtures::factory(new PageBuilderKitPages(null, [], null, null, true));
        $content = $factory->content($page, new FormView(), new FormView(), true, true, new AdminRequestOptions(true, '/back', 'hero'), 'es');

        self::assertSame(['values'], $this->ids($content->sections));
        self::assertNull($content->current);
        self::assertNull($content->sections[0]->href);
        self::assertSame('admin.content.title_section', $this->key($content->header->title));
        self::assertSame('admin.content.section_hint', $this->key($content->header->intro));
        self::assertSame('/admin_page_builder_canvas?pageKey=home&embed=1&return=%2Fback&section=hero', $content->header->actions[0]->href);
        self::assertSame('/back', $content->header->back?->href);
    }

    #[Test]
    public function contentTabsPutValuesFirstAndHideUnusablePanels(): void
    {
        $page    = PageFixtures::page(1, 'home', PageStatus::Draft, 'grapesjs');
        $factory = PageFixtures::factory(new PageBuilderKitPages(null, [], null, null, false, 'tabs'));

        $values = $factory->content($page, new FormView(), new FormView(), true, true, new AdminRequestOptions(), 'en');
        self::assertSame(['values', 'schema'], $this->ids($values->sections));
        self::assertSame('values', $values->current);
        self::assertSame('admin.content.panel_values', $this->key($values->sections[0]->label));
        self::assertSame('/admin_page_builder_content?pageKey=home&locale=en&panel=values', $values->sections[0]->href);
        self::assertSame('/admin_page_builder_content?pageKey=home&locale=en&panel=schema', $values->sections[1]->href);
        self::assertSame('admin.content.values_hint', $this->key($values->header->intro));

        $schema = $factory->content($page, new FormView(), new FormView(), true, true, new AdminRequestOptions(panel: 'schema'));
        self::assertSame('schema', $schema->current);
        self::assertSame('admin.content.title_schema', $this->key($schema->header->title));
        self::assertSame('admin.content.schema_hint', $this->key($schema->header->intro));

        $onlyValues = $factory->content($page, null, new FormView(), false, true, new AdminRequestOptions(panel: 'schema'));
        self::assertSame(['values'], $this->ids($onlyValues->sections));
        self::assertSame('values', $onlyValues->current);

        $none = $factory->content($page, null, null, false, false);
        self::assertSame([], $none->sections);
        self::assertNull($none->current);

        self::assertSame('schema', PageBuilderKitPageFactory::contentPanel('values', true, false));
        self::assertNull(PageBuilderKitPageFactory::contentPanel(null, false, false));

        $default = PageFixtures::factory()->content($page, new FormView(), new FormView(), true, true);
        self::assertSame(['schema', 'values'], $this->ids($default->sections));
        self::assertNull($default->current);
        self::assertSame('admin.content.hint', $this->key($default->header->intro));
    }

    #[Test]
    public function theEmbeddedSeoPageHidesRevisionsAndCancel(): void
    {
        $page    = PageFixtures::page(1, 'home', PageStatus::Draft, 'grapesjs');
        $factory = PageFixtures::factory();

        $embedded = $factory->seo($page, new FormView(), new AdminRequestOptions(true));
        self::assertSame(['admin.pages.edit'], $this->labels($embedded->header->actions));
        self::assertSame('/admin_page_builder_canvas?pageKey=home&embed=1', $embedded->header->actions[0]->href);
        self::assertNull($embedded->cancelHref);
        self::assertNull($embedded->header->back);

        $returned = $factory->seo($page, new FormView(), new AdminRequestOptions(false, '/admin/site'));
        self::assertSame('/admin/site', $returned->cancelHref);
        self::assertSame('/admin_page_builder_list', $factory->seo($page, new FormView())->cancelHref);
    }

    #[Test]
    public function keyLinksPointAtTheMainEditor(): void
    {
        $grapes  = PageFixtures::page(1, 'home', PageStatus::Draft, 'grapesjs');
        $classic = PageFixtures::page(2, 'legacy', PageStatus::Draft, 'classic');
        $pages   = new PageBuilderKitPages(null, [], null, null, false, 'sections', true);

        self::assertSame([], PageFixtures::factory()->keyLinks([$grapes]));
        self::assertSame([
            'home'   => '/admin_page_builder_canvas?pageKey=home',
            'legacy' => '/admin_page_builder_content?pageKey=legacy',
        ], PageFixtures::factory($pages)->keyLinks([$grapes, $classic]));
        self::assertSame([
            'home'   => '/admin_page_builder_content?pageKey=home',
            'legacy' => '/admin_page_builder_content?pageKey=legacy',
        ], PageFixtures::factory($pages, $this->access(['content']))->keyLinks([$grapes, $classic]));
        self::assertSame([], PageFixtures::factory($pages, $this->access(['templates']))->keyLinks([$grapes]));
        self::assertSame('/admin_page_builder_content?pageKey=home&locale=es&panel=values&embed=1', PageFixtures::factory()->contentUrl('home', new AdminRequestOptions(true, panel: 'values'), 'es'));
    }

    /**
     * @param list<Action> $actions
     *
     * @return list<string>
     */
    private function labels(array $actions): array
    {
        return array_map(fn (Action $action): string => $this->key($action->label), $actions);
    }

    /**
     * @param list<SettingsSection> $sections
     *
     * @return list<string>
     */
    private function ids(array $sections): array
    {
        return array_map(static fn (SettingsSection $section): string => $section->id, $sections);
    }

    private function key(mixed $label): string
    {
        return $label instanceof Label ? $label->key : (string) $label;
    }

    /**
     * @param list<string> $capabilities
     */
    private function access(array $capabilities): PageBuilderKitAccessCheckerInterface
    {
        return new readonly class($capabilities) implements PageBuilderKitAccessCheckerInterface {
            /**
             * @param list<string> $capabilities
             */
            public function __construct(private array $capabilities)
            {
            }

            public function canAccess(): bool
            {
                return true;
            }

            public function canLayout(): bool
            {
                return in_array('layout', $this->capabilities, true);
            }

            public function canContent(): bool
            {
                return in_array('content', $this->capabilities, true);
            }

            public function canPublish(): bool
            {
                return in_array('publish', $this->capabilities, true);
            }

            public function canTemplates(): bool
            {
                return in_array('templates', $this->capabilities, true);
            }

            public function can(PageBuilderCapability|string $capability): bool
            {
                return in_array($capability instanceof PageBuilderCapability ? $capability->value : $capability, $this->capabilities, true);
            }
        };
    }
}
