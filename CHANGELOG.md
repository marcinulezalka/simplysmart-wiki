# Changelog

Format: [Keep a Changelog](https://keepachangelog.com/pl/1.1.0/), wersje: [SemVer](https://semver.org/lang/pl/).

## [Unreleased]

### Added

- Pierwsza wersja: silnik renderowania Markdown (`Documentation\MarkdownRenderer`, `LivePageLoader`,
  `PreviewExample`) wydzielony z `simplysmart/polygon` — paczka dostępna wyłącznie jako `require-dev` (nigdy na
  produkcji), nadpisuje domyślne bindingi `Documentation\Contracts\DocumentationPageLoader` i
  `DocumentationExampleRenderer` polygonu żywym renderowaniem.
- `wiki:export` — eksport statyczny stron Wiki/Docs/Preview: artefakt JSON (`docs-static/`, czytany przez
  `Documentation\StaticPageLoader` polygonu na produkcji) oraz opcjonalna publikacja zewnętrzna MD/HTML
  (`docs-publish/`).
- Właściciel widoków kolumn dokumentacji (`columns.blade.php`, `partials/index.blade.php`, `partials/toc.blade.php`,
  `example.blade.php`, przeniesione z `simplysmart/polygon`, nadal pod namespace `polygon::documentation.*`) —
  górny pasek (CSRF wylogowania, motyw, rozmiar czcionki) zostaje żywy w polygonie, ale sam układ trzech kolumn
  (spis boczny, treść, spis treści, pager) jest bezstanowy i da się zamrozić. `Documentation\LiveColumnsRenderer`
  nadpisuje nowy kontrakt polygonu `Documentation\Contracts\DocumentationColumnsRenderer` żywym renderowaniem
  (woła niezmieniony `Documentation\DocumentationScreen::data()`).
- `wiki:export --format=columns` (domyślny, razem z `json`): eksportuje `.pg-doc__columns` osobno na każdą
  rzeczywistą strefę z dokumentacją (`ZoneDefinition::hasScreens()`) — adresy w spisie bocznym idą przez bieżącą
  strefę żądania, więc ta sama strona ma inny, poprawny plik w każdej strefie (`docs-static/<system>/<strefa>/
  <strona>.html`). Wiąże na czas renderowania każdą strefę przez `Contracts\CurrentZone::within()`, bo w komendzie
  konsolowej nie ma middleware `UseZone`.
