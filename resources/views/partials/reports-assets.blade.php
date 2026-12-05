@once
<style>
.mxr-note{margin:0 0 .75rem;padding:.5rem .75rem;border-radius:.4rem;background:#fef3c7;color:#78350f;font-size:13px}
.mxr-note.mxr-bad{background:#fee2e2;color:#7f1d1d}
.mxr-list{list-style:none;margin:0;padding:0;display:flex;flex-direction:column;gap:.5rem}
.mxr-item{border:1px solid #e5e7eb;border-radius:.5rem;background:#fff;color:#111827}
.mxr-item-head{display:flex;flex-wrap:wrap;align-items:center;gap:.25rem .6rem;box-sizing:border-box;min-height:2.75rem;padding:.55rem .75rem}
summary.mxr-item-head{cursor:pointer}
.mxr-item-title{flex:1 1 11rem;min-width:0;font-weight:600;overflow-wrap:anywhere}
.mxr-item-status{padding:.1rem .55rem;border-radius:999px;background:#e5e7eb;color:#1f2937;font-size:12px;font-weight:600;white-space:nowrap}
.mxr-st-in_progress,.mxr-st-planned{background:#dbeafe;color:#1e3a8a}
.mxr-st-delivered{background:#dcfce7;color:#14532d}
.mxr-st-rejected{background:#fee2e2;color:#7f1d1d}
.mxr-st-awaiting_customer{background:#fef3c7;color:#78350f}
.mxr-item-date{color:#6b7280;font-size:12px;white-space:nowrap}
.mxr-dot{flex:none;width:.65rem;height:.65rem;border-radius:50%;background:#dc2626}
.mxr-item-body{padding:.25rem .75rem .75rem;border-top:1px solid #f3f4f6;font-size:13px}
.mxr-item-body h4{margin:.75rem 0 .25rem;font-size:13px}
.mxr-item-body p{margin:.25rem 0;overflow-wrap:anywhere;white-space:pre-wrap}
.mxr-item-body ol{margin:0;padding-left:1.2rem}
.mxr-item-body li{margin:.15rem 0}
.mxr-meta{color:#6b7280}
.mxr-reply{margin:.35rem 0;padding:.4rem .6rem;border-left:3px solid #9ca3af;background:#f9fafb}
.mxr-reply small{color:#6b7280}
</style>
<script>
window.mxrReports = window.mxrReports || (function () {
    function el(tag, cls, text) {
        var node = document.createElement(tag);
        if (cls) { node.className = cls; }
        // Texts of the app are always put in as text, never as HTML.
        if (text != null && text !== '') { node.textContent = String(text); }
        return node;
    }

    // Resolves with the parsed JSON (also for error statuses that carry JSON) or null when the call failed.
    function load(url) {
        return fetch(url, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().then(function (data) { return data; }, function () { return null; });
        }).catch(function () { return null; });
    }

    function markSeen(url, csrf) {
        return fetch(url, {
            method: 'POST',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf },
            credentials: 'same-origin'
        }).catch(function () { return null; });
    }

    function section(body, title) {
        body.appendChild(el('h4', '', title));
    }

    function item(r, msg) {
        var hasMore = (r.history && r.history.length) || (r.replies && r.replies.length) || r.rejection_reason;
        var box = el(hasMore ? 'details' : 'div', 'mxr-item');
        var head = el(hasMore ? 'summary' : 'div', 'mxr-item-head');

        if (r.is_new) {
            var dot = el('span', 'mxr-dot');
            dot.title = msg.new;
            dot.setAttribute('role', 'img');
            dot.setAttribute('aria-label', msg.new);
            head.appendChild(dot);
        }
        head.appendChild(el('span', 'mxr-item-title', r.title));
        head.appendChild(el('span', 'mxr-item-status mxr-st-' + String(r.status || '').replace(/[^a-z_]/g, ''), r.status_label));
        head.appendChild(el('span', 'mxr-item-date', r.created));
        box.appendChild(head);

        if (hasMore) {
            var body = el('div', 'mxr-item-body');
            if (r.ref) { body.appendChild(el('p', 'mxr-meta', msg.number + ': ' + r.ref)); }
            if (r.history && r.history.length) {
                section(body, msg.history);
                var ol = el('ol');
                r.history.forEach(function (h) {
                    ol.appendChild(el('li', '', (h.at ? h.at + ' – ' : '') + h.status_label));
                });
                body.appendChild(ol);
            }
            if (r.replies && r.replies.length) {
                section(body, msg.replies);
                r.replies.forEach(function (reply) {
                    var wrap = el('div', 'mxr-reply');
                    wrap.appendChild(el('small', '', reply.at));
                    wrap.appendChild(el('p', '', reply.text));
                    body.appendChild(wrap);
                });
            }
            if (r.rejection_reason) {
                section(body, msg.rejection);
                body.appendChild(el('p', '', r.rejection_reason));
            }
            box.appendChild(body);
        }

        return box;
    }

    // data = answer of load() or null; msg = texts (new, number, history, replies, rejection, empty, unavailable)
    function render(container, data, msg) {
        container.textContent = '';

        if (!data || !data.ok) {
            container.appendChild(el('p', 'mxr-note mxr-bad', (data && data.message) || msg.unavailable));
            return;
        }
        if (data.stale && data.message) { container.appendChild(el('p', 'mxr-note', data.message)); }
        if (!data.requests || !data.requests.length) {
            container.appendChild(el('p', '', msg.empty));
            return;
        }

        var list = el('ul', 'mxr-list');
        data.requests.forEach(function (r) {
            var li = el('li');
            li.appendChild(item(r, msg));
            list.appendChild(li);
        });
        container.appendChild(list);
    }

    return { load: load, markSeen: markSeen, render: render };
})();
</script>
@endonce
