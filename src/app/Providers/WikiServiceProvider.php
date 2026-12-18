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

namespace Simplysmart\Wiki\Providers;

use Illuminate\Support\ServiceProvider;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationColumnsRenderer;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationExampleRenderer;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader;
use Simplysmart\Wiki\Console\Commands\ExportDocumentationCommand;
use Simplysmart\Wiki\Documentation\LiveColumnsRenderer;
use Simplysmart\Wiki\Documentation\LivePageLoader;
use Simplysmart\Wiki\Documentation\PreviewExample;

/**
 * Nadpisuje domyślne bindingi renderowania dokumentacji polygonu żywym renderowaniem Markdown/Blade — tylko w
 * środowisku deweloperskim, bo ta paczka jest wyłącznie `require-dev` (`docs/dokumentacja.md` polygonu,
 * `README.md` tej paczki). Bezwarunkowy `bind()` celowo — nadpisuje `bindIf()` polygonu niezależnie od kolejności
 * auto-discovery providerów obu paczek. `loadViewsFrom` dodaje widoki `columns`/`example`/`partials.*` pod istniejący
 * namespace `polygon` (dodatkowo do wpisu polygonu, który trzyma `layout`/`partials.header` — zawsze żywe, bo niosą
 * CSRF i preferencje zalogowanego), więc `polygon::documentation.*` rozwiązuje się tak samo niezależnie od tego,
 * w której z dwóch paczek fizycznie leży dany plik.
 */
final class WikiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(DocumentationPageLoader::class, LivePageLoader::class);
        $this->app->bind(DocumentationExampleRenderer::class, PreviewExample::class);
        $this->app->bind(DocumentationColumnsRenderer::class, LiveColumnsRenderer::class);

        if ($this->app->runningInConsole()) {
            $this->commands([ExportDocumentationCommand::class]);
        }
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__ . '/../../resources/views', 'polygon');
    }
}
