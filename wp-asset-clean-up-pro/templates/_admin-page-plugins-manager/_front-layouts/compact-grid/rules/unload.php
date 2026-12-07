<?php
// Included by the compact-grid Plugins Manager row template.
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUpPro\Admin\PluginsManagerAdminPro;

if ( ! isset($data, $wpacuPluginView)) {
    exit;
}

$wpacuUnloadCounts = $wpacuPluginView['unload_counts'];
$wpacuActiveLabel  = esc_html__('active', 'wp-asset-clean-up-pro');
?>
<div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
     class="wpacu_plugin_unload_rules_options_wrap wpacu-pm-unload-rules">
    <section class="wpacu-pm-rules-panel wpacu-pm-rules-panel--unload"
             aria-labelledby="wpacu-pm-unload-title-<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>">
        <header class="wpacu-pm-panel-header">
            <div class="wpacu-pm-panel-heading">
                <h4 id="wpacu-pm-unload-title-<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>">
                    <strong><?php esc_html_e('Unload this plugin', 'wp-asset-clean-up-pro'); ?></strong>
                    <?php esc_html_e('in the front-end', 'wp-asset-clean-up-pro'); ?>
                </h4>
                <p><?php esc_html_e('Choose the front-end requests where WordPress should skip loading this plugin.', 'wp-asset-clean-up-pro'); ?></p>
            </div>
            <span class="wpacu-pm-count-badge wpacu-pm-count-badge--unload"
                  data-wpacu-layout-total-count="unload"
                  <?php if ((int)$wpacuPluginView['unload_rules_count'] === 0) { echo 'hidden'; } ?>
                  data-wpacu-count-singular="<?php esc_attr_e('active rule', 'wp-asset-clean-up-pro'); ?>"
                  data-wpacu-count-plural="<?php esc_attr_e('active rules', 'wp-asset-clean-up-pro'); ?>">
                <?php
                printf(
                    esc_html(_n('%d active rule', '%d active rules', $wpacuPluginView['unload_rules_count'], 'wp-asset-clean-up-pro')),
                    (int)$wpacuPluginView['unload_rules_count']
                );
                ?>
            </span>
        </header>

        <section class="wpacu-pm-site-scope"
                 data-wpacu-layout-rule-card="unload"
                 data-wpacu-layout-group="site">
            <header class="wpacu-pm-rule-card-header">
                <div class="wpacu-pm-rule-card-title">
                    <?php esc_html_e('Site scope', 'wp-asset-clean-up-pro'); ?>
                    <span class="dashicons dashicons-info-outline wpacu_plugin_rule_group_help"
                          tabindex="0"
                          role="img"
                          aria-label="<?php esc_attr_e('Broad rules that target the entire site or only the homepage.', 'wp-asset-clean-up-pro'); ?>"
                          data-wpacu-tooltip="<?php esc_attr_e('Broad rules that target the entire site or only the homepage.', 'wp-asset-clean-up-pro'); ?>"></span>
                </div>
                <span class="wpacu-pm-card-count" data-wpacu-layout-card-count
                      data-wpacu-active-label="<?php esc_attr_e('active', 'wp-asset-clean-up-pro'); ?>"
                      data-wpacu-no-active-label="<?php esc_attr_e('No active rules', 'wp-asset-clean-up-pro'); ?>">
                    <?php echo $wpacuUnloadCounts['site'] ? (int)$wpacuUnloadCounts['site'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                </span>
            </header>

            <div class="wpacu-pm-site-scope-body">
                <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list wpacu-pm-rule-list--site">
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_global_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_site_wide']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_site_wide wpacu_plugin_unload_rule_input"
						       id="wpacu_global_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_unload_site_wide']) { echo 'checked="checked"'; } ?>
							   value="unload_site_wide" />
						<span>On all pages</span></label>
				</li>
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_home_page_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_homepage']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_home_page wpacu_plugin_unload_rule_input"
						       id="wpacu_home_page_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_unload_homepage']) { echo 'checked="checked"'; } ?>
							   value="unload_home_page" />
						<span>On the homepage</span></label>
				</li>
                </ul>
                <p class="wpacu-pm-site-scope-note">
                    <strong><?php esc_html_e('Exclusive rule:', 'wp-asset-clean-up-pro'); ?></strong>
                    <?php esc_html_e('“On all pages” supersedes and clears narrower unload rules for this plugin.', 'wp-asset-clean-up-pro'); ?>
                </p>
            </div>
        </section>

        <div class="wpacu-pm-rule-grid">
            <section class="wpacu-pm-rule-card"
                     data-wpacu-layout-rule-card="unload"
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
                        <?php echo $wpacuUnloadCounts['singular'] ? (int)$wpacuUnloadCounts['singular'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                    </span>
                </header>
                <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list">
                <!-- [Unload on selected singular entries] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_unload_via_post_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_unload_via_post']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_unload_via_post wpacu_plugin_unload_rule_input"
                               id="wpacu_unload_via_post_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_unload_via_post']) { echo 'checked="checked"'; } ?>
                               value="unload_via_post" />
                        <span><?php esc_html_e('On specific posts, pages, products, or other entries', 'wp-asset-clean-up-pro'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_unload_via_post_select_wrap <?php if (! $data['is_unload_via_post']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildSingularPostsListDd(
                            'unload_via_post',
                            $data['unload_via_post_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                    </div>
                </li>
                <!-- [/Unload on selected singular entries] -->

				<!-- [Unload based on the post type] -->
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_via_post_type_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_via_post_type']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_via_post_type wpacu_plugin_unload_rule_input"
						       id="wpacu_via_post_type_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_unload_via_post_type']) { echo 'checked="checked"'; } ?>
							   value="unload_via_post_type" />
						<span>On all singular entries of these post types:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1613"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
					<!-- [wpacu_pro] -->
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
					     class="wpacu_plugin_unload_via_post_type_select_wrap <?php if (! $data['is_unload_via_post_type']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildPostTypesListDd(
							'unload_via_post_type',
							$data['is_unload_via_post_type'],
							$data['post_types_list'],
							( ( isset( $data['rules'][ $data['plugin_path'] ]['unload_via_post_type']['values'] ) && is_array( $data['rules'][ $data['plugin_path'] ]['unload_via_post_type']['values'] ) )
								? $data['rules'][ $data['plugin_path'] ]['unload_via_post_type']['values']
								: array() ),
							$data['plugin_path']
						);
						?>
					</div>
                    <!-- [/wpacu_pro] -->
				</li>
				<!-- [/Unload based on the post type] -->

                <!-- [Unload via taxonomy terms assigned to the singular post] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_unload_via_post_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_unload_via_post_tax_term']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_unload_via_post_tax_term wpacu_plugin_unload_rule_input"
                               id="wpacu_unload_via_post_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_unload_via_post_tax_term']) { echo 'checked="checked"'; } ?>
                               value="unload_via_post_tax_term" />
                        <span><?php echo __('On singular entries assigned to any of these taxonomy terms', 'wp-asset-clean-up'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_unload_via_post_tax_term_select_wrap <?php if (! $data['is_unload_via_post_tax_term']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildTaxonomyTermsListDd(
                            'unload_via_post_tax_term',
                            $data['unload_via_post_tax_term_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                        <p><small>This rule applies to singular posts, pages and custom post type entries, not taxonomy archive pages.</small></p>
                    </div>
                </li>
                <!-- [/Unload via taxonomy terms assigned to the singular post] -->
                <?php $wpacuTaxonomyRuleAction = 'unload'; include dirname(dirname(__DIR__)).'/_shared/page-taxonomy-rule.php'; ?>


                </ul>
            </section>

            <section class="wpacu-pm-rule-card"
                     data-wpacu-layout-rule-card="unload"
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
                        <?php echo $wpacuUnloadCounts['archives'] ? (int)$wpacuUnloadCounts['archives'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                    </span>
                </header>
                <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list">
                <!-- [Unload on selected taxonomy term pages] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_unload_via_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                        <?php if ($data['is_unload_via_tax_term']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_unload_via_tax_term wpacu_plugin_unload_rule_input"
                               id="wpacu_unload_via_tax_term_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                            <?php if ($data['is_unload_via_tax_term']) { echo 'checked="checked"'; } ?>
                               value="unload_via_tax_term" />
                        <span><?php echo __('On these specific taxonomy term archive pages', 'wp-asset-clean-up'); ?>:</span>
                    </label>
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_unload_via_tax_term_select_wrap <?php if (! $data['is_unload_via_tax_term']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildTaxonomyTermsListDd(
                            'unload_via_tax_term',
                            $data['unload_via_tax_term_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                        <p><small>This rule applies to the selected taxonomy term archive pages, not to singular entries assigned to those terms.</small></p>
                    </div>
                </li>
                <!-- [/Unload on selected taxonomy term pages] -->

				<!-- [Unload on taxonomy pages] -->
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_via_taxonomy_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_via_tax']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_via_tax wpacu_plugin_unload_rule_input"
						       id="wpacu_via_taxonomy_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       type="checkbox"
						       name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_unload_via_tax']) { echo 'checked="checked"'; } ?>
							   value="unload_via_tax" />
						<span>On all term archive pages from these taxonomies:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1579"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>

                    <!-- [wpacu_pro] -->
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
					     class="wpacu_plugin_unload_via_tax_select_wrap <?php if (! $data['is_unload_via_tax']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildTaxListDd(
							'unload_via_tax',
							$data['is_unload_via_tax'],
							$data['tax_group_list'],
							$data['unload_via_tax_chosen'],
							$data['plugin_path']
						);
						?>
							<p><small>This rule applies to every term archive belonging to the selected taxonomies, not to singular entries assigned to their terms.</small></p>
					</div>
                    <!-- [/wpacu_pro] -->
				</li>
                <!-- [/Unload on taxonomy pages] -->

                <!-- [Unload on archive (post list) pages] -->
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_via_archive_type_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_via_archive']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               class="wpacu_plugin_unload_via_archive wpacu_plugin_unload_rule_input"
                               id="wpacu_via_archive_type_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               type="checkbox"
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							<?php if ($data['is_unload_via_archive']) { echo 'checked="checked"'; } ?>
                               value="unload_via_archive" />
                        <span>On these archive and listing page types:</span></label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1647"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <!-- [wpacu_pro] -->
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_unload_via_archive_select_wrap <?php if (! $data['is_unload_via_archive']) { ?>wpacu_hide<?php } ?>">
						<?php
						PluginsManagerAdminPro::buildArchiveTypesListDd(
							'unload_via_archive',
							$data['is_unload_via_archive'],
							$data['archive_group_list'],
							$data['unload_via_archive_chosen'],
							$data['plugin_path']
						);
						?>
                    </div>
                    <!-- [/wpacu_pro] -->
                </li>
                <!-- [/Unload on archive (post list) pages] -->

                <!-- [Unload on individual author archive pages] -->
                <?php
                $allAuthorArchivePagesAlreadySelected = $data['is_unload_via_archive']
                    && in_array('author', $data['unload_via_archive_chosen'], true);
                ?>
                <li data-wpacu-specific-author-archive-rule="true"
                    data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                    data-wpacu-rule-mode="unload"
                    aria-disabled="<?php echo $allAuthorArchivePagesAlreadySelected ? 'true' : 'false'; ?>"
                    class="wpacu_plugin_rule_item wpacu_plugin_specific_author_archive_rule <?php if ($allAuthorArchivePagesAlreadySelected) { echo 'wpacu-author-archive-rule-redundant'; } ?>">
                    <div class="wpacu-specific-author-archive-rule-controls">
                        <label for="wpacu_via_author_archive_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                            <?php if ($data['is_unload_via_author_archive']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>>
                            <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                                   class="wpacu_plugin_unload_via_author_archive wpacu_plugin_unload_rule_input"
                                   id="wpacu_via_author_archive_unload_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                                   type="checkbox"
                                   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                                <?php if ($data['is_unload_via_author_archive']) { echo 'checked="checked"'; } ?>
                                   value="unload_via_author_archive" />
                            <span>On the archive pages of these authors:</span>
                        </label>

                        <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                             class="wpacu_plugin_unload_via_author_archive_select_wrap <?php if (! $data['is_unload_via_author_archive']) { ?>wpacu_hide<?php } ?>">
                            <?php
                            PluginsManagerAdminPro::buildAuthorArchivesListDd(
                                'unload_via_author_archive',
                                $data['unload_via_author_archive_chosen'],
                                $data['plugin_path']
                            );
                            ?>
                        </div>
                    </div>

                    <p class="wpacu-author-archive-all-selected-notice <?php if (! $allAuthorArchivePagesAlreadySelected) { echo 'wpacu_hide'; } ?>">
                        <small>All author archive pages are already selected above.</small>
                    </p>
                </li>
                <!-- [/Unload on individual author archive pages] -->

                </ul>
            </section>

            <section class="wpacu-pm-rule-card"
                     data-wpacu-layout-rule-card="unload"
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
                        <?php echo $wpacuUnloadCounts['conditions'] ? (int)$wpacuUnloadCounts['conditions'] . ' ' . $wpacuActiveLabel : esc_html__('No active rules', 'wp-asset-clean-up-pro'); ?>
                    </span>
                </header>
                <ul class="wpacu_plugin_rules wpacu_plugin_rules_grouped wpacu-pm-rule-list">
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_unload_it_regex_option_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_via_regex']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>
						   style="margin-right: 0;">
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       id="wpacu_unload_it_regex_option_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_regex_option wpacu_plugin_unload_rule_input"
						       type="checkbox"
							<?php if ($data['is_unload_via_regex']) { echo 'checked="checked"'; } ?>
							   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							   value="unload_via_regex">&nbsp;<span>If the request URI matches any of these rules:</span></label>
					<a class="help_link unload_it_regex"
					   target="_blank"
					   href="https://www.assetcleanup.com/docs/?p=372#wpacu-unload-plugins-via-regex"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <!-- [wpacu_pro] -->
					<div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
					     class="wpacu_plugin_unload_regex_input_wrap <?php if (! $data['is_unload_via_regex']) { ?>wpacu_hide<?php } ?>">
                                            <textarea class="wpacu_regex_rule_textarea wpacu_regex_unload_rule_textarea"
                                                      data-wpacu-adapt-height="1"
                                                      name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][unload_via_regex][value]"><?php if (isset($data['rules'][$data['plugin_path']]['unload_via_regex']['value']) && $data['rules'][$data['plugin_path']]['unload_via_regex']['value']) {
		                                            echo esc_textarea($data['rules'][$data['plugin_path']]['unload_via_regex']['value']); } ?></textarea>
						<p><small><span style="font-weight: 500;">Note:</span> Enter one rule per line. Plain URI strings and RegEx patterns are supported.</small></p>
					</div>
                    <!-- [/wpacu_pro] -->
				</li>
				<li class="wpacu_plugin_rule_item">
					<label for="wpacu_unload_it_logged_in_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						<?php if ($data['is_unload_if_logged_in']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>
                           style="margin-right: 0;">
						<input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
						       id="wpacu_unload_it_logged_in_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
						       class="wpacu_plugin_unload_logged_in wpacu_plugin_unload_rule_input"
						       type="checkbox"
							<?php if ($data['is_unload_if_logged_in']) { echo 'checked="checked"'; } ?>
							   name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
							   value="unload_logged_in" />&nbsp;<span>If the user is logged in</span>
					</label>
				</li>
                <?php
                ?>
                <li class="wpacu_plugin_rule_item">
                    <label for="wpacu_unload_logged_in_via_role_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
	                        <?php if ($data['is_unload_logged_in_via_role']) { echo 'class="wpacu_plugin_unload_rule_input_checked"'; } ?>
                           style="margin-right: 0;">
                        <input data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                               id="wpacu_unload_logged_in_via_role_plugin_<?php echo MiscAdmin::sanitizeValueForHtmlAttr($data['plugin_path']); ?>"
                               class="wpacu_plugin_unload_logged_in_via_role wpacu_plugin_unload_rule_input"
                               type="checkbox"
							<?php if ($data['is_unload_logged_in_via_role']) { echo 'checked="checked"'; } ?>
                               name="wpacu_plugins[<?php echo esc_attr($data['plugin_path']); ?>][status][]"
                               value="unload_logged_in_via_role" />&nbsp;<span>If the logged-in user has any of these roles:</span>
                    </label>
                    <a class="help_link"
                       target="_blank"
                       href="https://www.assetcleanup.com/docs/?p=1688"><span style="color: #74777b;" class="dashicons dashicons-external"></span></a>
                    <!-- [wpacu_pro] -->
                    <div data-wpacu-plugin-path="<?php echo esc_attr($data['plugin_path']); ?>"
                         class="wpacu_plugin_unload_logged_in_via_role_select_wrap <?php if (! $data['is_unload_logged_in_via_role']) { ?>wpacu_hide<?php } ?>">
                        <?php
                        PluginsManagerAdminPro::buildUserRolesDd(
                            'unload_logged_in_via_role',
                            $data['is_unload_logged_in_via_role'],
                            $data['all_users_roles'],
                            $data['unload_logged_in_via_role_chosen'],
                            $data['plugin_path']
                        );
                        ?>
                    </div>
                    <!-- [/wpacu_pro] -->
                </li>
                </ul>
            </section>
        </div>
    </section>
</div>
