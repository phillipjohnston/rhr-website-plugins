<?php
namespace WpAssetCleanUp\Admin;

use WpAssetCleanUp\Misc;

/** Coordinate Plugins Manager and Tools writes to the site's global configuration. */
class PluginsManagerStorage
{
    /**
     * @param bool $forUninstall Whether this guard protects the complete uninstall cleanup.
     * @param string $toolsSection Tools destination for a failed form submission.
     *
     * @return SiteOptionLock|null The guard, when owned by this caller.
     */
    public static function lock($forUninstall = false, $toolsSection = '')
    {
        global $wpdb;

        $name = 'wpacu_plugins_' . substr(hash('sha256', DB_NAME . '|' . $wpdb->options), 0, 48);
        $name = apply_filters('wpacu_internal_plugins_manager_storage_lock_name', $name);
        $lock = null;
        if ($name !== null) {
            $lock = SiteOptionLock::acquire($name, 5, true, $forUninstall);
            if ( ! $lock ) {
                if ($toolsSection !== '') {
                    Tools::redirectAfterLockFailure($toolsSection, 'manager');
                }
                if (SiteOptionLock::needsBackendReset()) {
                    SiteOptionLock::stopForBackendReset();
                }
                self::fail(__('The Plugins Manager database lock is unavailable. Reload the page and retry the change.', 'wp-asset-clean-up'));
            }
        }

        // A form or the early loader may have read the option before this worker was allowed to write.
        wp_cache_delete(WPACU_PLUGIN_ID . '_global_data', 'options');
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');
        unset($GLOBALS['wpacu_global_data_json_decoded'], $GLOBALS['wpacu_get_page_options_front_page'], $GLOBALS['wpacu_no_load_matches']);
        return $lock;
    }

    /**
     * @param SiteOptionLock|null $lock
     *
     * @return void
     */
    public static function verifyLock($lock)
    {
        if ($lock === null) {
            do_action('wpacu_internal_plugins_manager_verify_external_lock');
            return;
        }
        if ( ! $lock->isOwned() ) {
            self::fail(__('The database connection changed during the save. Reload the page and retry the change.', 'wp-asset-clean-up'));
        }
    }

    /**
     * Read persisted data independently of the helper's mirror of its attempted write.
     *
     * @return array
     */
    public static function read()
    {
        global $wpdb;

        $raw = $wpdb->get_var($wpdb->prepare(
            "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s",
            WPACU_PLUGIN_ID . '_global_data'
        ));
        if ($wpdb->last_error === '') {
            if ($raw === null || $raw === '') {
                return array();
            }
            $data = wpacuJsonDecodeToArray(maybe_unserialize($raw), null);
            if (is_array($data)) {
                return $data;
            }
        }
        self::fail(__('The stored configuration could not be read. Reload the page and retry the change.', 'wp-asset-clean-up'));
    }

    /**
     * Verify the requested settings and the destination's locally generated context map.
     *
     * @param array $requested
     * @param SiteOptionLock|null $lock
     *
     * @return void
     */
    public static function write($requested, $lock)
    {
        self::verifyLock($lock);

        $json = wp_json_encode($requested);
        if ($json === false) {
            self::fail(__('The submitted configuration could not be encoded. Review it and retry the change.', 'wp-asset-clean-up'));
        }
        $optionName = WPACU_PLUGIN_ID . '_global_data';
        $beforeSave = static function ($value, $name) use ($optionName, $lock, &$requested) {
            if ($name === $optionName) {
                // Map generation can query the database. Check for a reconnect after it finishes.
                self::verifyLock($lock);
                $prepared = wpacuJsonDecodeToArray($value, null);
                if ( ! is_array($prepared) ) {
                    self::fail(__('The global configuration could not be prepared for storage. Review the settings and retry.', 'wp-asset-clean-up'));
                }
                unset($requested['plugins_request_context_map']);
                if (isset($prepared['plugins_request_context_map'])) {
                    $requested['plugins_request_context_map'] = $prepared['plugins_request_context_map'];
                }
            }
            return $value;
        };
        add_filter('wpacu_internal_add_update_option_value', $beforeSave, PHP_INT_MAX, 2);
        try {
            Misc::addUpdateOption($optionName, $json);
        } finally {
            remove_filter('wpacu_internal_add_update_option_value', $beforeSave, PHP_INT_MAX);
        }

        self::verifyLock($lock);
        $stored = self::read();
        $GLOBALS['wpacu_global_data_json_decoded'] = $stored;

        // JSON object member order has no meaning; keep strict types and list ordering within each section.
        ksort($requested);
        ksort($stored);
        if ($requested !== $stored) {
            self::fail(__('The stored configuration differs from the requested changes. Reload the page, review the saved settings and retry.', 'wp-asset-clean-up'));
        }
    }

    /**
     * @param string $message
     *
     * @return void
     */
    public static function fail($message)
    {
        if (defined('DOING_AJAX') && DOING_AJAX && isset($_POST['action']) && in_array($_POST['action'], array(
            WPACU_PLUGIN_ID . '_update_plugin_row_state', WPACU_PLUGIN_ID . '_update_plugins_row_state_in_area'
        ), true)) {
            wp_send_json_error(array('message' => $message), 409);
        }
        wp_die(esc_html($message), '', array('response' => 409, 'back_link' => true));
    }
}
