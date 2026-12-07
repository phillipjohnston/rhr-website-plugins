(function () {
    'use strict';

    function addsUnload(input, row) {
        if (input.classList.contains('wpacu_unload_it_regex_checkbox')) {
            const field = row.querySelector('.wpacu_handle_unload_regex_input_wrap textarea');
            if (!field || field.disabled || !field.value.trim()) { return false; }
            const previous = field.defaultValue.split(/\r?\n/).map(line => line.trim());
            return !input.defaultChecked || field.value.split(/\r?\n/).some(line => line.trim() && !previous.includes(line.trim()));
        }
        if (input.classList.contains('wpacu_unload_it_post_type_via_tax_checkbox')) {
            const field = row.querySelector('.wpacu_unload_post_type_via_tax_dd');
            return field && Array.from(field.selectedOptions).some(option => !input.defaultChecked || !option.defaultSelected);
        }
        return !input.defaultChecked;
    }

    function confirmSave(event, area) {
        const entries = new Set();
        let question;
        area.querySelectorAll('[data-wpacu-theme-sheet]').forEach(badge => {
            const row = badge.closest('tr[data-style-handle-row]');
            if (!row) { return; }
            row.querySelectorAll('input.wpacu_unload_rule_input:checked:not(:disabled)').forEach(input => {
                if (!addsUnload(input, row)) { return; }
                const scope = Array.from(input.labels).map(label => label.textContent.trim()).filter(Boolean).join(' ').replace(/\s+/g, ' ');
                entries.add(badge.dataset.wpacuThemeSheet + ' — ' + scope + '\n' + badge.title);
                question = badge.dataset.confirm;
            });
        });
        if (entries.size && !window.confirm(Array.from(entries).join('\n\n') + '\n\n' + question)) {
            event.preventDefault();
            event.stopImmediatePropagation();
        }
    }

    // Run before the manager serializes the form or displays its saving state.
    window.addEventListener('submit', event => {
        if (event.target.matches('#wpacu-frontend-form, #wpacu_dash_assets_manager_form, #post, #edittag')) {
            confirmSave(event, event.target);
        }
    }, true);

    // The block editor's toolbar and keyboard shortcut save without submitting a form.
    function blockEditorSave(event) {
        const box = document.querySelector('body.block-editor-page #wpacu_meta_box_content');
        if (box) { confirmSave(event, box); }
    }
    window.addEventListener('click', event => {
        if (event.target.closest && event.target.closest('.editor-post-publish-button, .editor-post-save-draft')) {
            blockEditorSave(event);
        }
    }, true);
    window.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            blockEditorSave(event);
        }
    }, true);
}());
