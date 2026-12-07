(function (window, document) {
    'use strict';

    var config = window.wpacuPluginsManagerLayout || {};
    var validLayouts = config.validLayouts || [];
    var layoutUrls = config.layoutUrls || {};

    function isValidLayout(layoutSlug) {
        return validLayouts.indexOf(layoutSlug) !== -1;
    }

    function getLayoutUrl(layoutSlug, selectElement) {
        if (layoutUrls[layoutSlug]) {
            return layoutUrls[layoutSlug];
        }

        if (selectElement) {
            var option = selectElement.querySelector('option[value="' + layoutSlug + '"]');

            if (option) {
                return option.getAttribute('data-wpacu-layout-url') || '';
            }
        }

        return '';
    }

    function highlightSearchText(element, searchTerm) {
        if ( ! element) {
            return;
        }

        if (typeof element.wpacuSearchOriginalText !== 'string') {
            element.wpacuSearchOriginalText = element.textContent || '';
        }

        var originalText = element.wpacuSearchOriginalText;
        var normalizedText = originalText.toLowerCase();
        var normalizedTerm = String(searchTerm || '').toLowerCase();

        while (element.firstChild) {
            element.removeChild(element.firstChild);
        }

        if (normalizedTerm === '') {
            element.appendChild(document.createTextNode(originalText));
            return;
        }

        var currentIndex = 0;
        var matchIndex = normalizedText.indexOf(normalizedTerm, currentIndex);

        while (matchIndex !== -1) {
            if (matchIndex > currentIndex) {
                element.appendChild(document.createTextNode(originalText.slice(currentIndex, matchIndex)));
            }

            var match = document.createElement('span');
            match.className = 'wpacu-pm-search-match';
            match.textContent = originalText.slice(matchIndex, matchIndex + normalizedTerm.length);
            element.appendChild(match);

            currentIndex = matchIndex + normalizedTerm.length;
            matchIndex = normalizedText.indexOf(normalizedTerm, currentIndex);
        }

        if (currentIndex < originalText.length) {
            element.appendChild(document.createTextNode(originalText.slice(currentIndex)));
        }
    }

    function onReady(callback) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', callback);
            return;
        }

        callback();
    }

    function isIgnoredFormControl(element) {
        if ( ! element || ! element.name) {
            return true;
        }

        var type = (element.type || '').toLowerCase();
        var ignoredNames = {
            wpacu_plugin_manager_nonce: true,
            _wp_http_referer: true,
            wpacu_plugins_manager_submit: true
        };

        return type === 'submit'
            || type === 'button'
            || type === 'reset'
            || type === 'file'
            || Boolean(ignoredNames[element.name]);
    }

    /**
     * Build a logical JSON-compatible snapshot grouped by field name.
     *
     * Grouping array fields by name means changing a modal selection counts as
     * one unsaved field, rather than one change for every selected ID. Disabled
     * values are deliberately included: enabling a rule should not manufacture
     * extra differences merely because its associated control became enabled.
     */
    function getFormState(form) {
        var state = {};
        var dependentSelectionRuleSelector = [
            '.wpacu_plugin_unload_via_post_tax_term',
            '.wpacu_plugin_load_via_post_tax_term',
            '.wpacu_plugin_unload_via_tax_term',
            '.wpacu_plugin_load_via_tax_term',
            '.wpacu_plugin_unload_via_tax',
            '.wpacu_plugin_load_via_tax',
            '.wpacu_plugin_unload_via_archive',
            '.wpacu_plugin_load_via_archive',
            '.wpacu_plugin_unload_via_author_archive',
            '.wpacu_plugin_load_via_author_archive',
            '.wpacu_plugin_unload_via_post',
            '.wpacu_plugin_load_via_post',
            '.wpacu_plugin_unload_via_post_type',
            '.wpacu_plugin_load_via_post_type',
            '.wpacu_plugin_unload_logged_in_via_role',
            '.wpacu_plugin_load_logged_in_via_role'
        ].join(', ');

        if ( ! form || ! form.elements) {
            return state;
        }

        var elements = form.elements;
        var i;

        for (i = 0; i < elements.length; i++) {
            var element = elements[i];

            if (isIgnoredFormControl(element)) {
                continue;
            }

            var name = element.name;
            var type = (element.type || '').toLowerCase();

            // A RegEx checkbox and its textarea describe one rule. Keep them
            // out of the raw field snapshot and add one normalized value below.
            if (
                element.classList
                && (
                    element.classList.contains('wpacu_regex_rule_textarea')
                    || element.classList.contains('wpacu_plugin_unload_regex_option')
                    || element.classList.contains('wpacu_plugin_load_exception_regex_option')
                    || element.matches(dependentSelectionRuleSelector)
                )
            ) {
                continue;
            }

            if (/\[(?:(?:unload|load)_via_(?:(?:post_)?tax_term|post_type|post|tax|archive|author_archive)|(?:unload|load)_logged_in_via_role)\]\[values\]\[\]$/.test(name)) {
                continue;
            }

            if ( ! state[name]) {
                state[name] = [];
            }

            if (type === 'checkbox' || type === 'radio') {
                if (element.checked) {
                    state[name].push(String(element.value));
                }

                continue;
            }

            if (type === 'select-multiple') {
                var optionIndex;

                for (optionIndex = 0; optionIndex < element.options.length; optionIndex++) {
                    if (element.options[optionIndex].selected) {
                        state[name].push(String(element.options[optionIndex].value));
                    }
                }

                continue;
            }

            state[name].push(String(element.value));
        }

        Object.keys(state).forEach(function (name) {
            state[name].sort();
        });

        var regexTextareas = form.querySelectorAll('textarea.wpacu_regex_rule_textarea[name]');

        for (i = 0; i < regexTextareas.length; i++) {
            var textarea = regexTextareas[i];
            var row = textarea.closest('[data-wpacu-layout-plugin-row]');
            var isUnloadRule = textarea.classList.contains('wpacu_regex_unload_rule_textarea');
            var checkboxSelector = isUnloadRule
                ? '.wpacu_plugin_unload_regex_option'
                : '.wpacu_plugin_load_exception_regex_option';
            var checkbox = row ? row.querySelector(checkboxSelector) : null;
            var regexValue = String(textarea.value || '').trim();
            var enabled = Boolean(checkbox && checkbox.checked && regexValue !== '');

            state['wpacu-logical-regex:' + textarea.name] = [enabled ? '1' : '0', regexValue];
        }

        var dependentRuleCheckboxes = form.querySelectorAll(dependentSelectionRuleSelector);

        for (i = 0; i < dependentRuleCheckboxes.length; i++) {
            var ruleCheckbox = dependentRuleCheckboxes[i];
            var ruleRow = ruleCheckbox.closest('[data-wpacu-layout-plugin-row]');
            var ruleKey = String(ruleCheckbox.value || '');
            var selectedValues = [];

            if (ruleRow && ruleKey !== '') {
                var ruleValueControls = ruleRow.querySelectorAll('[name]');
                var valueIndex;

                for (valueIndex = 0; valueIndex < ruleValueControls.length; valueIndex++) {
                    var valueControl = ruleValueControls[valueIndex];

                    if (valueControl.name.indexOf('[' + ruleKey + '][values]') === -1) {
                        continue;
                    }

                    if ((valueControl.type || '').toLowerCase() === 'select-multiple') {
                        var selectedOptionIndex;

                        for (selectedOptionIndex = 0; selectedOptionIndex < valueControl.options.length; selectedOptionIndex++) {
                            if (valueControl.options[selectedOptionIndex].selected) {
                                selectedValues.push(String(valueControl.options[selectedOptionIndex].value));
                            }
                        }
                    } else {
                        selectedValues.push(String(valueControl.value));
                    }
                }
            }

            selectedValues = selectedValues.filter(function (value) {
                return value !== '';
            }).sort();

            state['wpacu-logical-selection:' + ruleCheckbox.name + ':' + ruleKey] = [
                ruleCheckbox.checked && selectedValues.length > 0 ? '1' : '0'
            ].concat(selectedValues);
        }

        return state;
    }

    function initFloatingSaveDock(dock, container) {
        if ( ! dock || ! container) {
            return function () {};
        }

        var placeholder = document.createElement('div');
        var frameRequested = false;
        placeholder.className = 'wpacu-pm-save-dock-placeholder';
        dock.parentNode.insertBefore(placeholder, dock);

        function refreshDockPosition() {
            frameRequested = false;

            if (window.innerWidth <= 782) {
                dock.classList.remove('is-floating');
                placeholder.style.height = '';
                return;
            }

            var dockHeight = dock.offsetHeight;
            var naturalTop = placeholder.getBoundingClientRect().top;
            var unsavedSummary = dock.querySelector('.wpacu-pm-unsaved-summary');
            var hasUnsavedChanges = Boolean(
                unsavedSummary && unsavedSummary.classList.contains('has-unsaved-changes')
            );
            var shouldFloat = hasUnsavedChanges
                && naturalTop > window.innerHeight - dockHeight - 10;

            if (shouldFloat) {
                var containerRect = container.getBoundingClientRect();
                placeholder.style.height = dockHeight + 'px';
                dock.style.setProperty('--wpacu-save-dock-left', Math.max(containerRect.left, 0) + 'px');
                dock.style.setProperty('--wpacu-save-dock-width', Math.min(containerRect.width, window.innerWidth - Math.max(containerRect.left, 0)) + 'px');
                dock.classList.add('is-floating');
            } else {
                dock.classList.remove('is-floating');
                placeholder.style.height = '';
            }
        }

        function scheduleDockPositionRefresh() {
            if (frameRequested) {
                return;
            }

            frameRequested = true;
            window.requestAnimationFrame(refreshDockPosition);
        }

        window.addEventListener('scroll', scheduleDockPositionRefresh, { passive: true });
        window.addEventListener('resize', scheduleDockPositionRefresh);
        refreshDockPosition();

        return scheduleDockPositionRefresh;
    }

    function countChangedFields(initialState, currentState) {
        var keys = {};
        var changed = 0;

        Object.keys(initialState || {}).forEach(function (key) {
            keys[key] = true;
        });
        Object.keys(currentState || {}).forEach(function (key) {
            keys[key] = true;
        });

        Object.keys(keys).forEach(function (key) {
            var initialValue = initialState[key] || [];
            var currentValue = currentState[key] || [];

            if (JSON.stringify(initialValue) !== JSON.stringify(currentValue)) {
                changed++;
            }
        });

        return changed;
    }

    function setCountLabel(element, count) {
        if ( ! element) {
            return;
        }

        var singular = element.getAttribute('data-wpacu-count-singular') || '';
        var plural = element.getAttribute('data-wpacu-count-plural') || singular;

        element.textContent = count + ' ' + (count === 1 ? singular : plural);
        element.setAttribute('data-count', count);
    }

    function refreshPluginStatus(row, unloadCount, loadCount) {
        if ( ! row) {
            return;
        }

        var alwaysLoadedStatus = row.querySelector('[data-wpacu-layout-always-loaded-status]');
        var unloadBadge = row.querySelector('[data-wpacu-layout-header-count="unload"]');
        var loadBadge = row.querySelector('[data-wpacu-layout-header-count="load"]');
        var isAlwaysLoaded = unloadCount === 0 && loadCount === 0;

        setCountLabel(unloadBadge, unloadCount);
        setCountLabel(loadBadge, loadCount);

        if (alwaysLoadedStatus) {
            alwaysLoadedStatus.hidden = ! isAlwaysLoaded;
        }

        if (unloadBadge) {
            unloadBadge.hidden = isAlwaysLoaded;
        }

        if (loadBadge) {
            loadBadge.hidden = loadCount === 0;
        }
    }

    function refreshPluginRow(row) {
        if ( ! row) {
            return;
        }

        var unloadInputs = row.querySelectorAll(
            '.wpacu_plugin_unload_rules_options_wrap input.wpacu_plugin_unload_rule_input:checked'
        );
        var loadInputs = row.querySelectorAll(
            '.wpacu_plugin_load_exception_options_wrap input.wpacu_plugin_load_rule_input:checked'
        );

        refreshPluginStatus(row, unloadInputs.length, loadInputs.length);
    }

    function refreshPluginRowByPath(root, pluginPath) {
        if ( ! root || ! pluginPath) {
            return;
        }

        var rows = root.querySelectorAll('[data-wpacu-layout-plugin-row]');
        var rowIndex;

        for (rowIndex = 0; rowIndex < rows.length; rowIndex++) {
            if (rows[rowIndex].getAttribute('data-wpacu-plugin-path') === String(pluginPath)) {
                refreshPluginRow(rows[rowIndex]);
                return;
            }
        }
    }

    function refreshPluginExpansionState(pluginDetails) {
        if ( ! pluginDetails) {
            return;
        }

        var button = pluginDetails.querySelector('.wpacu_plugin_expand_contract_area button');
        var state = pluginDetails.getAttribute('data-wpacu-status-area');

        if (button && (state === 'expanded' || state === 'contracted')) {
            button.setAttribute('aria-expanded', state === 'expanded' ? 'true' : 'false');
        }
    }

    function refreshGroupExpansionActions(group) {
        if ( ! group) {
            return;
        }

        var details = group.querySelectorAll('.wpacu_plugin_details[data-wpacu-status-area]');
        var expandAllButton = group.querySelector('.wpacu_plugins_expand_all');
        var contractAllButton = group.querySelector('.wpacu_plugins_contract_all');
        var expandedCount = 0;
        var contractedCount = 0;
        var detailIndex;

        for (detailIndex = 0; detailIndex < details.length; detailIndex++) {
            if (details[detailIndex].getAttribute('data-wpacu-status-area') === 'expanded') {
                expandedCount++;
            } else if (details[detailIndex].getAttribute('data-wpacu-status-area') === 'contracted') {
                contractedCount++;
            }
        }

        if (expandAllButton) {
            expandAllButton.disabled = details.length === 0 || expandedCount === details.length;
            refreshGroupActionTooltip(expandAllButton);
        }

        if (contractAllButton) {
            contractAllButton.disabled = details.length === 0 || contractedCount === details.length;
            refreshGroupActionTooltip(contractAllButton);
        }
    }

    function refreshGroupActionTooltip(button) {
        var action = button ? button.closest('.wpacu-pm-group-action') : null;

        if ( ! action) {
            return;
        }

        if (button.disabled) {
            action.classList.add('wpacu-pm-group-action--disabled');
            action.setAttribute('data-wpacu-tooltip', action.getAttribute('data-wpacu-disabled-title') || '');
        } else {
            action.classList.remove('wpacu-pm-group-action--disabled');
            action.removeAttribute('data-wpacu-tooltip');
        }
    }

    function refreshAllPluginExpansionStates(root) {
        if ( ! root) {
            return;
        }

        var details = root.querySelectorAll('.wpacu_plugin_details[data-wpacu-status-area]');
        var detailIndex;

        for (detailIndex = 0; detailIndex < details.length; detailIndex++) {
            refreshPluginExpansionState(details[detailIndex]);
        }

        var groups = root.querySelectorAll('.wpacu-pm-plugin-group');
        var groupIndex;

        for (groupIndex = 0; groupIndex < groups.length; groupIndex++) {
            refreshGroupExpansionActions(groups[groupIndex]);
        }
    }

    onReady(function () {
        var rememberNotice = document.getElementById('wpacu-plugins-manage-front-notice-top');
        var rememberToggle = rememberNotice && rememberNotice.querySelector('.wpacu-pm-remember-toggle');
        if (rememberToggle) {
            var rememberKey = 'wpassetcleanup.pluginsManager.remember.' + window.location.pathname;
            var rememberContent = document.getElementById('wpacu-pm-remember-content');
            var rememberPreview = document.createElement('p');
            rememberPreview.className = 'wpacu-pm-remember-preview';
            rememberPreview.textContent = rememberContent.querySelector('p').textContent;
            rememberContent.parentNode.insertBefore(rememberPreview, rememberContent);
            function setRememberCollapsed(collapsed) {
                rememberNotice.classList.toggle('is-collapsed', collapsed);
                rememberContent.hidden = collapsed;
                rememberPreview.hidden = !collapsed;
                rememberToggle.setAttribute('aria-expanded', String(!collapsed));
                rememberToggle.setAttribute('aria-label', rememberToggle.getAttribute(collapsed ? 'data-expand-label' : 'data-collapse-label'));
            }
            var rememberCollapsed = false;
            try { rememberCollapsed = window.localStorage.getItem(rememberKey) === 'collapsed'; } catch (error) {}
            setRememberCollapsed(rememberCollapsed);
            rememberToggle.hidden = false;
            rememberToggle.addEventListener('click', function () {
                var collapsed = !rememberNotice.classList.contains('is-collapsed');
                setRememberCollapsed(collapsed);
                try { window.localStorage.setItem(rememberKey, collapsed ? 'collapsed' : 'expanded'); } catch (error) {}
            });
        }
        var picker = document.querySelector('[data-wpacu-layout-picker]');
        var pickerForm = document.querySelector('[data-wpacu-layout-picker-form]');
        var pickerSelect = document.querySelector('[data-wpacu-layout-picker-select]');
        var description = document.getElementById('wpacu-plugins-manager-layout-description');
        var rulesUi = document.querySelector('[data-wpacu-plugins-manager-rules-ui]');
        var rulesRoot = document.getElementById('wpacu-plugins-load-manager-wrap');
        var rulesForm = rulesRoot
            ? rulesRoot.querySelector('form.wpacu_settings_form')
            : null;
        var masterToggle = document.querySelector('[data-wpacu-setting="plugins_manager_front_disable"]');
        var unsavedSummary = rulesForm
            ? rulesForm.querySelector('[data-wpacu-unsaved-summary]')
            : null;
        var unsavedSummaryText = unsavedSummary
            ? unsavedSummary.querySelector('[data-wpacu-unsaved-summary-text]')
            : null;
        var initialRulesState = {};
        var rulesStateReady = false;
        var unsavedRefreshTimer = 0;
        var switching = false;
        var pluginSearch = document.querySelector('[data-wpacu-pm-search]');
        var searchGroups = document.querySelectorAll('[data-wpacu-pm-search-group]');
        var searchEmpty = document.querySelector('[data-wpacu-pm-search-empty]');

        var refreshSaveDockPosition = initFloatingSaveDock(
            rulesForm ? rulesForm.querySelector('.wpacu-pm-save-dock') : null,
            rulesForm || rulesRoot
        );

        if (picker) {
            picker.classList.add('is-js-ready');
        }

        function refreshPluginSearch() {
            var searchTerm = pluginSearch ? String(pluginSearch.value || '').trim().toLowerCase() : '';
            var totalVisible = 0;

            Array.prototype.forEach.call(searchGroups, function (group) {
                var rows = group.querySelectorAll('[data-wpacu-layout-plugin-row]');
                var visibleInGroup = 0;

                Array.prototype.forEach.call(rows, function (row) {
                    var highlightElements = row.querySelectorAll('[data-wpacu-plugin-search-highlight]');
                    var searchableText = '';

                    Array.prototype.forEach.call(highlightElements, function (element) {
                        if (typeof element.wpacuSearchOriginalText !== 'string') {
                            element.wpacuSearchOriginalText = element.textContent || '';
                        }

                        searchableText += ' ' + element.wpacuSearchOriginalText.toLowerCase();
                        highlightSearchText(element, searchTerm);
                    });

                    var isVisible = searchTerm === '' || searchableText.indexOf(searchTerm) !== -1;
                    row.hidden = ! isVisible;

                    if (isVisible) {
                        visibleInGroup++;
                        totalVisible++;
                    }
                });

                group.hidden = visibleInGroup === 0;

                var count = group.querySelector('.wpacu-pm-plugin-group-count');
                var label = group.querySelector('[data-wpacu-pm-search-group-label]');

                if (count) {
                    count.textContent = String(visibleInGroup);
                }

                if (label) {
                    label.textContent = label.getAttribute(visibleInGroup === 1 ? 'data-singular' : 'data-plural') || '';
                }
            });

            if (searchEmpty) {
                searchEmpty.hidden = totalVisible > 0;
            }
        }

        if (pluginSearch) {
            pluginSearch.addEventListener('input', refreshPluginSearch);
            pluginSearch.addEventListener('search', refreshPluginSearch);
            refreshPluginSearch();
        }

        function getLayoutPickerSubmitButton() {
            return pickerForm
                ? pickerForm.querySelector('button[type="submit"]')
                : null;
        }

        function refreshLayoutPickerDisabledState() {
            var disabled = switching || Boolean(masterToggle && ! masterToggle.checked);
            var submitButton = getLayoutPickerSubmitButton();

            if (pickerSelect) {
                pickerSelect.disabled = disabled;
                pickerSelect.setAttribute('aria-disabled', disabled ? 'true' : 'false');
            }

            if (submitButton) {
                submitButton.disabled = disabled;
                submitButton.setAttribute('aria-disabled', disabled ? 'true' : 'false');
            }
        }

        function refreshRulesUiDisabledState() {
            var disabled = Boolean(masterToggle && ! masterToggle.checked);

            if (rulesUi) {
                rulesUi.classList.toggle('wpacu-pm-rules-ui--disabled', disabled);
                rulesUi.classList.toggle('is-paused', disabled);
            }

            refreshLayoutPickerDisabledState();
        }

        function getUnsavedRulesCount() {
            if ( ! rulesStateReady || ! rulesForm) {
                return 0;
            }

            return countChangedFields(initialRulesState, getFormState(rulesForm));
        }

        function refreshUnsavedSummary() {
            if ( ! unsavedSummary || ! unsavedSummaryText) {
                return;
            }

            var count = getUnsavedRulesCount();
            var zero = unsavedSummary.getAttribute('data-wpacu-count-zero') || 'No unsaved changes';

            if (count < 1) {
                unsavedSummaryText.textContent = '(0) ' + zero;
                unsavedSummary.hidden = false;
                unsavedSummary.classList.remove('has-unsaved-changes');
                refreshSaveDockPosition();
                return;
            }

            var singular = unsavedSummary.getAttribute('data-wpacu-count-singular') || 'unsaved change';
            var plural = unsavedSummary.getAttribute('data-wpacu-count-plural') || singular;

            unsavedSummaryText.textContent = '(' + count + ') ' + (count === 1 ? singular : plural);
            unsavedSummary.hidden = false;
            unsavedSummary.classList.add('has-unsaved-changes');
            refreshSaveDockPosition();
        }

        function scheduleUnsavedSummaryRefresh() {
            window.clearTimeout(unsavedRefreshTimer);
            unsavedRefreshTimer = window.setTimeout(function () {
                reconcileIncompleteDependentRules();
                refreshUnsavedSummary();
            }, 40);
        }

        function getDependentRuleSelectedValues(checkbox) {
            var row = checkbox ? checkbox.closest('[data-wpacu-layout-plugin-row]') : null;
            var ruleKey = checkbox ? String(checkbox.value || '') : '';
            var values = [];

            if ( ! row || ruleKey === '') {
                return values;
            }

            var controls = row.querySelectorAll('[name]');

            for (var controlIndex = 0; controlIndex < controls.length; controlIndex++) {
                var control = controls[controlIndex];

                if (control.name.indexOf('[' + ruleKey + '][values]') === -1) {
                    continue;
                }

                if ((control.type || '').toLowerCase() === 'select-multiple') {
                    for (var optionIndex = 0; optionIndex < control.options.length; optionIndex++) {
                        if (control.options[optionIndex].selected && String(control.options[optionIndex].value) !== '') {
                            values.push(String(control.options[optionIndex].value));
                        }
                    }
                } else if (String(control.value || '') !== '') {
                    values.push(String(control.value));
                }
            }

            return values;
        }

        function reconcileIncompleteDependentRules() {
            if ( ! rulesRoot) {
                return;
            }

            var checkboxes = rulesRoot.querySelectorAll(
                '.wpacu_plugin_unload_via_post_tax_term, .wpacu_plugin_unload_via_tax_term, '
                + '.wpacu_plugin_unload_via_tax, .wpacu_plugin_unload_via_archive, '
                + '.wpacu_plugin_unload_via_author_archive, .wpacu_plugin_unload_via_post, '
                + '.wpacu_plugin_unload_via_post_type, .wpacu_plugin_unload_logged_in_via_role'
            );

            for (var checkboxIndex = 0; checkboxIndex < checkboxes.length; checkboxIndex++) {
                var checkbox = checkboxes[checkboxIndex];

                if (checkbox.wpacuSiteWideWasChecked !== true) {
                    continue;
                }

                var row = checkbox.closest('[data-wpacu-layout-plugin-row]');
                var siteWide = row ? row.querySelector('.wpacu_plugin_unload_site_wide') : null;

                if ( ! siteWide) {
                    continue;
                }

                var hasSelectedValues = getDependentRuleSelectedValues(checkbox).length > 0;
                var keepSiteWide = ! checkbox.checked || ! hasSelectedValues;

                siteWide.checked = keepSiteWide;

                var siteWideLabel = siteWide.closest('label');
                if (siteWideLabel) {
                    siteWideLabel.classList.toggle('wpacu_plugin_unload_rule_input_checked', keepSiteWide);
                }

                if (checkbox.checked && hasSelectedValues) {
                    checkbox.wpacuSiteWideWasChecked = false;
                }
            }
        }

        refreshRulesUiDisabledState();

        if (masterToggle) {
            masterToggle.addEventListener('change', function () {
                // The original setting handler updates the root class and saves
                // the master state through AJAX. Mirror its visual state on the
                // wrapper that also contains the layout selector.
                window.setTimeout(refreshRulesUiDisabledState, 0);
            });
        }

        function handleRulesControlChange(target) {
            if (
                ! target
                || ! target.classList
                || (
                    ! target.classList.contains('wpacu_plugin_unload_rule_input')
                    && ! target.classList.contains('wpacu_plugin_load_rule_input')
                )
            ) {
                return;
            }

            var row = target.closest('[data-wpacu-layout-plugin-row]');

            // Existing handlers can clear mutually exclusive rules in the same
            // event cycle. Read the final checkbox state afterwards.
            window.setTimeout(function () {
                refreshPluginRow(row);
            }, 0);
        }

        if (rulesRoot) {
            rulesRoot.addEventListener('change', function (event) {
                var target = event.target;

                if (
                    target
                    && target.checked
                    && target.matches(
                        '.wpacu_plugin_unload_via_post_tax_term, .wpacu_plugin_unload_via_tax_term'
                        + ', .wpacu_plugin_unload_via_tax, .wpacu_plugin_unload_via_archive'
                        + ', .wpacu_plugin_unload_via_author_archive'
                        + ', .wpacu_plugin_unload_via_post, .wpacu_plugin_unload_via_post_type'
                        + ', .wpacu_plugin_unload_logged_in_via_role'
                    )
                ) {
                    var row = target.closest('[data-wpacu-layout-plugin-row]');
                    var siteWide = row ? row.querySelector('.wpacu_plugin_unload_site_wide') : null;
                    target.wpacuSiteWideWasChecked = Boolean(siteWide && siteWide.checked);
                }
            }, true);

            var rows = rulesRoot.querySelectorAll('[data-wpacu-layout-plugin-row]');
            var rowIndex;

            for (rowIndex = 0; rowIndex < rows.length; rowIndex++) {
                refreshPluginRow(rows[rowIndex]);
            }

            refreshAllPluginExpansionStates(rulesRoot);

            rulesRoot.addEventListener('click', function (event) {
                if ( ! event.target || typeof event.target.closest !== 'function') {
                    return;
                }

                var expandButton = event.target.closest('.wpacu_plugin_expand_contract_area button');
                var groupButton = event.target.closest('.wpacu_plugins_contract_expand_all');

                if (expandButton) {
                    window.setTimeout(function () {
                        var pluginDetails = expandButton.closest('.wpacu_plugin_details[data-wpacu-status-area]');

                        refreshPluginExpansionState(pluginDetails);
                        refreshGroupExpansionActions(expandButton.closest('.wpacu-pm-plugin-group'));
                    }, 0);
                } else if (groupButton) {
                    window.setTimeout(function () {
                        refreshAllPluginExpansionStates(rulesRoot);
                    }, 0);
                }
            });

            if (window.jQuery) {
                // jQuery-aware listeners are important here: Select2, Chosen and
                // the existing rule logic can trigger synthetic `change` events
                // that native addEventListener() handlers do not always receive.
                window.jQuery(rulesRoot)
                    .on('change.wpacuFrontLayouts', ':input', function (event) {
                        handleRulesControlChange(event.target);
                        scheduleUnsavedSummaryRefresh();
                    })
                    .on('input.wpacuFrontLayouts', ':input', scheduleUnsavedSummaryRefresh);

                // Refresh only after a Plugins Manager expansion-state request
                // completes; unrelated AJAX traffic must not repeatedly scan all rows.
                window.jQuery(document).on(
                    'wpacu_dash_plugin_group_expansion_state_changed.wpacuGroupExpansionActions',
                    function () {
                        refreshAllPluginExpansionStates(rulesRoot);
                    }
                );
            } else {
                rulesRoot.addEventListener('change', function (event) {
                    handleRulesControlChange(event.target);
                    scheduleUnsavedSummaryRefresh();
                });
                rulesRoot.addEventListener('input', scheduleUnsavedSummaryRefresh);
            }
        }

        // Existing Plugins Manager code emits this jQuery event after rules
        // that can affect the visibility of the Load Exceptions area.
        if (window.jQuery && rulesRoot) {
            window.jQuery(document).on(
                'wpacu_plugin_row_show_hide_load_exceptions_area.wpacuFrontLayouts',
                function (event, pluginPath) {
                    window.setTimeout(function () {
                        refreshPluginRowByPath(rulesRoot, pluginPath);
                        scheduleUnsavedSummaryRefresh();
                    }, 0);
                }
            );
        }

        // Wait until the existing Plugins Manager ready handlers initialise
        // enhanced controls and any programmatic defaults before taking the
        // baseline used by both the save summary and layout-switch warning.
        window.setTimeout(function () {
            initialRulesState = getFormState(rulesForm);
            rulesStateReady = true;
            refreshUnsavedSummary();
            if (groupingSelect) { groupingSelect.disabled = false; }
            if (rulesRoot) {
                rulesRoot.dataset.wpacuReady = '1';
                rulesRoot.dispatchEvent(new Event('wpacu:plugins-by-plugin-ready'));
            }
        }, 500);

        function hasUnsavedRuleChanges() {
            return getUnsavedRulesCount() > 0;
        }

        // Navigation modes share this form's semantic rule comparison.
        // Search fields and edits reverted to their original value do not count.
        if (rulesForm) {
            rulesForm.wpacuHasUnsavedRuleChanges = hasUnsavedRuleChanges;
        }

        function updateDescription() {
            if ( ! pickerSelect || ! description) {
                return;
            }

            var selectedOption = pickerSelect.options[pickerSelect.selectedIndex];

            if (selectedOption) {
                description.textContent = selectedOption.getAttribute('data-wpacu-layout-description') || '';
            }
        }

        function persistLayout(layoutSlug, onSuccess, onFailure, settingKey) {
            if (
                ! config.ajaxUrl
                || ! config.ajaxAction
                || ! config.ajaxNonce
                || ! config.settingKey
            ) {
                onFailure();
                return;
            }

            var request = new window.XMLHttpRequest();
            var completed = false;
            var requestBody = [
                'action=' + encodeURIComponent(config.ajaxAction),
                'wpacu_setting_key=' + encodeURIComponent(settingKey || config.settingKey),
                'wpacu_setting_value=' + encodeURIComponent(layoutSlug),
                'wpacu_nonce=' + encodeURIComponent(config.ajaxNonce)
            ].join('&');

            request.open('POST', config.ajaxUrl, true);
            request.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
            request.timeout = 15000;

            function failRequest() {
                if (completed) {
                    return;
                }

                completed = true;
                onFailure();
            }

            request.onreadystatechange = function () {
                if (request.readyState !== 4 || completed) {
                    return;
                }

                completed = true;

                if (request.status >= 200 && request.status < 300 && request.responseText.trim() === 'DONE') {
                    onSuccess();
                    return;
                }

                onFailure();
            };

            request.onerror = failRequest;
            request.ontimeout = failRequest;
            request.onabort = failRequest;

            try {
                request.send(requestBody);
            } catch (error) {
                failRequest();
            }
        }

        function restoreLayoutPicker() {
            switching = false;

            if (picker) {
                picker.classList.remove('is-switching');
            }

            if (pickerSelect) {
                pickerSelect.value = config.activeLayout;
            }

            updateDescription();
            refreshLayoutPickerDisabledState();
        }

        function switchLayout(layoutSlug) {
            if (
                switching
                || ! pickerSelect
                || Boolean(masterToggle && ! masterToggle.checked)
                || ! isValidLayout(layoutSlug)
            ) {
                return;
            }

            if (layoutSlug === config.activeLayout) {
                updateDescription();
                return;
            }

            if (
                hasUnsavedRuleChanges()
                && config.unsavedChangesMessage
                && ! window.confirm(config.unsavedChangesMessage)
            ) {
                pickerSelect.value = config.activeLayout;
                updateDescription();
                return;
            }

            var targetUrl = getLayoutUrl(layoutSlug, pickerSelect);

            if ( ! targetUrl) {
                return;
            }

            switching = true;

            if (picker) {
                picker.classList.add('is-switching');
            }

            refreshLayoutPickerDisabledState();

            persistLayout(
                layoutSlug,
                function () {
                    window.location.assign(targetUrl);
                },
                function () {
                    restoreLayoutPicker();
                    window.alert(config.saveErrorMessage || 'The selected layout could not be saved.');
                }
            );
        }

        var groupingSelect = document.querySelector('[data-wpacu-plugin-list-grouping]');
        if (groupingSelect) {
            var savedGrouping = groupingSelect.value;
            groupingSelect.addEventListener('change', function () {
                if (switching || groupingSelect.value === savedGrouping) { return; }
                if (hasUnsavedRuleChanges() && !window.confirm(config.groupingUnsavedMessage)) {
                    groupingSelect.value = savedGrouping;
                    return;
                }
                switching = true;
                groupingSelect.disabled = true;
                persistLayout(groupingSelect.value, function () {
                    window.location.reload();
                }, function () {
                    switching = false;
                    groupingSelect.value = savedGrouping;
                    groupingSelect.disabled = false;
                    window.alert(config.groupingSaveError);
                }, 'plugins_manager_page_list_layout');
            });
        }

        if (pickerSelect) {
            pickerSelect.addEventListener('change', function () {
                updateDescription();
                switchLayout(pickerSelect.value);
            });
        }

        if (pickerForm) {
            pickerForm.addEventListener('submit', function (event) {
                event.preventDefault();

                if (pickerSelect) {
                    switchLayout(pickerSelect.value);
                }
            });
        }
    });
}(window, document));
