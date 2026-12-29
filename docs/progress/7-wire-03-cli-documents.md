# 7-wire-03 · Treść dokumentów w inspect

2026-12-29 · alianet/well-known-cli · **completed** lokalnie.
CLI b272e93c804548dee89de8f62028757054d32d71, czysty przed pracą.
Core edb64ad66780d6b7e44b0b8f83f36247cebc7c88, czysty, oraz osobny
eksport tagu 0.2.0 bcc3a28658bbaffa67b72e6b03856e2ad87fcb1f.

## Zakres i decyzje

D5 i raport 5-integracje-01-cli pozostają w mocy dla migracji transportu.
Bez Clienta, zmian zależności, DNS, cURL, TLS, SSRF, limitów lub ResponsePolicy.

- src/WizardCommands.php dodaje opcję, wykrywanie braku API przed pobieraniem i łączny kod wyjścia.
- src/Inspection/Inspector.php zachowuje końcowy URL wraz z Response i pierwszą przyczynę wyniku wdrożenia. Tylko sukces dokumentu według planu uruchamia ocenę raz, również przy niezgodności bajtów lub nagłówków.
- src/Inspection/WireInspection.php wiąże aktywne dokumenty przez ResourceCatalog, basePath i Standard. Wybór parsera według Standard. Kontekst Wire v1 z końcowym URL i rozpoznanym typem oraz parametrami. Brak jednoznacznego typu pozostawia go pustym. Bez wartości z odpowiedzi w diagnostyce. OpaqueFile sprawdza tylko limit retencji. Unsupported dodaje kod unverified. Invalid, Unsupported i LimitExceeded dają 1.
- tests/WizardCommandsTest.php porównuje dokładny tekst i JSON, status, exit i wywołania atrap. README.md i docs/commands.md opisują przykład, zakres i wyniki.
- phpstan.neon.dist, tools/wire-phpstan.php i tools/wire.stub udostępniają PHPStan minimalne sygnatury tylko przy braku ParseContext. Bez autoloadu wykonawczego. Z lokalnym Core powtórzono PHPStan również po wyjęciu pliku stub z kopii.

## Dowody przed i po

Sonda ApplicationTester dla gpc.json, gpc=true, lastUpdate=2026-01-01, origin https://example.com, endpoint opcjonalny. Każdy wariant w text i json, bez flagi. W obu wersjach przed i po identyczne bajty zapisu wyników wraz z exit i DNS/GET, SHA-256 5ab84d7e2721a79fa52e87a598085403b46c04663ae942d3eed571b3602f2a96.

| Próba | result | status | exit | DNS/GET |
|---|---|---:|---:|---:|
| zgodny | ok | 200 | 0 | 1/1 |
| inne bajty {} | content_mismatch | 200 | 1 | 1/1 |
| opcjonalny | missing_optional | 410 | 0 | 1/1 |
| wyjątek pobrania | transport_error | null | 1 | 1/1 |
| 302 i zgodny dokument | ok | 200 | 0 | 2/2 |

Przykład bazowy JSON

```json
{"origin":"https://example.com","endpoints":[{"path":"/.well-known/gpc.json","result":"ok","status":200}]}
```

Odpowiednik text

```text
origin "https://example.com"
endpoints [{"path":"/.well-known/gpc.json","result":"ok","status":200}]
```

Z flagą na 0.2.0 kod 2, DNS/GET 0/0, stały komunikat o wymaganym API.
Z Wire liczby wywołań bez zmian. Przy tym samym planie GPC zmiana samej
odpowiedzi daje invalid_json, depth_limit albo dwa ostrzeżenia GPC dla {}.
Po 302 z wadliwym body końcowy dokument z dopisaną spacją daje parsed
i content_mismatch, exit 1. MUD zgodny bajtowo z planem, ale z 8193 elementami,
daje ok i limit_exceeded, exit 0 → 1. Sprawdzono także unsupported przy obcym
typie, błąd cache, trust.txt, DNT opaque, caldav bez podążania, 404/410, 500
i wyjątek transportu. Porównanie całych raportów wyklucza wypisanie treści,
wartości nagłówków, modelu i celu przekierowania w tych próbach.

## Środowisko i komendy

Docker well-known-cli:8.5, PHP 8.5.12, PHPUnit 11.5.58. Tymczasowe kopie
CLI z vendor po composer install --no-interaction --no-progress poza repo.
vendor/alianet/well-known wskazuje na /work/old z git archive 0.2.0 albo
/work/new z roboczego Core. diff -qr źródeł i testów CLI oraz źródeł Core 0.
ReflectionClass::getFileName i hash_file SHA-256 zgodne z sha256sum źródeł
workspace oraz git show dla Configuration z tagu.

| Plik | SHA-256 |
|---|---|
| /work/old i /work/new src/Document/Configuration.php | e8583ebf1a6ee01d9c2dd4ce754ae504590b91050b8304c1adec3d9ea1075dd1 |
| /work/new/src/Wire/JsonDocumentParser.php | 8edbbcb43ab310d6e11047eaba2fd31a9b926c92e805f08d9c0354e304783783 |
| /work/new/src/Wire/TextParser.php | c52aa4c1f12fdffd05b42373d03a1acea2ceba34f95675dbe996d7042afc63a5 |
| /work/new/src/Wire/OpaqueFile.php | 85e6b5d9975a27c809e98282b83e7218f928aae213a14cb60d19b9cc3a08f634 |

Testy i QA z --network none. Liczby oznaczają testy/asercje.

| Polecenie | 0.2.0 | lokalny Wire | exit końcowy |
|---|---:|---:|---:|
| composer test przed | 163/5455 | 163/5455 | 0 |
| php ../probe.php przed i po | 10 prób | 10 prób | 0 |
| composer test -- --filter 'InspectorTest\|WizardCommandsTest' | 54/501 | 54/531 | 0 |
| composer qa po | 166/5612 | 166/5642 | 0 |
| composer test -- --filter StandardGuidesTest po aktualizacji README | 1/1259 | 1/1259 | 0 |

QA zawiera validate --strict, PHPUnit, PHPStan max, PHPCS z PHPCompatibility
i CS Fixer. composer audit --locked --no-plugins --no-interaction dla wspólnego
tymczasowego locka 0, bez zgłoszeń. Audyt dotyczy metadanych locka.
git diff --check 0. Pierwsza baza lokalna 1 przez pominięcie docs Core w kopii,
powtórzona po uzupełnieniu. W trakcie pracy PHPStan 1 przy brakujących typach,
stałych warunkach i limicie 128 MiB. Poprawiono sygnatury i sprawdzenie API,
QA z memory_limit=512M. PHPCS 2 i CS Fixer 8 przed refaktoryzacją i formatowaniem,
po zmianach oba 0. Bez wyciszeń.

Bez publicznych prób inspekcji, macierzy PHP, zdalnego CI i kwalifikacji
dystrybucji. Parser nie potwierdza zaufania ani zgodności pełnego protokołu.
Następny krok 04-cli-headers, osobna ocena reguł nagłówków Wire.
