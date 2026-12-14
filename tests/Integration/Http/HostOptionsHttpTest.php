<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Tests\Integration\Http;

use Nowo\PageBuilderKitBundle\Entity\BuilderPage;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Twig\Environment;

/**
 * 2.2 host options (PBK-ADMIN / PBK-PUBLIC) through the real kernel: deep links, content tabs, list key links, shared
 * locale layout, host loader, public page options and the field values endpoint.
 */
final class HostOptionsHttpTest extends AbstractHttpTestCase
{
    /**
     * @return array<string, mixed>
     */
    private function sectioned(): array
    {
        $grapes           = self::grapes('<section data-pbk-section="hero"><h1>{{ fields.hero_title }}</h1></section>');
        $grapes['fields'] = [
            ['key' => 'hero_title', 'type' => 'string', 'label' => 'Hero title', 'required' => true],
            ['key' => 'hero', 'type' => 'text', 'label' => 'Hero'],
            ['key' => 'footer_note', 'type' => 'string', 'label' => 'Footer'],
        ];
        $grapes['fieldValues'] = ['en' => ['hero_title' => 'Welcome', 'footer_note' => 'Bye'], 'es' => ['hero_title' => 'Hola', 'hero' => ['not' => 'scalar']]];

        return $grapes;
    }

    public function testDeepLinksAreIgnoredByDefault(): void
    {
        $this->boot();
        $this->page('alpha', $this->sectioned());
        $query = '?embed=1&return=%2Fadmin%2Fsite&section=hero';

        $canvas = (string) $this->request('GET', self::ADMIN . '/pages/alpha/canvas' . $query)->getContent();
        self::assertStringNotContainsString('data-pbk-embed', $canvas);
        self::assertStringNotContainsString('data-pbk-focus-section', $canvas);
        self::assertStringNotContainsString('/admin/site', $canvas);
        self::assertStringContainsString('data-pbk-locale-tab="es"', $canvas);
        self::assertStringContainsString('page-builder-canvas.js', $canvas);

        $content = (string) $this->request('GET', self::ADMIN . '/pages/alpha/content' . $query)->getContent();
        self::assertStringContainsString('footer_note', $content);
        self::assertStringNotContainsString('data-pbk-field-details', $content);

        $list = (string) $this->request('GET', self::ADMIN . '/pages')->getContent();
        self::assertStringNotContainsString('pbk-key-link', $list);
    }

    public function testEmbedReturnAndSectionDeepLinks(): void
    {
        $this->boot(['web_ui' => ['deep_links' => true], 'grapesjs' => ['embed_height' => '70vh', 'block_tokens' => true]]);
        $this->page('alpha', $this->sectioned());
        $query = '?embed=1&return=%2Fadmin%2Fsite&section=hero';

        $canvas = (string) $this->request('GET', self::ADMIN . '/pages/alpha/canvas' . $query)->getContent();
        self::assertStringContainsString('data-pbk-embed="1"', $canvas);
        self::assertStringContainsString('data-pbk-focus-section="hero"', $canvas);
        self::assertStringContainsString('pbk-canvas--embed', $canvas);
        self::assertStringContainsString('pbk-canvas--block-tokens', $canvas);
        self::assertStringContainsString('70vh', $canvas);
        self::assertStringContainsString('href="/admin/site"', $canvas);
        self::assertStringContainsString('content?embed=1&amp;return=/admin/site&amp;section=hero', $canvas);
        self::assertStringNotContainsString('/admin/page-builder/pages/alpha/seo', $canvas);

        $evil = (string) $this->request('GET', self::ADMIN . '/pages/alpha/canvas?return=%2F%2Fevil.test&section=..%2Fx')->getContent();
        self::assertStringNotContainsString('evil.test', $evil);
        self::assertStringNotContainsString('data-pbk-focus-section', $evil);

        $content = (string) $this->request('GET', self::ADMIN . '/pages/alpha/content' . $query)->getContent();
        self::assertStringContainsString('hero_title', $content);
        self::assertStringNotContainsString('footer_note', $content);
        self::assertStringNotContainsString('/content/schema', $content);
        self::assertStringContainsString('locale=es&amp;embed=1&amp;return=/admin/site&amp;section=hero', $content);

        // A section save merges onto the stored values and keeps the options on the redirect.
        $saved = $this->request('POST', self::ADMIN . '/pages/alpha/content?locale=en&embed=1&return=%2Fadmin%2Fsite&section=hero', [
            'action'      => 'save_values',
            '_csrf_token' => 'x',
            'fieldValues' => ['en' => ['hero_title' => 'Hi', 'hero' => 'Body']],
        ]);
        self::assertSame(302, $saved->getStatusCode());
        self::assertStringContainsString('embed=1', (string) $saved->headers->get('Location'));
        self::assertStringContainsString('section=hero', (string) $saved->headers->get('Location'));
        $this->em->clear();
        $page = $this->em->getRepository(BuilderPage::class)->findOneBy(['pageKey' => 'alpha']);
        self::assertInstanceOf(BuilderPage::class, $page);
        $values = $page->getDocument()?->getStructure()['fieldValues']['en'] ?? [];
        self::assertSame('Hi', $values['hero_title'] ?? null);
        self::assertSame('Bye', $values['footer_note'] ?? null, 'fields outside the section are kept');

        $rejected = $this->request('POST', self::ADMIN . '/pages/alpha/content?embed=1', ['action' => 'save_values', '_csrf_token' => 'rejected']);
        self::assertStringContainsString('embed=1', (string) $rejected->headers->get('Location'));
        $schema = $this->request('POST', self::ADMIN . '/pages/alpha/content/schema?embed=1&return=%2Fadmin', ['_csrf_token' => 'rejected']);
        self::assertStringContainsString('embed=1&return=/admin', (string) $schema->headers->get('Location'));
        self::assertStringNotContainsString('panel=', (string) $schema->headers->get('Location'));

        $seo = (string) $this->request('GET', self::ADMIN . '/pages/alpha/seo?embed=1&return=%2Fadmin%2Fsite')->getContent();
        self::assertStringContainsString('data-pbk-embed="1"', $seo);
        self::assertStringContainsString('seo?locale=es&amp;embed=1&amp;return=/admin/site', $seo);
        $seoSaved = $this->request('POST', self::ADMIN . '/pages/alpha/seo?embed=1', ['builder_page_seo' => ['title' => 'Alpha', 'slug' => 'alpha', 'robots' => 'index,follow', '_token' => 'accepted']]);
        self::assertSame(302, $seoSaved->getStatusCode());
        self::assertStringContainsString('embed=1', (string) $seoSaved->headers->get('Location'));
    }

    public function testContentTabsAndListKeyLinks(): void
    {
        $this->boot(['web_ui' => ['content_panels' => 'tabs', 'list_key_link' => true]]);
        $this->page('alpha', $this->sectioned());
        $this->page('legacy', self::classic());

        $values = (string) $this->request('GET', self::ADMIN . '/pages/alpha/content')->getContent();
        self::assertStringContainsString('panel=values', $values);
        self::assertStringContainsString('panel=schema', $values);
        self::assertStringContainsString('data-pbk-field-details', $values);
        self::assertStringContainsString('[[fields.hero_title]]', $values);
        self::assertStringContainsString('data-pbk-required', $values);

        $schema = (string) $this->request('GET', self::ADMIN . '/pages/alpha/content?panel=schema')->getContent();
        self::assertStringContainsString('/content/schema', $schema);
        self::assertStringNotContainsString('data-pbk-field-details', $schema);
        $redirect = $this->request('POST', self::ADMIN . '/pages/alpha/content/schema', ['_csrf_token' => 'rejected']);
        self::assertStringContainsString('panel=schema', (string) $redirect->headers->get('Location'));

        $list = (string) $this->request('GET', self::ADMIN . '/pages')->getContent();
        self::assertStringContainsString('href="/admin/page-builder/pages/alpha/canvas" data-testid="pbk-key-link"', $list);
        self::assertStringContainsString('href="/admin/page-builder/pages/legacy/content" data-testid="pbk-key-link"', $list);
    }

    public function testSharedLocaleLayoutAndHostLoader(): void
    {
        $this->boot([
            'grapesjs' => ['locale_layout' => 'shared', 'loader' => 'host'],
            'web_ui'   => ['canvas_assets_template' => '@PbkTest/canvas_assets.html.twig'],
        ]);
        $grapes                  = self::grapes('<p>Shared</p>');
        $grapes['localeContent'] = ['es' => ['html' => '<p>Fork</p>', 'css' => '', 'grapes' => []]];
        $this->page('alpha', $grapes, true);

        $canvas = (string) $this->request('GET', self::ADMIN . '/pages/alpha/canvas')->getContent();
        self::assertStringContainsString('data-pbk-locale-layout="shared"', $canvas);
        self::assertStringContainsString('data-pbk-shared-layout-hint', $canvas);
        self::assertStringNotContainsString('data-pbk-locale-tab=', $canvas);
        self::assertStringContainsString('host-canvas-stylesheets', $canvas);
        self::assertStringContainsString('host-canvas-scripts', $canvas);
        self::assertStringNotContainsString('grapes.min.css', $canvas);
        self::assertStringNotContainsString('js/page-builder-canvas.js', $canvas);
        self::assertStringContainsString('page-builder.css', $canvas);

        $public = (string) $this->request('GET', '/p/alpha?_locale=es')->getContent();
        self::assertStringNotContainsString('Fork', $public);

        $saved = $this->decode($this->request('POST', self::ADMIN . '/pages/alpha/document', [], ['X-CSRF-TOKEN' => 'x'], ['structure' => $grapes, 'widgetPropsByLocale' => []]));
        self::assertTrue($saved['ok'] ?? false);
        $this->em->clear();
        $page = $this->em->getRepository(BuilderPage::class)->findOneBy(['pageKey' => 'alpha']);
        self::assertInstanceOf(BuilderPage::class, $page);
        self::assertSame([], $page->getDocument()?->getStructure()['localeContent'] ?? null);
    }

    public function testPublicPageOptionsAndTheFieldValuesEndpoint(): void
    {
        $this->boot([
            'grapesjs' => ['canvas_styles' => ['/css/site.css']],
            'public'   => [
                'include_canvas_styles' => true,
                'grapes_page_title'     => false,
                'html_attributes'       => ['data-theme' => 'light"x', 'data-ready' => true, 'class' => null],
                'field_modal'           => ['locale_tabs' => true],
            ],
        ]);
        $this->page('alpha', $this->sectioned(), true);
        $this->page('legacy', self::classic(), true);

        $public = (string) $this->request('GET', '/p/alpha')->getContent();
        self::assertStringContainsString('<html lang="en" data-theme="light&quot;x" data-ready>', $public);
        self::assertStringContainsString('<link rel="stylesheet" href="/css/site.css">', $public);
        self::assertStringContainsString('pbk-public--grapes', $public);
        self::assertStringContainsString('pbk-page pbk-page--grapes', $public);
        self::assertStringNotContainsString('pbk-page__header', $public);
        self::assertStringContainsString('pbk-page__header', (string) $this->request('GET', '/p/legacy')->getContent(), 'classic pages keep the title');

        self::assertInstanceOf(AdminHttpKernel::class, $this->kernel);
        $container = $this->kernel->getContainer()->get('test.service_container');
        self::assertInstanceOf(ContainerInterface::class, $container);
        $twig = $container->get('twig');
        self::assertInstanceOf(Environment::class, $twig);
        $field = $twig->createTemplate("{{ nowo_page_builder_field('alpha', 'hero_title', {locale: 'es'}) }}")->render([]);
        self::assertStringContainsString('data-pbk-locale-tabs', $field);
        self::assertStringContainsString('data-pbk-locale-tab="en"', $field);
        self::assertStringContainsString('role="tablist" focusgroup="tablist nomemory"', $field);
        self::assertMatchesRegularExpression('/role="tab" id="pbk-field-tab-es"[^>]*aria-selected="true" tabindex="0" focusgroupstart data-pbk-locale-tab="es"/', $field);
        self::assertMatchesRegularExpression('/role="tab" id="pbk-field-tab-en"[^>]*aria-selected="false" tabindex="-1" data-pbk-locale-tab="en"/', $field);
        self::assertStringContainsString('data-pbk-modal-body role="tabpanel" aria-labelledby="pbk-field-tab-es"', $field);
        self::assertStringNotContainsString('aria-current', $field);

        $values = $this->decode($this->request('GET', self::ADMIN . '/pages/alpha/fields/hero_title'));
        self::assertSame(['en' => 'Welcome', 'es' => 'Hola'], $values['values']);
        self::assertSame(['en', 'es'], $values['locales']);
        self::assertSame(['en' => null, 'es' => ''], $this->decode($this->request('GET', self::ADMIN . '/pages/alpha/fields/hero'))['values'], 'a missing value answers null (the stored non-scalar value is normalised on save)');
        $response = $this->request('GET', self::ADMIN . '/pages/alpha/fields/hero_title');
        self::assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        self::assertSame(404, $this->request('GET', self::ADMIN . '/pages/ghost/fields/hero_title')->getStatusCode());
        self::assertSame(['en' => null, 'es' => null], $this->decode($this->request('GET', self::ADMIN . '/pages/' . $this->page('blank')->getPageKey() . '/fields/x'))['values'], 'a page without a document');
    }

    public function testTheFieldValuesEndpointNeedsTheLocaleTabsOption(): void
    {
        $this->boot(['public' => ['include_canvas_styles' => true]]);
        $this->page('alpha', $this->sectioned(), true);

        self::assertSame(404, $this->request('GET', self::ADMIN . '/pages/alpha/fields/hero_title')->getStatusCode());
        $public = (string) $this->request('GET', '/p/alpha')->getContent();
        self::assertStringNotContainsString('cdn.jsdelivr.net', $public, 'no framework CDN fallback on the public page');
    }

    public function testTheFieldSaveRefusesAStaleOriginal(): void
    {
        $this->boot(['public' => ['field_modal' => ['locale_tabs' => true]]]);
        $this->page('alpha', $this->sectioned(), true);
        $url = self::ADMIN . '/pages/alpha/fields/hero_title';

        $stale = $this->request('POST', $url, [], ['X-CSRF-TOKEN' => 'x'], ['locale' => 'es', 'value' => 'Buenas', 'original' => 'Ola']);
        self::assertSame(409, $stale->getStatusCode());
        self::assertSame(['es.hero_title'], $this->decode($stale)['fields'] ?? null);
        self::assertSame('Hola', $this->decode($this->request('GET', $url))['values']['es'] ?? null, 'the stale save changed nothing');

        $saved = $this->request('POST', $url, [], ['X-CSRF-TOKEN' => 'x'], ['locale' => 'es', 'value' => 'Buenas', 'original' => 'Hola']);
        self::assertSame(200, $saved->getStatusCode());
        self::assertSame('Buenas', $this->decode($this->request('GET', $url))['values']['es'] ?? null);

        $again = $this->request('POST', $url, [], ['X-CSRF-TOKEN' => 'x'], ['locale' => 'es', 'value' => 'Buenas', 'original' => 'Hola']);
        self::assertSame(200, $again->getStatusCode(), 'a repeated save of the stored value is not a conflict');
        $fresh = $this->request('POST', $url, [], ['X-CSRF-TOKEN' => 'x'], ['locale' => 'en', 'value' => 'Hi', 'original' => null]);
        self::assertSame(409, $fresh->getStatusCode(), 'a locale loaded empty but saved meanwhile');
        self::assertSame(200, $this->request('POST', $url, [], ['X-CSRF-TOKEN' => 'x'], ['locale' => 'en', 'value' => 'Hi'])->getStatusCode(), 'without original: 2.2 behaviour');
    }

    public function testTheFieldValuesEndpointNeedsTheContentCapability(): void
    {
        $this->boot(['security' => ['allow_unauthenticated' => false, 'access_roles' => ['ROLE_PB_ADMIN']], 'public' => ['field_modal' => ['locale_tabs' => true]]]);
        $this->page('alpha', $this->sectioned());

        self::assertContains($this->request('GET', self::ADMIN . '/pages/alpha/fields/hero_title')->getStatusCode(), [401, 403, 302]);
    }
}
