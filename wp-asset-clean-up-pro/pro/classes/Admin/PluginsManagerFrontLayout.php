<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\Settings;

/**
 * Registry and renderer support for the front-end Plugins Manager layouts.
 *
 * The selected layout is stored with the plugin settings. A validated query
 * argument can override it for the current request while the layout selector
 * persists deliberate changes before navigating to the selected layout.
 */
class PluginsManagerFrontLayout
{
    /**
     *
     */
    const DEFAULT_LAYOUT    = 'compact-grid';
    /**
     *
     */
    const GROUPED_LAYOUT    = 'grouped';
    /**
     *
     */
    const CLASSIC_LAYOUT    = 'classic';
    /**
     *
     */
    const QUERY_ARG         = 'wpacu_pm_layout';
    /**
     *
     */
    const SETTING_KEY       = 'plugins_manager_front_layout';
    /**
     *
     */
    const DEFAULT_ALWAYS_LOADED_STATUS = 'minimal-dot';

    /**
     * @return array
     */
    public static function getRegisteredLayouts()
    {
        $templatesBasePath = WPACU_PLUGIN_DIR . '/templates/_admin-page-plugins-manager/_front-layouts/';
        $assetsBasePath    = '/assets/admin/plugins-manager/layouts/';

        $layouts = array(
            self::DEFAULT_LAYOUT => array(
                'slug'        => self::DEFAULT_LAYOUT,
                'label'       => __('Compact Grid — Recommended', 'wp-asset-clean-up-pro'),
                'description' => __('Compact, responsive rule cards with a dedicated Site Scope area and collapsible Load Exceptions.', 'wp-asset-clean-up-pro'),
                'template'    => $templatesBasePath . 'compact-grid/page.php',
                'style_path'  => $assetsBasePath . 'compact-grid.css',
                'script_path' => $assetsBasePath . 'compact-grid.js',
                'recommended' => true
            ),
            self::GROUPED_LAYOUT => array(
                'slug'        => self::GROUPED_LAYOUT,
                'label'       => __('Grouped Sections', 'wp-asset-clean-up-pro'),
                'description' => __('All rule categories remain visible in traditional grouped fieldsets, one section after another.', 'wp-asset-clean-up-pro'),
                'template'    => $templatesBasePath . 'grouped/page.php',
                'style_path'  => $assetsBasePath . 'grouped.css',
                'script_path' => '',
                'recommended' => false
            ),
            self::CLASSIC_LAYOUT => array(
                'slug'        => self::CLASSIC_LAYOUT,
                'label'       => __('Classic Dense', 'wp-asset-clean-up-pro'),
                'description' => __('The original dense, consecutive rule layout for faster scanning and long-time workflows.', 'wp-asset-clean-up-pro'),
                'template'    => $templatesBasePath . 'classic/page.php',
                'style_path'  => $assetsBasePath . 'classic.css',
                'script_path' => '',
                'recommended' => false
            )
        );

        /**
         * Internal extension point for registering another front-end Plugins
         * Manager layout. Each descriptor must contain a unique slug and an
         * absolute template path. Optional layout assets are loaded only when
         * that layout is active.
         */
        $layouts = apply_filters('wpacu_internal_plugins_manager_front_layouts', $layouts);

        return is_array($layouts) ? $layouts : array();
    }

    /**
     * @param mixed $context Reserved for internal backward compatibility.
     *
     * @return string
     */
    public static function getActiveLayoutSlug($context = null)
    {
        $layouts    = self::getRegisteredLayouts();
        $layoutSlug = self::getRequestedLayoutSlug();

        if ($layoutSlug === '') {
            $layoutSlug = self::getSavedLayoutSlug();
        }

        if ($layoutSlug === '') {
            $layoutSlug = self::DEFAULT_LAYOUT;
        }

        $layoutSlug = apply_filters(
            'wpacu_internal_plugins_manager_front_layout',
            $layoutSlug,
            $layouts,
            $context
        );

        $layoutSlug = self::sanitizeLayoutSlug($layoutSlug);

        if (isset($layouts[$layoutSlug]) && self::isValidLayout($layouts[$layoutSlug])) {
            return $layoutSlug;
        }

        if (isset($layouts[self::DEFAULT_LAYOUT]) && self::isValidLayout($layouts[self::DEFAULT_LAYOUT])) {
            return self::DEFAULT_LAYOUT;
        }

        foreach ($layouts as $registeredSlug => $layoutData) {
            if (self::isValidLayout($layoutData)) {
                return (string)$registeredSlug;
            }
        }

        return self::DEFAULT_LAYOUT;
    }

    /**
     * @param mixed $context Reserved for internal backward compatibility.
     *
     * @return array
     */
    public static function getActiveLayoutData($context = null)
    {
        $layouts    = self::getRegisteredLayouts();
        $layoutSlug = self::getActiveLayoutSlug($context);

        if (isset($layouts[$layoutSlug]) && self::isValidLayout($layouts[$layoutSlug])) {
            $layoutData         = $layouts[$layoutSlug];
            $layoutData['slug'] = $layoutSlug;

            return $layoutData;
        }

        return array(
            'slug'        => self::DEFAULT_LAYOUT,
            'label'       => __('Compact Grid — Recommended', 'wp-asset-clean-up-pro'),
            'description' => __('Compact, responsive rule cards with a dedicated Site Scope area and collapsible Load Exceptions.', 'wp-asset-clean-up-pro'),
            'template'    => WPACU_PLUGIN_DIR . '/templates/_admin-page-plugins-manager/_front-layouts/compact-grid/page.php',
            'style_path'  => '',
            'script_path' => '',
            'recommended' => true
        );
    }

    /**
     * Build the validated data consumed by the layout selector template.
     *
     * @param mixed $context Reserved for internal backward compatibility.
     *
     * @return array
     */
    public static function getLayoutSelectorData($context = null)
    {
        $registeredLayouts = self::getRegisteredLayouts();
        $activeLayoutSlug  = self::getActiveLayoutSlug($context);
        $layouts           = array();

        foreach ($registeredLayouts as $layoutSlug => $layoutData) {
            if ( ! self::isValidLayout($layoutData)) {
                continue;
            }

            $layoutSlug = self::sanitizeLayoutSlug($layoutSlug);

            $layouts[$layoutSlug] = array(
                'slug'        => $layoutSlug,
                'label'       => isset($layoutData['label']) ? $layoutData['label'] : $layoutSlug,
                'description' => isset($layoutData['description']) ? $layoutData['description'] : '',
                'recommended' => ! empty($layoutData['recommended']),
                'switch_url'  => self::getLayoutSwitchUrl($layoutSlug)
            );
        }

        return array(
            'active_slug'   => $activeLayoutSlug,
            'active_layout' => isset($layouts[$activeLayoutSlug]) ? $layouts[$activeLayoutSlug] : array(),
            'layouts'       => $layouts,
            'query_arg'     => self::QUERY_ARG
        );
    }

    /**
     * Enqueue shared selector assets and only the assets owned by the active
     * front-end Plugins Manager layout.
     *
     * @return void
     */
    public static function enqueueAssets()
    {
        if (Misc::getVar('get', 'page') !== WPACU_PLUGIN_ID . '_plugins_manager') {
            return;
        }

        $subPage = Misc::getVar('get', 'wpacu_sub_page');

        $isDashboardSubPage = ($subPage === 'manage_plugins_dash');

        if ($subPage && $subPage !== 'manage_plugins_front' && ! $isDashboardSubPage) {
            return;
        }

        $debug      = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']);
        $layoutData = self::getActiveLayoutData();
        $layoutSlug = isset($layoutData['slug']) ? $layoutData['slug'] : self::DEFAULT_LAYOUT;

        $commonStyleHandle = WPACU_PLUGIN_ID . '-plugins-manager-front-layout-common';
        $commonScriptHandle = WPACU_PLUGIN_ID . '-plugins-manager-front-layout-common';

        self::enqueueStyleAsset(
            $commonStyleHandle,
            '/assets/admin/plugins-manager/layouts/common.css',
            array(WPACU_PLUGIN_ID . '-style'),
            $debug
        );

        self::enqueueScriptAsset(
            $commonScriptHandle,
            '/assets/admin/plugins-manager/layouts/common.js',
            array(),
            $debug,
            false
        );

        $selectorData = self::getLayoutSelectorData();
        $layoutUrls   = array();
        $validLayouts = array();

        foreach ($selectorData['layouts'] as $registeredLayoutSlug => $registeredLayoutData) {
            $validLayouts[] = $registeredLayoutSlug;
            $layoutUrls[$registeredLayoutSlug] = $registeredLayoutData['switch_url'];
        }

        wp_localize_script(
            $commonScriptHandle,
            'wpacuPluginsManagerLayout',
            array(
                'activeLayout'          => $layoutSlug,
                'defaultLayout'         => self::DEFAULT_LAYOUT,
                'validLayouts'          => $validLayouts,
                'layoutUrls'            => $layoutUrls,
                'ajaxUrl'                => admin_url('admin-ajax.php'),
                'ajaxAction'             => WPACU_PLUGIN_ID . '_update_plugin_setting',
                'ajaxNonce'              => wp_create_nonce('wpacu_update_plugin_setting_nonce'),
                'settingKey'             => self::SETTING_KEY,
                'groupingUnsavedMessage' => __('Changing the grouping reloads this page. Any unsaved plugin rule changes will be lost. Continue?', 'wp-asset-clean-up-pro'),
                'groupingSaveError'      => __('The grouping could not be saved. Please try again.', 'wp-asset-clean-up-pro'),
                'unsavedChangesMessage'  => __('Changing the layout reloads this page. Any unsaved plugin rule changes will be lost. Continue?', 'wp-asset-clean-up-pro'),
                'saveErrorMessage'        => __('The selected layout could not be saved. Please try again.', 'wp-asset-clean-up-pro')
            )
        );

        if (!$isDashboardSubPage && PluginsManagerPageView::mode() === 'page') {
            return; // Shared controls remain available; the page view has its own assets.
        }

        if ( ! $isDashboardSubPage && ! empty($layoutData['style_path'])) {
            self::enqueueStyleAsset(
                WPACU_PLUGIN_ID . '-plugins-manager-front-layout-' . $layoutSlug,
                $layoutData['style_path'],
                array($commonStyleHandle),
                $debug
            );
        }

        if ( ! $isDashboardSubPage && ! empty($layoutData['script_path'])) {
            self::enqueueScriptAsset(
                WPACU_PLUGIN_ID . '-plugins-manager-front-layout-' . $layoutSlug,
                $layoutData['script_path'],
                array('jquery', WPACU_PLUGIN_ID . '-script', $commonScriptHandle),
                $debug,
                true
            );
        }
    }

    /**
     * @param $pageData
     * @param $pluginData
     *
     * @return array
     */
    public static function preparePluginViewData($pageData, $pluginData)
    {
        $data = $pageData;

        $data['plugin_path'] = $pluginPath = $pluginData['path'];
        $pluginPathParts     = explode('/', $pluginPath);
        $pluginDir           = reset($pluginPathParts);

        $pluginStatus = isset($data['rules'][$pluginPath]['status'])
            ? $data['rules'][$pluginPath]['status']
            : array();

        if ( ! is_array($pluginStatus)) {
            $pluginStatus = array($pluginStatus);
        }

        $data['is_unload_site_wide']     = in_array('unload_site_wide', $pluginStatus, true);
        $data['is_unload_homepage']      = in_array('unload_home_page', $pluginStatus, true);
        $data['is_unload_via_post_type'] = in_array('unload_via_post_type', $pluginStatus, true);

        $data['is_unload_via_post'] = in_array('unload_via_post', $pluginStatus, true);
        $data['unload_via_post_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_post']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_post']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_post']['values'] : array();

        $data['is_unload_via_post_tax_term'] = in_array('unload_via_post_tax_term', $pluginStatus, true);
        $data['unload_via_post_tax_term_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_post_tax_term']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_post_tax_term']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_post_tax_term']['values'] : array();

        $data['is_unload_via_tax_term'] = in_array('unload_via_tax_term', $pluginStatus, true);
        $data['unload_via_tax_term_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_tax_term']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_tax_term']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_tax_term']['values'] : array();

        $data['tax_group_list'] = PluginsManagerAdminPro::generatePublicTaxonomyListForDd(
            esc_attr($data['plugin_path'])
        );
        $data['archive_group_list'] = PluginsManagerAdmin::generateArchivePageTypesList(true);

        $data['is_unload_via_tax'] = in_array('unload_via_tax', $pluginStatus, true);
        $data['unload_via_tax_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_tax']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_tax']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_tax']['values'] : array();

        $data['is_unload_via_archive'] = in_array('unload_via_archive', $pluginStatus, true);
        $data['unload_via_archive_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_archive']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_archive']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_archive']['values'] : array();

        $data['is_unload_via_author_archive'] = in_array('unload_via_author_archive', $pluginStatus, true);
        $data['unload_via_author_archive_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_via_author_archive']['values'])
            && is_array($data['rules'][$pluginPath]['unload_via_author_archive']['values'])
        ) ? $data['rules'][$pluginPath]['unload_via_author_archive']['values'] : array();

        $data['is_unload_via_regex']    = in_array('unload_via_regex', $pluginStatus, true);
        $data['is_unload_if_logged_in'] = in_array('unload_logged_in', $pluginStatus, true);

        $data['is_unload_logged_in_via_role'] = in_array('unload_logged_in_via_role', $pluginStatus, true);
        $data['unload_logged_in_via_role_chosen'] = (
            isset($data['rules'][$pluginPath]['unload_logged_in_via_role']['values'])
            && is_array($data['rules'][$pluginPath]['unload_logged_in_via_role']['values'])
        ) ? $data['rules'][$pluginPath]['unload_logged_in_via_role']['values'] : array();

        if (empty($data['unload_logged_in_via_role_chosen'])) {
            $data['is_unload_logged_in_via_role'] = false;
        }

        $data['no_unload_rule_set'] = ! (
            in_array('unload_via_post_tax', $pluginStatus, true)
            ||
            $data['is_unload_site_wide']
            || $data['is_unload_homepage']
            || $data['is_unload_via_post']
            || $data['is_unload_via_post_type']
            || $data['is_unload_via_post_tax_term']
            || $data['is_unload_via_tax_term']
            || $data['is_unload_via_tax']
            || $data['is_unload_via_archive']
            || $data['is_unload_via_author_archive']
            || $data['is_unload_via_regex']
            || $data['is_unload_if_logged_in']
            || $data['is_unload_logged_in_via_role']
        );

        $data['is_load_homepage']      = in_array('load_home_page', $pluginStatus, true);
        $data['is_load_via_post_type'] = in_array('load_via_post_type', $pluginStatus, true);
        $data['load_via_post_type_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_post_type']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_post_type']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_post_type']['values'] : array();

        $data['is_load_via_post'] = in_array('load_via_post', $pluginStatus, true);
        $data['load_via_post_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_post']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_post']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_post']['values'] : array();

        $data['is_load_via_post_tax_term'] = in_array('load_via_post_tax_term', $pluginStatus, true);
        $data['load_via_post_tax_term_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_post_tax_term']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_post_tax_term']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_post_tax_term']['values'] : array();

        $data['is_load_via_tax_term'] = in_array('load_via_tax_term', $pluginStatus, true);
        $data['load_via_tax_term_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_tax_term']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_tax_term']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_tax_term']['values'] : array();

        $data['is_load_via_tax'] = in_array('load_via_tax', $pluginStatus, true);
        $data['load_via_tax_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_tax']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_tax']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_tax']['values'] : array();

        $data['is_load_via_archive'] = in_array('load_via_archive', $pluginStatus, true);
        $data['load_via_archive_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_archive']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_archive']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_archive']['values'] : array();

        $data['is_load_via_author_archive'] = in_array('load_via_author_archive', $pluginStatus, true);
        $data['load_via_author_archive_chosen'] = (
            isset($data['rules'][$pluginPath]['load_via_author_archive']['values'])
            && is_array($data['rules'][$pluginPath]['load_via_author_archive']['values'])
        ) ? $data['rules'][$pluginPath]['load_via_author_archive']['values'] : array();

        // Legacy data from releases before the status-array migration.
        $data['is_load_via_regex'] = isset($data['rules'][$pluginPath]['load_via_regex']['enable'])
            && $data['rules'][$pluginPath]['load_via_regex']['enable'];

        if ( ! $data['is_load_via_regex']) {
            $data['is_load_via_regex'] = in_array('load_via_regex', $pluginStatus, true);
        }

        $data['is_load_if_logged_in'] = isset($data['rules'][$pluginPath]['load_logged_in']['enable'])
            && $data['rules'][$pluginPath]['load_logged_in']['enable'];

        if ( ! $data['is_load_if_logged_in']) {
            $data['is_load_if_logged_in'] = in_array('load_logged_in', $pluginStatus, true);
        }

        $data['is_load_logged_in_via_role'] = in_array('load_logged_in_via_role', $pluginStatus, true);
        $data['load_logged_in_via_role_chosen'] = (
            isset($data['rules'][$pluginPath]['load_logged_in_via_role']['values'])
            && is_array($data['rules'][$pluginPath]['load_logged_in_via_role']['values'])
        ) ? $data['rules'][$pluginPath]['load_logged_in_via_role']['values'] : array();

        $unloadGroups = array(
            'site' => array(
                $data['is_unload_site_wide'],
                $data['is_unload_homepage']
            ),
            'singular' => array(
                in_array('unload_via_post_tax', $pluginStatus, true),
                $data['is_unload_via_post'],
                $data['is_unload_via_post_type'],
                $data['is_unload_via_post_tax_term']
            ),
            'archives' => array(
                $data['is_unload_via_tax_term'],
                $data['is_unload_via_tax'],
                $data['is_unload_via_archive'],
                $data['is_unload_via_author_archive']
            ),
            'conditions' => array(
                $data['is_unload_via_regex'],
                $data['is_unload_if_logged_in'],
                $data['is_unload_logged_in_via_role']
            )
        );

        $loadGroups = array(
            'site' => array(
                $data['is_load_homepage']
            ),
            'singular' => array(
                in_array('load_via_post_tax', $pluginStatus, true),
                $data['is_load_via_post'],
                $data['is_load_via_post_type'],
                $data['is_load_via_post_tax_term']
            ),
            'archives' => array(
                $data['is_load_via_tax_term'],
                $data['is_load_via_tax'],
                $data['is_load_via_archive'],
                $data['is_load_via_author_archive']
            ),
            'conditions' => array(
                $data['is_load_via_regex'],
                $data['is_load_if_logged_in'],
                $data['is_load_logged_in_via_role']
            )
        );

        $unloadCounts = self::countRuleGroups($unloadGroups);
        $loadCounts   = self::countRuleGroups($loadGroups);

        return array(
            'data'                  => $data,
            'plugin_data'           => $pluginData,
            'plugin_path'           => $pluginPath,
            'plugin_dir'            => $pluginDir,
            'plugin_status'         => $pluginStatus,
            'plugin_area_state'     => array_key_exists($pluginPath, $data['plugins_contracted_list'])
                ? 'contracted'
                : 'expanded',
            'unload_counts'         => $unloadCounts,
            'load_counts'           => $loadCounts,
            'unload_rules_count'    => array_sum($unloadCounts),
            'load_exceptions_count' => array_sum($loadCounts)
        );
    }

    /**
     * Available visual treatments for the neutral "Always loaded" plugin state.
     *
     * The keys intentionally mirror the modifier classes defined together in
     * assets/admin/plugins-manager/layouts/common.scss. Short aliases are
     * accepted by getAlwaysLoadedStatus() to make temporary visual testing fast.
     *
     * @return array
     */
    public static function getAlwaysLoadedStatusTypes()
    {
        return array(
            'minimal-dot' => array(
                'aliases'   => array('a', 'minimal', 'dot'),
                'icon'      => 'dot',
                'screen_reader_label' => false
            ),
            'check-circle' => array(
                'aliases'   => array('b', 'check'),
                'icon'      => 'check-circle',
                'screen_reader_label' => false
            ),
            'plug' => array(
                'aliases'   => array('c'),
                'icon'      => 'plug',
                'screen_reader_label' => false
            ),
            'outline' => array(
                'aliases'   => array('d', 'outline-pill'),
                'icon'      => 'dot',
                'screen_reader_label' => false
            ),
            'soft-sage' => array(
                'aliases'   => array('e', 'sage'),
                'icon'      => 'check-circle',
                'screen_reader_label' => false
            ),
            'pale-mint' => array(
                'aliases'   => array('f', 'mint'),
                'icon'      => 'globe',
                'screen_reader_label' => false
            ),
            'teal-green' => array(
                'aliases'   => array('g', 'teal'),
                'icon'      => 'power',
                'screen_reader_label' => false
            ),
            'icon-only' => array(
                'aliases'   => array('h', 'icon'),
                'icon'      => 'check-circle',
                'screen_reader_label' => true
            )
        );
    }

    /**
     * Return the markup for a selected neutral "Always loaded" treatment.
     *
     * Example while testing in the shared plugin header template:
     *
     *     $type = 'minimal-dot'; // a, b, c, d, e, f, g or h also work
     *     echo PluginsManagerFrontLayout::getAlwaysLoadedStatus($type);
     *
     * @param string $type
     *
     * @return string
     */
    public static function getAlwaysLoadedStatus($type = self::DEFAULT_ALWAYS_LOADED_STATUS)
    {
        $types = self::getAlwaysLoadedStatusTypes();
        $type  = self::sanitizeAlwaysLoadedStatusType($type, $types);

        if ( ! isset($types[$type])) {
            $type = self::DEFAULT_ALWAYS_LOADED_STATUS;
        }

        $statusData = $types[$type];
        $label      = __('Loaded', 'wp-asset-clean-up-pro');
        $icon       = self::getAlwaysLoadedStatusIcon($statusData['icon']);
        $textClass  = ! empty($statusData['screen_reader_label'])
            ? 'screen-reader-text'
            : 'wpacu-pm-always-loaded-status-text';

        return sprintf(
            '<span class="wpacu-pm-always-loaded-status wpacu-pm-always-loaded-status--%1$s" data-wpacu-always-loaded-status-type="%1$s" title="%2$s">%3$s<span class="%4$s">%5$s</span></span>',
            esc_attr($type),
            esc_attr($label),
            $icon,
            esc_attr($textClass),
            esc_html($label)
        );
    }

    /**
     * @param mixed $type
     * @param array $types
     *
     * @return string
     */
    private static function sanitizeAlwaysLoadedStatusType($type, $types)
    {
        $type = self::sanitizeLayoutSlug($type);

        if (isset($types[$type])) {
            return $type;
        }

        foreach ($types as $canonicalType => $typeData) {
            $aliases = isset($typeData['aliases']) && is_array($typeData['aliases'])
                ? $typeData['aliases']
                : array();

            if (in_array($type, $aliases, true)) {
                return $canonicalType;
            }
        }

        return self::DEFAULT_ALWAYS_LOADED_STATUS;
    }

    /**
     * Keep the status icons self-contained so every visual alternative works
     * consistently on all supported WordPress admin versions.
     *
     * @param string $iconType
     *
     * @return string
     */
    private static function getAlwaysLoadedStatusIcon($iconType)
    {
        $commonAttributes = 'class="wpacu-pm-always-loaded-status-icon" viewBox="0 0 24 24" focusable="false" aria-hidden="true"';

        switch ($iconType) {
            case 'check-circle':
                return '<svg ' . $commonAttributes . '><circle cx="12" cy="12" r="9"></circle><path d="m8 12 2.5 2.5L16.5 9"></path></svg>';

            case 'plug':
                return '<svg ' . $commonAttributes . '><path d="M8 3v5M16 3v5M6 8h12v2a6 6 0 0 1-6 6v5"></path></svg>';

            case 'globe':
                return '<svg ' . $commonAttributes . '><circle cx="12" cy="12" r="9"></circle><path d="M3 12h18M12 3c2.4 2.5 3.6 5.5 3.6 9S14.4 18.5 12 21M12 3C9.6 5.5 8.4 8.5 8.4 12s1.2 6.5 3.6 9"></path></svg>';

            case 'power':
                return '<svg ' . $commonAttributes . '><path d="M12 3v9"></path><path d="M7.2 5.8a8 8 0 1 0 9.6 0"></path></svg>';

            case 'dot':
            default:
                return '<span class="wpacu-pm-always-loaded-status-dot" aria-hidden="true"></span>';
        }
    }

    /**
     * @return string
     */
    private static function getRequestedLayoutSlug()
    {
        if ( ! isset($_GET[self::QUERY_ARG]) || is_array($_GET[self::QUERY_ARG])) {
            return '';
        }

        $requestedLayout = $_GET[self::QUERY_ARG];

        if (function_exists('wp_unslash')) {
            $requestedLayout = wp_unslash($requestedLayout);
        }

        return self::sanitizeLayoutSlug($requestedLayout);
    }

    /**
     * @return string
     */
    private static function getSavedLayoutSlug()
    {
        $settings = (new Settings())->getAll();

        if ( ! isset($settings[self::SETTING_KEY])) {
            return '';
        }

        return self::sanitizeLayoutSlug($settings[self::SETTING_KEY]);
    }

    /**
     * @param string $layoutSlug
     *
     * @return string
     */
    private static function getLayoutSwitchUrl($layoutSlug)
    {
        $queryArgs = array(
            'page'           => WPACU_PLUGIN_ID . '_plugins_manager',
            'wpacu_sub_page' => 'manage_plugins_front',
            self::QUERY_ARG  => self::sanitizeLayoutSlug($layoutSlug)
        );

        if (isset($_GET['wpacu_debug']) && ! is_array($_GET['wpacu_debug'])) {
            $queryArgs['wpacu_debug'] = '1';
        }

        // Keep the optional WordPress admin-language context when it is part of
        // the current URL. The layout selector should change presentation only.
        if (isset($_GET['lang']) && ! is_array($_GET['lang'])) {
            $language = function_exists('wp_unslash') ? wp_unslash($_GET['lang']) : $_GET['lang'];
            $language = function_exists('sanitize_text_field')
                ? sanitize_text_field($language)
                : preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$language);

            if ($language !== '') {
                $queryArgs['lang'] = $language;
            }
        }

        return add_query_arg($queryArgs, admin_url('admin.php'));
    }

    /**
     * @param string $handle
     * @param string $assetPath
     * @param array  $dependencies
     * @param bool   $debug
     *
     * @return void
     */
    private static function enqueueStyleAsset($handle, $assetPath, $dependencies, $debug)
    {
        $assetPath = self::getAssetPathForEnvironment($assetPath, $debug);
        $assetFile = WPACU_PLUGIN_DIR . $assetPath;

        if ( ! is_file($assetFile)) {
            return;
        }

        wp_enqueue_style(
            $handle,
            plugins_url($assetPath, WPACU_PLUGIN_FILE),
            $dependencies,
            self::getAssetVersion($assetFile)
        );
    }

    /**
     * @param string $handle
     * @param string $assetPath
     * @param array  $dependencies
     * @param bool   $debug
     * @param bool   $inFooter
     *
     * @return void
     */
    private static function enqueueScriptAsset($handle, $assetPath, $dependencies, $debug, $inFooter)
    {
        $assetPath = self::getAssetPathForEnvironment($assetPath, $debug);
        $assetFile = WPACU_PLUGIN_DIR . $assetPath;

        if ( ! is_file($assetFile)) {
            return;
        }

        wp_enqueue_script(
            $handle,
            plugins_url($assetPath, WPACU_PLUGIN_FILE),
            $dependencies,
            self::getAssetVersion($assetFile),
            $inFooter
        );
    }

    /**
     * @param mixed $layoutSlug
     *
     * @return string
     */
    private static function sanitizeLayoutSlug($layoutSlug)
    {
        if ( ! is_string($layoutSlug) && ! is_numeric($layoutSlug)) {
            return '';
        }

        $layoutSlug = strtolower((string)$layoutSlug);

        return function_exists('sanitize_key')
            ? sanitize_key($layoutSlug)
            : preg_replace('/[^a-z0-9_\-]/', '', $layoutSlug);
    }

    /**
     * @param array $layoutData
     *
     * @return bool
     */
    private static function isValidLayout($layoutData)
    {
        return is_array($layoutData)
            && ! empty($layoutData['slug'])
            && ! empty($layoutData['template'])
            && is_file($layoutData['template']);
    }

    /**
     * @param string $assetPath
     * @param bool   $debug
     *
     * @return string
     */
    private static function getAssetPathForEnvironment($assetPath, $debug)
    {
        if ($debug) {
            return $assetPath;
        }

        $extensionPosition = strrpos($assetPath, '.');

        if ($extensionPosition === false) {
            return $assetPath;
        }

        return substr($assetPath, 0, $extensionPosition)
            . '.min'
            . substr($assetPath, $extensionPosition);
    }

    /**
     * @param string $assetFile
     *
     * @return string
     */
    private static function getAssetVersion($assetFile)
    {
        if (is_file($assetFile)) {
            return (string)filemtime($assetFile);
        }

        return defined('WPACU_PLUGIN_VERSION') ? WPACU_PLUGIN_VERSION : '1';
    }

    /**
     * @param array $groups
     *
     * @return array
     */
    private static function countRuleGroups($groups)
    {
        $counts = array();

        foreach ($groups as $groupKey => $groupValues) {
            $counts[$groupKey] = count(array_filter($groupValues));
        }

        return $counts;
    }
}
