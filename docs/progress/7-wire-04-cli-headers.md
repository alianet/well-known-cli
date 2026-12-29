# 7-wire-04 · Nagłówki odpowiedzi CLI

2026-12-29 · alianet/well-known-cli · b272e93c804548dee89de8f62028757054d32d71
z zachowanymi roboczymi zmianami 03. Core edb64ad66780d6b7e44b0b8f83f36247cebc7c88
oraz osobny git archive 0.2.0 bcc3a28658bbaffa67b72e6b03856e2ad87fcb1f.
Uwzględniono 03, Core 09-N8 i 16-DOC-QA oraz raport Clienta 02.
MCP prepare_context nie ma konfiguracji CLI, sprawdzono źródła lokalne.

## Zakres i odbiór

- src/Inspection/Inspector.php i WireInspection.php przekazują tę samą odpowiedź po sukcesie GET do parsera oraz oceny reguł odbiorcy. Zachowano pierwszą przyczynę wyniku publikacji Http/ResponsePolicy. Brak lub duplikat typu pozostawia kontekst parsera bez MIME.
- Nowe src/Inspection/WireFields.php i WireHeaders.php przygotowują pola i przekazują wartości do HeaderRule::matchesValues. Wymagalność i porównania pochodzą z Wire/ResponseHeaderPolicy. Brak rodzica lub jego wadliwa składnia pomija dziecko. Nieobecny opcjonalny nagłówek jest neutralny, wadliwy opcjonalny daje ostrzeżenie.
- src/WizardCommands.php łączy wyniki. Błąd obowiązkowy lub niezweryfikowana reguła daje 1. Brak API wykrywany przed DNS daje 2. tools/wire.stub uzupełnia sygnatury PHPStan dla 0.2.0 bez autoloadu wykonawczego.
- README.md zawiera macierz 39 polityk i format wire.headers, docs/commands.md opisuje kody wyjścia.
- tests/WireHeadersTest.php sprawdza każdą politykę bez dodawania tras, w tym alternatywy MIME, charset, dokładność profili, Cache-Control, daty, ETag, Link i CORS Matrix. Test kolektora potwierdza reset po 103 i obie linie końcowe. CurlTransport już resetował listy na HTTP/ i dopisywał wartości pod nazwą małymi literami. Response::values zwraca całą listę.
- tests/WizardCommandsTest.php porównuje pełne raporty JSON i text oraz liczniki DNS/GET w obu trybach. Duplikat po 302 daje mime_mismatch, parsed i error.content-type.duplicate. Błędne JSON z poprawnymi nagłówkami daje content_mismatch, invalid i headers.ok. Brak Expires przy zgodnym Repute daje warning i exit 0. Opcjonalne 404/410 pozostają informacyjne. Bez ujawniania wartości i bez dodatkowego I/O.

Bez migracji transportu, zmian TLS, DNS, SSRF, limitów, przekierowań, zależności i locków.
Zakres obejmuje prosty Link z rel jak w Core. Rozszerzenia dają unverified.link.
Daty sprawdzane w IMF-fixdate. Bez pełnej walidacji URI, obliczeń świeżości,
autoryzacji CORS lub potwierdzenia zaufania. Źródła składni
[RFC 9110](https://www.rfc-editor.org/rfc/rfc9110.html),
[RFC 9111](https://www.rfc-editor.org/rfc/rfc9111.html#section-5.2),
[RFC 9264](https://www.rfc-editor.org/rfc/rfc9264.html#section-5),
[RFC 8288](https://www.rfc-editor.org/rfc/rfc8288.html#section-3)
i [Fetch](https://fetch.spec.whatwg.org/#http-new-header-syntax).

## Weryfikacja

Docker well-known-cli:8.5, PHP 8.5.12, PHPUnit 11.5.58, memory_limit 512M dla QA.
Kopie CLI z vendor i zgodnym manifestem z 03, identyczny tymczasowy lock.
Testy i QA z --network none. ReflectionClass::getFileName i hash_file zgodne
z sha256sum workspace i git show dla Configuration z tagu. Na tagu potwierdzono
brak HeaderRule, ResponseHeaderPolicy i JsonDocumentParser.

| Plik | SHA-256 |
|---|---|
| /work/old oraz /work/new src/Document/Configuration.php | e8583ebf1a6ee01d9c2dd4ce754ae504590b91050b8304c1adec3d9ea1075dd1 |
| /work/new/src/Wire/HeaderRule.php | 89f61bcf731e358f82036102ab93e08fd7ab4aa8c3a03a19c8c71712db2b8232 |
| /work/new/src/Wire/ResponseHeaderPolicy.php | 6c29e8181c953b91b1f79b249c5685b79c9dce0f2b4afaea4c785ffbe093b53e |
| /work/new/src/Wire/JsonDocumentParser.php | 8edbbcb43ab310d6e11047eaba2fd31a9b926c92e805f08d9c0354e304783783 |
| /work/cli oraz /work/second src/Inspection/WireHeaders.php | da76f5b0404e9627164cfa8934263ea662b3525229b4e62e39fdccd4ec11c170 |

| Polecenie | 0.2.0 testy/asercje | lokalny Core testy/asercje | exit |
|---|---|---|---|
| composer test przed | 166/5612 | 166/5642 | 0 |
| composer test -- --filter 'InspectorTest\|WizardCommandsTest\|WireHeadersTest' | 58/535 | 58/634 | 0 |
| composer qa | 170/5646 | 170/5745 | 0 |

Na 0.2.0 pominięto dwa testy wymagające polityk Wire w obu przebiegach po zmianach.
QA obejmuje validate --strict, PHPUnit, PHPStan max, PHPCS z PHPCompatibility
oraz CS Fixer dry-run (ostrzeżenie o wersji PHP powyżej minimum 8.3).
composer audit --locked --no-plugins --no-interaction dla wspólnego locka
exit 0, bez advisory w metadanych. git diff --check i diff -qr źródeł Core,
CLI, testów, narzędzi i dokumentacji CLI przed dopisaniem raportu exit 0.

Pierwsza próba bazowa z Wire exit 1 przez brak README Core w kopii,
powtórzona po uzupełnieniu. Nowy test WireAssesses przed implementacją
exit 1, brak wire.headers. Pośrednie PHPCS 1 (złożoność), PHPStan 1
(brak default w teście), CS Fixer 8 (importy) poprawiono bez wyciszeń.
Bez zdalnego CI, innych wersji PHP, publicznych żądań inspektora i prób
instalacji dystrybucyjnej. Bez zmian innych paczek i operacji wydawniczych.

**Status completed lokalnie.** Następny osobny prompt 05-bundle.
