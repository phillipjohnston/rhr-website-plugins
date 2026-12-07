<?php
if ( ! isset($data)) {
    exit;
}

$wpacuSaveTitle = isset($wpacuSaveTitle) && $wpacuSaveTitle !== ''
    ? $wpacuSaveTitle
    : __('Ready to apply the rules?', 'wp-asset-clean-up-pro');
$wpacuSaveDescription = isset($wpacuSaveDescription) ? $wpacuSaveDescription : '';
$wpacuSaveModifier = isset($wpacuSaveModifier) ? sanitize_html_class($wpacuSaveModifier) : '';

wp_nonce_field('wpacu_plugin_manager_update', 'wpacu_plugin_manager_nonce');
?>
<div id="wpacu-update-button-area"
     class="no-left-margin wpacu-pm-save-dock<?php echo $wpacuSaveModifier ? ' wpacu-pm-save-dock--' . esc_attr($wpacuSaveModifier) : ''; ?>">
    <div class="wpacu-pm-save-actions">
        <?php submit_button(__('Apply changes within frontend view', 'wp-asset-clean-up-pro'), 'primary', 'submit', false); ?>
        <div id="wpacu-updating-settings" class="wpacu-pm-save-spinner" aria-hidden="true">
            <img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
                 align="top"
                 width="20"
                 height="20"
                 alt="" />
        </div>
    </div>

    <div class="wpacu-pm-save-summary-slot" aria-live="polite" aria-atomic="true">
        <span class="wpacu-pm-unsaved-summary"
              data-wpacu-unsaved-summary
              data-wpacu-count-zero="<?php esc_attr_e('No unsaved changes', 'wp-asset-clean-up-pro'); ?>"
              data-wpacu-count-singular="<?php esc_attr_e('unsaved change', 'wp-asset-clean-up-pro'); ?>"
              data-wpacu-count-plural="<?php esc_attr_e('unsaved changes', 'wp-asset-clean-up-pro'); ?>">
            <span class="wpacu-pm-unsaved-summary-dot" aria-hidden="true"></span>
            <span data-wpacu-unsaved-summary-text>(0) <?php esc_html_e('No unsaved changes', 'wp-asset-clean-up-pro'); ?></span>
        </span>
    </div>

    <div class="wpacu-pm-save-copy">
        <strong><?php echo esc_html($wpacuSaveTitle); ?></strong>
        <?php if ($wpacuSaveDescription !== '') { ?>
            <span><?php echo esc_html($wpacuSaveDescription); ?></span>
        <?php } ?>
    </div>

    <input type="hidden" name="wpacu_plugins_manager_submit" value="1" />
</div>
