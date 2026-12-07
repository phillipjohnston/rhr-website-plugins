<?php
/** @noinspection MultipleReturnStatementsInspection */

namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUpPro\Admin\MiscAdminPro;
use WpAssetCleanUpPro\Admin\OwnAssetsAdminPro;

/**
 * Pro-only additions for WpAssetCleanUp\OwnAssets.
 *
 * This class is loaded only by the Pro package. The shared OwnAssets.php exposes
 * wpacu_internal_* hooks at the old Pro-only insertion points, and this class
 * attaches the Pro behaviour there.
 */
class OwnAssetsPro
{
    /**
     * Keep the exact Pro Chosen JS branches before the default .wpacu_chosen_select branch.
     *
     * @param string $extraBranches
     *
     * @return string
     */
    public static function chosenScriptInlineExtraBranches($extraBranches)
    {
        return <<<'JS'
        else if ($(this).hasClass('wpacu_plugin_manage_via_post_type_dd')) {
            /*
            * [Post Types DD]
            */
            $('.wpacu_chosen_select.wpacu_plugin_manage_via_post_type_dd').chosen({'width':'100%'});
            /*
            * [/Post Types DD]
            */
        } else if ($(this).hasClass('wpacu_plugin_manage_via_tax_dd')) {
            /*
            * [Taxonomy Archive Pages DD]
            */
            $('.wpacu_chosen_select.wpacu_plugin_manage_via_tax_dd').chosen({'width':'100%'});
            /*
            * [/Taxonomy Archive Pages DD]
            */
        } else if ($(this).hasClass('wpacu_plugin_manage_via_archive_dd')) {
            /*
            * [Archive Types DD]
            */
            $('.wpacu_chosen_select.wpacu_plugin_manage_via_archive_dd').chosen({'width':'100%'});
            /*
            * [/Archive Types DD]
            */
        } else if ($(this).hasClass('wpacu_plugin_manage_logged_in_via_role_dd')) {
            /*
            * [User Roles DD]
            */
            $('.wpacu_chosen_select.wpacu_plugin_manage_logged_in_via_role_dd').chosen({'width':'100%'});
            /*
            * [/User Roles DD]
            */
        } else if ($(this).hasClass('wpacu-input-element')) {
            $('select.wpacu-input-element.wpacu_chosen_select').chosen();
        }
JS;
    }

    /**
     * @return void
     */
    public static function inlineAdminFooterCode()
    {
        }

    /**
     * @param object $ownAssets
     *
     * @return void
     */
    public static function afterEnqueuePublicAssets($ownAssets)
    {
        // e.g. for "Unload on All Pages of "post" post type when a taxonomy (e.g. Category, Tag) has a value"
        if (Main::instance()->isFrontendEditView && is_object($ownAssets) && method_exists($ownAssets, 'loadjQueryChosen')) {
            $ownAssets->loadjQueryChosen();
        }
    }

    /**
     * @param bool   $loadJQueryChosen
     * @param string $page
     * @param bool   $isDashManageAssetsPage
     * @param bool   $isEditPostAreaWithCssJsManagerEnabled
     *
     * @return bool
     */
    public static function loadJQueryChosenAdmin($loadJQueryChosen, $page, $isDashManageAssetsPage, $isEditPostAreaWithCssJsManagerEnabled)
    {
        if ($loadJQueryChosen) {
            return true;
        }

        // "Plugins Manager" -- "IN FRONTEND VIEW (your visitors)" OR "Plugins Manager" -- "IN THE DASHBOARD /wp-admin/"
        if ($page === WPACU_PLUGIN_ID . '_plugins_manager') {
            $managePluginsSubPage = (isset($_GET['wpacu_sub_page']) && $_GET['wpacu_sub_page']) ? $_GET['wpacu_sub_page'] : 'manage_plugins_front';

            return in_array($managePluginsSubPage, array('manage_plugins_front', 'manage_plugins_dash'), true);
        }

        return false;
    }

    /**
     * @return void
     */
    public static function sweetAlertNotifications()
    {
        OwnAssetsAdminPro::sweetAlertNotifications();
    }

    /**
     * @param bool $clearCacheViaAjax
     *
     * @return bool
     */
    public static function clearCacheViaAjax($clearCacheViaAjax)
    {
        if ($clearCacheViaAjax) {
            return true;
        }

        // After updating the "Plugins Manager" (front-end view)
        return is_admin() &&
               Misc::getVar('request', 'page') === WPACU_PLUGIN_ID . '_plugins_manager' &&
               Misc::getVar('get', 'wpacu_sub_page') === 'manage_plugins_front' &&
               (int)get_transient(WPACU_PLUGIN_ID . '_plugins_manager_updated') === 1;
    }

    /**
     * @param bool $loadScriptCoreJs
     * @param bool $isManageInTheDashboardEnabledOnEditPostOrTaxonomy
     *
     * @return bool
     */
    public static function loadScriptCoreJsAdmin($loadScriptCoreJs, $isManageInTheDashboardEnabledOnEditPostOrTaxonomy)
    {
        if ($loadScriptCoreJs) {
            return true;
        }

        return MainPro::isTaxonomyEditPage() && $isManageInTheDashboardEnabledOnEditPostOrTaxonomy;
    }

    /**
     * @param string $fetchUrlDashboardView
     * @param int    $postId
     *
     * @return string
     */
    public static function fetchUrlDashboardView($fetchUrlDashboardView, $postId)
    {
        if ($fetchUrlDashboardView) {
            return $fetchUrlDashboardView;
        }

        global $pagenow;

        // Edit Taxonomy (Dashboard)
        if ($pagenow === 'term.php' && ($taxonomy = Misc::getVar('get', 'taxonomy')) && ($tagId = Misc::getVar('get', 'tag_ID'))) {
            return MiscAdminPro::getPageUrl($taxonomy, (int)$tagId);
        }

        return '';
    }

    /**
     * @param string $submitTicketLink
     *
     * @return string
     */
    public static function ajaxDirectFetchErrorSubmitTicketLink($submitTicketLink)
    {
        return 'https://www.gabelivan.com/contact/?utm_source=wpacu_plugin_user&utm_medium=wpacu_ajax_direct_call_error';
    }

    /**
     * @param array $wpacuObjectData
     *
     * @return array
     */
    public static function confirmAlertMessages($wpacuObjectData)
    {
        $wpacuObjectData['mark_license_valid_confirm_msg'] =
            __('Please note that you should continue only if you already tried "Activate License" button and it did not work to validate the license and you followed the alternative steps that were just mentioned on points 1 and 2.', 'wp-asset-clean-up-pro')."\n\n".
            __('Confirm this action or cancel it!', 'wp-asset-clean-up-pro');

        $wpacuObjectData['inline_auto_js_files_confirm_msg'] = 'If you automatically want to inline all JavaScript (.js) files smaller than the chosen size in KB, please make sure to test your website after you enable this option.'."\n\n".
                                                               'This can lead to broken functionality as, some JavaScript code could be meant to load later during the page load, so extra attention needs to be paid.'."\n\n".
                                                               'The feature should be used mostly by advanced users (e.g. developers) who know what they are doing. Do not worry, your website can be fast, even if you do not enable this feature.'."\n\n".
                                                               'To continue, please confirm by pressing "OK", or cancel to avoid enabling this option if you are not sure if it is the right thing to do.';

        $wpacuObjectData['script_is_parent_alert'] = 'This JavaScript is having the following "children" that depend on it (at least that\'s how it was marked): {wpacu_script_child_handles}.' . "\n\n" .
                                                     'If this file is loaded AFTER its "children" (e.g. by either applying "async" or "defer"), then you might end up with broken functionality as it is likely the order of the loaded files would be changed.' . "\n\n" .
                                                     'Please test carefully if you decided to continue OR make sure its "children" handles are also having the same attribute applied.';

        $wpacuObjectData['parent_asset_media_query_load_alert'] = 'This [asset_type] has other "children" files connected to it that might not load in the same way if you apply any media query rule.' . "\n\n" .
                                                                  'Please test the page in both mobile and desktop view if you decide to add a rule, making sure everything is loading fine.' . "\n\n" .
                                                                  'Click "OK" to continue and set the rule or "Cancel" if you have any doubts about taking this action.';

        return $wpacuObjectData;
    }

    /**
     * @param array $wpacuObjectData
     *
     * @return array
     */
    public static function securityNonces($wpacuObjectData)
    {
        $wpacuObjectData['wpacu_update_plugin_setting_nonce']         = wp_create_nonce('wpacu_update_plugin_setting_nonce');
        $wpacuObjectData['wpacu_update_plugin_row_state_nonce']       = wp_create_nonce('wpacu_update_plugin_row_state_nonce');
        $wpacuObjectData['wpacu_area_update_plugins_row_state_nonce'] = wp_create_nonce('wpacu_area_update_plugins_row_state_nonce');

        return $wpacuObjectData;
    }
}
