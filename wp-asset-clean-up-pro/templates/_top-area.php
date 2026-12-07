<?php
/*
 * No direct access to this file
 */
if (! isset($data)) {
	exit;
}

use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;

// [wpacu_pro]
use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUpPro\Admin\PluginsManagerAdminPro;
use WpAssetCleanUpPro\Admin\MiscAdminPro;
// [/wpacu_pro]

$wpacuTopAreaLinks = array(
	'admin.php?page=wpassetcleanup_settings' => array(
		'icon' => '<span class="dashicons dashicons-admin-generic"></span>',
		'title' => esc_html__('Settings', 'wp-asset-clean-up'),
		'page' => 'wpassetcleanup_settings'
	),

	'admin.php?page=wpassetcleanup_assets_manager' => array(
		'icon' => '<span class="dashicons dashicons-media-code"></span>',
		'title' => esc_html__('CSS &amp; JS Manager', 'wp-asset-clean-up'),
		'page'  => 'wpassetcleanup_assets_manager',
	),

	'admin.php?page=wpassetcleanup_plugins_manager' => array(
		'icon' => '<span class="dashicons dashicons-admin-plugins"></span>',
		'title' => esc_html__('Plugins Manager', 'wp-asset-clean-up'),
		'page'  => 'wpassetcleanup_plugins_manager',
	),

	'admin.php?page=wpassetcleanup_overview' => array(
		'icon' => '<span class="dashicons dashicons-media-text"></span>',
		'title' => esc_html__('Overview', 'wp-asset-clean-up'),
		'page'  => 'wpassetcleanup_overview'
	),

	'admin.php?page=wpassetcleanup_tools' => array(
		'icon' => '<span class="dashicons dashicons-admin-tools"></span>',
		'title' => esc_html__('Tools', 'wp-asset-clean-up'),
		'page' => 'wpassetcleanup_tools'
	),
	'admin.php?page=wpassetcleanup_license' => array(
		'icon' => '<span class="dashicons dashicons-awards"></span>',
		'title' => esc_html__('License', 'wp-asset-clean-up'),
		'page' => 'wpassetcleanup_license'
	),
	'admin.php?page=wpassetcleanup_get_help' => array(
		'icon' => '<span class="dashicons dashicons-sos"></span>',
		'title' => esc_html__('Help', 'wp-asset-clean-up'),
		'page' => 'wpassetcleanup_get_help'
	)
);

global $current_screen;

// [wpacu_pro]
$wpacuValidLicense = false; // default

$licenseKeyValue     = get_option(WPACU_PLUGIN_ID . '_pro_license_key');
$licenseStatus       = get_option(WPACU_PLUGIN_ID . '_pro_license_status');

$isLicenseInDb       = ($licenseKeyValue !== '' && strlen($licenseKeyValue) === 32);
$isLicenseWithStatus = in_array($licenseStatus, array('valid', 'expired', 'site_inactive', 'invalid', 'disabled'));

$wpacuExpiredLicense  = (strtolower($licenseStatus) === 'expired');
$wpacuValidLicense    = (strtolower($licenseStatus) === 'valid');
$wpacuInvalidLicense  = (strtolower($licenseStatus) === 'invalid');
$wpacuDisabledLicense = (strtolower($licenseStatus) === 'disabled');

$wpacuNoStatusLicense = (! $wpacuExpiredLicense && ! $wpacuValidLicense);

$data['plugins_manager_front_enable'] = ! PluginsManagerAdminPro::isPluginsManagerDisabled();
$data['plugins_manager_dash_enable']  = ! PluginsManagerAdminPro::isPluginsManagerDisabled('dash');
// [/wpacu_pro]

$wpacuCurrentPage = isset($data['page']) ? $data['page'] : false;

if (! $wpacuCurrentPage) {
	$wpacuCurrentPage = str_replace(
		array(str_replace(' ', '-', strtolower(WPACU_PLUGIN_TITLE)) . '_page_', 'toplevel_page_', 'admin_page_'),
		'',
		$current_screen->base
	);
}

$wpacuDefaultPageUrl = esc_url(admin_url(Misc::arrayKeyFirst($wpacuTopAreaLinks)));

$goBackToCurrentUrl = '&_wp_http_referer=' . urlencode( wp_unslash( $_SERVER['REQUEST_URI'] ) );

$isSettingsCurrentPage = ($wpacuCurrentPage !== WPACU_PLUGIN_ID . '_settings');
?>
<div id="wpacu-top-area">
    <div id="wpacu-logo-wrap">
        <a href="<?php echo esc_url($wpacuDefaultPageUrl); ?>">
            <img alt="" src="<?php echo WPACU_PLUGIN_URL; ?>/assets/images/asset-cleanup-logo.png" />
            <div class="wpacu-version-sign wpacu-pro">
                <div>
                    PRO<div class="wpacu-version-text">v<?php echo WPACU_PLUGIN_VERSION; ?></div>
                </div>
            </div>
        </a>
    </div>

    <div id="wpacu-quick-actions">
        <span class="wpacu-actions-title"><?php _e('QUICK ACTIONS', 'wp-asset-clean-up'); ?>:</span>
        <form method="post" action="<?php echo esc_url(OptimizeCommon::generateClearCachingUrl()); ?>" style="display: inline;">
            <input type="hidden" name="action" value="assetcleanup_clear_assets_cache" />
            <input type="hidden" name="wpacu_dash_area" value="1" />
            <?php echo OptimizeCommon::getClearCacheNonceField('wpacu_header_clear_cache_nonce'); ?>
            <button type="submit" class="wpacu-clear-cache-link" style="padding: 0; border: 0; background: transparent; color: #004567; font: inherit; cursor: pointer;">
                <span class="dashicons dashicons-update"></span> <?php _e('Clear CSS/JS Files Cache', 'wp-asset-clean-up'); ?>
            </button>
        </form>
        |
        <?php
        if ($isSettingsCurrentPage) {
        ?>
        <a style="text-decoration: none; color: #74777b;" href="<?php echo esc_url(admin_url('admin.php?page=wpassetcleanup_settings&wpacu_selected_tab_area=wpacu-setting-test-mode')); ?>">
        <?php
        }

        echo esc_html__('TEST MODE', 'wp-asset-clean-up').': ';

        if (Main::instance()->settings['test_mode']) {
            echo '<strong style="color: green;">ON</strong> ';
            echo '<span style="font-weight: 300; font-style: italic;">* settings only apply to you (logged-in admin)</span>';
        } else {
            echo 'OFF ';
	        echo '<span style="font-weight: 300; font-style: italic;">* settings apply to any visitor</span>';
        }

        if ($isSettingsCurrentPage) {
        ?>
        </a>
        <?php
        }
        ?>
    </div>

    <div class="wpacu_clearfix"></div>
</div>

<div class="wpacu-tabs wpacu-tabs-style-topline">
    <nav>
        <ul>
			<?php
            foreach ($wpacuTopAreaLinks as $wpacuLink => $wpacuInfo) {
                $wpacuTopLinkTitle = '';

                $wpacuIsCurrentPage            = ($wpacuCurrentPage  === $wpacuInfo['page']);
	            $wpacuIsAssetsManagerPageLink  = ($wpacuInfo['page'] === 'wpassetcleanup_assets_manager');
	            $wpacuIsPluginsManagerPageLink = ($wpacuInfo['page'] === 'wpassetcleanup_plugins_manager');
                if ($wpacuIsPluginsManagerPageLink && !\WpAssetCleanUp\Admin\PluginsManagerAdmin::currentUserCanViewManager()) { continue; }
	            $wpacuIsOverviewPageLink       = ($wpacuInfo['page'] === 'wpassetcleanup_overview');
                $wpacuIsLicensePageLink        = ($wpacuInfo['page'] === 'wpassetcleanup_license');
                ?>
                <li data-wpacu-top-menu-tab-item="<?php echo $wpacuInfo['page']; ?>"
                    class="<?php if ($wpacuIsCurrentPage) { echo ' wpacu-tab-current '; }
                    ?>">
                    <?php
                    // [wpacu_pro]
                    if ($wpacuIsLicensePageLink && $wpacuValidLicense) {
                        ?>
                        <span class="extra-info license-status active">active</span>
                        <?php
                    } elseif ($wpacuIsLicensePageLink && $wpacuDisabledLicense) {
	                    ?>
	                    <span class="extra-info license-status inactive">disabled</span>
	                    <?php
                    } elseif ($wpacuIsLicensePageLink && $wpacuExpiredLicense) {
                    ?>
	                <span class="extra-info license-status inactive">expired</span>
	                <?php
                    } elseif ($wpacuIsLicensePageLink && $wpacuNoStatusLicense) {
	                    ?>
                        <span class="extra-info license-status inactive">inactive</span>
	                    <?php
                    }
                    // [/wpacu_pro]

                    if ($wpacuIsAssetsManagerPageLink) {
                        $totalUnloadedAssets = MiscAdminPro::getTotalPageAndArchiveUnloads();
                        ?>
                        <span class="extra-info wpacu-unload-count <?php echo $totalUnloadedAssets > 0 ? 'assets-unloaded-true' : 'assets-unloaded-false'; ?>">
                            <button type="button" class="wpacu-count-help" aria-expanded="false" aria-controls="wpacu-css-unload-help" aria-label="<?php esc_attr_e('About the CSS/JS unload count', 'wp-asset-clean-up-pro'); ?>"><span class="dashicons dashicons-info" aria-hidden="true"></span></button>
                            <?php if ($totalUnloadedAssets > 0) { ?>
                                <strong><?php echo (int)$totalUnloadedAssets; ?></strong> <?php echo esc_html(_n('unload rule', 'unload rules', $totalUnloadedAssets, 'wp-asset-clean-up-pro')); ?>
                            <?php } else { ?>
                                <?php esc_html_e('No unload rules', 'wp-asset-clean-up-pro'); ?>
                            <?php } ?>
                        </span>
                        <?php
                    }

                    if ($wpacuIsPluginsManagerPageLink) {
                        // [wpacu_pro]
                        $totalPluginRules = PluginsManagerAdmin::getEnabledUnloadRuleCount();
                        $pluginRulesTitle = __('Enabled unload rules across the front-end and Dashboard. Matching load exceptions take priority.', 'wp-asset-clean-up-pro');
                        $wpacuTopLinkTitle = $pluginRulesTitle;

                        $pluginsManagerFrontDisabled = PluginsManagerAdminPro::isPluginsManagerDisabled();
                        $pluginsManagerDashDisabled  = PluginsManagerAdminPro::isPluginsManagerDisabled('dash');

	                    if ($totalPluginRules === 0) {
		                    ?>
                        	<span class="extra-info assets-unloaded-false" title="<?php echo esc_attr($pluginRulesTitle); ?>"><span class="dashicons dashicons-warning"></span> <?php esc_html_e('No enabled unload rules', 'wp-asset-clean-up-pro'); ?></span>
		                    <?php
	                    } elseif ($totalPluginRules > 0) {
                            $opacityLevel = '';

                            if ($pluginsManagerFrontDisabled && $pluginsManagerDashDisabled) {
                                $opacityLevel = '0.5';
                            } elseif ( ! $pluginsManagerFrontDisabled || ! $pluginsManagerDashDisabled ) {
                                $opacityLevel = '0.75';
                            }
		                    ?>
		                    <span class="extra-info assets-unloaded-true" title="<?php echo esc_attr($pluginRulesTitle); ?>"
                                <?php if ($opacityLevel) { echo 'style="opacity: '.$opacityLevel.'"'; } ?>>
			                    <strong><?php echo (int)$totalPluginRules; ?></strong> unload rule<?php echo ($totalPluginRules > 1) ? 's' : ''; ?>
		                    </span>
		                    <?php
	                    }
                        // [/wpacu_pro]
                    }

                    if ($wpacuIsOverviewPageLink) {
                        ?>
                        <span class="extra-info assets-unloaded-true" style="color: #004567;"><?php esc_html_e('+ Bulk Changes', 'wp-asset-clean-up'); ?></span>
                        <?php
                    }
                    ?>
                    <a <?php if (isset($wpacuInfo['target']) && $wpacuInfo['target'] === '_blank') { ?> target="_blank" <?php } ?>
                            <?php if ($wpacuTopLinkTitle !== '') { ?>title="<?php echo esc_attr($wpacuTopLinkTitle); ?>"<?php } ?>
                            href="<?php echo esc_url(admin_url($wpacuLink)); ?>">
                        <?php echo wp_kses($wpacuInfo['icon'], array('span' => array('class' => array()))); ?> <span><?php echo esc_html($wpacuInfo['title']); ?></span>
                    </a>
                </li>
			<?php } ?>
        </ul>
    </nav>
</div><!-- /tabs -->
<div id="wpacu-css-unload-help" class="wpacu-count-popover" role="region" aria-labelledby="wpacu-css-unload-help-heading" hidden>
    <button type="button" class="wpacu-count-popover-close" aria-label="<?php esc_attr_e('Close explanation', 'wp-asset-clean-up-pro'); ?>"><span class="dashicons dashicons-no-alt" aria-hidden="true"></span></button>
    <strong id="wpacu-css-unload-help-heading"><?php esc_html_e('What does this number include?', 'wp-asset-clean-up-pro'); ?></strong>
    <p><?php esc_html_e('Saved CSS/JS unload rules for:', 'wp-asset-clean-up-pro'); ?></p>
    <ul>
        <li><?php esc_html_e('Individual pages and the homepage.', 'wp-asset-clean-up-pro'); ?></li>
        <li><?php esc_html_e('Individual category, tag, custom taxonomy term and author archives.', 'wp-asset-clean-up-pro'); ?></li>
        <li><?php esc_html_e('Search, Date, 404 and custom post type archives. Search and Date rules apply to all searches and dates.', 'wp-asset-clean-up-pro'); ?></li>
    </ul>
    <p><?php esc_html_e('Site-wide rules and bulk rules for post types, taxonomies or all authors are excluded.', 'wp-asset-clean-up-pro'); ?></p>
    <p><?php esc_html_e('Matching load exceptions take priority. This counts saved rules, not files actually unloaded on the current page.', 'wp-asset-clean-up-pro'); ?></p>
</div>
