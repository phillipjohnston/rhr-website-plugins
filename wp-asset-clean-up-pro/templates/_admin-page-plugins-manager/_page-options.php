<?php
if ( ! isset($context, $keepPluginsEnabled) ) {
    exit;
}

$postId        = (int)$context['post_id'];
$options       = \WpAssetCleanUp\MetaBoxes::getSavedPageOptions($postId, $postId ? 'post' : 'front_page');
$bypassEnabled = ! empty($options['no_wpacu_load']);
$bypassName    = 'wpacu_pm_no_load';
$bypassId      = 'wpacu-pm-no-load';
?>
<details class="wpacu-pm-page-options" id="wpacu-pm-page-options" open>
    <summary><span class="dashicons dashicons-admin-generic" aria-hidden="true"></span><?php esc_html_e('Page Options', 'wp-asset-clean-up-pro'); ?></summary>
    <div>
        <?php if ( ! $recoverPage ) { ?>
            <div class="wpacu-page-options-intro">
                <strong><?php esc_html_e('Page-specific optimization controls', 'wp-asset-clean-up-pro'); ?></strong>
                <p><?php esc_html_e('If something stops working on this page, you can keep all plugins loaded or turn off Asset CleanUp Pro here. Your saved rules are kept.', 'wp-asset-clean-up-pro'); ?></p>
            </div>
        <?php } ?>
        <input type="hidden" name="wpacu_pm_no_load_initial" value="<?php echo $bypassEnabled ? '1' : '0'; ?>">
        <?php wp_nonce_field('wpacu_pm_no_load_' . $postId . '_' . (int)$bypassEnabled, 'wpacu_pm_no_load_nonce', false); ?>
        <ul id="wpacu-page-options-ul">
            <li class="wpacu-page-option-wide<?php echo $bypassEnabled ? ' wpacu-pm-option-paused' : ''; ?>">
                <?php include __DIR__ . '/_keep-plugins-loaded.php'; ?>
            </li>
            <?php include dirname(__DIR__) . '/meta-box-loaded-assets/_page-bypass-option.php'; ?>
        </ul>
        <p class="wpacu-page-options-help">
            <span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
            <a href="https://www.assetcleanup.com/docs/?p=1318" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Read more about Page Options in the documentation.', 'wp-asset-clean-up-pro'); ?></a>
        </p>
    </div>
</details>
