@once
<script>
(function () {
    // wire:navigate (Livewire) runs this script again on every page: the first copy keeps the global listeners
    // and only boots the new button.
    if (window.__mxrBoot) { window.__mxrBoot(); return; }

    // --- Collector of JavaScript errors of the page (starts as soon as this script runs) ---
    var jsErrors = [];
    function cut(value, max) { return String(value == null ? '' : value).slice(0, max); }
    function stripUrl(url) { return cut(url, 600).replace(/[?#].*$/, '').slice(0, 300); }
    function addJsError(message, source, line) {
        try {
            jsErrors.push({ message: cut(message, 300), source: stripUrl(source), line: parseInt(line, 10) || 0, at: new Date().toISOString() });
            if (jsErrors.length > 5) { jsErrors.shift(); }
        } catch (e) { /* the collector must never break the page */ }
    }
    window.addEventListener('error', function (e) {
        try {
            // Only script errors (bubble phase); loading errors of images and the like are not caught here.
            addJsError(e.message || (e.error && e.error.message) || 'error', e.filename, e.lineno);
        } catch (x) { /* ignored */ }
    });
    window.addEventListener('unhandledrejection', function (e) {
        try {
            var r = e.reason;
            addJsError(r && r.message ? r.message : String(r), '', 0);
        } catch (x) { /* ignored */ }
    });

    // Technical data of the browser. Never reads page forms, cookies, storage or headers.
    function deviceType() {
        var w = window.innerWidth;
        if (w < 768) { return 'mobile'; }
        if (w < 1024) { return 'tablet'; }
        return window.matchMedia && window.matchMedia('(pointer:coarse)').matches ? 'tablet' : 'desktop';
    }
    function clientContext() {
        var tz = '';
        try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) { /* ignored */ }
        return {
            browser: cut(navigator.userAgent, 300),
            viewport: window.innerWidth + 'x' + window.innerHeight,
            device: deviceType(),
            locale: cut(navigator.language, 35),
            timezone: cut(tz, 64),
            client_time: new Date().toISOString(),
            js_errors: jsErrors.slice()
        };
    }

    var PLACEHOLDER = '00000000000000000000000000000000';
    var SVG = 'http://www.w3.org/2000/svg';
    var ICONS = {
        clip: 'M20 11l-8.500 8.500a5 5 0 0 1-7-7L13 4a3.300 3.300 0 0 1 4.700 4.700l-8.500 8.500a1.700 1.700 0 0 1-2.400-2.400L14 7.500',
        send: 'M4 12l16-8-6 16-3-7z', pen: 'M4 20l1-5L16 4l4 4L9 19z', plus: 'M12 5v14M5 12h14',
        bug: 'M8 2l1.9 1.9M16 2l-1.9 1.9M9 7.1V6a3 3 0 0 1 6 0v1.1M12 20a6 6 0 0 1-6-6v-3a4 4 0 0 1 4-4h4a4 4 0 0 1 4 4v3a6 6 0 0 1-6 6zM12 20v-9M6 13H2M22 13h-4M3 21a4 4 0 0 1 3.8-4M21 21a4 4 0 0 0-3.8-4',
        q: 'M12 21a9 9 0 1 0-8-4.900L3 21l4.900-1A9 9 0 0 0 12 21zM9.500 9.500a2.500 2.500 0 1 1 3.500 2.300c-.7.3-1 .8-1 1.500M12 16.500v.01',
        home: 'M3 11l9-8 9 8v10h-6v-6H9v6H3z', reports: 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01',
        news: 'M12 3l2.700 5.600 6.100.9-4.400 4.300 1 6.100L12 17l-5.400 2.900 1-6.100L3.200 9.500l6.100-.9z',
        contact: 'M5 3h4l2 5-2.500 1.500a11 11 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 5a2 2 0 0 1 2-2z',
        x: 'M6 6l12 12M18 6L6 18', back: 'M15 5l-7 7 7 7', r: 'M9 5l7 7-7 7', up: 'M5 15l7-7 7 7', down: 'M5 9l7 7 7-7',
        received: 'M4 12l5 5L20 6',
        waiting: 'M12 7v5l3 2M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0-18z',
        work: 'M14 6l4 4M4 20l4-1 10-10-3-3L5 16z',
        test: 'M9 3h6M10 3v6L5 19a1 1 0 0 0 1 2h12a1 1 0 0 0 1-2l-5-10V3',
        done: 'M4 12l5 5L20 6', rejected: 'M6 6l12 12M18 6L6 18', dot: 'M12 12h.01',
        cam: 'M4 7h4l2-3h4l2 3h4v13H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z', mail: 'M3 5h18v14H3zM3 6l9 7 9-7', doc: 'M6 2h8l5 5v15H6zM14 2v5h5M9 13h7M9 17h7'
    };

    var STEP_ICONS = {
        received: 'received', awaiting_customer: 'waiting', in_progress: 'work',
        testing: 'test', delivered: 'done', rejected: 'rejected'
    };
    var STEP_ICON_NAMES = Object.values(STEP_ICONS);

    function icon(name) {
        var svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        var path = document.createElementNS(SVG, 'path');
        path.setAttribute('d', ICONS[name]);
        svg.appendChild(path);
        return svg;
    }

    // el('div', 'c wait', child, 'text', …): classes get the prefix; every text goes in as a text node, never as HTML.
    function el(tag, cls) {
        var node = document.createElement(tag);
        if (cls) { node.className = cls.split(' ').map(function (c) { return 'mxr-' + c; }).join(' '); }
        for (var i = 2; i < arguments.length; i++) { put(node, arguments[i]); }
        return node;
    }
    function put(node, child) {
        if (Array.isArray(child)) { child.forEach(function (c) { put(node, c); }); return; }
        if (child == null || child === false || child === '') { return; }
        node.appendChild(child instanceof Node ? child : document.createTextNode(String(child)));
    }
    function on(node, handler) { node.addEventListener('click', handler); return node; }
    function btn(cls, handler) {
        var b = el.apply(null, ['button', cls].concat(Array.prototype.slice.call(arguments, 2)));
        b.type = 'button';
        return handler ? on(b, handler) : b;
    }
    function iconBtn(cls, name, label, handler) {
        var b = btn(cls, handler, icon(name));
        b.setAttribute('aria-label', label);
        b.title = label;
        return b;
    }
    function uid() {
        if (window.crypto && crypto.randomUUID) { return crypto.randomUUID(); }
        return Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 14);
    }
    function wide() { return window.matchMedia('(min-width:900px)').matches; }

    function init(root) {
        if (root.dataset.mxrReady) { return; }
        root.dataset.mxrReady = '1';

        var d = root.dataset;
        var texts = JSON.parse(d.messages || '{}');
        var dialog = root.querySelector('[data-mxr-dialog]');
        var opener = root.querySelector('[data-mxr-open]');
        var badge = root.querySelector('[data-mxr-badge]');
        var side = root.querySelector('[data-mxr-side]');
        var main = root.querySelector('[data-mxr-main]');
        var maxFiles = parseInt(d.maxFiles, 10);
        var maxFileBytes = parseInt(d.maxFileBytes, 10);
        var maxTotalBytes = parseInt(d.maxTotalBytes, 10);
        var shotName = d.screenshotName || 'snimka-obrazovky';
        var reportsOn = !!d.reportsUrl;

        var view = 'home';
        var home = null, homeAt = 0;       // answer of the app for the window
        var rows = null;                   // answer with the list of reports
        var onlyMine = false, selected = null;
        var chat = null, chatTimer = null, waitingSince = 0, chatDraft = '', chatHelp = false;
        var capturing = false;             // the window is closed only for taking the picture
        var form = emptyForm();

        function emptyForm() { return { kind: 'bug', text: '', title: '', urgent: false, files: [], shot: null, sending: false, draft: null }; }

        function t(key, replace) {
            var value = key.split('.').reduce(function (o, k) { return o && o[k]; }, texts);
            value = typeof value === 'string' ? value : key;
            Object.keys(replace || {}).forEach(function (k) { value = value.replace(':' + k, function () { return replace[k]; }); });
            return value;
        }

        // --- Calls to the site (never directly to the app) ---
        function url(name, ref, id) {
            var out = String(d[name] || '');
            if (ref != null) { out = out.replace(PLACEHOLDER, ref); }
            return id == null ? out : out.replace('__ID__', encodeURIComponent(id));
        }
        function call(address, body) {
            var options = { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' };
            if (body) {
                options.method = 'POST';
                options.headers['X-CSRF-TOKEN'] = d.csrf;
                options.body = body;
            }
            return fetch(address, options).then(function (response) {
                if (response.status === 419) { return { ok: false, message: t('session_expired') }; }
                return response.json().then(function (data) { return data; }, function () { return null; });
            }).catch(function () { return null; });
        }
        function data(fields) {
            var fd = new FormData();
            Object.keys(fields).forEach(function (k) {
                (Array.isArray(fields[k]) ? fields[k] : [fields[k]]).forEach(function (v) {
                    if (v != null && v !== '') { fd.append(Array.isArray(fields[k]) ? k + '[]' : k, v); }
                });
            });
            return fd;
        }
        function errorText(answer, fallback) {
            var list = [];
            Object.keys((answer && answer.errors) || {}).forEach(function (k) { list = list.concat(answer.errors[k]); });
            return ((answer && answer.message) || t(fallback)) + (list.length ? ' ' + list.join(' ') : '');
        }
        function note(cls, text) {
            var n = el('p', cls || 'err', text);
            n.setAttribute('role', 'status');
            n.hidden = !text;
            return n;
        }
        function say(n, text) { n.textContent = text; n.hidden = !text; if (text) { n.scrollIntoView({ block: 'nearest' }); } }

        // --- Data: home and the list ---
        function loadHome(force) {
            if (home && !force && Date.now() - homeAt < 60000) { return Promise.resolve(home); }
            return call(d.homeUrl).then(function (answer) {
                if (answer && answer.ok) { home = answer; homeAt = Date.now(); } else if (!home) { home = { offline: true, news: [], questions: [] }; homeAt = 0; }
                return home;
            });
        }
        function loadRows() {
            if (!reportsOn) { return Promise.resolve(null); }
            return call(d.reportsUrl).then(function (answer) { rows = answer; setBadge(); return answer; });
        }
        function list() { return (rows && rows.requests) || []; }
        function waiting() { return list().filter(function (r) { return r.needs_action; }); }
        function isDone(r) { return ['delivered', 'rejected'].indexOf(r.step || r.status) !== -1; }
        function news() { return list().filter(function (r) { return r.needs_action || r.is_new; }).length; }
        function setBadge() {
            var count = news();
            badge.textContent = count > 99 ? '99+' : String(count);
            badge.hidden = !count;
            var label = opener.dataset.label + (count ? '. ' + t('news_badge', { count: count }) : '');
            opener.setAttribute('aria-label', label);
            opener.title = label;
        }

        // --- Frame of every view ---
        // o = { tab, title, sub (node), back (function), small (little window on a computer), cls, body: [], foot: [] }
        function frame(o) {
            dialog.dataset.size = o.small ? 'small' : 'big';
            var close = function () { return iconBtn('x', 'x', t('close'), function () { dialog.close(); }); };
            var heading = el('h2', o.back ? '' : 'j', o.title);
            heading.tabIndex = -1;
            var top = el('div', 'top' + (o.back ? ' sm' : ''),
                o.back ? iconBtn('x', 'back', t('window.back'), o.back) : head(),
                el('div', '', heading, o.sub ? o.sub() : null), close());
            var bigHeading = el('h2', 'h', o.title);
            var mh = el('div', 'mh', o.back ? iconBtn('x', 'back', t('window.back'), o.back) : null, bigHeading, o.back && o.sub ? o.sub() : null, close());
            var body = el('div', 'b' + (o.cls ? ' ' + o.cls : ''), o.body);
            var foot = el('div', 'foot', o.foot);
            var nav = el('div', 'nav');
            nav.setAttribute('role', 'navigation');
            tabs(nav, o.tab);
            side.textContent = '';
            put(side, [head(), el('b', 'j', hello()), status()]);
            tabs(side, o.tab);
            main.textContent = '';
            put(main, [el('div', '', top, mh), body, foot, o.foot && o.foot.length ? null : nav]);
            return body;
        }
        function head() {
            var img = document.createElement('img');
            img.src = d.fileUrl.replace('__NAME__', 'hlava.webp');
            img.alt = '';
            return img;
        }
        function hello() { return d.userName ? t('window.hello', { name: d.userName.split(/\s+/)[0] }) : t('window.hello_plain'); }
        function status() {
            if (!home || !home.site) { return el('small', '', 'Mixality'); }
            return el('small', '', el('i', 'gd' + (home.site.ok ? '' : ' bad')), home.site.text);
        }
        function tabs(box, active) {
            [['home', viewHome], ['reports', reportsOn && viewReports], ['news', home && home.news_on && viewNews], ['contact', home && home.contact && viewContact]].forEach(function (tab) {
                if (!tab[1]) { return; }
                var count = tab[0] === 'reports' ? news() : 0;
                var b = btn(tab[0] === active ? 'on' : '', function () { tab[1](); }, icon(tab[0]), t('window.' + tab[0]), count ? el('i', '', count) : null);
                b.setAttribute('data-mxr-tab', tab[0]);
                if (tab[0] === active) { b.setAttribute('aria-current', 'page'); }
                box.appendChild(b);
            });
            return box;
        }
        function go(name) {
            view = name;
            clearTimeout(chatTimer);
            closeInline();
        }
        function action(name, title, text, handler, cls, href) {
            var inside = [el('span', 'ic' + (cls ? ' ' + cls : ''), icon(name)), el('span', '', el('h3', '', title), el('small', '', text)), icon('r')];
            var node = href ? el('a', 'c row', inside) : btn('c row', handler, inside);
            if (href) { node.href = href; }
            return node;
        }

        // --- Home ---
        function viewHome() {
            go('home');
            drawHome();
            Promise.all([loadHome(), rows ? null : loadRows()]).then(function () { if (view === 'home') { drawHome(); } });
        }
        function drawHome() {
            var typed = main.querySelector('[data-mxr-home-ask]');
            var keep = typed ? typed.value : '';
            var focused = typed && document.activeElement === typed;
            var h = home || {};
            var wait = waiting();
            var body = [];
            if (h.maintenance) { body.push(maintenance(h.maintenance)); }
            if (h.offline) { body.push(note('note', t('window.offline'))); }
            var ask = null;
            if (h.chat) {
                ask = document.createElement('input');
                ask.className = 'mxr-in';
                ask.type = 'text';
                ask.maxLength = 1000;
                ask.placeholder = t('home.ask_placeholder');
                ask.setAttribute('aria-label', t('home.ask'));
                ask.setAttribute('data-mxr-home-ask', '');
                ask.value = keep;
                var start = function () { var q = ask.value.trim(); viewChat(); if (q) { sendChat({ text: q }); } };
                ask.addEventListener('keydown', function (e) { if (e.key === 'Enter' && !e.isComposing) { e.preventDefault(); start(); } });
                var box = el('div', 'c', el('h3', '', t('home.ask')), el('div', 'ask', ask, iconBtn('bt go sq', 'send', t('chat.send'), start)));
                body.push(box);
            }
            wait.slice(0, 2).forEach(function (r) { body.push(rowCard(r)); });
            if (wait.length > 2) { body.push(btn('ln', function () { viewReports(); }, t('home.more_waiting', { count: wait.length - 2 }))); }
            body.push(el('div', 'big',
                btn('c', function () { viewForm('bug'); }, el('span', 'ic r', icon('bug')), el('h3', '', t('home.bug')), el('small', '', t('home.bug_hint'))),
                btn('c', function () { viewForm('change'); }, el('span', 'ic', icon('plus')), el('h3', '', t('home.change')), el('small', '', t('home.change_hint')))));
            body.push(action('q', t('home.question'), t('home.question_hint'), function () { viewForm('question'); }));
            if (h.news && h.news.length) { body.push(el('h3', '', t('home.latest')), newsCard(h.news[0], true)); }
            frame({ tab: 'home', title: hello(), sub: status, small: true, body: body });
            if (focused && ask) { ask.focus(); }
        }
        function maintenance(m) {
            var when = m.from && m.to ? t('window.maintenance_time', { from: m.from, to: m.to }) : (m.to ? t('window.maintenance_until', { to: m.to }) : '');
            return el('div', 'c wait', el('div', 't', t('window.maintenance')), el('h3', '', m.text), when && el('p', '', when));
        }

        // --- News ---
        function newsCard(n, short) {
            var card = el(short ? 'button' : 'div', 'c nw');
            if (n.image) {
                var img = document.createElement('img');
                img.src = d.newsUrl.replace('999999999', n.id);
                img.alt = '';
                img.loading = 'lazy';
                if (!short) { img.style.cursor = 'zoom-in'; img.addEventListener('click', function () { zoom(img); }); }
                img.addEventListener('error', function () { img.remove(); });
                card.appendChild(img);
            }
            put(card, el('div', '', el('small', '', n.at), el('h3', '', n.title), short ? null : el('p', '', n.text)));
            if (short) { card.type = 'button'; on(card, function () { viewNews(); }); }
            return card;
        }
        function viewNews() {
            go('news');
            var items = (home && home.news) || [];
            frame({ tab: 'news', title: t('news.title'), sub: function () { return el('small', '', t('news.sub')); }, cls: items.length ? 'two n' : '',
                body: items.length ? items.map(function (n) { return newsCard(n); }) : [el('p', 'p', t('news.empty'))] });
        }

        // --- Contact ---
        function viewContact() {
            go('contact');
            var c = home.contact;
            var body = [];
            if (c.phone) {
                body.push(el('div', 'c wait', el('h3', '', t('contact.down')), el('p', '', t('contact.down_text'))));
                body.push(action('contact', t('contact.call'), c.phone, null, 'g', 'tel:' + c.phone.replace(/[^0-9+]/g, '')));
            }
            body.push(action('contact', t('contact.callback'), t('contact.callback_hint'), viewCallback));
            if (c.email) { body.push(action('mail', t('contact.mail'), c.email, null, '', 'mailto:' + c.email)); }
            if (home.chat) { body.push(action('q', t('contact.mixo'), t('contact.mixo_hint'), function () { viewChat(); })); }
            if (c.agreement) { body.push(action('doc', t('contact.agreement'), t('contact.agreed', { date: c.agreement }), viewAgreement)); }
            frame({ tab: 'contact', title: t('contact.title'), sub: function () { return el('small', '', c.hours); }, body: body });
        }
        function field(tag, label, attrs) {
            var input = el(tag, 'in');
            input.id = 'mxr-' + uid();
            Object.keys(attrs || {}).forEach(function (k) { input.setAttribute(k, attrs[k]); });
            var l = el('label', 'lb', label);
            l.htmlFor = input.id;
            return [l, input];
        }
        function viewCallback() {
            go('callback');
            var phone = field('input', t('contact.phone'), { type: 'tel', autocomplete: 'tel', maxlength: 30 });
            var why = field('textarea', t('contact.note'), { maxlength: 500 });
            var err = note();
            var send = btn('bt go', function () {
                if (send.disabled) { return; }
                send.disabled = true;
                call(d.callbackUrl, data({ phone: phone[1].value, note: why[1].value, page_url: window.location.href })).then(function (answer) {
                    send.disabled = false;
                    if (answer && answer.ok) {
                        loadRows();
                        if (view === 'callback') { viewDone(t('sent.callback'), t('sent.callback_text', { phone: phone[1].value.trim() })); }
                    } else { say(err, errorText(answer, 'network')); }
                });
            }, t('contact.send'));
            frame({ tab: 'contact', title: t('contact.callback'), back: viewContact, body: [el('p', 'p', t('contact.callback_hint')), phone, why, err], foot: [send] });
            if (wide()) { phone[1].focus(); }
        }
        function viewAgreement() {
            go('agreement');
            var body = frame({ tab: 'contact', title: t('contact.agreement'), back: viewContact, body: [el('p', 'p', t('my_reports.loading'))] });
            call(d.agreementUrl).then(function (answer) {
                body.textContent = '';
                if (!answer || !answer.ok) { put(body, note('err', errorText(answer, 'window.unavailable'))); return; }
                put(body, [el('p', 'p', t('contact.agreed', { date: answer.at })), answer.documents.map(function (doc, i) {
                    var box = el('details', 'c', el('summary', '', doc.title, icon('down')), el('div', 'doc', doc.text));
                    box.open = i === 0 && answer.documents.length === 1;
                    return box;
                })]);
            });
        }

        // --- Report form ---
        function viewForm(kind) {
            go('form');
            // text of a prepared report belongs to that report only; an own unfinished text stays
            if (kind) { form.kind = kind; }
            form.pageUrl = window.location.href;
            var h = home || {};
            var text = field('textarea', t('form.' + form.kind + '_text'), { maxlength: 10000, placeholder: t('form.' + form.kind + '_example'), 'data-mxr-text': '' });
            text[1].value = form.text;
            text[1].addEventListener('input', function () { form.text = text[1].value; form.title = ''; if (!form.text.trim()) { form.draft = null; } });
            var err = note();
            err.setAttribute('data-mxr-message', '');
            var send = btn('bt go', function () { submit(send, err); }, t('send'));
            send.setAttribute('data-mxr-submit', '');
            var help = h.chat && h.chat.on && form.kind !== 'question'
                ? btn('bt', function () {
                    var words = form.text.trim();
                    viewChat(true);
                    if (words) { form.text = ''; sendChat({ text: t('form.help_ask', { text: words }) }, words); }
                }, avatar(24), t('form.help')) : null;
            if (help) { help.setAttribute('data-mxr-help', ''); help.title = t('form.help_hint'); }

            var pictures = el('div', 'cl');
            var files = el('div', 'cl');
            form.drawPictures = function () { drawPictures(pictures, err); drawFiles(files, err); };
            var urgent = null;
            if (form.kind === 'bug') {
                urgent = document.createElement('input');
                urgent.type = 'checkbox';
                urgent.className = 'mxr-sw';
                urgent.checked = form.urgent;
                urgent.addEventListener('change', function () { form.urgent = urgent.checked; });
            }
            var left = el('div', 'cl', el('div', 'lb', t('form.where')), pictures);
            var right = el('div', 'cl', text, el('small', 'only-m', t('form.dictate')), help, help && el('small', '', t('form.help_hint')));
            var rest = el('div', 'cl', files, urgent && el('label', 'c row no', el('span', '', el('h3', '', t('form.urgent')), el('small', '', t('form.urgent_hint'))), urgent),
                el('small', '', t('form.note')), err);
            var body = [];
            if (h.maintenance) { body.push(maintenance(h.maintenance)); }
            if (wide() && form.kind !== 'question') {
                put(right, rest);
                body = [left, right];
            } else {
                body.push(right, form.kind === 'question' ? null : left, rest);
            }
            frame({ tab: 'home', title: t('form.' + form.kind), back: viewHome, cls: wide() && form.kind !== 'question' ? 'two f' : '', body: body, foot: [send] });
            form.drawPictures();
            if (wide()) { text[1].focus(); }
        }
        function avatar(size) {
            var img = head();
            img.width = img.height = size;
            img.style.borderRadius = '50%';
            return img;
        }
        function count() { return form.files.length + (form.shot ? 1 : 0); }

        function picker(accept, multiple, handler) {
            var input = document.createElement('input');
            input.type = 'file';
            input.accept = accept;
            input.multiple = multiple;
            input.hidden = true;
            input.addEventListener('change', function () {
                var chosen = Array.prototype.slice.call(input.files || []);
                input.value = '';
                if (chosen.length) { handler(chosen); }
            });
            return input;
        }
        var canShoot = navigator.mediaDevices && typeof navigator.mediaDevices.getDisplayMedia === 'function'
            && !(/iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1));

        function drawPictures(box, err) {
            closeInline();
            box.textContent = '';
            var shot = form.shot;
            var pick = picker('image/png,image/jpeg,image/webp', false, function (chosen) {
                var f = chosen[0];
                setShot(f, shotName + ({ 'image/png': '.png', 'image/webp': '.webp' }[f.type] || '.jpg'));
            });
            pick.setAttribute('data-mxr-pick-input', '');
            if (shot) {
                if (shot.image && wide()) {
                    var host = el('div', '');
                    box.appendChild(host);
                    shot.inline = window.mxrEditor.open({ host: host, image: shot.image, shapes: shot.shapes, msg: Object.assign({}, texts.editor), onChange: function (shapes) { shot.shapes = shapes; shot.changed = true; } });
                } else {
                    var img = document.createElement('img');
                    img.src = shot.url;
                    img.alt = t('screenshot_alt');
                    if (shot.image) { img.addEventListener('click', function () { editShot(err); }); }
                    box.appendChild(el('div', 'shot', img));
                }
            }
            var buttons = [];
            if (shot && shot.image && !wide()) {
                var edit = btn('bt', function () { editShot(err); }, icon('pen'), t('form.draw'));
                edit.setAttribute('data-mxr-edit', '');
                buttons.push(edit);
            }
            if (canShoot) {
                var take = btn('bt', function () { takeShot(err); }, icon('cam'), t(shot ? 'form.again' : 'form.shot'));
                take.setAttribute('data-mxr-shot', '');
                buttons.push(take);
            }
            var gallery = btn('bt', function () { pick.click(); }, icon(canShoot ? 'plus' : 'cam'), t(deviceType() === 'desktop' ? 'form.picture' : 'form.gallery'));
            gallery.setAttribute('data-mxr-pick', '');
            buttons.push(gallery);
            put(box, [el('div', buttons.length > 1 ? 'two2' : 'cl', buttons), pick]);
            if (shot) { box.appendChild(btn('ln', function () { clearShot(); form.drawPictures(); }, icon('x'), t('screenshot_remove'))); }
            else if (canShoot) { box.appendChild(el('small', '', t('form.shot_hint'))); }
        }
        function drawFiles(box, err) {
            box.textContent = '';
            var input = picker(d.accept, true, function (chosen) {
                form.files = form.files.concat(chosen);
                say(err, problems().join(' '));
                form.drawPictures();
            });
            input.setAttribute('data-mxr-files', '');
            put(box, count() ? el('div', 'lb', t('form.files', { count: count(), max: maxFiles })) : null);
            form.files.forEach(function (f) {
                box.appendChild(el('div', 'in li', el('span', '', f.name), iconBtn('', 'x', t('form.remove', { name: f.name }), function () {
                    form.files = form.files.filter(function (o) { return o !== f; });
                    say(err, problems().join(' '));
                    form.drawPictures();
                })));
            });
            put(box, [btn('bt', function () { input.click(); }, icon('clip'), t('form.add_file')), input]);
        }
        function problems() {
            var errors = [];
            var all = form.files.concat(form.shot ? [Object.assign({ name: form.shot.name, size: form.shot.blob.size })] : []);
            var total = 0;
            if (all.length > maxFiles) { errors.push(t('validation.files_max', { max: maxFiles })); }
            all.forEach(function (f) {
                total += f.size;
                if (f.size > maxFileBytes) { errors.push(t('validation.file_size', { name: f.name, max: maxFileBytes / 1048576 })); }
            });
            if (total > maxTotalBytes) { errors.push(t('validation.files_total', { max: maxTotalBytes / 1048576 })); }
            return errors;
        }

        // --- Picture of the page ---
        function closeInline() {
            if (form.shot && form.shot.inline) {
                form.shot.inline.finish();
                form.shot.inline.close();
                form.shot.inline = null;
            }
        }
        function clearShot() {
            closeInline();
            if (form.shot) { URL.revokeObjectURL(form.shot.url); }
            form.shot = null;
        }
        function setShot(blob, name) {
            clearShot();
            var current = form.shot = { blob: blob, name: name, url: URL.createObjectURL(blob), original: { blob: blob, name: name }, image: null, shapes: [], changed: false, inline: null };
            // drawing starts from the picture without marks, so "Undo" works also after reopening
            var image = new Image();
            var source = URL.createObjectURL(blob);
            var ready = function (ok) {
                URL.revokeObjectURL(source);
                if (form.shot !== current) { return; }
                if (ok) { current.image = image; }
                // a big photo is made smaller even without marks
                if (ok && blob.size > maxFileBytes) { current.changed = true; }
                if (view === 'form') {
                    form.drawPictures();
                    if (ok && !wide()) { editShot(); }
                }
            };
            image.onload = function () { ready(true); };
            image.onerror = function () { ready(false); }; // a picture the browser cannot read is sent as it is
            image.src = source;
        }
        function editShot() {
            var current = form.shot;
            if (!current || !current.image || form.sending || !dialog.open) { return; }
            window.mxrEditor.open({ root: root, image: current.image, shapes: current.shapes, msg: Object.assign({}, texts.editor), onDone: function (shapes) {
                current.shapes = shapes;
                current.changed = true;
                encode(current).then(function () { if (view === 'form' && form.shot === current) { form.drawPictures(); } }, function () { /* tried again when sending */ });
            } });
        }
        // The marks are drawn into the picture; resolves when form.shot.blob is what should be sent.
        function encode(current) {
            if (!current || !current.changed) { return Promise.resolve(); }
            var fits = current.original.blob.size <= maxFileBytes;
            var result = !current.shapes.length && fits ? Promise.resolve(current.original)
                : Promise.resolve().then(function () { return encodeCanvas(window.mxrEditor.render(current.image, current.shapes)); });
            return result.then(function (file) {
                current.changed = false;
                current.blob = file.blob;
                current.name = file.name;
                URL.revokeObjectURL(current.url);
                current.url = URL.createObjectURL(file.blob);
            });
        }
        function toBlob(canvas, type, quality) {
            return new Promise(function (resolve, reject) {
                canvas.toBlob(function (b) { b ? resolve(b) : reject(new Error('blob')); }, type, quality);
            });
        }
        // PNG; too big for the limit -> JPEG 0.8, then at most 1280 px wide.
        function encodeCanvas(canvas) {
            return toBlob(canvas, 'image/png').then(function (png) {
                if (png.size <= maxFileBytes) { return { blob: png, name: shotName + '.png' }; }
                return toBlob(canvas, 'image/jpeg', 0.8).then(function (jpg) {
                    if (jpg.size <= maxFileBytes) { return { blob: jpg, name: shotName + '.jpg' }; }
                    return toBlob(scaled(canvas, canvas.width, canvas.height, 1280), 'image/jpeg', 0.8).then(function (small) {
                        if (small.size > maxFileBytes) { throw new Error('size'); }
                        return { blob: small, name: shotName + '.jpg' };
                    });
                });
            });
        }
        function scaled(source, w, h, maxWidth) {
            var k = Math.min(1, maxWidth / w);
            var canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(w * k));
            canvas.height = Math.max(1, Math.round(h * k));
            canvas.getContext('2d').drawImage(source, 0, 0, canvas.width, canvas.height);
            return canvas;
        }
        function takeShot(err) {
            var stream = null;
            // The open window and the floating button would be in the picture instead of the page.
            capturing = true;
            dialog.close();
            opener.style.visibility = 'hidden';
            function finish() {
                if (stream) { stream.getTracks().forEach(function (track) { track.stop(); }); }
                opener.style.visibility = '';
                capturing = false;
                if (!dialog.open) { dialog.showModal(); }
            }
            Promise.resolve().then(function () { return navigator.mediaDevices.getDisplayMedia({ video: true, audio: false, preferCurrentTab: true }); }).then(function (s) {
                stream = s;
                var video = document.createElement('video');
                video.muted = true;
                video.setAttribute('playsinline', '');
                video.srcObject = s;
                return video.play().then(function () {
                    return new Promise(function (resolve) { setTimeout(resolve, 300); });
                }).then(function () {
                    if (!video.videoWidth) { throw new Error('empty'); }
                    return encodeCanvas(scaled(video, video.videoWidth, video.videoHeight, 1920));
                });
            }).then(function (result) {
                finish();
                setShot(result.blob, result.name);
            }, function (e) {
                finish();
                // Refusing the sharing is not an error.
                if (!(e && (e.name === 'NotAllowedError' || e.name === 'AbortError'))) { say(err, t('screenshot_failed')); }
            });
        }

        // --- Sending ---
        function submit(button, err) {
            if (form.sending) { return; }
            var current = form;
            if (current.shot && current.shot.inline) { current.shot.inline.finish(); }
            if (!current.text.trim()) { say(err, t('validation.text_required')); return; }
            current.sending = true;
            button.disabled = true;
            button.textContent = t('sending');
            say(err, '');
            encode(current.shot).then(function () {
                var errors = problems();
                if (errors.length) { return { ok: false, message: errors.join(' ') }; }
                var fd = data({ kind: current.kind, title: current.title, text: current.text, urgent: current.kind === 'bug' && current.urgent ? '1' : '', page_url: current.pageUrl || window.location.href, page_ctx: d.pageCtx, draft: current.draft });
                try { fd.append('client_ctx', JSON.stringify(clientContext())); } catch (e) { /* the report goes without the browser data */ }
                current.files.forEach(function (f) { fd.append('files[]', f, f.name); });
                if (current.shot) { fd.append('files[]', current.shot.blob, current.shot.name); }
                return call(d.action, fd);
            }, function () { return { ok: false, message: t('screenshot_failed') }; }).then(function (answer) {
                current.sending = false;
                button.disabled = false;
                button.textContent = t('send');
                if (!answer || !answer.ok) { say(err, errorText(answer, 'network')); return; }
                if (current.draft && chat) { chat.messages.forEach(function (m) { if (m.id === current.draft) { m.draft.sent = true; } }); }
                clearShot();
                form = emptyForm();
                loadRows();
                viewDone(t('sent.title'), t(current.kind === 'bug' && current.urgent ? 'sent.urgent' : 'sent.text'), current.title || current.text.trim().split('\n')[0].slice(0, 90));
            });
        }
        function viewDone(title, text, what) {
            go('done');
            var img = document.createElement('img');
            var still = d.fileUrl.replace('__NAME__', 'hotovo-stoji.webp');
            img.addEventListener('error', function () { img.src = still; }, { once: true });
            img.src = window.matchMedia('(prefers-reduced-motion: reduce)').matches
                ? still : d.fileUrl.replace('__NAME__', 'hotovo.webp');
            img.alt = '';
            var time = new Date().toLocaleTimeString('sk-SK', { hour: 'numeric', minute: '2-digit' });
            var foot = [btn('bt', function () { dialog.close(); }, t('close'))];
            if (reportsOn) { foot.push(btn('bt go', function () { viewReports(); }, t('sent.reports'))); }
            frame({ tab: 'home', title: title, back: viewHome, small: true, cls: 'done', foot: foot, body: [img, el('h3', 'h', title),
                el('p', 'p', text + ' ' + t('sent.later')),
                what ? el('div', 'c', el('h3', '', what), el('small', '', t('sent.at', { time: time })), steps([{ key: 'received', current: true }, { key: 'in_progress' }, { key: 'testing' }, { key: 'delivered' }])) : null] });
        }

        // --- Reports ---
        function steps(timeline, ok, labels) {
            return el('ol', 'stp' + (ok ? ' ok' : '') + (labels ? '' : ' compact'), (timeline || []).map(function (s) {
                var name = STEP_ICON_NAMES.includes(s.icon) ? s.icon : (Object.hasOwn(STEP_ICONS, s.key) ? STEP_ICONS[s.key] : 'dot');
                var state = s.current ? ' current' : (s.done ? ' on' : '');
                var item = el('li', 'stp-step' + state, el('span', 'stp-icon', icon(name)),
                    labels ? el('small', 'stp-label', s.label) : null,
                    labels && s.at ? el('small', 'stp-time', s.at) : null);
                if (s.label) {
                    var description = s.label + (s.at ? ' · ' + s.at : '');
                    item.title = description;
                    if (!labels) { item.setAttribute('aria-label', description); }
                }
                if (s.current) { item.setAttribute('aria-current', 'step'); }
                return item;
            }));
        }
        function stepLabel(r) {
            var current = (r.timeline || []).filter(function (s) { return s.current; })[0];
            return current ? current.label : r.status_label;
        }
        // Mark in front of a finished report: green tick, or a grey cross when it was rejected
        function mark(r) {
            if (!isDone(r)) { return null; }
            var rejected = (r.step || r.status) === 'rejected';
            var node = el('span', 'mark' + (rejected ? ' no' : ''), icon(rejected ? 'rejected' : 'done'));
            node.setAttribute('role', 'img');
            node.setAttribute('aria-label', r.status_label || stepLabel(r));
            return node;
        }
        function rowCard(r) {
            var by = r.reporter_name && r.reporter_name !== d.userName ? t('list.by', { name: r.reporter_name }) + ', ' : '';
            var card = el('div', '');
            var open = r.ref && r.step ? btn('c' + (r.needs_action ? ' wait' : '') + (wide() && selected === r.ref && view === 'reports' ? ' sel' : ''), function () { viewDetail(r.ref); }) : el('div', 'c');
            open.setAttribute('data-mxr-row', r.ref || '');
            put(open, [r.needs_action ? el('div', 't', t('thread.needs_action')) : null,
                r.urgent && !isDone(r) ? el('span', 'tag r', t('list.urgent')) : null, r.is_new && !r.needs_action ? el('span', 'tag', t('my_reports.new')) : null,
                el('h3', isDone(r) ? 'fin' : '', mark(r), el('span', '', r.title)), el('small', '', by + stepLabel(r) + (r.finished_day || r.updated_day ? ', ' + (r.finished_day || r.updated_day).toLowerCase() : '')),
                r.needs_action || r.step === 'rejected' ? null : steps(r.timeline, isDone(r))]);
            if (!r.step) { put(open, [r.replies.map(function (x) { return el('p', '', x.at + ' ' + x.text); }), r.rejection_reason ? el('p', '', r.rejection_reason) : null]); }
            card.appendChild(open);
            if (r.ask_works) { card.appendChild(works(r.ref)); }
            return card;
        }
        // "Does it work?" under a finished report
        function works(ref) {
            var err = note();
            var box = el('div', 'c');
            box.style.marginTop = '8px';
            function send(option, text, b) {
                b.disabled = true;
                call(url('actionUrl', ref), data({ type: 'works', option: option, text: text })).then(function (answer) {
                    b.disabled = false;
                    if (!answer || !answer.ok) { say(err, errorText(answer, 'thread.failed')); return; }
                    list().forEach(function (r) { if (r.ref === ref) { r.ask_works = false; } });
                    box.textContent = t('list.works_done');
                    loadRows();
                });
            }
            var yes = btn('bt mn', function () { send('yes', '', yes); }, t('list.yes'));
            var no = btn('bt mn', function () {
                var why = field('textarea', t('list.works_no'), { maxlength: 5000 });
                var b = btn('bt go', function () { send('no', why[1].value, b); }, t('list.works_send'));
                box.textContent = '';
                put(box, [el('div', 'cl', why, b, err)]);
                why[1].focus();
            }, t('list.no'));
            put(box, [el('div', 'li', el('b', '', t('list.works')), el('span', 'ops', yes, no)), err]);
            box.querySelector('.mxr-ops').style.padding = '0';
            return box;
        }
        // Waiting for the customer, just finished (last finished first), in progress (wish order), older finished
        function grouped(all) {
            var groups = [[], [], [], []];
            all.forEach(function (r) { groups[r.archived ? 3 : r.needs_action ? 0 : isDone(r) ? 1 : 2].push(r); });
            [groups[1], groups[3]].forEach(function (g) { g.sort(function (a, b) { return (b.finished_ts || 0) - (a.finished_ts || 0); }); });
            groups[2].sort(function (a, b) { return (a.rank || 999) - (b.rank || 999); });
            return groups;
        }
        function listColumn() {
            var col = el('div', 'cl');
            if (!rows || !rows.ok) {
                put(col, rows === null ? el('p', 'p', t('my_reports.loading')) : note('err', errorText(rows, 'my_reports.unavailable')));
                return col;
            }
            if (rows.stale && rows.message) { col.appendChild(note('note', rows.message)); }
            if (d.scopeAll) {
                col.appendChild(el('div', 'pl', [[true, 'list.mine'], [false, 'list.all']].map(function (x) {
                    var b = btn('bt', function () { onlyMine = x[0]; drawReports(); }, t(x[1]));
                    b.setAttribute('aria-pressed', onlyMine === x[0] ? 'true' : 'false');
                    return b;
                })));
            }
            var shown = list().filter(function (r) { return !onlyMine || r.reporter_name === d.userName; });
            if (!shown.length) { col.appendChild(el('p', 'p', t('my_reports.empty'))); return col; }
            var groups = grouped(shown);
            function add(rowsOf, title) {
                if (!rowsOf.length) { return; }
                if (groups[1].length && title) { col.appendChild(el('h3', 'gr', t(title))); }
                rowsOf.forEach(function (r) { col.appendChild(rowCard(r)); });
            }
            add(groups[0]);
            add(groups[1], 'list.finished');
            add(groups[2], 'list.working');
            var wishes = wishRows();
            if (wishes.length > 1) {
                var order = btn('ln', viewOrder, icon('up'), t('list.order'));
                order.setAttribute('data-mxr-order', '');
                col.appendChild(order);
            }
            if (groups[3].length) {
                col.appendChild(el('details', 'c', el('summary', '', t('list.archive'), el('span', 'tag', groups[3].length)), el('div', 'cl', groups[3].map(rowCard))));
            }
            return col;
        }
        function wishRows() {
            return list().filter(function (r) { return r.kind === 'change' && r.ref && !isDone(r); })
                .sort(function (a, b) { return (a.rank || 999) - (b.rank || 999); });
        }
        function viewReports() {
            go('reports');
            if (!wide()) { selected = null; }
            drawReports();
            loadRows().then(function (answer) {
                if (view !== 'reports') { return; }
                drawReports();
                if (answer && answer.ok) {
                    // everything in the opened list counts as seen
                    call(d.seenUrl, new FormData());
                    list().forEach(function (r) { r.is_new = false; });
                    setBadge();
                }
            });
        }
        function counts() {
            var open = list().filter(function (r) { return !isDone(r); }).length;
            return el('small', '', rows && rows.ok ? t('list.counts', { open: open, done: list().length - open }) : '');
        }
        function drawReports() {
            var old = main.querySelector('[data-mxr-col]');
            var scroll = old ? old.scrollTop : 0;
            var col = listColumn();
            col.setAttribute('data-mxr-col', '');
            if (!wide()) { frame({ tab: 'reports', title: t('window.reports'), sub: counts, body: [col] }); return; }
            var first = [].concat.apply([], grouped(list()).slice(0, 3)).filter(function (r) { return r.ref && r.step; })[0];
            var right = el('div', 'cl', el('p', 'p', list().length ? t('list.pick') : ''));
            if (!selected && first) { selected = first.ref; col = listColumn(); col.setAttribute('data-mxr-col', ''); }
            frame({ tab: 'reports', title: t('window.reports'), cls: 'two r', body: [col, right] });
            col.scrollTop = scroll;
            if (selected) { openDetail(selected, right); }
        }
        function viewDetail(ref) {
            selected = ref;
            if (wide() && reportsOn) { go('reports'); if (rows) { drawReports(); } else { viewReports(); } return; }
            go('detail');
            var body = frame({ tab: 'reports', title: t('window.reports'), back: viewReports, body: [] });
            openDetail(ref, body);
        }
        function openDetail(ref, box) {
            box.textContent = t('my_reports.loading');
            call(url('detailUrl', ref)).then(function (answer) {
                if (!box.isConnected || selected !== ref) { return; }
                box.textContent = '';
                if (!answer || !answer.ok || !answer.request) { put(box, note('err', errorText(answer, 'thread.unavailable'))); return; }
                drawDetail(box, answer.request, ref);
            });
        }
        // Sends one action; on success the detail is drawn again from the answer, on failure the text stays.
        function act(ref, fd, button, err, box) {
            if (button.disabled) { return; }
            button.disabled = true;
            say(err, '');
            call(url('actionUrl', ref), fd).then(function (answer) {
                button.disabled = false;
                if (!answer || !answer.ok || !answer.request) { say(err, errorText(answer, 'thread.failed')); return; }
                if (box.isConnected) { box.textContent = ''; drawDetail(box, answer.request, ref); }
                loadRows().then(function () {
                    var col = main.querySelector('[data-mxr-col]');
                    if (view === 'reports' && wide() && col) { var fresh = listColumn(); fresh.setAttribute('data-mxr-col', ''); col.replaceWith(fresh); }
                });
            });
        }
        function drawDetail(box, r, ref) {
            var cards = r.cards || [];
            put(box, el('div', 'c', el('div', 'li', el('h3', 'j', r.title), el('small', '', r.number ? t('list.number', { n: r.number }) : '')),
                el('small', '', r.reporter_name ? t('thread.from') + ': ' + r.reporter_name : ''),
                r.urgent ? el('div', '', el('span', 'tag r', t('list.urgent'))) : null, steps(r.timeline, r.step === 'delivered', true)));
            if (r.rejection_reason) { put(box, el('div', 'note', t('my_reports.rejection') + ': ' + r.rejection_reason)); }
            var original = cards.filter(function (c) { return c.section === 'original'; });
            if (original.length) {
                put(box, el('details', 'c', el('summary', '', t('thread.original'), icon('down')), el('div', 'cl', original.map(function (c) { return message(c, ref); }))));
            }
            var rest = cards.filter(function (c) { return c.section !== 'original' && c.type !== 'reply_box'; });
            var composer = null;
            var openCard = function (c) { return c.state === 'open' && (c.type === 'question' || c.type === 'offer'); };
            // what waits for the customer is the last thing before the reply box
            rest.filter(function (c) { return !openCard(c); }).forEach(function (c) { put(box, message(c, ref)); });
            var focusReply = function () { if (composer) { composer.querySelector('textarea').focus(); } };
            rest.filter(openCard).forEach(function (c) { put(box, c.type === 'offer' ? offer(c, ref, box, focusReply) : question(c, ref, box)); });
            if (r.ask_works) { put(box, works(ref)); }
            if (cards.some(function (c) { return c.type === 'reply_box'; })) {
                composer = reply(ref, box);
                put(box, composer);
            }
        }
        function images(card, ref) {
            return (card.images || []).map(function (image) {
                var img = document.createElement('img');
                img.className = 'mxr-pic';
                img.loading = 'lazy';
                img.alt = image.name || '';
                img.src = url('imageUrl', ref, image.id);
                img.tabIndex = 0;
                img.addEventListener('click', function () { zoom(img); });
                img.addEventListener('keydown', function (e) { if (e.key === 'Enter') { zoom(img); } });
                return img;
            });
        }
        function message(card, ref) {
            var milan = card.author === 'mixality';
            var known = ['message', 'question'].indexOf(card.type) !== -1;
            var text = known ? card.text : (card.fallback_text || card.text);
            return [el('div', 'ms' + (milan ? '' : ' me'), text ? el('p', '', text) : null, images(card, ref),
                el('small', '', (milan ? t('chat.milan') : card.author) + ', ' + card.at)),
                card.type === 'question' && card.answer ? el('div', 'ms me', el('p', '', card.answer), card.answered_by ? el('small', '', card.answered_by) : null) : null];
        }
        function question(card, ref, box) {
            var err = note();
            var name = 'mxr-q-' + card.id;
            var options = (card.options || []).concat(card.allow_other ? [{ id: '__other', label: t('thread.other') }] : []);
            var other = field('textarea', t('thread.other_placeholder'), { maxlength: 10000 })[1];
            other.placeholder = t('thread.other_placeholder');
            other.setAttribute('aria-label', t('thread.other_placeholder'));
            other.hidden = true;
            var group = el('div', 'op', options.map(function (o) {
                var radio = document.createElement('input');
                radio.type = 'radio';
                radio.name = name;
                radio.value = o.id;
                radio.addEventListener('change', function () { other.hidden = radio.value !== '__other'; say(err, ''); if (!other.hidden) { other.focus(); } });
                return el('label', 'in', radio, el('span', '', o.label));
            }));
            group.setAttribute('role', 'radiogroup');
            var send = btn('bt go', function () {
                var checked = group.querySelector('input:checked');
                var free = checked && checked.value === '__other';
                if (!checked || (free && !other.value.trim())) { say(err, t('thread.pick')); return; }
                act(ref, data({ type: 'answer', card_id: card.id, option: free ? '' : checked.value, other_text: free ? other.value : '' }), send, err, box);
            }, t('thread.answer_send'));
            return el('div', 'cl', el('div', '', el('span', 'tag w', t('thread.needs_action'))), el('h3', 'h', card.text), images(card, ref), group, other, err, send);
        }
        function offer(card, ref, box, ask) {
            var err = note();
            var price = card.price ? String(card.price).replace('.', ',').replace(/,00$/, '') : '';
            var yes = btn('bt go', function () { act(ref, data({ type: 'approve_offer', card_id: card.id }), yes, err, box); }, price ? t('offer.approve', { price: price }) : t('thread.approve'));
            var why = field('textarea', t('offer.why'), { maxlength: 5000 });
            var reject = btn('bt', function () { act(ref, data({ type: 'reject_offer', card_id: card.id, comment: why[1].value }), reject, err, box); }, t('offer.confirm_no'));
            var no = el('div', 'c cl', why, el('div', 'two2', btn('bt', function () { no.hidden = true; buttons.hidden = false; }, t('offer.keep')), reject));
            no.hidden = true;
            var buttons = el('div', 'cl', yes, el('div', 'two2', btn('bt', ask, t('offer.ask')), btn('bt', function () { no.hidden = false; buttons.hidden = true; why[1].focus(); }, t('offer.no'))));
            return el('div', 'cl', el('div', '', el('span', 'tag w', t('thread.needs_action'))), images(card, ref),
                el('div', 'c', el('h3', '', t('offer.get')), el('p', 'doc', card.text)),
                price ? el('div', 'c li', el('div', '', el('h3', '', t('thread.price')), card.hours ? el('small', '', t('thread.hours') + ': ' + card.hours) : null), el('b', 'j pr', price + ' €')) : null,
                buttons, no, err);
        }
        function reply(ref, box) {
            var err = note();
            var files = [];
            var names = el('small', '');
            var text = field('textarea', '', { maxlength: 10000, placeholder: t('thread.reply_placeholder'), 'aria-label': t('thread.reply_placeholder') })[1];
            text.style.minHeight = '76px';
            var input = picker('.png,.jpg,.jpeg,.webp', true, function (chosen) { files = chosen; names.textContent = files.map(function (f) { return f.name; }).join(', '); });
            var send = btn('bt go', function () {
                if (!text.value.trim() && !files.length) { say(err, t('chat.empty')); return; }
                if (files.length > maxFiles) { say(err, t('validation.files_max', { max: maxFiles })); return; }
                var big = files.filter(function (f) { return f.size > maxFileBytes; })[0];
                if (big) { say(err, t('validation.file_size', { name: big.name, max: maxFileBytes / 1048576 })); return; }
                var fd = data({ type: 'message', text: text.value });
                files.forEach(function (f) { fd.append('files[]', f, f.name); });
                act(ref, fd, send, err, box);
            }, t('thread.reply_send'));
            return el('div', 'cl', text, names, err, el('div', 'two2', btn('bt', function () { input.click(); }, icon('clip'), t('thread.attach')), send), input);
        }
        // Picture over the whole window; a click anywhere or Esc closes only the picture, not the window.
        function zoom(source) {
            var big = document.createElement('img');
            big.src = source.src;
            big.alt = source.alt || '';
            var layer = el('div', 'zoom', big);
            layer.setAttribute('role', 'dialog');
            layer.setAttribute('aria-label', source.alt || t('screenshot_alt'));
            function close() { layer.remove(); dialog.removeEventListener('cancel', cancel); source.focus(); }
            function cancel(e) { e.preventDefault(); close(); }
            layer.addEventListener('click', function (e) { e.stopPropagation(); close(); });
            dialog.addEventListener('cancel', cancel);
            dialog.appendChild(layer);
        }

        // --- Order of wishes ---
        function viewOrder() {
            go('order');
            var items = wishRows();
            var box = el('div', 'cl');
            var err = note();
            function draw(focus) {
                box.textContent = '';
                items.forEach(function (r, i) {
                    var move = function (by) { return function () { items.splice(i + by, 0, items.splice(i, 1)[0]); draw([i + by, by]); }; };
                    var up = iconBtn('bt mn', 'up', t('list.up', { title: r.title }), move(-1));
                    var down = iconBtn('bt mn', 'down', t('list.down', { title: r.title }), move(1));
                    up.disabled = i === 0;
                    down.disabled = i === items.length - 1;
                    box.appendChild(el('div', 'c ord', el('b', 'j', i + 1), el('h3', '', r.title), up, down));
                    if (focus && focus[0] === i) { (focus[1] < 0 && !up.disabled || down.disabled ? up : down).focus(); }
                });
            }
            draw();
            var save = btn('bt go', function () {
                if (save.disabled) { return; }
                save.disabled = true;
                call(d.orderUrl, data({ refs: items.map(function (r) { return r.ref; }) })).then(function (answer) {
                    save.disabled = false;
                    if (!answer || !answer.ok) { say(err, errorText(answer, 'network')); return; }
                    items.forEach(function (r, i) { r.rank = i + 1; });
                    viewReports();
                });
            }, t('list.order_save'));
            frame({ tab: 'reports', title: t('list.order'), back: viewReports, body: [el('p', 'p', t('list.order_hint')), box, err], foot: [save] });
        }

        // --- Chat with Mixo ---
        var chatBox = null, chatInput = null, chatErr = null, pending = null, chips = null;
        function viewChat(help) {
            go('chat');
            chatHelp = !!help;
            chatInput = field('textarea', '', { maxlength: 1000, rows: 1, placeholder: t('chat.placeholder'), 'aria-label': t('chat.placeholder'), 'data-mxr-chat-input': '' })[1];
            chatInput.value = chatDraft;
            var grow = function () { chatInput.style.height = '50px'; chatInput.style.height = Math.min(140, Math.max(50, chatInput.scrollHeight + 2)) + 'px'; };
            chatInput.addEventListener('input', function () { chatDraft = chatInput.value; grow(); });
            chatInput.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); sendChat({ text: chatInput.value.trim() }); }
            });
            chatErr = note();
            chatBox = el('div', 'cl');
            chatBox.setAttribute('aria-live', 'polite');
            var often = (home && home.questions) || [];
            var questions = function () {
                return often.map(function (q) { return btn('c', function () { sendChat({ answer_id: q.id, text: q.question }); }, el('span', 'li', q.question, icon('r'))); });
            };
            var body = [chatBox];
            chips = null;
            if (wide()) {
                body.push(el('div', 'cl', often.length ? el('h3', '', t('chat.often')) : null, questions(),
                    home && home.contact ? el('div', 'c', el('h3', '', t('chat.human')), el('p', '', t('chat.human_text')), btn('bt', viewCallback, icon('contact'), t('contact.callback'))) : null));
            } else if (often.length && !(chat && chat.messages.length)) {
                chips = el('div', 'chips', el('h3', '', t('chat.often')), questions());
                body.push(chips);
            }
            var attach = iconBtn('bt sq', 'clip', t('chat.attach'), function () {
                form.kind = 'bug';
                if (!form.text) { form.text = chatDraft; }
                chatDraft = '';
                viewForm();
            });
            frame({ tab: 'home', title: t('chat.name'), sub: function () { return el('small', '', t('chat.who')); }, back: viewHome, cls: wide() ? 'two h2' : '',
                body: body.concat(wide() ? [] : [chatErr]), foot: [chatInput, attach, iconBtn('bt go sq', 'send', t('chat.send'), function () { sendChat({ text: chatInput.value.trim() }); })] });
            if (wide()) { main.insertBefore(chatErr, main.lastChild); chatErr.style.margin = '0 24px 8px'; }
            grow();
            drawChat(true);
            pollChat();
            if (wide()) { chatInput.focus(); }
        }
        function pollChat() {
            clearTimeout(chatTimer);
            if (view !== 'chat' || !dialog.open || !root.isConnected) { return; }
            var next = function () {
                var waits = chat && chat.messages.some(function (m) { return m.waiting; });
                waitingSince = waits ? waitingSince || Date.now() : 0;
                chatTimer = setTimeout(pollChat, !waits ? 15000 : Date.now() - waitingSince < 30000 ? 3000 : 5000);
            };
            if (document.hidden || pending) { next(); return; }
            call(d.chatUrl).then(function (answer) {
                if (!pending) { takeChat(answer); }
                clearTimeout(chatTimer);
                next();
            });
        }
        function takeChat(answer) {
            if (!answer || !answer.ok) {
                if (!chat && chatErr) { say(chatErr, errorText(answer, 'window.unavailable')); }
                return false;
            }
            var changed = JSON.stringify(answer.messages) !== JSON.stringify(chat && chat.messages);
            chat = answer;
            if (view === 'chat' && (changed || pending)) { drawChat(true); }
            return true;
        }
        // typed = the customer's own words, given back to the form when the question cannot be sent
        function sendChat(what, typed) {
            if (pending) { return; }
            if (!what.text) { say(chatErr, t('chat.empty')); return; }
            say(chatErr, '');
            pending = what.text;
            chatDraft = '';
            chatInput.value = '';
            chatInput.style.height = '50px';
            drawChat(true);
            call(d.chatUrl, data(what.answer_id ? { type: 'ask', uid: uid(), answer_id: what.answer_id }
                : { type: 'ask', uid: uid(), text: what.text.slice(0, 1000), page_url: window.location.href, page_title: document.title.slice(0, 255) })).then(function (answer) {
                pending = null;
                if (!takeChat(answer)) {
                    chatDraft = typed || what.text;
                    if (typed) { form.text = form.text || typed; }
                    if (view === 'chat') { chatInput.value = chatDraft; drawChat(true); say(chatErr, errorText(answer, 'network')); }
                    return;
                }
                if (view === 'chat') { drawChat(true); }
                waitingSince = 0;
                clearTimeout(chatTimer);
                chatTimer = setTimeout(pollChat, 2500);
            });
        }
        function chatCall(fields, b) {
            b.disabled = true;
            call(d.chatUrl, data(fields)).then(function (answer) {
                b.disabled = false;
                if (takeChat(answer)) { loadRows(); } else { say(chatErr, errorText(answer, 'network')); }
            });
        }
        function bubble(text, extra) { return el('div', 'bub', avatar(36), el('div', 'ms', el('p', '', text), extra)); }
        function drawChat(scroll) {
            if (!chatBox) { return; }
            var messages = (chat && chat.messages) || [];
            chatBox.textContent = '';
            if (chips && (pending || messages.length)) { chips.remove(); chips = null; }
            put(chatBox, bubble(t(chatHelp ? 'chat.help_intro' : 'chat.intro')));
            if (home && home.chat && !home.chat.on) { put(chatBox, note('note', t('chat.resting'))); }
            messages.forEach(function (m, i) {
                var last = i === messages.length - 1;
                if (m.from === 'me') { put(chatBox, el('div', 'ms me', el('p', '', m.text), el('small', '', m.at))); }
                else if (m.from === 'milan') {
                    put(chatBox, el('div', 'bub', el('span', 'av', 'M'), el('div', 'ms', el('p', '', m.text), el('small', '', t('chat.milan') + ', ' + m.at))));
                } else {
                    var hand = m.hand && last ? btn('bt go', function () { chatCall({ type: 'hand', id: m.hand }, hand); }, t('chat.hand')) : null;
                    if (hand) { hand.style.marginTop = '11px'; hand.setAttribute('data-mxr-hand', ''); }
                    put(chatBox, bubble(m.text, hand));
                    if (m.draft) { put(chatBox, draft(m, m.draft.sent)); }
                    if (m.rate && last) {
                        if (m.helpful === null) {
                            var yes = btn('bt mn', function () { chatCall({ type: 'rate', id: m.id, helpful: '1' }, yes); }, t('chat.helped'));
                            var no = btn('bt mn', function () { chatCall({ type: 'rate', id: m.id, helpful: '0' }, no); }, t('chat.not_helped'));
                            put(chatBox, el('div', 'ops', yes, no));
                        } else { put(chatBox, el('div', 'ops', el('small', '', t('chat.thanks')))); }
                    }
                }
            });
            if (pending) { put(chatBox, el('div', 'ms me', el('p', '', pending))); }
            if (pending || messages.some(function (m) { return m.waiting; })) { put(chatBox, bubble(t('chat.thinking'))); }
            else if (chat && chat.left <= 5) { put(chatBox, el('small', '', t('chat.left', { count: chat.left }))); }
            if (scroll) {
                var area = wide() ? chatBox : chatBox.parentNode;
                if (area) { area.scrollTop = area.scrollHeight; }
            }
        }
        // Report prepared by Mixo: the customer checks it and sends it.
        function draft(m, isSent) {
            var err = note();
            var use = function () {
                form.kind = m.draft.kind;
                form.text = m.draft.text;
                form.title = m.draft.title;
                form.draft = m.id;
            };
            var send = btn('bt go', function () { use(); submit(send, err); }, t('send'));
            send.setAttribute('data-mxr-draft-send', '');
            send.style.flex = '1';
            var buttons = isSent ? el('span', 'tag ok', t('chat.sent')) : el('div', 'ask', btn('bt', function () { use(); viewForm(); }, icon('pen'), t('chat.edit')), send);
            return el('div', 'c', el('span', 'tag', t('form.' + m.draft.kind)), el('h3', '', m.draft.title), el('p', 'doc', m.draft.text),
                !isSent && count() ? el('small', '', t('form.files', { count: count(), max: maxFiles })) : null, buttons, err);
        }

        // --- Opening and closing ---
        function open(what) {
            if (!dialog.open) { dialog.showModal(); }
            what();
        }
        on(opener, function () { open(viewHome); });
        root.__mxrOpenRef = function (ref) { if (reportsOn) { open(function () { viewDetail(ref); }); } };
        root.__mxrOpenHome = function () { open(viewHome); };

        // A click on the dark area around the window closes it (the backdrop belongs to the dialog element itself).
        dialog.addEventListener('click', function (e) {
            if (e.target !== dialog) { return; }
            var r = dialog.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) { dialog.close(); }
        });
        dialog.addEventListener('close', function () {
            if (capturing || dialog.open) { return; }
            clearTimeout(chatTimer);
            closeInline();
            // the separate page "My reports" is only this window
            if (d.backUrl) { window.location.assign(d.backUrl); }
        });
        window.matchMedia('(min-width:900px)').addEventListener('change', function () {
            if (!dialog.open || !root.isConnected) { return; }
            if (view === 'reports' || view === 'detail') { if (selected) { viewDetail(selected); } else { viewReports(); } }
            else if (view === 'form') { viewForm(); } else if (view === 'chat') { viewChat(chatHelp); }
        });

        if (reportsOn) {
            // Never while the page renders: only after it has loaded, and a failure is silent.
            var fetchBadge = function () { setTimeout(function () { if (!rows && !dialog.open) { loadRows(); } }, 300); };
            if (document.readyState === 'complete') { fetchBadge(); } else { window.addEventListener('load', fetchBadge); }
        }
        if (d.auto) { loadHome().then(function () { if (view === 'reports') { drawReports(); } }); open(reportsOn ? viewReports : viewHome); }
    }

    // Links: #mixality-request=<ref> from an e-mail opens the report, #mixality-reporter opens the window.
    function openFromHash() {
        var hash = window.location.hash || '';
        var m = /^#mixality-request=([0-9a-f]{32})$/.exec(hash);
        var root = document.querySelector('[data-mxr-root]');
        if (!root || !root.__mxrOpenHome || (!m && hash !== '#mixality-reporter')) { return; }
        history.replaceState(history.state, '', window.location.pathname + window.location.search);
        if (m) { root.__mxrOpenRef(m[1]); } else { root.__mxrOpenHome(); }
    }

    function boot() {
        document.querySelectorAll('[data-mxr-root]').forEach(init);
        openFromHash();
    }
    window.addEventListener('hashchange', openFromHash);
    document.addEventListener('livewire:navigated', boot);
    window.__mxrBoot = boot;

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
</script>
@endonce
