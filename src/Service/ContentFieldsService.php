<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Service;

use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use Nowo\PageBuilderKitBundle\Entity\BuilderDocument;
use Nowo\PageBuilderKitBundle\Entity\BuilderPage;
use Nowo\PageBuilderKitBundle\Enum\ContentFieldType;
use Nowo\PageBuilderKitBundle\Event\PageDocumentSavedEvent;
use Nowo\PageBuilderKitBundle\Persistence\PageBuilderTransaction;
use Nowo\PageBuilderKitBundle\Security\PageBuilderProtection;

use function array_fill_keys;
use function array_filter;
use function array_key_exists;
use function array_keys;
use function array_values;
use function hash;
use function is_array;
use function is_scalar;
use function is_string;
use function json_encode;
use function sprintf;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Persist content-field schema and locale values without touching Grapes layout HTML.
 */
final readonly class ContentFieldsService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private DocumentNormalizer $documentNormalizer,
        private ContentFieldsNormalizer $contentFieldsNormalizer,
        private PageBuilderProtection $protection,
        private ?PageRevisionStore $pageRevisionStore = null,
        private ?PageBuilderTransaction $transaction = null,
    ) {
    }

    /**
     * @param list<array<string, mixed>> $fields
     */
    public function saveSchema(BuilderPage $page, array $fields): void
    {
        $this->unit($page, fn (BuilderPage $page) => $this->doSaveSchema($page, $fields));
    }

    /**
     * @param array<string, array<string, mixed>> $fieldValues locale => key => value
     * @param list<array{key: string, type: string, label: string, labels?: array<string, string>, ...}>|null $fields optional schema override (e.g. updated labels)
     */
    public function saveValues(BuilderPage $page, array $fieldValues, ?array $fields = null): void
    {
        $this->unit($page, fn (BuilderPage $page) => $this->doSaveValues($page, $fieldValues, $fields));
    }

    /**
     * Fingerprints of the values a content form shows for one locale (1.17): the form posts them back with the
     * values, so {@see mergeValues()} applies only what the editor changed. A field without a stored value shows its
     * default (or false / an empty string), like the form.
     *
     * @param list<array{key: string, type: string, ...}> $schema normalised schema
     * @param array<string, mixed> $localeValues normalised values of the locale
     *
     * @return array<string, string> key => fingerprint
     */
    public function valueFingerprints(array $schema, array $localeValues): array
    {
        $out = [];
        foreach ($schema as $field) {
            $key       = $field['key'];
            $shown     = $localeValues[$key] ?? ($field['default'] ?? (($field['type'] ?? '') === ContentFieldType::Bool->value ? false : ''));
            $out[$key] = $this->fingerprint($this->contentFieldsNormalizer->normalizeValues(['l' => [$key => $shown]], $schema)['l'][$key] ?? null);
        }

        return $out;
    }

    /**
     * Merges an editor's intent onto the values and schema stored under the page lock (1.17, REQ-RUNTIME-003 rule 4):
     * a content form never writes back what it only displayed.
     *
     * - `$postedByLocale`: locale => key => value as submitted.
     * - `$originalsByLocale`: locale => key => {@see valueFingerprints()} of the value the form showed. A rendered key
     *   whose posted value (normalised) equals what was shown is not written, so a value another editor saved
     *   meanwhile stays. A rendered `bool` missing from the post is false (unchecked checkboxes are not posted); a
     *   `bool` the form never rendered is left alone. A posted key with no original is written as posted. A key the
     *   editor changed, whose stored value another editor changed meanwhile to something else than the posted value
     *   (1.18, same field), is not overwritten: the save is refused as a whole.
     * - `$labels` / `$labelOriginals`: key => label for `$labelLocale` as submitted / as shown. A label is written only
     *   when it is not blank and differs from the one shown (no original: written when not blank).
     *
     * @param array<string, array<string, mixed>> $postedByLocale
     * @param array<string, array<string, string>> $originalsByLocale
     * @param array<string, string> $labels
     * @param array<string, string> $labelOriginals
     *
     * @throws PageStaleEditException with the `locale.key` of the fields another editor changed to another value
     */
    public function mergeValues(BuilderPage $page, array $postedByLocale, array $originalsByLocale = [], string $labelLocale = '', array $labels = [], array $labelOriginals = []): void
    {
        $this->unit($page, function (BuilderPage $page) use ($postedByLocale, $originalsByLocale, $labelLocale, $labels, $labelOriginals): void {
            $structure = $this->documentNormalizer->normalize($this->requireDocument($page)->getStructure());
            $schema    = $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []);
            $values    = $this->contentFieldsNormalizer->normalizeValues($structure['fieldValues'] ?? [], $schema);
            $conflicts = [];

            foreach ($postedByLocale + array_fill_keys(array_keys($originalsByLocale), []) as $locale => $bag) {
                $originals = $originalsByLocale[$locale] ?? [];
                foreach ($schema as $field) {
                    if (($field['type'] ?? '') === ContentFieldType::Bool->value && isset($originals[$field['key']]) && !array_key_exists($field['key'], $bag)) {
                        $bag[$field['key']] = '0';
                    }
                }

                $normalized = $this->contentFieldsNormalizer->normalizeValues([$locale => $bag], $schema)[$locale] ?? [];
                $stored     = $this->valueFingerprints($schema, $values[$locale] ?? []);
                foreach ($bag as $key => $value) {
                    if (isset($originals[$key]) && array_key_exists($key, $normalized) && $this->fingerprint($normalized[$key]) === $originals[$key]) {
                        continue;
                    }
                    // Rule 4, same field: another editor stored another value than the one this form showed, and not the
                    // one being posted: refuse the whole save instead of replacing their value.
                    if (isset($originals[$key], $stored[$key]) && $stored[$key] !== $originals[$key] && (!array_key_exists($key, $normalized) || $this->fingerprint($normalized[$key]) !== $stored[$key])) {
                        $conflicts[] = $locale . '.' . $key;

                        continue;
                    }
                    $values[$locale][$key] = $value;
                }
            }
            if ($conflicts !== []) {
                throw new PageStaleEditException('content', null, $conflicts);
            }

            $labelsChanged = false;
            foreach ($schema as $index => $field) {
                $label = trim($labels[$field['key']] ?? '');
                if ($labelLocale === '' || $label === '' || (isset($labelOriginals[$field['key']]) && trim($labelOriginals[$field['key']]) === $label)) {
                    continue;
                }
                $schema[$index] = $this->contentFieldsNormalizer->mergeLabels($field, ['labels' => [$labelLocale => $label], 'label' => $label], $labelLocale);
                $labelsChanged  = true;
            }

            $this->doSaveValues($page, $values, $labelsChanged ? $schema : null);
        });
    }

    /**
     * Appends one field definition to the schema stored under the page lock (1.17): a field another editor added in
     * the meantime is kept.
     *
     * @param array<string, mixed> $field
     */
    public function saveSchemaWithField(BuilderPage $page, array $field): void
    {
        $this->unit($page, function (BuilderPage $page) use ($field): void {
            $structure = $this->documentNormalizer->normalize($this->requireDocument($page)->getStructure());
            $schema    = $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []);
            $key       = is_string($field['key'] ?? null) ? $field['key'] : '';
            foreach ($schema as $stored) {
                if ($key !== '' && $stored['key'] === $key) {
                    // Another editor added the same key meanwhile: refuse instead of answering "schema saved".
                    throw new InvalidArgumentException(sprintf('Field "%s" already exists.', $key));
                }
            }
            $schema[] = $field;
            $this->doSaveSchema($page, $schema);
        });
    }

    /**
     * Removes one field from the schema stored under the page lock (1.17): the other fields stay as committed.
     */
    public function saveSchemaWithoutField(BuilderPage $page, string $key): void
    {
        $this->unit($page, function (BuilderPage $page) use ($key): void {
            $structure = $this->documentNormalizer->normalize($this->requireDocument($page)->getStructure());
            $schema    = array_values(array_filter(
                $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []),
                static fn (array $field): bool => $field['key'] !== $key,
            ));
            $this->doSaveSchema($page, $schema);
        });
    }

    /**
     * Upsert one field definition (from Twig component) and save a locale value.
     *
     * Read-modify-write of the page structure: under the page lock (1.17), so two editors saving different fields
     * at once both keep their value.
     *
     * 2.2.1 (REQ-RUNTIME-003 rule 4): with `$checkOriginal`, `$original` is the value the editor loaded (the stored
     * scalar of that locale, or null); when the stored value changed since and is not already `$value`, the save is
     * refused with a {@see PageStaleEditException} (`locale.key`) instead of overwriting another editor's value.
     *
     * @param array{type?: string, label?: string, labels?: array<string, string>, required?: bool, options?: list<string>, default?: mixed}|null $definition
     *
     * @throws PageStaleEditException when `$checkOriginal` and the stored value is neither `$original` nor `$value`
     */
    public function saveFieldValue(
        BuilderPage $page,
        string $key,
        string $locale,
        mixed $value,
        ?array $definition = null,
        bool $checkOriginal = false,
        mixed $original = null,
    ): void {
        $this->unit($page, fn (BuilderPage $page) => $this->doSaveFieldValue($page, $key, $locale, $value, $definition, $checkOriginal, $original));
    }

    /**
     * @param list<array<string, mixed>> $fields
     */
    private function doSaveSchema(BuilderPage $page, array $fields): void
    {
        $document  = $this->requireDocument($page);
        $structure = $this->documentNormalizer->normalize($document->getStructure());

        if ($this->pageRevisionStore?->isOnSave() === true) {
            $this->pageRevisionStore->snapshot($page, null, skipIfUnchanged: true);
        }

        $schema    = $this->contentFieldsNormalizer->normalizeSchema($fields);
        $structure = $this->contentFieldsNormalizer->applyToStructure($structure, $schema);
        // @igor-ignore - Doctrine entity mutation via EM; request-scoped, flushed immediately.
        $document->setStructure($structure);
        $this->entityManager->persist($page);
        $this->commit(new PageDocumentSavedEvent($page->getPageKey(), $page->getUuid(), PageDocumentSavedEvent::CHANGE_CONTENT_FIELDS));
    }

    /**
     * @param array<string, array<string, mixed>> $fieldValues locale => key => value
     * @param list<array{key: string, type: string, label: string, labels?: array<string, string>, ...}>|null $fields
     */
    private function doSaveValues(BuilderPage $page, array $fieldValues, ?array $fields): void
    {
        $document  = $this->requireDocument($page);
        $structure = $this->documentNormalizer->normalize($document->getStructure());
        $schema    = $fields !== null
            ? $this->contentFieldsNormalizer->normalizeSchema($fields)
            : $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []);

        if ($schema === []) {
            throw new InvalidArgumentException('No content fields defined for this page.');
        }

        if ($this->pageRevisionStore?->isOnSave() === true) {
            $this->pageRevisionStore->snapshot($page, null, skipIfUnchanged: true);
        }

        $normalized = $this->contentFieldsNormalizer->normalizeValues($fieldValues, $schema);
        $normalized = $this->sanitizeHtmlTypedValues($normalized, $schema);

        $structure = $this->contentFieldsNormalizer->applyToStructure($structure, $schema, $normalized);
        // @igor-ignore - Doctrine entity mutation via EM; request-scoped, flushed immediately.
        $document->setStructure($structure);
        $this->entityManager->persist($page);
        $this->commit(new PageDocumentSavedEvent($page->getPageKey(), $page->getUuid(), PageDocumentSavedEvent::CHANGE_CONTENT_FIELDS));
    }

    /**
     * @param array{type?: string, label?: string, labels?: array<string, string>, required?: bool, options?: list<string>, default?: mixed}|null $definition
     */
    private function doSaveFieldValue(BuilderPage $page, string $key, string $locale, mixed $value, ?array $definition, bool $checkOriginal = false, mixed $original = null): void
    {
        $document  = $this->requireDocument($page);
        $structure = $this->documentNormalizer->normalize($document->getStructure());
        if ($checkOriginal) {
            // Same view as the field API GET: the stored scalar of that locale, else null.
            $current = $structure['fieldValues'][$locale][$key] ?? null;
            $current = is_scalar($current) ? $current : null;
            if ($this->fingerprint($current) !== $this->fingerprint($original) && $this->fingerprint($current) !== $this->fingerprint($value)) {
                throw new PageStaleEditException('content', null, [$locale . '.' . $key]);
            }
        }
        $schema = $this->contentFieldsNormalizer->normalizeSchema($structure['fields'] ?? []);

        $found = false;
        foreach ($schema as $index => $field) {
            if ($field['key'] !== $key) {
                continue;
            }
            $found = true;
            if ($definition !== null) {
                $schema[$index] = $this->contentFieldsNormalizer->mergeLabels($field, $definition, $locale);
            }
            break;
        }

        if (!$found) {
            if ($definition === null) {
                throw new InvalidArgumentException(sprintf('Unknown content field "%s".', $key));
            }
            $created = [
                'key'      => $key,
                'type'     => $definition['type'] ?? ContentFieldType::String->value,
                'label'    => $definition['label'] ?? $key,
                'labels'   => is_array($definition['labels'] ?? null) ? $definition['labels'] : [],
                'required' => (bool) ($definition['required'] ?? false),
                'options'  => $definition['options'] ?? [],
                'default'  => $definition['default'] ?? null,
            ];
            $created = $this->contentFieldsNormalizer->mergeLabels(
                $this->contentFieldsNormalizer->normalizeSchema([$created])[0],
                $definition,
                $locale,
            );
            $schema[] = $created;
            $schema   = $this->contentFieldsNormalizer->normalizeSchema($schema);
        }

        if ($this->pageRevisionStore?->isOnSave() === true) {
            $this->pageRevisionStore->snapshot($page, null, skipIfUnchanged: true);
        }

        $values = $this->contentFieldsNormalizer->normalizeValues($structure['fieldValues'] ?? [], $schema);
        $values[$locale] ??= [];
        $values[$locale][$key] = $value;
        $normalized            = $this->contentFieldsNormalizer->normalizeValues($values, $schema);
        $normalized            = $this->sanitizeHtmlTypedValues($normalized, $schema);

        $structure = $this->contentFieldsNormalizer->applyToStructure($structure, $schema, $normalized);
        // @igor-ignore - Doctrine entity mutation via EM; request-scoped, flushed immediately.
        $document->setStructure($structure);
        $this->entityManager->persist($page);
        $this->commit(new PageDocumentSavedEvent($page->getPageKey(), $page->getUuid(), PageDocumentSavedEvent::CHANGE_CONTENT_FIELDS));
    }

    /**
     * @param array<string, array<string, mixed>> $values
     * @param list<array<string, mixed>> $schema
     *
     * @return array<string, array<string, mixed>>
     */
    private function sanitizeHtmlTypedValues(array $values, array $schema): array
    {
        foreach ($values as $locale => $bag) {
            if (!is_array($bag)) {
                continue;
            }
            foreach ($schema as $field) {
                $key = $field['key'] ?? null;
                if (!is_string($key) || !array_key_exists($key, $bag)) {
                    continue;
                }
                $values[$locale][$key] = $this->sanitizeFieldValue($field, $bag[$key]);
            }
        }

        return $values;
    }

    /**
     * @param array<string, mixed> $field
     */
    private function sanitizeFieldValue(array $field, mixed $value): mixed
    {
        $typeName = is_string($field['type'] ?? null) ? $field['type'] : '';
        $type     = ContentFieldType::tryFrom($typeName);
        if (!$type instanceof ContentFieldType) {
            return $value;
        }

        if ($type->sanitizeOnPersist() && is_string($value)) {
            return $this->protection->htmlSanitizer()->sanitize($value);
        }

        if ($type === ContentFieldType::Repeater && is_array($value)) {
            $subfields = is_array($field['fields'] ?? null) ? $field['fields'] : [];
            $rows      = [];
            foreach ($value as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $clean = $row;
                foreach ($subfields as $sub) {
                    if (!is_array($sub) || !isset($sub['key'], $row[$sub['key']])) {
                        continue;
                    }
                    $clean[$sub['key']] = $this->sanitizeFieldValue($sub, $row[$sub['key']]);
                }
                $rows[] = $clean;
            }

            return $rows;
        }

        if ($type === ContentFieldType::Group && is_array($value)) {
            $subfields = is_array($field['fields'] ?? null) ? $field['fields'] : [];
            $clean     = $value;
            foreach ($subfields as $sub) {
                if (!is_array($sub) || !isset($sub['key'], $value[$sub['key']])) {
                    continue;
                }
                $clean[$sub['key']] = $this->sanitizeFieldValue($sub, $value[$sub['key']]);
            }

            return $clean;
        }

        return $value;
    }

    private function requireDocument(BuilderPage $page): BuilderDocument
    {
        $document = $page->getDocument();
        if (!$document instanceof BuilderDocument) {
            throw new InvalidArgumentException(sprintf('Page "%s" has no document.', $page->getPageKey()));
        }

        return $document;
    }

    private function fingerprint(mixed $value): string
    {
        return hash('xxh128', json_encode($value, JSON_THROW_ON_ERROR));
    }

    /**
     * One write unit (1.17, REQ-RUNTIME-003 rules 1 and 4): the page's document is locked and read again first, so the
     * structure this save changes is the last committed one.
     *
     * @param callable(): void $operation
     */
    /**
     * @param callable(BuilderPage): void $operation runs on the page as the bundle's manager holds it (2.0, W1-2: a page
     *                                               your own manager loaded is re-loaded by id, never inserted again)
     */
    private function unit(BuilderPage $page, callable $operation): void
    {
        $page = $this->transaction instanceof PageBuilderTransaction ? $this->transaction->own($page) : $page;
        if (!$this->transaction instanceof PageBuilderTransaction) {
            $operation($page);

            return;
        }

        // @igor-ignore - Write-unit closure: run once, synchronously, by the runner; never stored.
        $this->transaction->run(function () use ($page, $operation): void {
            $this->transaction?->lockPage($page);
            $operation($page);
        });
    }

    /**
     * Flushes the bundle entity manager (unless the host controls the transaction) and records the write events.
     */
    private function commit(object ...$events): void
    {
        if ($this->transaction instanceof PageBuilderTransaction) {
            $this->transaction->commit(...$events);

            return;
        }

        $this->entityManager->flush();
    }
}
