(function ($) {
    'use strict';

    var wrappers = '.wpacu_plugin_unload_via_tax_term_select_wrap, .wpacu_plugin_load_via_tax_term_select_wrap';

    function messageFor(element) {
        var $wrap = $(element);
        var mode = $wrap.hasClass('wpacu_plugin_unload_via_tax_term_select_wrap') ? 'unload' : 'load';
        var plugin = $wrap.attr('data-wpacu-plugin-path');
        var $checkbox = $('.wpacu_plugin_' + mode + '_via_tax').filter(function () {
            return $(this).attr('data-wpacu-plugin-path') === plugin;
        }).first();
        var $select = $checkbox.closest('li, section').find('select.wpacu_plugin_manage_' + mode + '_via_tax');

        if (!$checkbox.prop('checked') || !($select.val() || []).length) {
            return '';
        }

        var labels = $select.find('option:selected').map(function () { return $(this).text(); }).get();
        return 'All term archive pages are already covered for: ' + labels.join(', ') + '. You can still add or remove individual terms here.';
    }

    function updateNotice($container, message, announce) {
        var $notice = $container.children('.wpacu-taxonomy-coverage-notice');
        if (!$notice.length) {
            $notice = $('<div class="wpacu-taxonomy-coverage-notice" />').prependTo($container);
            if (announce) { $notice.attr('role', 'status'); }
        }
        $notice.text(message).toggleClass('wpacu_hide', !message);
    }

    function refresh(element) {
        var $wraps = element ? $(element).closest(wrappers) : $(wrappers);
        $wraps.each(function () {
            var $wrap = $(this), message = messageFor(this);
            updateNotice($wrap, message, true);
            $wrap.find('.wpacu-singular-posts-modal-body').each(function () {
                updateNotice($(this), message, false);
            });
        });
    }

    window.wpacuTaxonomyCoverage = {refresh: refresh};

    $(function () {
        refresh();
        $(document).on('change.wpacuTaxonomyCoverage', '.wpacu_plugin_unload_via_tax, .wpacu_plugin_load_via_tax, select.wpacu_plugin_manage_unload_via_tax, select.wpacu_plugin_manage_load_via_tax', function () {
            refresh();
        });
        $(document).on('change.wpacuTaxonomyCoverage', '.wpacu_plugin_unload_site_wide', function () {
            // The site-wide click handler clears narrower rules programmatically.
            window.setTimeout(function () { refresh(); }, 0);
        });
    });
}(jQuery));
