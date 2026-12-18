<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/wiki.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Wiki\Documentation;

use Illuminate\Contracts\View\Factory;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationColumnsRenderer;
use Simplysmart\Polygon\Documentation\DocumentationPage;
use Simplysmart\Polygon\Documentation\DocumentationScreen;

/**
 * Renderuje `.pg-doc__columns` na żywo: `DocumentationScreen::data()` (polygon, bez zmian — zestawia spis boczny,
 * treść, spis treści strony i przełącznik stron dla tej strony i strefy) renderowane przez
 * `polygon::documentation.columns` (fizycznie w tej paczce).
 */
final readonly class LiveColumnsRenderer implements DocumentationColumnsRenderer
{
    public function __construct(
        private DocumentationScreen $screen,
        private Factory $views,
    ) {}

    public function render(DocumentationPage $page, string $zone): string
    {
        return $this->views->make('polygon::documentation.columns', $this->screen->data($page, $zone))->render();
    }
}
