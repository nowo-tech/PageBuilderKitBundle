<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Controller\Admin;

use InvalidArgumentException;
use Nowo\PageBuilderKitBundle\Entity\BuilderPage;
use Nowo\PageBuilderKitBundle\Locale\BuilderLocales;
use Nowo\PageBuilderKitBundle\Repository\BuilderPageRepository;
use Nowo\PageBuilderKitBundle\Service\ContentFieldsService;
use Nowo\PageBuilderKitBundle\Service\PageStaleEditException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

use function array_key_exists;
use function in_array;
use function is_array;
use function is_scalar;
use function is_string;

final class PageContentFieldApiController extends AbstractController
{
    public function __construct(
        private readonly BuilderPageRepository $pageRepository,
        private readonly ContentFieldsService $contentFieldsService,
        private readonly BuilderLocales $builderLocales,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
        private readonly bool $localeTabs = false,
    ) {
    }

    /**
     * 2.2: the value of one field in every configured locale (`public.field_modal.locale_tabs`). Content capability
     * (route map of the admin access subscriber); a field without a stored value in a locale answers null.
     * 2.2.0 (ZJU-I1): 404 unless `public.field_modal.locale_tabs` is true (the only consumer of this endpoint).
     */
    #[Route(
        '/pages/{pageKey}/fields/{fieldKey}',
        name: 'admin_page_builder_field_get',
        requirements: ['pageKey' => '[a-z0-9_-]+', 'fieldKey' => '[a-z][a-z0-9_]*'],
        methods: ['GET'],
    )]
    public function values(string $pageKey, string $fieldKey): JsonResponse
    {
        if (!$this->localeTabs) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }

        $page = $this->pageRepository->findOneByPageKey($pageKey);
        if (!$page instanceof BuilderPage) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }

        $structure = $page->getDocument()?->getStructure() ?? [];
        $stored    = is_array($structure['fieldValues'] ?? null) ? $structure['fieldValues'] : [];
        $values    = [];
        foreach ($this->builderLocales->getAll() as $locale) {
            $bag   = is_array($stored[$locale] ?? null) ? $stored[$locale] : [];
            $value = $bag[$fieldKey] ?? null;
            // Scalars only: a repeater / group value is not edited in the field modal.
            $values[$locale] = is_scalar($value) ? $value : null;
        }

        $response = new JsonResponse([
            'ok'       => true,
            'pageKey'  => $pageKey,
            'fieldKey' => $fieldKey,
            'locales'  => $this->builderLocales->getAll(),
            'values'   => $values,
        ]);
        // Editor data: never stored by a shared cache.
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }

    #[Route(
        '/pages/{pageKey}/fields/{fieldKey}',
        name: 'admin_page_builder_field_save',
        requirements: ['pageKey' => '[a-z0-9_-]+', 'fieldKey' => '[a-z][a-z0-9_]*'],
        methods: ['POST'],
    )]
    public function save(string $pageKey, string $fieldKey, Request $request): JsonResponse
    {
        if (!$this->csrfTokenManager->isTokenValid(
            new CsrfToken('page_builder_content', (string) $request->headers->get('X-CSRF-TOKEN', '')),
        )) {
            return new JsonResponse(['error' => 'invalid_csrf'], Response::HTTP_FORBIDDEN);
        }

        $page = $this->pageRepository->findOneByPageKey($pageKey);
        if (!$page instanceof BuilderPage) {
            return new JsonResponse(['error' => 'not_found'], Response::HTTP_NOT_FOUND);
        }

        /** @var array<string, mixed> $payload */
        $payload = json_decode($request->getContent(), true) ?? [];
        $locale  = is_string($payload['locale'] ?? null) ? $payload['locale'] : $this->builderLocales->getDefault();
        if (!in_array($locale, $this->builderLocales->getAll(), true)) {
            return new JsonResponse(['error' => 'invalid_locale'], Response::HTTP_BAD_REQUEST);
        }

        $options = [];
        if (is_array($payload['options'] ?? null)) {
            foreach ($payload['options'] as $option) {
                if (is_string($option) && $option !== '') {
                    $options[] = $option;
                }
            }
        }

        $labels = [];
        if (is_array($payload['labels'] ?? null)) {
            foreach ($payload['labels'] as $labelLocale => $text) {
                if (is_string($labelLocale) && is_string($text) && $text !== '') {
                    $labels[$labelLocale] = $text;
                }
            }
        }

        $definition = [
            'type'     => is_string($payload['type'] ?? null) ? $payload['type'] : 'string',
            'label'    => is_string($payload['label'] ?? null) ? $payload['label'] : $fieldKey,
            'labels'   => $labels,
            'required' => (bool) ($payload['required'] ?? false),
            'options'  => $options,
            'default'  => null,
        ];

        try {
            $this->contentFieldsService->saveFieldValue(
                $page,
                $fieldKey,
                $locale,
                $payload['value'] ?? '',
                $definition,
                // 2.2.1: optional `original` (the value the editor loaded through the GET); 409 when it is stale.
                array_key_exists('original', $payload),
                $payload['original'] ?? null,
            );
        } catch (PageStaleEditException $stale) {
            return new JsonResponse([
                'error'   => PageStaleEditException::ERROR,
                'code'    => PageStaleEditException::CODE,
                'message' => 'Another editor changed this value since it was loaded. Reload the page before saving again.',
                'fields'  => $stale->fields,
            ], Response::HTTP_CONFLICT);
        } catch (InvalidArgumentException $exception) {
            return new JsonResponse(['error' => $exception->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        return new JsonResponse([
            'ok'       => true,
            'pageKey'  => $pageKey,
            'fieldKey' => $fieldKey,
            'locale'   => $locale,
            'value'    => $payload['value'] ?? '',
        ]);
    }
}
