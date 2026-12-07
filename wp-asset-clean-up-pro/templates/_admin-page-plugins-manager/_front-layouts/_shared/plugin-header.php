<?php
use WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout;

if ( ! isset($pluginData, $wpacuPluginView)) {
    exit;
}

$wpacuPluginHeaderVariant = isset($wpacuPluginHeaderVariant)
    ? (string)$wpacuPluginHeaderVariant
    : 'default';
$wpacuAlwaysLoadedStatusType = isset($wpacuAlwaysLoadedStatusType)
    ? (string)$wpacuAlwaysLoadedStatusType
    : PluginsManagerFrontLayout::DEFAULT_ALWAYS_LOADED_STATUS;
$wpacuIsAlwaysLoaded = $wpacuPluginView['unload_rules_count'] === 0
    && $wpacuPluginView['load_exceptions_count'] === 0;
?>
<div class="wpacu_plugin_details_top_area wpacu-pm-plugin-header wpacu-pm-plugin-header--<?php echo esc_attr($wpacuPluginHeaderVariant); ?>">
    <div class="wpacu_plugin_expand_contract_area">
        <button type="button"
                class="wpacu_wp_button wpacu_wp_button_secondary"
                aria-expanded="<?php echo $wpacuPluginView['plugin_area_state'] === 'expanded' ? 'true' : 'false'; ?>"
                aria-label="<?php esc_attr_e('Expand or collapse this plugin', 'wp-asset-clean-up-pro'); ?>">
            <img class="wpacu_ajax_loader wpacu_hide"
                 align="top"
                 src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>"
                 alt="" />
            <span class="dashicons" aria-hidden="true"></span>
        </button>
    </div>

    <div class="wpacu-pm-plugin-identity">
        <div class="wpacu-pm-plugin-title-line">
            <span class="wpacu_plugin_title"><span data-wpacu-plugin-search-highlight><?php echo esc_html($pluginData['title']); ?></span><?php if (!empty($pluginData['version'])) { ?> <span class="wpacu-pm-plugin-version">v<?php echo esc_html($pluginData['version']); ?></span><?php } ?></span>

            <?php if ($pluginData['network_activated']) { ?>
                <span title="<?php esc_attr_e('Network Activated', 'wp-asset-clean-up-pro'); ?>"
                      class="dashicons dashicons-admin-multisite wpacu-tooltip wpacu-pm-network-activated"></span>
            <?php } ?>

            <span class="wpacu-pm-plugin-statuses"
                  data-wpacu-layout-plugin-statuses
                  aria-live="polite">
                <span data-wpacu-layout-always-loaded-status<?php echo $wpacuIsAlwaysLoaded ? '' : ' hidden'; ?>><?php
                    echo PluginsManagerFrontLayout::getAlwaysLoadedStatus($wpacuAlwaysLoadedStatusType);
                ?></span>

                <span class="wpacu-pm-status-badge wpacu-pm-status-badge--unload"
                      data-wpacu-layout-header-count="unload"
                      data-count="<?php echo (int)$wpacuPluginView['unload_rules_count']; ?>"
                      data-wpacu-count-singular="<?php esc_attr_e('unload rule', 'wp-asset-clean-up-pro'); ?>"
                      data-wpacu-count-plural="<?php esc_attr_e('unload rules', 'wp-asset-clean-up-pro'); ?>"
                      <?php echo $wpacuIsAlwaysLoaded ? 'hidden' : ''; ?>>
                    <?php
                    printf(
                        esc_html(
                            _n(
                                '%d unload rule',
                                '%d unload rules',
                                $wpacuPluginView['unload_rules_count'],
                                'wp-asset-clean-up-pro'
                            )
                        ),
                        (int)$wpacuPluginView['unload_rules_count']
                    );
                    ?>
                </span>

                <span class="wpacu-pm-status-badge wpacu-pm-status-badge--load"
                      data-wpacu-layout-header-count="load"
                      data-count="<?php echo (int)$wpacuPluginView['load_exceptions_count']; ?>"
                      data-wpacu-count-singular="<?php esc_attr_e('exception', 'wp-asset-clean-up-pro'); ?>"
                      data-wpacu-count-plural="<?php esc_attr_e('exceptions', 'wp-asset-clean-up-pro'); ?>"
                      <?php echo (int)$wpacuPluginView['load_exceptions_count'] === 0 ? 'hidden' : ''; ?>>
                    <?php
                    printf(
                        esc_html(
                            _n(
                                '%d exception',
                                '%d exceptions',
                                $wpacuPluginView['load_exceptions_count'],
                                'wp-asset-clean-up-pro'
                            )
                        ),
                        (int)$wpacuPluginView['load_exceptions_count']
                    );
                    ?>
                </span>
            </span>
        </div>

        <div class="wpacu_plugin_path" data-wpacu-plugin-search-highlight><?php echo esc_html($pluginData['path']); ?></div>
    </div>
</div>
