(function ($) {
    'use strict';

    var rootSelector = '#wpacu-plugins-load-manager-wrap[data-wpacu-layout="compact-grid"]';

    function setCountLabel($element, count) {
        var singular = $element.attr('data-wpacu-count-singular') || '';
        var plural = $element.attr('data-wpacu-count-plural') || singular;

        $element.text(count + ' ' + (count === 1 ? singular : plural));
        if ($element.is('[data-wpacu-layout-total-count]')) {
            $element.prop('hidden', count === 0);
        }
    }

    function refreshRuleCard($card, mode) {
        var inputClass = mode === 'unload'
            ? 'wpacu_plugin_unload_rule_input'
            : 'wpacu_plugin_load_rule_input';
        var activeClass = mode === 'unload'
            ? 'wpacu-pm-rule-is-active-unload'
            : 'wpacu-pm-rule-is-active-load';
        var count = $card.find('input.' + inputClass + ':checked').length;
        var $count = $card.find('[data-wpacu-layout-card-count]').first();
        var activeLabel = $count.attr('data-wpacu-active-label') || 'active';
        var noActiveLabel = $count.attr('data-wpacu-no-active-label') || 'No active rules';

        $card.toggleClass('has-active-rules', count > 0);
        $count.text(count > 0 ? count + ' ' + activeLabel : noActiveLabel);

        $card.find('li.wpacu_plugin_rule_item').each(function () {
            var $item = $(this);
            var isActive = $item.find('input.' + inputClass + ':checked').length > 0;

            $item.toggleClass(activeClass, isActive);
        });
    }

    function setAccordionState($exceptions, isOpen) {
        var $toggle = $exceptions.find('[data-wpacu-layout-exceptions-toggle]').first();
        var $content = $exceptions.find('.wpacu-pm-exceptions-content').first();

        $exceptions.toggleClass('is-open', isOpen);
        $toggle.attr('aria-expanded', isOpen ? 'true' : 'false');
        $content.attr('aria-hidden', isOpen ? 'false' : 'true');

        if (isOpen) {
            refreshVisibleEnhancedControls($content);
        }
    }

    function refreshVisibleEnhancedControls($scope) {
        $scope.find('select').filter(':visible').each(function () {
            var $select = $(this);

            if ($select.hasClass('select2-hidden-accessible')) {
                $select.next('.select2-container').css('width', '100%');
                return;
            }

            if (typeof $.fn.chosen !== 'function') {
                return;
            }

            if ($select.data('chosen')) {
                $select.next('.chosen-container').css('width', '100%');
                $select.trigger('chosen:updated');
                return;
            }

            if (
                $select.hasClass('wpacu_chosen_select')
                || $select.hasClass('wpacu_chosen_can_be_later_enabled')
                || $select.hasClass('wpacu_chosen_compact_selections')
            ) {
                $select.chosen({
                    width: '100%',
                    search_contains: true,
                    placeholder_text_multiple: $select.attr('data-placeholder')
                });
            }
        });

        // Let the existing auto-height routine react after an accordion becomes
        // measurable. It is already bound to common textarea events.
        $scope.find('textarea[data-wpacu-adapt-height]').trigger('input');
    }

    function refreshPluginRow($row) {
        var $root = $row.closest(rootSelector);
        var $unloadWrap = $row.find('.wpacu_plugin_unload_rules_options_wrap').first();
        var $exceptions = $row.find('[data-wpacu-layout-exceptions]').first();
        var unloadCount = $unloadWrap.find('input.wpacu_plugin_unload_rule_input:checked').length;
        var loadCount = $exceptions.find('input.wpacu_plugin_load_rule_input:checked').length;
        var masterAreaDisabled = $root.hasClass('wpacu-area-disabled');

        setCountLabel($row.find('[data-wpacu-layout-header-count="unload"]').first(), unloadCount);
        setCountLabel($row.find('[data-wpacu-layout-header-count="load"]').first(), loadCount);
        setCountLabel($row.find('[data-wpacu-layout-total-count="unload"]').first(), unloadCount);
        setCountLabel($row.find('[data-wpacu-layout-total-count="load"]').first(), loadCount);

        $row.find('[data-wpacu-layout-rule-card="unload"]').each(function () {
            refreshRuleCard($(this), 'unload');
        });

        $row.find('[data-wpacu-layout-rule-card="load"]').each(function () {
            refreshRuleCard($(this), 'load');
        });

        if ($exceptions.length < 1) {
            return;
        }

        if (unloadCount > 0) {
            $exceptions.removeClass('wpacu_hide');

            if ( ! masterAreaDisabled) {
                $exceptions.find('input.wpacu_plugin_load_rule_input').prop('disabled', false);
            }

            if ( ! $exceptions.data('wpacu-layout-initialised') && loadCount > 0) {
                setAccordionState($exceptions, true);
            }
        } else {
            $exceptions.addClass('wpacu_hide');
            $exceptions.find('input.wpacu_plugin_load_rule_input').prop('disabled', true);
            setAccordionState($exceptions, false);
        }

        $exceptions.data('wpacu-layout-initialised', true);
    }

    function applyInitialExceptionsState($row) {
        var $exceptions = $row.find('[data-wpacu-layout-exceptions]').first();

        if ($exceptions.length < 1) {
            return;
        }

        var unloadCount = $row
            .find('.wpacu_plugin_unload_rules_options_wrap input.wpacu_plugin_unload_rule_input:checked')
            .length;
        var loadCount = $exceptions.find('input.wpacu_plugin_load_rule_input:checked').length;

        // Run after the legacy Plugins Manager ready handlers. They can refresh
        // the row while enhanced controls are being initialised; the saved rule
        // state must be the final authority for the initial accordion state.
        setAccordionState($exceptions, unloadCount > 0 && loadCount > 0);
    }

    $(function () {
        var $root = $(rootSelector);

        if ($root.length < 1) {
            return;
        }

        $root.find('[data-wpacu-layout-plugin-row]').each(function () {
            refreshPluginRow($(this));
        });

        window.setTimeout(function () {
            $root.find('[data-wpacu-layout-plugin-row]').each(function () {
                applyInitialExceptionsState($(this));
            });
        }, 0);

        $root.on('click', '[data-wpacu-layout-exceptions-toggle]', function () {
            var $exceptions = $(this).closest('[data-wpacu-layout-exceptions]');

            setAccordionState($exceptions, ! $exceptions.hasClass('is-open'));
        });

        $root.on(
            'change',
            'input.wpacu_plugin_unload_rule_input, input.wpacu_plugin_load_rule_input',
            function () {
                var $row = $(this).closest('[data-wpacu-layout-plugin-row]');

                // Existing Plugins Manager handlers may clear mutually
                // exclusive rules during the same event. Refresh after those
                // updates have completed.
                window.setTimeout(function () {
                    refreshPluginRow($row);
                }, 0);
            }
        );

        // The common script emits this event after certain rule interactions.
        // Re-read the row so counts and the compact exception bar stay in sync.
        $(document).on(
            'wpacu_plugin_row_show_hide_load_exceptions_area.wpacuCompactGrid',
            function (event, pluginPath) {
                var $row = $root.find(
                    '[data-wpacu-layout-plugin-row][data-wpacu-plugin-path="' +
                    String(pluginPath).replace(/"/g, '\\"') +
                    '"]'
                ).first();

                if ($row.length > 0) {
                    window.setTimeout(function () {
                        refreshPluginRow($row);
                    }, 0);
                }
            }
        );
    });
}(jQuery));
