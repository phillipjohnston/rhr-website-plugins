/* Plugins Manager: contextual rules and native navigation, with optional Chosen enhancement. */
(function () {
    'use strict';
    function ready() {
        var config = window.wpacuPluginsByPage;
        if (!config) { return; }
        var contextRoot = document.querySelector('.wpacu-pm-page');
        if (contextRoot && contextRoot.dataset.wpacuContextInitialized) { return; }
        var disposeCallbacks = [];
        function listenPersistent(target, type, callback) {
            target.addEventListener(type, callback);
            disposeCallbacks.push(function () { target.removeEventListener(type, callback); });
        }
        var urlCheck = document.querySelector('[data-wpacu-page-url-check]');
        if (urlCheck && config.redirectAction) {
            var checkBody = new FormData();
            checkBody.append('action', config.redirectAction);
            checkBody.append('nonce', config.redirectNonce);
            checkBody.append('context', urlCheck.dataset.context);
            function showUnverifiedUrl() {
                urlCheck.querySelector('[data-redirect-unverified]').hidden = false;
                urlCheck.hidden = false;
            }
            fetch(config.ajaxUrl, {method: 'POST', credentials: 'same-origin', body: checkBody})
                .then(function (response) { if (!response.ok) { throw new Error('URL check failed'); } return response.json(); })
                .then(function (result) {
                    if (!result.success || !result.data) { throw new Error('URL check failed'); }
                    if (result.data.status === 'redirect') {
                        urlCheck.querySelector('[data-redirect-requested]').textContent = result.data.requested_url;
                        urlCheck.querySelector('[data-redirect-target]').textContent = result.data.redirected_url;
                        urlCheck.querySelector('[data-redirect-warning]').hidden = false;
                        urlCheck.hidden = false;
                    } else if (result.data.status !== 'ok') { showUnverifiedUrl(); }
                }).catch(showUnverifiedUrl);
        }
        var form = document.querySelector('.wpacu-pm-page-rules');
        if (document.querySelector('.wpacu-pm-editor-host') && !form) { return; }
        if (form && form.dataset.wpacuInitialized) { return; }
        if (contextRoot) { contextRoot.dataset.wpacuContextInitialized = '1'; }
        if (form) { form.dataset.wpacuInitialized = '1'; }
        var nativeEditor = form && form.dataset.nativeEditor === '1';
        var nativePayload;
        if (nativeEditor) {
            // One native POST field avoids adding hundreds of inputs alongside CSS/JS rules.
            Array.prototype.forEach.call(form.querySelectorAll('[name]'), function (input) {
                input.dataset.editorName = input.name;
                input.removeAttribute('name');
            });
            nativePayload = document.createElement('input');
            nativePayload.type = 'hidden'; nativePayload.name = 'wpacu_plugins_editor_payload';
            form.prepend(nativePayload);
        }
        var picker = document.querySelector('.wpacu-pm-page-picker');
        var selector = document.querySelector('.wpacu-pm-view-selector');
        var rows = form ? Array.prototype.slice.call(form.querySelectorAll('.wpacu-pm-page-plugin')) : [];
        var listLayout = document.querySelector('[data-wpacu-page-list-layout]');
        var list = form && form.querySelector('.wpacu-pm-page-list');
        var groups = list ? Array.prototype.slice.call(list.querySelectorAll('[data-wpacu-rule-group]')) : [];
        var expansionActions = document.querySelector('[data-wpacu-page-expansion-actions]');
        var expandAll = expansionActions && expansionActions.querySelector('[data-wpacu-page-expand-all]');
        var contractAll = expansionActions && expansionActions.querySelector('[data-wpacu-page-contract-all]');
        var expansionStatus = document.querySelector('[data-wpacu-page-expansion-status]');
        var expansionSaving = false;
        function refreshExpansionActions() {
            rows.forEach(function (row) {
                var toggle = row.querySelector('[data-wpacu-page-plugin-toggle]');
                if (toggle) { toggle.disabled = expansionSaving; }
            });
            if (!expandAll || !contractAll) { return; }
            var visibleRows = rows.filter(function (row) { return !row.hidden; });
            expandAll.disabled = expansionSaving || !visibleRows.some(function (row) { return row.classList.contains('is-contracted'); });
            contractAll.disabled = expansionSaving || !visibleRows.some(function (row) { return !row.classList.contains('is-contracted'); });
        }
        function setRowExpanded(row, expanded) {
            var toggle = row.querySelector('[data-wpacu-page-plugin-toggle]');
            var body = row.querySelector('.wpacu-pm-page-plugin-body');
            if (!toggle || !body) { return; }
            // Hide presentation only: all controls remain enabled and retain their values.
            body.hidden = !expanded;
            row.classList.toggle('is-contracted', !expanded);
            toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            toggle.querySelector('.dashicons').className = 'dashicons ' + (expanded ? 'dashicons-minus' : 'dashicons-plus-alt2');
        }
        function setExpansionBusy(button, busy) {
            if (!button) { return; }
            if (busy) { button.setAttribute('aria-busy', 'true'); }
            else { button.removeAttribute('aria-busy'); }
            var loader = button.querySelector('.wpacu_ajax_loader');
            if (loader) { loader.hidden = !busy; }
        }
        function saveExpansion(targetRows, expanded, bulkButton) {
            if (expansionSaving) { return; }
            var changes = targetRows.filter(function (row) { return row.classList.contains('is-contracted') === expanded; });
            if (!changes.length) { return; }
            changes.forEach(function (row) { setRowExpanded(row, expanded); });
            changes.forEach(function (row) { setExpansionBusy(row.querySelector('[data-wpacu-page-plugin-toggle]'), true); });
            setExpansionBusy(bulkButton, true);
            expansionSaving = true;
            refreshExpansionActions();
            if (expansionStatus) { expansionStatus.textContent = ''; expansionStatus.classList.remove('is-error'); }
            var request = new window.XMLHttpRequest(), completed = false;
            function finish(success) {
                if (completed) { return; }
                completed = true;
                if (!success) { changes.forEach(function (row) { setRowExpanded(row, !expanded); }); }
                changes.forEach(function (row) { setExpansionBusy(row.querySelector('[data-wpacu-page-plugin-toggle]'), false); });
                setExpansionBusy(bulkButton, false);
                expansionSaving = false;
                refreshExpansionActions();
                if (expansionStatus) {
                    expansionStatus.textContent = success ? '' : config.rowStateError;
                    expansionStatus.classList.toggle('is-error', !success);
                }
            }
            request.onreadystatechange = function () {
                if (request.readyState !== 4) { return; }
                var response;
                try { response = JSON.parse(request.responseText); } catch (error) { finish(false); return; }
                finish(request.status >= 200 && request.status < 300 && response && response.success === true
                    && response.data && response.data.updated === changes.length);
            };
            request.onerror = request.ontimeout = request.onabort = function () { finish(false); };
            try {
                request.open('POST', config.ajaxUrl, true);
                request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                request.timeout = 15000;
                var payload = 'action=' + encodeURIComponent(config.rowStateAction)
                    + '&wpacu_area_update_plugins_row_state=yes&wpacu_manage_plugins_in_area=front'
                    + '&wpacu_area_plugins_row_state=' + (expanded ? 'expanded' : 'contracted')
                    + '&wpacu_nonce=' + encodeURIComponent(config.rowStateNonce);
                changes.forEach(function (row) { payload += '&wpacu_area_plugins%5B%5D=' + encodeURIComponent(row.dataset.pluginPath); });
                request.send(payload);
            } catch (error) { finish(false); }
        }
        rows.forEach(function (row) {
            var toggle = row.querySelector('[data-wpacu-page-plugin-toggle]');
            if (!toggle) { return; }
            // Keep the native form usable when scripts are unavailable.
            setRowExpanded(row, toggle.getAttribute('aria-expanded') === 'true');
            toggle.hidden = false;
            toggle.addEventListener('click', function () {
                saveExpansion([row], toggle.getAttribute('aria-expanded') !== 'true');
            });
        });
        if (expandAll && contractAll && rows.length) {
            expansionActions.hidden = false;
            [expandAll, contractAll].forEach(function (button) {
                button.addEventListener('click', function () {
                    var expanded = button === expandAll;
                    saveExpansion(rows.filter(function (row) { return !row.hidden; }), expanded, button);
                    if (expanded) {
                        groups.forEach(function (group) { if (!group.hidden) { group.open = true; } });
                    }
                    refreshExpansionActions();
                });
            });
            refreshExpansionActions();
        }
        function stripeVisibleRows() {
            var containers = list ? [list].concat(Array.prototype.slice.call(list.querySelectorAll('[data-wpacu-group-plugins]'))) : [];
            containers.forEach(function (container) {
                var visible = Array.prototype.filter.call(container.children, function (row) { return row.classList.contains('wpacu-pm-page-plugin') && !row.hidden; });
                visible.forEach(function (row, index) {
                    row.classList.toggle('is-even', index % 2 === 1);
                    row.classList.toggle('is-first-row', index === 0);
                });
            });
        }
        function updateGroupCounts() {
            groups.forEach(function (group) {
                var count = Array.prototype.filter.call(group.querySelectorAll('.wpacu-pm-page-plugin'), function (row) { return !row.hidden; }).length;
                group.querySelector('[data-wpacu-group-count]').textContent = '(' + count + ')';
                group.nextElementSibling.hidden = count > 0 || listLayout.value !== 'by-unload-rules' || (!!filter && filter.value.trim() !== '');
                group.hidden = listLayout.value !== 'by-unload-rules' || count === 0;
            });
            stripeVisibleRows();
        }
        function organizeList() {
            if (!listLayout || !list) { return; }
            var grouped = listLayout.value === 'by-unload-rules';
            rows.forEach(function (row) {
                var target = grouped ? list.querySelector('[data-wpacu-rule-group="' + (row.dataset.hasUnloadRules === '1' ? 'with' : 'without') + '"] [data-wpacu-group-plugins]') : list;
                if (row.parentNode !== target) { target.appendChild(row); }
            });
            updateGroupCounts();
        }
        if (listLayout && list) {
            var savedListLayout = listLayout.value;
            var listStatus = document.querySelector('[data-wpacu-page-list-status]');
            listLayout.addEventListener('change', function () {
                if (listLayout.disabled || listLayout.value === savedListLayout) { return; }
                var selectedLayout = listLayout.value;
                organizeList();
                listLayout.disabled = true;
                if (listStatus) { listStatus.textContent = config.listSaving; }
                var request = new window.XMLHttpRequest();
                var completed = false;
                function finish(success) {
                    if (completed) { return; }
                    completed = true;
                    if (success) { savedListLayout = selectedLayout; }
                    else { listLayout.value = savedListLayout; organizeList(); }
                    listLayout.disabled = false;
                    if (listStatus) { listStatus.textContent = success ? config.listSaved : config.listSaveError; }
                }
                request.onreadystatechange = function () {
                    if (request.readyState === 4) { finish(request.status >= 200 && request.status < 300 && request.responseText.trim() === 'DONE'); }
                };
                request.onerror = request.ontimeout = request.onabort = function () { finish(false); };
                try {
                    request.open('POST', config.ajaxUrl, true);
                    request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
                    request.timeout = 15000;
                    request.send('action=' + encodeURIComponent(config.listSettingAction)
                        + '&wpacu_setting_key=plugins_manager_page_list_layout'
                        + '&wpacu_setting_value=' + encodeURIComponent(selectedLayout)
                        + '&wpacu_nonce=' + encodeURIComponent(config.listSettingNonce));
                } catch (error) { finish(false); }
            });
            organizeList();
        }
        var dirty = false;
        var leaving = false;
        var pageOption = form && form.querySelector('[name="wpacu_keep_plugins_loaded"]');
        var bypassOption = form && form.querySelector('[name="wpacu_pm_no_load"]');
        var loadingNotice = contextRoot && contextRoot.querySelector('.wpacu-pm-page-loading-notice');
        if (loadingNotice && pageOption) {
            loadingNotice.querySelector('a').addEventListener('click', function (event) {
                event.preventDefault();
                pageOption.closest('details').open = true;
                pageOption.focus({preventScroll: true});
                pageOption.scrollIntoView({block: 'center'});
            });
        }
        function rowChanged(row) {
            return Array.prototype.some.call(row.querySelectorAll('[data-initial]'), function (input) {
                if (input.type === 'checkbox') { return input.checked !== (input.dataset.initial === '1'); }
                if (input.tagName === 'SELECT') {
                    var values = Array.prototype.map.call(input.selectedOptions, function (option) { return option.value; }).sort();
                    return JSON.stringify(values) !== JSON.stringify(JSON.parse(input.dataset.initial).sort());
                }
                return input.value !== input.dataset.initial;
            });
        }
        function refresh() {
            var count = 0;
            rows.forEach(function (row) {
                var changed = rowChanged(row);
                row.classList.toggle('has-changes', changed);
                if (changed) { count++; }
                var unload = row.dataset.otherUnload === '1' || !!row.querySelector('[data-rule-action="unload"]:checked');
                var exception = !!row.querySelector('[data-rule-action="load"]:checked');
                var ruleCounts = {
                    unload: Number(row.dataset.otherUnloadCount || 0) + row.querySelectorAll('[data-rule-action="unload"]:checked').length,
                    load: Number(row.dataset.otherLoadCount || 0) + row.querySelectorAll('[data-rule-action="load"]:checked').length
                };
                var alwaysLoaded = ruleCounts.unload === 0 && ruleCounts.load === 0;
                var loadedStatus = row.querySelector('[data-wpacu-page-always-loaded]');
                if (loadedStatus) { loadedStatus.hidden = !alwaysLoaded; }
                Array.prototype.forEach.call(row.querySelectorAll('[data-wpacu-page-count]'), function (badge) {
                    var total = ruleCounts[badge.dataset.wpacuPageCount];
                    badge.dataset.count = total;
                    if (badge.closest('.wpacu-pm-page-plugin-title-line')) {
                        badge.hidden = alwaysLoaded || (badge.dataset.wpacuPageCount === 'load' && total === 0);
                    }
                    badge.textContent = (total === 1 ? badge.dataset.countSingular : badge.dataset.countPlural).replace('%d', total);
                });
                var matchingException = row.dataset.otherLoad === '1' || Array.prototype.some.call(row.querySelectorAll('[data-rule-action="load"]:checked'), function (input) {
                    var control = input.closest('.wpacu-pm-page-rule');
                    if (input.dataset.loadMatch === 'values') {
                        var matches = JSON.parse(input.dataset.matchValues || '[]');
                        return Array.prototype.some.call(control.querySelectorAll('select option:checked'), function (option) {
                            return matches.indexOf(option.value) !== -1;
                        });
                    }
                    if (input.dataset.loadMatch === 'saved-text') {
                        var text = control.querySelector('textarea');
                        return input.dataset.initialMatch === '1' && text.value.replace(/\r\n?/g, '\n') === text.dataset.initial.replace(/\r\n?/g, '\n');
                    }
                    return input.dataset.initialMatch === '1';
                });
                row.classList.toggle('has-unload-rule', unload && !matchingException);
                // Existing exceptions remain accessible even if their unload rule was removed.
                row.querySelector('.wpacu-pm-page-exceptions').hidden = !unload && !exception && !matchingException;
                Array.prototype.forEach.call(row.querySelectorAll('.wpacu-pm-page-rule-fields'), function (fields) {
                    var toggle = fields.parentNode.querySelector('input[type="checkbox"]');
                    fields.hidden = !toggle.checked;
                    toggle.setAttribute('aria-expanded', String(toggle.checked));
                });
            });
            if (bypassOption) {
                bypassOption.closest('li').classList.toggle('wpacu-page-option-selected', bypassOption.checked);
                if (pageOption) {
                    pageOption.closest('li').classList.toggle('wpacu-pm-option-paused', bypassOption.checked);
                    pageOption.closest('li').classList.toggle('wpacu-page-option-selected', pageOption.checked);
                }
            }
            var keepChanged = pageOption && pageOption.checked !== pageOption.defaultChecked;
            var optionChanged = keepChanged || (bypassOption && bypassOption.checked !== bypassOption.defaultChecked);
            if (loadingNotice && pageOption) {
                loadingNotice.hidden = !pageOption.checked || (bypassOption && bypassOption.checked);
                loadingNotice.querySelector('[data-saved-heading]').hidden = keepChanged;
                loadingNotice.querySelector('[data-pending-heading]').hidden = !keepChanged;
            }
            dirty = count > 0 || !!optionChanged;
            if (nativeEditor) {
                var payload = {wpacu_page_context: {}, wpacu_plugins_page: {}};
                Array.prototype.forEach.call(form.querySelectorAll('input[type="hidden"][data-editor-name]'), function (input) {
                    if (input.closest('.wpacu-pm-page-plugin')) { return; }
                    var name = input.dataset.editorName, contextKey = /^wpacu_page_context\[([a-z_]+)\]$/.exec(name);
                    if (contextKey) { payload.wpacu_page_context[contextKey[1]] = input.value; }
                    else { payload[name] = input.value; }
                });
                rows.forEach(function (row) {
                    if (!rowChanged(row)) { return; }
                    var controls = {};
                    Array.prototype.forEach.call(row.querySelectorAll('[data-rule-key]'), function (control) {
                        var toggle = control.querySelector('input[type="checkbox"]');
                        var entry = {initial: toggle.dataset.initial};
                        if (toggle.checked) { entry.enabled = '1'; }
                        var select = control.querySelector('select'), textarea = control.querySelector('textarea');
                        if (select) {
                            entry.initial_value = select.dataset.initial;
                            entry.values = Array.prototype.map.call(select.selectedOptions, function (option) { return option.value; });
                        } else if (textarea) { entry.initial_value = textarea.dataset.initial; entry.value = textarea.value; }
                        controls[control.dataset.ruleKey] = entry;
                    });
                    payload.wpacu_plugins_page[row.dataset.pluginPath] = {controls: controls};
                });
                nativePayload.value = JSON.stringify(payload);
            }
            if (form) {
                var status = form.querySelector('[data-wpacu-page-save-status]');
                if (status) {
                    status.textContent = count ? config.changed.replace('%d', count) : '(0) ' + config.saved;
                    if (optionChanged) { status.textContent = (count ? status.textContent + ' · ' : '') + config.optionChanged; }
                    var summary = status.closest('.wpacu-save-summary');
                    if (summary) { summary.classList.toggle('has-unsaved-changes', dirty); }
                }
            }
        }
        function allowNavigation() {
            if (dirty && !window.confirm(config.unsaved)) { return false; }
            leaving = true;
            return true;
        }
        Array.prototype.forEach.call(document.querySelectorAll('[data-wpacu-manager-tab]'), function (link) {
            link.addEventListener('click', function (event) {
                if (!allowNavigation()) { event.preventDefault(); }
            });
        });
        listenPersistent(window, 'beforeunload', function (event) {
            if (dirty && !leaving) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
        // Reuse the legacy comparison for view switches. Its existing layout picker
        // owns its confirmation; do not add another beforeunload warning to that flow.
        if (selector) {
            var legacy = document.querySelector('#wpacu-plugins-load-manager-wrap form.wpacu_settings_form');
            var viewSelect = selector.querySelector('[data-wpacu-view-select]');
            var currentView = viewSelect ? viewSelect.value : '';
            var viewLoading = document.querySelector('.wpacu-pm-view-loading');
            var switchingView = false;
            function restoreView() {
                if (viewSelect) { viewSelect.value = currentView; viewSelect.disabled = false; }
                if (viewLoading) { viewLoading.hidden = true; }
                selector.removeAttribute('aria-busy');
                switchingView = false;
                leaving = false;
            }
            listenPersistent(selector, 'submit', function (event) {
                if (switchingView) { event.preventDefault(); return; }
                if (legacy && typeof legacy.wpacuHasUnsavedRuleChanges === 'function'
                    && legacy.wpacuHasUnsavedRuleChanges() && !window.confirm(config.unsaved)) {
                    event.preventDefault();
                    restoreView();
                    return;
                }
                if (!allowNavigation()) { event.preventDefault(); restoreView(); return; }
                switchingView = true;
                selector.setAttribute('aria-busy', 'true');
                if (viewLoading) { viewLoading.hidden = false; }
            });
            if (viewSelect) {
                listenPersistent(viewSelect, 'change', function () {
                    if (viewSelect.value === currentView) { return; }
                    // Submit through the existing nonce-protected preference handler,
                    // including the same unsaved-change checks as a manual submit.
                    if (typeof selector.requestSubmit === 'function') { selector.requestSubmit(); }
                    else if (selector.dispatchEvent(new Event('submit', {bubbles: true, cancelable: true}))) {
                        selector.submit();
                    }
                });
                listenPersistent(window, 'pageshow', restoreView);
            }
        }
        if (form) {
            form.addEventListener('change', refresh);
            form.addEventListener('input', refresh);
            form.addEventListener('click', function (event) {
                var card = event.target.closest('.wpacu-pm-page-rule');
                if (!card || event.defaultPrevented
                    || event.target.closest('label, input, select, textarea, button, a, .wpacu-pm-page-rule-fields')) { return; }
                var toggle = card.querySelector('label > input[type="checkbox"]');
                if (!toggle || toggle.matches(':disabled')) { return; }
                toggle.focus();
                toggle.click();
            });
            Array.prototype.forEach.call(form.querySelectorAll('.wpacu-pm-page-plugin-icon img'), function (img) {
                function fallback() { img.hidden = true; }
                img.addEventListener('error', fallback);
                if (img.complete && !img.naturalWidth) { fallback(); }
            });
            // Enhance only our own controls; the legacy rule handlers must not alter this form.
            if (config.enhanced && window.jQuery && window.jQuery.fn.chosen) {
                var roleSelects = window.jQuery(form).find('[data-rule-select="roles"], [data-rule-select="terms"], [data-rule-select="taxonomies"]');
                if (typeof window.wpacuInitChosen === 'function') {
                    window.wpacuInitChosen(roleSelects, {width: '100%'});
                } else {
                    roleSelects.chosen({width: '100%'});
                }
                roleSelects.on('change', refresh);
                // Chosen can initialize before a rule expands or its panel becomes visible.
                // Re-measure only the search field; updating the whole widget would reset typing.
                if (window.ResizeObserver) {
                    var chosenWidths = new WeakMap();
                    var chosenResize = new ResizeObserver(function (entries) {
                        entries.forEach(function (entry) {
                            var width = entry.contentRect.width;
                            if (chosenWidths.get(entry.target) === width) { return; }
                            chosenWidths.set(entry.target, width);
                            if (width > 0) {
                                var instance = window.jQuery(entry.target.previousElementSibling).data('chosen');
                                if (instance) { instance.search_field_scale(); }
                            }
                        });
                    });
                    disposeCallbacks.push(function () { chosenResize.disconnect(); });
                    roleSelects.each(function () {
                        var instance = window.jQuery(this).data('chosen');
                        if (instance) { chosenResize.observe(instance.container[0]); }
                    });
                }
            }
            // Both Chosen and native controls use the existing paginated term endpoint.
                Array.prototype.forEach.call(form.querySelectorAll('.wpacu-pm-page-term-search'), function (search) {
                    search.hidden = false;
                    var status = search.querySelector('[role="status"]');
                    var select = search.parentNode.querySelector('select[data-rule-select="terms"]');
                    var chosen = config.enhanced && window.jQuery ? window.jQuery(select).data('chosen') : null;
                    var input = chosen ? chosen.search_field[0] : search.querySelector('input');
                    var results = search.querySelector('ul'), timer, sequence = 0, controller;
                    var keyword = '', nextPage = 1;
                    function optionData(option) {
                        return {value: option.value, text: option.text,
                            group: option.parentNode.tagName === 'OPTGROUP' ? option.parentNode.label : null};
                    }
                    var initialOptions = Array.prototype.map.call(select.options, optionData);
                    var more = document.createElement('button');
                    more.type = 'button'; more.className = 'button-link'; more.hidden = true;
                    more.textContent = config.moreTermsButton;
                    search.appendChild(more);
                    if (chosen) { search.querySelector('label').hidden = true; results.hidden = true; }
                    function updateChosen(query) {
                        if (!chosen) { return; }
                        window.jQuery(select).trigger('chosen:updated');
                        chosen.search_field.val(query);
                        chosen.winnow_results();
                    }
                    function removeCandidates() {
                        Array.prototype.slice.call(select.options).forEach(function (option) {
                            if (!option.selected) { option.remove(); }
                        });
                        Array.prototype.slice.call(select.querySelectorAll('optgroup')).forEach(function (group) {
                            if (!group.children.length) { group.remove(); }
                        });
                    }
                    function findOption(value) {
                        return Array.prototype.find.call(select.options, function (option) { return option.value === String(value); });
                    }
                    function optionGroup(label) {
                        if (label === null) { return select; }
                        var group = Array.prototype.find.call(select.querySelectorAll('optgroup'), function (entry) { return entry.label === label; });
                        if (!group) {
                            group = document.createElement('optgroup'); group.label = label; select.appendChild(group);
                        }
                        return group;
                    }
                    input.addEventListener('keydown', function (event) {
                        if (!chosen && event.key === 'Enter') { event.preventDefault(); }
                    });
                    function runSearch(page, current) {
                        controller = new AbortController();
                        var query = keyword;
                        status.textContent = config.searching; more.disabled = true;
                        fetch(config.ajaxUrl + '?' + new URLSearchParams({
                                action: config.termAction, wpacu_security: config.termNonce,
                                keyword: query, page_number: page, post_type: select.dataset.postType || ''
                            }), {credentials: 'same-origin', signal: controller.signal})
                                .then(function (response) { if (!response.ok) { throw new Error('Search failed'); } return response.json(); })
                                .then(function (data) {
                                    if (current !== sequence) { return; }
                                    if (page === 1) {
                                        results.textContent = '';
                                        if (chosen) { removeCandidates(); }
                                    }
                                    var count = 0;
                                    (data.results || []).forEach(function (group) {
                                        (group.children || []).forEach(function (item) {
                                            count++;
                                            if (chosen) {
                                                if (!findOption(item.id)) {
                                                    optionGroup(group.chosen_label || group.text).appendChild(new Option(item.chosen_text || item.text, String(item.id)));
                                                }
                                                return;
                                            }
                                            var li = document.createElement('li'), button = document.createElement('button');
                                            button.type = 'button'; button.className = 'button-link';
                                            button.textContent = item.selection_text || group.text + ': ' + item.text;
                                            button.addEventListener('click', function () {
                                                var option = findOption(item.id);
                                                if (!option) { option = new Option(button.textContent, item.id); select.add(option); }
                                                option.selected = true;
                                                select.dispatchEvent(new Event('change', {bubbles: true}));
                                            });
                                            li.appendChild(button); results.appendChild(li);
                                        });
                                    });
                                    nextPage = page + 1;
                                    more.hidden = !(data.pagination && data.pagination.more);
                                    more.disabled = false;
                                    status.textContent = count || page > 1 ? '' : config.empty;
                                    if (page > 1 && chosen) { window.jQuery(select).trigger('chosen:open'); }
                                    updateChosen(query);
                                })
                                .catch(function (error) {
                                    if (current === sequence && error.name !== 'AbortError') {
                                        status.textContent = config.error; more.disabled = false;
                                    }
                                });
                    }
                    input.addEventListener('input', function () {
                        clearTimeout(timer);
                        if (controller) { controller.abort(); }
                        var current = ++sequence;
                        keyword = input.value.trim(); nextPage = 1;
                        results.textContent = ''; more.hidden = true;
                        if (!keyword) {
                            status.textContent = '';
                            if (chosen) {
                                var selectedOptions = Array.prototype.map.call(select.selectedOptions, optionData);
                                var selectedIds = selectedOptions.map(function (option) { return option.value; });
                                select.textContent = '';
                                initialOptions.concat(selectedOptions).forEach(function (option) {
                                    if (!findOption(option.value)) {
                                        optionGroup(option.group).appendChild(new Option(option.text, option.value, false, selectedIds.indexOf(option.value) !== -1));
                                    }
                                });
                                updateChosen('');
                            }
                            return;
                        }
                        timer = setTimeout(function () { runSearch(1, current); }, 250);
                    });
                    more.addEventListener('click', function () { runSearch(nextPage, sequence); });
                });
            if (nativeEditor) {
                form.wpacuSaveSnapshot = function () {
                    return Array.prototype.map.call(form.querySelectorAll('[data-initial]'), function (input) {
                        var value = input.type === 'checkbox' ? (input.checked ? '1' : '0')
                            : (input.tagName === 'SELECT' ? JSON.stringify(Array.prototype.map.call(input.selectedOptions, function (o) { return o.value; })) : input.value);
                        return {input: input, value: value};
                    });
                };
                form.wpacuAcceptSave = function (snapshot) {
                    snapshot.forEach(function (entry) {
                        entry.input.dataset.initial = entry.value;
                        var control = entry.input.closest('.wpacu-pm-page-rule');
                        var key = entry.input.type === 'checkbox' ? '[initial]' : '[initial_value]';
                        var initial = Array.prototype.find.call(control.querySelectorAll('input[type="hidden"]'), function (input) {
                            return (input.dataset.editorName || input.name).slice(-key.length) === key;
                        });
                        if (initial) { initial.value = entry.value; }
                    });
                    refresh();
                    organizeList();
                };
                // Classic Editor submits its surrounding post form.
                document.addEventListener('submit', function (event) {
                    if (event.target.contains(form)) { leaving = true; }
                });
            } else { form.addEventListener('submit', function () {
                leaving = true;
                // Submit only edited rows, avoiding max_input_vars on large plugin lists.
                rows.forEach(function (row) {
                    if (!rowChanged(row)) {
                        Array.prototype.forEach.call(row.querySelectorAll('input, select, textarea'), function (input) { input.disabled = true; });
                    }
                });
                var button = form.querySelector('button[type="submit"]');
                button.disabled = true;
                button.textContent = config.saving;

                var savingIcon = form.querySelector('[data-wpacu-save-spinner]');

                if (savingIcon) {
                    savingIcon.hidden = false;
                    button.setAttribute('aria-busy', 'true');
                }
            }); }
            var filter = document.querySelector('[data-wpacu-page-plugin-filter]');
            if (filter) {
                function highlightMatch(element, term) {
                    var text = element.textContent, normalized = text.toLowerCase();
                    var fragment = document.createDocumentFragment(), offset = 0, index;
                    while (term && (index = normalized.indexOf(term, offset)) !== -1) {
                        fragment.appendChild(document.createTextNode(text.slice(offset, index)));
                        var match = document.createElement('span');
                        match.className = 'wpacu-pm-search-match';
                        match.textContent = text.slice(index, index + term.length);
                        fragment.appendChild(match);
                        offset = index + term.length;
                    }
                    fragment.appendChild(document.createTextNode(text.slice(offset)));
                    element.textContent = '';
                    element.appendChild(fragment);
                }
                filter.addEventListener('input', function () {
                    var term = filter.value.trim().toLowerCase(), visible = 0;
                    rows.forEach(function (row) {
                        row.hidden = row.dataset.pluginSearch.indexOf(term) === -1;
                        if (!row.hidden) { visible++; }
                        Array.prototype.forEach.call(row.querySelectorAll('.wpacu-pm-page-plugin-name, .wpacu-pm-page-plugin-title code'), function (element) {
                            highlightMatch(element, row.hidden ? '' : term);
                        });
                    });
                    form.querySelector('.wpacu-pm-page-no-plugins').hidden = visible > 0;
                    updateGroupCounts();
                    refreshExpansionActions();
                });
            }
            refresh();
        }
        if (picker) {
            picker.addEventListener('submit', function (event) {
                if (!allowNavigation()) { event.preventDefault(); }
            });
            Array.prototype.forEach.call(picker.querySelectorAll('[data-wpacu-page-context]'), function (select) {
                select.addEventListener('change', function () {
                    if ((select.name === 'wpacu_post_type' || select.name === 'wpacu_taxonomy') && window.wpacuPluginsContextNavigation
                        && window.wpacuPluginsContextNavigation.change(picker, select)) {
                        return;
                    }
                    if (!allowNavigation()) {
                        Array.prototype.forEach.call(select.options, function (option) { option.selected = option.defaultSelected; });
                        return;
                    }
                    var target = picker.querySelector('[name="wpacu_target_id"]');
                    if (target) { target.value = ''; }
                    picker.submit();
                });
            });
            var search = picker.querySelector('.wpacu-pm-page-search');
            if (search) {
                var keyword = search.querySelector('#wpacu-pm-page-keyword');
                var results = search.querySelector('.wpacu-pm-page-results');
                var status = search.querySelector('[role="status"]');
                var autocomplete = (search.classList.contains('wpacu-pm-page-taxonomy-search') || search.classList.contains('wpacu-pm-page-author-search') || search.classList.contains('wpacu-pm-page-singular-search'))
                    && window.jQuery && window.jQuery.fn.autocomplete;
                var timer, sequence = 0, controller;
                disposeCallbacks.push(function () {
                    clearTimeout(timer);
                    ++sequence;
                    if (controller) { controller.abort(); }
                });
                function plainLabel(item) {
                    var label = document.createElement('template');
                    label.innerHTML = String(item.label || '');
                    return label.content.textContent;
                }
                function selectEntry(item) {
                    if (!allowNavigation()) { return false; }
                    picker.querySelector('[name="wpacu_target_id"]').value = item.id;
                    var loading = picker.parentNode.querySelector('[data-wpacu-page-selection-loading]');
                    if (loading) {
                        picker.hidden = true;
                        loading.hidden = false;
                    }
                    picker.submit();
                    return false;
                }
                function runSearch(browse, response) {
                    var current = ++sequence;
                    if (controller) { controller.abort(); }
                    results.textContent = '';
                    if (!browse && !keyword.value.trim()) {
                        status.textContent = '';
                        if (response) { response([]); }
                        return;
                    }
                    controller = new AbortController();
                    status.textContent = config.searching;
                    var body = new URLSearchParams();
                    body.set('action', config.action);
                    body.set('wpacu_security', config.nonce);
                    body.set('wpacu_search', JSON.stringify({
                        context_type: search.dataset.searchType,
                        context_value: search.dataset.searchValue,
                        keyword: keyword.value.trim(),
                        show_all: browse ? 1 : 0,
                        show_all_limit: keyword.dataset.wpacuShowAllLimit || ''
                    }));
                    fetch(config.ajaxUrl, {method: 'POST', credentials: 'same-origin', body: body, signal: controller.signal})
                        .then(function (response) { if (!response.ok) { throw new Error('Search failed'); } return response.text(); })
                        .then(function (body) { return body.trim() === 'no_results' ? [] : JSON.parse(body); })
                        .then(function (items) {
                            if (current !== sequence) { if (response) { response([]); } return; }
                            if (!Array.isArray(items)) {
                                if (items === 'no_results') { items = []; } else { throw new Error('Invalid results'); }
                            }
                            status.textContent = items.length ? '' : config.empty;
                            if (response) {
                                response(items.filter(function (item) { return !!item.id; }).map(function (item) {
                                    return {id: item.id, label: plainLabel(item), value: plainLabel(item), link: item.link || ''};
                                }));
                                return;
                            }
                            items.forEach(function (item) {
                                if (!item.id) { return; }
                                var li = document.createElement('li');
                                var button = document.createElement('button');
                                button.type = 'button';
                                // The shared search endpoint adds icon markup to labels
                                // (e.g. Homepage / Private). Read it in an inert template,
                                // then render text only, including decoded title entities.
                                button.textContent = plainLabel(item);
                                button.addEventListener('click', function () {
                                    selectEntry(item);
                                });
                                li.appendChild(button);
                                results.appendChild(li);
                            });
                        })
                        .catch(function (error) {
                            if (error.name !== 'AbortError' && current === sequence) { status.textContent = config.error; }
                            if (response) { response([]); }
                        });
                }
                if (autocomplete) {
                    var $keyword = window.jQuery(keyword);
                    $keyword.autocomplete({
                        minLength: 0,
                        delay: 250,
                        source: function (request, response) {
                            runSearch(keyword.dataset.wpacuShowAllOnFocus === '1', response);
                        },
                        select: function (event, ui) { return selectEntry(ui.item); },
                        close: function () { keyword.value = ''; }
                    });
                    $keyword.autocomplete('widget').addClass('wpacu-pm-taxonomy-autocomplete');
                    $keyword.data('ui-autocomplete')._renderItem = function (ul, item) {
                        var displayUrl = String(item.link || '');
                        try { displayUrl = decodeURI(displayUrl); } catch (error) { /* Keep malformed URLs readable as supplied. */ }
                        var $label = window.jQuery('<div>').text(item.label);
                        window.jQuery('<span>').addClass('wpacu-pm-taxonomy-result-url').text(displayUrl).appendTo($label);
                        return window.jQuery('<li>').append($label).appendTo(ul);
                    };
                    keyword.addEventListener('focus', function () {
                        if (keyword.dataset.wpacuShowAllOnFocus === '1' && !keyword.value) {
                            $keyword.autocomplete('search', '');
                        }
                    });
                }
                keyword.addEventListener('input', function () {
                    clearTimeout(timer);
                    ++sequence; // Ignore an old response even during the debounce interval.
                    if (controller) { controller.abort(); }
                    if (!autocomplete) { timer = setTimeout(function () { runSearch(false); }, 250); }
                });
                keyword.addEventListener('keydown', function (event) {
                    if (autocomplete) {
                        if (event.key === 'Enter') { event.preventDefault(); }
                        return;
                    }
                    if (event.key === 'Enter') { event.preventDefault(); clearTimeout(timer); runSearch(false); }
                    if (event.key === 'ArrowDown' && results.querySelector('button')) { event.preventDefault(); results.querySelector('button').focus(); }
                    if (event.key === 'Escape') { results.textContent = ''; }
                });
                var browseButton = search.querySelector('[data-wpacu-page-browse]');
                if (browseButton) { browseButton.addEventListener('click', function () { clearTimeout(timer); runSearch(true); }); }
            }
        }
        // Back/forward cache can restore disabled controls from a submitted page.
        listenPersistent(window, 'pageshow', function (event) {
            if (event.persisted) { window.location.reload(); }
        });
        var dashboardArea = document.querySelector('.wpacu-pm-page--dashboard');
        if (dashboardArea) {
            if (!nativeEditor && window.wpacuPluginsContextNavigation) {
                window.wpacuPluginsContextNavigation.attach({
                    root: dashboardArea,
                    config: config,
                    allow: function () {
                        refresh();
                        leaving = false;
                        if (!dirty) { return true; }
                        if (!window.wpacuSwal || typeof window.wpacuSwal.fire !== 'function') {
                            return window.confirm(config.contextUnsaved);
                        }
                        return window.wpacuSwal.fire({
                            icon: 'warning',
                            width: '760px',
                            titleText: config.contextUnsavedTitle,
                            text: config.contextUnsaved,
                            showCancelButton: true,
                            confirmButtonText: config.contextContinue,
                            cancelButtonText: config.contextStay,
                            focusCancel: true,
                            reverseButtons: true,
                            allowOutsideClick: false
                        }).then(function (result) { return result.isConfirmed === true; });
                    },
                    dispose: function () {
                        disposeCallbacks.forEach(function (dispose) { dispose(); });
                        if (window.jQuery) {
                            var $root = window.jQuery(dashboardArea);
                            $root.find('input.ui-autocomplete-input').each(function () { window.jQuery(this).autocomplete('destroy'); });
                            $root.find('select').each(function () {
                                var $select = window.jQuery(this);
                                if ($select.data('chosen')) { $select.chosen('destroy'); }
                                if ($select.data('ui-selectmenu')) { $select.selectmenu('destroy'); }
                            });
                        }
                    },
                    initialize: ready
                });
            }
            dashboardArea.dataset.wpacuReady = '1';
            dashboardArea.dispatchEvent(new Event('wpacu:plugins-by-page-ready'));
        }
    }
    document.addEventListener('wpacu:plugins-editor-loaded', ready);
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', ready); } else { ready(); }
}());
