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

namespace Simplysmart\Wiki\Tests\Integration;

use Simplysmart\Polygon\Documentation\Contracts\DocumentationColumnsRenderer;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationExampleRenderer;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader;
use Simplysmart\Wiki\Documentation\LiveColumnsRenderer;
use Simplysmart\Wiki\Documentation\LivePageLoader;
use Simplysmart\Wiki\Documentation\PreviewExample;
use Tests\TestCase;

/**
 * Providers\WikiServiceProvider nadpisuje bindIf() polygonu bezwarunkowym bind() — w projekcie z zainstalowanym
 * `wiki` to wiki musi wygrać, niezależnie od kolejności auto-discovery providerów obu paczek.
 */
class WikiServiceProviderTest extends TestCase
{
    public function test_wiki_overrides_the_columns_renderer_with_its_live_implementation(): void
    {
        $this->assertInstanceOf(LiveColumnsRenderer::class, $this->app->make(DocumentationColumnsRenderer::class));
    }

    public function test_wiki_overrides_the_page_loader_with_its_live_implementation(): void
    {
        $this->assertInstanceOf(LivePageLoader::class, $this->app->make(DocumentationPageLoader::class));
    }

    public function test_wiki_overrides_the_example_renderer_with_its_live_implementation(): void
    {
        $this->assertInstanceOf(PreviewExample::class, $this->app->make(DocumentationExampleRenderer::class));
    }
}
