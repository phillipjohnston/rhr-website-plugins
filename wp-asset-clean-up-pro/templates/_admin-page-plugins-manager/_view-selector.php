<?php
use WpAssetCleanUpPro\Admin\PluginsManagerPageView;
if (!isset($data)) { exit; }
$wpacuMode = PluginsManagerPageView::mode();
?>
<form method="post" action="<?php echo esc_url(PluginsManagerPageView::url()); ?>" class="wpacu-pm-view-selector wpacu-plugins-manager-width" aria-label="<?php esc_attr_e('Rules layout preference', 'wp-asset-clean-up-pro'); ?>">
    <?php wp_nonce_field('wpacu_plugins_manager_view', 'wpacu_pm_view_nonce'); ?>
    <label for="wpacu-pm-view-choice"><?php esc_html_e('Rules layout preference', 'wp-asset-clean-up-pro'); ?>:</label>
    <select id="wpacu-pm-view-choice" name="wpacu_pm_view_choice" data-wpacu-view-select
            aria-describedby="wpacu-pm-view-description">
        <?php foreach (array('plugin'=>__('By plugin', 'wp-asset-clean-up-pro'), 'page'=>__('By page', 'wp-asset-clean-up-pro')) as $mode=>$label) { ?>
            <option value="<?php echo esc_attr($mode); ?>" <?php selected($wpacuMode, $mode); ?>><?php echo esc_html($label); ?></option>
        <?php } ?>
    </select>
    <span id="wpacu-pm-view-description"><?php esc_html_e('Choose how you prefer to add and manage rules. Both layouts use the same rules.', 'wp-asset-clean-up-pro'); ?></span>
    <noscript><button type="submit" class="button" data-wpacu-view-apply><?php esc_html_e('Apply view', 'wp-asset-clean-up-pro'); ?></button></noscript>
</form>
<div class="wpacu-pm-view-loading" hidden role="status" aria-live="polite" aria-atomic="true">
    <div class="wpacu-pm-view-loading-panel">
        <span class="wpacu-pm-view-loading-spinner" aria-hidden="true"></span>
        <span><?php esc_html_e('Loading your preferred layout…', 'wp-asset-clean-up-pro'); ?></span>
    </div>
</div>
