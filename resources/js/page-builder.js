/*
 * Qowwa Page Builder: behaviour for blocks on the public page AND inside the editor canvas.
 * Plain JS, no dependencies, event delegation only, so markup swapped in by the editor keeps working.
 * Needs no build step: the head partial inlines this file.
 */
(function () {
    if (window.__pbPage) return;
    window.__pbPage = {};

    var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
    var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };
    var reduced = function () { return window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches; };
    var inEditor = function () { return !!$('[data-pb-root]'); };

    /* ---- tabs ------------------------------------------------------------------------------ */
    // Shows the tab that owns `panel`. Exposed so the editor canvas can reveal/restore tabs after patches.
    function selectTab(panel) {
        var tabs = panel.closest('.pb-tabs');
        if (!tabs) return;
        $$('.pb-tabs__tab', tabs).forEach(function (t) {
            var on = t.getAttribute('aria-controls') === panel.id;
            t.setAttribute('aria-selected', on ? 'true' : 'false');
            t.setAttribute('tabindex', on ? '0' : '-1');
        });
        $$('.pb-tabs__panel', tabs).forEach(function (p) { p.hidden = p !== panel; });
    }
    window.__pbPage.selectTab = selectTab;

    document.addEventListener('click', function (e) {
        var t = e.target.closest && e.target.closest('.pb-tabs__tab');
        var panel = t && document.getElementById(t.getAttribute('aria-controls'));
        if (panel) selectTab(panel);
    });
    document.addEventListener('keydown', function (e) {
        var t = e.target.closest && e.target.closest('.pb-tabs__tab');
        if (!t || ['ArrowLeft', 'ArrowRight', 'Home', 'End'].indexOf(e.key) === -1) return;
        var all = $$('.pb-tabs__tab', t.closest('.pb-tabs')), i = all.indexOf(t);
        var rtl = getComputedStyle(t).direction === 'rtl';
        if (e.key === 'Home') i = 0;
        else if (e.key === 'End') i = all.length - 1;
        else i = (i + (e.key === (rtl ? 'ArrowLeft' : 'ArrowRight') ? 1 : -1) + all.length) % all.length;
        e.preventDefault();
        all[i].focus();
        selectTab(document.getElementById(all[i].getAttribute('aria-controls')));
    });

    /* ---- carousel ------------------------------------------------------------------------- */
    function slideCount(c) { return $$('.pb-carousel__slide', c).length; }
    function current(c) {
        var t = $('.pb-carousel__track', c);
        return t && t.clientWidth ? Math.round(Math.abs(t.scrollLeft) / t.clientWidth) : 0;
    }
    function goTo(c, index) {
        var t = $('.pb-carousel__track', c), n = slideCount(c);
        if (!t || !n) return;
        index = (index + n) % n;
        var dir = getComputedStyle(t).direction === 'rtl' ? -1 : 1;
        t.scrollTo({ left: dir * index * t.clientWidth, behavior: reduced() ? 'auto' : 'smooth' });
    }
    function paintDots(c) {
        var now = current(c);
        $$('.pb-carousel__dot', c).forEach(function (d, i) {
            if (i === now) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current');
        });
    }

    document.addEventListener('click', function (e) {
        var b = e.target.closest && e.target.closest('.pb-carousel__prev, .pb-carousel__next, .pb-carousel__dot');
        if (!b) return;
        var c = b.closest('.pb-carousel');
        if (b.classList.contains('pb-carousel__dot')) goTo(c, $$('.pb-carousel__dot', c).indexOf(b));
        else goTo(c, current(c) + (b.classList.contains('pb-carousel__next') ? 1 : -1));
    });

    var painting = false;
    document.addEventListener('scroll', function (e) {
        var c = e.target && e.target.closest && e.target.closest('.pb-carousel');
        if (!c || painting) return;
        painting = true;
        requestAnimationFrame(function () { painting = false; paintDots(c); });
    }, true);

    // Autoplay: only while visible, not hovered/focused, and never in the editor or for reduced motion.
    setInterval(function () {
        if (reduced() || inEditor() || document.hidden) return;
        $$('.pb-carousel[data-autoplay]').forEach(function (c) {
            if (c.offsetParent === null || c.matches(':hover, :focus-within')) return;
            goTo(c, current(c) + 1);
        });
    }, 5000);
})();
