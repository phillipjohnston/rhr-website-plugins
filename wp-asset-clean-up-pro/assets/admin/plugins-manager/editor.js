(function () {
    'use strict';
    function ready() {
        var managers = document.querySelector('.wpacu-editor-managers');
        if (managers) {
            var tabs = Array.prototype.slice.call(managers.querySelectorAll('.wpacu-editor-manager-tabs [role="tab"]'));
            function activate(tab) {
                tabs.forEach(function (item) {
                    var selected = item === tab;
                    item.setAttribute('aria-selected', selected ? 'true' : 'false');
                    item.tabIndex = selected ? 0 : -1;
                    document.getElementById(item.getAttribute('aria-controls')).hidden = !selected;
                });
                // Selectors can initialize while their panel is hidden.
                if (window.jQuery) {
                    window.jQuery(document.getElementById(tab.getAttribute('aria-controls'))).find('select').each(function () {
                        if (window.jQuery(this).data('chosen')) { window.jQuery(this).trigger('chosen:updated'); }
                    });
                }
            }
            tabs.forEach(function (tab, index) {
                tab.addEventListener('click', function () { activate(tab); });
                tab.addEventListener('keydown', function (event) {
                    var next;
                    if (event.key === 'ArrowRight') { next = tabs[(index + 1) % tabs.length]; }
                    if (event.key === 'ArrowLeft') { next = tabs[(index + tabs.length - 1) % tabs.length]; }
                    if (event.key === 'Home') { next = tabs[0]; }
                    if (event.key === 'End') { next = tabs[tabs.length - 1]; }
                    if (next) { event.preventDefault(); activate(next); next.focus(); }
                });
            });
        }
        var host = document.querySelector('.wpacu-pm-editor-host');
        if (!host) { return; }
        var button = host.querySelector('[data-wpacu-editor-load]');
        var status = host.querySelector('[data-wpacu-editor-status]');
        function panel() {
            return fetch(host.dataset.loadUrl, {credentials: 'same-origin'})
                .then(function (response) { if (!response.ok) { throw new Error('Panel unavailable'); } return response.json(); })
                .then(function (response) {
                    if (!response.success || !response.data || typeof response.data.html !== 'string') { throw new Error('Invalid panel'); }
                    return response.data.html;
                });
        }
        if (button) {
            button.addEventListener('click', function () {
                button.disabled = true; status.hidden = false; host.setAttribute('aria-busy', 'true');
                panel().then(function (html) {
                    host.querySelector('[data-wpacu-editor-content]').innerHTML = html;
                    document.dispatchEvent(new Event('wpacu:plugins-editor-loaded'));
                    button.hidden = true; status.hidden = true;
                }).catch(function () { status.textContent = status.dataset.error; button.disabled = false; })
                    .then(function () { host.removeAttribute('aria-busy'); });
            });
        }
        // Gutenberg submits the same native metabox fields through apiFetch.
        // Rebase the controls only after that request succeeds, so repeated Updates
        // compare against the last saved rules rather than the initial page load.
        if (window.wp && window.wp.apiFetch) {
            window.wp.apiFetch.use(function (options, next) {
                var rules = host.querySelector('[data-native-editor]');
                if (!rules || !rules.wpacuSaveSnapshot || !options.body || typeof options.body.get !== 'function'
                    || !options.body.get('wpacu_plugins_editor_payload')) { return next(options); }
                var snapshot = rules.wpacuSaveSnapshot();
                return next(options).then(function (response) {
                    return panel().then(function (html) {
                        var doc = new DOMParser().parseFromString(html, 'text/html'), saved = {};
                        var savedGroups = Object.create(null);
                        Array.prototype.forEach.call(doc.querySelectorAll('.wpacu-pm-page-plugin'), function (row) {
                            savedGroups[row.dataset.pluginPath] = row.dataset.hasUnloadRules;
                        });
                        Array.prototype.forEach.call(rules.querySelectorAll('.wpacu-pm-page-plugin'), function (row) {
                            if (Object.prototype.hasOwnProperty.call(savedGroups, row.dataset.pluginPath)) {
                                row.dataset.hasUnloadRules = savedGroups[row.dataset.pluginPath];
                            }
                        });
                        Array.prototype.forEach.call(doc.querySelectorAll('[name][data-initial]'), function (input) { saved[input.name] = input; });
                        snapshot.forEach(function (entry) {
                            var input = saved[entry.input.dataset.editorName || entry.input.name];
                            if (!input) { return; }
                            entry.value = input.dataset.initial;
                            if (input.hasAttribute('data-initial-match')) { entry.input.dataset.initialMatch = input.dataset.initialMatch; }
                            if (input.hasAttribute('data-match-values')) { entry.input.dataset.matchValues = input.dataset.matchValues; }
                        });
                    }).catch(function () { /* The native save succeeded; retain its submitted baseline if refreshing fails. */ })
                        .then(function () { rules.wpacuAcceptSave(snapshot); return response; });
                });
            });
        }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', ready); } else { ready(); }
}());
