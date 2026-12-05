@once
<style>
.mxr-open{position:fixed;right:1rem;bottom:1rem;z-index:2147483000;padding:.6rem 1rem;border:0;border-radius:999px;background:#1f2937;color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer;box-shadow:0 2px 8px rgba(0,0,0,.3)}
.mxr-open:hover{background:#111827}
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
</style>
@endonce

<div data-mxr-root
     data-action="{{ $action }}"
     data-max-files="{{ $maxFiles }}"
     data-max-file-bytes="{{ $maxFileBytes }}"
     data-max-total-bytes="{{ $maxTotalBytes }}"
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
     ], JSON_UNESCAPED_UNICODE) }}">
    <button type="button" class="mxr-open" data-mxr-open>{{ $t('button') }}</button>

    <dialog class="mxr-dialog" data-mxr-dialog>
        <form class="mxr-form" method="dialog" data-mxr-form enctype="multipart/form-data" novalidate>
            @csrf
            <input type="hidden" name="page_url" value="{{ url()->full() }}" data-mxr-page-url>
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

            <p class="mxr-msg" role="status" data-mxr-message hidden></p>

            @if ($myReportsUrl)
                <a class="mxr-link" href="{{ $myReportsUrl }}">{{ $t('my_reports_link') }}</a>
            @endif

            <div class="mxr-actions">
                <button type="button" class="mxr-btn mxr-secondary" data-mxr-close>{{ $t('close') }}</button>
                <button type="submit" class="mxr-btn" data-mxr-submit>{{ $t('send') }}</button>
            </div>
        </form>
    </dialog>
</div>

@once
<script>
(function () {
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

        root.querySelector('[data-mxr-open]').addEventListener('click', function () {
            // The page link is filled in from the current page every time the window opens.
            form.querySelector('[data-mxr-page-url]').value = window.location.href;
            box.hidden = true;
            dialog.showModal();
        });
        root.querySelector('[data-mxr-close]').addEventListener('click', function () { dialog.close(); });

        function clientErrors(files) {
            var errors = [];
            var total = 0;
            if (files.length > maxFiles) { errors.push(msg.files_max); }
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

            var errors = clientErrors(form.querySelector('input[type=file]').files);
            if (errors.length) { show('err', msg.invalid, errors); return; }
            if (!form.reportValidity()) { return; }

            submit.disabled = true;
            submit.textContent = msg.sending;
            box.hidden = true;

            fetch(root.dataset.action, {
                method: 'POST',
                body: new FormData(form),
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

    function boot() { document.querySelectorAll('[data-mxr-root]').forEach(init); }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
</script>
@endonce
