<?php
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Settings;
use WpAssetCleanUpPro\Admin\PluginsManagerFrontLayout;

if (! isset($data)) {
	exit;
}

$inputStyle = Settings::getInputStyle($data['plugin_settings']);
$inputStyleClasses = Settings::getInputStyleCssClasses($inputStyle);
$useEnhancedInputs = Settings::useEnhancedInputs($inputStyle);

?>
<!-- [wpacu_pro] -->
<input type="checkbox" data-wpacu-master-input hidden tabindex="-1" aria-hidden="true"
       data-wpacu-setting="plugins_manager_dash_disable"
       id="<?php echo esc_attr(WPACU_PLUGIN_ID . '_plugins_manager_checkbox'); ?>"
       <?php checked(wpacuPluginsManagerIsEnabled('dash')); ?> data-wpacu-type="dash"
       name="<?php echo esc_attr(WPACU_PLUGIN_ID . '_plugins_manager_dash_disable'); ?>" value="0" />
<?php
$wpacuMasterBox = array('input' => WPACU_PLUGIN_ID . '_plugins_manager_checkbox', 'feedback' => 'wpacu-plugins-manager-dash-master-description',
    'label' => __('Plugins rules (dashboard)', 'wp-asset-clean-up'), 'enabled' => wpacuPluginsManagerIsEnabled('dash'));
require dirname(__DIR__) . '/_common/manager-status-box.php';
?>
<p id="wpacu-plugins-manager-dash-master-description" class="wpacu-css-js-master-feedback"<?php if (wpacuPluginsManagerIsEnabled('dash')) { ?> hidden<?php } ?>><?php esc_html_e('Paused. All plugins load; your rules stay saved and can still be edited.', 'wp-asset-clean-up'); ?></p>
<div class="wpacu-plugins-manager-master-control <?php echo esc_attr($inputStyleClasses); ?>" data-wpacu-input-style="<?php echo esc_attr($inputStyle); ?>" style="margin-bottom: 26px;">
    <div id="wpacu-plugins-manager-left-sidebar-options"
        <?php if ( ! wpacuPluginsManagerIsEnabled('dash') ) { ?> class="wpacu_hide" <?php } ?>
         style="margin: 20px 0 0;">
        <label style="cursor: pointer;" for="<?php echo WPACU_PLUGIN_ID . '_plugins_manager_left_sidebar_restore'; ?>">
        <input type="checkbox"
               class="wpacu_checkbox"
               data-wpacu-setting="plugins_manage_dash_restore_left_sidebar"
               <?php
               if ($data['plugin_settings']['plugins_manage_dash_restore_left_sidebar']) {
                   echo ' checked="checked" ';
               }
               ?>
               id="<?php echo WPACU_PLUGIN_ID . '_plugins_manager_left_sidebar_restore'; ?>" /> Restore the left sidebar area as it was, if plugins are unloaded on admin pages</label> <span class="dashicons dashicons-info"></span>&nbsp;<a target="_blank" href="https://www.assetcleanup.com/docs/?p=1923">Read more</a>

        <div id="wpacu-left-sidebar-loading-options-area"
             style="<?php if ( ! $data['plugin_settings']['plugins_manage_dash_restore_left_sidebar'] ) { ?>display: none;<?php } ?>"
             class="wpacu_radio_inline_wrap_area">
            <div class="wpacu_radio_area">
                <input type="radio"
                       data-wpacu-setting="plugins_manage_dash_restore_left_sidebar_options/loading_type"
                       id="plugins_manage_dash_restore_left_sidebar_options_loading_type_no_overlay"
                       name="plugins_manager_left_sidebar_loading_type"
                    <?php
                    if ( $data['plugin_settings']['plugins_manage_dash_restore_left_sidebar_options']['loading_type'] === 'no_overlay' ) {
                        echo 'checked="checked"';
                    }
                    ?>
                       value="no_overlay" />
                <label for="plugins_manage_dash_restore_left_sidebar_options_loading_type_no_overlay" class="radio-label">No overlay</label>
            </div>

            <div class="wpacu_radio_area">
                <input type="radio"
                       data-wpacu-setting="plugins_manage_dash_restore_left_sidebar_options/loading_type"
                       id="plugins_manage_dash_restore_left_sidebar_options_loading_type_overlay"
                       name="plugins_manager_left_sidebar_loading_type"
                        <?php
                        if ( $data['plugin_settings']['plugins_manage_dash_restore_left_sidebar_options']['loading_type'] === 'overlay' ) {
                            echo 'checked="checked"';
                        }
                        ?>
                        value="overlay" />
                <label for="plugins_manage_dash_restore_left_sidebar_options_loading_type_overlay" class="radio-label">Show overlay</label>
            </div>

            <div class="wpacu_radio_area">
                <input type="radio"
                       data-wpacu-setting="plugins_manage_dash_restore_left_sidebar_options/loading_type"
                       id="plugins_manage_dash_restore_left_sidebar_options_loading_type_overlay_loader"
                       name="plugins_manager_left_sidebar_loading_type"
                       <?php
                       if ( $data['plugin_settings']['plugins_manage_dash_restore_left_sidebar_options']['loading_type'] === 'overlay_loader' ) {
                           echo ' checked="checked" ';
                       }
                       ?>
                        value="overlay_loader" />
                <label for="plugins_manage_dash_restore_left_sidebar_options_loading_type_overlay_loader" class="radio-label">Show overlay &amp; loading spinner</label>
            </div>
        </div>
    </div>
</div>
<!-- [/wpacu_pro] -->

<hr />

<fieldset class="wpacu-plugins-rules-frame<?php echo wpacuPluginsManagerIsEnabled('dash') ? '' : ' is-paused'; ?>">
    <legend class="wpacu-plugins-paused-legend"><span><?php esc_html_e('Paused', 'wp-asset-clean-up'); ?></span></legend>
<div data-wpacu-sub-page-area="<?php echo esc_attr($data['wpacu_sub_page']); ?>"
     data-wpacu-input-style="<?php echo esc_attr($inputStyle); ?>"
     class="wpacu-wrap wpacu-pm-layout wpacu-pm-layout--dash <?php echo esc_attr($inputStyleClasses); ?><?php if ( ! $data['plugins_manager_dash_enable'] ) { ?> wpacu-area-disabled<?php } ?>"
     id="wpacu-plugins-load-manager-wrap">
	<form method="post" action="" class="wpacu_settings_form">
		<div class="wpacu-pm-search-toolbar">
			<label class="wpacu-pm-search-control">
				<span class="dashicons dashicons-search" aria-hidden="true"></span>
				<span class="screen-reader-text"><?php esc_html_e('Search plugins by title or slug', 'wp-asset-clean-up-pro'); ?></span>
				<input type="search"
				       autocomplete="off"
				       data-wpacu-pm-search
				       placeholder="<?php echo esc_attr__('Search plugins by title or slug...', 'wp-asset-clean-up-pro'); ?>" />
			</label>
			<span class="wpacu-pm-search-hint"><?php esc_html_e('The matching text is underlined in plugin titles and paths.', 'wp-asset-clean-up-pro'); ?></span>
		</div>
		<?php
		$pluginsRows = array();

		foreach ($data['active_plugins'] as $pluginData) {
			$data['plugin_path'] = $pluginPath = $pluginData['path'];
			list($pluginDir) = explode('/', $pluginPath);

			// [wpacu_pro]
			$pluginStatus = isset($data['rules'][$pluginPath]['status']) ? $data['rules'][$pluginPath]['status'] : array(); // array() from v1.1.8.3

			if (! is_array($pluginStatus)) {
				$pluginStatus = array($pluginStatus); // from v1.1.8.3
			}

			$data['is_unload_site_wide'] = in_array('unload_site_wide', $pluginStatus);
			$data['is_unload_via_regex'] = in_array('unload_via_regex', $pluginStatus);

            // [Unload logged-in via role]
            $data['is_unload_logged_in_via_role'] = in_array( 'unload_logged_in_via_role', $pluginStatus );
            $data['unload_logged_in_via_role_chosen'] = ( ( isset( $data['rules'][ $pluginPath ]['unload_logged_in_via_role']['values'] ) && is_array( $data['rules'][ $pluginPath ]['unload_logged_in_via_role']['values'] ) )
                ? $data['rules'][ $pluginPath ]['unload_logged_in_via_role']['values']
                : array() );

            if (empty($data['unload_logged_in_via_role_chosen'])) {
                $data['is_unload_logged_in_via_role'] = false; // the option was somehow set, but no values were set
            }
            // [/Unload logged-in via role]

            $data['no_unload_rule_set'] = ! (
                $data['is_unload_site_wide'] ||
                $data['is_unload_via_regex'] ||
                $data['is_unload_logged_in_via_role']
            );

            // [Load exceptions]
            // Legacy
            $data['is_load_via_regex'] = isset($data['rules'][$pluginPath]['load_via_regex']['enable']) && $data['rules'][$pluginPath]['load_via_regex']['enable'];

            // No legacy? Check any new code! Upgraded since v1.2.7.3 (Pro)
            if ( ! $data['is_load_via_regex'] ) {
                $data['is_load_via_regex'] = in_array( 'load_via_regex', $pluginStatus );
            }

            $data['is_load_logged_in_via_role'] = in_array( 'load_logged_in_via_role', $pluginStatus );
            $data['load_logged_in_via_role_chosen'] = ( ( isset( $data['rules'][ $pluginPath ]['load_logged_in_via_role']['values'] ) && is_array( $data['rules'][ $pluginPath ]['load_logged_in_via_role']['values'] ) )
                ? $data['rules'][ $pluginPath ]['load_logged_in_via_role']['values']
                : array() );
            // [/Load exceptions]

            $wpacuUnloadRulesCount = (int)$data['is_unload_site_wide']
                + (int)$data['is_unload_via_regex']
                + (int)$data['is_unload_logged_in_via_role'];
            $wpacuLoadExceptionsCount = (int)$data['is_load_via_regex']
                + (int)$data['is_load_logged_in_via_role'];
            $wpacuIsAlwaysLoaded = $wpacuUnloadRulesCount === 0 && $wpacuLoadExceptionsCount === 0;

            // [/wpacu_pro]
			ob_start();

			$pluginAreaState = array_key_exists($pluginData['path'], $data['plugins_contracted_list']) ? 'contracted' : 'expanded';
			?>
			<tr data-wpacu-layout-plugin-row data-wpacu-plugin-path="<?php echo esc_attr($pluginData['path']); ?>">
				<td class="wpacu_plugin_icon" width="46">
					<?php if(isset($data['plugins_icons'][$pluginDir])) { ?>
						<img width="44" height="44" alt="" src="<?php echo esc_attr($data['plugins_icons'][$pluginDir]); ?>" />
					<?php } else { ?>
						<div><span class="dashicons dashicons-admin-plugins"></span></div>
					<?php } ?>
				</td>
				<td class="wpacu_plugin_details"
                    data-wpacu-plugin-path="<?php echo esc_attr($pluginData['path']); ?>"
                    data-wpacu-status-area="<?php echo $pluginAreaState; ?>"
                    id="wpacu-dash-manage-<?php echo esc_attr($pluginData['path']); ?>">
                    <div class="wpacu_plugin_details_top_area">
                        <div class="wpacu_plugin_expand_contract_area">
                            <button type="button" class="wpacu_wp_button wpacu_wp_button_secondary"><img class="wpacu_ajax_loader wpacu_hide" align="top" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" /> <span class="dashicons"></span></button>
                        </div>
                        <span class="wpacu_plugin_title"><span data-wpacu-plugin-search-highlight><?php echo esc_html($pluginData['title']); ?></span><?php if (!empty($pluginData['version'])) { ?> <span class="wpacu-pm-plugin-version">v<?php echo esc_html($pluginData['version']); ?></span><?php } ?></span>
                        <span class="wpacu-pm-plugin-statuses" data-wpacu-layout-plugin-statuses aria-live="polite">
                            <span data-wpacu-layout-always-loaded-status<?php echo $wpacuIsAlwaysLoaded ? '' : ' hidden'; ?>><?php
                                echo PluginsManagerFrontLayout::getAlwaysLoadedStatus();
                            ?></span>
                            <span class="wpacu-pm-status-badge wpacu-pm-status-badge--unload"
                                  data-wpacu-layout-header-count="unload"
                                  data-count="<?php echo (int)$wpacuUnloadRulesCount; ?>"
                                  data-wpacu-count-singular="<?php esc_attr_e('unload rule', 'wp-asset-clean-up-pro'); ?>"
                                  data-wpacu-count-plural="<?php esc_attr_e('unload rules', 'wp-asset-clean-up-pro'); ?>"
                                  <?php echo $wpacuIsAlwaysLoaded ? 'hidden' : ''; ?>><?php
                                printf(
                                    esc_html(
                                        _n(
                                            '%d unload rule',
                                            '%d unload rules',
                                            $wpacuUnloadRulesCount,
                                            'wp-asset-clean-up-pro'
                                        )
                                    ),
                                    (int)$wpacuUnloadRulesCount
                                );
                            ?></span>
                            <span class="wpacu-pm-status-badge wpacu-pm-status-badge--load"
                                  data-wpacu-layout-header-count="load"
                                  data-count="<?php echo (int)$wpacuLoadExceptionsCount; ?>"
                                  data-wpacu-count-singular="<?php esc_attr_e('exception', 'wp-asset-clean-up-pro'); ?>"
                                  data-wpacu-count-plural="<?php esc_attr_e('exceptions', 'wp-asset-clean-up-pro'); ?>"
                                  <?php echo (int)$wpacuLoadExceptionsCount === 0 ? 'hidden' : ''; ?>><?php
                                printf(
                                    esc_html(
                                        _n(
                                            '%d exception',
                                            '%d exceptions',
                                            $wpacuLoadExceptionsCount,
                                            'wp-asset-clean-up-pro'
                                        )
                                    ),
                                    (int)$wpacuLoadExceptionsCount
                                );
                            ?></span>
                        </span>
                        <span class="wpacu_plugin_path" data-wpacu-plugin-search-highlight>&nbsp;<?php echo esc_html($pluginData['path']); ?></span>
                    </div>
					<?php
					if ($pluginData['network_activated']) {
						echo '&nbsp;<span title="Network Activated" class="dashicons dashicons-admin-multisite wpacu-tooltip"></span>';
					}
					?>
                    <div class="wpacu_clearfix"></div>

                    <!-- [Start] Unload Rules -->
                    <?php
                    include __DIR__ . '/_dash-areas/_unloads.php';
                    ?>
                    <!-- [End] Unload Rules -->

                    <div class="wpacu_clearfix"></div>

                    <!-- [Start] Make exceptions: Load Rules -->
					<?php
					include __DIR__ . '/_dash-areas/_load-exceptions.php';
					?>
                    <!-- [End] Make exceptions: Load Rules -->

					<div class="wpacu_clearfix"></div>
				</td>
			</tr>
			<?php
			$trOutput = ob_get_clean();

			if (empty($pluginStatus)) {
				$pluginsRows['always_loaded'][] = $trOutput;
			} else {
				$pluginsRows['has_unload_rules'][] = $trOutput;
			}
		}

		if ( ! empty($pluginsRows['has_unload_rules']) ) {
			$totalWithUnloadRulesPlugins = count($pluginsRows['has_unload_rules']);
			?>
            <section class="wpacu-pm-plugin-group" data-wpacu-pm-search-group>
            <div class="wpacu_contract_expand_plugins_area">
                <div class="wpacu_col_left">
                    <h3><span style="color: #c00;" class="dashicons dashicons-admin-plugins"></span> <span class="wpacu-pm-plugin-group-count" style="color: #c00;"><?php echo (int)$totalWithUnloadRulesPlugins; ?></span> <span data-wpacu-pm-search-group-label data-singular="plugin with active unload rules" data-plural="plugins with active unload rules">plugin<?php echo ($totalWithUnloadRulesPlugins > 1) ? 's' : ''; ?> with active unload rules</span></h3>
                </div>
                <div class="wpacu_plugins_groups_change_state_area wpacu_col_right">
                    <span class="wpacu-pm-dash-group-action" data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already expanded.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button" title="<?php esc_attr_e('Expand all plugins in this area', 'wp-asset-clean-up-pro'); ?>" data-wpacu-for-area="plugins-with-unload-rules" data-wpacu-target-state="expanded" class="wpacu_plugins_contract_expand_all wpacu_plugins_expand_all wpacu_wp_button wpacu_wp_button_secondary"><img class="wpacu_hide wpacu_ajax_loader" align="top" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" /> <span class="dashicons dashicons-editor-expand" aria-hidden="true"></span><span><?php esc_html_e('Expand All', 'wp-asset-clean-up-pro'); ?></span></button>
                    </span>
                    <span class="wpacu-pm-dash-group-action" data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already contracted.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button" title="<?php esc_attr_e('Contract all plugins in this area', 'wp-asset-clean-up-pro'); ?>" data-wpacu-for-area="plugins-with-unload-rules" data-wpacu-target-state="contracted" class="wpacu_plugins_contract_expand_all wpacu_plugins_contract_all wpacu_wp_button wpacu_wp_button_secondary"><img class="wpacu_hide wpacu_ajax_loader" align="top" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" /> <span class="dashicons dashicons-editor-contract" aria-hidden="true"></span><span><?php esc_html_e('Contract All', 'wp-asset-clean-up-pro'); ?></span></button>
                    </span>
                </div>
                <div class="wpacu_clearfix"></div>
            </div>

            <table data-wpacu-area="plugins-with-unload-rules"
                   class="wp-list-table wpacu-list-table widefat plugins striped">
				<?php
				foreach ( $pluginsRows['has_unload_rules'] as $pluginRowOutput ) {
					echo MiscAdmin::stripIrrelevantHtmlTags($pluginRowOutput) . "\n";
				}
				?>
			</table>
            <div style="margin: 0 0 25px;"></div>
            <hr style="width: 98%;" />
            </section>
			<?php
		}

		if ( ! empty($pluginsRows['always_loaded'] ) )  {
			if (isset($pluginsRows['has_unload_rules']) && count($pluginsRows['has_unload_rules']) > 0) {
				?>
				<div style="margin-top: 35px;"></div>
				<?php
			}

			$totalAlwaysLoadedPlugins = count($pluginsRows['always_loaded']);
			?>
            <section class="wpacu-pm-plugin-group" data-wpacu-pm-search-group>
            <div class="wpacu_contract_expand_plugins_area">
                <div class="wpacu_col_left">
                    <h3><span style="color: green;" class="dashicons dashicons-admin-plugins"></span> <span class="wpacu-pm-plugin-group-count" style="color: green;"><?php echo (int)$totalAlwaysLoadedPlugins; ?></span> <span data-wpacu-pm-search-group-label data-singular="plugin with no active unload rules (loaded by default)" data-plural="plugins with no active unload rules (loaded by default)">plugin<?php echo ($totalAlwaysLoadedPlugins > 1) ? 's' : ''; ?> with no active unload rules (loaded by default)</span></h3>
                </div>
                <div class="wpacu_plugins_groups_change_state_area wpacu_col_right">
                    <span class="wpacu-pm-dash-group-action" data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already expanded.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button" title="<?php esc_attr_e('Expand all plugins in this area', 'wp-asset-clean-up-pro'); ?>" data-wpacu-for-area="plugins-loaded-by-default" data-wpacu-target-state="expanded" class="wpacu_plugins_contract_expand_all wpacu_plugins_expand_all wpacu_wp_button wpacu_wp_button_secondary"><img class="wpacu_ajax_loader wpacu_hide" align="top" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" /> <span class="dashicons dashicons-editor-expand" aria-hidden="true"></span><span><?php esc_html_e('Expand All', 'wp-asset-clean-up-pro'); ?></span></button>
                    </span>
                    <span class="wpacu-pm-dash-group-action" data-wpacu-disabled-title="<?php esc_attr_e('All plugins in this area are already contracted.', 'wp-asset-clean-up-pro'); ?>">
                        <button type="button" title="<?php esc_attr_e('Contract all plugins in this area', 'wp-asset-clean-up-pro'); ?>" data-wpacu-for-area="plugins-loaded-by-default" data-wpacu-target-state="contracted" class="wpacu_plugins_contract_expand_all wpacu_plugins_contract_all wpacu_wp_button wpacu_wp_button_secondary"><img class="wpacu_ajax_loader wpacu_hide" align="top" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" /> <span class="dashicons dashicons-editor-contract" aria-hidden="true"></span><span><?php esc_html_e('Contract All', 'wp-asset-clean-up-pro'); ?></span></button>
                    </span>
                </div>
                <div class="wpacu_clearfix"></div>
            </div>

            <table data-wpacu-area="plugins-loaded-by-default"
                   class="wp-list-table wpacu-list-table widefat plugins striped">
				<?php
				foreach ( $pluginsRows['always_loaded'] as $pluginRowOutput ) {
					echo MiscAdmin::stripIrrelevantHtmlTags($pluginRowOutput) . "\n";
				}
				?>
			</table>
            </section>
			<?php
		}
		?>
		<div class="wpacu-pm-search-empty" data-wpacu-pm-search-empty hidden>
			<span class="dashicons dashicons-search" aria-hidden="true"></span>
			<strong><?php esc_html_e('No matching plugins found', 'wp-asset-clean-up-pro'); ?></strong>
			<span><?php esc_html_e('Try another plugin title or slug.', 'wp-asset-clean-up-pro'); ?></span>
		</div>
		<div id="wpacu-update-button-area" class="no-left-margin wpacu-pm-dash-save-dock">
			<?php wp_nonce_field('wpacu_plugin_manager_update', 'wpacu_plugin_manager_nonce'); ?>
			<div class="wpacu-pm-dash-save-actions">
				<?php submit_button(__('Apply changes within /wp-admin/', 'wp-asset-clean-up-pro'), 'primary', 'submit', false); ?>
				<div id="wpacu-updating-settings" class="wpacu-pm-dash-save-spinner" aria-hidden="true"><img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" align="top" width="20" height="20" alt="" /></div>
			</div>
			<div class="wpacu-pm-dash-save-summary" aria-live="polite" aria-atomic="true"><span class="wpacu-pm-dash-unsaved-summary" data-wpacu-dash-unsaved-summary><span class="wpacu-pm-dash-unsaved-dot" aria-hidden="true"></span><span data-wpacu-dash-unsaved-text>(0) <?php esc_html_e('No unsaved changes', 'wp-asset-clean-up-pro'); ?></span></span></div>
			<div class="wpacu-pm-dash-save-copy"><strong><?php esc_html_e("Don't forget to save changes", 'wp-asset-clean-up-pro'); ?></strong><span><?php esc_html_e('Dashboard unload rules are applied only after saving.', 'wp-asset-clean-up-pro'); ?></span></div>
			<input type="hidden" name="wpacu_plugins_manager_submit" value="1" />
		</div>
		<script>
		(function () {
			'use strict';
			document.addEventListener('DOMContentLoaded', function () {
				var form = document.querySelector('#wpacu-plugins-load-manager-wrap form.wpacu_settings_form');
				var summary = form ? form.querySelector('[data-wpacu-dash-unsaved-summary]') : null;
				var output = summary ? summary.querySelector('[data-wpacu-dash-unsaved-text]') : null;
				if (! form || ! summary || ! output) { return; }
				var refreshSaveDockPosition = function () {};

				function getState() {
					var state = {};
					var dependentSelector = '.wpacu_plugin_unload_via_post_tax_term, .wpacu_plugin_load_via_post_tax_term, .wpacu_plugin_unload_via_tax_term, .wpacu_plugin_load_via_tax_term, .wpacu_plugin_unload_via_tax, .wpacu_plugin_load_via_tax, .wpacu_plugin_unload_via_archive, .wpacu_plugin_load_via_archive, .wpacu_plugin_unload_via_author_archive, .wpacu_plugin_load_via_author_archive, .wpacu_plugin_unload_via_post, .wpacu_plugin_load_via_post, .wpacu_plugin_unload_via_post_type, .wpacu_plugin_load_via_post_type, .wpacu_plugin_unload_logged_in_via_role, .wpacu_plugin_load_logged_in_via_role';
					Array.prototype.forEach.call(form.querySelectorAll('input[name], select[name], textarea[name]'), function (control) {
						if (control.type === 'submit' || control.name === 'wpacu_plugin_manager_nonce' || control.name === '_wp_http_referer') { return; }
						if (control.classList.contains('wpacu_regex_rule_textarea') || control.classList.contains('wpacu_plugin_unload_regex_option') || control.classList.contains('wpacu_plugin_load_exception_regex_option') || control.matches(dependentSelector)) { return; }
						if (/\[(?:(?:unload|load)_via_(?:(?:post_)?tax_term|post_type|post|tax|archive|author_archive)|(?:unload|load)_logged_in_via_role)\]\[values\]\[\]$/.test(control.name)) { return; }
						if (! state[control.name]) { state[control.name] = []; }
						if ((control.type === 'checkbox' || control.type === 'radio') && ! control.checked) { return; }
						state[control.name].push(control.value);
					});
					Object.keys(state).forEach(function (name) { state[name].sort(); });
					Array.prototype.forEach.call(form.querySelectorAll('textarea.wpacu_regex_rule_textarea[name]'), function (textarea) {
						var row = textarea.closest('[data-wpacu-layout-plugin-row]');
						var selector = textarea.classList.contains('wpacu_regex_unload_rule_textarea') ? '.wpacu_plugin_unload_regex_option' : '.wpacu_plugin_load_exception_regex_option';
						var checkbox = row ? row.querySelector(selector) : null;
						var value = String(textarea.value || '').trim();
						state['wpacu-logical-regex:' + textarea.name] = [checkbox && checkbox.checked && value !== '' ? '1' : '0', value];
					});
					Array.prototype.forEach.call(form.querySelectorAll(dependentSelector), function (checkbox) {
						var row = checkbox.closest('[data-wpacu-layout-plugin-row]');
						var ruleKey = String(checkbox.value || '');
						var values = [];
						if (row && ruleKey !== '') {
							Array.prototype.forEach.call(row.querySelectorAll('[name]'), function (control) {
								if (control.name.indexOf('[' + ruleKey + '][values]') === -1) { return; }
								if ((control.type || '').toLowerCase() === 'select-multiple') {
									Array.prototype.forEach.call(control.options, function (option) { if (option.selected) { values.push(String(option.value)); } });
								} else {
									values.push(String(control.value));
								}
							});
						}
						values = values.filter(function (value) { return value !== ''; }).sort();
						state['wpacu-logical-selection:' + checkbox.name + ':' + ruleKey] = [checkbox.checked && values.length > 0 ? '1' : '0'].concat(values);
					});
					return state;
				}

				function initFloatingSaveDock() {
					var dock = form.querySelector('.wpacu-pm-dash-save-dock');
					if (! dock) { return; }
					var placeholder = document.createElement('div');
					var frameRequested = false;
					placeholder.className = 'wpacu-pm-save-dock-placeholder';
					dock.parentNode.insertBefore(placeholder, dock);

					function refreshPosition() {
						frameRequested = false;
						if (window.innerWidth <= 782) {
							dock.classList.remove('is-floating');
							placeholder.style.height = '';
							return;
						}
						var dockHeight = dock.offsetHeight;
						var shouldFloat = summary.classList.contains('has-unsaved-changes') && placeholder.getBoundingClientRect().top > window.innerHeight - dockHeight - 10;
						if (shouldFloat) {
							var formRect = form.getBoundingClientRect();
							placeholder.style.height = dockHeight + 'px';
							dock.style.setProperty('--wpacu-save-dock-left', Math.max(formRect.left, 0) + 'px');
							dock.style.setProperty('--wpacu-save-dock-width', Math.min(formRect.width, window.innerWidth - Math.max(formRect.left, 0)) + 'px');
							dock.classList.add('is-floating');
						} else {
							dock.classList.remove('is-floating');
							placeholder.style.height = '';
						}
					}
					function scheduleRefresh() {
						if (frameRequested) { return; }
						frameRequested = true;
						window.requestAnimationFrame(refreshPosition);
					}
					window.addEventListener('scroll', scheduleRefresh, { passive: true });
					window.addEventListener('resize', scheduleRefresh);
					refreshPosition();
					return scheduleRefresh;
				}

				var initialState = getState();
				function refreshSummary() {
					var currentState = getState();
					var names = Object.keys(initialState).concat(Object.keys(currentState)).filter(function (name, index, allNames) { return allNames.indexOf(name) === index; });
					var count = names.reduce(function (total, name) { return total + (JSON.stringify(initialState[name] || []) === JSON.stringify(currentState[name] || []) ? 0 : 1); }, 0);
					output.textContent = count === 0 ? '(0) <?php echo esc_js(__('No unsaved changes', 'wp-asset-clean-up-pro')); ?>' : '(' + count + ') ' + (count === 1 ? '<?php echo esc_js(__('unsaved change', 'wp-asset-clean-up-pro')); ?>' : '<?php echo esc_js(__('unsaved changes', 'wp-asset-clean-up-pro')); ?>');
					summary.classList.toggle('has-unsaved-changes', count > 0);
					refreshSaveDockPosition();
				}
				form.addEventListener('input', refreshSummary);
				form.addEventListener('change', function () { window.setTimeout(refreshSummary, 0); });
				refreshSaveDockPosition = initFloatingSaveDock();
			}, { once: true });
		}());
		</script>
	</form>
</div>
</fieldset>
