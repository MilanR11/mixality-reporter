@once
<script>
(function () {
    // Position and visibility of the floating button. wire:navigate runs this again: listeners only once.
    if (window.__mxrTab) { window.__mxrTab(); return; }

    var KEY = 'mxr-tab';
    var EDGES = ['left', 'right', 'top', 'bottom'];
    var compact = window.matchMedia('(max-width:899px),(pointer:coarse)');
    var typing = false, scrolled = false, lastTops = new WeakMap();

    function fab() { return document.querySelector('[data-mxr-root] [data-mxr-open]'); }

    function load() {
        try {
            var s = JSON.parse(window.localStorage.getItem(KEY));
            return s && EDGES.indexOf(s.edge) >= 0 && s.pos >= 0 && s.pos <= 1 ? s : null;
        } catch (e) { return null; }
    }
    function place(button, s) {
        if (!s) { return; }
        button.dataset.edge = s.edge;
        button.style.setProperty('--mxr-p', s.pos);
    }

    function update() {
        var button = fab();
        if (!button) { return; }
        // With news the tab stays out while scrolling; while typing it always makes room for the keyboard.
        button.classList.toggle('mxr-away', compact.matches && (typing || (scrolled && !button.hasAttribute('data-news'))));
    }

    // Nearest edge to the finger and the position along it (0 = left/top, 1 = right/bottom).
    function snap(x, y) {
        var w = document.documentElement.clientWidth, h = window.innerHeight;
        var distances = { left: x, right: w - x, top: y, bottom: h - y };
        var edge = EDGES.reduce(function (a, b) { return distances[b] < distances[a] ? b : a; });
        var side = edge === 'left' || edge === 'right';
        var pos = ((side ? y : x) - 28) / Math.max(1, (side ? h : w) - 56);
        return { edge: edge, pos: Math.round(Math.min(1, Math.max(0, pos)) * 1000) / 1000 };
    }

    function init() {
        var button = fab();
        if (!button || button.dataset.mxrTab) { update(); return; }
        button.dataset.mxrTab = '1';
        place(button, load());

        var start = null, dragging = false, dragged = false;
        button.addEventListener('pointerdown', function (e) {
            if (e.button) { return; }
            start = { x: e.clientX, y: e.clientY, id: e.pointerId };
            dragged = false;
            try { button.setPointerCapture(e.pointerId); } catch (x) { /* ignored */ }
        });
        button.addEventListener('pointermove', function (e) {
            if (!start || e.pointerId !== start.id) { return; }
            if (!dragging && Math.hypot(e.clientX - start.x, e.clientY - start.y) < 8) { return; }
            dragging = true;
            button.classList.add('mxr-drag');
            button.style.left = (e.clientX - 28) + 'px';
            button.style.top = (e.clientY - 28) + 'px';
        });
        function drop(e) {
            if (!start || e.pointerId !== start.id) { return; }
            start = null;
            if (!dragging) { return; }
            dragging = false;
            dragged = true;
            button.classList.remove('mxr-drag');
            button.style.left = '';
            button.style.top = '';
            if (e.type === 'pointercancel') { return; }
            var s = snap(e.clientX, e.clientY);
            place(button, s);
            try { window.localStorage.setItem(KEY, JSON.stringify(s)); } catch (x) { /* private mode */ }
        }
        button.addEventListener('pointerup', drop);
        button.addEventListener('pointercancel', drop);
        // The click which ends a drag must not open the window (capture runs before the opening handler).
        button.addEventListener('click', function (e) {
            if (!dragged) { return; }
            dragged = false;
            e.preventDefault();
            e.stopImmediatePropagation();
        }, true);

        // Something new: the tab slides out.
        var badge = button.querySelector('[data-mxr-badge]');
        var news = function () { button.toggleAttribute('data-news', !badge.hidden); update(); };
        new MutationObserver(news).observe(badge, { attributes: true, attributeFilter: ['hidden'] });
        news();
    }

    function editable(node) {
        if (!node || !node.matches || node.closest('.mxr-win')) { return false; }
        return node.isContentEditable || node.matches('textarea,select,input:not([type=button]):not([type=submit]):not([type=checkbox]):not([type=radio]):not([type=range]):not([type=file])');
    }
    document.addEventListener('focusin', function (e) { typing = editable(e.target); update(); });
    document.addEventListener('focusout', function () { typing = false; update(); });
    // capture: pages of apps often scroll inside their own box, not the document
    document.addEventListener('scroll', function (e) {
        var node = e.target === document ? document.scrollingElement : e.target;
        if (!node || !node.closest || node.closest('.mxr-win')) { return; }
        var top = node.scrollTop, before = lastTops.has(node) ? lastTops.get(node) : 0;
        if (Math.abs(top - before) < 8 && top > 0) { return; }
        lastTops.set(node, top);
        scrolled = top > before && top > 40;
        update();
    }, { capture: true, passive: true });
    compact.addEventListener('change', update);

    function boot() { typing = false; scrolled = false; init(); }
    document.addEventListener('livewire:navigated', boot);
    window.__mxrTab = boot;
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
})();
</script>
@endonce
