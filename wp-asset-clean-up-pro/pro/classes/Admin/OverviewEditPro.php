<?php
namespace WpAssetCleanUpPro\Admin;

/**
 *
 * Class OverviewEditPro
 * @package WpAssetCleanUpPro\OptimiseAssets\Admin
 */
class OverviewEditPro
{
    /**
     * @param string $outputRule
     * @param string $ruleAction
     * @param string $output
     * @param array  $ruleData
     * @param array  $infoData
     * @param string $ruleKey
     * @param mixed  $value
     * @param mixed  $parentValue
     *
     * @return string
     */
    public static function filterRuleOutput($outputRule, $ruleAction, $output, $ruleData, $infoData, $ruleKey, $value = 1, $parentValue = '')
    {
        if ($ruleAction !== 'edit_delete') {
            return $outputRule;
        }

        // Clear
        $refId         = $ruleData['ref_id'];
        $checkboxName  = $ruleData['checkbox_name'];
        $refIdEdit     = $ruleData['ref_id_edit'];

        // Edit
        $inputNameEdit = $ruleData['input_name_edit'];

        ob_start();
        ?>
            <label class="wpacu-delete-label wpacu-with-textarea-edit" for="<?php echo esc_attr($refId); ?>">
                <input type="checkbox"
                       class="wpacu-delete-checkbox"
                       id="<?php echo esc_attr($refId); ?>"
                       name="<?php echo esc_attr($checkboxName); ?>"
                       value="<?php echo esc_attr($value); ?>"/>

                <div class="wpacu-edit-label" for="<?php echo esc_attr($refId); ?>">
                    <div style="margin: 5px 5px 0 0; float: left;"><span><?php echo $output; ?></span></div>

                    <div style="margin: 8px 0 0;">
                            <textarea class="wpacu-edit-area"
                                      style="min-width: 300px; border: 1px solid green;"
                                      data-wpacu-adapt-height="1"
                                      id="<?php echo esc_attr($refIdEdit); ?>"
                                      name="<?php echo esc_attr($inputNameEdit); ?>"><?php echo esc_attr($value); ?></textarea>
                    </div>
                </div>
            </label>
        <?php

        return $outputRule . ob_get_clean();
    }

    /**
     * action: edit
     *
     * @param string[] $ruleKeys
     *
     * @return string[]
     */
    public static function filterHandleRuleKeysJustForEdit($ruleKeys)
    {
        $ruleKeys[] = 'media_query';

        return $ruleKeys;
    }

    /**
     * action for handle: edit_delete
     *
     * @param string[] $ruleKeys
     *
     * @return string[]
     */
    public static function filterHandleRuleKeysForEditDelete($ruleKeys)
    {
        $ruleKeys[] = 'load_regex';
        $ruleKeys[] = 'unload_regex';

        return $ruleKeys;
    }

    /**
     * action for plugin: edit_delete
     *
     * @param string[] $ruleKeys
     *
     * @return string[]
     */
    public static function filterPluginRuleKeysForEditDelete($ruleKeys)
    {
        $ruleKeys[] = 'load_via_regex';
        $ruleKeys[] = 'unload_via_regex';

        return $ruleKeys;
    }
}
