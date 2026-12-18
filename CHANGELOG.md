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
