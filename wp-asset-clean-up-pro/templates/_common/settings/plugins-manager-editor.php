<?php
if (!isset($data, $settingsName)) { exit; }
$showAssetsMetaBox = !empty($data['plugins_manager_show_meta_box']);
$assetsListShowStatus = isset($data['plugins_manager_meta_box_load']) ? $data['plugins_manager_meta_box_load'] : 'auto';
$hideMetaBoxesForPostTypes = isset($data['plugins_manager_hide_meta_box_post_types']) ? (array)$data['plugins_manager_hide_meta_box_post_types'] : array();
$useEnhancedInputs = \WpAssetCleanUp\Settings::useEnhancedInputs($data);
$postTypesList = get_post_types(array('public'=>true));
?>
                <article class="wpacu-cssjs-workspace" aria-labelledby="wpacuPmEditorTitle">
                    <input type="hidden" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_show_meta_box]" value="0" />

                    <div class="wpacu-cssjs-master-row">
                        <div class="wpacu-cssjs-master-row__control">
                            <label class="wpacu_switch" for="wpacu_plugins_manager_show_meta_box">
                                <input id="wpacu_plugins_manager_show_meta_box"
                                       type="checkbox"
                                       name="<?php echo esc_attr($settingsName); ?>[plugins_manager_show_meta_box]"
                                       value="1"
                                    <?php checked($showAssetsMetaBox); ?> />
                                <span class="wpacu_slider wpacu_round" aria-hidden="true"></span>
                            </label>
                            <label class="wpacu-cssjs-control-label" for="wpacu_plugins_manager_show_meta_box">
                                <strong><?php esc_html_e('Show the manager on edit screens', 'wp-asset-clean-up'); ?></strong>
                                <span><?php esc_html_e('Hiding the panel keeps saved rules active.', 'wp-asset-clean-up'); ?></span>
                            </label>
                        </div>
                        <div class="wpacu-cssjs-master-row__copy">
                            <span class="wpacu-cssjs-kicker"><?php esc_html_e('Additional location', 'wp-asset-clean-up'); ?></span>
                            <h4 id="wpacuPmEditorTitle"><?php esc_html_e('Manager on eligible content edit screens', 'wp-asset-clean-up'); ?></h4>
                            <p><?php esc_html_e('Show a Plugins Manager panel while editing eligible posts, pages, and public custom post types. Changes are saved with the native WordPress Update or Publish button, in both Classic Editor and Gutenberg.', 'wp-asset-clean-up'); ?></p>
                        </div>
                    </div>

                    <div id="wpacu-pm-editor-options" class="wpacu-cssjs-embedded-manager__options" style="<?php echo $showAssetsMetaBox ? '' : 'display: none;'; ?>">
                        <div class="wpacu-cssjs-field-group">
                            <div class="wpacu-cssjs-field-heading">
                                <strong><?php esc_html_e('Plugin list loading', 'wp-asset-clean-up'); ?></strong>
                                <span><?php esc_html_e('Choose when the embedded panel retrieves the plugin rules.', 'wp-asset-clean-up'); ?></span>
                            </div>
                            <fieldset class="wpacu-cssjs-choice-group wpacu-cssjs-choice-group--compact">
                                <legend class="screen-reader-text"><?php esc_html_e('Embedded plugin list loading behavior', 'wp-asset-clean-up'); ?></legend>
                                <label class="wpacu-cssjs-choice" for="plugins_manager_meta_box_load_auto">
                                    <input id="plugins_manager_meta_box_load_auto" type="radio" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_meta_box_load]" value="auto" <?php checked($assetsListShowStatus, 'auto'); ?> />
                                    <span class="wpacu-cssjs-choice__body"><span class="wpacu-cssjs-choice__top"><strong><?php esc_html_e('Load automatically', 'wp-asset-clean-up'); ?></strong><span class="wpacu-cssjs-choice__badge"><?php esc_html_e('Default', 'wp-asset-clean-up'); ?></span></span><small><?php esc_html_e('Fetch plugin rules when the edit screen opens.', 'wp-asset-clean-up'); ?></small></span>
                                </label>
                                <label class="wpacu-cssjs-choice" for="plugins_manager_meta_box_load_manual">
                                    <input id="plugins_manager_meta_box_load_manual" type="radio" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_meta_box_load]" value="manual" <?php checked($assetsListShowStatus, 'manual'); ?> />
                                    <span class="wpacu-cssjs-choice__body"><span class="wpacu-cssjs-choice__top"><strong><?php esc_html_e('Load on demand', 'wp-asset-clean-up'); ?></strong></span><small><?php esc_html_e('Wait until you click the fetch button. This reduces initial requests and keeps edit screens lighter.', 'wp-asset-clean-up'); ?></small></span>
                                </label>
                            </fieldset>
                        </div>

                        <div id="wpacu-pm-settings-hide-meta-boxes" class="wpacu-cssjs-field-group">
                            <label class="wpacu-cssjs-field-label" for="wpacu_plugins_manager_hide_meta_box_post_types">
                                <strong><?php esc_html_e('Hide on selected post types', 'wp-asset-clean-up'); ?></strong>
                                <span><?php esc_html_e('Hide only the embedded panel. These post types remain available in the dedicated Plugins Manager.', 'wp-asset-clean-up'); ?></span>
                            </label>
                            <select id="wpacu_plugins_manager_hide_meta_box_post_types"
                                <?php if ($useEnhancedInputs) { ?>
                                    class="wpacu_chosen_select"
                                    data-placeholder="<?php esc_attr_e('Choose post types', 'wp-asset-clean-up'); ?>"
                                <?php } ?>
                                    multiple="multiple"
                                    name="<?php echo esc_attr($settingsName); ?>[plugins_manager_hide_meta_box_post_types][]">
                                <?php foreach ($postTypesList as $postTypeKey => $postTypeValue) {
                                    $postTypeObject = get_post_type_object($postTypeKey);
                                    $postTypeLabel  = isset($postTypeObject->labels->singular_name) ? $postTypeObject->labels->singular_name : $postTypeValue;
                                    $postTypeOption = sprintf('%1$s (%2$s)', $postTypeLabel, $postTypeKey);
                                    ?>
                                    <option value="<?php echo esc_attr($postTypeKey); ?>" <?php selected(in_array($postTypeKey, $hideMetaBoxesForPostTypes, true)); ?>><?php echo esc_html($postTypeOption); ?></option>
                                <?php } ?>
                            </select>
                            <p id="wpacu-pm-editor-types-info" class="wpacu-cssjs-field-help"><?php esc_html_e('No selection keeps the embedded manager available for every supported public post type.', 'wp-asset-clean-up'); ?></p>
                        </div>
                    </div>

                    <div id="wpacu-pm-editor-hidden" class="wpacu-cssjs-empty-state" style="margin-top: 18px; <?php echo $showAssetsMetaBox ? 'display: none;' : ''; ?>">
                        <span class="dashicons dashicons-hidden" aria-hidden="true"></span>
                        <p><strong><?php esc_html_e('The edit-screen manager is hidden.', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('Enable it above to configure loading and post-type exclusions. The dedicated Dashboard manager remains available.', 'wp-asset-clean-up'); ?></p>
                    </div>
<script>
jQuery(function ($) {
    $('#wpacu_plugins_manager_show_meta_box').on('change.wpacuPluginLocations', function () {
        window.wpacuAnimateSettingsPanel($('#wpacu-pm-editor-options'), this.checked);
        window.wpacuAnimateSettingsPanel($('#wpacu-pm-editor-hidden'), !this.checked);
        if (this.checked) { $('#wpacu_plugins_manager_hide_meta_box_post_types').trigger('chosen:updated'); }
    });
});
</script>
                </article>
