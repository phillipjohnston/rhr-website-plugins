<?php
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout;

if (
    ! isset(
        $data,
        $inputStyle,
        $inputStyleClasses,
        $wpacuPluginsManagerLayout,
        $wpacuPluginRowTemplate,
        $wpacuSaveTemplate
    )
    || ! is_file($wpacuPluginRowTemplate)
    || ! is_file($wpacuSaveTemplate)
) {
    exit;
}

$wpacuLayoutSlug = isset($wpacuPluginsManagerLayout['slug'])
    ? $wpacuPluginsManagerLayout['slug']
    : PluginsManagerFrontLayout::DEFAULT_LAYOUT;

$wpacuPageData = $data;
$wpacuListSettings = (new \WpAssetCleanUp\Settings())->getAll();
// Shared with the By page view; retain the existing settings key for saved preferences.
$wpacuListGrouping = isset($wpacuListSettings['plugins_manager_page_list_layout'])
    && $wpacuListSettings['plugins_manager_page_list_layout'] === 'by-unload-rules' ? 'by-unload-rules' : 'all';

/*
 * Temporary visual test switch for the neutral status used by plugins with no
 * unload rules and no load exceptions. Change only the value below:
 *
 * A / minimal-dot   B / check-circle   C / plug       D / outline
 * E / soft-sage     F / pale-mint      G / teal-green H / icon-only
 *
 * The short aliases "a" through "h" are accepted as well.
 */
$wpacuAlwaysLoadedStatusType = apply_filters(
    'wpacu_internal_plugins_manager_always_loaded_status_type',
    PluginsManagerFrontLayout::DEFAULT_ALWAYS_LOADED_STATUS,
    $wpacuLayoutSlug
);

$pluginsRows   = array(
    'all'             => array(),
    'has_unload_rules' => array(),
    'always_loaded'    => array()
);

foreach ($wpacuPageData['active_plugins'] as $pluginData) {
    $wpacuPluginView = PluginsManagerFrontLayout::preparePluginViewData($wpacuPageData, $pluginData);

    ob_start();
    include $wpacuPluginRowTemplate;
    $pluginRowOutput = ob_get_clean();

    $pluginsRows['all'][] = $pluginRowOutput;
    if (empty($wpacuPluginView['unload_rules_count'])) {
        $pluginsRows['always_loaded'][] = $pluginRowOutput;
    } else {
        $pluginsRows['has_unload_rules'][] = $pluginRowOutput;
    }
}

$wpacuListGroups = $wpacuListGrouping === 'all'
    ? array('all' => array('class'=>'all', 'area'=>'all-plugins', 'singular'=>__('plugin', 'wp-asset-clean-up-pro'), 'plural'=>__('plugins', 'wp-asset-clean-up-pro')))
    : array(
        'has_unload_rules' => array('class'=>'unload', 'area'=>'plugins-with-unload-rules', 'singular'=>__('plugin with unload rules', 'wp-asset-clean-up-pro'), 'plural'=>__('plugins with unload rules', 'wp-asset-clean-up-pro')),
        'always_loaded' => array('class'=>'loaded', 'area'=>'plugins-loaded-by-default', 'singular'=>__('plugin with no unload rules (loaded by default)', 'wp-asset-clean-up-pro'), 'plural'=>__('plugins with no unload rules (loaded by default)', 'wp-asset-clean-up-pro'))
    );

// Row templates intentionally expose their prepared state as $data because the
// existing rule builders use that variable. Restore the page-level data before
// rendering the list wrappers and the layout-owned save area.
$data = $wpacuPageData;
?>
<div data-wpacu-sub-page-area="<?php echo esc_attr($data['wpacu_sub_page']); ?>"
     data-wpacu-input-style="<?php echo esc_attr($inputStyle); ?>"
     data-wpacu-layout="<?php echo esc_attr($wpacuLayoutSlug); ?>"
     class="wpacu-wrap wpacu-pm-layout wpacu-pm-layout--<?php echo esc_attr($wpacuLayoutSlug); ?> <?php
     echo esc_attr($inputStyleClasses);
     if ( ! wpacuPluginsManagerIsEnabled()) {
         echo ' wpacu-area-disabled';
     }
     ?>"
     id="wpacu-plugins-load-manager-wrap">
    <form method="post" action="" class="wpacu_settings_form">
        <div class="wpacu-pm-search-toolbar" data-wpacu-pm-search-toolbar>
            <div class="wpacu-pm-toolbar-field">
                <label class="wpacu-pm-search-copy" for="wpacu-pm-plugin-list-grouping">
                    <strong><?php esc_html_e('Grouping strategy', 'wp-asset-clean-up-pro'); ?>:</strong>
                    <span><?php esc_html_e('Shared with “By page” and saved in Settings.', 'wp-asset-clean-up-pro'); ?></span>
                </label>
                <select id="wpacu-pm-plugin-list-grouping" data-wpacu-plugin-list-grouping disabled>
                    <option value="all" <?php selected($wpacuListGrouping, 'all'); ?>><?php esc_html_e('All plugins in one list', 'wp-asset-clean-up-pro'); ?></option>
                    <option value="by-unload-rules" <?php selected($wpacuListGrouping, 'by-unload-rules'); ?>><?php esc_html_e('Grouped by having at least one unload rule & no unload rules', 'wp-asset-clean-up-pro'); ?></option>
                </select>
            </div>
            <div class="wpacu-pm-toolbar-field">
                <div class="wpacu-pm-search-copy">
                    <strong><?php esc_html_e('Find a plugin quickly', 'wp-asset-clean-up-pro'); ?></strong>
                    <span><?php esc_html_e('Search by plugin title or path. Matching text is underlined below.', 'wp-asset-clean-up-pro'); ?></span>
                </div>
                <label class="wpacu-pm-search-control" for="wpacu-pm-plugin-search">
                    <span class="dashicons dashicons-search" aria-hidden="true"></span>
                    <span class="screen-reader-text"><?php esc_html_e('Search plugins by title or path', 'wp-asset-clean-up-pro'); ?></span>
                    <input id="wpacu-pm-plugin-search"
                           type="search"
                           autocomplete="off"
                           data-wpacu-pm-search
                           placeholder="<?php echo esc_attr__('Search plugins…', 'wp-asset-clean-up-pro'); ?>" />
                </label>
            </div>
        </div>

        <?php foreach ($wpacuListGroups as $wpacuGroupKey => $wpacuGroup) {
            if (empty($pluginsRows[$wpacuGroupKey])) { continue; }
            $wpacuGroupCount = count($pluginsRows[$wpacuGroupKey]);
            ?>
            <section class="wpacu-pm-plugin-group wpacu-pm-plugin-group--<?php echo esc_attr($wpacuGroup['class']); ?>" data-wpacu-pm-search-group>
                <div class="wpacu_contract_expand_plugins_area wpacu-pm-plugin-group-header">
                    <div class="wpacu_col_left">
                        <h3>
                            <span class="dashicons dashicons-admin-plugins wpacu-pm-plugin-group-icon"
                                  aria-hidden="true"></span>
                            <span class="wpacu-pm-plugin-group-count"><?php echo (int)$wpacuGroupCount; ?></span>
                            <span data-wpacu-pm-search-group-label
                                  data-singular="<?php echo esc_attr($wpacuGroup['singular']); ?>"
                                  data-plural="<?php echo esc_attr($wpacuGroup['plural']); ?>"><?php
                                echo esc_html($wpacuGroupCount === 1 ? $wpacuGroup['singular'] : $wpacuGroup['plural']);
                            ?></span>
                        </h3>
                    </div>
                    <div class="wpacu_plugins_groups_change_state_area wpacu_col_right">
                        <span class="wpacu-pm-group-action"
                              data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already expanded.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button"
                                title="<?php esc_attr_e('Expand all plugins in this area', 'wp-asset-clean-up-pro'); ?>"
                                data-wpacu-for-area="<?php echo esc_attr($wpacuGroup['area']); ?>"
                                data-wpacu-target-state="expanded"
                                class="wpacu_plugins_contract_expand_all wpacu_plugins_expand_all wpacu_wp_button wpacu_wp_button_secondary">
                            <img class="wpacu_hide wpacu_ajax_loader"
                                 align="top"
                                 src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
                                 alt="" />
                            <span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
                            <span><?php esc_html_e('Expand All', 'wp-asset-clean-up-pro'); ?></span>
                        </button>
                        </span>
                        <span class="wpacu-pm-group-action"
                              data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already contracted.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button"
                                title="<?php esc_attr_e('Contract all plugins in this area', 'wp-asset-clean-up-pro'); ?>"
                                data-wpacu-for-area="<?php echo esc_attr($wpacuGroup['area']); ?>"
                                data-wpacu-target-state="contracted"
                                class="wpacu_plugins_contract_expand_all wpacu_plugins_contract_all wpacu_wp_button wpacu_wp_button_secondary">
                            <img class="wpacu_hide wpacu_ajax_loader"
                                 align="top"
                                 src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
                                 alt="" />
                            <span class="dashicons dashicons-editor-contract" aria-hidden="true"></span>
                            <span><?php esc_html_e('Contract All', 'wp-asset-clean-up-pro'); ?></span>
                        </button>
                        </span>
                    </div>
                </div>

                <table data-wpacu-area="<?php echo esc_attr($wpacuGroup['area']); ?>"
                       class="wp-list-table wpacu-list-table widefat plugins striped wpacu-pm-plugin-table">
                    <tbody>
                    <?php
                    foreach ($pluginsRows[$wpacuGroupKey] as $pluginRowOutput) {
                        echo MiscAdmin::stripIrrelevantHtmlTags($pluginRowOutput) . "\n";
                    }
                    ?>
                    </tbody>
                </table>
            </section>
        <?php } ?>

        <div class="wpacu-pm-search-empty" data-wpacu-pm-search-empty hidden>
            <span class="dashicons dashicons-search" aria-hidden="true"></span>
            <strong><?php esc_html_e('No matching plugin', 'wp-asset-clean-up-pro'); ?></strong>
            <span><?php esc_html_e('Try another title or plugin path.', 'wp-asset-clean-up-pro'); ?></span>
        </div>

        <?php include $wpacuSaveTemplate; ?>
    </form>
</div>
