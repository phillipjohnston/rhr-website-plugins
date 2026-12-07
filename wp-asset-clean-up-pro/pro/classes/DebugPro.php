<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUpPro\Admin\DebugAdminPro;

/**
 * Class Debug
 * @package WpAssetCleanUpPro
 */
class DebugPro
{
    /**
     * @param array $timingKeys
     *
     * @return array
     */
    public static function filterTimingKeys($timingKeys)
    {
        $timingKeys = self::insertAfter($timingKeys, 'alter_html_source_for_inline_css', array(
            'alter_html_source_for_change_css_position'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'alter_html_source_for_preload_css', array(
            'alter_html_source_for_add_async_preloads_noscript'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'alter_html_source_for_local_fonts_display_style_inline', array(
            'alter_html_source_for_defer_footer_css',
            'alter_html_source_for_media_query_load_css'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'alter_html_source_unload_ignore_deps_js', array(
            'alter_html_source_for_inline_js',
            'alter_html_source_for_media_query_load_js'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'alter_html_source_for_combine_js', array(
            'alter_html_source_move_scripts_to_body',
            'alter_html_source_for_minify_inline_script_tags'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'fetch_strip_hardcoded_assets', array(
            'fetch_rules_hardcoded_assets'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'fetch_all_hardcoded_assets', array(
            'move_alter_hardcoded_assets',
            'strip_marked_hardcoded_assets',
            'change_positions_hardcoded_assets',
            'preload_and_tag_changes_hardcoded_assets',
            'clear_positions_pro_html_signatures_hardcoded_assets'
        ));

        $timingKeys = self::insertAfter($timingKeys, 'script_loader_tag_preload_js', array(
            'style_loader_tag_pro_changes',
            'script_loader_tag_pro_changes'
        ));

        return $timingKeys;
    }

    /**
     * @param array $allDebugOptions
     *
     * @return array
     */
    public static function filterDebugOptions($allDebugOptions)
    {
        $allDebugOptions = self::insertAfterAssoc($allDebugOptions, 'wpacu_no_css_preload_basic', array(
            'wpacu_no_css_position_change' => 'Do not change any CSS Position (e.g. from HEAD to BODY)',
            'wpacu_no_css_preload_async'  => 'Do not preload any CSS (Async)'
        ));

        $allDebugOptions = self::insertAfterAssoc($allDebugOptions, 'wpacu_no_js_combine', array(
            'wpacu_no_async' => 'Do not async load any JavaScript',
            'wpacu_no_defer' => 'Do not defer load any JavaScript'
        ));

        $allDebugOptions = self::insertAfterAssoc($allDebugOptions, 'wpacu_no_js_preload_basic', array(
            'wpacu_no_js_position_change' => 'Do not change any JS Position (e.g. from HEAD to BODY)'
        ));

        return $allDebugOptions;
    }

    /**
     * @return void
     */
    public static function showDebugPluginsListToUnload()
    {
        DebugAdminPro::showDebugPluginsListToUnload();
    }

    /**
     * @return void
     */
    public static function showUnloadedPluginsInfo()
    {
        if (isset($GLOBALS['wpacu_filtered_plugins']) && $wpacuFilteredPlugins = $GLOBALS['wpacu_filtered_plugins']) {
            sort($wpacuFilteredPlugins);
            ?>
            <p><strong>Unloaded plugins:</strong> The following plugins were unloaded on this page as they have matching unload rules.</p>
            <ul>
                <?php
                foreach ($wpacuFilteredPlugins as $filteredPlugin) {
                    echo '<li style="color: darkred;">'.esc_html($filteredPlugin).'</li>'."\n";
                }
                ?>
            </ul>
            <?php
        } elseif ( ! wpacuPluginsManagerIsEnabled() ) {
            ?>
            <p><strong>Note:</strong> No plugin unload rules that might be set are taking effect because they are set to be ignored (turned "OFF" in <em><a target="_blank" href="<?php echo admin_url('admin.php?page='.WPACU_PLUGIN_ID.'_plugins_manager'); ?>">"Plugins Manager" -&gt; "IN FRONTEND VIEW (your visitors)"</a></em>), perhaps for debugging purposes.</p>
            <?php
        }
    }

    /**
     * @return void
     */
    public static function showCssPositionChangeTiming()
    {
        ?>
        <li>Move CSS LINKs (HEAD to BODY and vice-versa): {wpacu_alter_html_source_for_change_css_position_exec_time}</li>
        <?php
    }

    /**
     * @return void
     */
    public static function showAsyncPreloadsNoscriptTiming()
    {
        ?>
        <li>Preloads (NOSCRIPT fallback): {wpacu_alter_html_source_for_add_async_preloads_noscript_exec_time}</li>
        <?php
    }

    /**
     * @return void
     */
    public static function showFooterAndMediaQueryCssTiming()
    {
        ?>
        <li>Defer Footer CSS: {wpacu_alter_html_source_for_defer_footer_css_exec_time}</li>
        <li>Alter HTML Source for Media Query Load: {wpacu_alter_html_source_for_media_query_load_css_exec_time}</li>
        <?php
    }

    /**
     * @return void
     */
    public static function showInlineAndMediaQueryJsTiming()
    {
        ?>
        <li>From JS File to Inline: {wpacu_alter_html_source_for_inline_js_exec_time}</li>
        <li>Alter HTML Source for Media Query Load: {wpacu_alter_html_source_for_media_query_load_js_exec_time}</li>
        <?php
    }

    /**
     * @return void
     */
    public static function showMoveAndMinifyInlineJsTiming()
    {
        ?>
        <li>Move scripts within the BODY tag: {wpacu_alter_html_source_move_scripts_to_body_exec_time}</li>
        <li>Minify Inline Tags: {wpacu_alter_html_source_for_minify_inline_script_tags_exec_time}</li>
        <?php
    }

    /**
     * @return void
     */
    public static function showHardcodedAssetsTiming()
    {
        ?>
        <li style="margin-top: 10px; margin-bottom: 10px;">Hardcoded CSS/JS (fetch &amp; strip): {wpacu_fetch_strip_hardcoded_assets_exec_time}
            <ul>
                <li>Fetch Rules for Hardcoded Assets: {wpacu_fetch_rules_hardcoded_assets_exec_time}</li>
                <li>Strip Marked for Unload for Hardcoded Assets: {wpacu_strip_marked_hardcoded_assets_exec_time}</li>
                <li>Alter All marked for change: {wpacu_move_alter_hardcoded_assets_exec_time}
                    <ul>
                        <li>Fetch All from the Current Page: {wpacu_fetch_all_hardcoded_assets_exec_time}</li>
                        <li>Change Positions for Hardcoded Assets: {wpacu_change_positions_hardcoded_assets_exec_time}</li>
                        <li>Preload &amp; Tag Changes for Hardcoded Assets: {wpacu_preload_and_tag_changes_hardcoded_assets_exec_time}</li>
                        <li>Clear HTML signatures for Positions (Pro): {wpacu_clear_positions_pro_html_signatures_hardcoded_assets_exec_time}</li>
                    </ul>
                </li>
            </ul>
        </li>
        <?php
    }

    /**
     * @return void
     */
    public static function showLoaderTagProChangesTiming()
    {
        ?>
        <li style="margin-bottom: 10px;" data-wpacu-count-it="{wpacu_style_loader_tag_pro_changes_exec_time}">"style_loader_tag" filters (Pro changes): {wpacu_style_loader_tag_pro_changes_exec_time} ({wpacu_style_loader_tag_pro_changes_exec_time_sec})</li>
        <li style="margin-bottom: 10px;" data-wpacu-count-it="{wpacu_script_loader_tag_pro_changes_exec_time}">"script_loader_tag" filters (Pro changes): {wpacu_script_loader_tag_pro_changes_exec_time} ({wpacu_script_loader_tag_pro_changes_exec_time_sec})</li>
        <?php
    }

    /**
     * @param array  $list
     * @param string $afterValue
     * @param array  $valuesToInsert
     *
     * @return array
     */
    private static function insertAfter($list, $afterValue, $valuesToInsert)
    {
        $position = array_search($afterValue, $list, true);

        if ($position === false) {
            return array_merge($list, $valuesToInsert);
        }

        return array_merge(
            array_slice($list, 0, $position + 1),
            $valuesToInsert,
            array_slice($list, $position + 1)
        );
    }

    /**
     * @param array  $list
     * @param string $afterKey
     * @param array  $itemsToInsert
     *
     * @return array
     */
    private static function insertAfterAssoc($list, $afterKey, $itemsToInsert)
    {
        if (! isset($list[$afterKey])) {
            return array_merge($list, $itemsToInsert);
        }

        $output = array();

        foreach ($list as $key => $value) {
            $output[$key] = $value;

            if ($key === $afterKey) {
                foreach ($itemsToInsert as $itemKey => $itemValue) {
                    $output[$itemKey] = $itemValue;
                }
            }
        }

        return $output;
    }
}
