<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Main;

use WpAssetCleanUp\Misc;
use WpAssetCleanUpPro\Admin\MiscAdminPro;
use WpAssetCleanUpPro\Admin\PluginsManagerAdminPro;
use WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout;

use WpAssetCleanUpPro\Admin\OverviewEditPro;
use WpAssetCleanUpPro\Admin\OverviewEditUpdatePro;

use WpAssetCleanUpPro\Admin\MainAdminPro;
use WpAssetCleanUpPro\Admin\SettingsAdminPro;
use WpAssetCleanUpPro\Admin\FontsGoogleLocalAdminPro;
use WpAssetCleanUpPro\Admin\ToolsPro;

use WpAssetCleanUpPro\OptimiseAssets\OptimizeCommonPro;
use WpAssetCleanUpPro\OptimiseAssets\FontsGoogleLocalPro;
use WpAssetCleanUpPro\OptimiseAssets\FontsGoogleRemoveSpecificPro;

use WpAssetCleanUpPro\OptimiseAssets\OptimizeCssPro;
use WpAssetCleanUpPro\OptimiseAssets\OptimizeJsPro;

use WpAssetCleanUpPro\OptimiseAssets\CombineCssPro;
use WpAssetCleanUpPro\OptimiseAssets\CombineJsPro;

use WpAssetCleanUpPro\OptimiseAssets\MinifyCssPro;
use WpAssetCleanUpPro\OptimiseAssets\MinifyJsPro;

/**
 *
 */
class _BootstrapPro
{
    /**
     * Register Pro hooks that must exist before common classes are instantiated.
     *
     * @return void
     */
    public static function registerEarlyHooks()
    {
        register_activation_hook(WPACU_PLUGIN_FILE, array(Admin\PluginPro::class, 'copyMuPluginFilter'));
        register_deactivation_hook(WPACU_PLUGIN_FILE, array(Admin\PluginPro::class, 'removeMuPluginFilter'));
        add_filter('wpacu_internal_announcements_enabled_by_default', '__return_true');
        add_action('wpacu_internal_register_edition_hooks', array(__CLASS__, 'registerInternalHooks'));
        add_filter('wpacu_internal_autoload_namespaces',    array(__CLASS__, 'autoloadNamespaces'));
    }

    /**
     * Register Pro internal extensions for common classes.
     *
     * @return void
     */
    public static function registerInternalHooks()
    {
        // Internal extension point used before common settings (e.g. the "Settings" class) are initialized.
        // Not intended as a public integration API.
        self::registerInternalProHooksFor('MenuPro');

        add_action('init', function () {
            if (is_user_logged_in()) {
                self::registerInternalProHooksFor('AdminBarPro');
                self::registerInternalProHooksFor('AssetsManagerPro');
            }
        });

        self::registerInternalProHooksFor('SettingsPro');
        FrontendPluginsManager::registerHooks();
        add_filter('wpacu_internal_frontend_frame_extra', array(ThemeStylesheet::class, 'frameScript'), 10, 2);
        add_action('admin_print_footer_scripts', array(ThemeStylesheet::class, 'enqueue'), 1);
        // Register lazily for Dashboard counters and front-end archive labels alike.
        add_filter('wpacu_internal_plugins_manager_enabled_unload_rule_count', array(PluginsManagerAdminPro::class, 'getEnabledUnloadRuleCount'), 10, 0);
        add_filter('wpacu_internal_plugins_manager_archive_page_types', array(PluginsManagerAdminPro::class, 'filterArchivePageTypes'));
        \WpAssetCleanUpPro\Admin\PluginsManagerMetaBox::registerHooks();
        self::registerInternalProHooksFor('FontsGoogleLocalPro');
        self::registerInternalProHooksFor('FontsGoogleRemoveSpecificPro');
        self::registerInternalProHooksFor('MainPro');
        self::registerInternalProHooksFor('MainFrontPro');

        // Saved positions are also needed by Dashboard/editor forms while rule
        // delivery is paused. Keep this data hook independent of runtime hooks.
        add_filter('wpacu_pro_get_position_new', array(PositionsPro::class, 'getAssetPositionNew'), 10, 2);

        if (assetCleanUpIsDebugQueryString()) {
            self::registerInternalProHooksFor('DebugPro');
        }

        self::registerInternalProHooksFor('OwnAssetsPro');

        self::registerInternalProHooksFor('HardcodedAssetsPro');

        // Front-end view
        if ( ! is_admin() ) {
            if ( ! wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES') ) {
                self::registerInternalProHooksFor('PositionsPro');

                add_action('init', function () {
                    /*
                     * CSS
                     */
                    $loadMinifyCssPro  = self::loadProClassesToRegisterHooks('MinifyCssPro');
                    $loadCombineCssPro = self::loadProClassesToRegisterHooks('CombineCssPro');

                    if ($loadMinifyCssPro || $loadCombineCssPro) {
                        if ($loadMinifyCssPro) {
                            self::registerInternalProHooksFor('MinifyCssPro');
                        }

                        if ($loadCombineCssPro) {
                            self::registerInternalProHooksFor('CombineCssPro');
                        }
                    }

                    /*
                     * JS
                     */
                    $loadMinifyJsPro  = self::loadProClassesToRegisterHooks('MinifyJsPro');
                    $loadCombineJsPro = self::loadProClassesToRegisterHooks('CombineJsPro');

                    if ($loadMinifyJsPro || $loadCombineJsPro) {
                        if ($loadMinifyJsPro) {
                            self::registerInternalProHooksFor('MinifyJsPro');
                        }

                        if ($loadCombineJsPro) {
                            self::registerInternalProHooksFor('CombineJsPro');
                        }
                    }
                }, 0);

                self::registerInternalProHooksFor('OptimizeCssPro');
                self::registerInternalProHooksFor('OptimizeJsPro');
                
                if ( (isset($_GET['wpacu_preload_css_async']) && $_GET['wpacu_preload_css_async']) ||
                     ! wpacuIsDefinedConstant('WPACU_NO_ASSETS_PRELOADED') ) {
                    self::registerInternalProHooksFor('PreloadsPro');
                }
            }

            // [CSS/JS Manager]
            // Manage in the front-end (bottom of the page)
            add_action('wp', function () {
                $isFrontEndEditView  = Main::instance()->isFrontendEditView;
                $isDashboardEditView = ( ! $isFrontEndEditView && Main::instance()->isGetAssetsCall );

                if ($isDashboardEditView || $isFrontEndEditView) {
                    self::registerInternalProHooksFor('MainAdminPro');
                }
            });
            // [/CSS/JS Manager]
        }

        self::registerInternalProHooksFor('OptimizeCommonPro');

        // Dashboard view, including AJAX calls
        if (is_admin()) {
            self::registerInternalProHooksFor('MainAdminPro');

            self::registerInternalProHooksFor('MaintenancePro');
            self::registerInternalProHooksFor('SettingsAdminPro');
            self::registerInternalProHooksFor('FontsGoogleLocalAdminPro');
            self::registerInternalProHooksFor('MiscAdminPro');

            if (isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID . '_overview') {
                self::registerInternalProHooksFor('OverviewEditPro');
                self::registerInternalProHooksFor('OverviewEditUpdatePro');
            }

            $isDoingAjax = function_exists('wp_doing_ajax')
                ? wp_doing_ajax()
                : (defined('DOING_AJAX') && DOING_AJAX);

            if ( (isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID . '_plugins_manager') || $isDoingAjax ) {
                self::registerInternalProHooksFor('PluginsManagerAdminPro');
            }

            if (isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID . '_bulk_unloads') {
                self::registerInternalProHooksFor('BulkChangesPro');
            }

            if (isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID . '_tools') {
                self::registerInternalProHooksFor('ToolsPro');
            }
        }
    }

    /**
     * @param $namespaces
     *
     * @return mixed
     */
    public static function autoloadNamespaces($namespaces)
    {
        if (defined('WPACU_PRO_CLASSES_PATH')) {
            $namespaces['WpAssetCleanUpPro'] = WPACU_PRO_CLASSES_PATH;
        }

        return $namespaces;
    }

    /**
     * IMPORTANT: This is a very basic check in order to determine if the file is worth loading or not with its hooks
     * In case the class loads, further checks will be made
     * This is to prevent loading unneeded files to save miliseconds from the page load
     *
     * @param string $class
     *
     * @return bool
     */
    public static function loadProClassesToRegisterHooks($class)
    {
        // START [Minify/Combine CSS]
        if ($class === 'MinifyCssPro') {
            if (isset($_GET['wpacu_no_css_minify']) && ! isset($_GET['wpacu_css_minify'])) {
                return false;
            }

            if ( ! Main::instance()->settings['minify_loaded_css'] ) {
                return false;
            }
        }

        if ($class === 'CombineCssPro') {
            // Not on query string request (debugging purposes)
            if ( ! empty($_REQUEST) && array_key_exists('wpacu_no_css_combine', $_REQUEST)) {
                return false;
            }

            if ( ! Main::instance()->settings['combine_loaded_css'] ) {
                return false;
            }
        }
        // END [Minify/Combine CSS]

        // START [Minify/Combine JS]
        if ($class === 'MinifyJsPro') {
            if (isset($_GET['wpacu_no_js_minify']) && ! isset($_GET['wpacu_js_minify'])) {
                return false;
            }

            if ( ! Main::instance()->settings['minify_loaded_js']) {
                return false;
            }
        }

        if ($class === 'CombineJsPro') {
            // Not on query string request (debugging purposes)
            if ( ! empty($_REQUEST) && array_key_exists('wpacu_no_js_combine', $_REQUEST)) {
                return false;
            }

            if ( ! Main::instance()->settings['combine_loaded_js'] ) {
                return false;
            }
        }
        // END [Minify/Combine JS]

        return true;
    }

    /**
     * @param $class
     *
     * @return void
     */
    public static function registerInternalProHooksFor($class)
    {
        if ($class === 'MenuPro') {
            add_action('admin_init', array(MenuPro::class, 'maybeRedirectFeatureRequestPage'));

            add_filter('wpacu_internal_admin_body_class_plugin_page_prefix',   array(MenuPro::class, 'filterAdminBodyClassPluginPagePrefix'));
            add_filter('wpacu_internal_license_submenu_label',                 array(MenuPro::class, 'filterLicenseSubmenuLabel'));
            add_filter('wpacu_internal_license_submenu_callback',              array(MenuPro::class, 'filterLicenseSubmenuCallback'));
        }

        if ($class === 'AdminBarPro') {
            add_filter('wpacu_internal_admin_bar_any_unloaded_items',          array(AdminBarPro::class, 'filterAnyUnloadedItems'));

            add_action('wpacu_internal_admin_bar_inline_code_after_css',       array(AdminBarPro::class, 'addExtraInlineCss'));

            add_filter('wpacu_internal_admin_bar_test_mode_top_title',         array(AdminBarPro::class, 'filterTestModeTopTitle'));
            add_filter('wpacu_internal_admin_bar_frontend_manage_assets_data', array(AdminBarPro::class, 'filterFrontendManageAssetsData'));

            add_action('wpacu_internal_admin_bar_after_overview',              array(AdminBarPro::class, 'addSupportTicketMenu'));
            add_action('wpacu_internal_admin_bar_after_unloaded_assets_list',  array(AdminBarPro::class, 'addMenuForAnyUnloadedPluginsFromGlobal'));
        }

        if ($class === 'AssetsManagerPro') {
            add_filter('wpacu_internal_assets_manager_text_rules_to_show_in_css_js_manager', array(AssetsManagerPro::class, 'filterTextRulesToShowInCssJsManager'));
        }

        if ($class === 'SettingsPro') {
            add_filter('wpacu_internal_settings_keys',                              array(SettingsPro::class, 'addSettingsKeys'));
            add_filter('wpacu_internal_settings_default_values',                    array(SettingsPro::class, 'addDefaultValues'));
            add_filter('wpacu_internal_settings_apply_default_to_never_saved',      array(SettingsPro::class, 'addApplyDefaultToNeverSaved'));
            add_filter('wpacu_internal_filter_settings_after_common',               array(SettingsPro::class, 'addFilterAfterCommon'));
            add_filter('wpacu_internal_filter_settings_after_plugin_compatibility', array(SettingsPro::class, 'filterAfterPluginCompatibility'));

            // "Settings"
            // -- "Plugin Usage Preferences"
            // -- "Do not load on specific pages"
            // -- "Prevent features of Asset CleanUp Pro from triggering on certain pages"
            add_filter('wpacu_internal_filter_settings_for_avoided_feature', array(SettingsPro::class, 'filterSettingsForAvoidedFeature'), 10, 3);
        }

        if ($class === 'FontsGoogleLocalPro') {
            FontsGoogleLocalPro::registerHooks();
        }

        if ($class === 'FontsGoogleRemoveSpecificPro') {
            FontsGoogleRemoveSpecificPro::registerHooks();
        }

        if ($class === 'MainPro') {
            add_filter('wpacu_internal_pro_load_exceptions_page_level_json',    array(MainPro::class, 'getLoadExceptionsPageLevelJson'), 10, 3);
            add_filter('wpacu_internal_pro_get_assets_unloaded_page_level',     array(MainPro::class, 'getAssetsUnloadedPageLevelViaFallbacks'));
            add_filter('wpacu_internal_assets_unloaded_page_level_context_key', array(MainPro::class, 'filterAssetsUnloadedPageLevelContextKey'), 10, 1);
            add_filter('wpacu_internal_pro_get_bulk_unloads',                   array(MainPro::class, 'getBulkUnloadsViaFallbacks'));
            add_filter('wpacu_internal_pro_new_positions_assets',               array(MainPro::class, 'getNewPositionsAssetsViaFallbacks'));
        }

        if ($class === 'MainFrontPro') {
            add_filter('wpacu_internal_main_front_for_type',                           array(MainFrontPro::class, 'filterForType'), 10, 1);

            add_action('wpacu_internal_main_front_registered_script_collected',        array(MainFrontPro::class, 'collectInitialScriptPosition'), 10, 2);

            add_action('wpacu_internal_mark_enqueued_styles_to_load_in_new_position',  array(MainFrontPro::class, 'markEnqueuedStylesToLoadInNewPosition'), 10, 1);
            add_action('wpacu_internal_mark_enqueued_scripts_to_load_in_new_position', array(MainFrontPro::class, 'markEnqueuedScriptsToLoadInNewPosition'), 10, 0);

            add_action('wpacu_internal_main_front_hardcoded_style_unload_detected',    array(MainFrontPro::class, 'saveHardcodedStyleUnload'), 10, 1);
            add_action('wpacu_internal_main_front_hardcoded_script_unload_detected',   array(MainFrontPro::class, 'saveHardcodedScriptUnload'), 10, 1);

            add_action('wp',                                                           array(MainFrontPro::class, 'maybeForce404ForDashboardAssetsFetch'), 0);

            add_action('wpacu_internal_jquery_migrate_unloaded',                       array(MainFrontPro::class, 'onJqueryMigrateUnloaded'));
            add_action('wpacu_internal_jquery_unloaded',                               array(MainFrontPro::class, 'onJqueryUnloaded'));
        }

        if ($class === 'DebugPro') {
            add_filter('wpacu_internal_debug_timing_keys', array(DebugPro::class, 'filterTimingKeys'));
            add_filter('wpacu_internal_debug_options',     array(DebugPro::class, 'filterDebugOptions'));

            add_action('wpacu_internal_debug_front_after_options',    array(DebugPro::class, 'showDebugPluginsListToUnload'));
            add_action('wpacu_internal_debug_front_right_column_top', array(DebugPro::class, 'showUnloadedPluginsInfo'));

            add_action('wpacu_internal_debug_timing_css_after_original_to_optimized', array(DebugPro::class, 'showCssPositionChangeTiming'));
            add_action('wpacu_internal_debug_timing_css_after_preload',               array(DebugPro::class, 'showAsyncPreloadsNoscriptTiming'));
            add_action('wpacu_internal_debug_timing_css_after_local_fonts_display',   array(DebugPro::class, 'showFooterAndMediaQueryCssTiming'));

            add_action('wpacu_internal_debug_timing_js_before_original_to_optimized', array(DebugPro::class, 'showInlineAndMediaQueryJsTiming'));
            add_action('wpacu_internal_debug_timing_js_after_combine',                array(DebugPro::class, 'showMoveAndMinifyInlineJsTiming'));

            add_action('wpacu_internal_debug_timing_after_resource_loading',             array(DebugPro::class, 'showHardcodedAssetsTiming'));
            add_action('wpacu_internal_debug_timing_after_script_loader_tag_preload_js', array(DebugPro::class, 'showLoaderTagProChangesTiming'));
        }

        if ($class === 'OwnAssetsPro') {
            add_filter('wpacu_internal_own_assets_chosen_script_inline_extra_branches', array(OwnAssetsPro::class, 'chosenScriptInlineExtraBranches'));

            add_action('wpacu_internal_own_assets_inline_admin_footer_code',            array(OwnAssetsPro::class, 'inlineAdminFooterCode'));
            add_action('wpacu_internal_own_assets_after_enqueue_public_assets',         array(OwnAssetsPro::class, 'afterEnqueuePublicAssets'));

            add_filter('wpacu_internal_own_assets_load_jquery_chosen_admin',            array(OwnAssetsPro::class, 'loadJQueryChosenAdmin'), 10, 4);

            add_action('wpacu_internal_own_assets_after_sweetalert_enqueue',            array(OwnAssetsPro::class, 'sweetAlertNotifications'));

            add_filter('wpacu_internal_own_assets_clear_cache_via_ajax',                array(OwnAssetsPro::class, 'clearCacheViaAjax'));
            add_filter('wpacu_internal_own_assets_load_script_core_js_admin',           array(OwnAssetsPro::class, 'loadScriptCoreJsAdmin'), 10, 2);
            add_filter('wpacu_internal_own_assets_fetch_url_dashboard_view',            array(OwnAssetsPro::class, 'fetchUrlDashboardView'), 10, 2);

            add_filter('wpacu_internal_own_assets_ajax_direct_fetch_error_submit_ticket_link', array(OwnAssetsPro::class, 'ajaxDirectFetchErrorSubmitTicketLink'));
            add_filter('wpacu_internal_own_assets_confirm_alert_messages',                     array(OwnAssetsPro::class, 'confirmAlertMessages'));
            add_filter('wpacu_internal_own_assets_security_nonces',                            array(OwnAssetsPro::class, 'securityNonces'));
        }

        if ($class === 'MinifyCssPro') {
            add_filter('wpacu_internal_minify_css_inline_style_skip_tags_containing', array(MinifyCssPro::class, 'filterInlineStyleSkipTagsContaining'));
        }

        if ($class === 'CombineCssPro') {
            add_filter('wpacu_internal_combine_css_skip_link_tag',        array(CombineCssPro::class, 'filterSkipLinkTag'), 10, 2);
            add_filter('wpacu_internal_combine_css_preload_media_value',  array(CombineCssPro::class, 'filterPreloadMediaValue'), 10, 3);
            add_filter('wpacu_internal_combine_css_media_value',          array(CombineCssPro::class, 'filterMediaValue'), 10, 2);
            add_filter('wpacu_internal_combine_css_final_tag_data',       array(CombineCssPro::class, 'filterFinalCssTagData'), 10, 2);
        }

        if ($class === 'MinifyJsPro') {
            add_filter('wpacu_internal_minify_js_inline_script_skip_tags_containing', array(MinifyJsPro::class, 'filterInlineScriptSkipTagsContaining'));
        }

        if ($class === 'CombineJsPro') {
            add_filter('wpacu_internal_combine_js_skip_script_tag', array(CombineJsPro::class, 'filterSkipScriptTag'), 10, 2);
        }

        if ($class === 'PreloadsPro') {
            add_filter('wpacu_wpfc_update_deferred_css_links', array(PreloadsPro::class, 'wpfcUpdateDeferredCssLinks'));

            add_filter('wpacu_preloads_skip_css_tag', array(PreloadsPro::class, 'skipCssTagIfMediaQueryLoadIsApplied'), 10, 3);
            add_filter('wpacu_preloads_skip_js_tag',  array(PreloadsPro::class, 'skipJsTagIfMediaQueryLoadIsApplied'), 10, 3);

            add_filter('wpacu_preloads_css_tag_before_basic_preload', array(PreloadsPro::class, 'maybeAddHardcodedCssIdAttr'), 10, 2);
            add_filter('wpacu_preloads_js_tag_before_basic_preload',  array(PreloadsPro::class, 'maybeAddHardcodedJsIdAttr'), 10, 2);

            add_filter('wpacu_preloads_style_conditional_comment',  array(PreloadsPro::class, 'maybeGetHardcodedStyleConditionalComment'), 10, 3);
            add_filter('wpacu_preloads_script_conditional_comment', array(PreloadsPro::class, 'maybeGetHardcodedScriptConditionalComment'), 10, 3);
        }

        if ($class === 'OptimizeCommonPro') {
            add_filter('wpacu_internal_optimize_common_trigger_different_html_alteration_for_frontend_view', array(OptimizeCommonPro::class, 'filterTriggerDifferentHtmlAlterationForFrontendView'));
            add_action('wpacu_internal_optimize_common_maybe_init_different_html_alteration_for_frontend_view', array(OptimizeCommonPro::class, 'maybeInitDifferentHtmlAlterationForFrontendView'));
            add_filter('wpacu_internal_optimize_common_alter_html_source_for_hardcoded_assets', array(OptimizeCommonPro::class, 'filterAlterHtmlSourceForHardcodedAssets'));
            add_action('wpacu_internal_optimize_common_init_different_html_alteration_for_guest_view', array(OptimizeCommonPro::class, 'initDifferentAlterationForGuestView'));
        }

        if ($class === 'MaintenancePro') {
            add_action('wpacu_internal_maintenance_remove_all_load_exceptions_for', array(MaintenancePro::class, 'removeAllProLoadExceptionsFor'), 10, 2);
            add_filter('wpacu_internal_maintenance_bulk_unload_data_for_remove_all_rules', array(MaintenancePro::class, 'filterBulkUnloadDataForRemoveAllRules'), 10, 3);
            add_filter('wpacu_internal_maintenance_bulk_unload_data_for_remove_all_redundant_unload_rules', array(MaintenancePro::class, 'filterBulkUnloadDataForRemoveAllRedundantUnloadRules'), 10, 3);
        }

        if ($class === 'SettingsAdminPro') {
            add_filter('wpacu_settings_admin_strip_tags_for_list',             array(SettingsAdminPro::class, 'stripTagsForList'));
            add_filter('wpacu_settings_admin_no_load_features_options_groups', array(SettingsAdminPro::class, 'noLoadFeaturesOptionsGroups'));
            add_filter('wpacu_settings_form_submit_before_save',                 array(SettingsAdminPro::class, 'sanitizeGoogleFontsLocalSettings'));
        }

        if ($class === 'FontsGoogleLocalAdminPro') {
            add_filter('wpacu_google_fonts_local_admin_config', array(FontsGoogleLocalAdminPro::class, 'filterAdminConfig'));
            add_action('wpacu_google_fonts_local_settings_extra', array(FontsGoogleLocalAdminPro::class, 'renderSettings'), 10, 3);
        }

        if ($class === 'MiscAdminPro') {
            add_action('admin_enqueue_scripts', array(MiscAdminPro::class, 'enqueueTopNavHelp'));
            add_filter('wpacu_internal_misc_get_page_url_admin_area', array(MiscAdminPro::class, 'filterAdminAreaPageUrl'), 10, 2);
        }

        if ($class === 'MainAdminPro') {
            add_filter('wpacu_internal_filter_list_on_dashboard_ajax_call', array(MainAdminPro::class, 'filterListOnDashboardAjaxCall'), 10, 1);
            add_filter('wpacu_internal_data_var_template',                  array(MainAdminPro::class, 'filterDataVarTemplate'), 10, 1);
            add_action('current_screen',                                    array(MainAdminPro::class, 'currentScreen'), 10, 0);

            add_filter('wpacu_internal_get_scripts_attributes_for_each_asset',  array(MainAdminPro::class, 'getScriptsAttributesToPrintInList'), 10, 1);
            add_filter('wpacu_internal_get_position_new',                       array(MainAdminPro::class, 'filterGetPositionNew'), 10, 2);
            add_filter('wpacu_internal_get_assets_type',                        array(MainAdminPro::class, 'filterGetAssetsType'), 10, 2);
            add_filter('wpacu_internal_data_for_non_singular_asset_management', array(MainAdminPro::class, 'filterDataForNonSingularAssetManagement'), 10, 1);

            add_filter(
                'wpacu_internal_is_dashboard_ajax_call_for_specific_page_type',
                array(MainAdminPro::class, 'filterIsAjaxCallForSpecificPageType'),
                10,
                2
            );

            add_filter('wpacu_internal_template_file_path',                                array(MainAdminPro::class, 'filterTemplateFilePath'), 10, 3);

            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_update_plugin_setting',            array(MainAdminPro::class, 'ajaxUpdatePluginSetting'), 10, 0);
            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_load_all_set_terms_for_post_type', array(MainAdminPro::class, 'ajaxLoadAllSetTermsForPostType'), 10, 0);
        }

        if ($class === 'OverviewEditPro') {
            add_filter('wpacu_internal_overview_edit_rule_output',                      array(OverviewEditPro::class, 'filterRuleOutput'), 10, 8);

            add_filter('wpacu_internal_overview_edit_handle_rule_keys_just_edit',       array(OverviewEditPro::class, 'filterHandleRuleKeysJustForEdit'));
            add_filter('wpacu_internal_overview_edit_handle_rule_keys_for_edit_delete', array(OverviewEditPro::class, 'filterHandleRuleKeysForEditDelete'));

            add_filter('wpacu_internal_overview_edit_plugin_rule_keys_for_edit_delete', array(OverviewEditPro::class, 'filterPluginRuleKeysForEditDelete'));
        }

        if ($class === 'OverviewEditUpdatePro') {
            add_filter('wpacu_internal_overview_edit_updated_rules',           array(OverviewEditUpdatePro::class, 'filterUpdatedRules'), 10, 2);
            add_filter('wpacu_internal_overview_edit_handle_rule_global_key',  array(OverviewEditUpdatePro::class, 'filterHandleRuleGlobalKey'));
            add_filter('wpacu_internal_overview_edit_clean_handle_rule_value', array(OverviewEditUpdatePro::class, 'filterCleanHandleRuleValue'), 10, 3);
            add_filter('wpacu_internal_overview_edit_single_handle_rule',      array(OverviewEditUpdatePro::class, 'filterSingleHandleRule'), 10, 8);

            add_filter('wpacu_internal_overview_edit_notice_details',       array(OverviewEditUpdatePro::class, 'filterNoticeDetails'), 10, 2);
            add_filter('wpacu_internal_overview_edit_notice_summary_lines', array(OverviewEditUpdatePro::class, 'filterNoticeSummaryLines'), 10, 2);
            add_filter('wpacu_internal_overview_edit_notice_detail_output', array(OverviewEditUpdatePro::class, 'filterNoticeDetailOutput'), 10, 3);
        }

        if ($class === 'PluginsManagerAdminPro') {
            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_plugins_page_redirect_check', array(\WpAssetCleanUpPro\Admin\PluginsManagerPageView::class, 'ajaxCheckRedirect'));
            add_action('admin_init', array(\WpAssetCleanUpPro\Admin\PluginsManagerPageView::class, 'savePreference'));
            add_filter('wpacu_internal_plugins_manager_admin_page_data', array(PluginsManagerAdminPro::class, 'filterPageData'));
            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager', array(PluginsManagerAdminPro::class, 'ajaxSearchTaxonomyTerms'));
            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager', array(PluginsManagerAdminPro::class, 'ajaxSearchSingularPosts'));
            add_action('wp_ajax_' . WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager', array(PluginsManagerAdminPro::class, 'ajaxSearchAuthorArchives'));

            if (Misc::getVar('get', 'page') === WPACU_PLUGIN_ID . '_plugins_manager') {
                add_action('admin_enqueue_scripts', array(PluginsManagerFrontLayout::class, 'enqueueAssets'), 15);
                add_action('admin_enqueue_scripts', array(\WpAssetCleanUpPro\Admin\PluginsManagerPageView::class, 'enqueueAssets'), 16);
                add_action('admin_enqueue_scripts', array(PluginsManagerAdminPro::class, 'enqueueTaxonomyTermsSelect2'), 5);
                add_action('wpacu_admin_notices', array(PluginsManagerAdminPro::class, 'notices'));
            }
        }

        if ($class === 'BulkChangesPro') {
            add_filter('wpacu_internal_bulk_changes_get_count', array(BulkChangesPro::class, 'filterGetCount'), 10, 2);

            add_filter('wpacu_internal_bulk_changes_page_bulk_unloads_data', array(BulkChangesPro::class, 'filterPageBulkUnloadsData'), 10, 2);
            add_filter('wpacu_internal_bulk_changes_page_bulk_unloads_common_data', array(BulkChangesPro::class, 'filterPageBulkUnloadsCommonData'), 10, 2);

            add_action('wpacu_internal_bulk_changes_update', array(BulkChangesPro::class, 'update'), 10, 2);
        }

        if ($class === 'ToolsPro') {
            add_filter('wpacu_internal_tools_import_done_imported_message', array(ToolsPro::class, 'filterImportedMessage'), 10, 4);
            add_filter('wpacu_internal_database_storage_map_registry', array(ToolsPro::class, 'filterDatabaseStorageMapRegistry'), 10, 1);
        }

        if ($class === 'OptimizeCssPro') {
            add_filter('wpacu_internal_change_css_position',                      array(OptimizeCssPro::class, 'changeCssPosition'), 10, 1);
            add_filter('wpacu_internal_media_query_load_css',                     array(OptimizeCssPro::class, 'mediaQueryLoadCss'), 10, 1);
            add_filter('wpacu_internal_optimize_css_skip_inline_tags_containing', array(OptimizeCssPro::class, 'skipInlineTagsContaining'), 10, 1);
            add_filter('wpacu_internal_add_noscript_css_link_tags',               array(OptimizeCssPro::class, 'appendNoScriptCssLinkTags'), 10, 1);
        }

        if ($class === 'OptimizeJsPro') {
            add_filter('wpacu_internal_media_query_load_js',  array(OptimizeJsPro::class, 'mediaQueryLoadJs'), 10, 1);
            add_filter('wpacu_internal_inline_js',            array(OptimizeJsPro::class, 'inlineJs'), 10, 1);
            add_filter('wpacu_internal_move_scripts_to_body', array(OptimizeJsPro::class, 'moveScriptsToBody'), 10, 1);
        }

        if ($class === 'HardcodedAssetsPro') {
            add_filter('wpacu_internal_hardcoded_assets_collection_config', array(HardcodedAssetsPro::class, 'filterCollectionConfig'), 10, 3);
            add_filter('wpacu_internal_hardcoded_asset_data',               array(HardcodedAssetsPro::class, 'generateAssetDataForRules'));
        }

        if ($class === 'PositionsPro') {
            add_filter('wpacu_pro_new_positions_assets', array(MainPro::class, 'filterNewPositionsList'));

            add_action('wpacu_pro_mark_enqueued_styles_to_load_in_new_position',  array(PositionsPro::class, 'markEnqueuedStylesToLoadInNewPosition'), 10, 2);
            add_filter('wpacu_pro_append_enqueued_styles_moved_to_new_position',  array(PositionsPro::class, 'appendEnqueuedStylesMovedToNewPosition'));

            add_action('wpacu_pro_mark_enqueued_scripts_to_load_in_new_position', array(PositionsPro::class, 'markEnqueuedScriptsToLoadInNewPosition'));

            add_filter('wpacu_internal_maybe_move_jquery_after_body_tag', array(PositionsPro::class, 'maybeMoveJQueryAfterBodyTag'));
            add_filter('wpacu_internal_defer_footer_styles',              array(PositionsPro::class, 'deferFooterStyles'));
        }
    }
}
