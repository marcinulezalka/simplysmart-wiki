# simplysmart/wiki

Deweloperski silnik renderowania systemów dokumentacji Wiki, Docs i Preview dla aplikacji zbudowanych na
[`simplysmart/polygon`](https://github.com/marcinulezalka/simplysmart-polygon). Opisuje, jak przetworzyć pliki
`.md` na strony aplikacji — renderowanie Markdown, żywy podgląd przykładów Preview w deweloperskim środowisku oraz
eksport gotowych, statycznych artefaktów na produkcję.

## Dlaczego osobna paczka

Mechanizm Wiki/Docs/Preview (trasy, kontrolery, widoki, rejestr źródeł) zostaje w `simplysmart/polygon` — jest tam
zawsze obecny, także na produkcji. Ta paczka dostarcza wyłącznie *silnik renderujący* (`league/commonmark`, żywe
renderowanie Blade dla przykładów Preview) jako narzędzie deweloperskie: instalowana tylko jako `require-dev`,
nigdy nie trafia na produkcję (`composer install --no-dev`). Produkcja czyta wcześniej wyeksportowany artefakt
statyczny zamiast renderować Markdown w locie.

Zależność jest jednokierunkowa: `simplysmart/wiki` wymaga `simplysmart/polygon` (DTO strony, rejestr źródeł, trasy,
widoki), nigdy odwrotnie.

## Jak działa

1. W środowisku deweloperskim (`composer install` z zależnościami deweloperskimi) `WikiServiceProvider` nadpisuje
   domyślne bindingi polygonu (`Documentation\Contracts\DocumentationPageLoader`,
   `Documentation\Contracts\DocumentationExampleRenderer`) żywym renderowaniem — strony Wiki/Docs/Preview
   renderują się z aktualnej treści `.md` przy każdym żądaniu.
2. Przed wdrożeniem: `php artisan wiki:export` renderuje każdą zarejestrowaną stronę i zapisuje wynik jako
   commitowany artefakt JSON (`docs-static/<system>/<strona>.json`, obok treści źródłowej) — dokładnie to, co dziś
   trzyma cache aplikacji, tylko zapisane raz, z wyprzedzeniem.
3. Na produkcji (`composer install --no-dev`) `simplysmart/wiki` nie jest zainstalowane — domyślne bindingi
   polygonu (`Documentation\StaticPageLoader`, `Documentation\NullExampleRenderer`) czytają ten artefakt. Trasy,
   logowanie do strefy, i18n i motyw kolorystyczny działają bez zmian — tylko krok Markdown→HTML jest już zrobiony.
4. Opcjonalnie `php artisan wiki:export --format=html,md` generuje samodzielną, statyczną publikację
   (`docs-publish/`) do rozpowszechnienia poza aplikacją (bez logowania do strefy).

Szczegóły mechanizmu Wiki/Docs/Preview: `vendor/simplysmart/polygon/docs/dokumentacja.md`.
