# simplysmart/wiki

Deweloperski silnik renderowania systemów dokumentacji Wiki, Docs i Preview dla aplikacji zbudowanych na
[`simplysmart/polygon`](https://github.com/marcinulezalka/simplysmart-polygon). Opisuje, jak przetworzyć pliki
`.md` na strony aplikacji — renderowanie Markdown, żywy podgląd przykładów Preview w deweloperskim środowisku oraz
eksport gotowych, statycznych artefaktów na produkcję.

## Dlaczego osobna paczka

Mechanizm Wiki/Docs/Preview (trasy, kontrolery, rejestr źródeł, górny pasek zawsze żywy — formularz wylogowania,
motyw, rozmiar czcionki) zostaje w `simplysmart/polygon` — jest tam zawsze obecny, także na produkcji. Ta paczka
dostarcza *silnik renderujący* (`league/commonmark`, żywe renderowanie Blade dla przykładów Preview) i widoki
bezstanowej zawartości strony (`.pg-doc__columns`: spis boczny, treść, spis treści, pager) jako narzędzie
deweloperskie: instalowana tylko jako `require-dev`, nigdy nie trafia na produkcję (`composer install --no-dev`).
Produkcja czyta wcześniej wyeksportowany artefakt statyczny zamiast renderować Markdown i te widoki w locie.

Zależność jest jednokierunkowa: `simplysmart/wiki` wymaga `simplysmart/polygon` (DTO strony, rejestr źródeł, trasy,
widoki), nigdy odwrotnie.

## Jak działa

1. W środowisku deweloperskim (`composer install` z zależnościami deweloperskimi) `WikiServiceProvider` nadpisuje
   domyślne bindingi polygonu (`Documentation\Contracts\DocumentationPageLoader`,
   `Documentation\Contracts\DocumentationExampleRenderer`, `Documentation\Contracts\DocumentationColumnsRenderer`)
   żywym renderowaniem — strony Wiki/Docs/Preview renderują się z aktualnej treści `.md` przy każdym żądaniu.
   `loadViewsFrom` dodaje widoki kolumn (`columns.blade.php`, `partials/index.blade.php`, `partials/toc.blade.php`,
   `example.blade.php`) pod namespace `polygon` — `polygon::documentation.*` rozwiązuje się tak samo niezależnie
   od tego, w której z dwóch paczek fizycznie leży dany plik.
2. Przed wdrożeniem: `php artisan wiki:export` (domyślnie `--format=json,columns`) renderuje każdą zarejestrowaną
   stronę i zapisuje commitowane artefakty: JSON treści (`docs-static/<system>/<strona>.json`) i kolumny
   (`docs-static/<system>/<strefa>/<strona>.html`, osobno na każdą rzeczywistą strefę z dokumentacją — adresy
   w spisie bocznym są strefowe, więc ta sama strona ma inny, poprawny plik w każdej strefie).
3. Na produkcji (`composer install --no-dev`) `simplysmart/wiki` nie jest zainstalowane — domyślne bindingi
   polygonu (`Documentation\StaticPageLoader`, `Documentation\NullExampleRenderer`,
   `Documentation\StaticColumnsRenderer`) czytają te artefakty. Trasy, i18n i motyw kolorystyczny działają bez
   zmian — górny pasek (wylogowanie, motyw, rozmiar czcionki) nadal renderuje polygon na żywo przy każdym żądaniu,
   tylko kolumny i treść są już gotowe.
4. Opcjonalnie `php artisan wiki:export --format=html,md` generuje samodzielną, statyczną publikację
   (`docs-publish/`) do rozpowszechnienia poza aplikacją (bez logowania do strefy).

Szczegóły mechanizmu Wiki/Docs/Preview: `vendor/simplysmart/polygon/docs/dokumentacja.md`.
