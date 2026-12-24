# mixality/reporter

Verzia **0.3.2** (zmeny v [CHANGELOG.md](CHANGELOG.md)).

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

Balíček je vo verejnom repozitári na GitHube; pridajte ho ako `vcs` repozitár (token netreba).

```sh
composer config repositories.mixality-reporter vcs <URL-PRIVATNEHO-REPOZITARA>
composer config --auth github-oauth.github.com <TOKEN>     # alebo gitlab-token / http-basic podľa hostingu repozitára
composer require mixality/reporter:dev-main                 # po vydaní tagu: mixality/reporter:^0.2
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
php artisan vendor:publish --tag=mixality-reporter-views    # views/vendor/mixality-reporter – NEodporúča sa: vlastná kópia zablokuje novinky ďalších verzií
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
| `my_reports` | `true` | zapína „Moje hlásenia“: záložku v okne, číslo noviniek na tlačidle a stránku `/moje` |
| `timezone` | `null` | časové pásmo dátumov v „Moje hlásenia“, napr. `Europe/Bratislava`; `null` = `app.timezone` webu |
| `app_version` | `env('APP_VERSION')` | verzia webu, ktorá sa pošle s hlásením; bez hodnoty sa použije 7 znakov hashu z `.git/HEAD` (ak web má priečinok `.git`), inak sa verzia nepošle |
| `role` | `null` | názov triedy, ktorá povie rolu nahlasovateľa (nižšie); `null` = rola sa nepošle |

`role` je názov **invokable triedy**, nie closure (inak by nefungovalo `config:cache`):

```php
namespace App\Support;

use Illuminate\Contracts\Auth\Authenticatable;

class ReporterRole
{
    public function __invoke(Authenticatable $user): ?string
    {
        return $user->is_admin ? 'admin' : 'majiteľ';
    }
}

// config/mixality-reporter.php
'role' => \App\Support\ReporterRole::class,
```

Trieda sa vytvorí cez kontajner. Výnimka v nej alebo `null` znamená, že sa rola nepošle (hlásenie to nezablokuje).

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

Vložte komponent do hlavného layoutu, čo najvyššie v `<body>` (JS chyby stránky sa zachytávajú až od chvíle, keď sa jeho skript vykoná):

```blade
<x-mixality-reporter::button />
```

Zobrazí plávajúce tlačidlo vpravo dole (`.mxr-open`; polohu možno prepísať vlastným CSS), predvolene zbalené do malého
okrúhleho tlačidla s ikonou. Prvé ťuknutie ho rozbalí na „Nahlásiť chybu alebo zmenu“, ďalšie otvorí okno. Zbalí sa klikom
mimo, klávesom Esc, zatvorením okna alebo po 5 s bez akcie (nie kým je nad ním myš alebo na ňom fokus z klávesnice).
Okno obsahuje formulár (druh, názov, popis, prílohy).
Odkaz na aktuálnu stránku sa doplní sám. Komponent sa vykreslí iba prihlásenému používateľovi, ktorý prejde gate,
a iba ak sú nastavené `url`, `key` a `secret`. Vlastné malé CSS a JS (bez npm, bez buildu, bez Tailwindu) je priamo
v komponente a používa triedy s predponou `mxr-`.

Ak web používa prísnu Content-Security-Policy bez `unsafe-inline` (pre `style-src` a `script-src`), inline CSS a JS
komponentu sa zablokujú; treba ich povoliť (nonce) alebo publikovať a upraviť views.

## Čo sa posiela s hlásením

Okrem druhu, názvu, popisu, odkazu na stránku, mena a e-mailu (z prihláseného používateľa) a príloh posiela balíček pole
`context` (opis v [docs/api-site.md](docs/api-site.md)). Používateľ o tom vie: text v okne to hovorí.

- **Server (PHP):** `route` a `action` stránky, z ktorej sa hlási (nie routy balíčka); v stránke sú iba zašifrované
  (`Crypt::encryptString`) a pri odoslaní sa overia, takže ich nikto nepodvrhne, zlé alebo chýbajúce sa vynechajú;
  `method` je HTTP metóda zobrazenia **stránky** (zvyčajne `GET`, odoslanie hlásenia je vždy `POST`);
  `app_version`, `laravel_version`, `php_version`, `package_version`, `user_role` (z `role`) a `server_errors`:
  posledných najviac 5 výnimiek **tohto používateľa** za 15 minút (iba trieda, súbor relatívne k `base_path()`, riadok a čas;
  uložené v cache pod kľúčom podľa ID používateľa). Balíček sa na to sám zaregistruje do `reportable()` exception handlera.
- **Prehliadač (vanilla JS v komponente):** `js_errors` (najviac 5 chýb `error` a `unhandledrejection` od načítania stránky),
  `browser`, `viewport`, `device` (šírka < 768 px mobile, < 1024 px tablet, od 1024 px s `pointer:coarse` tablet, inak desktop),
  `locale`, `timezone`, `client_time`. Prehliadačové údaje sú nedôveryhodné: server ich prijme iba cez prísny zoznam.
- **Snímka obrazovky:** v okne je tlačidlo „Pridať snímku obrazovky“. Prehliadač sa sám opýta, čo chce používateľ zdieľať
  (`getDisplayMedia`, vyžaduje HTTPS), balíček z toho vezme jeden obrázok (najviac 1920 px na šírku, PNG; nad 10 MB JPEG),
  hneď zastaví zdieľanie a ukáže náhľad s možnosťou odstrániť. Odíde ako príloha `snimka-obrazovky.png` (resp. `.jpg`)
  a počíta sa do limitov príloh. Tam, kde to prehliadač nevie (mobily, HTTP), sa tlačidlo neukáže.
- **Kreslenie do snímky:** po odfotení (na iPhone po výbere z galérie) sa otvorí editor – pero, šípka, krúžok, obdĺžnik,
  text, farby a „Späť“. Odošle sa jeden obyčajný obrázok so značkami; nič sa nikam neposiela pred tlačidlom „Odoslať“.
  Skúška editora v prehliadači: `scripts/skuska-editora.mjs` (návod na začiatku súboru).
- Celý `context` sa skracuje pod 16 KB (najprv `js_errors`, potom `server_errors`).

**Nikdy sa neposiela:** obsah formulárov stránky, cookies, session, localStorage, hlavičky požiadavky, hodnoty `.env`,
správy výnimiek ani hodnoty premenných.

Appka pole `context` doplní v úlohe #14 (projekt Mixality app); stará appka ho ticho ignoruje, takže balíček funguje s oboma.

## 7. Moje hlásenia (voliteľné)

Zapnuté od 0.4.4; vypnúť sa dá cez `'my_reports' => false` v publikovanom configu (po zmene `php artisan config:clear`,
pri `route:cache` aj `route:clear`). Obsahuje:

- **červené číslo na tlačidle** „Nahlásiť chybu alebo zmenu“: počet vlastných hlásení, ktorých zmenu (`updated_at`) používateľ
  ešte nevidel. Po otvorení záložky „Moje hlásenia“ zmizne;
- **záložka „Moje hlásenia“ v okne**: názov, stav a dátum; po rozbalení história stavov s dátumami, odpovede a dôvod
  zamietnutia; hlásenia s novou zmenou majú červenú bodku (kým používateľ zoznam nezavrie);
- **stránka `GET /mixality-reporter/moje`** (route `mixality-reporter.index`) s tým istým zoznamom, odkaz naň je v záložke.

Údaje idú z `GET /api/v1/site/requests` (nové polia `ref`, `updated_at`, `history`, `replies`, `rejection_reason`, opis
v [docs/api-site.md](docs/api-site.md)). Staršia appka ich neposiela: zoznam sa ukáže ako predtým, bez histórie a bez čísla.

**Ako sa volá appka:**

- Nikdy pri vykreslení stránky webu. Tlačidlo si po načítaní stránky pýta zoznam od servera webu
  (`GET <prefix>/moje/data`, rovnaké `web`, `auth` a gate ako ostatné routy balíčka); podpis robí server, tajný kľúč sa do
  prehliadača nedostane. Chyba sa pri tom ticho ignoruje a stránku nespomalí.
- Odpoveď sa ukladá **pre každého používateľa** do cache webu na **15 minút**. Nové hlásenie cache zneplatní.
- Po chybe alebo 429 sa appka najbližších **15 minút** nevolá; ukáže sa posledná známa kópia (s upozornením) alebo, ak
  žiadna nie je, krátka hláška.
- Texty z appky sa v prehliadači vkladajú iba ako text (nikdy ako HTML).

**Čo je „nové“:** hlásenie, ktorého `updated_at` je novšie než to, čo používateľ videl pri poslednom otvorení zoznamu.
Hlásenie, ktoré používateľ ešte v zozname nevidel, sa počíta od vzniku (zmena do 60 s od vzniku nie je novinka,
appka v tom čase ukladá prílohy). Čo používateľ videl, sa pamätá v **cache webu** (`Cache::forever`, kľúč podľa ID
a e-mailu používateľa): pri `cache:clear` sa zobrazia znova ako nové. Na webe preto musí byť perzistentný cache driver
(`file`, `redis`, `database`…), nie `array` ani `null` (inak sa appka volá pri každom zobrazení a čísla nefungujú).

## 8. Kto vidí všetko: gate `mixality-report-all` (od 0.4)

Bez definície vidí každý v „Moje hlásenia“ iba svoje hlásenia. Majiteľovi a adminom webu dajte prístup ku všetkým
hláseniam webu (aby sa neposielalo to isté dvakrát); môžu na ne aj odpovedať:

```php
Gate::define('mixality-report-all', fn ($user) => $user->is_admin);
```

Rozsah určuje vždy server webu (brána), nikdy prehliadač. Detail požiadavky, odpovede a obrázky fungujú iba pri
`my_reports => true`.

## 9. Odkaz na požiadavku a chyby webu (od 0.4)

- `https://web/…#mixality-request=<číslo>` otvorí okno reportera priamo na požiadavke (takéto odkazy posiela appka v e-mailoch).
- Chyby webu (výnimky, ktoré web hlási, s chybou 500) idú do appky automaticky: trieda, skrátená správa (dlhé čísla
  skryté), súbor:riadok, adresa bez parametrov, počet. Rovnaká chyba najviac raz za 10 min, až po odoslaní odpovede
  používateľovi. Vypnutie: `MIXALITY_REPORTER_ERRORS=false`.

## Aktualizácia z 0.3

`composer require mixality/reporter:^0.4`, potom `php artisan view:clear`. Ak ste publikovali views
(`views/vendor/mixality-reporter`), porovnajte ich s novými (logo, karty) alebo ich zmažte.

## Limity príloh

Kontroluje ich už balíček podľa `docs/api-site.md`: najviac 5 súborov po 10 MB, spolu najviac 27 MB, povolené prípony
`png, jpg, jpeg, webp, gif, pdf, txt, zip, doc, docx, xls, xlsx, mp4, mov, webm`; SVG a HTML sa odmietnu aj po premenovaní.
Snímka obrazovky sa počíta ako súbor. Denný limit 200 MB na kľúč kontroluje appka (balíček ukáže zrozumiteľnú hlášku). Server webu musí mať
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
hlásenia“ (GET) sa raz zopakuje s novým nonce a časom; ak zlyhá aj to, ukáže sa posledná známa kópia alebo hláška
„Hlásenia sa teraz nepodarilo načítať, skúste to neskôr.“ a ďalší pokus je najskôr o 15 minút.

## Testy

```sh
composer install
vendor/bin/phpunit
```

Testy používajú Orchestra Testbench a `Http::fake()`; podpis sa porovnáva s príkladom z `docs/api-site.md`.
