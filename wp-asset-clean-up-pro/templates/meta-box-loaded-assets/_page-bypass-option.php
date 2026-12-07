<?php
// @wpacu-lite-sync skip
if ( ! isset($bypassEnabled, $bypassName, $bypassId) ) {
    exit;
}
?>
<li class="wpacu-page-option-wide wpacu-page-option-critical<?php if ($bypassEnabled) { echo ' wpacu-page-option-selected'; } ?>">
    <label for="<?php echo esc_attr($bypassId); ?>">
        <input type="checkbox" id="<?php echo esc_attr($bypassId); ?>" name="<?php echo esc_attr($bypassName); ?>" value="1" <?php checked($bypassEnabled); ?>>
        <span><strong><?php printf(esc_html__('Do not load %s on this page', 'wp-asset-clean-up'), esc_html(WPACU_PLUGIN_TITLE)); ?></strong>
            <small><?php esc_html_e('Turn off both CSS/JS optimization and plugin unloading on this page. To turn them back on, uncheck this option in the WordPress Dashboard and save.', 'wp-asset-clean-up-pro'); ?></small></span>
    </label>
</li>
