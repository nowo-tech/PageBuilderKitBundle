<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Util;

use function explode;
use function in_array;
use function is_string;
use function preg_match;
use function rawurldecode;
use function strcspn;
use function strlen;
use function substr;

/**
 * Validates the `?return=` back link of the admin pages (2.2, `web_ui.deep_links`): an internal path of this origin
 * only, so the Back action can never become an open redirect or a script URL.
 *
 * Accepted: a path that starts with exactly one `/` followed by printable ASCII (no space, no control character),
 * at most {@see self::MAX_LENGTH} bytes. Refused: scheme URLs (`https:`, `javascript:` …, they never start with `/`),
 * scheme-relative `//host`, any backslash (`/\host` is `//host` for browsers), control characters (tab, CR, LF and
 * NUL are stripped by URL parsers), whitespace and non-ASCII, and (2.2.1, ZJU-I2) a `.` or `..` path segment, also
 * percent-encoded (`%2e`, any case): a dot segment could climb out of the host's admin prefix. Stateless.
 */
final class InternalReturnPath
{
    public const int MAX_LENGTH = 2048;

    /**
     * The path, or null when it is not a safe internal path.
     */
    public static function sanitize(mixed $raw): ?string
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > self::MAX_LENGTH) {
            return null;
        }

        // One leading slash, then printable ASCII without backslash; the second character is not a slash.
        if (preg_match('#^/(?![/\\\\])[\x21-\x5B\x5D-\x7E]*\z#', $raw) !== 1) {
            return null;
        }

        // No dot segment in the path part (before ? and #), literal or percent-encoded.
        $path = substr($raw, 0, strcspn($raw, '?#'));
        foreach (explode('/', $path) as $segment) {
            if (in_array(rawurldecode($segment), ['.', '..'], true)) {
                return null;
            }
        }

        return $raw;
    }
}
