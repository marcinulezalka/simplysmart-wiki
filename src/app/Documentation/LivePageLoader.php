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

use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Filesystem\Filesystem;
use Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader;
use Simplysmart\Polygon\Documentation\DocumentationPage;
use Simplysmart\Polygon\Documentation\RenderedPage;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Przetworzona strona z cache (klucz: plik, czas zmiany, język, wersja MarkdownRenderer); żywe renderowanie
 * Markdown, dostępne tylko w środowisku deweloperskim (`simplysmart/wiki`). Nadpisuje domyślny
 * `Documentation\StaticPageLoader` polygonu (`Providers\WikiServiceProvider`).
 */
final readonly class LivePageLoader implements DocumentationPageLoader
{
    private const string CACHE_PREFIX = 'polygon.documentation.';

    /** Czas życia wpisu (sekundy): zmiana pliku zmienia klucz, stary wpis wygasa sam. */
    private const int CACHE_SECONDS = 86_400;

    /** Rodzaje alertów (klucze `documentation.alerts.*`). */
    private const array ALERTS = ['note', 'tip', 'important', 'warning', 'caution'];

    public function __construct(
        private MarkdownRenderer $renderer,
        private Repository $cache,
        private Application $app,
        private Filesystem $files,
    ) {}

    public function load(DocumentationPage $page): RenderedPage
    {
        $key = self::CACHE_PREFIX . hash('xxh128', implode('|', [$page->file, (string) filemtime($page->file), $this->app->getLocale(), (string) MarkdownRenderer::VERSION]));

        $rendered = $this->cache->remember($key, self::CACHE_SECONDS, fn(): array => $this->renderer->render($this->files->get($page->file), $this->alertLabels())->toArray());

        return RenderedPage::fromArray($rendered);
    }

    /**
     * @return array<string, string>
     */
    private function alertLabels(): array
    {
        $labels = [];

        foreach (self::ALERTS as $kind) {
            $labels[$kind] = PackageText::get('documentation.alerts.' . $kind);
        }

        return $labels;
    }
}
