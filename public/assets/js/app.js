/* TechStore SV · mejoras progresivas (vanilla JS, cargado con defer).
   Reglas: nunca se interpreta texto como HTML ni como código. Solo textContent,
   classList, atributos y nodos creados con createElement/createElementNS.
   Todo el sitio funciona igual sin este archivo. */
(function () {
    'use strict';

    var root = document.documentElement;
    root.classList.add('js');

    var SVG_NS = 'http://www.w3.org/2000/svg';
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)');

    function $all(selector, scope) {
        return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
    }

    /* Crea un ícono SVG con un único trazo, sin parsear HTML. */
    function svgIcon(d) {
        var svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('viewBox', '0 0 24 24');
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
        svg.setAttribute('stroke-width', '2');
        svg.setAttribute('stroke-linecap', 'round');
        svg.setAttribute('aria-hidden', 'true');
        svg.setAttribute('focusable', 'false');
        var path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', d);
        svg.appendChild(path);
        return svg;
    }

    /* ---------- Tema claro / oscuro ----------
       El tema guardado ya lo aplicó theme-init.js en <head> antes de pintar;
       aquí solo se maneja el botón y se guarda la nueva elección. */
    var THEME_KEY = 'tl-theme';

    function saveTheme(v) {
        try { window.localStorage.setItem(THEME_KEY, v); } catch (e) { /* almacenamiento bloqueado */ }
    }
    function currentTheme() {
        return root.getAttribute('data-theme') || (prefersDark.matches ? 'dark' : 'light');
    }

    var themeButtons = $all('[data-theme-toggle]');
    function syncThemeButtons() {
        var next = currentTheme() === 'dark' ? 'claro' : 'oscuro';
        themeButtons.forEach(function (btn) {
            btn.setAttribute('aria-label', 'Cambiar a tema ' + next);
            btn.setAttribute('title', 'Cambiar a tema ' + next);
        });
    }
    themeButtons.forEach(function (btn) {
        btn.hidden = false;
        btn.addEventListener('click', function () {
            var next = currentTheme() === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-theme', next);
            saveTheme(next);
            syncThemeButtons();
        });
    });
    if (prefersDark.addEventListener) {
        prefersDark.addEventListener('change', syncThemeButtons);
    }
    syncThemeButtons();

    /* ---------- Header que se compacta al hacer scroll ---------- */
    var header = document.querySelector('[data-header]');
    if (header) {
        var ticking = false;
        var updateHeader = function () {
            header.classList.toggle('is-compact', window.scrollY > 12);
            ticking = false;
        };
        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(updateHeader);
            }
        }, { passive: true });
        updateHeader();
    }

    /* ---------- Menú hamburguesa ---------- */
    var menuBtn = document.querySelector('[data-menu-toggle]');
    var nav = document.getElementById('site-nav');
    if (menuBtn && nav) {
        menuBtn.hidden = false;
        var setMenu = function (open) {
            nav.classList.toggle('is-open', open);
            menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            menuBtn.setAttribute('aria-label', open ? 'Cerrar menú' : 'Abrir menú');
        };
        menuBtn.addEventListener('click', function () {
            setMenu(!nav.classList.contains('is-open'));
        });
        document.addEventListener('keydown', function (ev) {
            if (ev.key === 'Escape' && nav.classList.contains('is-open')) {
                setMenu(false);
                menuBtn.focus();
            }
        });
        document.addEventListener('click', function (ev) {
            if (nav.classList.contains('is-open') && !nav.contains(ev.target) && !menuBtn.contains(ev.target)) {
                setMenu(false);
            }
        });
        window.addEventListener('resize', function () {
            if (window.innerWidth > 860) { setMenu(false); }
        });
    }

    /* ---------- Toasts: botón de cierre y cierre automático de los de éxito ---------- */
    function dismissToast(toast) {
        if (!toast.isConnected) { return; }
        if (reduceMotion.matches) {
            toast.remove();
            return;
        }
        toast.classList.add('is-leaving');
        toast.addEventListener('animationend', function () { toast.remove(); }, { once: true });
        window.setTimeout(function () { toast.remove(); }, 600);
    }

    $all('[data-toast]').forEach(function (toast) {
        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'toast__close';
        close.setAttribute('aria-label', 'Cerrar aviso');
        close.appendChild(svgIcon('M6 6l12 12M18 6L6 18'));
        close.addEventListener('click', function () { dismissToast(toast); });
        toast.appendChild(close);

        if (toast.classList.contains('toast--ok')) {
            var paused = false;
            toast.addEventListener('mouseenter', function () { paused = true; });
            toast.addEventListener('mouseleave', function () { paused = false; });
            toast.addEventListener('focusin', function () { paused = true; });
            toast.addEventListener('focusout', function () { paused = false; });
            var remaining = 8;
            var timer = window.setInterval(function () {
                if (!paused) { remaining -= 1; }
                if (remaining <= 0) {
                    window.clearInterval(timer);
                    dismissToast(toast);
                }
            }, 1000);
        }
    });

    /* ---------- Mostrar / ocultar contraseña ---------- */
    $all('[data-toggle-password]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('aria-controls'));
        if (!input) { return; }
        btn.hidden = false;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
            input.focus();
        });
    });

    /* ---------- Catálogo: búsqueda en vivo y filtro por categoría ---------- */
    function normalize(text) {
        return (text || '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
    }

    $all('[data-catalog-root]').forEach(function (catalog) {
        var tools = catalog.querySelector('[data-catalog-tools]');
        var search = catalog.querySelector('[data-catalog-search]');
        var chips = $all('[data-cat-filter]', catalog);
        var cards = $all('[data-card]', catalog);
        var empty = catalog.querySelector('[data-catalog-empty]');
        var count = catalog.querySelector('[data-catalog-count]');
        if (!cards.length) { return; }
        if (tools) { tools.hidden = false; }

        var index = cards.map(function (card) {
            return { el: card, cat: card.getAttribute('data-cat') || '', text: normalize(card.textContent) };
        });
        var activeCat = 'all';

        function apply() {
            var q = search ? normalize(search.value) : '';
            var visible = 0;
            index.forEach(function (item) {
                var show = (activeCat === 'all' || item.cat === activeCat) && (q === '' || item.text.indexOf(q) !== -1);
                item.el.hidden = !show;
                if (show) { visible += 1; }
            });
            if (count) {
                count.textContent = visible === 1 ? '1 producto' : visible + ' productos';
            }
            if (empty) { empty.hidden = visible !== 0; }
        }

        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                activeCat = chip.getAttribute('data-cat-filter') || 'all';
                chips.forEach(function (c) {
                    c.setAttribute('aria-pressed', c === chip ? 'true' : 'false');
                });
                apply();
            });
        });
        if (search) {
            search.addEventListener('input', apply);
            search.addEventListener('keydown', function (ev) {
                if (ev.key === 'Escape') {
                    search.value = '';
                    apply();
                }
            });
        }
        var reset = catalog.querySelector('[data-catalog-reset]');
        if (reset) {
            reset.addEventListener('click', function () {
                if (search) { search.value = ''; }
                activeCat = 'all';
                chips.forEach(function (c) {
                    c.setAttribute('aria-pressed', c.getAttribute('data-cat-filter') === 'all' ? 'true' : 'false');
                });
                apply();
                if (search) { search.focus(); }
            });
        }
        apply();
    });

    /* ---------- Controles de cantidad (− / +) ---------- */
    $all('[data-stepper]').forEach(function (wrap) {
        var input = wrap.querySelector('input[type="number"]');
        if (!input) { return; }

        function makeBtn(label, text) {
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'stepper__btn';
            b.setAttribute('aria-label', label);
            b.textContent = text;
            return b;
        }
        var minus = makeBtn('Disminuir cantidad', '−');
        var plus = makeBtn('Aumentar cantidad', '+');
        wrap.insertBefore(minus, input);
        wrap.appendChild(plus);
        wrap.classList.add('is-enhanced');

        function bounds() {
            var min = input.min !== '' ? parseInt(input.min, 10) : -Infinity;
            var max = input.max !== '' ? parseInt(input.max, 10) : Infinity;
            var val = parseInt(input.value, 10);
            if (isNaN(val)) { val = isFinite(min) ? min : 0; }
            return { min: min, max: max, val: val };
        }
        function sync() {
            var b = bounds();
            minus.disabled = b.val <= b.min;
            plus.disabled = b.val >= b.max;
        }
        function step(delta) {
            var b = bounds();
            var next = Math.min(b.max, Math.max(b.min, b.val + delta));
            input.value = String(next);
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            sync();
        }
        minus.addEventListener('click', function () { step(-1); });
        plus.addEventListener('click', function () { step(1); });
        input.addEventListener('input', sync);
        sync();
    });

    /* ---------- Vista previa de la imagen antes de subirla ---------- */
    $all('input[type="file"][data-preview]').forEach(function (input) {
        var img = document.getElementById(input.getAttribute('data-preview'));
        var placeholder = document.getElementById(input.getAttribute('data-preview-placeholder'));
        var nameEl = document.getElementById(input.getAttribute('data-preview-name'));
        if (!img) { return; }
        var currentUrl = null;

        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            if (currentUrl) {
                URL.revokeObjectURL(currentUrl);
                currentUrl = null;
            }
            if (file && /^image\//.test(file.type)) {
                currentUrl = URL.createObjectURL(file);
                img.src = currentUrl;
                img.alt = 'Vista previa de ' + file.name;
                img.hidden = false;
                if (placeholder) { placeholder.hidden = true; }
                if (nameEl) { nameEl.textContent = file.name; nameEl.hidden = false; }
            } else {
                img.removeAttribute('src');
                img.hidden = true;
                if (placeholder) { placeholder.hidden = false; }
                if (nameEl) { nameEl.textContent = ''; nameEl.hidden = true; }
            }
        });
    });

    /* ---------- Imprimir ticket ---------- */
    $all('[data-print]').forEach(function (btn) {
        btn.hidden = false;
        btn.addEventListener('click', function () { window.print(); });
    });

    /* ---------- Confirmación en formularios destructivos (compatible con CSP) ---------- */
    $all('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (ev) {
            if (!window.confirm(form.getAttribute('data-confirm') || '¿Confirmar esta acción?')) {
                ev.preventDefault();
            }
        });
    });
}());
