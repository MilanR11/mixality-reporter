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
.mxr-st-in_progress,.mxr-st-planned,.mxr-st-testing{background:#dbeafe;color:#1e3a8a}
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
.mxr-item-sub{display:flex;flex-wrap:wrap;align-items:center;gap:.4rem .75rem;padding:0 .75rem .6rem;font-size:12px;color:#4b5563}
.mxr-action-flag{padding:.1rem .5rem;border-radius:999px;background:#fef3c7;color:#78350f;font-weight:600}
.mxr-link-btn{margin-left:auto;padding:.25rem .7rem;border:1px solid #cbd5e1;border-radius:.35rem;background:#fff;color:#1e3a8a;font:600 12px/1.4 system-ui,sans-serif;cursor:pointer}
.mxr-timeline{display:flex;list-style:none;margin:.5rem 0;padding:0;gap:0}
.mxr-tl-step{flex:1 1 0;display:flex;flex-direction:column;align-items:center;gap:.2rem;position:relative;min-width:0;text-align:center;font-size:11px;color:#6b7280}
.mxr-tl-step:not(:first-child)::before{content:"";position:absolute;top:.85rem;right:50%;width:100%;height:2px;background:#e5e7eb;z-index:0}
.mxr-tl-step.mxr-done:not(:first-child)::before,.mxr-tl-step.mxr-current:not(:first-child)::before{background:#2563eb}
.mxr-tl-ico{position:relative;z-index:1;display:flex;align-items:center;justify-content:center;width:1.75rem;height:1.75rem;border-radius:50%;background:#f3f4f6;color:#9ca3af;border:2px solid #e5e7eb}
.mxr-done .mxr-tl-ico{background:#2563eb;color:#fff;border-color:#2563eb}
.mxr-current .mxr-tl-ico{background:#fff;color:#2563eb;border-color:#2563eb;box-shadow:0 0 0 3px #dbeafe}
.mxr-current{color:#111827;font-weight:600}
.mxr-tl-label{overflow-wrap:anywhere}
.mxr-tl-at{font-size:10px;color:#9ca3af}
.mxr-timeline.mxr-small .mxr-tl-label,.mxr-timeline.mxr-small .mxr-tl-at{display:none}
.mxr-timeline.mxr-small .mxr-tl-ico{width:1.2rem;height:1.2rem}
.mxr-timeline.mxr-small .mxr-tl-step:not(:first-child)::before{top:.6rem}
.mxr-cards{display:flex;flex-direction:column;gap:.6rem;margin-top:.75rem}
.mxr-card{border:1px solid #e5e7eb;border-radius:.5rem;padding:.6rem .75rem;background:#fff;font-size:13px}
.mxr-card.mxr-from-mixality{border-left:3px solid #2563eb}
.mxr-card.mxr-open-card{border-color:#f59e0b;background:#fffbeb}
.mxr-card-head{display:flex;gap:.5rem;align-items:baseline;margin-bottom:.25rem;font-size:12px;color:#6b7280}
.mxr-card-head b{color:#111827}
.mxr-card p{margin:.25rem 0;overflow-wrap:anywhere;white-space:pre-wrap}
.mxr-card img{display:block;max-width:100%;max-height:16rem;margin:.4rem 0;border:1px solid #e5e7eb;border-radius:.35rem}
.mxr-card label{display:flex;gap:.4rem;align-items:flex-start;margin:.3rem 0;cursor:pointer}
.mxr-card textarea{box-sizing:border-box;width:100%;min-height:4.5rem;margin:.3rem 0;padding:.4rem;border:1px solid #cbd5e1;border-radius:.35rem;font:inherit}
.mxr-card-actions{display:flex;flex-wrap:wrap;gap:.5rem;margin-top:.4rem}
.mxr-card-msg{margin:.3rem 0 0;font-size:12px;color:#7f1d1d}
.mxr-back{margin:0 0 .5rem}
.mxr-archive,.mxr-original{margin-top:.75rem;border:1px solid #e5e7eb;border-radius:.5rem;padding:.4rem .6rem;background:#f9fafb}
.mxr-archive>summary,.mxr-original>summary{cursor:pointer;font-weight:600;font-size:13px;color:#374151}
.mxr-archive .mxr-list{margin-top:.5rem}
.mxr-card img{cursor:zoom-in}
.mxr-zoom{position:fixed;inset:0;z-index:10;display:flex;align-items:center;justify-content:center;box-sizing:border-box;padding:1rem;background:rgba(0,0,0,.85);cursor:zoom-out}
.mxr-zoom img{display:block;max-width:100%;max-height:100%;margin:0;border:0;border-radius:.25rem;background:#fff;cursor:zoom-out}
</style>
<script>
window.mxrReports = window.mxrReports || (function () {
    var PLACEHOLDER = '00000000000000000000000000000000';
    var SVG = 'http://www.w3.org/2000/svg';
    // Fixed set of step icons (the app only names them); unknown name = a dot.
    var ICONS = {
        received: ['M4 12l5 5L20 6'],
        waiting: ['M12 7v5l3 2', 'M12 3a9 9 0 1 0 0 18a9 9 0 0 0 0-18z'],
        work: ['M14 6l4 4', 'M4 20l4-1 10-10-3-3L5 16z'],
        test: ['M9 3h6', 'M10 3v6L5 19a1 1 0 0 0 1 2h12a1 1 0 0 0 1-2l-5-10V3'],
        done: ['M4 12l5 5L20 6'],
        rejected: ['M6 6l12 12', 'M18 6L6 18'],
        question: ['M9 9a3 3 0 1 1 4 2.8c-.6.3-1 .9-1 1.6V14', 'M12 18h.01']
    };

    function el(tag, cls, text) {
        var node = document.createElement(tag);
        if (cls) { node.className = cls; }
        // Texts of the app are always put in as text, never as HTML.
        if (text != null && text !== '') { node.textContent = String(text); }
        return node;
    }

    function icon(name) {
        var svg = document.createElementNS(SVG, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('width', '14');
        svg.setAttribute('height', '14');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2.5');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('stroke-linejoin', 'round');
        svg.setAttribute('aria-hidden', 'true');
        (ICONS[name] || ['M12 12h.01']).forEach(function (d) {
            var path = document.createElementNS(SVG, 'path');
            path.setAttribute('d', d);
            svg.appendChild(path);
        });
        return svg;
    }

    function withRef(url, ref, id) {
        var out = String(url || '').replace(PLACEHOLDER, ref);
        return id == null ? out : out.replace('__ID__', encodeURIComponent(id));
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

    // Steps with icons; small = only icons (in the list).
    function renderTimeline(container, timeline, small) {
        var ol = el('ol', 'mxr-timeline' + (small ? ' mxr-small' : ''));
        (timeline || []).forEach(function (step) {
            var li = el('li', 'mxr-tl-step' + (step.done ? ' mxr-done' : '') + (step.current ? ' mxr-current' : ''));
            if (step.current) { li.setAttribute('aria-current', 'step'); }
            li.title = step.label + (step.at ? ' · ' + step.at : '');
            var ico = el('span', 'mxr-tl-ico');
            ico.appendChild(icon(step.icon));
            li.appendChild(ico);
            li.appendChild(el('span', 'mxr-tl-label', step.label));
            li.appendChild(el('span', 'mxr-tl-at', step.at));
            ol.appendChild(li);
        });
        container.appendChild(ol);
        return ol;
    }

    function currentLabel(r) {
        var current = (r.timeline || []).filter(function (s) { return s.current; })[0];
        return current ? current.label : r.status_label;
    }

    // Package 0.3 rows (old app without steps): expandable history and replies.
    function oldItem(r, msg) {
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

    // Package 0.4 rows: step, small timeline, who sent it, "waits for you", button to the detail.
    function item(r, msg, ctx, container) {
        if (!r.step || !ctx || !ctx.detailUrl || !r.ref) { return oldItem(r, msg); }

        var box = el('div', 'mxr-item');
        var head = el('div', 'mxr-item-head');
        if (r.is_new) {
            var dot = el('span', 'mxr-dot');
            dot.title = msg.new;
            dot.setAttribute('role', 'img');
            dot.setAttribute('aria-label', msg.new);
            head.appendChild(dot);
        }
        head.appendChild(el('span', 'mxr-item-title', r.title));
        head.appendChild(el('span', 'mxr-item-status mxr-st-' + String(r.step).replace(/[^a-z_]/g, ''), currentLabel(r)));
        head.appendChild(el('span', 'mxr-item-date', r.created));
        box.appendChild(head);

        var sub = el('div', 'mxr-item-sub');
        renderTimeline(sub, r.timeline, true);
        if (r.reporter_name) { sub.appendChild(el('span', '', msg.from + ': ' + r.reporter_name)); }
        if (r.needs_action) { sub.appendChild(el('span', 'mxr-action-flag', msg.needs_action)); }
        var open = el('button', 'mxr-link-btn', msg.open_detail);
        open.type = 'button';
        open.addEventListener('click', function () { openDetail(container, r.ref, ctx); });
        sub.appendChild(open);
        box.appendChild(sub);

        return box;
    }

    // data = answer of load() or null; msg = texts; ctx = URLs and helpers of the button (package 0.4)
    function render(container, data, msg, ctx) {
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

        // finished requests older than a week (app marks them) go to a collapsed archive at the end
        var active = data.requests.filter(function (r) { return !r.archived; });
        var archived = data.requests.filter(function (r) { return r.archived; });
        function listOf(rows) {
            var ul = el('ul', 'mxr-list');
            rows.forEach(function (r) {
                var li = el('li');
                li.appendChild(item(r, msg, ctx, container));
                ul.appendChild(li);
            });
            return ul;
        }
        if (active.length) { container.appendChild(listOf(active)); }
        if (archived.length) {
            var box = el('details', 'mxr-archive');
            box.appendChild(el('summary', '', String(msg.archive || '').replace(':count', archived.length)));
            box.appendChild(listOf(archived));
            container.appendChild(box);
        }
    }

    function openDetail(container, ref, ctx) {
        container.textContent = ctx.msg.loading;
        load(withRef(ctx.detailUrl, ref)).then(function (data) { renderDetail(container, data, ref, ctx); });
    }

    function renderDetail(container, data, ref, ctx) {
        var msg = ctx.msg;
        container.textContent = '';
        var back = el('button', 'mxr-link-btn mxr-back', msg.back);
        back.type = 'button';
        back.addEventListener('click', function () { if (ctx.back) { ctx.back(); } });
        container.appendChild(back);

        if (!data || !data.ok || !data.request) {
            container.appendChild(el('p', 'mxr-note mxr-bad', (data && data.message) || msg.thread_unavailable));
            return;
        }
        var r = data.request;
        container.appendChild(el('h3', 'mxr-h', r.title));
        if (r.reporter_name) { container.appendChild(el('p', 'mxr-meta', msg.from + ': ' + r.reporter_name)); }
        renderTimeline(container, r.timeline, false);
        if (r.rejection_reason) { container.appendChild(el('p', 'mxr-note', r.rejection_reason)); }
        var cards = el('div', 'mxr-cards');
        renderCards(cards, r.cards || [], ref, ctx, container);
        container.appendChild(cards);
    }

    // Sends one action; on success the whole detail is drawn again from the answer, on failure the text stays.
    function send(ctx, ref, fd, button, note, container) {
        button.disabled = true;
        note.textContent = '';
        fetch(withRef(ctx.actionUrl, ref), {
            method: 'POST',
            body: fd,
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': ctx.csrf },
            credentials: 'same-origin'
        }).then(function (response) {
            if (response.status === 419) { return { ok: false, message: ctx.msg.session_expired }; }
            return response.json().then(function (d) { return d; }, function () { return null; });
        }).catch(function () { return null; }).then(function (data) {
            button.disabled = false;
            if (data && data.ok && data.request) {
                renderDetail(container, { ok: true, request: data.request }, ref, ctx);
            } else {
                note.textContent = (data && data.message) || ctx.msg.thread_failed;
            }
        });
    }

    function images(box, card, ref, ctx) {
        (card.images || []).forEach(function (image) {
            var img = document.createElement('img');
            img.loading = 'lazy';
            img.alt = image.name || '';
            img.src = withRef(ctx.imageUrl, ref, image.id);
            img.tabIndex = 0;
            img.addEventListener('click', function () { zoom(img); });
            img.addEventListener('keydown', function (e) { if (e.key === 'Enter') { zoom(img); } });
            box.appendChild(img);
        });
    }

    // Picture over the whole window; a click anywhere or Esc closes only the picture, not the reporter.
    function zoom(source) {
        var host = source.closest('dialog') || document.body;
        var layer = el('div', 'mxr-zoom');
        layer.setAttribute('role', 'dialog');
        layer.setAttribute('aria-label', source.alt || '');
        var big = document.createElement('img');
        big.src = source.src;
        big.alt = source.alt || '';
        layer.appendChild(big);
        function close() {
            layer.remove();
            host.removeEventListener('cancel', onCancel);
            document.removeEventListener('keydown', onKey);
            source.focus();
        }
        function onCancel(e) { e.preventDefault(); close(); }
        // outside a dialog (page "My reports") there is no cancel event
        function onKey(e) { if (e.key === 'Escape' && host === document.body) { close(); } }
        document.addEventListener('keydown', onKey);
        layer.addEventListener('click', function (e) { e.stopPropagation(); close(); });
        host.addEventListener('cancel', onCancel);
        host.appendChild(layer);
    }

    function cardBox(card, msg, open) {
        var box = el('div', 'mxr-card' + (card.author === 'mixality' ? ' mxr-from-mixality' : '') + (open ? ' mxr-open-card' : ''));
        var head = el('div', 'mxr-card-head');
        head.appendChild(el('b', '', card.author === 'mixality' ? msg.mixality : card.author));
        head.appendChild(el('span', '', card.at));
        box.appendChild(head);
        return box;
    }

    function button(text, primary) {
        var b = el('button', 'mxr-btn' + (primary ? '' : ' mxr-secondary'), text);
        b.type = 'button';
        return b;
    }

    function renderCards(list, cards, ref, ctx, container) {
        var msg = ctx.msg;
        // the original report (text and photos of the customer) is collapsed on top; the rest follows in time order
        var original = cards.filter(function (c) { return c.section === 'original'; });
        if (original.length) {
            var orig = el('details', 'mxr-original');
            orig.appendChild(el('summary', '', msg.original));
            var origList = el('div', 'mxr-cards');
            orig.appendChild(origList);
            list.appendChild(orig);
            draw(origList, original);
        }
        draw(list, cards.filter(function (c) { return c.section !== 'original'; }));

        function draw(list, cards) {
        cards.forEach(function (card) {
            var open = card.state === 'open';
            var box;
            var note = el('p', 'mxr-card-msg');
            note.setAttribute('role', 'status');

            if (card.type === 'message') {
                box = cardBox(card, msg, false);
                if (card.text) { box.appendChild(el('p', '', card.text)); }
                images(box, card, ref, ctx);
            } else if (card.type === 'question') {
                box = cardBox(card, msg, open);
                box.appendChild(el('p', '', card.text));
                images(box, card, ref, ctx);
                if (!open) {
                    if (card.answer) { box.appendChild(el('p', 'mxr-meta', card.answer + (card.answered_by ? ' – ' + msg.answered_by + ': ' + card.answered_by : ''))); }
                } else {
                    var name = 'mxr-q-' + card.id;
                    var other = null;
                    (card.options || []).concat(card.allow_other ? [{ id: '__other', label: msg.other }] : []).forEach(function (option) {
                        var label = el('label');
                        var radio = document.createElement('input');
                        radio.type = 'radio';
                        radio.name = name;
                        radio.value = option.id;
                        label.appendChild(radio);
                        label.appendChild(el('span', '', option.label));
                        box.appendChild(label);
                    });
                    if (card.allow_other) {
                        other = el('textarea');
                        other.placeholder = msg.other_placeholder;
                        other.maxLength = 10000;
                        other.addEventListener('input', function () {
                            var r = box.querySelector('input[value="__other"]');
                            if (r && other.value.trim() !== '') { r.checked = true; }
                        });
                        box.appendChild(other);
                    }
                    var answer = button(msg.answer_send, true);
                    answer.addEventListener('click', function () {
                        var checked = box.querySelector('input[name="' + name + '"]:checked');
                        if (!checked) { note.textContent = msg.invalid; return; }
                        var fd = new FormData();
                        fd.append('type', 'answer');
                        fd.append('card_id', card.id);
                        if (checked.value === '__other') {
                            if (!other || other.value.trim() === '') { note.textContent = msg.invalid; return; }
                            fd.append('other_text', other.value);
                        } else {
                            fd.append('option', checked.value);
                        }
                        send(ctx, ref, fd, answer, note, container);
                    });
                    var actions = el('div', 'mxr-card-actions');
                    actions.appendChild(answer);
                    box.appendChild(actions);
                }
            } else if (card.type === 'offer') {
                box = cardBox(card, msg, open);
                box.appendChild(el('p', '', card.text));
                if (card.price) { box.appendChild(el('p', 'mxr-meta', msg.price + ': ' + card.price + ' €')); }
                if (card.hours) { box.appendChild(el('p', 'mxr-meta', msg.hours + ': ' + card.hours)); }
                if (open) {
                    var row = el('div', 'mxr-card-actions');
                    [['approve_offer', msg.approve, true], ['reject_offer', msg.reject, false]].forEach(function (a) {
                        var b = button(a[1], a[2]);
                        b.addEventListener('click', function () {
                            var fd = new FormData();
                            fd.append('type', a[0]);
                            fd.append('card_id', card.id);
                            send(ctx, ref, fd, b, note, container);
                        });
                        row.appendChild(b);
                    });
                    box.appendChild(row);
                } else if (card.fallback_text) {
                    box.appendChild(el('p', 'mxr-meta', card.fallback_text));
                }
            } else if (card.type === 'reply_box') {
                box = el('div', 'mxr-card');
                var text = el('textarea');
                text.placeholder = msg.reply_placeholder;
                text.maxLength = 10000;
                var file = document.createElement('input');
                file.type = 'file';
                file.accept = '.png,.jpg,.jpeg,.webp';
                file.multiple = true;
                var fileLabel = el('label', '', msg.attach);
                fileLabel.appendChild(file);
                var sendBtn = button(msg.reply_send, true);
                sendBtn.addEventListener('click', function () {
                    var files = Array.prototype.slice.call(file.files || []);
                    if (text.value.trim() === '' && !files.length) { note.textContent = msg.invalid; return; }
                    if (files.length > ctx.maxFiles || files.some(function (f) { return f.size > ctx.maxFileBytes; })) {
                        note.textContent = msg.invalid;
                        return;
                    }
                    var fd = new FormData();
                    fd.append('type', 'message');
                    fd.append('text', text.value);
                    files.forEach(function (f) { fd.append('files[]', f, f.name); });
                    send(ctx, ref, fd, sendBtn, note, container);
                });
                box.appendChild(text);
                box.appendChild(fileLabel);
                var act = el('div', 'mxr-card-actions');
                act.appendChild(sendBtn);
                box.appendChild(act);
            } else {
                // Unknown type (newer app): its text only.
                box = cardBox(card, msg, false);
                box.appendChild(el('p', '', card.fallback_text));
            }

            box.appendChild(note);
            list.appendChild(box);
        });
        }
    }

    return {
        load: load, markSeen: markSeen, render: render, openDetail: openDetail,
        renderTimeline: renderTimeline, renderCards: renderCards
    };
})();
</script>
@endonce
