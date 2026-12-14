<?php

declare(strict_types=1);

namespace Nowo\PageBuilderKitBundle\Grapes;

/**
 * Stylesheets of the GrapesJS canvas iframe resolved at runtime (2.2, `grapesjs.canvas_styles_provider`).
 *
 * Use it for URLs a static configuration cannot know, such as the hashed files of a Vite or AssetMapper build. The
 * URLs are appended after `grapesjs.canvas_styles` (a URL already in that list is not repeated) and are also printed on
 * the public page with `public.include_canvas_styles`. Called on every canvas / public render: keep it stateless or
 * reset it (worker mode), and return only URLs you trust (they are printed as `<link rel="stylesheet">`).
 */
interface CanvasStylesProviderInterface
{
    /**
     * @return list<string> stylesheet URLs (absolute or root-relative)
     */
    public function styles(): array;
}
