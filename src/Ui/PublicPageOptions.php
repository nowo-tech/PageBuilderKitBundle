<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Ui;

/**
 * Options of the public page `/p/{pageKey}` (2.2, `public.*`). The defaults render the 2.1 page byte for byte.
 * Configuration only: safe in worker mode.
 */
final readonly class PublicPageOptions
{
    /**
     * @param bool $includeCanvasStyles `public.include_canvas_styles`: print the canvas stylesheets on the page
     * @param bool $grapesPageTitle `public.grapes_page_title`: false drops the kit header on GrapesJS pages
     * @param array<string, mixed> $htmlAttributes `public.html_attributes` (names validated by the configuration;
     *                                             printed by the `pbk_html_attrs` filter, which escapes the values)
     * @param string $defaultLocale `default_locale`: `<html lang>` when the page tree carries no locale
     */
    public function __construct(
        public bool $includeCanvasStyles = false,
        public bool $grapesPageTitle = true,
        public array $htmlAttributes = [],
        public string $defaultLocale = 'en',
    ) {
    }
}
