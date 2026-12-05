<?php

return [
    // Button and form
    'button' => 'Nahlásiť chybu alebo zmenu',
    'dialog_title' => 'Nahlásiť chybu alebo zmenu',
    'dialog_intro' => 'Hlásenie dostane Mixality spolu s odkazom na túto stránku a vaším menom a e-mailom. Pošle sa s ním aj pár technických údajov (prehliadač, veľkosť okna, verzie systému a posledné chyby), nie však obsah formulárov ani cookies.',
    'kind' => 'Druh',
    'kinds' => [
        'bug' => 'Chyba',
        'change' => 'Zmena',
        'question' => 'Otázka',
    ],
    'title' => 'Názov',
    'text' => 'Popis',
    'files' => 'Prílohy (najviac :count súborov, každý do :size MB)',
    'screenshot_add' => 'Pridať snímku obrazovky',
    'screenshot_remove' => 'Odstrániť',
    'screenshot_alt' => 'Náhľad snímky obrazovky',
    'screenshot_failed' => 'Snímku obrazovky sa nepodarilo vytvoriť.',
    'send' => 'Odoslať',
    'sending' => 'Odosielam…',
    'close' => 'Zavrieť',
    'tab_report' => 'Nahlásiť',
    'tab_mine' => 'Moje hlásenia',
    'news_badge' => 'Zmeny v hláseniach: :count',

    // Answers
    'success' => 'Ďakujeme, hlásenie bolo odoslané.',
    'unavailable' => 'Hlásenie sa nepodarilo odoslať, skúste neskôr',
    'link_misconfigured' => 'Prepojenie webu s hláseniami nie je správne nastavené, kontaktujte správcu.',
    'not_configured' => 'Hlásenia nie sú nastavené, kontaktujte správcu.',
    'rate_limited' => 'Za poslednú hodinu bolo odoslaných priveľa hlásení, skúste neskôr.',
    'storage_limit' => 'Prílohy sa teraz nedajú odoslať, pošlite hlásenie bez príloh alebo skúste neskôr.',
    'invalid' => 'Hlásenie sa nepodarilo odoslať, skontrolujte vyplnené údaje:',
    'forbidden' => 'Na odosielanie hlásení nemáte oprávnenie.',
    'no_email' => 'Váš účet nemá e-mail, hlásenie sa nedá odoslať.',
    'session_expired' => 'Platnosť stránky vypršala, obnovte ju a skúste to znova.',
    'network' => 'Spojenie zlyhalo, skúste to neskôr.',
    'too_large' => 'Prílohy sú spolu príliš veľké.',

    // Fields (used in error lists)
    'fields' => [
        'kind' => 'Druh',
        'title' => 'Názov',
        'text' => 'Popis',
        'page_url' => 'Odkaz na stránku',
        'reporter_name' => 'Meno v účte',
        'reporter_email' => 'E-mail v účte',
        'files' => 'Prílohy',
        'file' => 'Príloha',
    ],

    // Validation
    'validation' => [
        'kind_invalid' => 'Vyberte druh hlásenia.',
        'title_required' => 'Zadajte názov.',
        'title_max' => 'Názov môže mať najviac :max znakov.',
        'text_required' => 'Zadajte popis.',
        'text_max' => 'Popis môže mať najviac :max znakov.',
        'files_max' => 'Priložiť sa dá najviac :max súborov.',
        'file_invalid' => 'Príloha :name sa nenahrala (môže byť príliš veľká).',
        'file_size' => 'Príloha :name je väčšia ako :max MB.',
        'file_type' => 'Príloha :name nemá povolený typ súboru.',
        'file_content' => 'Príloha :name má nepovolený obsah.',
        'files_total' => 'Prílohy sú spolu väčšie ako :max MB.',
        'generic' => 'Údaje nie sú v poriadku.',
    ],

    // My reports
    'my_reports' => [
        'title' => 'Moje hlásenia',
        'empty' => 'Zatiaľ ste nenahlásili nič.',
        'name' => 'Názov',
        'status' => 'Stav',
        'date' => 'Dátum',
        'back' => 'Späť',
        'loading' => 'Načítavam…',
        'unavailable' => 'Hlásenia sa teraz nepodarilo načítať, skúste to neskôr.',
        'stale' => 'Aktuálny stav sa teraz nepodarilo načítať, ukazujeme posledný známy.',
        'no_js' => 'Na zobrazenie hlásení zapnite JavaScript.',
        'new' => 'Nové',
        'number' => 'Číslo hlásenia',
        'history' => 'História stavov',
        'replies' => 'Odpovede',
        'rejection' => 'Dôvod zamietnutia',
        'open_page' => 'Otvoriť na samostatnej stránke',
    ],
];
