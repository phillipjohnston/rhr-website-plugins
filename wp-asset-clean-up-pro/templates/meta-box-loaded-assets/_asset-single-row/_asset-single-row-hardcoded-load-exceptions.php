<?php
/*
 * The file is included from /templates/meta-box-loaded-assets/_asset-single-row/_asset-single-row-hardcoded.php
*/

if ( ! isset($data, $assetType, $assetTypeS) ) {
    exit(); // no direct access
}

$isGroupUnloaded = $data['row']['is_group_unloaded'];

// [wpacu_pro]
$isMarkedForPostTypeViaTaxUnload = isset($data['handle_unload_post_type_via_tax'][$assetType][$data['row']['obj']->handle]['enable'], $data['handle_unload_post_type_via_tax'][$assetType][$data['row']['obj']->handle]['values'])
    && $data['handle_unload_post_type_via_tax'][$assetType][$data['row']['obj']->handle]['enable'] && ! empty($data['handle_unload_post_type_via_tax'][$assetType][$data['row']['obj']->handle]['values']);
$isMarkedForTaxUnload = (isset($data['handle_unload_via_tax'][$assetType]) && ! empty($data['handle_unload_via_tax'][$assetType])) ? in_array($data['row']['obj']->handle, $data['handle_unload_via_tax'][$assetType]) : false;
$isMarkedForRegExUnload = isset($data['handle_unload_regex'][$assetType][ $data['row']['obj']->handle]['enable']) ? $data['handle_unload_regex'][$assetType][ $data['row']['obj']->handle]['enable'] : false;
// [/wpacu_pro]

$anyUnloadRuleSet = ($isGroupUnloaded ||
// [wpacu_pro]
$isMarkedForRegExUnload || $isMarkedForPostTypeViaTaxUnload || $isMarkedForTaxUnload ||
// [/wpacu_pro]
$data['row']['checked']);

if ($anyUnloadRuleSet) {
    $data['row']['at_least_one_rule_set'] = true;
}

$loadExceptionOptionsAreaCss = '';

if ($data['row']['global_unloaded']) {
	// Move it to the right side or extend it to avoid so much empty space and a higher DIV
	$loadExceptionOptionsAreaCss = 'display: contents;';
}
?>
<div class="wpacu_exception_options_area_load_exception <?php if (! $anyUnloadRuleSet) { echo 'wpacu_hide'; } ?>" style="<?php echo $loadExceptionOptionsAreaCss; ?>">
    <div data-<?php echo $assetTypeS; ?>-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
         class="wpacu_exception_options_area_wrap">
        <fieldset>
            <legend>Make an exception from any unload rule &amp; <strong>always load it</strong>:</legend>
            <ul class="wpacu_area_two wpacu_asset_options wpacu_exception_options_area">
                <li>
                    <?php // Follow the exception checkbox when the manager enables or disables this area. ?>
                    <span hidden="hidden"><input type="checkbox" checked="checked" <?php disabled( ! $anyUnloadRuleSet ); ?>
                           name="<?php echo esc_attr(WPACU_FORM_ASSETS_POST_KEY); ?>[<?php echo esc_attr($assetType); ?>][<?php echo esc_attr($data['row']['obj']->handle); ?>][load_exception_editable]"
                           value="1" /></span>
                    <label for="wpacu_load_it_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>">
                        <input data-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                               data-handle-for="<?php echo $assetTypeS; ?>"
                               id="wpacu_load_it_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                               class="wpacu_load_it_option_on_this_page wpacu_<?php echo $assetTypeS; ?> wpacu_load_exception"
                               type="checkbox"
                          <?php if ($data['row']['is_load_exception_per_page']) { ?> checked="checked" <?php } ?>
                               name="wpacu_<?php echo $assetType; ?>_load_it[]"
                               value="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>" />
                        <span><?php echo $data['page_load_text']; ?></span></label>
                </li>
				<?php
				if ($data['bulk_unloaded_type'] === 'post_type') {
                    // Only show it on edit post/page/custom post type
                    switch ($data['post_type']) {
                        case 'page':
                            $loadBulkText = __('On all WordPress pages', 'wp-asset-clean-up');
                            break;
                        case 'post':
                            $loadBulkText = __('On all blog posts', 'wp-asset-clean-up');
                            break;
                        case 'product':
                            $loadBulkText = __('On all product pages', 'wp-asset-clean-up');
                            break;
                        default:
                            $wpacuPostTypeObject = get_post_type_object($data['post_type']);
                            $wpacuPostTypeLabel  = $wpacuPostTypeObject && !empty($wpacuPostTypeObject->labels->name)
                                ? $wpacuPostTypeObject->labels->name
                                : $data['post_type'];

                            $loadBulkText = sprintf(
                                __('On all %1$s ("%2$s" post type)', 'wp-asset-clean-up'),
                                esc_html($wpacuPostTypeLabel),
                                esc_html($data['post_type'])
                            );
                    }
                    ?>
                        <li>
                            <label for="wpacu_load_it_option_post_type_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>">
                                <input data-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                                       data-handle-for="<?php echo $assetTypeS; ?>"
                                          id="wpacu_load_it_option_post_type_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                                          class="wpacu_load_it_option_post_type wpacu_<?php echo $assetTypeS; ?> wpacu_load_exception"
                                          type="checkbox"
                                    <?php if ($data['row']['is_load_exception_post_type']) { ?> checked="checked" <?php } ?>
                                          name="<?php echo WPACU_FORM_ASSETS_POST_KEY; ?>[<?php echo $assetType; ?>][<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>][load_it_post_type]"
                                          value="1"/>
                                <span><?php echo wp_kses($loadBulkText, array('strong' => array())); ?></span></label>
                        </li>
                    <?php
					if ( isset( $data['post_type'] ) && $data['post_type'] !== 'attachment' && ! empty( $data['post_type_has_tax_assoc'] ) ) {
						include __DIR__ . '/_asset-single-row-load-exceptions-post-type-taxonomy.php';
					}
				}

                if (in_array($data['bulk_unloaded_type'], array('taxonomy', 'author'))) {
                    do_action('wpacu_pro_bulk_load_output', $data, $data['row']['obj'], $assetTypeS);
                }

				$handleLoadRegex = (isset($data['handle_load_regex'][$assetType][$data['row']['obj']->handle]) && $data['handle_load_regex'][$assetType][$data['row']['obj']->handle])
					? $data['handle_load_regex'][$assetType][$data['row']['obj']->handle]
					: array();

				$handleLoadRegex['enable'] = isset($handleLoadRegex['enable']) && $handleLoadRegex['enable'];
				$handleLoadRegex['value']  = (isset($handleLoadRegex['value']) && $handleLoadRegex['value']) ? $handleLoadRegex['value'] : '';

				$isLoadRegExEnabledWithValue = $handleLoadRegex['enable'] && $handleLoadRegex['value'];
				?>
                <li>
                    <label for="wpacu_load_it_regex_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>">
                        <input data-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                               data-handle-for="<?php echo $assetTypeS; ?>"
                               id="wpacu_load_it_regex_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                               class="wpacu_load_it_option_regex wpacu_<?php echo $assetTypeS; ?> wpacu_load_exception"
                               type="checkbox"
                               name="wpacu_handle_load_regex[<?php echo $assetType; ?>][<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>][enable]"
							<?php if ($isLoadRegExEnabledWithValue) { ?> checked="checked" <?php } ?>
                               value="1" />&nbsp;<span>If the request URI matches any of these rules:</span></label> <a class="help_link" target="_blank" href="https://www.assetcleanup.com/docs/?p=21#wpacu-method-2"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <div class="wpacu_load_regex_input_wrap <?php if (! $isLoadRegExEnabledWithValue) { echo 'wpacu_hide'; } ?>">
                        <div class="wpacu_regex_rule_area">
                            <textarea <?php if (! $isLoadRegExEnabledWithValue) { echo 'disabled="disabled"'; } ?>
                                class="wpacu_regex_rule_textarea"
                                data-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                                data-handle-for="<?php echo $assetTypeS; ?>"
                                name="wpacu_handle_load_regex[<?php echo $assetType; ?>][<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>][value]"><?php echo esc_textarea($handleLoadRegex['value']); ?></textarea>
                        </div>
                    </div>
                </li>
				<?php
				$isLoadItLoggedIn = isset($data['handle_load_logged_in'][$assetType]) &&
				                    is_array($data['handle_load_logged_in'][$assetType]) &&
				                    in_array($data['row']['obj']->handle, $data['handle_load_logged_in'][$assetType]);
				?>
                <li id="wpacu_load_it_user_logged_in_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>">
                    <label><input data-handle="<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                                  data-handle-for="<?php echo $assetTypeS; ?>"
                                  id="wpacu_load_it_user_logged_in_option_<?php echo $assetTypeS; ?>_<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>"
                                  class="wpacu_load_it_option_user_logged_in wpacu_<?php echo $assetTypeS; ?> wpacu_load_exception"
                                  type="checkbox"
							<?php if ($isLoadItLoggedIn) { ?> checked="checked" <?php } ?>
                                  name="wpacu_load_it_logged_in[<?php echo $assetType; ?>][<?php echo htmlentities(esc_attr($data['row']['obj']->handle), ENT_QUOTES); ?>]"
                                  value="1"/>
                        <span><?php esc_html_e('If the user is logged-in', 'wp-asset-clean-up'); ?></span></label>
                </li>
            </ul>
            <div class="wpacu_clearfix"></div>
        </fieldset>
    </div>
</div>
