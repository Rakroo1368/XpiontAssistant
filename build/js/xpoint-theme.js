/* Light/dark switch for the XPoint theme. Stores the choice in localStorage; defaults to the system setting. */
(function () {
    'use strict';
    var KEY = 'xpoint-theme';
    var root = document.documentElement;
    function stored() { try { return localStorage.getItem(KEY); } catch (e) { return null; } }
    function systemTheme() { return window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
    function apply(theme) { root.setAttribute('data-theme', theme); root.setAttribute('data-bs-theme', theme); }
    apply(stored() || systemTheme());

    document.addEventListener('DOMContentLoaded', function () {
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'xp-theme-toggle';
        button.setAttribute('aria-label', 'تغییر تم روشن و تیره');
        function paint() { button.innerHTML = root.getAttribute('data-theme') === 'dark' ? '<i class="fa fa-sun"></i>' : '<i class="fa fa-moon"></i>'; }
        button.addEventListener('click', function () {
            var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            apply(next);
            try { localStorage.setItem(KEY, next); } catch (e) {}
            paint();
        });
        paint();
        var menu = document.querySelector('.navbar-custom-menu');
        if (menu) menu.insertBefore(button, menu.firstChild); else document.body.appendChild(button);
    });
})();
