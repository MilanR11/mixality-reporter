@once
<style>
.mxr-ed{box-sizing:border-box;width:100vw;width:100dvw;max-width:none;height:100vh;height:100dvh;max-height:none;margin:0;padding:0;border:0;background:#111827;color:#fff;font:14px/1.3 system-ui,sans-serif}
.mxr-ed[open]{display:flex;flex-direction:column}
.mxr-ed::backdrop{background:#111827}
.mxr-ed-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:.4rem;padding:.5rem}
.mxr-ed-group{display:flex;flex-wrap:wrap;justify-content:center;gap:.3rem}
.mxr-ed-btn{box-sizing:border-box;min-width:2.75rem;min-height:2.75rem;margin:0;padding:.4rem .7rem;border:1px solid #4b5563;border-radius:.4rem;background:#1f2937;color:#fff;font:600 14px/1.2 system-ui,sans-serif;cursor:pointer}
.mxr-ed-btn[aria-pressed=true]{border-color:#fff;background:#fff;color:#111827}
.mxr-ed-btn[disabled]{opacity:.45;cursor:default}
.mxr-ed-btn.mxr-ed-done{border-color:#16a34a;background:#16a34a}
.mxr-ed-color{width:2.75rem;padding:0;border-width:3px}
.mxr-ed-color[aria-pressed=true]{border-color:#fff;box-shadow:0 0 0 2px #2563eb}
.mxr-ed-stage{position:relative;flex:1;min-height:0;display:flex;align-items:center;justify-content:center;margin:0 .5rem .5rem;overflow:hidden}
.mxr-ed-canvas{display:block;max-width:100%;max-height:100%;background:#fff;cursor:crosshair;touch-action:none;user-select:none;-webkit-user-select:none}
.mxr-ed-btn svg{display:block;width:22px;height:22px;margin:auto;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
.mxr-ed{font:14px/1.3 system-ui,sans-serif}
.mxr-ed .mxr-ed-btn{border-radius:13px}
.mxr-ed .mxr-ed-btn[aria-pressed=true]:not(.mxr-ed-color){background:#2563ff;border-color:#2563ff;color:#fff}
.mxr-ed .mxr-ed-btn.mxr-ed-done{border-color:#2563ff;background:#2563ff}
.mxr-ed .mxr-ed-color{border-radius:50%;width:2.4rem;min-width:2.4rem;min-height:2.4rem;margin:.18rem}
.mxr-ed-in .mxr-ed-bar{justify-content:flex-start;gap:8px;padding:0 0 11px}
.mxr-win .mxr-ed-in .mxr-ed-btn{width:44px;height:44px;min-width:0;display:grid;place-items:center;border:1px solid var(--ln);border-radius:13px;background:var(--s);color:var(--k)}
.mxr-win .mxr-ed-in .mxr-ed-btn[aria-pressed=true]{background:#2563ff;color:#fff;border-color:#2563ff}
.mxr-win .mxr-ed-in .mxr-ed-color{width:28px;height:28px;min-height:0;border-radius:50%;border:0;margin:8px 5px}
.mxr-win .mxr-ed-in .mxr-ed-color[aria-pressed=true]{box-shadow:0 0 0 3px var(--bg),0 0 0 5px #2563ff}
.mxr-ed-in .mxr-ed-stage{margin:0;border-radius:16px;border:1px solid var(--ln);background:#fff}
.mxr-ed-in .mxr-ed-canvas{max-height:470px}
.mxr-ed-text{position:absolute;z-index:1;box-sizing:content-box;margin:0;padding:0;border:0;outline:2px dashed #2563eb;background:rgba(255,255,255,.85);overflow:hidden;resize:none;white-space:pre-wrap;overflow-wrap:anywhere;font-family:system-ui,sans-serif;font-weight:700;line-height:1.25}
</style>
<script>
(function () {
    if (window.mxrEditor) { return; }

    var TOOLS = ['pen', 'arrow', 'ellipse', 'rect', 'text'];
    var COLORS = { red: '#dc2626', yellow: '#facc15', blue: '#2563eb', black: '#111827' };
    var LINE = 1.25;

    var PATHS = {
        pen: 'M4 20l1-5L16 4l4 4L9 19z', arrow: 'M5 19L19 5M19 5h-9M19 5v9', ellipse: 'M12 19c5 0 9-3 9-7s-4-7-9-7-9 3-9 7 4 7 9 7z',
        rect: 'M4 5h16v14H4z', text: 'M5 5h14M12 5v14', undo: 'M9 14L4 9l5-5M4 9h10a6 6 0 0 1 0 12h-3'
    };
    function symbol(button, name, label) {
        var ns = 'http://www.w3.org/2000/svg';
        var svg = document.createElementNS(ns, 'svg');
        var path = document.createElementNS(ns, 'path');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('aria-hidden', 'true');
        path.setAttribute('d', PATHS[name]);
        svg.appendChild(path);
        button.appendChild(svg);
        button.setAttribute('aria-label', label);
        button.title = label;
    }

    function font(size) { return '700 ' + size + 'px system-ui, sans-serif'; }

    function drawShape(ctx, s) {
        ctx.save();
        ctx.strokeStyle = s.color;
        ctx.fillStyle = s.color;
        ctx.lineWidth = s.width;
        ctx.lineCap = 'round';
        ctx.lineJoin = 'round';
        var a = s.points[0];
        var b = s.points[s.points.length - 1];
        if (s.tool === 'pen') {
            ctx.beginPath();
            ctx.moveTo(a.x, a.y);
            s.points.forEach(function (p) { ctx.lineTo(p.x, p.y); });
            ctx.stroke();
        } else if (s.tool === 'rect') {
            ctx.strokeRect(Math.min(a.x, b.x), Math.min(a.y, b.y), Math.abs(b.x - a.x), Math.abs(b.y - a.y));
        } else if (s.tool === 'ellipse') {
            ctx.beginPath();
            ctx.ellipse((a.x + b.x) / 2, (a.y + b.y) / 2, Math.abs(b.x - a.x) / 2, Math.abs(b.y - a.y) / 2, 0, 0, Math.PI * 2);
            ctx.stroke();
        } else if (s.tool === 'arrow') {
            var angle = Math.atan2(b.y - a.y, b.x - a.x);
            var head = Math.min(s.width * 5, Math.hypot(b.x - a.x, b.y - a.y));
            ctx.beginPath();
            ctx.moveTo(a.x, a.y);
            // the line ends inside the head, so its round cap does not blunt the tip
            ctx.lineTo(b.x - Math.cos(angle) * head * 0.6, b.y - Math.sin(angle) * head * 0.6);
            ctx.stroke();
            ctx.beginPath();
            ctx.moveTo(b.x, b.y);
            ctx.lineTo(b.x - head * Math.cos(angle - 0.45), b.y - head * Math.sin(angle - 0.45));
            ctx.lineTo(b.x - head * Math.cos(angle + 0.45), b.y - head * Math.sin(angle + 0.45));
            ctx.closePath();
            ctx.fill();
        } else if (s.tool === 'text') {
            ctx.font = font(s.size);
            ctx.textBaseline = 'middle';
            // outline keeps the text readable on any background
            ctx.strokeStyle = s.color === COLORS.yellow ? '#111827' : '#fff';
            ctx.lineWidth = Math.max(2, s.size / 6);
            s.text.split('\n').forEach(function (line, i) {
                var y = a.y + s.size * LINE * (i + 0.5);
                ctx.strokeText(line, a.x, y);
                ctx.fillText(line, a.x, y);
            });
        }
        ctx.restore();
    }

    // the same breaking as in the text box: at spaces, a word longer than the line anywhere
    function wrap(ctx, text, width) {
        var lines = [];
        text.split('\n').forEach(function (paragraph) {
            var line = '';
            paragraph.split(/(\s+)/).forEach(function (word) {
                if (ctx.measureText(line + word).width <= width) { line += word; return; }
                if (line.trim()) { lines.push(line.replace(/\s+$/, '')); }
                line = '';
                if (!word.trim()) { return; }
                Array.from(word).forEach(function (ch) {
                    if (line && ctx.measureText(line + ch).width > width) { lines.push(line); line = ''; }
                    line += ch;
                });
            });
            lines.push(line.replace(/\s+$/, ''));
        });
        return lines;
    }

    function paint(canvas, image, shapes) {
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#fff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
        shapes.forEach(function (s) { drawShape(ctx, s); });
    }

    function sizeFor(image) {
        var w = image.naturalWidth || image.width;
        var h = image.naturalHeight || image.height;
        var scale = Math.min(1, 2560 / Math.max(w, h));
        return { width: Math.max(1, Math.round(w * scale)), height: Math.max(1, Math.round(h * scale)) };
    }

    /** The picture with all marks, in the editor's own resolution. */
    function render(image, shapes) {
        var canvas = document.createElement('canvas');
        var size = sizeFor(image);
        canvas.width = size.width;
        canvas.height = size.height;
        paint(canvas, image, shapes);
        return canvas;
    }

    /**
     * options: { root, image, shapes, msg, onDone(shapes) }. "Cancel" throws away what was drawn
     * since opening. With { host, onChange(shapes) } it stands inside the form and has no buttons to confirm.
     * Returns { close, finish }.
     */
    function open(options) {
        var msg = options.msg;
        var shapes = options.shapes.slice();
        var tool = 'pen';
        var color = COLORS.red;
        var drawing = null;
        var pointer = null;
        var typing = null; // { area, shape }
        var typingWidth = 0; // width of the text box in canvas pixels

        function el(tag, className, label) {
            var node = document.createElement(tag);
            node.className = className;
            if (label) { node.textContent = label; }
            return node;
        }
        function button(className, label, onClick) {
            var b = el('button', 'mxr-ed-btn' + (className ? ' ' + className : ''), label);
            b.type = 'button';
            // keep the focus in the text box until the click is handled
            b.addEventListener('pointerdown', function (e) { e.preventDefault(); });
            b.addEventListener('click', onClick);
            return b;
        }

        // host = the editor stands inside the form (computer); without it, it covers the whole screen
        var inline = !!options.host;
        var dialog = el(inline ? 'div' : 'dialog', inline ? 'mxr-ed-in' : 'mxr-ed');
        dialog.setAttribute('aria-label', msg.editor_title);
        var bar = el('div', 'mxr-ed-bar');
        var tools = el('div', 'mxr-ed-group');
        var colors = el('div', 'mxr-ed-group');
        var actions = el('div', 'mxr-ed-group');
        var stage = el('div', 'mxr-ed-stage');
        var canvas = el('canvas', 'mxr-ed-canvas');
        var size = sizeFor(options.image);
        canvas.width = size.width;
        canvas.height = size.height;

        TOOLS.forEach(function (name) {
            var b = button('', '', function () {
                commitText();
                tool = name;
                press(tools, b);
            });
            symbol(b, name, msg['tool_' + name]);
            b.setAttribute('data-mxr-tool', name);
            tools.appendChild(b);
        });
        Object.keys(COLORS).forEach(function (name) {
            var b = button('mxr-ed-color', '', function () {
                color = COLORS[name];
                press(colors, b);
                if (typing) {
                    typing.shape.color = color;
                    typing.area.style.color = color;
                }
            });
            b.style.setProperty('background', COLORS[name], 'important');
            b.setAttribute('aria-label', msg['color_' + name]);
            b.title = msg['color_' + name];
            b.setAttribute('data-mxr-color', name);
            colors.appendChild(b);
        });
        var undoBtn = button('', '', undo);
        symbol(undoBtn, 'undo', msg.undo);
        undoBtn.setAttribute('data-mxr-undo', '');
        var cancelBtn = button('', msg.cancel, cancel);
        cancelBtn.setAttribute('data-mxr-cancel', '');
        var doneBtn = button('mxr-ed-done', msg.done, done);
        doneBtn.setAttribute('data-mxr-done', '');
        actions.appendChild(undoBtn);
        if (!inline) {
            actions.appendChild(cancelBtn);
            actions.appendChild(doneBtn);
        }

        bar.appendChild(tools);
        bar.appendChild(colors);
        bar.appendChild(actions);
        stage.appendChild(canvas);
        dialog.appendChild(bar);
        dialog.appendChild(stage);
        // next to the report dialog, not inside it: a click inside must not count as "outside" of that one
        (options.host || options.root).appendChild(dialog);

        function press(group, active) {
            Array.prototype.forEach.call(group.children, function (b) {
                b.setAttribute('aria-pressed', b === active ? 'true' : 'false');
            });
        }

        function redraw() {
            paint(canvas, options.image, drawing ? shapes.concat([drawing]) : shapes);
            undoBtn.disabled = shapes.length === 0;
        }
        function changed() { if (options.onChange) { options.onChange(shapes.slice()); } }

        // canvas pixels per one screen pixel
        function ratio() {
            var rect = canvas.getBoundingClientRect();
            return rect.width ? canvas.width / rect.width : 1;
        }
        function point(e) {
            var rect = canvas.getBoundingClientRect();
            var r = ratio();
            return {
                x: Math.max(0, Math.min(canvas.width, (e.clientX - rect.left) * r)),
                y: Math.max(0, Math.min(canvas.height, (e.clientY - rect.top) * r))
            };
        }

        function commitText() {
            if (!typing) { return; }
            var shape = typing.shape;
            var area = typing.area;
            typing = null;
            var value = area.value.replace(/\s+$/, '');
            area.remove();
            if (value) {
                var ctx = canvas.getContext('2d');
                ctx.font = font(shape.size);
                var lines = wrap(ctx, value, typingWidth);
                shape.text = lines.join('\n');
                // text written near the bottom moves up, so that no line is cut off
                var p = shape.points[0];
                p.y = Math.max(0, Math.min(p.y, canvas.height - lines.length * shape.size * LINE));
                shapes.push(shape);
                changed();
            }
            redraw();
        }

        function dropText() {
            if (!typing) { return; }
            var area = typing.area;
            typing = null;
            area.remove();
        }

        function startText(e) {
            var r = ratio();
            var css = 20;
            var p = point(e);
            var size = Math.round(Math.max(18, Math.min(96, css * r)));
            var shown = Math.max(16, size / r); // under 16px iOS zooms the page
            p.y = Math.max(0, p.y - size * LINE / 2);
            var area = el('textarea', 'mxr-ed-text');
            area.rows = 1;
            area.setAttribute('aria-label', msg.tool_text);
            area.placeholder = msg.text_placeholder;
            var stageRect = stage.getBoundingClientRect();
            var canvasRect = canvas.getBoundingClientRect();
            // the box stays inside the picture: near the right edge it starts more to the left
            var pad = 4;
            var wide = Math.max(1, Math.min(canvasRect.width - 2 * pad, Math.max(220, canvasRect.width - p.x / r - pad)));
            var left = Math.max(pad, Math.min(p.x / r, canvasRect.width - wide - pad));
            p.x = left * r;
            typingWidth = wide * r;
            area.style.left = (canvasRect.left - stageRect.left + left) + 'px';
            area.style.top = (canvasRect.top - stageRect.top + p.y / r) + 'px';
            area.style.width = wide + 'px';
            area.style.fontSize = shown + 'px';
            area.style.color = color;
            area.style.height = (shown * LINE) + 'px';
            area.addEventListener('input', function () {
                area.style.height = 'auto';
                area.style.height = area.scrollHeight + 'px';
            });
            area.addEventListener('keydown', function (ev) {
                if (ev.key === 'Enter' && !ev.shiftKey && !ev.isComposing) {
                    ev.preventDefault();
                    commitText();
                }
            });
            area.addEventListener('blur', commitText);
            stage.appendChild(area);
            typing = { area: area, shape: { tool: 'text', color: color, size: size, points: [p], text: '' } };
            area.focus();
        }

        canvas.addEventListener('pointerdown', function (e) {
            if (pointer !== null || e.button > 0) { return; }
            e.preventDefault();
            var wasTyping = !!typing;
            commitText();
            if (tool === 'text') {
                // the tap which finishes one text does not start another one
                if (!wasTyping) { pointer = e.pointerId; }
                return;
            }
            pointer = e.pointerId;
            if (canvas.setPointerCapture) { canvas.setPointerCapture(pointer); }
            var r = ratio();
            drawing = { tool: tool, color: color, width: Math.max(3, Math.min(18, 4 * r)), points: [point(e)] };
            drawing.points.push(drawing.points[0]);
            redraw();
        });
        canvas.addEventListener('pointermove', function (e) {
            if (e.pointerId !== pointer || !drawing) { return; }
            if (drawing.tool === 'pen') {
                drawing.points.push(point(e));
            } else {
                drawing.points[1] = point(e);
            }
            redraw();
        });
        canvas.addEventListener('pointerup', function (e) {
            if (e.pointerId !== pointer) { return; }
            pointer = null;
            if (!drawing) {
                if (tool === 'text') { startText(e); }
                return;
            }
            var shape = drawing;
            drawing = null;
            var a = shape.points[0];
            var b = shape.points[shape.points.length - 1];
            // a tap with the pen is a dot, a tap with the other tools is nothing
            if (shape.tool === 'pen' || Math.hypot(b.x - a.x, b.y - a.y) >= shape.width * 2) {
                shapes.push(shape);
                changed();
            }
            redraw();
        });
        canvas.addEventListener('pointercancel', function (e) {
            if (e.pointerId !== pointer) { return; }
            pointer = null;
            drawing = null;
            redraw();
        });

        function undo() {
            if (typing) {
                dropText();
                return;
            }
            shapes.pop();
            changed();
            redraw();
        }
        function close() {
            dropText();
            if (!inline && dialog.open) { dialog.close(); }
            dialog.remove();
        }
        function done() {
            commitText();
            close();
            options.onDone(shapes);
        }
        function cancel() {
            var dirty = typing && typing.area.value.trim() !== ''
                || shapes.length !== options.shapes.length
                || shapes.some(function (s, i) { return s !== options.shapes[i]; });
            if (dirty && !window.confirm(msg.discard)) { return; }
            close();
        }

        dialog.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && (typing || !inline)) {
                e.preventDefault();
                e.stopPropagation();
                if (typing) { dropText(); } else if (!inline) { cancel(); }
            } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z' && !typing) {
                e.preventDefault();
                undo();
            }
        });
        // Android back button and the like
        dialog.addEventListener('cancel', function (e) {
            e.preventDefault();
            cancel();
        });

        press(tools, tools.children[0]);
        press(colors, colors.children[0]);
        if (!inline) { dialog.showModal(); }
        redraw();

        // finish = keep the text which is just being written
        return { close: close, finish: commitText };
    }

    window.mxrEditor = { open: open, render: render };
})();
</script>
@endonce
