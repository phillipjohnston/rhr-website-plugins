<?php
// Included by the compact-grid Plugins Manager row template.
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUpPro\Admin\PluginsManagerAdminPro;

if ( ! isset($data, $wpacuPluginView)) {
    exit;
}

$wpacuLoadCounts      = $wpacuPluginView['load_counts'];
$wpacuActiveLabel     = esc_html__('active', 'wp-asset-clean-up-pro');
$wpacuExceptionsOpen  = ! $data['no_unload_rule_set'] && $wpacuPluginView['load_exceptions_count'] > 0;
$wpacuAccordionId     = 'wpacu-pm-load-exceptions-' . MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']);
?>
<div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
     data-wpacu-layout-exceptions
     class="wpacu_plugin_load_exception_options_wrap wpacu-pm-load-exceptions<?php
     if ($data['no_unload_rule_set']) {
         echo ' wpacu_hide';
     }
     if ($wpacuExceptionsOpen) {
         echo ' is-open';
     }
     ?>">
    <button type="button"
            class="wpacu-pm-exceptions-toggle"
            data-wpacu-layout-exceptions-toggle
            aria-expanded="<?php echo $wpacuExceptionsOpen ? 'true' : 'false'; ?>"
            aria-controls="<?php echo esc_attr($wpacuAccordionId); ?>">
        <span class="wpacu-pm-exceptions-toggle-copy">
            <span class="wpacu-pm-exceptions-title-row">
                <span class="wpacu-pm-exceptions-title">
                    <?php esc_html_e('Load Exceptions', 'wp-asset-clean-up-pro'); ?>
                </span>
                <span class="wpacu-pm-count-badge wpacu-pm-count-badge--load"
                      data-wpacu-layout-total-count="load"
                      <?php if ((int)$wpacuPluginView['load_exceptions_count'] === 0) { echo 'hidden'; } ?>
                      data-wpacu-count-singular="<?php esc_attr_e('active exception', 'wp-asset-clean-up-pro'); ?>"
                      data-wpacu-count-plural="<?php esc_attr_e('active exceptions', 'wp-asset-clean-up-pro'); ?>">
                    <?php
                    printf(
                        esc_html(_n('%d active exception', '%d active exceptions', $wpacuPluginView['load_exceptions_count'], 'wp-asset-clean-up-pro')),
                        (int)$wpacuPluginView['load_exceptions_count']
                    );
                    ?>
                </span>
            </span>
            <span class="wpacu-pm-exceptions-description">
                <?php esc_html_e('Optional overrides. A matching exception always loads the plugin when an unload rule also matches.', 'wp-asset-clean-up-pro'); ?>
            </span>
        </span>
        <span class="dashicons dashicons-arrow-right-alt2 wpacu-pm-exceptions-chevron"
              aria-hidden="true"></span>
    </button>

    <div id="<?php echo esc_attr($wpacuAccordionId); ?>"
         class="wpacu-pm-exceptions-content"
         aria-hidden="<?php echo $wpacuExceptionsOpen ? 'false' : 'true'; ?>">
        <section class="wpacu-pm-rules-panel wpacu-pm-rules-panel--load"
                 aria-label="<?php esc_attr_e('Load exception rules', 'wp-asset-clean-up-pro'); ?>">
            <section class="wpacu-pm-site-scope wpacu-pm-site-scope--load"
                     data-wpacu-layout-rule-card="load"
                     data-wpacu-layout-group="site">
                <header class="wpacu-pm-rule-card-header">
                    <div class="wpacu-pm-rule-card-title">
                        <?php esc_html_e('Site scope', 'wp-asset-clean-up-pro'); ?>
                    </div>
                    <span class="wpacu-pm-card-count" data-wpacu-layout-card-count
                          data-wpacu-active-label="<?php esc_attr_e('active', 'wp-asset-clean-up-pro'); ?>"
                          data-wpacu-no-active-label="<?php esc_attr_e('No active rules', 'wp-asset-clean-up-pro'); ?>">
                        <?php echo $wpacuLoadCounts['site'] ? (int)$wpacuLoadCounts['site'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                    </span>
                </header>
                <div class="wpacu-pm-site-scope-body">
                    <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list wpacu-pm-rule-list--site">
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_home_page_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_load_homepage']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_load_home_page wpacu_plugin_load_rule_input"
						       id="wpacu_home_page_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_load_homepage']) { echo 'checked="checked"'; } ?>
							   value="load_home_page" />
						<span>On the homepage</span></label>
				</li>

                    </ul>
                    <p class="wpacu-pm-site-scope-note">
                        <?php esc_html_e('Use an exception only where a broader unload rule should not apply.', 'wp-asset-clean-up-pro'); ?>
                    </p>
                </div>
            </section>

            <div class="wpacu-pm-rule-grid">
                <section class="wpacu-pm-rule-card"
                         data-wpacu-layout-rule-card="load"
                         data-wpacu-layout-group="singular">
                    <header class="wpacu-pm-rule-card-header">
                        <div class="wpacu-pm-rule-card-title">
                            <?php esc_html_e('Posts, pages and individual content', 'wp-asset-clean-up-pro'); ?>
                            <span class="dashicons dashicons-info-outline wpacu_plugin_rule_group_help"
                                  tabindex="0"
                                  role="img"
                                  aria-label="<?php esc_attr_e('Individual URLs that display one post, page, product or another content item.', 'wp-asset-clean-up-pro'); ?>"
                                  data-wpacu-tooltip="<?php esc_attr_e('Individual URLs that display one post, page, product or another content item.', 'wp-asset-clean-up-pro'); ?>"></span>
                        </div>
                        <span class="wpacu-pm-card-count" data-wpacu-layout-card-count
                          data-wpacu-active-label="<?php esc_attr_e('active', 'wp-asset-clean-up-pro'); ?>"
                          data-wpacu-no-active-label="<?php esc_attr_e('No active rules', 'wp-asset-clean-up-pro'); ?>">
                            <?php echo $wpacuLoadCounts['singular'] ? (int)$wpacuLoadCounts['singular'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                        </span>
                    </header>
                    <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list">
                <!-- [Load exception on selected singular entries] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_load_via_post_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_load_via_post']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_load_via_post wpacu_plugin_load_rule_input"
                               id="wpacu_load_via_post_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_load_via_post']) { echo 'checked="checked"'; } ?>
                               value="load_via_post" />
                        <span><?php esc_html_e('On specific posts, pages, products, or other entries', 'wp-asset-clean-up-pro'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_load_via_post_select_wrap <?php if (! $data['is_load_via_post']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildSingularPostsListDd(
                            'load_via_post',
                            $data['load_via_post_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                    </div>
                </li>
                <!-- [/Load exception on selected singular entries] -->

				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_via_post_type_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_load_via_post_type']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_load_via_post_type wpacu_plugin_load_rule_input"
						       id="wpacu_via_post_type_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_load_via_post_type']) { echo 'checked="checked"'; } ?>
							   value="load_via_post_type" />
						<span>On all singular entries of these post types:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1613"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
					<div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
					     class="wpacu_plugin_load_via_post_type_select_wrap <?php if (! $data['is_load_via_post_type']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildPostTypesListDd(
							'load_via_post_type',
							$data['is_load_via_post_type'],
							$data['post_types_list'],
							$data['load_via_post_type_chosen'],
							$data['plugin_path']
						);
						?>
					</div>
				</li>

                <!-- [Load exception if the current post has selected taxonomy terms] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_load_via_post_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_load_via_post_tax_term']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_load_via_post_tax_term wpacu_plugin_load_rule_input"
                               id="wpacu_load_via_post_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_load_via_post_tax_term']) { echo 'checked="checked"'; } ?>
                               value="load_via_post_tax_term" />
                        <span><?php echo __('On singular entries assigned to any of these taxonomy terms', 'wp-asset-clean-up'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_load_via_post_tax_term_select_wrap <?php if (! $data['is_load_via_post_tax_term']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildTaxonomyTermsListDd(
                            'load_via_post_tax_term',
                            $data['load_via_post_tax_term_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                        <p><small>This exception applies to singular posts, pages and custom post type entries, not taxonomy archive pages.</small></p>
                    </div>
                </li>
                <!-- [/Load exception if the current post has selected taxonomy terms] -->
                <?php $wpacuTaxonomyRuleAction = 'load'; include dirname(dirname(__DIR__)).'/_shared/page-taxonomy-rule.php'; ?>


                    </ul>
                </section>

                <section class="wpacu-pm-rule-card"
                         data-wpacu-layout-rule-card="load"
                         data-wpacu-layout-group="archives">
                    <header class="wpacu-pm-rule-card-header">
                        <div class="wpacu-pm-rule-card-title">
                            <?php esc_html_e('Archives and listing pages', 'wp-asset-clean-up-pro'); ?>
                            <span class="dashicons dashicons-info-outline wpacu_plugin_rule_group_help"
                                  tabindex="0"
                                  role="img"
                                  aria-label="<?php esc_attr_e('URLs that display collections of content, such as category, tag, author or date archives.', 'wp-asset-clean-up-pro'); ?>"
                                  data-wpacu-tooltip="<?php esc_attr_e('URLs that display collections of content, such as category, tag, author or date archives.', 'wp-asset-clean-up-pro'); ?>"></span>
                        </div>
                        <span class="wpacu-pm-card-count" data-wpacu-layout-card-count
                          data-wpacu-active-label="<?php esc_attr_e('active', 'wp-asset-clean-up-pro'); ?>"
                          data-wpacu-no-active-label="<?php esc_attr_e('No active rules', 'wp-asset-clean-up-pro'); ?>">
                            <?php echo $wpacuLoadCounts['archives'] ? (int)$wpacuLoadCounts['archives'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                        </span>
                    </header>
                    <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list">
                <!-- [Load exception on selected taxonomy term pages] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_load_via_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_load_via_tax_term']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_load_via_tax_term wpacu_plugin_load_rule_input"
                               id="wpacu_load_via_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_load_via_tax_term']) { echo 'checked="checked"'; } ?>
                               value="load_via_tax_term" />
                        <span><?php echo __('On these specific taxonomy term archive pages', 'wp-asset-clean-up'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_load_via_tax_term_select_wrap <?php if (! $data['is_load_via_tax_term']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildTaxonomyTermsListDd(
                            'load_via_tax_term',
                            $data['load_via_tax_term_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                        <p><small>This exception applies to the selected taxonomy term archive pages, not to singular entries assigned to those terms.</small></p>
                    </div>
                </li>
                <!-- [/Load exception on selected taxonomy term pages] -->

				<!-- [Load exception based on taxonomy] -->
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_via_tax_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_load_via_tax']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_load_via_tax wpacu_plugin_load_rule_input"
						       id="wpacu_via_tax_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_load_via_tax']) { echo 'checked="checked"'; } ?>
							   value="load_via_tax" />
						<span>On all term archive pages from these taxonomies:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1579"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
					<div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
					     class="wpacu_plugin_load_via_tax_select_wrap <?php if (! $data['is_load_via_tax']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildTaxListDd(
							'load_via_tax',
							$data['is_load_via_tax'],
							$data['tax_group_list'],
							$data['load_via_tax_chosen'],
							$data['plugin_path']
						);
						?>
							<p><small>This exception applies to every term archive belonging to the selected taxonomies, not to singular entries assigned to their terms.</small></p>
					</div>
				</li>
				<!-- [/Load exception based on the taxonomy -->

                <!-- [Load exception on archive (post list) pages] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_via_archive_type_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_load_via_archive']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_load_via_archive wpacu_plugin_load_rule_input"
                               id="wpacu_via_archive_type_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_load_via_archive']) { echo 'checked="checked"'; } ?>
                               value="load_via_archive" />
                        <span>On these archive and listing page types:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1647"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_load_via_archive_select_wrap <?php if (! $data['is_load_via_archive']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildArchiveTypesListDd(
							'load_via_archive',
							$data['is_load_via_archive'],
							$data['archive_group_list'],
							$data['load_via_archive_chosen'],
							$data['plugin_path']
						);
						?>
                    </div>
                </li>
                <!-- [/Load exception on archive (post list) pages] -->

                <!-- [Load exception on individual author archive pages] -->
                <?php
                $allAuthorArchivePagesAlreadySelected = $data['is_load_via_archive']
                    && in_array('author', $data['load_via_archive_chosen'], true);
                ?>
                <li data-wpacu-specific-author-archive-rule="true"
                    data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                    data-wpacu-rule-mode="load"
                    aria-disabled="<?php echo $allAuthorArchivePagesAlreadySelected ? 'true' : 'false'; ?>"
                    class="wpacu_plugin_rule_item wpacu_plugin_specific_author_archive_rule <?php if ($allAuthorArchivePagesAlreadySelected) { echo 'wpacu-author-archive-rule-redundant'; } ?>">
                    <div class="wpacu-specific-author-archive-rule-controls">
                        <label for="wpacu_via_author_archive_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                            <?php if ($data['is_load_via_author_archive']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>>
                            <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                                   class="wpacu_plugin_load_via_author_archive wpacu_plugin_load_rule_input"
                                   id="wpacu_via_author_archive_load_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                                   type="checkbox"
                                   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                                <?php if ($data['is_load_via_author_archive']) { echo 'checked="checked"'; } ?>
                                   value="load_via_author_archive" />
                            <span>On the archive pages of these authors:</span>
                        </label>

                        <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                             class="wpacu_plugin_load_via_author_archive_select_wrap <?php if (! $data['is_load_via_author_archive']) { ?>wpacu_hide<?php } ?>">
                            <?php
                            PluginsManagerAdminPro::buildAuthorArchivesListDd(
                                'load_via_author_archive',
                                $data['load_via_author_archive_chosen'],
                                $data['plugin_path']
                            );
                            ?>
                        </div>
                    </div>

                    <p class="wpacu-author-archive-all-selected-notice <?php if (! $allAuthorArchivePagesAlreadySelected) { echo 'wpacu_hide'; } ?>">
                        <small>All author archive pages are already selected above.</small>
                    </p>
                </li>
                <!-- [/Load exception on individual author archive pages] -->

                    </ul>
                </section>

                <section class="wpacu-pm-rule-card"
                         data-wpacu-layout-rule-card="load"
                         data-wpacu-layout-group="conditions">
                    <header class="wpacu-pm-rule-card-header">
                        <div class="wpacu-pm-rule-card-title">
                            <?php esc_html_e('Request and user conditions', 'wp-asset-clean-up-pro'); ?>
                            <span class="dashicons dashicons-info-outline wpacu_plugin_rule_group_help"
                                  tabindex="0"
                                  role="img"
                                  aria-label="<?php esc_attr_e('Rules based on the requested URI or the current visitor’s login status and role.', 'wp-asset-clean-up-pro'); ?>"
                                  data-wpacu-tooltip="<?php esc_attr_e('Rules based on the requested URI or the current visitor’s login status and role.', 'wp-asset-clean-up-pro'); ?>"></span>
                        </div>
                        <span class="wpacu-pm-card-count" data-wpacu-layout-card-count
                          data-wpacu-active-label="<?php esc_attr_e('active', 'wp-asset-clean-up-pro'); ?>"
                          data-wpacu-no-active-label="<?php esc_attr_e('No active rules', 'wp-asset-clean-up-pro'); ?>">
                            <?php echo $wpacuLoadCounts['conditions'] ? (int)$wpacuLoadCounts['conditions'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                        </span>
                    </header>
                    <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list wpacu_exception_options_area">
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_load_it_regex_option_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_load_via_regex']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>
                           style="margin-right: 0;">
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       id="wpacu_load_it_regex_option_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       class="wpacu_plugin_load_exception_regex_option wpacu_plugin_load_rule_input"
						       type="checkbox"
							<?php if ($data['is_load_via_regex']) { echo 'checked="checked"'; } ?>
							   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							   value="load_via_regex" />&nbsp;<span>If the request URI matches any of these rules:</span>
					</label>&nbsp;<a style="color: #74777b;" class="help_link" target="_blank" href="https://www.assetcleanup.com/docs/?p=372#wpacu-unload-plugins-via-regex"><span class="dashicons dashicons-external"></span></a>&nbsp;
					<div class="wpacu_load_regex_input_wrap <?php if (! $data['is_load_via_regex']) { echo 'wpacu_hide'; } ?>"
					     data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>">
                                            <textarea class="wpacu_regex_rule_textarea wpacu_regex_load_rule_textarea"
                                                      data-wpacu-adapt-height="1"
                                                      name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][load_via_regex][value]"><?php if (isset($data['rules'][$data['plugin_path']]['load_via_regex']['value']) && $data['rules'][$data['plugin_path']]['load_via_regex']['value']) {
		                                            echo esc_attr($data['rules'][$data['plugin_path']]['load_via_regex']['value']); } ?></textarea>
						<p><small><span style="font-weight: 500;">Note:</span> Enter one rule per line. Plain URI strings and RegEx patterns are supported.</small></p>
					</div>
				</li>
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_load_it_logged_in_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                           <?php if ($data['is_load_if_logged_in']) { echo 'class="wpacu_plugin_load_rule_input_checked"'; } ?>
                           style="margin-right: 0;">
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       id="wpacu_load_it_logged_in_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       class="wpacu_plugin_load_exception_logged_in wpacu_plugin_load_rule_input"
						       type="checkbox"
							<?php if ($data['is_load_if_logged_in']) { echo 'checked="checked"'; } ?>
							   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							   value="load_logged_in" />&nbsp;<span>If the user is logged in</span>
					</label>
				</li>
				<?php
				?>
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_load_logged_in_via_role_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                           style="margin-right: 0;">
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               id="wpacu_load_logged_in_via_role_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               class="wpacu_plugin_load_logged_in_via_role wpacu_plugin_load_rule_input"
                               type="checkbox"
							<?php if ($data['is_load_logged_in_via_role']) { echo 'checked="checked"'; } ?>
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                               value="load_logged_in_via_role" />&nbsp;<span>If the logged-in user has any of these roles:</span>
                    </label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1688"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_load_logged_in_via_role_select_wrap <?php if (! $data['is_load_logged_in_via_role']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildUserRolesDd(
							'load_logged_in_via_role',
							$data['is_load_logged_in_via_role'],
							$data['all_users_roles'],
							$data['load_logged_in_via_role_chosen'],
							$data['plugin_path']
						);
						?>
                    </div>
                </li>
                    </ul>
                </section>
            </div>
        </section>
    </div>
</div>
