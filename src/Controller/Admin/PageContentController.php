<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Controller\Admin;

use InvalidArgumentException;
use Nowo\PageBuilderKitBundle\Entity\BuilderPage;
use Nowo\PageBuilderKitBundle\Enum\ContentFieldType;
use Nowo\PageBuilderKitBundle\Form\ContentSchemaAddType;
use Nowo\PageBuilderKitBundle\Form\ContentSchemaRemoveType;
use Nowo\PageBuilderKitBundle\Form\ContentValuesType;
use Nowo\PageBuilderKitBundle\Locale\BuilderLocales;
use Nowo\PageBuilderKitBundle\Media\AssetUploadHandler;
use Nowo\PageBuilderKitBundle\Repository\BuilderPageRepository;
use Nowo\PageBuilderKitBundle\Security\PageBuilderKitAccessGuard;
use Nowo\PageBuilderKitBundle\Service\ContentFieldsNormalizer;
use Nowo\PageBuilderKitBundle\Service\ContentFieldsService;
use Nowo\PageBuilderKitBundle\Service\DocumentNormalizer;
use Nowo\PageBuilderKitBundle\Service\PageStaleEditException;
use Nowo\PageBuilderKitBundle\Ui\AdminRequestOptions;
use Nowo\PageBuilderKitBundle\Ui\PageBuilderKitPageFactory;
use Nowo\PageBuilderKitBundle\Util\ContentSectionFilter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

use function array_column;
use function array_filter;
use function array_map;
use function array_values;
use function explode;
use function in_array;
use function is_array;
use function is_string;
use function trim;

final class PageContentController extends AbstractController
{
    use TranslatesFlashes;

    public function __construct(
        private readonly BuilderPageRepository $pageRepository,
        private readonly BuilderLocales $builderLocales,
        private readonly DocumentNormalizer $documentNormalizer,
        private readonly ContentFieldsNormalizer $contentFieldsNormalizer,
        private readonly ContentFieldsService $contentFieldsService,
        private readonly PageBuilderKitAccessGuard $accessGuard,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly AssetUploadHandler $assetUploadHandler,
        private readonly PageBuilderKitPageFactory $pageFactory,
    ) {
    }

    #[Route(
        '/pages/{pageKey}/content',
        name: 'admin_page_builder_content',
        requirements: ['pageKey' => '[a-z0-9_-]+'],
        methods: ['GET', 'POST'],
    )]
    public function edit(string $pageKey, Request $request): Response
    {
        $page = $this->pageRepository->findOneByPageKey($pageKey);
        if (!$page instanceof BuilderPage) {
            throw $this->createNotFoundException();
        }

        $structure = $this->documentNormalizer->normalize($page->getDocument()?->getStructure() ?? []);
        $schema    = $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []);
        $values    = $this->contentFieldsNormalizer->normalizeValues($structure['fieldValues'] ?? [], $schema);
        $locales   = $this->builderLocales->getAll();
        $active    = is_string($request->query->get('locale'))
            ? $request->query->get('locale')
            : $this->builderLocales->getDefault();
        if (!in_array($active, $locales, true)) {
            $active = $this->builderLocales->getDefault();
        }

        // 2.2: deep links (web_ui.deep_links: embed, return, section) and the panel (web_ui.content_panels: tabs),
        // kept by the form action and the redirects.
        $options = $this->pageFactory->requestOptions($request);
        $back    = ['pageKey' => $pageKey, 'locale' => $active] + ($options->panel !== null ? ['panel' => $options->panel] : []) + $options->query();

        if ($request->isMethod('POST') && $request->request->get('action') === 'save_values') {
            if (!$this->validCsrf($request)) {
                $this->addFlash('danger', 'admin.content.invalid_csrf');

                return $this->redirectToRoute('admin_page_builder_content', $back);
            }

            // 1.17 (REQ-RUNTIME-003): only the editor's intent goes to the service, which merges it onto the values
            // and schema read under the page lock (another editor's save in the meantime is kept).
            /** @var array<string, mixed> $postedRaw */
            $postedRaw = $request->request->all('fieldValues');
            $posted    = [];
            foreach ($postedRaw as $locale => $bag) {
                if (is_string($locale) && in_array($locale, $locales, true) && is_array($bag)) {
                    /* @var array<string, mixed> $bag */
                    $posted[$locale] = $bag;
                }
            }

            $originals = [];
            foreach ($request->request->all('fieldOriginals') as $locale => $bag) {
                if (is_string($locale) && in_array($locale, $locales, true)) {
                    $originals[$locale] = $this->strings($bag);
                }
            }

            $labels         = $this->strings($request->request->all('fieldLabels')[$active] ?? []);
            $labelOriginals = $this->strings($request->request->all('labelOriginals')[$active] ?? []);

            try {
                $this->contentFieldsService->mergeValues($page, $posted, $originals, $active, $labels, $labelOriginals);
                $this->addFlash('success', 'admin.content.saved');
            } catch (PageStaleEditException) {
                // 1.18 (REQ-RUNTIME-003 rule 4): another editor saved one of these fields to another value; nothing was written.
                $this->addFlash('danger', 'admin.stale_edit');
            } catch (InvalidArgumentException $exception) {
                $this->addFlash('danger', $exception->getMessage());
            }

            return $this->redirectToRoute('admin_page_builder_content', $back);
        }

        $defaultLocale = $this->builderLocales->getDefault();
        $schemaView    = [];
        foreach ($schema as $field) {
            $field['display_label'] = $this->contentFieldsNormalizer->resolveLabel($field, $active, $defaultLocale);
            $schemaView[]           = $field;
        }
        if ($options->section !== null) {
            // 2.2 section deep link: only the fields of that section (key = prefix or prefix_*); the values form posts
            // only them and the service merges them onto the stored values (other fields are kept).
            $schemaView = ContentSectionFilter::filterSchema($schemaView, $options->section);
            $keep       = array_column($schemaView, 'key');
            $schema     = array_values(array_filter($schema, static fn (array $field): bool => in_array($field['key'], $keep, true)));
        }

        $referencePages = [];
        foreach ($this->pageRepository->findAllOrdered() as $listed) {
            $referencePages[] = $listed->getPageKey();
        }

        $assetUploadEnabled = $this->assetUploadHandler->isEnabled();

        /** @var array<string, FormView> $removeForms */
        $removeForms  = [];
        $schemaAction = $this->generateUrl('admin_page_builder_content_schema', ['pageKey' => $pageKey] + $options->query(false));
        foreach ($schemaView as $field) {
            $key               = $field['key'];
            $removeForms[$key] = $this->createForm(ContentSchemaRemoveType::class, [
                'schema_action' => 'remove',
                'key'           => $key,
            ], [
                'action' => $schemaAction,
                'method' => 'POST',
            ])->createView();
        }

        $valuesForm = null;
        if ($this->accessGuard->checker()->canContent() && $schemaView !== []) {
            $valuesForm = $this->createForm(ContentValuesType::class, null, [
                'schema'          => $schemaView,
                'locale'          => $active,
                'values'          => $values[$active] ?? [],
                'originals'       => $this->contentFieldsService->valueFingerprints($schema, $values[$active] ?? []),
                'reference_pages' => $referencePages,
                'action'          => $this->generateUrl('admin_page_builder_content', [
                    'pageKey' => $pageKey,
                    'locale'  => $active,
                ] + $options->query()),
                'method' => 'POST',
            ])->createView();
        }

        $canSchema     = $this->accessGuard->checker()->canLayout();
        $canValues     = $this->accessGuard->checker()->canContent();
        $schemaAddForm = $this->createForm(ContentSchemaAddType::class, [
            'schema_action' => 'add',
        ], [
            'action' => $schemaAction,
            'method' => 'POST',
        ])->createView();

        return $this->render($this->pageFactory->template('content'), $this->pageFactory->context([
            'page'                  => $this->pageFactory->content($page, $schemaAddForm, $valuesForm, $canSchema, $canValues, $options, $active),
            'request_options'       => $options,
            'content_tabs'          => $this->pageFactory->contentTabs(),
            'schema_table'          => $this->pageFactory->schemaTable($schemaView, $removeForms),
            'builder_page'          => $page,
            'pageKey'               => $pageKey,
            'schema'                => $schemaView,
            'fieldValues'           => $values,
            'locales'               => $locales,
            'active_locale'         => $active,
            'field_types'           => ContentFieldType::values(),
            'can_edit_schema'       => $canSchema && $options->section === null,
            'can_edit_values'       => $canValues,
            'reference_pages'       => $referencePages,
            'schema_add_form'       => $schemaAddForm,
            'schema_remove_forms'   => $removeForms,
            'values_form'           => $valuesForm,
            'asset_upload_enabled'  => $assetUploadEnabled,
            'asset_library_enabled' => $assetUploadEnabled && $this->assetUploadHandler->supportsLibrary(),
            'asset_upload_url'      => $assetUploadEnabled
                ? $this->generateUrl('admin_page_builder_asset_upload')
                : '',
            'asset_library_url' => $assetUploadEnabled
                ? $this->generateUrl('admin_page_builder_assets_list')
                : '',
            'asset_upload_csrf' => $assetUploadEnabled
                ? $this->csrfTokenManager->getToken(PageAssetUploadController::CSRF_TOKEN_ID)->getValue()
                : '',
        ]));
    }

    #[Route(
        '/pages/{pageKey}/content/schema',
        name: 'admin_page_builder_content_schema',
        requirements: ['pageKey' => '[a-z0-9_-]+'],
        methods: ['POST'],
    )]
    public function saveSchema(string $pageKey, Request $request): RedirectResponse
    {
        $page = $this->pageRepository->findOneByPageKey($pageKey);
        if (!$page instanceof BuilderPage) {
            throw $this->createNotFoundException();
        }

        // 2.2: back to the schema panel (web_ui.content_panels: tabs) with the embed / return options.
        $back = ['pageKey' => $pageKey]
            + ($this->pageFactory->contentTabs() ? ['panel' => AdminRequestOptions::PANEL_SCHEMA] : [])
            + $this->pageFactory->requestOptions($request)->query(false);

        if (!$this->validCsrf($request)) {
            $this->addFlash('danger', 'admin.content.invalid_csrf');

            return $this->redirectToRoute('admin_page_builder_content', $back);
        }

        $action        = (string) $request->request->get('schema_action', '');
        $fieldDef      = null;
        $defaultLocale = $this->builderLocales->getDefault();
        if ($action === 'add') {
            $label    = trim((string) $request->request->get('label', ''));
            $type     = (string) $request->request->get('type', ContentFieldType::String->value);
            $fieldDef = [
                'key'      => (string) $request->request->get('key', ''),
                'type'     => $type,
                'label'    => $label,
                'labels'   => $label !== '' ? [$defaultLocale => $label] : [],
                'required' => $request->request->getBoolean('required'),
                'options'  => array_values(array_filter(array_map(
                    trim(...),
                    explode(',', (string) $request->request->get('options', '')),
                ))),
                'default'   => null,
                'fields'    => [],
                'min'       => null,
                'max'       => null,
                'reference' => 'page',
            ];

            if (in_array($type, [ContentFieldType::Repeater->value, ContentFieldType::Group->value], true)) {
                $fieldDef['fields'] = $this->contentFieldsNormalizer->parseSubfieldsSpec(
                    (string) $request->request->get('subfields', ''),
                );
                $fieldDef['options'] = [];
                if ($type === ContentFieldType::Repeater->value) {
                    $min             = trim((string) $request->request->get('min', ''));
                    $max             = trim((string) $request->request->get('max', ''));
                    $fieldDef['min'] = $min !== '' ? (int) $min : null;
                    $fieldDef['max'] = $max !== '' ? (int) $max : null;
                }
            }

        } elseif ($action !== 'remove') {
            // Unknown action: nothing to change.
            return $this->redirectToRoute('admin_page_builder_content', $back);
        }

        try {
            // 1.17 (REQ-RUNTIME-003): one operation applied to the schema read under the page lock.
            if ($fieldDef !== null) {
                $this->contentFieldsService->saveSchemaWithField($page, $fieldDef);
            } else {
                $this->contentFieldsService->saveSchemaWithoutField($page, (string) $request->request->get('key', ''));
            }
            $this->addFlash('success', 'admin.content.schema_saved');
        } catch (InvalidArgumentException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_page_builder_content', $back);
    }

    /**
     * @return array<string, string> the string entries of a posted bag
     */
    private function strings(mixed $bag): array
    {
        $out = [];
        foreach (is_array($bag) ? $bag : [] as $key => $value) {
            if (is_string($key) && is_string($value)) {
                $out[$key] = $value;
            }
        }

        return $out;
    }

    private function validCsrf(Request $request): bool
    {
        return $this->csrfTokenManager->isTokenValid(
            new CsrfToken('page_builder_content', (string) $request->request->get('_csrf_token', '')),
        );
    }
}
