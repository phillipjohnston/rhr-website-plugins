<?php
namespace WpAssetCleanUpPro\Admin;

/**
 * Class ToolsPro
 * @package WpAssetCleanUpPro\Admin
 */
class ToolsPro
{
    /**
     * Append Pro-only import confirmation messages.
     *
     * @param string $importedMessage
     * @param string $importedKey
     * @param array  $importDoneList
     * @param object $toolsClass
     *
     * @return string
     */
    public static function filterImportedMessage($importedMessage, $importedKey, $importDoneList, $toolsClass)
    {
        if ($importedKey === 'global_data') {
            $globalDataValues = $importDoneList['global_data_values'];

            if ( ( ! empty($globalDataValues['styles']['positions']) )
              || ( ! empty($globalDataValues['scripts']['positions']) ) ) {
                $importedMessage .= '<li>' . esc_html__( 'Any CSS/JS updated positions (to &lt;HEAD&gt; or &lt;BODY&gt;)', 'wp-asset-clean-up-pro' ) . '</li>';
            }

            if ( ( ! empty($globalDataValues['styles']['preloads']) )
              || ( ! empty($globalDataValues['scripts']['preloads']) ) ) {
                $importedMessage .= '<li>' . esc_html__( 'Any CSS/JS preloading (rel="preload")', 'wp-asset-clean-up-pro' ) . '</li>';
            }

            if ( ! empty($globalDataValues['scripts']['everywhere']) ) {
                $serialisedVal = maybe_serialize($globalDataValues['scripts']['everywhere']);

                if (is_string($serialisedVal) && ( (strpos($serialisedVal, 'async') !== false) || (strpos($serialisedVal, 'defer') !== false) ) ) {
                    $importedMessage .= '<li>' . esc_html__( 'Any defer/async attributes added site-wide to the JS files', 'wp-asset-clean-up-pro' ) . '</li>';
                }
            }

            if (    ( ! empty($globalDataValues['plugins']) )
                 || ( ! empty($globalDataValues['plugins_dash']) ) )  {
                $importedMessage .= '<li>' . esc_html__('Any plugin rules (e.g. unload, load exceptions) set in "PLUGINS MANAGER"') . '</li>';
            }
        }

        return $importedMessage;
    }

    /**
     * Append Pro-only records to the database/data architecture registry.
     *
     * @param array $registry
     *
     * @return array
     */
    public static function filterDatabaseStorageMapRegistry($registry)
    {
        if (! is_array($registry)) {
            $registry = array();
        }

        $pluginId = defined('WPACU_PLUGIN_ID') ? WPACU_PLUGIN_ID : 'wpassetcleanup';
        $metaPrefix = '_' . $pluginId . '_';

        // Enrich shared records with the main Pro code paths that extend their value structure.
        $sharedProSources = array(
            'global_settings' => array('pro/classes/SettingsPro.php', 'pro/classes/Admin/SettingsAdminPro.php'),
            'bulk_unload_rules' => array('pro/classes/MainPro.php', 'pro/classes/UpdatePro.php'),
            'global_structured_data' => array(
                'pro/classes/MainPro.php',
                'pro/classes/UpdatePro.php',
                'pro/classes/Admin/PluginsManagerRequestContextMap.php',
                'pro/classes/Admin/ImportExportPro.php',
            ),
        );

        foreach ($registry as $registryIndex => $registryEntry) {
            if (empty($registryEntry['id']) || empty($sharedProSources[$registryEntry['id']])) {
                continue;
            }

            $existingSources = isset($registryEntry['source']) && is_array($registryEntry['source'])
                ? $registryEntry['source']
                : array();
            $registry[$registryIndex]['source'] = array_values(array_unique(array_merge(
                $existingSources,
                $sharedProSources[$registryEntry['id']]
            )));
        }

        $registry[] = array(
            'id'        => 'pro_homepage_asset_data',
            'component' => __('Homepage advanced asset data', 'wp-asset-clean-up-pro'),
            'storage'   => 'option',
            'keys'      => array($pluginId . '_front_page_data'),
            'purpose'   => __('Homepage-specific async/defer attributes, positions, preloads and related advanced asset settings.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Homepage', 'wp-asset-clean-up-pro'),
            'format'    => __('JSON object', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Persistent Pro rule data. Updated when advanced homepage asset settings are saved.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Included', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/MainPro.php', 'pro/classes/UpdatePro.php', 'pro/classes/Admin/ImportExportPro.php'),
        );

        $registry[] = array(
            'id'        => 'pro_context_load_exceptions',
            'component' => __('Advanced context load exceptions', 'wp-asset-clean-up-pro'),
            'storage'   => 'option',
            'keys'      => array(
                $pluginId . '_post_type_via_tax_load_exceptions',
                $pluginId . '_tax_type_load_exceptions',
                $pluginId . '_author_type_load_exceptions',
                $pluginId . '_extras_load_exceptions',
            ),
            'purpose'   => __('Load exceptions for taxonomy relationships, taxonomy archives, author archives and special page types such as search, date archive and 404 pages.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Archive and request contexts', 'wp-asset-clean-up-pro'),
            'format'    => __('JSON objects', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Persistent Pro rule data. Individual options are removed when their exception lists become empty.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Included', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/LoadExceptionsPro.php', 'pro/classes/UpdatePro.php', 'pro/classes/Admin/ImportExportPro.php'),
        );

        $registry[] = array(
            'id'        => 'pro_post_advanced_asset_data',
            'component' => __('Advanced page asset data', 'wp-asset-clean-up-pro'),
            'storage'   => 'postmeta',
            'keys'      => array($metaPrefix . 'data'),
            'purpose'   => __('Per-page advanced asset attributes such as positions, preloads, async/defer settings and other Pro rule data.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Individual post object', 'wp-asset-clean-up-pro'),
            'format'    => __('JSON object', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Persistent object metadata. Removed with the post or when all advanced page data is cleared.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Included', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/MainPro.php', 'pro/classes/UpdatePro.php', 'pro/classes/Admin/ImportExportPro.php'),
        );

        $registry[] = array(
            'id'        => 'pro_term_asset_rules',
            'component' => __('Taxonomy term asset rules', 'wp-asset-clean-up-pro'),
            'storage'   => 'termmeta',
            'keys'      => array(
                $metaPrefix . 'no_load',
                $metaPrefix . 'load_exceptions',
                $metaPrefix . 'data',
            ),
            'purpose'   => __('Unload rules, load exceptions and advanced asset data stored for an individual taxonomy term archive.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Individual taxonomy term', 'wp-asset-clean-up-pro'),
            'format'    => __('JSON objects', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Persistent object metadata. Removed with the term or when the matching term rules are cleared.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Included', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/MainPro.php', 'pro/classes/UpdatePro.php', 'pro/classes/LoadExceptionsPro.php', 'pro/classes/Admin/ImportExportPro.php'),
        );

        $registry[] = array(
            'id'        => 'pro_author_asset_rules',
            'component' => __('Author archive asset rules', 'wp-asset-clean-up-pro'),
            'storage'   => 'usermeta',
            'keys'      => array(
                $metaPrefix . 'no_load',
                $metaPrefix . 'load_exceptions',
                $metaPrefix . 'data',
            ),
            'purpose'   => __('Unload rules, load exceptions and advanced asset data stored for an individual author archive.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Individual user/author', 'wp-asset-clean-up-pro'),
            'format'    => __('JSON objects', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Persistent object metadata. Removed with the user or when the matching author rules are cleared.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Included', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/MainPro.php', 'pro/classes/UpdatePro.php', 'pro/classes/LoadExceptionsPro.php', 'pro/classes/Admin/ImportExportPro.php'),
        );

        $registry[] = array(
            'id'        => 'pro_license_data',
            'component' => __('Pro license data', 'wp-asset-clean-up-pro'),
            'storage'   => 'option',
            'keys'      => array(
                $pluginId . '_pro_license_key',
                $pluginId . '_pro_license_status',
                LicenseInfoPro::OPTION_KEY,
                LicenseStatePro::GENERATION_OPTION,
                $pluginId . '_pro_license_response',
                $pluginId . '_pro_license_renewal_link',
            ),
            'purpose'   => __('License key, activation status and licensing response metadata used by the Pro updater and license screen.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Site license', 'wp-asset-clean-up-pro'),
            'format'    => __('Sensitive string/status/array data', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Can be removed from the License page after a failed deactivation, or during a full reset.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Not exported', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/Admin/LicensePro.php', 'pro/classes/Admin/LicenseInfoPro.php', 'pro/classes/Admin/LicenseStatePro.php', 'pro/classes/PluginUpdaterPro.php'),
            'sensitive' => true,
        );

        $registry[] = array(
            'id'        => 'pro_updater_cache',
            'component' => __('Pro updater response cache', 'wp-asset-clean-up-pro'),
            'storage'   => 'option',
            'patterns'  => array(
                $pluginId . '_edd_sl_*',
                $pluginId . '_edd_sl_failed_http_*',
            ),
            'purpose'   => __('Cached update-check responses and temporary failed-request markers used to reduce repeated licensing API requests.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Plugin updater', 'wp-asset-clean-up-pro'),
            'format'    => __('Serialized updater response or timestamp', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Temporary operational cache stored as non-autoloaded options and refreshed or deleted by the updater.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Recreated automatically', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/PluginUpdaterPro.php'),
            'sensitive' => true,
        );

        $registry[] = array(
            'id'        => 'pro_runtime_transients',
            'component' => __('Pro licensing, updater and Plugins Manager notices', 'wp-asset-clean-up-pro'),
            'storage'   => 'transient',
            'keys'      => array(
                $pluginId . '_plugins_manager_updated',
                $pluginId . '_no_activations_left_upgrades_output',
                $pluginId . '_license_activation_failed_msg',
                $pluginId . '_license_just_activated',
                $pluginId . '_license_just_deactivated',
                $pluginId . '_last_time_check_outside_license_page',
            ),
            'patterns'  => array(
                $pluginId . '_plugin_updater_forced_*',
                $pluginId . '_license_connection_error_report_*',
            ),
            'purpose'   => __('Short-lived Pro interface notices, update-check markers and licensing connection reports used across administration redirects and background checks.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Pro administration workflows', 'wp-asset-clean-up-pro'),
            'format'    => __('Flag, message, timestamp or diagnostic array', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Temporary Pro operational state. Consumed after the related notice or check and removed automatically after expiration.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Not exported', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/UpdatePro.php', 'pro/classes/OwnAssetsPro.php', 'pro/classes/PluginUpdaterPro.php', 'pro/classes/Admin/PluginsManagerAdminPro.php', 'pro/classes/Admin/LicensePro.php'),
            'sensitive' => true,
        );

        $registry[] = array(
            'id'        => 'pro_plugins_manager_map_rebuild',
            'component' => __('Plugins Manager request-map rebuild marker', 'wp-asset-clean-up-pro'),
            'storage'   => 'option',
            'keys'      => array($pluginId . '_plugins_request_context_map_rebuild_required'),
            'purpose'   => __('Non-autoloaded timestamp marker requesting a rebuild of the Plugins Manager request-context map stored inside global data.', 'wp-asset-clean-up-pro'),
            'scope'     => __('Internal maintenance', 'wp-asset-clean-up-pro'),
            'format'    => __('Unix timestamp', 'wp-asset-clean-up-pro'),
            'lifecycle' => __('Short-lived operational state. Deleted after a successful map rebuild.', 'wp-asset-clean-up-pro'),
            'edition'   => __('Pro', 'wp-asset-clean-up-pro'),
            'transfer'  => __('Recreated automatically', 'wp-asset-clean-up-pro'),
            'source'    => array('pro/classes/Admin/PluginsManagerRequestContextMap.php'),
        );

        return $registry;
    }

}
