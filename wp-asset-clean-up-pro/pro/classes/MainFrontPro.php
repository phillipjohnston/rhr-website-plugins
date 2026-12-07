<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\ObjectCache;

class MainFrontPro
{
    /**
     * @param string|false $type
     *
     * @return string|false
     */
    public static function filterForType($type)
    {
        if (! $type) {
            return 'for_pro';
        }

        return $type;
    }

    /**
     * @param string $handle
     * @param object $wpScripts
     *
     * @return void
     */
    public static function collectInitialScriptPosition($handle, $wpScripts)
    {
        $isFrontEndEditView  = Main::instance()->isFrontendEditView;
        $isDashboardEditView = (! $isFrontEndEditView && Main::instance()->isGetAssetsCall);

        if (! $isDashboardEditView && ! $isFrontEndEditView) {
            return;
        }

        $initialPos = (isset($wpScripts->registered[$handle]->extra['group']) && $wpScripts->registered[$handle]->extra['group'] === 1)
            ? 'body'
            : 'head';

        ObjectCache::wpacu_cache_add($handle, $initialPos, 'wpacu_scripts_initial_positions');
    }

    /**
     * @param array $unloadedList
     *
     * @return void
     */
    public static function markEnqueuedStylesToLoadInNewPosition($unloadedList)
    {
        if (MainPro::preventChangePosition()) {
            return;
        }

        if ( isset($_REQUEST['wpacu_no_css_position_change']) ) {
            return;
        }

        // Are there any styles that have their location changed from HEAD to BODY?
        $assetsPositions = MainPro::getAssetsPositions();

        // Keep only the styles that are loaded (not selected for unloading in any way)
        if (! empty($unloadedList)) {
            foreach ($unloadedList as $unloadedStyleHandle) {
                unset($assetsPositions['styles'][$unloadedStyleHandle]);
            }
        }

        if ( empty( $assetsPositions['styles'] ) ) {
            return;
        }

        do_action('wpacu_pro_mark_enqueued_styles_to_load_in_new_position', $unloadedList, $assetsPositions);
    }

    /**
     * @return void
     */
    public static function markEnqueuedScriptsToLoadInNewPosition()
    {
        if (MainPro::preventChangePosition()) {
            return;
        }

        if ( isset($_REQUEST['wpacu_no_js_position_change']) ) {
            return;
        }

        $assetsPositions = MainPro::getAssetsPositions();

        if ( empty($assetsPositions['scripts']) ) {
            return;
        }

        do_action('wpacu_pro_mark_enqueued_scripts_to_load_in_new_position', $assetsPositions);
    }

    /**
     * @param string $handle
     *
     * @return void
     */
    public static function saveHardcodedStyleUnload($handle)
    {
        if (strncmp($handle, 'wpacu_hardcoded_link_', 21) === 0) {
            $cacheKey = 'wpacu_hardcoded_links';
        } elseif (strncmp($handle, 'wpacu_hardcoded_style_', 22) === 0) {
            $cacheKey = 'wpacu_hardcoded_styles';
        } else {
            return;
        }

        $saveMarkedHandles   = ObjectCache::wpacu_cache_get($cacheKey) ?: array();
        $saveMarkedHandles[] = $handle;

        Main::instance()->allUnloadedAssets['styles'][] = $handle;

        ObjectCache::wpacu_cache_set($cacheKey, $saveMarkedHandles);
    }

    /**
     * @param string $handle
     *
     * @return void
     */
    public static function saveHardcodedScriptUnload($handle)
    {
        if (strpos($handle, 'wpacu_hardcoded_script_inline_') !== false || strpos($handle, 'wpacu_hardcoded_noscript_inline_') !== false) {
            $cacheKey = 'wpacu_hardcoded_scripts_noscripts_inline';
        } elseif (strpos($handle, 'wpacu_hardcoded_script_src_') !== false) {
            $cacheKey = 'wpacu_hardcoded_scripts_src';
        } else {
            return;
        }

        $saveMarkedHandles   = ObjectCache::wpacu_cache_get($cacheKey) ?: array();
        $saveMarkedHandles[] = $handle;

        Main::instance()->allUnloadedAssets['scripts'][] = $handle;

        ObjectCache::wpacu_cache_set($cacheKey, $saveMarkedHandles);
    }

    /**
     * @return void
     */
    public static function onJqueryMigrateUnloaded()
    {
        wpacuDefineConstant('WPACU_JQUERY_MIGRATE_UNLOADED');
    }

    /**
     * @return void
     */
    public static function onJqueryUnloaded()
    {
        wpacuDefineConstant('WPACU_JQUERY_UNLOADED');
    }


    /**
     * Force the current Dashboard assets-fetch request to behave as a real 404 page.
     * Used only for the CSS/JS Manager's 404 sample URL, to avoid collisions with real pages.
     *
     * @return void
     */
    public static function maybeForce404ForDashboardAssetsFetch()
    {
        if (! Main::instance()->isGetAssetsCall || ! isset($_GET['wpacu_force_404_template'])) {
            return;
        }

        global $wp_query;

        if ($wp_query instanceof \WP_Query) {
            $wp_query->set_404();
        }

        status_header(404);
        nocache_headers();
    }

}
