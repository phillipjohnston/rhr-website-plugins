<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\OverviewEdit;
use WpAssetCleanUp\Admin\OverviewEditUpdate;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MiscArray;
use WpAssetCleanUp\Regex;

/**
 *
 */
class OverviewEditUpdatePro
{
    /**
     * @param array $updatedRules
     * @param array $dataToEdit
     *
     * @return array
     */
    public static function filterUpdatedRules($updatedRules, $dataToEdit)
    {
        if (empty($dataToEdit['plugin'])) {
            return $updatedRules;
        }

        if ( ! isset($updatedRules['edited']['plugins']) || ! is_array($updatedRules['edited']['plugins'])) {
            $updatedRules['edited']['plugins'] = array();
        }

        $updatedRules = self::processPluginsDataToEdit($updatedRules);

        return $updatedRules;
    }

    /**
     * @param string $ruleKey
     *
     * @return string
     */
    public static function filterHandleRuleGlobalKey($ruleKey)
    {
        if ($ruleKey === 'media_query') {
            return 'media_queries_load';
        }

        return $ruleKey;
    }

    /**
     * @param string|null $filteredValue
     * @param string      $ruleKey
     * @param string      $value
     *
     * @return string|null
     */
    public static function filterCleanHandleRuleValue($filteredValue, $ruleKey, $value)
    {
        if (in_array($ruleKey, array('load_regex', 'unload_regex'), true)) {
            return $value ? Regex::purifyTextareaRegexValue($value, true) : '';
        }

        if ($ruleKey === 'media_query') {
            return self::normalizeHandleMediaQueryValue($value);
        }

        return $filteredValue;
    }

    /**
     * @param bool|array $filteredList
     * @param string     $assetType
     * @param string     $handle
     * @param string     $ruleKey
     * @param string     $oldValue
     * @param string     $newValue
     * @param string     $globalKey
     * @param array      $existingList
     *
     * @return bool|array
     */
    public static function filterSingleHandleRule($filteredList, $assetType, $handle, $ruleKey, $oldValue, $newValue, $globalKey, $existingList)
    {
        if ( ! isset($existingList[$assetType][$globalKey][$handle]['value']) ) {
            return false;
        }

        $currentValue = (string)$existingList[$assetType][$globalKey][$handle]['value'];
        $currentValue = self::cleanEditableHandleRuleValue($ruleKey, $currentValue);

        if ($currentValue !== $oldValue || $currentValue === $newValue) {
            return false;
        }

        if ($ruleKey === 'media_query') {
            $existingList[$assetType][$globalKey][$handle] = array(
                'enable' => ($newValue === 'current') ? 2 : 1,
                'value'  => $newValue
            );

            return $existingList;
        }

        if ( ! in_array($ruleKey, array('load_regex', 'unload_regex'), true) ) {
            return $filteredList;
        }

        $existingList[$assetType][$globalKey][$handle] = array(
            'enable' => isset($existingList[$assetType][$globalKey][$handle]['enable'])
                    ? (bool)$existingList[$assetType][$globalKey][$handle]['enable']
                    : true,
            'value'  => $newValue
        );

        return $existingList;
    }

    /**
     * @param string $value
     *
     * @return string
     */
    public static function normalizeHandleMediaQueryValue($value)
    {
        $value = trim(wp_strip_all_tags($value));
        $value = trim(str_ireplace('@media', '', $value));

        if ($value === '' || $value === 'current') {
            return $value;
        }

        // Auto fix in case the user forgot to use the parenthesis
        // Does not start with "(" and ")"
        if ($value[0] !== '(' && substr($value, -1) !== ')') {
            // Check if it starts with "min-" or "max-"
            if ((strncmp($value, 'min-', 4) === 0 || strncmp($value, 'max-', 4) === 0)
                && (substr($value, -2) === 'px' || substr($value, -2) === 'em')) {
                $value = '(' . $value . ')';
            }
        }

        return $value;
    }

    /**
     * @param array $updatedRules
     *
     * @return array
     */
    public static function processPluginsDataToEdit($updatedRules)
    {
        $mainPostName = OverviewEdit::$mainPostNameToEdit;

        $dataToEdit = isset($_POST[$mainPostName]['plugin']) ? $_POST[$mainPostName]['plugin'] : array();

        if (empty($dataToEdit) || ! is_array($dataToEdit)) {
            return $updatedRules;
        }

        foreach ($dataToEdit as $pluginPath => $pluginAreasData) {
            if (empty($pluginAreasData) || ! is_array($pluginAreasData)) {
                continue;
            }

            foreach ($pluginAreasData as $area => $rulesData) {
                if ( ! in_array($area, array('front', 'dash'), true) || empty($rulesData) || ! is_array($rulesData) ) {
                    continue;
                }

                foreach ( $rulesData as $ruleKey => $newValue ) {
                    $newValue = trim($newValue);

                    if ( ! self::isEditablePluginRuleKey($ruleKey) ) {
                        continue;
                    }

                    if (is_array($newValue)) {
                        continue;
                    }

                    if ($newValue !== '') {
                        $newValue = wp_unslash($newValue);
                        $newValue = Regex::purifyTextareaRegexValue($newValue, true);
                    }

                    $oldValue = self::getCurrentPluginRuleValue($pluginPath, $area, $ruleKey);
                    $oldValue = Regex::purifyTextareaRegexValue($oldValue, true);

                    if ($newValue === '') {
                        if ($oldValue === '') {
                            continue;
                        }

                        $isCleared = OverviewEditUpdate::clearSinglePluginRule(
                            $pluginPath,
                            $area,
                            $ruleKey,
                            ''
                        );

                        if ($isCleared) {
                            $updatedRules['cleared']['plugins'][] = array(
                                'plugin'    => $pluginPath,
                                'location'  => $area,
                                'rule_key'  => $ruleKey,
                                'values'    => array($oldValue)
                            );
                        }

                        continue;
                    }

                    if ($oldValue === $newValue) {
                        continue;
                    }

                    $isEdited = self::editSinglePluginRule($pluginPath, $area, $ruleKey, $oldValue, $newValue);

                    if ($isEdited) {
                        $updatedRules['edited']['plugins'][] = array(
                            'plugin'    => $pluginPath,
                            'location'  => $area,
                            'rule_key'  => $ruleKey,
                            'old_value' => $oldValue,
                            'new_value' => $newValue
                        );
                    }
                }
            }
        }

        return $updatedRules;
    }

    /**
     * @param string $ruleKey
     *
     * @return bool
     */
    public static function isEditablePluginRuleKey($ruleKey)
    {
        return in_array($ruleKey, array(
            'load_via_regex',
            'unload_via_regex'
        ), true);
    }

    /**
     * @param string $pluginPath
     * @param string $area
     * @param string $ruleKey
     *
     * @return string
     */
    public static function getCurrentPluginRuleValue($pluginPath, $area, $ruleKey)
    {
        if ( ! in_array($area, array('front', 'dash'), true)) {
            return '';
        }

        if ( ! in_array($ruleKey, array('unload_via_regex', 'load_via_regex'), true)) {
            return '';
        }

        $mainGlobalKey = self::getPluginRulesLocationKey($area);

        $existingListJson = get_option(WPACU_PLUGIN_ID . '_global_data');
        $existingListData = Main::instance()->existingList($existingListJson, array(
            'plugins'      => array(),
            'plugins_dash' => array()
        ));

        $existingList = $existingListData['list'];

        if ( ! isset($existingList[$mainGlobalKey][$pluginPath][$ruleKey]['value'])) {
            return '';
        }

        return (string)$existingList[$mainGlobalKey][$pluginPath][$ruleKey]['value'];
    }

    /**
     * @param string $pluginPath
     * @param string $area
     * @param string $ruleKey
     * @param string $oldValue
     * @param string $newValue
     *
     * @return bool
     */
    public static function editSinglePluginRule($pluginPath, $area, $ruleKey, $oldValue, $newValue)
    {
        if ( ! in_array($area, array('front', 'dash'), true)) {
            return false;
        }

        if ( ! in_array($ruleKey, array('unload_via_regex', 'load_via_regex'), true)) {
            return false;
        }

        $newValue = Regex::purifyTextareaRegexValue($newValue, true);

        if ($newValue === '') {
            return false;
        }

        $mainGlobalKey = self::getPluginRulesLocationKey($area);

        $optionToUpdate   = WPACU_PLUGIN_ID . '_global_data';
        $existingListJson = get_option($optionToUpdate);

        $existingListData = Main::instance()->existingList($existingListJson, array(
            'plugins'      => array(),
            'plugins_dash' => array()
        ));

        $existingList = $existingListData['list'];

        if ( ! isset($existingList[$mainGlobalKey][$pluginPath][$ruleKey]['value'])) {
            return false;
        }

        if (empty($existingList[$mainGlobalKey][$pluginPath]['status'])
            || ! is_array($existingList[$mainGlobalKey][$pluginPath]['status'])
            || ! in_array($ruleKey, $existingList[$mainGlobalKey][$pluginPath]['status'], true)) {
            return false;
        }

        $currentValue = (string)$existingList[$mainGlobalKey][$pluginPath][$ruleKey]['value'];

        if ($currentValue !== $oldValue) {
            return false;
        }

        if ($currentValue === $newValue) {
            return false;
        }

        $existingList[$mainGlobalKey][$pluginPath][$ruleKey]['value'] = $newValue;

        Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));

        return true;
    }

    /**
     * @param string $area
     *
     * @return string
     */
    public static function getPluginRulesLocationKey($area)
    {
        return ($area === 'dash') ? 'plugins_dash' : 'plugins';
    }

    /**
     * @param array $details
     * @param array $noticeData
     *
     * @return array
     */
    public static function filterNoticeDetails($details, $noticeData)
    {
        $editedPlugins = isset($noticeData['edited']['plugins']) && is_array($noticeData['edited']['plugins'])
            ? $noticeData['edited']['plugins']
            : array();

        foreach ($editedPlugins as $item) {
            if ( ! is_array($item)) {
                continue;
            }

            $item['_type'] = 'edited';
            $item['_for']  = 'plugin';
            $details[]     = $item;
        }

        return $details;
    }

    /**
     * @param array $summaryLines
     * @param array $noticeData
     *
     * @return array
     */
    public static function filterNoticeSummaryLines($summaryLines, $noticeData)
    {
        $editedPlugins = isset($noticeData['edited']['plugins']) && is_array($noticeData['edited']['plugins'])
            ? $noticeData['edited']['plugins']
            : array();

        $totalEditedPlugins = count($editedPlugins);

        if ($totalEditedPlugins > 0) {
            $summaryLines[] = sprintf(
                _n('%d plugin setting was updated.', '%d plugin settings were updated.', $totalEditedPlugins, 'wp-asset-clean-up'),
                $totalEditedPlugins
            );
        }

        return $summaryLines;
    }

    /**
     * @param string             $output
     * @param array              $detailData
     * @param OverviewEditUpdate $overviewEditUpdate
     *
     * @return string
     */
    public static function filterNoticeDetailOutput($output, $detailData, $overviewEditUpdate)
    {
        if ($detailData['_type'] !== 'edited' || $detailData['_for'] !== 'plugin') {
            return $output;
        }

        $pluginTitle = isset($detailData['plugin_title']) ? $detailData['plugin_title'] : '';
        $location    = isset($detailData['location'])     ? $detailData['location']     : '';
        $ruleKey     = isset($detailData['rule_key'])     ? $detailData['rule_key']     : '';

        $oldValue = isset($detailData['old_value']) ? $detailData['old_value'] : '';
        $newValue = isset($detailData['new_value']) ? $detailData['new_value'] : '';

        return trim(
            'Plugin rule edited: <strong>' . esc_html($pluginTitle) . '</strong>'
            . ' / Location: <em>' . esc_html(OverviewEditUpdate::getPluginRuleLocationLabel($location)) . '</em>'
            . ' / ' . $overviewEditUpdate->formatOverviewRuleKeyLabel($ruleKey, $detailData['_for'])
            . ' / Old Value: ' . $overviewEditUpdate->formatOverviewNoticeValue($oldValue)
            . ' / <strong style="color: green;">New Value:</strong> ' . $overviewEditUpdate->formatOverviewNoticeValue($newValue)
        );
    }

    /**
     * @param string $ruleKey
     * @param string $value
     *
     * @return string
     */
    private static function cleanEditableHandleRuleValue($ruleKey, $value)
    {
        $value = trim($value);

        if (in_array($ruleKey, array('load_regex', 'unload_regex'), true)) {
            return $value ? Regex::purifyTextareaRegexValue($value, true) : '';
        }

        if ($ruleKey === 'media_query') {
            return self::normalizeHandleMediaQueryValue($value);
        }

        return trim(wp_strip_all_tags($value));
    }
}
