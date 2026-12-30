# Zmeny

## 0.7.2

- Hotové hlásenia sú navrchu a radia sa podľa toho, kedy sa dokončili, nie kedy prišli. Skupiny „Nedávno hotové“ a „Rieši sa“ majú nadpis.
- Hotové má pri názve zelený krúžok s fajkou, zamietnuté sivý s krížikom.

## 0.7.1

- Úchytka sa na mobile už neschováva pri rolovaní; schová sa iba pri písaní.

## 0.7.0

- Tlačidlo už neprekrýva obsah: na mobile a tablete je z neho úzka úchytka na boku, na počítači menší kruh.
- Dá sa potiahnuť na ľubovoľný okraj (vľavo, vpravo, hore, dole), poloha sa pamätá v prehliadači.
- Na mobile sa schová pri písaní a pri rolovaní dole. Keď je niečo nové, vysunie sa a ukáže číslo.

## 0.6.0

Vyžaduje appku s API reportera 0.6 (okno). So staršou appkou ostanú hlásenia, formulár a e-mail.

- Nové okno so záložkami Domov, Hlásenia, Novinky, Kontakt; svetlý aj tmavý režim, samostatné rozloženie pre mobil a počítač. Tlačidlo je hlava Mixa a okno otvorí hneď prvý klik.
- Chat s Mixom: odpovie, pripraví hlásenie na odoslanie alebo otázku pošle Milanovi. Tlačidlo „Pomôcť s textom“ vo formulári. Zapína ho appka pri projekte, predvolene je vypnutý.
- Názov hlásenia sa nevypĺňa, súrne hlásenie, „Máme to, ďakujeme“, poradie želaní, „Funguje to?“, prosba o zavolanie, zmluva a dohoda, oznam o údržbe a stav webu.
- Na počítači sa kreslí do snímky priamo vo formulári.
- `#mixality-reporter` otvorí okno na úvode.
- Zmazané pohľady `partials/logo` a `partials/reports-assets`.

## 0.5.0

- Do snímky obrazovky (aj do obrázka z galérie) sa dá priamo kresliť a písať: pero, šípka, krúžok, obdĺžnik, text, štyri farby, „Späť“. Editor sa po odfotení otvorí sám cez celú obrazovku; vrátiť sa doň dá tlačidlom „Kresliť a písať“ alebo ťuknutím na náhľad.

## 0.4.4

- „Moje hlásenia“ sú predvolene zapnuté (`my_reports => true`). Kto ich nechce, vypne ich v publikovanom configu.

## 0.4.3

- Na iPhone/iPade tlačidlo „Priložiť snímku z galérie“ (Safari nevie zachytiť obrazovku).
- README: nepublikujte pohľad tlačidla – vlastná kópia zablokuje všetky ďalšie novinky balíčka.

## 0.4.2

- Zoznam „Moje hlásenia“ sa pamätá najviac 1 min (predtým 15) a po otvorení detailu sa načíta nanovo – už neukazuje starý krok.
- Hotové a zamietnuté požiadavky staršie ako týždeň (označí appka) sú v zbalenom „Archíve“ na konci zoznamu.
- Pôvodné hlásenie (text a fotky zákazníka) je v detaile zbalené na vrchu.

## 0.4.1

- Text tlačidla je pri prejdení myšou biely (predtým tmavý na tmavom).

## 0.4.0

Vyžaduje appku s API reportera 0.4 (karty). So staršou appkou funguje ako 0.3.

- Logo Mixality na tlačidle namiesto bubliny s výkričníkom.
- „Moje hlásenia“: pri každej požiadavke priebeh s ikonami (kroky a texty posiela appka), kto ju poslal, „Čaká na vašu
  odpoveď“ a tlačidlo „Zobraziť“. Detail požiadavky: správy (aj s obrázkami), otázky s možnosťami a „Iné“, ponuky
  (Schváliť / Zamietnuť) a políčko na odpoveď s obrázkom. Neznámy typ karty sa zobrazí ako text.
- Nová brána `mixality-report-all` (config `gate_all`): kto ju má, vidí všetky hlásenia z webu a môže na ne odpovedať.
  Bez definície každý vidí len svoje.
- Odkaz `#mixality-request=<číslo>` (z e-mailu) otvorí okno priamo na požiadavke.
- Chyby webu (výnimky s chybou 500) idú automaticky do appky, najviac raz za 10 min na chybu, po odoslaní odpovede.
  Bez údajov z formulárov; vypnúť `MIXALITY_REPORTER_ERRORS=false`.
- Obrázok v karte sa dá zväčšiť kliknutím (ďalší klik alebo Esc ho zavrie).
- Okno reportera sa zavrie aj kliknutím mimo neho.
- Oprava: pri `wire:navigate` (Livewire) sa už nehromadia poslucháče a tlačidlo funguje na každej stránke.

## 0.3.2

- Ak appka hlásenie zahodí ako duplikát (rovnaké je ešte otvorené), zobrazí sa „Toto hlásenie sme už prijali.“
- Ak odpoveď z appky nepríde, namiesto „nepodarilo sa odoslať“ sa zobrazí, že hlásenie už možno prišlo a opakované
  odoslanie sa nezapíše dvakrát.

## 0.3.1

- Plávajúce tlačidlo je predvolene zbalené do okrúhleho tlačidla s ikonou (48 px); červené číslo noviniek ostáva na rohu.
  Prvé ťuknutie ho rozbalí na celý názov „Nahlásiť chybu alebo zmenu“, ďalšie otvorí okno. Zbalí sa klikom mimo, klávesom Esc,
  zatvorením okna alebo po 5 s bez akcie (nie kým je nad ním myš alebo na ňom fokus z klávesnice).
- Prístupnosť: `aria-label` s celým názvom a počtom noviniek, `aria-expanded`; pri `prefers-reduced-motion` bez animácie.
  Umiestnenie a CSS triedy (`mxr-open`) ostávajú.

## 0.3.0

- „Moje hlásenia“ (iba pri `my_reports => true`): červené číslo na tlačidle = počet vlastných hlásení so zmenou, ktorú
  používateľ ešte nevidel (zmizne po otvorení zoznamu); v okne nová záložka „Moje hlásenia“ (názov, stav, po rozbalení
  história stavov, odpovede, dôvod zamietnutia, nové s bodkou); stránka `/moje` ukazuje to isté. Okno a zoznam fungujú aj na mobile.
- Údaje z `GET /api/v1/site/requests` (nové polia `ref`, `updated_at`, `history`, `replies`, `rejection_reason`). Staršia appka
  ich neposiela: zoznam funguje ako doteraz, bez čísla.
- Appka sa nevolá pri vykreslení stránky: zoznam si pýta prehliadač od servera webu (nové routy `moje/data` a `moje/seen`).
  Odpoveď sa pre používateľa ukladá do cache na 15 minút; po chybe alebo 429 sa ďalší pokus robí najskôr o 15 minút
  a ukáže sa posledná známa kópia. Stránka `/moje` sama appku nevolá.
- Nové nastavenie `timezone` (časové pásmo dátumov v zozname; `null` = `app.timezone`). Z dlhej histórie a odpovedí sa
  ukáže 30 najnovších.
- Čo používateľ videl, sa pamätá v cache webu (vyžaduje perzistentný cache driver).
- Zmena: text pri nedostupnej appke v zozname je „Hlásenia sa teraz nepodarilo načítať, skúste to neskôr.“; odkaz „Moje hlásenia“
  vo formulári nahradila záložka.

## 0.2.0

- Hlásenie nesie pole `context`: route a action stránky (zašifrované vo formulári), verzie (aplikácia, Laravel, PHP, balíček),
  rola nahlasovateľa, posledné výnimky používateľa za 15 minút (iba trieda, súbor, riadok, čas) a údaje z prehliadača
  (chyby JavaScriptu, prehliadač, veľkosť okna, zariadenie, jazyk, časové pásmo, čas). Nikdy sa neposielajú obsahy formulárov,
  cookies, session, localStorage, hlavičky, `.env` ani správy výnimiek. Podpis sa nemení.
- Tlačidlo „Pridať snímku obrazovky“ vo formulári (iba tam, kde prehliadač vie `getDisplayMedia`), náhľad a odstránenie.
- Nové nastavenia `app_version` (env `APP_VERSION`, inak hash z `.git/HEAD`) a `role` (názov invokable triedy).
- Nové závislosti: `illuminate/encryption`, `illuminate/cache`.
- Text v okne informuje, že sa spolu s hlásením posielajú technické údaje.

## 0.1.0

- Prvé vydanie: config, podpis HMAC, komponent tlačidla s formulárom, route na odoslanie, stránka „Moje hlásenia“,
  README a testy.
