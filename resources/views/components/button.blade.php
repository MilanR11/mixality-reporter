@once
<style>
.mxr-open{position:fixed;right:1rem;bottom:1rem;z-index:2147483000;padding:.6rem 1rem;border:0;border-radius:999px;background:#1f2937;color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.3)}
.mxr-open{display:inline-flex;align-items:center;gap:.5rem;box-sizing:border-box;min-width:48px;height:48px;padding:0;justify-content:center;transition:padding .2s ease}
.mxr-open{background:#fff;color:#0A1A42;border:1px solid #dbe3f4}.mxr-open:hover{background:#f1f5ff}.mxr-logo{flex:none;display:block}
.mxr-open:hover{background:#111827;color:#fff;border-color:#111827}
.mxr-open:focus-visible{outline:3px solid #93c5fd;outline-offset:2px}
.mxr-ico{flex:none;width:24px;height:24px}
.mxr-label-txt{display:none;white-space:nowrap}
.mxr-open[aria-expanded=true]{padding:0 1rem 0 .9rem}
.mxr-open[aria-expanded=true] .mxr-label-txt{display:inline}
@media (prefers-reduced-motion:reduce){.mxr-open{transition:none}}
.mxr-dialog{width:min(32rem,calc(100vw - 2rem));max-height:calc(100vh - 2rem);padding:0;border:0;border-radius:.75rem;box-shadow:0 10px 40px rgba(0,0,0,.35);font:14px/1.45 system-ui,sans-serif;color:#111827}
.mxr-dialog::backdrop{background:rgba(0,0,0,.5)}
.mxr-form{display:flex;flex-direction:column;gap:.75rem;margin:0;padding:1.25rem}
.mxr-h{margin:0;font-size:1.15rem;font-weight:700}
.mxr-intro{margin:0;color:#4b5563;font-size:13px}
.mxr-label{display:flex;flex-direction:column;gap:.25rem;font-weight:600}
.mxr-label input[type=text],.mxr-label select,.mxr-label textarea{box-sizing:border-box;width:100%;padding:.5rem;border:1px solid #9ca3af;border-radius:.4rem;font:inherit;font-weight:400;color:inherit;background:#fff}
.mxr-label textarea{min-height:7rem;resize:vertical}
.mxr-label input[type=file]{font-weight:400}
.mxr-msg{margin:0;padding:.5rem .75rem;border-radius:.4rem;font-size:13px}
.mxr-msg[hidden]{display:none}
.mxr-msg.mxr-ok{background:#dcfce7;color:#14532d}
.mxr-msg.mxr-err{background:#fee2e2;color:#7f1d1d}
.mxr-msg ul{margin:.25rem 0 0;padding-left:1.1rem}
.mxr-actions{display:flex;justify-content:flex-end;gap:.5rem}
.mxr-btn{padding:.5rem 1rem;border:1px solid #1f2937;border-radius:.4rem;background:#1f2937;color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer}
.mxr-btn[disabled]{opacity:.6;cursor:wait}
.mxr-btn.mxr-secondary{background:#fff;color:#1f2937}
.mxr-link{font-size:13px;color:#1d4ed8}
.mxr-btn[hidden]{display:none}
.mxr-shot{display:flex;flex-direction:column;align-items:flex-start;gap:.5rem}
.mxr-shot-preview{display:flex;align-items:flex-start;gap:.5rem}
.mxr-shot-preview[hidden]{display:none}
.mxr-shot-preview img{max-width:12rem;max-height:8rem;border:1px solid #9ca3af;border-radius:.3rem}
.mxr-shot-preview img.mxr-editable{cursor:pointer}
.mxr-shot-tools{display:flex;flex-direction:column;gap:.5rem}
.mxr-open{overflow:visible}
.mxr-badge{position:absolute;top:-.45rem;right:-.3rem;box-sizing:border-box;min-width:1.35rem;height:1.35rem;padding:0 .35rem;border-radius:999px;background:#dc2626;color:#fff;font:700 12px/1.35rem system-ui,sans-serif;text-align:center;box-shadow:0 0 0 2px #fff}
.mxr-badge[hidden]{display:none}
.mxr-tabs{display:flex;gap:.25rem;padding:.75rem 1.25rem 0;border-bottom:1px solid #e5e7eb}
.mxr-tab{margin-bottom:-1px;padding:.55rem .9rem;border:1px solid transparent;border-bottom:0;border-radius:.4rem .4rem 0 0;background:none;color:#4b5563;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer}
.mxr-tab[aria-selected=true]{border-color:#e5e7eb;background:#fff;color:#111827}
.mxr-form[hidden],.mxr-panel[hidden]{display:none}
.mxr-panel{display:flex;flex-direction:column;gap:.75rem;padding:1.25rem}
@media (max-width:520px){
.mxr-dialog{width:calc(100vw - 1rem);max-height:calc(100vh - 1rem);max-height:calc(100dvh - 1rem)}
.mxr-form,.mxr-panel{padding:1rem}
.mxr-tabs{padding:.5rem 1rem 0}
.mxr-tab{flex:1;min-height:2.75rem}
.mxr-label input[type=text],.mxr-label select,.mxr-label textarea{font-size:16px}
.mxr-btn{min-height:2.75rem}
.mxr-actions{flex-direction:column-reverse}
.mxr-open{right:.75rem;bottom:.75rem;max-width:calc(100vw - 1.5rem)}
.mxr-open[aria-expanded=true] .mxr-label-txt{white-space:normal;text-align:left;font-size:13px}
}
</style>
@endonce
@if ($myReportsUrl)
    @include('mixality-reporter::partials.reports-assets')
@endif
@include('mixality-reporter::partials.editor')

<div data-mxr-root
     data-action="{{ $action }}"
     @if ($myReportsUrl)
     data-reports-url="{{ $reportsDataUrl }}"
     data-seen-url="{{ $reportsSeenUrl }}"
     data-detail-url="{{ $detailUrl }}"
     data-action-url="{{ $actionUrl }}"
     data-image-url="{{ $imageUrl }}"
     data-csrf="{{ csrf_token() }}"
     @endif
     data-max-files="{{ $maxFiles }}"
     data-max-file-bytes="{{ $maxFileBytes }}"
     data-max-total-bytes="{{ $maxTotalBytes }}"
     data-screenshot-name="{{ $screenshotName }}"
     data-messages="{{ json_encode([
         'sending' => $t('sending'),
         'send' => $t('send'),
         'success' => $t('success'),
         'unavailable' => $t('unavailable'),
         'network' => $t('network'),
         'session_expired' => $t('session_expired'),
         'files_max' => $t('validation.files_max', ['max' => $maxFiles]),
         'file_size' => $t('validation.file_size', ['name' => ':name', 'max' => $maxFileBytes / 1024 / 1024]),
         'files_total' => $t('validation.files_total', ['max' => $maxTotalBytes / 1024 / 1024]),
         'invalid' => $t('invalid'),
         'screenshot_failed' => $t('screenshot_failed'),
         'screenshot_alt' => $t('screenshot_alt'),
         'screenshot_remove' => $t('screenshot_remove'),
         'screenshot_edit' => $t('screenshot_edit'),
         'editor_title' => $t('editor.editor_title'),
         'tool_pen' => $t('editor.tool_pen'),
         'tool_arrow' => $t('editor.tool_arrow'),
         'tool_ellipse' => $t('editor.tool_ellipse'),
         'tool_rect' => $t('editor.tool_rect'),
         'tool_text' => $t('editor.tool_text'),
         'color_red' => $t('editor.color_red'),
         'color_yellow' => $t('editor.color_yellow'),
         'color_blue' => $t('editor.color_blue'),
         'color_black' => $t('editor.color_black'),
         'undo' => $t('editor.undo'),
         'cancel' => $t('editor.cancel'),
         'done' => $t('editor.done'),
         'discard' => $t('editor.discard'),
         'text_placeholder' => $t('editor.text_placeholder'),
         'new' => $t('my_reports.new'),
         'number' => $t('my_reports.number'),
         'history' => $t('my_reports.history'),
         'replies' => $t('my_reports.replies'),
         'rejection' => $t('my_reports.rejection'),
         'empty' => $t('my_reports.empty'),
         'unavailable' => $t('my_reports.unavailable'),
         'loading' => $t('my_reports.loading'),
         'news_badge' => $t('news_badge', ['count' => ':count']),
         'open_detail' => $t('thread.open'),
         'original' => $t('thread.original'),
         'archive' => $t('thread.archive', ['count' => ':count']),
         'back' => $t('thread.back'),
         'from' => $t('thread.from'),
         'mixality' => $t('thread.mixality'),
         'needs_action' => $t('thread.needs_action'),
         'reply_placeholder' => $t('thread.reply_placeholder'),
         'reply_send' => $t('thread.reply_send'),
         'answer_send' => $t('thread.answer_send'),
         'other' => $t('thread.other'),
         'other_placeholder' => $t('thread.other_placeholder'),
         'answered_by' => $t('thread.answered_by'),
         'approve' => $t('thread.approve'),
         'reject' => $t('thread.reject'),
         'price' => $t('thread.price'),
         'hours' => $t('thread.hours'),
         'thread_unavailable' => $t('thread.unavailable'),
         'thread_failed' => $t('thread.failed'),
         'attach' => $t('thread.attach'),
     ], JSON_UNESCAPED_UNICODE) }}">
    <button type="button" class="mxr-open" data-mxr-open aria-expanded="false" aria-label="{{ $t('button') }}" data-label="{{ $t('button') }}">@include('mixality-reporter::partials.logo')<span class="mxr-label-txt">{{ $t('button') }}</span>@if ($myReportsUrl)<span class="mxr-badge" data-mxr-badge aria-hidden="true" hidden></span>@endif</button>

    <dialog class="mxr-dialog" data-mxr-dialog data-mxr-backdrop-close>
        @if ($myReportsUrl)
            <div class="mxr-tabs" role="tablist">
                <button type="button" class="mxr-tab" role="tab" aria-selected="true" data-mxr-tab="report">{{ $t('tab_report') }}</button>
                <button type="button" class="mxr-tab" role="tab" aria-selected="false" data-mxr-tab="mine">{{ $t('tab_mine') }}</button>
            </div>
        @endif
        <form class="mxr-form" method="dialog" data-mxr-form enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="page_url" value="{{ url()->full() }}" data-mxr-page-url>
            @if ($pageToken)
                <input type="hidden" name="page_ctx" value="{{ $pageToken }}">
            @endif
            <input type="hidden" name="client_ctx" value="" data-mxr-client-ctx>
            <h2 class="mxr-h">{{ $t('dialog_title') }}</h2>
            <p class="mxr-intro">{{ $t('dialog_intro') }}</p>

            <label class="mxr-label">{{ $t('kind') }}
                <select name="kind" required>
                    @foreach ($kinds as $kind)
                        <option value="{{ $kind }}">{{ $t('kinds.'.$kind) }}</option>
                    @endforeach
                </select>
            </label>

            <label class="mxr-label">{{ $t('title') }}
                <input type="text" name="title" maxlength="255" required>
            </label>

            <label class="mxr-label">{{ $t('text') }}
                <textarea name="text" maxlength="10000" required></textarea>
            </label>

            <label class="mxr-label">{{ $t('files', ['count' => $maxFiles, 'size' => $maxFileBytes / 1024 / 1024]) }}
                <input type="file" name="files[]" multiple accept="{{ '.'.implode(',.', $extensions) }}">
            </label>

            <div class="mxr-shot">
                <button type="button" class="mxr-btn mxr-secondary" data-mxr-shot hidden>{{ $t('screenshot_add') }}</button>
                <button type="button" class="mxr-btn mxr-secondary" data-mxr-pick hidden>{{ $t('screenshot_pick') }}</button>
                <input type="file" accept="image/png,image/jpeg" data-mxr-pick-input hidden>
                <div class="mxr-shot-preview" data-mxr-shot-preview hidden></div>
            </div>

            <p class="mxr-msg" role="status" data-mxr-message hidden></p>

            <div class="mxr-actions">
                <button type="button" class="mxr-btn mxr-secondary" data-mxr-close>{{ $t('close') }}</button>
                <button type="submit" class="mxr-btn" data-mxr-submit>{{ $t('send') }}</button>
            </div>
        </form>
        @if ($myReportsUrl)
            <div class="mxr-panel" role="tabpanel" data-mxr-panel="mine" hidden>
                <h2 class="mxr-h">{{ $t('my_reports.title') }}</h2>
                <div data-mxr-list aria-live="polite"></div>
                <a class="mxr-link" href="{{ $myReportsUrl }}">{{ $t('my_reports.open_page') }}</a>
                <div class="mxr-actions">
                    <button type="button" class="mxr-btn mxr-secondary" data-mxr-close>{{ $t('close') }}</button>
                </div>
            </div>
        @endif
    </dialog>
</div>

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

    function init(root) {
        if (root.dataset.mxrReady) { return; }
        root.dataset.mxrReady = '1';

        var dialog = root.querySelector('[data-mxr-dialog]');
        var form = root.querySelector('[data-mxr-form]');
        var box = root.querySelector('[data-mxr-message]');
        var submit = root.querySelector('[data-mxr-submit]');
        var msg = JSON.parse(root.dataset.messages || '{}');
        var maxFiles = parseInt(root.dataset.maxFiles, 10);
        var maxFileBytes = parseInt(root.dataset.maxFileBytes, 10);
        var maxTotalBytes = parseInt(root.dataset.maxTotalBytes, 10);
        var shotName = root.dataset.screenshotName || 'snimka-obrazovky';
        var shotBtn = root.querySelector('[data-mxr-shot]');
        var pickBtn = root.querySelector('[data-mxr-pick]');
        var pickInput = root.querySelector('[data-mxr-pick-input]');
        var shotBox = root.querySelector('[data-mxr-shot-preview]');
        var opener = root.querySelector('[data-mxr-open]');
        var shot = null; // { blob, name, url, original, image, shapes }
        var closeEditor = null;
        var encoding = null; // promise while the marks are being drawn into the picture

        function show(kind, text, list) {
            box.hidden = false;
            box.className = 'mxr-msg ' + (kind === 'ok' ? 'mxr-ok' : 'mxr-err');
            box.textContent = text;
            if (list && list.length) {
                var ul = document.createElement('ul');
                list.forEach(function (item) {
                    var li = document.createElement('li');
                    li.textContent = item;
                    ul.appendChild(li);
                });
                box.appendChild(ul);
            }
        }

        // --- Tabs and "My reports" (only when the site turned my_reports on) ---
        var reportsUrl = root.dataset.reportsUrl || '';
        var badge = root.querySelector('[data-mxr-badge]');
        var tabs = root.querySelectorAll('[data-mxr-tab]');
        var panel = root.querySelector('[data-mxr-panel="mine"]');
        var listBox = root.querySelector('[data-mxr-list]');

        var newsCount = 0;
        function updateLabel(count) {
            newsCount = count > 0 ? count : 0;
            var label = opener.dataset.label || '';
            if (newsCount > 0) { label += '. ' + (msg.news_badge || '').replace(':count', newsCount); }
            opener.setAttribute('aria-label', label);
            opener.title = label;
        }

        function setBadge(count) {
            if (!badge) { return; }
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : String(count);
                badge.hidden = false;
            } else {
                badge.hidden = true;
            }
            updateLabel(count);
        }

        function selectTab(name, noList) {
            if (!panel) { return; }
            form.hidden = name !== 'report';
            panel.hidden = name !== 'mine';
            Array.prototype.forEach.call(tabs, function (tab) {
                tab.setAttribute('aria-selected', tab.dataset.mxrTab === name ? 'true' : 'false');
            });
            if (name === 'mine' && !noList) { openList(); }
        }

        // What the cards need: URLs with the ref placeholder, texts, CSRF, file limits and the way back to the list.
        function threadCtx() {
            return {
                detailUrl: root.dataset.detailUrl, actionUrl: root.dataset.actionUrl, imageUrl: root.dataset.imageUrl,
                csrf: root.dataset.csrf, msg: msg, maxFiles: maxFiles, maxFileBytes: maxFileBytes, back: openList
            };
        }

        // Opening the list: load (the site answers from its cache), draw, then everything counts as seen.
        function openList() {
            listBox.textContent = msg.loading;
            window.mxrReports.load(reportsUrl).then(function (data) {
                window.mxrReports.render(listBox, data, msg, threadCtx());
                if (data && data.ok) {
                    setBadge(0);
                    window.mxrReports.markSeen(root.dataset.seenUrl, root.dataset.csrf);
                }
            });
        }

        if (reportsUrl && panel) {
            Array.prototype.forEach.call(tabs, function (tab) {
                tab.addEventListener('click', function () { selectTab(tab.dataset.mxrTab); });
            });

            // Never while the page renders: only after it has loaded, and a failure is silent.
            var fetchBadge = function () {
                setTimeout(function () {
                    window.mxrReports.load(reportsUrl).then(function (data) {
                        if (data && data.ok) { setBadge(parseInt(data.new_count, 10) || 0); }
                    });
                }, 300);
            };
            if (document.readyState === 'complete') { fetchBadge(); } else { window.addEventListener('load', fetchBadge); }
        }

        // --- Collapsed round button: first click expands, second opens the window ---
        var reduce = false;
        var collapseTimer = null;
        var hovering = false;
        function expand() { opener.setAttribute('aria-expanded', 'true'); restartTimer(); }
        function collapse() {
            clearTimeout(collapseTimer);
            opener.setAttribute('aria-expanded', 'false');
        }
        function restartTimer() {
            clearTimeout(collapseTimer);
            collapseTimer = setTimeout(function () {
                if (hovering || document.activeElement === opener && opener.matches(':focus-visible') || dialog.open) { restartTimer(); return; }
                collapse();
            }, 5000);
        }
        opener.addEventListener('mouseenter', function () { hovering = true; });
        opener.addEventListener('mouseleave', function () { hovering = false; if (opener.getAttribute('aria-expanded') === 'true') { restartTimer(); } });
        // Clicks and Escape outside: one global listener for all buttons (see the end of the script).
        root.__mxrOutside = function (e) {
            if (opener.getAttribute('aria-expanded') !== 'true') { return; }
            if (e.type === 'keydown' ? e.key === 'Escape' : !root.contains(e.target)) { collapse(); }
        };
        dialog.addEventListener('close', collapse);

        // A click on the dark area around the window closes it (the backdrop belongs to the dialog element itself).
        dialog.addEventListener('click', function (e) {
            if (e.target !== dialog) { return; }
            var r = dialog.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) { dialog.close(); }
        });

        // Link from an e-mail: #mixality-request=<ref> opens the window on the request.
        root.__mxrOpenRef = function (ref) {
            if (!reportsUrl || !panel || !root.dataset.detailUrl) { return; }
            if (!dialog.open) { dialog.showModal(); }
            selectTab('mine', true);
            window.mxrReports.openDetail(listBox, ref, threadCtx());
        };

        opener.addEventListener('click', function () {
            if (opener.getAttribute('aria-expanded') !== 'true') { expand(); return; }
            // The page link is filled in from the current page every time the window opens.
            form.querySelector('[data-mxr-page-url]').value = window.location.href;
            box.hidden = true;
            selectTab('report');
            dialog.showModal();
        });
        Array.prototype.forEach.call(root.querySelectorAll('[data-mxr-close]'), function (button) {
            button.addEventListener('click', function () { dialog.close(); });
        });

        // --- Screenshot (only where the browser can do it; not on phones) ---
        function clearShot() {
            if (closeEditor) { closeEditor(); closeEditor = null; }
            if (shot) { URL.revokeObjectURL(shot.url); }
            shot = null;
            shotBox.textContent = '';
            shotBox.hidden = true;
        }

        function setShot(blob, name) {
            clearShot();
            var current = shot = {
                blob: blob, name: name, url: URL.createObjectURL(blob),
                original: { blob: blob, name: name }, image: null, shapes: []
            };
            var img = document.createElement('img');
            img.src = current.url;
            img.alt = msg.screenshot_alt;
            var tools = document.createElement('div');
            tools.className = 'mxr-shot-tools';
            var edit = document.createElement('button');
            edit.type = 'button';
            edit.className = 'mxr-btn';
            edit.setAttribute('data-mxr-edit', '');
            edit.textContent = msg.screenshot_edit;
            edit.hidden = true;
            var remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'mxr-btn mxr-secondary';
            remove.textContent = msg.screenshot_remove;
            remove.addEventListener('click', clearShot);
            tools.appendChild(edit);
            tools.appendChild(remove);
            shotBox.appendChild(img);
            shotBox.appendChild(tools);
            shotBox.hidden = false;

            // drawing starts from the picture without marks, so "Undo" works also after reopening
            var image = new Image();
            var source = URL.createObjectURL(blob);
            image.onload = function () {
                URL.revokeObjectURL(source);
                if (shot !== current) { return; }
                current.image = image;
                edit.hidden = false;
                img.classList.add('mxr-editable');
                edit.addEventListener('click', editShot);
                img.addEventListener('click', editShot);
                editShot();
            };
            // a picture the browser cannot read is sent as it is
            image.onerror = function () { URL.revokeObjectURL(source); };
            image.src = source;
        }

        function editShot() {
            var current = shot;
            if (!current || !current.image || encoding || submit.disabled || !dialog.open) { return; }
            closeEditor = window.mxrEditor.open({
                root: root,
                image: current.image,
                shapes: current.shapes,
                msg: msg,
                onDone: function (shapes) {
                    closeEditor = null;
                    applyShapes(current, shapes);
                }
            });
        }

        function applyShapes(current, shapes) {
            var changed = shapes.length !== current.shapes.length
                || shapes.some(function (s, i) { return s !== current.shapes[i]; });
            // a big photo from the gallery is made smaller even without marks
            var fits = current.original.blob.size <= maxFileBytes;
            if (!changed && (shapes.length || fits)) { return; }
            var result = !shapes.length && fits
                ? Promise.resolve(current.original)
                : Promise.resolve().then(function () { return encodeCanvas(window.mxrEditor.render(current.image, shapes)); });

            encoding = result.then(function (file) {
                encoding = null;
                if (shot !== current) { return; }
                current.shapes = shapes;
                current.blob = file.blob;
                current.name = file.name;
                URL.revokeObjectURL(current.url);
                current.url = URL.createObjectURL(file.blob);
                shotBox.querySelector('img').src = current.url;
            }, function () {
                encoding = null;
                show('err', msg.screenshot_failed);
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
                    var smaller = scaled(canvas, canvas.width, canvas.height, 1280);
                    return toBlob(smaller, 'image/jpeg', 0.8).then(function (small) {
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

        // One frame of the video, at most 1920 px wide.
        function renderShot(video) {
            var w = video.videoWidth, h = video.videoHeight;
            if (!w || !h) { return Promise.reject(new Error('empty')); }
            return encodeCanvas(scaled(video, w, h, 1920));
        }

        function takeShot() {
            var stream = null;
            // The open dialog and the floating button would be in the picture instead of the page.
            dialog.close();
            opener.style.visibility = 'hidden';

            function finish() {
                if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
                opener.style.visibility = '';
                if (!dialog.open) { dialog.showModal(); }
            }

            navigator.mediaDevices.getDisplayMedia({ video: true, audio: false }).then(function (s) {
                stream = s;
                var video = document.createElement('video');
                video.muted = true;
                video.setAttribute('playsinline', '');
                video.srcObject = s;
                return video.play().then(function () {
                    return new Promise(function (resolve) { setTimeout(resolve, 300); });
                }).then(function () { return renderShot(video); });
            }).then(function (result) {
                finish();
                setShot(result.blob, result.name);
            }, function (err) {
                finish();
                // Refusing the sharing is not an error.
                if (!(err && (err.name === 'NotAllowedError' || err.name === 'AbortError'))) { show('err', msg.screenshot_failed); }
            });
        }

        // iPhone/iPad (Safari) cannot capture the screen: offer picking a screenshot from the gallery instead.
        var isIos = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        if (isIos) {
            pickBtn.hidden = false;
            pickBtn.addEventListener('click', function () { pickInput.click(); });
            pickInput.addEventListener('change', function () {
                var file = pickInput.files && pickInput.files[0];
                if (file) { setShot(file, shotName + (file.type === 'image/png' ? '.png' : '.jpg')); }
                pickInput.value = '';
            });
        } else if (navigator.mediaDevices && typeof navigator.mediaDevices.getDisplayMedia === 'function') {
            shotBtn.hidden = false;
            shotBtn.addEventListener('click', takeShot);
        }
        form.addEventListener('reset', clearShot);

        function clientErrors(files) {
            var errors = [];
            var total = 0;
            var count = files.length + (shot ? 1 : 0);
            if (shot) {
                total += shot.blob.size;
                if (shot.blob.size > maxFileBytes) { errors.push(msg.file_size.replace(':name', shot.name)); }
            }
            if (count > maxFiles) { errors.push(msg.files_max); }
            Array.prototype.forEach.call(files, function (f) {
                total += f.size;
                if (f.size > maxFileBytes) { errors.push(msg.file_size.replace(':name', f.name)); }
            });
            if (total > maxTotalBytes) { errors.push(msg.files_total); }
            return errors;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (submit.disabled) { return; }
            // "Send" right after "Done": wait for the picture with the marks
            if (encoding) { encoding.then(function () { form.requestSubmit(); }); return; }

            var errors = clientErrors(form.querySelector('input[type=file]').files);
            if (errors.length) { show('err', msg.invalid, errors); return; }
            if (!form.reportValidity()) { return; }

            submit.disabled = true;
            submit.textContent = msg.sending;
            box.hidden = true;

            try {
                form.querySelector('[data-mxr-client-ctx]').value = JSON.stringify(clientContext());
            } catch (e) { /* the report goes without the browser data */ }
            var fd = new FormData(form);
            if (shot) { fd.append('files[]', shot.blob, shot.name); }

            fetch(root.dataset.action, {
                method: 'POST',
                body: fd,
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            }).then(function (response) {
                if (response.status === 419) { show('err', msg.session_expired); return null; }
                return response.json().then(function (data) {
                    var list = [];
                    if (data && data.errors) {
                        Object.keys(data.errors).forEach(function (k) { list = list.concat(data.errors[k]); });
                    }
                    if (data && data.ok) {
                        show('ok', data.message || msg.success);
                        form.reset();
                    } else {
                        show('err', (data && data.message) || msg.unavailable, list);
                    }
                }, function () { show('err', msg.unavailable); });
            }).catch(function () {
                show('err', msg.network);
            }).then(function () {
                submit.disabled = false;
                submit.textContent = msg.send;
            });
        });
    }

    function openFromHash() {
        var m = /^#mixality-request=([0-9a-f]{32})$/.exec(window.location.hash || '');
        if (!m) { return; }
        var root = document.querySelector('[data-mxr-root]');
        if (root && root.__mxrOpenRef) { root.__mxrOpenRef(m[1]); }
    }

    function boot() {
        document.querySelectorAll('[data-mxr-root]').forEach(init);
        openFromHash();
    }

    function outside(e) {
        document.querySelectorAll('[data-mxr-root]').forEach(function (root) {
            if (root.__mxrOutside) { root.__mxrOutside(e); }
        });
    }
    document.addEventListener('click', outside);
    document.addEventListener('keydown', outside);
    window.addEventListener('hashchange', openFromHash);
    document.addEventListener('livewire:navigated', boot);
    window.__mxrBoot = boot;

    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
</script>
@endonce
