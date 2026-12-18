# simplysmart/wiki

Deweloperski silnik renderowania Wiki/Docs/Preview dla `simplysmart/polygon` (`../polygon/docs/dokumentacja.md`).
Opis: `README.md`.

## Granice paczki

- **Tylko `require-dev`.** Ta paczka nigdy nie jedzie na produkcję (`composer install --no-dev` ją pomija —
  `../polygon` i `simplysmart13` ją wymagają wyłącznie jako `require-dev`;
  `DEPLOY_WITHOUT=wiki` w konfiguracji projektu). Kod produkcyjny polygonu (i żadnej innej paczki) nigdy nie
  odwołuje się do klas `Simplysmart\Wiki\*` — zależność jest **jednokierunkowa**: `wiki -> polygon`.
- **Rola:** implementuje dwa kontrakty polygonu (`Simplysmart\Polygon\Documentation\Contracts\DocumentationPageLoader`,
  `DocumentationExampleRenderer`) żywym renderowaniem Markdown (`league/commonmark`) i Blade (przykłady Preview), plus
  komenda `wiki:export` zapisująca gotowe artefakty, które polygon serwuje bez tej paczki.
- **Nie kopiuj klas polygonu** (DTO strony, rejestr źródeł, trasy, widoki, tłumaczenia dokumentacji zostają w
  polygonie — zawsze obecne, nawet bez `wiki`).
- **Układ paczki:** klasy w `src/app/`, bez własnych widoków/assetów (renderuje widoki polygonu,
  `polygon::documentation.*`, bo `wiki -> polygon` wolno).

## Bramki

PHP ^8.4, `declare(strict_types=1);`, nagłówek licencji z `pint.json`, PER (Pint). `composer check` (Pint, PHPStan
max, PHPUnit) w paczce; testy `tests/Integration` uruchamia projekt
(`php artisan test --compact vendor/simplysmart/wiki/tests/Integration/<plik>`).

**Język:** docs, CHANGELOG, PHPDoc i commity po polsku; identyfikatory po angielsku.
