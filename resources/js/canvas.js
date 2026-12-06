/*
 * Page Builder canvas overlay. Runs INSIDE the editor iframe, on top of the real site markup.
 * All editor UI lives in a Shadow DOM so site CSS cannot restyle it and it cannot restyle the site.
 * Protocol: window.postMessage({pb: 1, type, ...}) with an origin check on both sides.
 */
(function () {
    if (window.__pbCanvas) return;
    window.__pbCanvas = true;

    var PB = 1, ORIGIN = location.origin;
    var send = function (type, data) { window.parent.postMessage(Object.assign({ pb: PB, type: type }, data || {}), ORIGIN); };
    var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
    var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
    var byId = function (id) { return id ? document.querySelector('[data-pb-id="' + CSS.escape(id) + '"]') : null; };
    var typeOf = function (el) { var t = el.getAttribute('data-pb-type'); return t === 'row' || t === 'column' || t === 'tab' ? t : 'block'; };
    var page = function () { return window.__pbPage || {}; };
    // Tabs hide inactive panels: bring the one that holds `el` into view so it can be selected and measured.
    function reveal(el) {
        var panel = el && el.closest && el.closest('.pb-tabs__panel[hidden]');
        if (panel && page().selectTab) page().selectTab(panel);
    }

    // Minimal page-level helper CSS: only makes empty columns reachable. Nothing visual.
    var helper = document.createElement('style');
    helper.textContent = '[data-pb-type="column"]:empty,[data-pb-type="tab"]:empty{min-height:72px}[data-pb-root]{min-height:50vh;padding-bottom:64px}';
    document.head.appendChild(helper);

    var host = document.createElement('div');
    host.style.cssText = 'all:initial;position:absolute;top:0;left:0;width:0;height:0;z-index:2147483000';
    document.body.appendChild(host);
    var root = host.attachShadow({ mode: 'open' });
    // Editor UI colours follow the Filament panel's primary colour (injected by CanvasController as window.__pbUi).
    // Interface text, injected by CanvasController from lang/{locale}/canvas.php. The English here is the fallback.
    var T = (window.__pbUi && window.__pbUi.t) || {};
    function t(key, fallback, vars) {
        var s = T[key] || fallback;
        if (vars) for (var k in vars) s = s.replace(':' + k, vars[k]);
        return s;
    }
    var ui = Object.assign({ base: '#6366f1', strong: '#4f46e5', hover: '#4338ca', soft: '#a5b4fc', tint: '#eef2ff' }, window.__pbUi || {});
    var uiVars = ['base', 'strong', 'hover', 'soft', 'tint'].map(function (k) {
        return '--ui-' + k + ':' + String(ui[k]).replace(/[;{}<>]/g, '');
    }).join(';');
    root.innerHTML = '<style>' +
        ':host{all:initial;' + uiVars + '}*{box-sizing:border-box;font:12px/1.2 system-ui,sans-serif}' +
        '.box{position:absolute;pointer-events:none;border:2px solid var(--ui-base);border-radius:2px}' +
        '.box.hover{border-style:dashed;opacity:.7}.box.sel{border-style:solid}' +
        '.bar{position:absolute;display:flex;gap:2px;background:var(--ui-strong);color:#fff;padding:2px;border-radius:4px;pointer-events:auto;white-space:nowrap}' +
        '.bar b{padding:3px 6px;font-weight:600;text-transform:capitalize}' +
        'button{all:unset;cursor:pointer;padding:3px 7px;border-radius:3px;color:#fff;font:12px system-ui}' +
        'button:hover{background:rgba(255,255,255,.25)}button.danger:hover{background:#dc2626}' +
        '.ph-outline{position:absolute;pointer-events:none;border:2px dashed var(--ui-soft);background:color-mix(in oklab,var(--ui-tint) 45%,transparent);border-radius:4px}' +
        '.ph{position:absolute;pointer-events:auto;transform:translate(-50%,-50%);white-space:nowrap;padding:6px 12px;border-radius:999px;background:#fff;color:var(--ui-strong);border:1px solid var(--ui-soft);box-shadow:0 1px 3px rgba(0,0,0,.1);cursor:pointer}' +
        '.ph:hover{background:var(--ui-tint)}' +
        '.add-row{white-space:nowrap;position:absolute;pointer-events:auto;transform:translate(-50%,-50%);background:var(--ui-strong);color:#fff;border-radius:999px;padding:6px 14px;box-shadow:0 2px 6px rgba(0,0,0,.2)}' +
        '.add-row.ghost{opacity:.85;padding:4px 12px}' +
        '.bar svg{width:14px;height:14px;display:block}' +
        /* Resize grips: always visible on the active row so editors can find them. */
        '.handle{position:absolute;width:16px;margin-left:-8px;cursor:col-resize;pointer-events:auto;display:flex;justify-content:center;align-items:center;touch-action:none;user-select:none}' +
        '.add-col{position:absolute;pointer-events:auto;transform:translate(-50%,-50%);width:26px;height:26px;border-radius:999px;background:var(--ui-strong);color:#fff;font:600 16px/26px system-ui;text-align:center;box-shadow:0 2px 6px rgba(0,0,0,.2)}' +
        '.add-col:hover{background:var(--ui-hover)}' +
        '.handle::before{content:"";position:absolute;top:0;bottom:0;width:2px;background:var(--ui-base);opacity:.35;border-radius:2px}' +
        '.handle i{position:relative;width:8px;height:28px;border-radius:4px;background:#fff;border:2px solid var(--ui-base)}' +
        '.handle:hover::before,.handle.drag::before{opacity:1}.handle:hover i,.handle.drag i{background:var(--ui-base)}' +
        '.tip{position:absolute;pointer-events:none;background:#111827;color:#fff;padding:2px 6px;border-radius:4px}' +
        '</style><div id="layer"></div>';
    var layer = $('#layer', root);

    var selectedId = null, hoverEl = null, dragging = false;

    function rect(el) {
        var r = el.getBoundingClientRect();
        return { x: r.left + scrollX, y: r.top + scrollY, w: r.width, h: r.height };
    }
    // Dividers and small spacers are only a few pixels tall: outline them at a size that is easy to see and hit.
    var MIN = 24;
    function fat(r) {
        var w = Math.max(r.w, MIN), h = Math.max(r.h, MIN);
        return { x: r.x - (w - r.w) / 2, y: r.y - (h - r.h) / 2, w: w, h: h };
    }
    function box(cls, r) {
        r = fat(r);
        var d = document.createElement('div');
        d.className = 'box ' + cls;
        d.style.cssText = 'left:' + r.x + 'px;top:' + r.y + 'px;width:' + r.w + 'px;height:' + r.h + 'px';
        return d;
    }
    function btn(label, title, fn, cls) {
        var b = document.createElement('button');
        b.textContent = label; b.title = title; if (cls) b.className = cls;
        b.addEventListener('click', function (e) { e.stopPropagation(); fn(); });
        return b;
    }
    var ICONS = {
        settings: 'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-2.9 1.2V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-2.9-1.2l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1A1.7 1.7 0 0 0 3 14H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1A1.7 1.7 0 0 0 10 3V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 2.9 1.2l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1A1.7 1.7 0 0 0 21 10h.1a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.6 1z',
        up: 'M12 19V5m-6 6 6-6 6 6', down: 'M12 5v14m6-6-6 6-6-6', left: 'M19 12H5m6-6-6 6 6 6', right: 'M5 12h14m-6 6 6-6-6-6',
        copy: 'M8 8h11v11H8zM5 16V5h11', bin: 'M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3', parent: 'M15 19V9H5m4-4L5 9l4 4'
    };
    function icon(name) {
        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="' + ICONS[name] + '"/></svg>';
    }
    function ibtn(name, title, fn, cls) {
        var b = btn('', title, fn, cls);
        b.innerHTML = icon(name);
        b.setAttribute('aria-label', title);
        return b;
    }
    function labelOf(el) {
        var k = typeOf(el);
        return k === 'row' ? t('row', 'Row') : k === 'column' ? t('column', 'Column') : k === 'tab' ? t('tab', 'Tab') : (el.getAttribute('data-pb-label') || el.getAttribute('data-pb-type'));
    }
    function siblingsOf(el) { return Array.prototype.filter.call(el.parentElement.children, function (c) { return c.hasAttribute('data-pb-id'); }); }

    function toolbar(el) {
        var id = el.getAttribute('data-pb-id'), kind = typeOf(el), r = rect(el);
        var bar = document.createElement('div');
        bar.className = 'bar';
        var label = document.createElement('b');
        label.textContent = labelOf(el);
        bar.appendChild(label);
        var parent = el.parentElement && el.parentElement.closest('[data-pb-id]');
        if (parent) bar.appendChild(ibtn('parent', t('select_parent', 'Select the :name around this', { name: labelOf(parent).toLowerCase() }), function () { select(parent.getAttribute('data-pb-id')); }));
        // A tab is edited through its tabs block (names, order, position).
        var settingsId = kind === 'tab' && parent ? parent.getAttribute('data-pb-id') : id;
        if (kind !== 'column') bar.appendChild(ibtn('settings', t('edit_settings', 'Edit settings (or double-click)'), function () { send('settings', { id: settingsId }); }));
        if (kind === 'row') bar.appendChild(btn(t('column_button', '+ Column'), t('add_column_hint', 'Add a column, then drag the grips to size it'), function () { send('add-column', { rowId: id }); }));
        if (kind === 'column' || kind === 'tab') bar.appendChild(btn(t('block_button', '+ Block'), kind === 'tab' ? t('add_block_tab', 'Add a block to this tab') : t('add_block_column', 'Add a block to this column'), function () { send('add-block', { columnId: id, index: null }); }));
        if (kind === 'column' && parent) bar.appendChild(btn(t('column_button', '+ Column'), t('add_column_other', 'Add another column to this row'), function () { send('add-column', { rowId: parent.getAttribute('data-pb-id') }); }));
        if (kind === 'block') bar.appendChild(btn(t('block_button', '+ Block'), t('add_block_below', 'Add a block below this one'), function () {
            var col = el.parentElement.closest('[data-pb-id]');
            send('add-block', { columnId: col.getAttribute('data-pb-id'), index: siblingsOf(el).indexOf(el) + 1 });
        }));
        var horizontal = kind === 'column' || kind === 'tab';
        bar.appendChild(ibtn(horizontal ? 'left' : 'up', horizontal ? t('move_left', 'Move left') : t('move_up', 'Move up'), function () { send('move', { id: id, dir: -1 }); }));
        bar.appendChild(ibtn(horizontal ? 'right' : 'down', horizontal ? t('move_right', 'Move right') : t('move_down', 'Move down'), function () { send('move', { id: id, dir: 1 }); }));
        bar.appendChild(ibtn('copy', t('duplicate', 'Duplicate'), function () { send('duplicate', { id: id }); }));
        bar.appendChild(ibtn('bin', t('delete', 'Delete'), function () { send('remove', { id: id }); }, 'danger'));
        layer.appendChild(bar);
        var top = r.y - bar.offsetHeight - 4;
        bar.style.left = Math.max(4, r.x) + 'px';
        bar.style.top = (top < scrollY + 4 ? r.y + 4 : top) + 'px';
    }

    function activeRows() {
        return [hoverEl, byId(selectedId)].map(function (el) { return el && el.closest('[data-pb-type="row"]'); });
    }

    function handles() {
        if (innerWidth < 768) return; // columns stack below 768px: nothing to resize
        var active = activeRows();
        $$('[data-pb-type="row"]').forEach(function (row) {
            if (active.indexOf(row) === -1) return;
            var cols = $$(':scope > [data-pb-type="column"]', row);
            // Round "+" on the row's right edge: the obvious way to add a column.
            var rr = rect(row), add = document.createElement('button');
            add.className = 'add-col';
            add.textContent = '+';
            add.title = t('add_a_column', 'Add a column');
            add.setAttribute('aria-label', t('add_a_column', 'Add a column'));
            add.style.left = (rr.x + rr.w - 18) + 'px';
            add.style.top = (rr.y + rr.h / 2) + 'px';
            add.addEventListener('click', function (e) { e.stopPropagation(); send('add-column', { rowId: row.getAttribute('data-pb-id') }); });
            layer.appendChild(add);
            for (var i = 0; i < cols.length - 1; i++) (function (l, rgt) {
                var a = rect(l), b = rect(rgt), x = (a.x + a.w + b.x) / 2;
                var h = document.createElement('div');
                h.className = 'handle';
                h.title = t('drag_to_resize', 'Drag to resize');
                h.appendChild(document.createElement('i'));
                h.style.cssText = 'left:' + x + 'px;top:' + a.y + 'px;height:' + Math.max(a.h, b.h) + 'px';
                h.addEventListener('pointerdown', function (e) { startResize(e, row, l, rgt, h); });
                layer.appendChild(h);
            })(cols[i], cols[i + 1]);
        });
    }

    /** Span the column renders with at md+ (read from its own inline custom properties, not guessed from pixels). */
    function spanOf(col) {
        var v = parseInt(col.style.getPropertyValue('--pb-span-md') || col.style.getPropertyValue('--pb-span'), 10);
        return v > 0 ? v : 12;
    }

    var swallowClick = false;

    function startResize(e, row, l, rgt, h) {
        if (dragging || e.button !== 0) return;
        e.preventDefault(); e.stopPropagation();
        dragging = true; h.classList.add('drag');
        try { h.setPointerCapture(e.pointerId); } catch (err) { /* capture is a nicety */ }
        var html = document.documentElement, prevSelect = html.style.userSelect;
        html.style.userSelect = 'none';
        var orig = [l.style.getPropertyValue('--pb-span-md'), rgt.style.getPropertyValue('--pb-span-md')];
        var gap = parseFloat(getComputedStyle(row).columnGap) || 0;
        var unit = (row.getBoundingClientRect().width + gap) / 12;
        var sl = spanOf(l), total = sl + spanOf(rgt), startX = e.clientX, next = sl, done = false;
        var tip = document.createElement('div'); tip.className = 'tip'; layer.appendChild(tip);
        function paint(a) { l.style.setProperty('--pb-span-md', a); rgt.style.setProperty('--pb-span-md', total - a); }
        function move(ev) {
            if (done) return;
            next = Math.max(1, Math.min(total - 1, Math.round(sl + (ev.clientX - startX) / unit)));
            paint(next);
            var r = rect(l); tip.textContent = next + ' / ' + (total - next);
            tip.style.left = (r.x + r.w - 20) + 'px'; tip.style.top = (r.y + 4) + 'px';
            h.style.left = ((r.x + r.w + rect(rgt).x) / 2) + 'px';
        }
        // One exit for every way a drag can end; always leaves the overlay usable.
        function finish(commit) {
            if (done) return;
            done = true;
            try {
                ['pointermove', 'pointerup', 'pointercancel', 'lostpointercapture'].forEach(function (t) { h.removeEventListener(t, handlers[t]); });
                tip.remove(); h.classList.remove('drag');
                html.style.userSelect = prevSelect;
                if (commit && next !== sl) {
                    // Keep the new spans inline until the server patch replaces the row: no jump.
                    paint(next);
                    swallowClick = true; setTimeout(function () { swallowClick = false; }, 0);
                    send('resize', { id: l.getAttribute('data-pb-id'), span: next, bp: 'md' });
                } else {
                    [l, rgt].forEach(function (c, i) { orig[i] ? c.style.setProperty('--pb-span-md', orig[i]) : c.style.removeProperty('--pb-span-md'); });
                }
            } finally {
                dragging = false;
                schedule();
            }
        }
        var handlers = {
            pointermove: move,
            pointerup: function () { finish(true); },
            pointercancel: function () { finish(false); },
            lostpointercapture: function () { finish(true); },
        };
        Object.keys(handlers).forEach(function (t) { h.addEventListener(t, handlers[t]); });
    }

    function placeholders() {
        $$('[data-pb-type="column"], [data-pb-type="tab"]').forEach(function (col) {
            if (col.querySelector('[data-pb-id]') || !col.getClientRects().length) return;
            var r = rect(col), o = document.createElement('div');
            o.className = 'ph-outline';
            o.style.cssText = 'left:' + (r.x + 2) + 'px;top:' + (r.y + 2) + 'px;width:' + (r.w - 4) + 'px;height:' + (r.h - 4) + 'px';
            layer.appendChild(o);
            // Only the button adds a block; the rest of the empty column stays clickable to select it.
            var p = document.createElement('button');
            p.className = 'ph';
            p.textContent = t('add_block_placeholder', '+ Add block');
            p.style.left = (r.x + r.w / 2) + 'px';
            p.style.top = (r.y + r.h / 2) + 'px';
            p.addEventListener('click', function (e) { e.stopPropagation(); send('add-block', { columnId: col.getAttribute('data-pb-id'), index: null }); });
            layer.appendChild(p);
        });
    }

    function addRowButton() {
        var pageRoot = $('[data-pb-root]');
        if (!pageRoot) return;
        var rows = $$(':scope > [data-pb-type="row"]', pageRoot), r = rect(pageRoot);
        function place(y, index, ghost) {
            var b = document.createElement('button');
            b.className = 'add-row' + (ghost ? ' ghost' : '');
            b.textContent = t('add_row', '+ Add row');
            b.title = index === null ? t('add_row_end', 'Add a row at the end') : t('add_row_here', 'Add a row here');
            b.addEventListener('click', function (e) { e.stopPropagation(); send('add-row', { index: index }); });
            b.style.left = (r.x + r.w / 2) + 'px';
            b.style.top = y + 'px';
            layer.appendChild(b);
        }
        // Between rows: right after the row being hovered or selected.
        var active = [byId(selectedId), hoverEl].map(function (el) { return el && el.closest('[data-pb-type="row"]'); }).filter(Boolean)[0];
        var i = rows.indexOf(active);
        if (i > -1 && i < rows.length - 1) {
            var a = rect(rows[i]), n = rect(rows[i + 1]);
            place((a.y + a.h + n.y) / 2, i + 1, true);
        }
        var last = rows[rows.length - 1];
        place(last ? rect(last).y + rect(last).h + 28 : r.y + 40, null, false);
    }

    function draw() {
        layer.textContent = '';
        var sel = byId(selectedId);
        if (selectedId && !sel) selectedId = null;
        if (hoverEl && hoverEl !== sel && document.contains(hoverEl)) layer.appendChild(box('hover', rect(hoverEl)));
        if (sel) { layer.appendChild(box('sel', rect(sel))); toolbar(sel); }
        placeholders(); handles(); addRowButton();
    }
    var queued = false;
    function schedule() { if (queued || dragging) return; queued = true; requestAnimationFrame(function () { queued = false; draw(); }); }

    function select(id) { selectedId = id; reveal(byId(id)); send('select', { id: id }); schedule(); }

    // The thin block (if any) whose enlarged hit area contains the pointer. Smallest wins, so a divider
    // inside a column is reachable even though the column is "under" the cursor too.
    function thinAt(cx, cy) {
        var best = null, bestArea = Infinity;
        $$('[data-pb-id]').forEach(function (el) {
            if (typeOf(el) !== 'block') return;
            var r = el.getBoundingClientRect();
            if ((!r.width && !r.height) || (r.width >= MIN && r.height >= MIN)) return;
            var px = Math.max(0, (MIN - r.width) / 2) + 6, py = Math.max(0, (MIN - r.height) / 2) + 6;
            if (cx < r.left - px || cx > r.right + px || cy < r.top - py || cy > r.bottom + py) return;
            if (r.width * r.height < bestArea || !best) { best = el; bestArea = r.width * r.height; }
        });
        return best;
    }
    function targetAt(e) {
        return thinAt(e.clientX, e.clientY) || (e.target.closest && e.target.closest('[data-pb-id]'));
    }

    var inOverlay = function (e) { var t = e.composedPath()[0]; return t === host || (t && t.getRootNode && t.getRootNode() === root); };

    document.addEventListener('pointerover', function (e) {
        // Over our own grips/buttons the target is retargeted to the host: keep the hover as is,
        // otherwise the grip under the cursor would be redrawn away.
        if (dragging || inOverlay(e)) return;
        var el = targetAt(e);
        if (el !== hoverEl) { hoverEl = el; schedule(); }
    });
    var moving = false;
    document.addEventListener('pointermove', function (e) {
        if (dragging || moving || inOverlay(e)) return;
        moving = true;
        requestAnimationFrame(function () {
            moving = false;
            var el = targetAt(e);
            if (el !== hoverEl) { hoverEl = el; schedule(); }
        });
    });
    document.addEventListener('click', function (e) {
        if (swallowClick) { swallowClick = false; e.preventDefault(); e.stopPropagation(); return; }
        if (inOverlay(e)) return;
        e.preventDefault(); // never navigate away inside the editor
        var tabBtn = e.target.closest && e.target.closest('.pb-tabs__tab');
        var tabPanel = tabBtn && document.getElementById(tabBtn.getAttribute('aria-controls'));
        if (tabPanel) { reveal(tabPanel); if (page().selectTab) page().selectTab(tabPanel); select(tabPanel.getAttribute('data-pb-id')); return; }
        var el = targetAt(e);
        select(el ? el.getAttribute('data-pb-id') : null);
    }, true);
    document.addEventListener('dblclick', function (e) {
        var el = targetAt(e);
        if (!el || typeOf(el) === 'column') return;
        var owner = typeOf(el) === 'tab' ? el.parentElement.closest('[data-pb-id]') || el : el;
        send('settings', { id: owner.getAttribute('data-pb-id') });
    });
    document.addEventListener('keydown', function (e) {
        var mod = e.metaKey || e.ctrlKey, k = e.key.toLowerCase();
        if (mod && k === 'z' && !e.shiftKey) { e.preventDefault(); send('undo'); }
        else if (mod && ((k === 'z' && e.shiftKey) || k === 'y')) { e.preventDefault(); send('redo'); }
        else if ((e.key === 'Delete' || e.key === 'Backspace') && selectedId) { e.preventDefault(); send('remove', { id: selectedId }); }
        else if (e.key === 'Escape') { select(null); }
    });
    document.addEventListener('submit', function (e) { e.preventDefault(); }, true);
    addEventListener('resize', schedule);
    addEventListener('scroll', schedule, { passive: true });
    new ResizeObserver(schedule).observe(document.body);

    addEventListener('message', function (e) {
        if (e.origin !== ORIGIN || e.source !== window.parent || !e.data || e.data.pb !== PB) return;
        var m = e.data;
        if (m.type === 'patch') {
            dragging = false; // safety net: a patch always means no drag is in progress
            // Remember which tab each tabs block shows: a patch re-renders them from scratch.
            var active = {};
            $$('.pb-tabs').forEach(function (t) { var a = $('.pb-tabs__panel:not([hidden])', t); if (a) active[a.id] = true; });
            var target = m.rowId ? byId(m.rowId) : $('[data-pb-root]');
            if (target) target.outerHTML = m.html; else if (m.full) { var r = $('[data-pb-root]'); if (r) r.outerHTML = m.full; }
            Object.keys(active).forEach(function (pid) { var p = document.getElementById(pid); if (p && page().selectTab) page().selectTab(p); });
            reveal(byId(selectedId));
            hoverEl = null;
            schedule();
        } else if (m.type === 'select') { selectedId = m.id; reveal(byId(m.id)); schedule(); }
    });

    send('ready');
    schedule();
})();
