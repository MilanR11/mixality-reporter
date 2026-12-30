# API webov zákazníkov (`/api/v1/site/requests`)

Podklad pre balíček `mixality/reporter`: cez toto API posiela web zákazníka hlásenia (chyba, zmena, otázka) do projektu
v aplikácii Mixality. Hlásenie vznikne ako **nová požiadavka** v projekte kľúča a admin dostane upozornenie.
Kód na strane servera: `app/Http/Middleware/VerifySiteKey.php`, `app/Support/SiteSignature.php`,
`app/Actions/Requests/SubmitSiteRequest.php`, `app/Http/Controllers/Api/Site/SiteRequestController.php`.

## Nastavenie na webe

Admin vytvorí kľúč v administrácii: **Projekty → projekt → Kľúče webu → Vytvoriť kľúč**. Tajný kľúč sa ukáže iba raz
(v databáze je uložený šifrovane a nedá sa znova zobraziť; stratený kľúč sa zruší a vytvorí sa nový). Web ho dostane v `.env` (hotový balíček s tlačidlom: [mixality/reporter](https://github.com/MilanR11/mixality-reporter); celý návod ukáže admin po vytvorení kľúča):

```
MIXALITY_REPORTER_URL=https://app.mixality.sk
MIXALITY_REPORTER_KEY=mxk_…          # verejný identifikátor kľúča (ide v hlavičke)
MIXALITY_REPORTER_SECRET=…          # tajný kľúč (64 hex znakov), slúži iba na podpis
```

**Hlásenia musí posielať server webu, nikdy prehliadač** – tajný kľúč nesmie vidieť návštevník. Formulár na webe odošle
údaje serveru webu a ten zavolá toto API. Zrušený kľúč prestane fungovať hneď.
Tajomstvá sú šifrované kľúčom `APP_KEY` aplikácie: pri jeho výmene treba starý kľúč ponechať v `APP_PREVIOUS_KEYS`,
inak sa existujúce tajné kľúče nedajú prečítať a hlásenia budú odmietnuté.

## Hlavičky (povinné pri každom volaní)

| Hlavička | Obsah |
|---|---|
| `X-Mixality-Key` | verejný identifikátor kľúča (`mxk_…`) |
| `X-Mixality-Timestamp` | aktuálny čas, unixové sekundy (iba číslice). Povolený rozdiel od času servera je **±300 s** |
| `X-Mixality-Nonce` | náhodný reťazec 16–64 znakov z `A-Z a-z 0-9 _ -`. **Každé volanie nový**; použité nonce sa odmietne (aj keď predošlé volanie skončilo chybou 422) |
| `X-Mixality-Signature` | podpis, 64 hex znakov **malými písmenami** |

Odporúčané je aj `Accept: application/json`.

## Podpis

`podpis = hex( HMAC-SHA256( tajný kľúč, kanonický reťazec ) )`

Kanonický reťazec má **päť riadkov oddelených znakom `\n`** (LF, bez `\r`) a **bez koncového `\n`**:

```
METHOD
cesta
timestamp
nonce
sha256(payload)
```

- `METHOD` – `POST` alebo `GET` veľkými písmenami.
- `cesta` – časť URL za doménou **vrátane `?query`, presne tak, ako sa posiela** (bajt po bajte). Pri GET sa e-mail
  kóduje ako `http_build_query` (`@` → `%40`). Hodnota sa musí podpísať v rovnakom tvare, v akom odíde po sieti;
  URL preto skladajte v jednom reťazci a ten podpíšte aj odošlite. Ak aplikácia nebeží v koreni domény, cesta
  obsahuje aj jej prefix (tak ju vidí server).
- `timestamp`, `nonce` – rovnaké hodnoty ako v hlavičkách.
- `sha256(payload)` – hex (malé písmená) z **presného reťazca poľa `payload`** tak, ako ho posielate (bez úprav, aj
  s prípadnými medzerami či koncovým znakom nového riadku). Pri **GET je payload prázdny reťazec**, takže posledný riadok je
  `e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855` (hash prázdneho reťazca, nie prázdny riadok).

Súbory sa do podpisu nepočítajú; viažu sa naň cez odtlačky `sha256` v poli `payload.files`.

### Príklad výpočtu

Pevné hodnoty (dajú sa použiť na vlastný test; overuje ich aj `tests/Unit/SiteSignatureTest.php`):

```
tajný kľúč: 0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef
timestamp:  1790000000
nonce:      k3J9xQ2mVb7LtR5wZp0Hs8Yd
```

**POST** s týmto `payload` (jeden riadok, bez koncového znaku nového riadku):

```
{"kind":"bug","title":"Nefunguje formulár","text":"Po kliknutí na Odoslať sa nič nestane.","page_url":"https://web-zakaznika.sk/kontakt","reporter":{"name":"Jana Nováková","email":"jana@firma.sk"},"files":[{"name":"obrazovka.png","sha256":"50f5efa54ee331566ef3878df26559f4e99a850adc83dcbaeff96eb334d34979"}]}
```

```
sha256(payload) = 29173ed7ef57783cc9af7cbf5979f1b2626bb79d96ba746c836bab5e89d7a52b

kanonický reťazec:
POST
/api/v1/site/requests
1790000000
k3J9xQ2mVb7LtR5wZp0Hs8Yd
29173ed7ef57783cc9af7cbf5979f1b2626bb79d96ba746c836bab5e89d7a52b

X-Mixality-Signature = 1195debb902b86055a88ead3c0f64f271db1b46ebf785dc22cdfbb196f201e16
```

(Odtlačok prílohy `50f5efa5…4979` je `sha256` súboru s obsahom `obsah-prilohy`.)

**GET** pre `jana@firma.sk`:

```
kanonický reťazec:
GET
/api/v1/site/requests?email=jana%40firma.sk
1790000000
k3J9xQ2mVb7LtR5wZp0Hs8Yd
e3b0c44298fc1c149afbf4c8996fb92427ae41e4649b934ca495991b7852b855

X-Mixality-Signature = 4e2aa6e75c5214cc5f1ecb7afe31d11c205be49e932ae022b6d8e0fe68ac1f09
```

**PHP** (Laravel):

```php
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

$secret = config('services.mixality.secret');   // MIXALITY_REPORTER_SECRET
$path = '/api/v1/site/requests';
$timestamp = (string) time();
$nonce = Str::random(32);                       // 16–64 znakov A-Za-z0-9

$files = [ ['name' => 'obrazovka.png', 'path' => '/tmp/obrazovka.png'] ];
$payload = json_encode([
    'kind' => 'bug', 'title' => 'Nefunguje formulár', 'text' => '…',
    'page_url' => 'https://web-zakaznika.sk/kontakt',
    'reporter' => ['name' => 'Jana Nováková', 'email' => 'jana@firma.sk'],
    'files' => array_map(fn ($f) => ['name' => $f['name'], 'sha256' => hash_file('sha256', $f['path'])], $files),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

$canonical = implode("\n", ['POST', $path, $timestamp, $nonce, hash('sha256', $payload)]);
$signature = hash_hmac('sha256', $canonical, $secret);

$request = Http::withHeaders([
    'X-Mixality-Key' => config('services.mixality.key'),
    'X-Mixality-Timestamp' => $timestamp,
    'X-Mixality-Nonce' => $nonce,
    'X-Mixality-Signature' => $signature,
])->acceptJson();

foreach ($files as $f) {
    $request = $request->attach('files[]', file_get_contents($f['path']), $f['name']);
}

$response = $request->post(config('services.mixality.url').$path, ['payload' => $payload]);
```

**Shell** (`payload.json` obsahuje presne `payload`, bez koncového nového riadku):

```sh
SECRET=0123456789abcdef0123456789abcdef0123456789abcdef0123456789abcdef
HASH=$(sha256sum payload.json | cut -d' ' -f1)
printf '%s\n%s\n%s\n%s\n%s' POST /api/v1/site/requests 1790000000 k3J9xQ2mVb7LtR5wZp0Hs8Yd "$HASH" \
  | openssl dgst -sha256 -hmac "$SECRET" -hex | awk '{print $NF}'
# → 1195debb902b86055a88ead3c0f64f271db1b46ebf785dc22cdfbb196f201e16
```

`printf '%s'` bez `\n` na konci je dôležité: `echo` by pridal koncový nový riadok a podpis by nesedel.

## POST `/api/v1/site/requests` – nové hlásenie

`multipart/form-data`:

- pole `payload` – JSON objekt (najviac 64 kB) zapísaný ako text, **presne ten istý reťazec, z ktorého je podpis**;
- polia `files[]` – prílohy (nepovinné), v **rovnakom poradí** ako `payload.files`.

```json
{
  "kind": "bug",
  "title": "Nefunguje formulár",
  "text": "Po kliknutí na Odoslať sa nič nestane.",
  "page_url": "https://web-zakaznika.sk/kontakt",
  "reporter": { "name": "Jana Nováková", "email": "jana@firma.sk" },
  "context": { "route": "kontakt.odoslat", "action": "App\\Http\\Controllers\\KontaktController@odoslat", "app_version": "2.4.1" },
  "files": [ { "name": "snimka-obrazovky.png", "sha256": "50f5efa5…4979" } ]
}
```

| Pole | Pravidlo |
|---|---|
| `kind` | povinné: `bug` (chyba), `change` (zmena), `question` (otázka) – rovnaké druhy ako v portáli |
| `title` | povinné, najviac 255 znakov (orezajú sa medzery na okrajoch) |
| `text` | povinné, najviac 10 000 znakov; ukladá sa ako text a nikdy sa nevykresľuje ako HTML |
| `page_url` | nepovinné, `http`/`https` URL, najviac 2048 znakov (stránka, z ktorej hlásenie prišlo) |
| `reporter.name` | povinné, najviac 255 znakov |
| `reporter.email` | povinné, platný e-mail; ukladá sa malými písmenami |
| `context` | nepovinný objekt, pozri nižšie („Kontext zo stránky“) |
| `files` | nepovinné pole, najviac 5 položiek; každá `name` (povinné, najviac 200 znakov) a `sha256` (hex malými písmenami) |

**Prílohy** majú prísnejšie limity než portál: najviac **5 súborov** na hlásenie, každý najviac **10 MB**, a najviac **200 MB príloh
na kľúč za posledných 24 hodín** (konštanty `SiteKey::MAX_FILES`, `MAX_FILE_KILOBYTES`, `DAILY_STORAGE_BYTES`; po prekročení
dennej sumy `429` s `site_storage_limit`, pozri Chyby). Povolené prípony
`png, jpg, jpeg, webp, gif, pdf, txt, zip, doc, docx, xls, xlsx, mp4, mov, webm` (SVG a HTML sa odmietnu, aj keď sa premenujú;
typ sa zisťuje z obsahu). Počet súborov musí sedieť s `payload.files`; pre každý súbor `i` musí platiť
`sha256(obsah) == payload.files[i].sha256` a **meno odoslaného súboru (`filename` v multiparte) == `payload.files[i].name`**.
Celé telo požiadavky musí byť menšie než limit hostingu (`post_max_size`, na produkcii 30 MB), prakticky **spolu max. ~28 MB**;
väčšie telo server odmietne ešte pred aplikáciou odpoveďou 413 (s limitmi vyššie je to len rezerva).

### Kontext zo stránky (`context`)

Nepovinný objekt, ktorý pomáha zistiť, kde a pri akej verzii sa chyba stala. Je to súčasť `payload`, takže ho pokrýva
rovnaký podpis (nič sa nemení na hlavičkách ani na výpočte podpisu). **Nikdy sa neposiela nič z obsahu formulárov,
cookies ani session.** Celý JSON kontextu môže mať najviac **16 KB** a vnorenie najviac **4 úrovne** (samotný objekt
kontextu = 1, napr. `context → server_errors → položka` sú 3). Inak `422` s `"error": "context_invalid"`.

Všetky kľúče sú nepovinné; reťazce majú najviac 500 znakov, ak nie je uvedené inak:

| Kľúč | Obsah |
|---|---|
| `route` | názov route |
| `action` | `Controller@metóda` |
| `method` | HTTP metóda |
| `app_version`, `laravel_version`, `php_version`, `package_version` | verzie webu, Laravelu, PHP a balíčka reporter |
| `user_role` | rola prihláseného používateľa na webe |
| `server_errors` | zoznam najviac 5 objektov `{class, file, line, at}` (`line` celé číslo) |
| `js_errors` | zoznam najviac 5 objektov `{message (najviac 300), source, line, at}` |
| `browser` | user agent |
| `viewport` | napr. `"1280x720"` |
| `device` | `mobile`, `desktop` alebo `tablet` |
| `locale`, `timezone`, `client_time` | jazyk, časové pásmo a čas v prehliadači |

**Neznáme kľúče** (aj v položkách chýb) sa potichu zahodia, nie sú chybou. Kľúč so zlým typom, príliš dlhým reťazcom,
neplatným `device` alebo zoznamom nad 5 položiek je `422` `context_invalid`. Kontext vidí iba admin (blok „Kontext zo
stránky“ v detaile požiadavky) a aibot pri návrhu riešenia; zákazník v portáli ho nevidí nikdy.

### Snímka obrazovky

Súbor v `files[]`, ktorého **názov začína `snimka-obrazovky`** a má príponu `png`, `jpg`/`jpeg` alebo `webp` (a obsah je
naozaj taký obrázok), sa v administrácii ukáže ako obrázok priamo v detaile požiadavky. Inak je to bežná príloha:
počíta sa do rovnakých limitov (najviac 5 súborov, každý do 10 MB, 200 MB za 24 hodín na kľúč) a platia pre ňu rovnaké
kontroly (`sha256`, meno). Zákazník ju vidí ako ostatné prílohy vo vlákne požiadavky.

**Úspech – `201 Created`:**

```json
{ "request": { "title": "Nefunguje formulár", "status": "received", "status_label": "Prijatá", "created_at": "2026-12-13T12:00:00+00:00" } }
```

**Duplikát – `200 OK`:** ak ten istý nahlasovateľ cez ten istý kľúč pošle hlásenie s rovnakým druhom, názvom, textom
a obsahom príloh a prvé je ešte otvorené (nie je hotové, odovzdané, zamietnuté ani označené ako duplikát) alebo prišlo
pred menej ako 10 minútami (aj keď ho medzitým uzavreli), nič nové
nevznikne a limity sa nekontrolujú. Odpoveď má `"duplicate": true` a v `request` pôvodnú požiadavku. Upozornenia na nové
hlásenie sa posielajú až po odpovedi.

Čo sa stane: v projekte kľúča vznikne nová požiadavka (stav „nová“, vidí ju zákazník v portáli ako bežnú požiadavku),
príloha sa uloží do vlákna, admin dostane upozornenie (ntfy a e-mail) a zápis do histórie projektu.
**Nahlasovateľ:** web e-mail nijako nedokazuje, preto sa hlásenie **štandardne nepriradí žiadnemu používateľovi** (nemá autora):
uloží sa meno a e-mail z `reporter` a v administrácii aj v portáli je vždy vidieť „Z webu (kľúč <názov>), e-mail: …“ (admin
ho vidí aj s príznakom „neoverený človek“). Ak sa e-mail (bez ohľadu na veľkosť písmen) zhoduje s členom klienta projektu,
ukáže sa navyše „e-mail patrí používateľovi X (neoverené webom)“. Autorom sa člen klienta nastaví iba vtedy, keď admin pri
kľúči zapol „Dôverovať e-mailom z webu“ (predvolene vypnuté); administrátor ani človek iného klienta sa nepriradí nikdy.
E-mailu z `reporter` sa **nič neposiela**.

## GET `/api/v1/site/requests?email=…` – hlásenia nahlasovateľa

Otvorené sú podľa prijatia (najnovšie prvé), za nimi hotové a zamietnuté podľa dokončenia (`finished_at`, naposledy
dokončené prvé). K 50 najnovším sa pridá najviac 20 starších, ktoré sa dokončili za posledných 7 dní.

Vráti najviac 50 najnovších hlásení z webu, ktoré v **projekte tohto kľúča** poslal daný e-mail (bez ohľadu na veľkosť
písmen). Nevrátia sa požiadavky z portálu, ručne zapísané ani cudzích nahlasovateľov či projektov.

```json
{
  "requests": [
    {
      "title": "Nefunguje formulár",
      "status": "rejected",
      "status_label": "Zamietnutá",
      "created_at": "2026-12-13T12:00:00+00:00",
      "ref": "9f2c4e1a7b3d48e0a5c6d1f2b8e47a30",
      "updated_at": "2026-12-14T09:30:00+00:00",
      "history": [
        { "at": "2026-12-13T12:00:00+00:00", "status": "received", "status_label": "Prijatá" },
        { "at": "2026-12-14T09:30:00+00:00", "status": "rejected", "status_label": "Zamietnutá" }
      ],
      "replies": [ { "at": "2026-12-14T09:00:00+00:00", "text": "Pozrieme sa na to." } ],
      "rejection_reason": "Toto nerobíme."
    }
  ]
}
```

Iba **zákaznícky** pohľad. Pôvodné polia ostávajú: `title`, `status` (`received`, `awaiting_customer`, `planned`,
`in_progress`, `delivered`, `rejected`), `status_label` (text pre zákazníka) a `created_at` (ISO 8601). Pribudli:

- `ref` – stály neuhádnuteľný reťazec (32 hexadecimálnych znakov) na rozlíšenie hlásenia; nie je to id. Pre to isté hlásenie
  je vždy rovnaký (mení sa iba pri zmene kľúča aplikácie na serveri) a nedá sa z neho odvodiť id ani iné hlásenie.
- `finished_at` – čas dokončenia alebo zamietnutia, pri otvorenej `null`; neskoršia správa ho neposunie.
- `updated_at` – čas poslednej zmeny viditeľnej zákazníkovi: zmena zákazníckeho stavu, nová odpoveď alebo odoslaná správa o zmene (najmenej `created_at`).
- `history` – `[{at, status, status_label}]` od najstaršej, vždy začína prijatím (`received`). Zapisuje sa iba zmena
  zákazníckeho stavu; interné kroky (napr. roztriedené → zmena mimo dohody, obe „Prijatá“) sa nezobrazia. Posledná položka
  zodpovedá aktuálnemu `status`.
- `replies` – `[{at, text}]` od najstaršej, dva druhy: (1) správy admina, ktoré nie sú interné (bez mena autora a bez
  príloh); (2) odoslané správy o zmenách („Správy zákazníkom“), ktoré patria k hláseniu (cez jeho úlohu alebo priamo
  k hláseniu): `text` = sprievodný text správy (ak je) a text zmien tohto hlásenia (Čo je nové, Kde to nájdete, Ako to
  vyskúšate), `at` = čas odoslania správy. Jedna správa = jedna odpoveď pre hlásenie. Text je obyčajný text bez značiek
  markdown (zoznamy ostanú ako riadky), najviac 5000 znakov na odpoveď. Neodoslané zmeny, zmeny „oznámené inak“, zmeny
  iných hlásení v tej istej hromadnej správe a správy nahlasovateľa ani iných ľudí sa nevrátia. Čas odoslania posúva
  `updated_at`. Nič sa pri tom neodosiela, iba sa zobrazí to, čo už zákazník dostal.
- `rejection_reason` – dôvod zamietnutia, iba keď je hlásenie zamietnuté (inak `null`).

Nikdy sa nevráti interná poznámka, návrh aibota, priorita, text hlásenia, mená interných ľudí, id ani prílohy. Chýbajúci
alebo neplatný `email` → 422.

## Reporter 0.4: priebeh, karty, detail, rozsah (od 2026-12-09)

Návrh: `docs/superpowers/specs/2026-12-09-reporter-komunikacia-design.md`. Appka polia len **pridáva**; staršie balíčky
ich ignorujú.

- `GET /api/v1/site/requests?email=…&scope=own|all` – `scope` predvolene `own` (hlásenia e-mailu), `all` = všetky hlásenia
  **z webu** v projekte kľúča (balíček ho pošle iba pre bránu `mixality-report-all`). Iná hodnota → 422.
  Každá položka navyše: `step` (`received|awaiting_customer|in_progress|testing|delivered|rejected`), `timeline`
  (`[{key, label, icon, at, done, current}]`, ikony z pevnej sady `received|waiting|work|test|done|rejected|question`),
  `reporter_name`, `needs_action` (otvorená ponuka alebo otázka), `archived` (hotová/zamietnutá a bez zmeny dlhšie ako 7 dní – balíček 0.4.2 ju dá do zbaleného archívu), `cards_count` (približne; presne v detaile). Prvá karta detailu môže byť pôvodné hlásenie: `message` s `id: "r"` a `section: "original"` (balíček ju zbalí).
- `GET /api/v1/site/requests/{ref}?email=…&scope=…` → `{request: {…položka…, cards: […]}}`; cudzí `ref` → 404
  `{error: "not_found"}`. Karty: spoločné `id`, `type`, `at`, `author` (`mixality` alebo meno človeka webu), `state`
  (`open|answered|closed`), `fallback_text` (čistý text, vždy vyplnený – pre neznámy typ). Typy:
  `message` (`text`, `images[{id, name}]`), `offer` (`text`, `price` s DPH, `hours`), `reply_box` (posledná, kým
  požiadavka nie je hotová/zamietnutá); `question` (`text`, `options[{id,label}]`, `allow_other`, `images`; pri `answered` aj `answer` a `answered_by`).

- `POST /api/v1/site/requests/{ref}/actions` (multipart `payload` + `files[]`, podpis ako pri hlásení):
  `payload = {type, card_id?, data, actor: {name, email}, scope, files: [{name, sha256}]}`. Prístup k `ref` ako pri detaile
  (podľa `actor.email` a `scope`). Typy:
  - `message` (`data.text`, prílohy ako pri hlásení);
  - `answer` (`card_id` = `q<id>`, `data.option` = id možnosti alebo `data.other_text`; neplatná možnosť → 422);
  - `approve_offer` / `reject_offer` (`card_id` = `o<id>`, voliteľne `data.comment`; iba `scope=all`, inak 403
    `forbidden_action`).
  Karta inej požiadavky, už zodpovedaná alebo rozhodnutá → 409 `card_closed`. Iný typ → 422 `unknown_action`; hotová/zamietnutá požiadavka → 409 `closed`; najviac `SiteKey::HOURLY_ACTION_LIMIT` (30) akcií za
  hodinu na kľúč → 429 `rate_limited`. Odpoveď 200 = telo detailu (`{request: {…, cards}}`).
- `GET /api/v1/site/requests/{ref}/images/{id}?email=…&scope=…` – obrázok z karty (iba príloha neinternej správy tejto
  požiadavky, iba skutočný png/jpeg/webp podľa obsahu), hlavičky `Content-Security-Policy: default-src 'none'; sandbox`,
  `X-Content-Type-Options: nosniff`. Inak 404.

- `POST /api/v1/site/errors` (formulár s `payload`, podpis ako pri hlásení) – chyba webu z balíčka:
  `{fingerprint (40 hex), class, message?, file, line, url?, count, first_at?, last_at?, app_version?}`. Rovnaký odtlačok
  v projekte = jeden záznam (počet, posledný čas); adresa sa uloží bez parametrov; čas v budúcnosti = teraz. Najviac
  `SiteError::MAX_PER_PROJECT` (500) rôznych chýb na projekt, ďalšie sa ticho zahodia. Odpoveď 202 `{ok: true}`,
  zlé údaje 422. Zákazník chyby nikdy nevidí.

## Okno reportera 0.6 (od 2026-12-28)

Appka adresy iba **pridáva**. Staršia appka na ne vráti 404 a balíček ukáže okno bez nových častí. Podpis ako všade.
`GET` má `?email=…&scope=own|all`, `POST` je formulár s `payload` (JSON) a vždy obsahuje `actor: {name, email}` a `scope`;
obe dopĺňa server webu.

- `GET /api/v1/site/home` → `site` (`{ok, text}` alebo `null`, keď sa web nekontroluje), `maintenance` (`{text, from, to}`
  od dňa vopred do konca, inak `null`), `features` (`chat`, `news`, `contact`, `offers`), `chat` (`{on, left}` alebo `null`;
  `on: false` = otázky idú rovno Milanovi), `questions` (`[{id, question}]`), `news` (`[{id, title, text, at, image}]`),
  `contact` (`{phone, hours, email, agreement}`; dátum schválenia dohody iba pri `scope=all`).
- `GET /news/{id}/image` obrázok zverejnenej novinky. `GET /agreement` (iba `scope=all`, inak 404) →
  `{number, approved_at, documents: [{title, text}]}`.
- `GET /chat` → `{messages, left}`; správa má `id`, `from` (`me|mixo|milan`), `text`, `at` a podľa druhu `waiting`, `rate`,
  `helpful`, `hand` (id otázky, ktorú možno poslať Milanovi), `draft` (`{kind, title, text}`), `ref`.
- `POST /chat` `{type, data}`: `ask` (`uid` proti dvojitému odoslaniu, `text` do 1000 znakov alebo `answer_id`, `page_url`,
  `page_title`), `hand` (`id`), `rate` (`id`, `helpful`). Vypnutý chat → 409 `chat_off`; cudzia správa → 404. Odpoveď = `GET /chat`.
- `POST /callback` `{data: {phone, note?, page_url?}}` → 201 `{ok, ref}`.
- `POST /order` `{refs: […]}` (1 až 50, prvé je najdôležitejšie) → `{ok: true}`; cudzie `ref` sa ticho vynechajú.
- Hlásenie smie mať `urgent: true`. Položka hlásenia navyše: `number`, `kind`, `urgent`, `rank`, `ask_works`.
- Akcia `works` (`data.option` = `yes|no`, `data.text?`): „Nie“ založí nové hlásenie, jeho `ref` je v `again`.
- Cenu (`approve_offer`, `reject_offer`) smie rozhodnúť určený človek z nastavenia projektu, bez neho `scope=all`.

## Chyby

| Kód | Kedy | Telo |
|---|---|---|
| 401 | chýbajú/zlý tvar hlavičiek | `{"message", "error": "missing_headers"}` |
| 401 | kľúč neexistuje, je zrušený alebo jeho projekt je zmazaný (rovnaká odpoveď) | `"error": "invalid_key"` |
| 401 | čas mimo ±300 s | `"error": "stale_timestamp"` |
| 401 | podpis nesedí | `"error": "invalid_signature"` |
| 401 | nonce už bolo použité | `"error": "replayed_nonce"` |
| 413 | telo väčšie než limit hostingu | – |
| 422 | zlý obsah (payload, polia, súbory) | `{"message", "errors": {"pole": ["…"]}}`, kľúče napr. `title`, `reporter.email`, `files`, `files.0` |
| 422 | `context` je väčší než 16 KB, hlbší než 4 úrovne alebo má zlý tvar | `{"message", "error": "context_invalid", "errors": {"context": ["…"]}}` |
| 429 | kľúč poslal za poslednú hodinu už 20 hlásení | `"error": "rate_limited"`, hlavička `Retry-After: 3600` |
| 429 | prílohy kľúča by za 24 hodín presiahli 200 MB (hlásenie bez príloh prejde) | `"error": "site_storage_limit"`, hlavička `Retry-After: 3600`; admin dostane najviac jedno upozornenie denne |

Poradie kontrol: hlavičky → kľúč → čas → podpis → nonce → obsah → limit hlásení → limit príloh. Nonce sa zapíše až po platnom podpise, ale
spotrebuje sa aj vtedy, keď potom príde 422 alebo 429 – opakované volanie musí mať **nové nonce**.
Okrem limitu 20 hlásení za hodinu na kľúč platí na všetky volania obecný limit 60 požiadaviek za minútu (aj to končí 429).
Odporúčanie pre balíček: pri 5xx a pri sieťovej chybe skúsiť znova s novým nonce a časom, pri 4xx neopakovať.
