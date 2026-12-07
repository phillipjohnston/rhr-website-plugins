<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Misc;
use WpAssetCleanUpPro\Admin\LicensePro;

/**
 * Class MenuPro
 * @package WpAssetCleanUpPro
 */
class MenuPro
{
    /**
     * @return void
     */
    public static function maybeRedirectFeatureRequestPage()
    {
        if (Misc::getVar('get', 'page') !== WPACU_PLUGIN_ID . '_feature_request') {
            return;
        }

        header('Location: '.WPACU_PLUGIN_FEATURE_REQUEST_URL.'?utm_source=plugin_feature_request_from_pro');
        exit();
    }

    /**
     * @param string $pluginPagePrefix
     *
     * @return string
     */
    public static function filterAdminBodyClassPluginPagePrefix($pluginPagePrefix)
    {
        return 'asset-cleanup-pro';
    }

    /**
     * @param string $licenseSubmenuLabel
     *
     * @return string
     */
    public static function filterLicenseSubmenuLabel($licenseSubmenuLabel)
    {
        $wpacuAnyWarningSign = '';
        $licenseStatus = get_option(WPACU_PLUGIN_ID . '_pro_license_status');

        if (! $licenseStatus) {
            $licenseStatus = 'inactive'; // default if no value is found
        }

        if (in_array($licenseStatus, array('inactive', 'expired', 'invalid', 'disabled'))) {
            $wpacuAnyWarningSign = <<<HTML
&nbsp;<span id="wpacu-sidebar-menu-license-status" class="update-plugins" style="position: relative;">
	<span style="font-weight: 300; font-size: 11px;">{$licenseStatus}</span>
</span>
HTML;
        }

        return __('License', 'wp-asset-clean-up') . $wpacuAnyWarningSign;
    }

    /**
     * @param callable $licenseSubmenuCallback
     *
     * @return array
     */
    public static function filterLicenseSubmenuCallback($licenseSubmenuCallback)
    {
        return array(new LicensePro, 'licensePage');
    }
}
