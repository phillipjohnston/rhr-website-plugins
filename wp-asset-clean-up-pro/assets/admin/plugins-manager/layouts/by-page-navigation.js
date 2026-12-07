/* Read-only navigation between custom post type and taxonomy contexts in Plugins Manager. */
(function () {
    'use strict';
    var current, request, sequence = 0, confirmation = 0, historyIndex = 0, activeUrl = window.location.href;
    var restoringHistory = false, historyInitialized = false, restoreControls = function () {};

    function supported(url) {
        return url.origin === window.location.origin
            && url.pathname === window.location.pathname
            && url.searchParams.get('page') === 'wpassetcleanup_plugins_manager'
            && ['custom_post_types', 'custom_taxonomies'].indexOf(url.searchParams.get('wpacu_for')) !== -1
            && (!url.searchParams.get('wpacu_pm_view') || url.searchParams.get('wpacu_pm_view') === 'page');
    }

    function historyState(index) {
        var state = Object.assign({}, window.history.state || {});
        state.wpacuPmContextIndex = index;
        return state;
    }

    function restorePicker(root) {
        Array.prototype.forEach.call(root.querySelectorAll('.wpacu-pm-page-picker select'), function (select) {
            Array.prototype.forEach.call(select.options, function (option) { option.selected = option.defaultSelected; });
            if (window.jQuery && window.jQuery(select).data('ui-selectmenu')) {
                window.jQuery(select).selectmenu('refresh');
            }
        });
    }

    function status(root, message, error) {
        var notice = root.querySelector('[data-wpacu-context-navigation-status]');
        if (!notice) {
            notice = document.createElement('p');
            notice.setAttribute('data-wpacu-context-navigation-status', '');
            notice.setAttribute('role', 'status');
            notice.setAttribute('aria-live', 'polite');
            var picker = root.querySelector('.wpacu-pm-page-picker');
            if (picker) { picker.parentNode.insertBefore(notice, picker.nextSibling); }
            else { root.insertBefore(notice, root.firstChild); }
        }
        notice.className = error ? 'wpacu-pm-page-error'
            : (root.querySelector('.wpacu-pm-page-context-loader') ? 'screen-reader-text' : 'wpacu-pm-page-context');
        notice.textContent = message;
    }

    function cancelPendingNavigation(restoreUrl) {
        ++sequence;
        if (request) { request.abort(); request = null; }
        restoreControls();
        restorePicker(current.root);
        var notice = current.root.querySelector('[data-wpacu-context-navigation-status]');
        if (notice) { notice.remove(); }
        var browserIndex = window.history.state && window.history.state.wpacuPmContextIndex;
        if (restoreUrl !== false && typeof browserIndex === 'number' && browserIndex !== historyIndex) {
            restoringHistory = true;
            window.history.go(historyIndex - browserIndex);
        }
    }

    function navigate(url, index) {
        var attempt = ++confirmation, instance = current;
        // Keep an old response from replacing the form while SweetAlert awaits a decision.
        cancelPendingNavigation(false);
        var decision = instance.allow();
        function finish(allowed) {
            if (attempt !== confirmation || instance !== current) { return; }
            if (allowed) { load(url, index); }
            else { cancelPendingNavigation(); }
        }
        if (decision && typeof decision.then === 'function') {
            decision.then(finish, function () { finish(false); });
        } else { finish(decision); }
    }

    function setDisabled(control, disabled) {
        control.disabled = disabled;
        if (window.jQuery && window.jQuery(control).data('chosen')) {
            window.jQuery(control).trigger('chosen:updated');
        }
    }

    function load(url, index) {
        var instance = current;
        var root = instance.root;
        var token = ++sequence;
        if (request) { request.abort(); }
        restoreControls();
        var controller = new AbortController();
        request = controller;
        var timedOut = false;
        var timeout = window.setTimeout(function () { timedOut = true; controller.abort(); }, 30000);
        var controls = Array.prototype.map.call(root.querySelectorAll('.wpacu-pm-page-rules input, .wpacu-pm-page-rules select, .wpacu-pm-page-rules textarea, .wpacu-pm-page-rules button, .wpacu-pm-page-picker input:not([type="hidden"]), .wpacu-pm-page-picker button'), function (control) {
            return {control: control, disabled: control.disabled};
        });
        // Snapshot first: refreshing Chosen also changes its generated search input.
        controls.forEach(function (entry) { setDisabled(entry.control, true); });
        restoreControls = function () {
            controls.forEach(function (entry) { setDisabled(entry.control, entry.disabled); });
            root.removeAttribute('aria-busy');
        };
        root.setAttribute('aria-busy', 'true');
        status(root, instance.config.contextLoading, false);

        fetch(url.href, {credentials: 'same-origin', signal: controller.signal, cache: 'no-store'})
            .then(function (response) {
                if (!response.ok || !supported(new URL(response.url))) { throw new Error('Context unavailable'); }
                return response.text();
            })
            .then(function (html) {
                if (token !== sequence) { return; }
                var parsed = new DOMParser().parseFromString(html, 'text/html');
                var replacement = parsed.querySelector('.wpacu-pm-page--dashboard');
                if (!replacement) { throw new Error('Context unavailable'); }
                // Never execute scripts from an HTML response, including login/error responses.
                Array.prototype.forEach.call(replacement.querySelectorAll('script'), function (script) { script.remove(); });
                replacement = document.importNode(replacement, true);
                var focusSelector = '.wpacu-pm-page-picker [name="wpacu_post_type"], .wpacu-pm-page-picker [name="wpacu_taxonomy"]';
                var focusControl = root.querySelector(focusSelector);
                var shouldFocus = focusControl && (document.activeElement === focusControl
                    || (document.activeElement && document.activeElement.closest('.wpacu-taxonomy-picker')));
                instance.dispose();
                restoreControls();
                if (window.jQuery) { window.jQuery(root).replaceWith(replacement); }
                else { root.parentNode.replaceChild(replacement, root); }
                if (typeof index === 'number') { historyIndex = index; }
                else {
                    // The browser may already have moved Back while a previous fetch was pending.
                    var browserIndex = window.history.state && window.history.state.wpacuPmContextIndex;
                    historyIndex = (typeof browserIndex === 'number' ? browserIndex : historyIndex) + 1;
                    window.history.pushState(historyState(historyIndex), '', url.href);
                }
                activeUrl = url.href;
                instance.initialize();
                document.dispatchEvent(new CustomEvent('wpacu:page-context-loaded', {detail: replacement}));
                if (shouldFocus) {
                    var nextSelect = replacement.querySelector(focusSelector);
                    if (nextSelect) {
                        var widget = window.jQuery && window.jQuery(nextSelect).data('ui-selectmenu');
                        if (widget) { widget.button[0].focus(); }
                        else { nextSelect.focus(); }
                    }
                }
            })
            .catch(function (error) {
                if (token !== sequence || (error.name === 'AbortError' && !timedOut)) { return; }
                restoreControls();
                restorePicker(root);
                status(root, instance.config.contextError, true);
                var browserIndex = window.history.state && window.history.state.wpacuPmContextIndex;
                if (typeof browserIndex === 'number' && browserIndex !== historyIndex) {
                    restoringHistory = true;
                    window.history.go(historyIndex - browserIndex);
                }
            })
            .then(function () {
                window.clearTimeout(timeout);
                if (token === sequence) { request = null; }
            });
    }

    window.wpacuPluginsContextNavigation = {
        attach: function (instance) {
            current = instance;
            if (!historyInitialized) {
                historyInitialized = true;
                var storedIndex = window.history.state && window.history.state.wpacuPmContextIndex;
                if (typeof storedIndex === 'number') { historyIndex = storedIndex; }
                window.history.replaceState(historyState(historyIndex), '', window.location.href);
            }
        },
        change: function (picker, select) {
            if (!current || !window.fetch || !window.AbortController || !window.history.pushState) { return false; }
            if (restoringHistory) { restorePicker(current.root); return true; }
            var url = new URL(picker.action, window.location.href);
            url.search = new URLSearchParams(new FormData(picker)).toString();
            url.searchParams.delete('wpacu_target_id');
            if (!supported(url)) { return false; }
            if (url.href === activeUrl && !request) { return true; }
            navigate(url);
            return true;
        }
    };

    window.addEventListener('popstate', function (event) {
        if (restoringHistory) { restoringHistory = false; return; }
        if (!current) { return; }
        var index = event.state && event.state.wpacuPmContextIndex;
        var url = new URL(window.location.href);
        if (typeof index !== 'number' || !supported(url)) { return; }
        navigate(url, index);
    });
}());
