<?php
use WpAssetCleanUp\Settings;
use WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout;

if ( ! isset($data)) {
    exit;
}

$inputStyle        = Settings::getInputStyle($data['plugin_settings']);
$inputStyleClasses = Settings::getInputStyleCssClasses($inputStyle);
$useEnhancedInputs = Settings::useEnhancedInputs($inputStyle);

$wpacuPluginsManagerLayout = isset($data['plugins_manager_front_layout'])
    && is_array($data['plugins_manager_front_layout'])
        ? $data['plugins_manager_front_layout']
        : PluginsManagerFrontLayout::getActiveLayoutData();

$wpacuPluginsManagerLayoutSelector = isset($data['plugins_manager_front_layout_selector'])
    && is_array($data['plugins_manager_front_layout_selector'])
        ? $data['plugins_manager_front_layout_selector']
        : PluginsManagerFrontLayout::getLayoutSelectorData();
?>
<!-- [wpacu_pro] -->
<input type="checkbox" data-wpacu-master-input hidden tabindex="-1" aria-hidden="true"
       data-wpacu-setting="plugins_manager_front_disable"
       id="<?php echo esc_attr(WPACU_PLUGIN_ID . '_plugins_manager_checkbox'); ?>"
       <?php checked(wpacuPluginsManagerIsEnabled('front')); ?> data-wpacu-type="front"
       name="<?php echo esc_attr(WPACU_PLUGIN_ID . '_plugins_manager_front_disable'); ?>" value="0" />
<?php
$wpacuMasterBox = array('input' => WPACU_PLUGIN_ID . '_plugins_manager_checkbox', 'feedback' => 'wpacu-plugins-manager-front-master-description',
    'label' => __('Plugins rules (frontend)', 'wp-asset-clean-up'), 'enabled' => wpacuPluginsManagerIsEnabled('front'));
require dirname(__DIR__) . '/_common/manager-status-box.php';
?>
<p id="wpacu-plugins-manager-front-master-description" class="wpacu-css-js-master-feedback"<?php if (wpacuPluginsManagerIsEnabled('front')) { ?> hidden<?php } ?>><?php esc_html_e('Paused. All plugins load; your rules stay saved and can still be edited.', 'wp-asset-clean-up'); ?></p>
<!-- [/wpacu_pro] -->

<?php include __DIR__ . '/_view-selector.php'; ?>

<fieldset id="wpacu-plugins-manager-rules-ui"
     class="wpacu-pm-rules-ui wpacu-plugins-rules-frame<?php echo wpacuPluginsManagerIsEnabled() ? '' : ' is-paused wpacu-pm-rules-ui--disabled'; ?>"
     data-wpacu-plugins-manager-rules-ui>
    <legend class="wpacu-plugins-paused-legend"><span><?php esc_html_e('Paused', 'wp-asset-clean-up'); ?></span></legend>
    <?php
    if (\WpAssetCleanUpPro\Admin\PluginsManagerPageView::mode() === 'page') {
        include __DIR__ . '/_front-by-page.php';
    } else {
    include __DIR__ . '/_front-layouts/_shared/layout-selector.php';

    if (
        empty($wpacuPluginsManagerLayout['template'])
        || ! is_file($wpacuPluginsManagerLayout['template'])
    ) {
        ?>
        <div class="notice notice-error inline">
            <p><?php esc_html_e('The selected Plugins Manager layout template could not be loaded.', 'wp-asset-clean-up-pro'); ?></p>
        </div>
        <?php
    } else {
        include $wpacuPluginsManagerLayout['template'];
    }
    }
    ?>
</fieldset>
