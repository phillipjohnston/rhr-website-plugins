(function () {
    'use strict';
    var edited = false;
    document.addEventListener('input', function (event) {
        var adminBar = document.getElementById('wpadminbar');
        if (adminBar && adminBar.contains(event.target)) { return; }
        if (event.target.form || event.target.isContentEditable) { edited = true; }
    });
    document.addEventListener('click', function (event) {
        var link = event.target.closest && event.target.closest('#wp-admin-bar-assetcleanup-optimize-page a');
        if (!link || event.defaultPrevented || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) { return; }
        var host = document.getElementById('wpacu_wrap_assets');
        if (host && link.getAttribute('href') === '#wpacu_wrap_assets') {
            event.preventDefault();
            host.scrollIntoView({block: 'start', behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'});
        } else if (edited) {
            link.target = '_blank';
            link.rel = 'noopener';
        }
    });
}());
