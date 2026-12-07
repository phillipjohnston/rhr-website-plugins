<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\MetaBoxes;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\Update;

class PagePluginLoading
{
    /**
     * @param int $postId
     * @param array $savedChanges Manager settings already persisted during this request.
     * @param SiteOptionLock|null $saveLock Guard for the two manager writes.
     *
     * @return bool Whether the server cleared caches.
     */
    public static function savePageBypass($postId, $savedChanges = array(), $saveLock = null)
    {
        if ( ! isset($_POST['wpacu_pm_no_load_initial']) ) {
            return false; // The manager did not render a Page Options panel.
        }
        $type     = $postId > 0 ? 'post' : 'front_page';
        $options  = self::savedPageOptions($postId, $type);
        $selected = isset($_POST['wpacu_pm_no_load']) && $_POST['wpacu_pm_no_load'] === '1';
        if ($selected === ($_POST['wpacu_pm_no_load_initial'] === '1') || $selected === (! empty($options['no_wpacu_load']))) {
            if ($saveLock) {
                $saveLock->release();
            }
            if ($savedChanges && isset($_POST['wpacu_pm_recover_page'])) {
                self::clearCaches();
                return true;
            }
            return false;
        }
        unset($options['_page_uri'], $options['no_wpacu_load']);
        if ($selected) {
            $options['no_wpacu_load'] = '1';
        }
        if ( ! $saveLock || $saveLock->isOwned() ) {
            Update::storePageOptions($postId, $type, $options);
        }
        $saved = self::savedPageOptions($postId, $type);
        if ($saveLock) {
            $saveLock->release();
        }
        if ($selected !== (! empty($saved['no_wpacu_load']))) {
            $messages = array();
            if ($savedChanges) {
                self::clearCaches();
                if (isset($savedChanges['plugins'])) {
                    $messages[] = __('Your plugin rules were saved.', 'wp-asset-clean-up-pro');
                }
                if (isset($savedChanges['plugins_keep_loaded_pages'])) {
                    $messages[] = __('Your choice for “Disable plugin unloading on this page” was saved.', 'wp-asset-clean-up-pro');
                }
            }
            $messages[] = __('The page exclusion could not be saved. Reload the manager and try again.', 'wp-asset-clean-up-pro');
            wp_die(esc_html(implode(' ', $messages)), '', array('response' => 500));
        }

        // The excluded page may no longer load the manager after the redirect.
        self::clearCaches();
        return true;
    }

    /**
     * @return void
     */
    public static function clearCaches()
    {
        OptimizeCommon::clearCache();
        OptimizeCommon::clearAutoptimizeCache();
    }

    private static function savedPageOptions($postId, $type)
    {
        if ($type === 'front_page') {
            // The manager can read homepage options before writing its rule changes.
            unset($GLOBALS['wpacu_get_page_options_front_page'], $GLOBALS['wpacu_global_data_json_decoded']);
        }
        return (array) MetaBoxes::getSavedPageOptions($postId, $type);
    }

    /**
     * @param int $postId Zero for the posts homepage.
     *
     * @return bool
     */
    public static function isEnabled($postId)
    {
        // WordPress reads the current site's option even after switch_to_blog().
        $data = wpacuJsonDecodeToArray(get_option(WPACU_PLUGIN_ID . '_global_data'));
        return $postId > 0 ? !empty($data['plugins_keep_loaded_pages']['posts'][$postId])
            : !empty($data['plugins_keep_loaded_pages']['homepage']);
    }

    public static function applySelection(&$data, $postId)
    {
        if (!isset($_POST['wpacu_keep_plugins_initial']) || !in_array($_POST['wpacu_keep_plugins_initial'], array('0', '1'), true)) {
            return false;
        }
        $selected = isset($_POST['wpacu_keep_plugins_loaded']) && $_POST['wpacu_keep_plugins_loaded'] === '1';
        if ($selected === ($_POST['wpacu_keep_plugins_initial'] === '1')) {
            return false;
        }
        if ($postId > 0) {
            if ($selected) {
                $data['plugins_keep_loaded_pages']['posts'][(int)$postId] = 1;
            } else {
                unset($data['plugins_keep_loaded_pages']['posts'][(int)$postId]);
                if (empty($data['plugins_keep_loaded_pages']['posts'])) {
                    unset($data['plugins_keep_loaded_pages']['posts']);
                }
            }
        } elseif ($selected) {
            $data['plugins_keep_loaded_pages']['homepage'] = 1;
        } else {
            unset($data['plugins_keep_loaded_pages']['homepage']);
        }
        if (empty($data['plugins_keep_loaded_pages'])) {
            unset($data['plugins_keep_loaded_pages']);
        }
        return true;
    }

}
