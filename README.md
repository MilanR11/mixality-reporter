# mixality/reporter

Laravel balíček (Laravel 11–13, PHP ^8.2) na hlásenia z webu zákazníka do app.mixality.sk. Prihlásený používateľ,
ktorému to web dovolí, cez tlačidlo na webe nahlási chybu, zmenu alebo otázku. Balíček hlásenie podpíše (HMAC-SHA256)
a odošle zo servera webu na `POST https://app.mixality.sk/api/v1/site/requests`. Protokol je v [docs/api-site.md](docs/api-site.md).

Meno a e-mail nahlasovateľa sa berú vždy z prihláseného používateľa (`auth()->user()`), nikdy z formulára.
Tajný kľúč webu je iba na serveri: nikdy sa nedostane do HTML, JS, odpovede, logu ani chybovej hlášky.

## 1. Kľúč webu v appke

1. V app.mixality.sk sa prihláste ako admin: **Projekty → projekt → Kľúče webu → Vytvoriť kľúč**.
2. Appka ukáže **verejný identifikátor** (`mxk_…`) a **tajný kľúč** (64 hexadecimálnych znakov). Tajný kľúč sa ukáže
   **iba raz**. Ak ho stratíte, kľúč zrušte a vytvorte nový (zrušený kľúč prestane fungovať hneď).
3. Identifikátor patrí do `MIXALITY_REPORTER_KEY`, tajný kľúč do `MIXALITY_REPORTER_SECRET` (pozri nižšie).

> Návod v appke a `docs/api-site.md` uvádzajú názvy `MIXALITY_URL`, `MIXALITY_SITE_KEY` a `MIXALITY_SITE_SECRET`.
> Tento balíček číta **iné názvy** (nižšie); do `.env` webu patria tie.

## 2. Inštalácia do webu

Balíček je v privátnom repozitári. Pridajte ho ako `vcs` repozitár a nastavte prístupový token.

```sh
composer config repositories.mixality-reporter vcs <URL-PRIVATNEHO-REPOZITARA>
composer config --auth github-oauth.github.com <TOKEN>     # alebo gitlab-token / http-basic podľa hostingu repozitára
composer require mixality/reporter:dev-main                 # po vydaní tagu: mixality/reporter:^0.1
```

Token nikdy necommitujte: `composer config --auth` ho zapíše do `auth.json`, ktorý patrí do `.gitignore` webu
(alebo použite globálny `--global`, alebo premennú `COMPOSER_AUTH` na serveri).

ServiceProvider sa zaregistruje sám (auto-discovery).

## 3. `.env`

```
MIXALITY_REPORTER_URL=https://app.mixality.sk
MIXALITY_REPORTER_KEY=mxk_…
MIXALITY_REPORTER_SECRET=…64 hex znakov…
```

`MIXALITY_REPORTER_URL` netreba uvádzať, predvolená hodnota je `https://app.mixality.sk`.
Tajný kľúč dávajte iba do `.env` na serveri (do `.env.example` iba prázdnu hodnotu).

## 4. Konfigurácia (voliteľné)

```sh
php artisan vendor:publish --tag=mixality-reporter-config   # config/mixality-reporter.php
php artisan vendor:publish --tag=mixality-reporter-lang     # lang/vendor/mixality-reporter/sk (vlastné texty)
php artisan vendor:publish --tag=mixality-reporter-views    # views/vendor/mixality-reporter (vlastný vzhľad)
```

| Kľúč | Predvolene | Význam |
|---|---|---|
| `url` | `https://app.mixality.sk` | adresa appky |
| `key` / `secret` | – | z `.env` |
| `middleware` | `['web', 'auth']` | middleware routy; `can:<gate>` balíček pridá vždy sám |
| `prefix` | `mixality-reporter` | predpona URL routy |
| `gate` | `mixality-report` | názov gate |
| `timeout` | `10` | sekundy (najviac 10) |
| `locale` | `sk` | jazyk textov balíčka, nezávislý od `app.locale` webu |
| `my_reports` | `false` | zapne stránku „Moje hlásenia“ |

Konfigurácia je bez closures, takže `php artisan config:cache` aj `route:cache` fungujú. Po zmene `.env` alebo configu
spustite `php artisan config:clear`.

## 5. Kto smie hlásiť: gate `mixality-report`

Balíček gate **nedefinuje**. Bez definície nesmie hlásiť nikto: route vráti 403 a tlačidlo sa nevykreslí.
Gate si nadefinujte vo webe, napr. v `app/Providers/AppServiceProvider.php`:

```php
use Illuminate\Support\Facades\Gate;

public function boot(): void
{
    // Reporting is allowed for the owner and admins of the site.
    Gate::define('mixality-report', fn ($user) => $user->is_admin);
}
```

Používateľ musí mať vyplnený e-mail (inak sa hlásenie nedá odoslať). Anonymní návštevníci hlásiť nemôžu.

## 6. Tlačidlo do layoutu

Vložte komponent do hlavného layoutu tesne pred `</body>`:

```blade
<x-mixality-reporter::button />
```

Zobrazí plávajúce tlačidlo „Nahlásiť chybu alebo zmenu“ a okno s formulárom (druh, názov, popis, prílohy).
Odkaz na aktuálnu stránku sa doplní sám. Komponent sa vykreslí iba prihlásenému používateľovi, ktorý prejde gate,
a iba ak sú nastavené `url`, `key` a `secret`. Vlastné malé CSS a JS (bez npm, bez buildu, bez Tailwindu) je priamo
v komponente a používa triedy s predponou `mxr-`.

Ak web používa prísnu Content-Security-Policy bez `unsafe-inline` (pre `style-src` a `script-src`), inline CSS a JS
komponentu sa zablokujú; treba ich povoliť (nonce) alebo publikovať a upraviť views.

## 7. Moje hlásenia (voliteľné)

V configu nastavte `'my_reports' => true`. Stránka `GET /mixality-reporter/moje` (route `mixality-reporter.index`) ukáže
posledné hlásenia prihláseného používateľa z tohto webu: názov, stav a dátum (v časovom pásme webu). Odkaz naň je v okne
formulára.

## Limity príloh

Kontroluje ich už balíček podľa `docs/api-site.md`: najviac 5 súborov po 10 MB, spolu najviac 27 MB, povolené prípony
`png, jpg, jpeg, webp, gif, pdf, txt, zip, doc, docx, xls, xlsx, mp4, mov, webm`; SVG a HTML sa odmietnu aj po premenovaní.
Denný limit 200 MB na kľúč kontroluje appka (balíček ukáže zrozumiteľnú hlášku). Server webu musí mať
`upload_max_filesize` a `post_max_size` aspoň 28 MB, inak PHP prílohy zahodí.

## Čo používateľ uvidí pri chybe

Odpoveď je vždy JSON s krátkou hláškou po slovensky, nikdy chyba 500.

| Situácia | Hláška |
|---|---|
| appka nedostupná, chyba 5xx, 413, sieťová chyba | Hlásenie sa nepodarilo odoslať, skúste neskôr |
| 401 (zlý kľúč, podpis, čas) | Prepojenie webu s hláseniami nie je správne nastavené, kontaktujte správcu |
| 422 | zoznam polí, ktoré treba opraviť |
| 429 | priveľa hlásení za hodinu / prílohy sa teraz nedajú odoslať |

Do logu sa zapíše iba stav, kód chyby appky a názov triedy výnimky (nikdy text výnimky, payload, e-mail ani kľúč).
Pri 401 je v logu napr. `invalid_key` (kľúč zrušený alebo zlý), `invalid_signature` (zlý tajný kľúč) alebo
`stale_timestamp` (nesprávny čas na serveri webu, povolený rozdiel je ±300 s).

Hlásenie (POST) sa pri chybe **neopakuje**: appka ho mohla už uložiť a vzniklo by duplicitné hlásenie. Výpis „Moje
hlásenia“ (GET) sa raz zopakuje s novým nonce a časom.

## Testy

```sh
composer install
vendor/bin/phpunit
```

Testy používajú Orchestra Testbench a `Http::fake()`; podpis sa porovnáva s príkladom z `docs/api-site.md`.
