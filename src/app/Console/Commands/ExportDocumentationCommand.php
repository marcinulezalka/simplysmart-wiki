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

namespace Simplysmart\Wiki\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Documentation\DocumentationGroup;
use Simplysmart\Polygon\Documentation\DocumentationItem;
use Simplysmart\Polygon\Documentation\DocumentationPage;
use Simplysmart\Polygon\Documentation\DocumentationScreen;
use Simplysmart\Polygon\Documentation\DocumentationSource;
use Simplysmart\Polygon\Documentation\DocumentationSources;
use Simplysmart\Polygon\Documentation\DocumentationSystem;
use Simplysmart\Polygon\Documentation\RenderedPage;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Simplysmart\Wiki\Documentation\LivePageLoader;

/**
 * Eksportuje strony Wiki/Docs/Preview każdego zarejestrowanego źródła (`Documentation\DocumentationSources::all()`,
 * polygon) do statycznych artefaktów: `--format=json` (domyślny, czytany przez `Documentation\StaticPageLoader`
 * polygonu na produkcji), `--format=columns` (domyślny też, czytany przez `Documentation\StaticColumnsRenderer`
 * polygonu — całe `.pg-doc__columns`, osobno na każdą rzeczywistą strefę z dokumentacją, bo spis boczny niesie jej
 * adresy) i/albo `--format=md,html` (publikacja zewnętrzna, samodzielna, bez aplikacji — `README.md` tej paczki).
 */
final class ExportDocumentationCommand extends Command
{
    protected $signature = 'wiki:export {--source= : Eksportuj tylko źródło o tym kluczu} {--format=json,columns : json,columns,md,html albo all}';

    protected $description = 'Eksportuje strony dokumentacji do statycznych artefaktów (docs-static/, opcjonalnie docs-publish/).';

    private const string STATIC_DIRECTORY = 'docs-static';

    private const string PUBLISH_DIRECTORY = 'docs-publish';

    public function __construct(
        private readonly DocumentationSources $sources,
        private readonly LivePageLoader $loader,
        private readonly Filesystem $files,
        private readonly DocumentationScreen $screen,
        private readonly Factory $views,
        private readonly CurrentZone $currentZone,
        private readonly ZoneRegistry $zones,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $formats = $this->formats();
        $raw = $this->option('source');
        $only = is_string($raw) ? $raw : null;
        $written = 0;

        foreach ($this->sources->all() as $source) {
            if ($only !== null && $source->key !== $only) {
                continue;
            }

            $written += $this->exportSource($source, $formats);
        }

        if (in_array('columns', $formats, true)) {
            $written += $this->exportColumns($only);
        }

        $this->info("Wyeksportowano {$written} stron(y) [" . implode(',', $formats) . '].');

        return self::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function formats(): array
    {
        $raw = $this->option('format');
        $option = is_string($raw) ? $raw : 'json,columns';

        return $option === 'all' ? ['json', 'columns', 'md', 'html'] : array_values(array_filter(array_map('trim', explode(',', $option))));
    }

    /**
     * @param list<string> $formats
     */
    private function exportSource(DocumentationSource $source, array $formats): int
    {
        $count = 0;

        foreach ($source->files() as $slug => $file) {
            $page = new DocumentationPage($source, $slug, $file);
            $rendered = $this->loader->load($page);

            if (in_array('json', $formats, true)) {
                $this->writeJson($source, $slug, $rendered);
            }

            if (in_array('md', $formats, true)) {
                $this->writeMarkdown($source, $slug, $file);
            }

            if (in_array('html', $formats, true)) {
                $this->writeHtml($source, $slug, $rendered);
            }

            $count++;
        }

        if (in_array('html', $formats, true)) {
            $this->writeIndexHtml($source);
        }

        return $count;
    }

    /**
     * Kolumny (sidebar + treść + spis treści strony) osobno na każdą rzeczywistą strefę z dokumentacją
     * (ZoneDefinition::hasScreens() — ten sam warunek, pod którym Zones\ZoneRouteRegistrar w ogóle rejestruje jej
     * trasy dokumentacji): adresy w spisie bocznym (Documentation\DocumentationUrls::page()) idą przez bieżącą
     * strefę żądania, więc ta sama treść ma inny, poprawny adres w każdej strefie — nie da się ich zapiec wspólnie.
     * `CurrentZone::within()` wiąże na czas renderowania strefę, którą normalnie ustawia middleware UseZone przy
     * żywym żądaniu (tu go nie ma — to komenda konsolowa).
     */
    private function exportColumns(?string $only): int
    {
        $count = 0;

        foreach ($this->liveZones() as $zone) {
            $count += $this->currentZone->within($zone, fn(): int => $this->exportColumnsInZone($zone, $only));
        }

        return $count;
    }

    /**
     * @return list<ZoneDefinition>
     */
    private function liveZones(): array
    {
        return array_values(array_filter($this->zones->all(), static fn(ZoneDefinition $zone): bool => $zone->hasScreens()));
    }

    private function exportColumnsInZone(ZoneDefinition $zone, ?string $only): int
    {
        $count = 0;

        foreach (DocumentationSystem::cases() as $system) {
            foreach ($this->sources->visible($system, $zone->name) as $source) {
                if ($only !== null && $source->key !== $only) {
                    continue;
                }

                foreach ($source->files() as $slug => $file) {
                    $page = new DocumentationPage($source, $slug, $file);
                    $html = $this->views->make('polygon::documentation.columns', $this->screen->data($page, $zone->name))->render();

                    $this->writeIfChanged($this->columnsPath($source, $zone->name, $slug), $html);

                    $count++;
                }
            }
        }

        return $count;
    }

    private function columnsPath(DocumentationSource $source, string $zone, string $slug): string
    {
        return dirname($source->path) . '/' . self::STATIC_DIRECTORY . '/' . $source->system->value . '/' . $zone . '/' . $slug . '.html';
    }

    private function writeJson(DocumentationSource $source, string $slug, RenderedPage $rendered): void
    {
        $content = json_encode($rendered->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n";

        $this->writeIfChanged($this->path($source, self::STATIC_DIRECTORY, $slug, 'json'), $content);
    }

    private function writeMarkdown(DocumentationSource $source, string $slug, string $file): void
    {
        $this->writeIfChanged($this->path($source, self::PUBLISH_DIRECTORY, $slug, 'md'), $this->files->get($file));
    }

    private function writeHtml(DocumentationSource $source, string $slug, RenderedPage $rendered): void
    {
        $html = $this->staticLinks($rendered->html);
        $document = '<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8"><title>' . e($rendered->title) . '</title></head><body>' . $html . '</body></html>';

        $this->writeIfChanged($this->path($source, self::PUBLISH_DIRECTORY, $slug, 'html'), $document);
    }

    /**
     * Spis strony (`<system>/index.html`): jedna strona na źródło (eksport nie łączy kluczy kilku źródeł tego samego
     * systemu — osobne repozytorium paczki eksportuje osobno).
     */
    private function writeIndexHtml(DocumentationSource $source): void
    {
        $items = array_map(static fn(DocumentationGroup $group): string => '<h2>' . e($group->title) . '</h2><ul>' . implode('', array_map(
            static fn(DocumentationItem $item): string => '<li><a href="' . e($item->slug) . '.html">' . e($item->title) . '</a></li>',
            $group->items,
        )) . '</ul>', $source->index()->groups);

        $document = '<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8"><title>' . e($source->system->value) . '</title></head><body>' . implode('', $items) . '</body></html>';

        $this->writeIfChanged($this->directory($source, self::PUBLISH_DIRECTORY) . '/index.html', $document);
    }

    /**
     * Linki między stronami (`strona.md`, `../wiki/strona.md`) wskazują `.html` zamiast `.md`, żeby działały po
     * otwarciu wyeksportowanych plików bezpośrednio w przeglądarce, bez aplikacji.
     */
    private function staticLinks(string $html): string
    {
        return (string) preg_replace('~(href="(?:\.\./(?:wiki|docs|preview)/)?[a-z0-9-]+)\.md(#[^"]*)?"~', '$1.html$2"', $html);
    }

    private function path(DocumentationSource $source, string $directory, string $slug, string $extension): string
    {
        return $this->directory($source, $directory) . '/' . $slug . '.' . $extension;
    }

    private function directory(DocumentationSource $source, string $directory): string
    {
        return dirname($source->path) . '/' . $directory . '/' . $source->system->value;
    }

    private function writeIfChanged(string $path, string $content): void
    {
        if ($this->files->isFile($path) && $this->files->get($path) === $content) {
            return;
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $content);
    }
}
