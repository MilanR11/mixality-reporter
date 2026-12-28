# API webov zákazníkov (`/api/v1/site/requests`)

Podklad pre balíček `mixality/reporter`: cez toto API posiela web zákazníka hlásenia (chyba, zmena, otázka) do projektu
v aplikácii Mixality. Hlásenie vznikne ako **nová požiadavka** v projekte kľúča a admin dostane upozornenie.
Kód na strane servera: `app/Http/Middleware/VerifySiteKey.php`, `app/Support/SiteSignature.php`,
`app/Actions/Requests/SubmitSiteRequest.php`, `app/Http/Controllers/Api/Site/SiteRequestController.php`.

## Nastavenie na webe

Admin vytvorí kľúč v administrácii: **Projekty → projekt → Kľúče webu → Vytvoriť kľúč**. Tajný kľúč sa ukáže iba raz
(v databáze je uložený šifrovane a nedá sa znova zobraziť; stratený kľúč sa zruší a vytvorí sa nový). Web ho dostane v `.env`:

```
MIXALITY_URL=https://app.mixality.sk
MIXALITY_SITE_KEY=mxk_…            # verejný identifikátor kľúča (ide v hlavičke)
MIXALITY_SITE_SECRET=…             # tajný kľúč (64 hex znakov), slúži iba na podpis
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

$secret = config('services.mixality.secret');   // MIXALITY_SITE_SECRET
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
  "files": [ { "name": "obrazovka.png", "sha256": "50f5efa5…4979" } ]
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
| `files` | nepovinné pole, najviac 5 položiek; každá `name` (povinné, najviac 200 znakov) a `sha256` (hex malými písmenami) |
| `context` | nepovinné, objekt, najviac 16 KB (JSON) a hĺbka 4; neznáme kľúče sa zahodia; opis nižšie |

### Pole `context`

Technické údaje, ktoré pomôžu zistiť, kde na webe používateľ bol a čo sa pokazilo. Balíček ho posiela od verzie 0.2.0,
v payloade je **na konci** (za `files`), takže starý payload je jeho čistý prefix a podpis sa počíta rovnako ako doteraz
(z celého reťazca `payload`). Pole je nepovinné a každý kľúč v ňom tiež: čo sa nedá zistiť, sa vynechá. Balíček drží JSON
contextu pod 15 KB (appka prijíma do 16 KB); keď sa nezmestí, najprv sa skracuje `js_errors`, potom `server_errors`,
potom `browser`. Hĺbka je najviac 3 (context → pole → položka → hodnota). Ak by celý payload presiahol 60 000 bajtov,
balíček context vynechá. Starú appku pole `context` ticho ignoruje; appka ho doplní v úlohe #14 projektu Mixality app.

| Kľúč | Typ, limit | Zdroj a význam |
|---|---|---|
| `route` | reťazec, ≤ 200 | server: názov routy **stránky**, z ktorej sa hlási (nie routy balíčka) |
| `action` | reťazec, ≤ 200 | server: `Controller@metóda` tej stránky (pri closure route chýba) |
| `method` | reťazec | server: HTTP metóda zobrazenia stránky (zvyčajne `GET`; odoslanie hlásenia je vždy `POST` a nič nehovorí) |
| `app_version` | reťazec, ≤ 50 | server: `config('mixality-reporter.app_version')` (env `APP_VERSION`), inak 7 znakov hashu z `.git/HEAD`, inak chýba |
| `laravel_version` | reťazec | server |
| `php_version` | reťazec | server |
| `package_version` | reťazec | server: verzia `mixality/reporter` z Composeru, ak je dostupná |
| `user_role` | reťazec, ≤ 100 | server: výsledok invokable triedy z `config('mixality-reporter.role')`, inak chýba |
| `server_errors` | pole najviac 5 × `{class, file, line, at}` | server: posledné výnimky **tohto používateľa** za 15 minút; `file` relatívne k `base_path()`, `at` ISO 8601; **bez správ výnimiek**, trace a hodnôt |
| `js_errors` | pole najviac 5 × `{message, source, line, at}` | prehliadač: chyby `error` a `unhandledrejection` od načítania stránky; `message` ≤ 300 znakov, `source` bez query a hash |
| `browser` | reťazec, ≤ 300 | prehliadač: `navigator.userAgent` |
| `viewport` | `šírkaxvýška`, napr. `1280x720` | prehliadač |
| `device` | `mobile`, `tablet`, `desktop` | prehliadač: šírka okna < 768 → mobile, < 1024 → tablet, od 1024 s `pointer:coarse` → tablet, inak desktop |
| `locale` | reťazec, ≤ 35 | prehliadač: `navigator.language` |
| `timezone` | reťazec, ≤ 64 | prehliadač: `Intl` |
| `client_time` | ISO 8601, ≤ 40 | prehliadač: čas na zariadení |

Route a action sú v stránke len ako zašifrovaný údaj a pri odoslaní sa overia (zlý alebo cudzí údaj = kľúče sa vynechajú),
takže ich web nemôže podvrhnúť. Prehliadačové kľúče sú nedôveryhodné (používateľ ich môže zmeniť): balíček ich prepúšťa
len cez prísny zoznam a nikdy nimi neprepíše serverové kľúče. **Nikdy sa neposielajú:** obsah formulárov stránky, cookies,
session, localStorage, hlavičky požiadavky, hodnoty `.env`, správy výnimiek.

```json
{
  "route": "kontakt.show",
  "action": "App\\Http\\Controllers\\ContactController@show",
  "method": "GET",
  "app_version": "3f9c2ab",
  "laravel_version": "12.4.0",
  "php_version": "8.3.7",
  "package_version": "0.2.0",
  "user_role": "majiteľ",
  "server_errors": [ { "class": "Illuminate\\Database\\QueryException", "file": "app/Http/Controllers/ContactController.php", "line": 42, "at": "2026-12-05T10:02:11+00:00" } ],
  "js_errors": [ { "message": "x is not defined", "source": "https://web-zakaznika.sk/js/app.js", "line": 12, "at": "2026-12-05T10:03:40.123Z" } ],
  "browser": "Mozilla/5.0 (…) Firefox/133.0",
  "viewport": "1280x720",
  "device": "desktop",
  "locale": "sk-SK",
  "timezone": "Europe/Bratislava",
  "client_time": "2026-12-05T10:04:02.456Z"
}
```

**Snímka obrazovky** nie je súčasť `context`: príde ako bežná príloha `snimka-obrazovky.png` (ak by mala nad 10 MB, balíček pošle
JPEG `snimka-obrazovky.jpg`) a platia pre ňu rovnaké limity príloh ako vyššie (počíta sa do 5 súborov).

**Prílohy** majú prísnejšie limity než portál: najviac **5 súborov** na hlásenie, každý najviac **10 MB**, a najviac **200 MB príloh
na kľúč za posledných 24 hodín** (konštanty `SiteKey::MAX_FILES`, `MAX_FILE_KILOBYTES`, `DAILY_STORAGE_BYTES`; po prekročení
dennej sumy `429` s `site_storage_limit`, pozri Chyby). Povolené prípony
`png, jpg, jpeg, webp, gif, pdf, txt, zip, doc, docx, xls, xlsx, mp4, mov, webm` (SVG a HTML sa odmietnu, aj keď sa premenujú;
typ sa zisťuje z obsahu). Počet súborov musí sedieť s `payload.files`; pre každý súbor `i` musí platiť
`sha256(obsah) == payload.files[i].sha256` a **meno odoslaného súboru (`filename` v multiparte) == `payload.files[i].name`**.
Celé telo požiadavky musí byť menšie než limit hostingu (`post_max_size`, na produkcii 30 MB), prakticky **spolu max. ~28 MB**;
väčšie telo server odmietne ešte pred aplikáciou odpoveďou 413 (s limitmi vyššie je to len rezerva).

**Úspech – `201 Created`:**

```json
{ "request": { "title": "Nefunguje formulár", "status": "received", "status_label": "Prijatá", "created_at": "2026-12-13T12:00:00+00:00" } }
```

Čo sa stane: v projekte kľúča vznikne nová požiadavka (stav „nová“, vidí ju zákazník v portáli ako bežnú požiadavku),
príloha sa uloží do vlákna, admin dostane upozornenie (ntfy a e-mail) a zápis do histórie projektu.
**Nahlasovateľ:** web e-mail nijako nedokazuje, preto sa hlásenie **štandardne nepriradí žiadnemu používateľovi** (nemá autora):
uloží sa meno a e-mail z `reporter` a v administrácii aj v portáli je vždy vidieť „Z webu (kľúč <názov>), e-mail: …“ (admin
ho vidí aj s príznakom „neoverený človek“). Ak sa e-mail (bez ohľadu na veľkosť písmen) zhoduje s členom klienta projektu,
ukáže sa navyše „e-mail patrí používateľovi X (neoverené webom)“. Autorom sa člen klienta nastaví iba vtedy, keď admin pri
kľúči zapol „Dôverovať e-mailom z webu“ (predvolene vypnuté); administrátor ani človek iného klienta sa nepriradí nikdy.
E-mailu z `reporter` sa **nič neposiela**.

## GET `/api/v1/site/requests?email=…` – hlásenia nahlasovateľa

Vráti najviac 50 najnovších hlásení z webu, ktoré v **projekte tohto kľúča** poslal daný e-mail (bez ohľadu na veľkosť
písmen). Nevrátia sa požiadavky z portálu, ručne zapísané ani cudzích nahlasovateľov či projektov.

```json
{ "requests": [ {
  "ref": "H-123",
  "title": "Nefunguje formulár",
  "status": "rejected",
  "status_label": "Zamietnutá",
  "created_at": "2026-12-13T12:00:00+00:00",
  "updated_at": "2026-12-15T09:30:00+00:00",
  "history": [
    { "at": "2026-12-13T12:00:00+00:00", "status": "received", "status_label": "Prijatá" },
    { "at": "2026-12-15T09:30:00+00:00", "status": "rejected", "status_label": "Zamietnutá" }
  ],
  "replies": [ { "at": "2026-12-14T08:30:00+00:00", "text": "Pozrieme sa na to." } ],
  "rejection_reason": "Mimo rozsahu zmluvy"
} ] }
```

Iba **zákaznícky** pohľad: `title`, `status` (`received`, `awaiting_customer`, `planned`, `in_progress`, `delivered`,
`rejected`), `status_label` (text pre zákazníka), `created_at` (ISO 8601) a od verzie balíčka 0.3.0 aj `ref` (označenie
hlásenia), `updated_at` (posledná zmena hlásenia), `history` (zmeny stavu s dátumom), `replies` (odpovede zákazníkovi)
a `rejection_reason` (dôvod zamietnutia, inak `null`). Žiadna priorita ani interné poznámky. Chýbajúci alebo neplatný
`email` → 422.

Staršia appka nové polia (`ref`, `updated_at`, `history`, `replies`, `rejection_reason`) neposiela. Balíček s tým
počíta: zoznam sa ukáže bez histórie a bez čísla noviniek.

**Používanie balíčkom:** volanie sa nerobí pri vykreslení stránky webu, ale až keď si prehliadač pýta zoznam od servera
webu. Server webu odpoveď ukladá pre používateľa do cache na 15 minút (nové hlásenie cache zneplatní). Po chybe alebo
429 appku najbližších 15 minút nevolá a ukazuje poslednú známu kópiu. Pri 5xx a sieťovej chybe sa GET raz zopakuje.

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
| 429 | kľúč poslal za poslednú hodinu už 20 hlásení | `"error": "rate_limited"`, hlavička `Retry-After: 3600` |
| 429 | prílohy kľúča by za 24 hodín presiahli 200 MB (hlásenie bez príloh prejde) | `"error": "site_storage_limit"`, hlavička `Retry-After: 3600`; admin dostane najviac jedno upozornenie denne |

Poradie kontrol: hlavičky → kľúč → čas → podpis → nonce → obsah → limit hlásení → limit príloh. Nonce sa zapíše až po platnom podpise, ale
spotrebuje sa aj vtedy, keď potom príde 422 alebo 429 – opakované volanie musí mať **nové nonce**.
Okrem limitu 20 hlásení za hodinu na kľúč platí na všetky volania obecný limit 60 požiadaviek za minútu (aj to končí 429).
Odporúčanie pre balíček: pri 5xx a pri sieťovej chybe skúsiť znova s novým nonce a časom, pri 4xx neopakovať.
