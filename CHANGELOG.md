# Zmeny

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
