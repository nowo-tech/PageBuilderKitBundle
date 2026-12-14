<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Ui;

use Nowo\PageBuilderKitBundle\Util\ContentSectionFilter;
use Nowo\PageBuilderKitBundle\Util\InternalReturnPath;
use Symfony\Component\HttpFoundation\Request;

use function in_array;

/**
 * The deep-link query options of one admin request (2.2, `web_ui.deep_links`): `?embed=1`, a validated `?return=`
 * internal path, a validated `?section=` prefix and the content `?panel=`. Built per request from the query, never
 * stored in a service (worker mode). With deep links off every option is off and the pages render as in 2.1.
 */
final readonly class AdminRequestOptions
{
    public const string PANEL_VALUES = 'values';

    public const string PANEL_SCHEMA = 'schema';

    public function __construct(
        public bool $embed = false,
        public ?string $returnPath = null,
        public ?string $section = null,
        public ?string $panel = null,
    ) {
    }

    /**
     * Reads the options of a request. `$deepLinks` false (the default configuration) ignores embed, return and section;
     * `$panels` false ignores `?panel=`.
     */
    public static function fromRequest(Request $request, bool $deepLinks, bool $panels = false): self
    {
        $panel = $panels ? $request->query->get('panel') : null;

        return new self(
            embed: $deepLinks && $request->query->get('embed') === '1',
            returnPath: $deepLinks ? InternalReturnPath::sanitize($request->query->get('return')) : null,
            section: $deepLinks ? ContentSectionFilter::sanitize($request->query->get('section')) : null,
            panel: in_array($panel, [self::PANEL_VALUES, self::PANEL_SCHEMA], true) ? $panel : null,
        );
    }

    /**
     * Query parameters that carry the options to the next admin page (embed, return, section; never the panel).
     *
     * @return array<string, string>
     */
    public function query(bool $withSection = true): array
    {
        $query = [];
        if ($this->embed) {
            $query['embed'] = '1';
        }
        if ($this->returnPath !== null) {
            $query['return'] = $this->returnPath;
        }
        if ($withSection && $this->section !== null) {
            $query['section'] = $this->section;
        }

        return $query;
    }

    /**
     * The same options on another content panel.
     */
    public function withPanel(?string $panel): self
    {
        return new self($this->embed, $this->returnPath, $this->section, $panel);
    }
}
