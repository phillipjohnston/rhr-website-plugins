<?php
if ( ! isset($keepPluginsEnabled) ) {
    exit;
}
?>
<input type="hidden" name="wpacu_keep_plugins_initial" value="<?php echo $keepPluginsEnabled ? '1' : '0'; ?>">
<label>
    <input type="checkbox" id="wpacu-disable-plugin-unloading" name="wpacu_keep_plugins_loaded" value="1" <?php checked($keepPluginsEnabled); ?>>
    <span><strong><?php esc_html_e('Disable plugin unloading on this page', 'wp-asset-clean-up-pro'); ?></strong>
        <small><?php esc_html_e('Keep all active plugins loaded here, even those you unload site-wide.', 'wp-asset-clean-up-pro'); ?>
            <span class="wpacu-pm-option-paused-help"><?php esc_html_e('You can save this choice now. It takes effect when you turn Asset CleanUp Pro back on for this page.', 'wp-asset-clean-up-pro'); ?></span></small></span>
</label>
