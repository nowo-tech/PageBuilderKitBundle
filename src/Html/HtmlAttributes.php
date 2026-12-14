<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Html;

use function array_keys;
use function htmlspecialchars;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;
use function preg_match;

use const ENT_QUOTES;
use const ENT_SUBSTITUTE;

/**
 * Host attributes of the public page `<html>` element (`public.html_attributes`, 2.2).
 *
 * Only safe attribute names are accepted: `data-*`, `aria-*`, `class`, `dir` and `translate`, lowercase. Event
 * handlers (`on*`), `style`, `lang` (the kit sets it), namespaces and any other name are refused at build time by the
 * configuration and skipped again here (defence in depth). Values are HTML-escaped; `""` or `true` prints the bare
 * attribute, `false` or `null` omits it. Stateless.
 */
final class HtmlAttributes
{
    /** Allowed attribute names (lowercase ASCII). */
    public const string NAME_PATTERN = '/^(?:data-[a-z0-9](?:[a-z0-9_.-]*[a-z0-9])?|aria-[a-z]+|class|dir|translate)\z/';

    /**
     * Whether an attribute name is allowed on the public `<html>` element.
     */
    public static function isSafeName(mixed $name): bool
    {
        return is_string($name) && preg_match(self::NAME_PATTERN, $name) === 1;
    }

    /**
     * Names that are not allowed.
     *
     * @param array<mixed> $attributes
     *
     * @return list<string>
     */
    public static function invalidNames(array $attributes): array
    {
        $invalid = [];
        foreach (array_keys($attributes) as $name) {
            if (!self::isSafeName($name)) {
                $invalid[] = (string) $name;
            }
        }

        return $invalid;
    }

    /**
     * Names whose value is not a string, a number, a boolean or null.
     *
     * @param array<mixed> $attributes
     *
     * @return list<string>
     */
    public static function invalidValues(array $attributes): array
    {
        $invalid = [];
        foreach ($attributes as $name => $value) {
            if ($value !== null && !is_string($value) && !is_bool($value) && !is_int($value) && !is_float($value)) {
                $invalid[] = (string) $name;
            }
        }

        return $invalid;
    }

    /**
     * The attributes as HTML, each preceded by one space (`''` when there is none to print).
     *
     * @param array<mixed> $attributes name => value
     */
    public static function render(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if (!self::isSafeName($name) || $value === null || $value === false) {
                continue;
            }
            if ($value === true || $value === '') {
                $html .= ' ' . $name;

                continue;
            }
            if (!is_string($value) && !is_int($value) && !is_float($value)) {
                continue;
            }
            $html .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }

        return $html;
    }
}
