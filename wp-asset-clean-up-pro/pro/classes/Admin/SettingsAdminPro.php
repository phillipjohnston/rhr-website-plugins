<?php
namespace WpAssetCleanUpPro\Admin;

class SettingsAdminPro
{
    /**
     * @param array $stripTagsForList
     *
     * @return array
     */
    public static function stripTagsForList($stripTagsForList)
    {
        $stripTagsForList[] = 'inline_js_files_list';
        $stripTagsForList[] = 'move_scripts_to_body_exceptions';
        $stripTagsForList[] = 'google_fonts_local_exceptions';

        return $stripTagsForList;
    }

    /**
     * Normalize the four Pro-only local Google Fonts settings before the
     * Settings controller stores the form payload.
     *
     * @param array $settings
     *
     * @return array
     */
    public static function sanitizeGoogleFontsLocalSettings($settings)
    {
        if (! is_array($settings)) {
            return array();
        }

        if (array_key_exists('google_fonts_local_auto_process', $settings)) {
            $settings['google_fonts_local_auto_process'] = ((string) $settings['google_fonts_local_auto_process'] === '1') ? 1 : '';
        }

        if (array_key_exists('google_fonts_local_browser_discovery', $settings)) {
            $settings['google_fonts_local_browser_discovery'] = ((string) $settings['google_fonts_local_browser_discovery'] === '1') ? 1 : '';
        }

        if (array_key_exists('google_fonts_local_refresh_days', $settings)) {
            $settings['google_fonts_local_refresh_days'] = max(1, min(365, (int) $settings['google_fonts_local_refresh_days']));
        }

        if (array_key_exists('google_fonts_local_exceptions', $settings)) {
            $rawRules = is_scalar($settings['google_fonts_local_exceptions'])
                ? (string) $settings['google_fonts_local_exceptions']
                : '';
            $rules = array();

            foreach (preg_split('/\r\n|\r|\n/', $rawRules) as $rule) {
                $rule = trim(strip_tags((string) $rule));
                $rule = preg_replace('/[\x00-\x1f\x7f]+/', '', $rule);

                if ($rule !== '' && ! in_array($rule, $rules, true)) {
                    $rules[] = substr($rule, 0, 1000);
                }

                if (count($rules) >= 100) {
                    break;
                }
            }

            $settings['google_fonts_local_exceptions'] = implode("\n", $rules);
        }

        return \WpAssetCleanUp\OptimiseAssets\FontsGoogleRemoveSpecific::sanitizeSettings($settings);
    }

    /**
     * @param array $groups
     *
     * @return array
     */
    public static function noLoadFeaturesOptionsGroups($groups)
    {
        $cssFontsLabel = __('CSS &amp; Fonts', 'wp-asset-clean-up');
        $jsLabel       = __('JavaScript', 'wp-asset-clean-up');

        if (isset($groups[$cssFontsLabel])) {
            $groups[$cssFontsLabel] = self::arrayInsertAfterKey(
                $groups[$cssFontsLabel],
                'combine_css',
                array(
                    'defer_css_body' => __('Defer CSS Loaded in the &lt;BODY&gt; (Footer)', 'wp-asset-clean-up')
                )
            );
        }

        if (isset($groups[$jsLabel])) {
            $groups[$jsLabel] = self::arrayInsertAfterKey(
                $groups[$jsLabel],
                'minify_js',
                array(
                    'inline_js' => __('Inline JavaScript', 'wp-asset-clean-up')
                )
            );

            $groups[$jsLabel] = self::arrayInsertAfterKey(
                $groups[$jsLabel],
                'move_inline_jquery_after_src_tag',
                array(
                    'move_scripts_to_body' => __('Move All &lt;SCRIPT&gt; tags from HEAD to BODY', 'wp-asset-clean-up')
                )
            );
        }

        return $groups;
    }

    /**
     * @param array  $array
     * @param string $targetKey
     * @param array  $insert
     *
     * @return array
     */
    private static function arrayInsertAfterKey($array, $targetKey, $insert)
    {
        $result = array();
        $inserted = false;

        foreach ($array as $key => $value) {
            $result[$key] = $value;

            if ($key === $targetKey) {
                foreach ($insert as $insertKey => $insertValue) {
                    $result[$insertKey] = $insertValue;
                }

                $inserted = true;
            }
        }

        if ( ! $inserted ) {
            foreach ($insert as $insertKey => $insertValue) {
                $result[$insertKey] = $insertValue;
            }
        }

        return $result;
    }
}
