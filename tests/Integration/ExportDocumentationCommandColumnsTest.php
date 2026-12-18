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

use Illuminate\Support\Facades\Artisan;
use Simplysmart\Polygon\Documentation\DocumentationSource;
use Simplysmart\Polygon\Documentation\DocumentationSources;
use Simplysmart\Polygon\Documentation\DocumentationSystem;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * `wiki:export --format=columns`: eksportuje `.pg-doc__columns` osobno na każdą rzeczywistą strefę z dokumentacją —
 * strona źródła strefowego trafia do pliku tej strefy, a nie powstaje wcale dla strefy, w której źródło nie jest
 * widoczne (Documentation\DocumentationSources::visible()). ZoneTestCase (polygon) rejestruje strefy testowe alpha
 * i beta, obie z dokumentacją (ZoneDefinition::hasScreens()).
 */
class ExportDocumentationCommandColumnsTest extends ZoneTestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir() . '/wiki-export-columns-test-' . uniqid();
        mkdir($this->root . '/scoped', 0755, true);
        mkdir($this->root . '/global', 0755, true);
        file_put_contents($this->root . '/scoped/example.md', "# Przykład\n\nTreść strefowa.\n");
        file_put_contents($this->root . '/global/example.md', "# Przykład\n\nTreść globalna.\n");
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->root);

        parent::tearDown();
    }

    public function test_columns_are_exported_only_for_the_zone_where_a_zone_scoped_source_is_visible(): void
    {
        $this->app->make(DocumentationSources::class)->add(
            new DocumentationSource(DocumentationSystem::Docs, 'fixture-scoped', $this->root . '/scoped', zone: 'alpha'),
        );

        Artisan::call('wiki:export', ['--source' => 'fixture-scoped', '--format' => 'columns']);

        $alpha = $this->root . '/docs-static/docs/alpha/example.html';
        $beta = $this->root . '/docs-static/docs/beta/example.html';

        $this->assertFileExists($alpha);
        $this->assertStringContainsString('Treść strefowa', (string) file_get_contents($alpha));
        $this->assertFileDoesNotExist($beta);
    }

    public function test_a_zone_independent_source_still_gets_a_separate_artifact_per_zone(): void
    {
        $this->app->make(DocumentationSources::class)->add(
            new DocumentationSource(DocumentationSystem::Wiki, 'fixture-global', $this->root . '/global'),
        );

        Artisan::call('wiki:export', ['--source' => 'fixture-global', '--format' => 'columns']);

        $alpha = $this->root . '/docs-static/wiki/alpha/example.html';
        $beta = $this->root . '/docs-static/wiki/beta/example.html';

        $this->assertFileExists($alpha);
        $this->assertFileExists($beta);
        $this->assertNotSame(file_get_contents($alpha), file_get_contents($beta));
    }

    private function removeDirectory(string $directory): void
    {
        if (! is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            $path = $directory . '/' . $entry;

            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        rmdir($directory);
    }
}
