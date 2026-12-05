# mixality/reporter – hlásenia z webu zákazníka do app.mixality.sk

Laravel balíček (Laravel 11–13, PHP ^8.2). Prihlásený majiteľ alebo admin webu zákazníka cez neho nahlási chybu alebo zmenu; balíček ju podpíše a pošle do `POST https://app.mixality.sk/api/v1/site/requests`. Protokol (hlavičky, podpis HMAC, payload, prílohy, chyby) je v `docs/api-site.md` – drž sa ho presne.

## Pravidlá
- Tajný kľúč webu (`MIXALITY_REPORTER_SECRET`) je iba na serveri webu: nikdy v HTML, JS, odpovedi, logu ani v chybovej hláške.
- Podpis a odoslanie robí server (PHP). Prehliadač posiela formulár iba na route balíčka na tom istom webe (CSRF, `auth`).
- E-mail a meno nahlasovateľa sa berú z prihláseného používateľa (`auth()->user()`), nikdy z formulára.
- Kto smie hlásiť, určí web zákazníka cez gate/callback v configu (predvolene nikto) – žiadne tlačidlo pre anonymných návštevníkov.
- Balíček nesmie zhodiť web: výpadok appky = zrozumiteľná hláška, nie výnimka 500. Timeout spojenia max 10 s.
- Rozhranie po slovensky (preklady v `lang/sk`, publikovateľné), kód po anglicky. Commity po slovensky.
- Žiadne závislosti navyše okrem `illuminate/*` (HTTP klient Laravelu).
- README: inštalácia do webu (composer z privátneho repozitára, `.env`, publikovanie configu, kam vložiť tlačidlo).

## Testy
- Orchestra Testbench + PHPUnit: `vendor/bin/phpunit`. Odosielanie testuj cez `Http::fake()`, podpis porovnaj s príkladom z `docs/api-site.md`.
