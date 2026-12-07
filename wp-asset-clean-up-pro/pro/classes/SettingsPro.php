<?php
namespace WpAssetCleanUpPro;

class SettingsPro
{
    /**
     * @param array $settingsKeys
     *
     * @return array
     */
    public static function addSettingsKeys($settingsKeys)
    {
        $settingsKeys[] = 'defer_css_loaded_body';

        $settingsKeys[] = 'google_fonts_local_auto_process';
        $settingsKeys[] = 'google_fonts_local_browser_discovery';
        $settingsKeys[] = 'google_fonts_local_refresh_days';
        $settingsKeys[] = 'google_fonts_local_exceptions';
        $settingsKeys[] = 'inline_js_files';
        $settingsKeys[] = 'move_scripts_to_body';

        $settingsKeys[] = 'plugins_manager_front_disable';
        $settingsKeys[] = 'plugins_manager_front_layout';
        $settingsKeys[] = 'plugins_manager_page_list_layout';
        $settingsKeys[] = 'plugins_manager_frontend_show';
        $settingsKeys[] = 'plugins_manager_visibility';
        $settingsKeys[] = 'plugins_manager_show_meta_box';
        $settingsKeys[] = 'plugins_manager_meta_box_load';
        $settingsKeys[] = 'plugins_manager_hide_meta_box_post_types';
        $settingsKeys[] = 'plugins_manager_front_homepage_detect_extra_ignore_query_string_list';

        $settingsKeys[] = 'plugins_manager_dash_disable';
        $settingsKeys[] = 'plugins_manage_dash_restore_left_sidebar';
        $settingsKeys[] = 'plugins_manage_dash_restore_left_sidebar_options';

        return $settingsKeys;
    }

    /**
     * @param array $defaultValues
     *
     * @return array
     */
    public static function addDefaultValues($defaultValues)
    {
        $defaultValues['defer_css_loaded_body'] = 'moved';

        $defaultValues['google_fonts_local_auto_process'] = 1;
        // Browser discovery performs a front-end REST request when it finds an
        // unknown Google Fonts stylesheet. Keep it opt-in so installations
        // that only use asset unloading do not emit discovery traffic.
        $defaultValues['google_fonts_local_browser_discovery'] = 0;
        $defaultValues['google_fonts_local_refresh_days'] = 30;
        $defaultValues['google_fonts_local_exceptions'] = '';

        // [from v1.2.4.1]
        $defaultValues['plugins_manager_front_disable'] = 0;
        $defaultValues['plugins_manager_front_layout']  = 'compact-grid';
        $defaultValues['plugins_manager_page_list_layout'] = 'all';
        $defaultValues['plugins_manager_frontend_show'] = 0;
        $defaultValues['plugins_manager_visibility'] = self::normalizeManagerVisibility(null);
        $defaultValues['plugins_manager_show_meta_box'] = 0;
        $defaultValues['plugins_manager_meta_box_load'] = 'auto';
        $defaultValues['plugins_manager_hide_meta_box_post_types'] = array();
        $defaultValues['plugins_manager_dash_disable']  = 0;
        // [/from v1.2.4.1]

        // [from v1.2.6.2]
        $defaultValues['plugins_manage_dash_restore_left_sidebar'] = 0;

        // e.g. "no_overlay", "overlay" or "overlay_loader" (overlay and a loading spinner)
        $defaultValues['plugins_manage_dash_restore_left_sidebar_options'] = array('loading_type' => 'no_overlay');
        // [/from v1.2.6.2]

        return $defaultValues;
    }

    /**
     * @param array $settingsKeys
     *
     * @return array
     */
    public static function addApplyDefaultToNeverSaved($settingsKeys)
    {
        $settingsKeys[] = 'defer_css_loaded_body';

        $settingsKeys[] = 'google_fonts_local_auto_process';
        $settingsKeys[] = 'google_fonts_local_browser_discovery';
        $settingsKeys[] = 'google_fonts_local_refresh_days';
        $settingsKeys[] = 'google_fonts_local_exceptions';

        // from v1.2.4.1
        $settingsKeys[] = 'plugins_manager_front_disable';
        $settingsKeys[] = 'plugins_manager_front_layout';
        $settingsKeys[] = 'plugins_manager_page_list_layout';
        $settingsKeys[] = 'plugins_manager_frontend_show';
        $settingsKeys[] = 'plugins_manager_show_meta_box';
        $settingsKeys[] = 'plugins_manager_meta_box_load';
        $settingsKeys[] = 'plugins_manager_hide_meta_box_post_types';
        $settingsKeys[] = 'plugins_manager_dash_disable';

        // from v1.2.6.2
        $settingsKeys[] = 'plugins_manage_dash_restore_left_sidebar';
        $settingsKeys[] = 'plugins_manage_dash_restore_left_sidebar_options';

        return $settingsKeys;
    }

    /**
     * @param array $settings
     *
     * @return array
     */
    public static function addFilterAfterCommon($settings)
    {
        $settings['plugins_manager_page_list_layout'] = isset($settings['plugins_manager_page_list_layout'])
            && $settings['plugins_manager_page_list_layout'] === 'by-unload-rules' ? 'by-unload-rules' : 'all';
        $settings['plugins_manager_visibility'] = self::normalizeManagerVisibility(isset($settings['plugins_manager_visibility']) ? $settings['plugins_manager_visibility'] : null);
        $settings['plugins_manager_show_meta_box'] = isset($settings['plugins_manager_show_meta_box'])
            && is_scalar($settings['plugins_manager_show_meta_box'])
            && (string)$settings['plugins_manager_show_meta_box'] === '1' ? 1 : 0;
        $settings['plugins_manager_meta_box_load'] = isset($settings['plugins_manager_meta_box_load'])
            && $settings['plugins_manager_meta_box_load'] === 'manual' ? 'manual' : 'auto';
        $hiddenTypes = isset($settings['plugins_manager_hide_meta_box_post_types']) && is_array($settings['plugins_manager_hide_meta_box_post_types'])
            ? $settings['plugins_manager_hide_meta_box_post_types'] : array();
        $settings['plugins_manager_hide_meta_box_post_types'] = array_values(array_unique(array_filter(array_map('sanitize_key', array_filter($hiddenTypes, 'is_string')))));
        if (array_key_exists('google_fonts_local_auto_process', $settings)) {
            $settings['google_fonts_local_auto_process'] = ((string) $settings['google_fonts_local_auto_process'] === '1') ? 1 : 0;
        }

        if (array_key_exists('google_fonts_local_browser_discovery', $settings)) {
            $settings['google_fonts_local_browser_discovery'] = ((string) $settings['google_fonts_local_browser_discovery'] === '1') ? 1 : 0;
        }

        if (array_key_exists('google_fonts_local_refresh_days', $settings)) {
            $settings['google_fonts_local_refresh_days'] = max(1, min(365, (int) $settings['google_fonts_local_refresh_days']));
        }

        if (array_key_exists('google_fonts_local_exceptions', $settings) && ! is_string($settings['google_fonts_local_exceptions'])) {
            $settings['google_fonts_local_exceptions'] = '';
        }

        if (isset($settings['plugins_manager_front_layout'])) {
            $layoutSlug = sanitize_key($settings['plugins_manager_front_layout']);
            $registeredLayouts = \WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout::getRegisteredLayouts();

            $settings['plugins_manager_front_layout'] = isset($registeredLayouts[$layoutSlug])
                ? $layoutSlug
                : \WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout::DEFAULT_LAYOUT;
        }

        // Oxygen Builder is triggered, and some users might want to trigger unload rules there to make the editor faster, especially plugin unload rules
        // We will prevent minify/combine and other functions that will require caching any files to avoid any errors
        if (wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES')) {
            $settings['inline_js_files'] = false;
        }

        return $settings;
    }

    /** Independent UI policy. It never changes plugin rule execution or grants plugin access. */
    public static function normalizeManagerVisibility($policy)
    {
        $all = array('scope'=>'all', 'roles_enabled'=>0, 'users_enabled'=>0, 'roles'=>array(), 'users'=>array());
        if (!is_array($policy) || !isset($policy['scope']) || $policy['scope'] !== 'selected') {
            return $all;
        }
        $all['scope'] = 'selected';
        foreach (array('roles', 'users') as $group) {
            $enabled = isset($policy[$group.'_enabled']) && in_array($policy[$group.'_enabled'], array(1, '1'), true);
            $all[$group.'_enabled'] = $enabled ? 1 : 0;
            $values = $enabled && isset($policy[$group]) && is_array($policy[$group]) ? $policy[$group] : array();
            $values = array_filter($values, $group === 'roles' ? 'is_string' : static function ($value) {
                return (is_int($value) || is_string($value)) && ctype_digit((string)$value) && (int)$value > 0;
            });
            $all[$group] = array_values(array_unique(array_filter(array_map($group === 'roles' ? 'sanitize_key' : 'absint', $values))));
            $all[$group.'_enabled'] = !empty($all[$group]) ? 1 : 0;
        }
        if (empty($all['roles']) && empty($all['users'])) {
            $all['scope'] = 'all';
        }
        return $all;
    }

    /**
     * @param array $settings
     *
     * @return array
     */
    public static function filterAfterPluginCompatibility($settings)
    {
        if ( function_exists('get_rocket_option') &&
             function_exists('wpacuIsPluginActive') &&
             wpacuIsPluginActive('wp-rocket/wp-rocket.php') ) {
            if ( ! defined('WPACU_WP_ROCKET_REMOVE_UNUSED_CSS_ENABLED') && get_rocket_option('remove_unused_css') ) {
                // When "File Optimization" -- "Optimize CSS Delivery" -- "Reduce Unused CSS" is enabled in WP Rocket
                // Set "Settings" -- "Optimize CSS" -- "Defer CSS Loaded in the <BODY> (Footer)" to "No, leave the stylesheet LINK tags from the BODY as they are without any alteration"
                $settings['defer_css_loaded_body'] = 'no';
                define('WPACU_WP_ROCKET_REMOVE_UNUSED_CSS_ENABLED', true);
            }
        }

        return $settings;
    }

    /**
     * @param array  $settings
     * @param string $featureToAvoid
     * @param array  $setValues
     *
     * @return array
     */
    public static function filterSettingsForAvoidedFeature($settings, $featureToAvoid, $setValues)
    {
        if ($featureToAvoid === 'defer_css_body') {
            $settings['defer_css_loaded_body'] = 'no';
        }

        if ($featureToAvoid === 'inline_js') {
            $settings['inline_js_files'] = false;
        }

        if ($featureToAvoid === 'move_scripts_to_body') {
            $settings['move_scripts_to_body'] = false;
        }

        return $settings;
    }
}
