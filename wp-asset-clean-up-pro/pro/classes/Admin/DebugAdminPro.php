<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;

/**
 *
 */
class DebugAdminPro
{
	/**
	 *
	 */
	public function __construct()
	{
		add_action('admin_init', array($this, 'showDebugOptionsDashPrepare'), PHP_INT_MAX);
		add_action('wp_loaded',  array($this, 'showDebugOptionsDashOutput'),  PHP_INT_MAX);
	}

	/**
	 *
	 */
	public function showDebugOptionsDashPrepare()
	{
		if ( ! Menu::userCanAccessPlugin() ) {
			return;
		}

		ob_start();
		?>
		<style <?php echo Misc::getStyleTypeAttribute(); ?>>
			<?php echo file_get_contents(WPACU_PLUGIN_DIR.'/assets/wpacu-debug.css'); ?>
		</style>
		<script <?php echo Misc::getScriptTypeAttribute(); ?>>
			<?php echo file_get_contents(WPACU_PLUGIN_DIR.'/assets/wpacu-debug.js'); ?>
		</script>
		<?php
        $wpacuFilteredPlugins = array(); // default
		$wpacuUnloadedPluginsStatus = false;

		if (isset($GLOBALS['wpacu_filtered_plugins']) && $wpacuFilteredPlugins = $GLOBALS['wpacu_filtered_plugins']) {
			$wpacuUnloadedPluginsStatus = true; // there are rules applied
		}
		?>
		<div id="wpacu-debug-admin-area">
			<h4><?php echo WPACU_PLUGIN_TITLE; ?>: Debug Notice</h4>
			<?php
			if ($wpacuUnloadedPluginsStatus) {
				sort($wpacuFilteredPlugins);

				// Get all plugins and their basic information
				$allPlugins = $allRemainingPlugins = get_plugins();
				$pluginsIcons = MiscAdmin::getAllActivePluginsIcons();

				?>
				<p style="margin: 20px 0 10px;">The following plugins are <strong style="color: darkred;">unloaded on this page</strong> using the rules that took effect from <em>"Plugins Manager" -&gt; "IN THE DASHBOARD /wp-admin/"</em> (within <?php echo WPACU_PLUGIN_TITLE; ?>'s menu):</p>
				<div id="wpacu-debug-plugins-list">
					<?php
					foreach ($wpacuFilteredPlugins as $pluginPath) {
						unset($allRemainingPlugins[$pluginPath]);

						$pluginTitle = '';
						if (isset($allPlugins[$pluginPath]['Name']) && $allPlugins[$pluginPath]['Name']) {
							$pluginTitle = $allPlugins[$pluginPath]['Name'];
						}

						list($pluginDir) = explode('/', $pluginPath);
						?>
						<div style="margin: 0 0 8px;">
							<div class="wpacu_plugin_icon" style="float: left;">
								<?php if (isset($pluginsIcons[$pluginDir])) { ?>
									<img width="20" height="20" alt="" src="<?php echo esc_attr($pluginsIcons[$pluginDir]); ?>" />
								<?php } else { ?>
									<div><span class="dashicons dashicons-admin-plugins"></span></div>
								<?php } ?>
							</div>

							<div style="float: left; margin-left: 8px;">
								<div><span><strong><?php echo esc_html($pluginTitle); ?></strong></span> * <em><?php echo esc_html($pluginPath); ?></em></div>
							</div>
							<div style="clear: both;"></div>
						</div>
						<?php
					}
					?>
				</div>
				<?php

				if ( ! empty($allRemainingPlugins) ) {
					?>
					<hr />
					<p style="margin: 20px 0 10px;">The following plugins remain <strong style="color: green;">loaded on this page</strong>:</p>
					<div id="wpacu-debug-plugins-list">
						<?php
						foreach (array_keys($allRemainingPlugins) as $pluginPath) {
							$pluginTitle = '';
							if (isset($allPlugins[$pluginPath]['Name']) && $allPlugins[$pluginPath]['Name']) {
								$pluginTitle = $allPlugins[$pluginPath]['Name'];
							}

							list($pluginDir) = explode('/', $pluginPath);
							?>
							<div style="margin: 0 0 8px;">
								<div class="wpacu_plugin_icon" style="float: left;">
									<?php if (isset($pluginsIcons[$pluginDir])) { ?>
										<img width="20" height="20" alt="" src="<?php echo esc_attr($pluginsIcons[$pluginDir]); ?>" />
									<?php } else { ?>
										<div><span class="dashicons dashicons-admin-plugins"></span></div>
									<?php } ?>
								</div>

								<div style="float: left; margin-left: 8px;">
									<div><span><strong><?php echo esc_html($pluginTitle); ?></strong></span> * <em><?php echo esc_html($pluginPath); ?></em></div>
								</div>
								<div style="clear: both;"></div>
							</div>
							<?php
						}
						?>
					</div>
					<?php
				}
			} else {
                if ((int)Main::instance()->settings['plugins_manager_dash_disable'] === 1) {
                ?>
                    <p style="margin: 10px 0 0;"><strong>Note:</strong> No plugin unload rules that might be set are taking effect because they are set to be ignored (turned "OFF" in <em><a target="_blank" href="<?php echo admin_url('admin.php?page='.WPACU_PLUGIN_ID.'_plugins_manager&wpacu_sub_page=manage_plugins_dash') ?>">"Plugins Manager" -&gt; "IN THE DASHBOARD /wp-admin/"</a></em>), perhaps for debugging purposes.</p>
                <?php
                } else {
				?>
				    <p>There are no rules (from any that might be set) that are taking effect for unloading any plugins on this page from <em>"Plugins Manager" -&gt; "IN THE DASHBOARD /wp-admin/"</em> (within <?php echo WPACU_PLUGIN_TITLE; ?>'s menu).</p>
				<?php
                }
			}
			?>
		</div>
		<?php
		$GLOBALS['wpacu_debug_output'] = ob_get_clean();
	}

	/**
	 *
	 */
	public function showDebugOptionsDashOutput()
	{
		ob_start(function($htmlSource) {
			if (empty($GLOBALS['wpacu_debug_output'])) {
				return $htmlSource;
			}

			return preg_replace(
				'#</body>(\s+|\n+)</html>#si',
				$GLOBALS['wpacu_debug_output'].'</body>'."\n".'</html>',
				$htmlSource);
		});
	}

	/**
	 * @return void
	 */
    public static function showDebugPluginsListToUnload()
    {
        $pluginsManagerRulePlugins = isset($GLOBALS['wpacu_debug_preview_payload']['plugins_manager_plugins'])
            && is_array($GLOBALS['wpacu_debug_preview_payload']['plugins_manager_plugins'])
            ? $GLOBALS['wpacu_debug_preview_payload']['plugins_manager_plugins']
            : (isset($GLOBALS['wpacu_filtered_plugins']) && is_array($GLOBALS['wpacu_filtered_plugins'])
                ? $GLOBALS['wpacu_filtered_plugins']
                : array());
        ?>
        <section class="wpacu-debug-plugin-section">
            <header class="wpacu-debug-plugin-section-header">
                <span class="wpacu-debug-plugin-section-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 24 24" focusable="false">
                        <path d="M9 3v6m6-6v6M6 9h12v3a6 6 0 0 1-4 5.66V21h-4v-3.34A6 6 0 0 1 6 12V9Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                </span>
                <span class="wpacu-debug-plugin-section-copy">
                    <strong><?php esc_html_e('Temporary plugin unloading', 'wp-asset-clean-up-pro'); ?></strong>
                    <small><?php esc_html_e('By default, plugins already unloaded by Plugins Manager are selected here, unless you submitted a different temporary selection.', 'wp-asset-clean-up-pro'); ?></small>
                </span>
            </header>

	    <?php if ( ! empty($pluginsManagerRulePlugins) ) { ?>
        <p><small>If you want ALL plugins to load back, just deselect everything from the list below and submit the form.</small></p>
    <?php } ?>

        <table>
		    <?php
		    $activePlugins = PluginsManagerAdmin::getActivePlugins();
            $previewSelectedPlugins = isset($GLOBALS['wpacu_debug_preview_payload']['plugins'])
                && is_array($GLOBALS['wpacu_debug_preview_payload']['plugins'])
                ? array_values(array_unique(array_filter($GLOBALS['wpacu_debug_preview_payload']['plugins'], 'is_string')))
                : array();
            $filteredPlugins = isset($GLOBALS['wpacu_filtered_plugins']) && is_array($GLOBALS['wpacu_filtered_plugins'])
                ? array_values(array_unique(array_filter($GLOBALS['wpacu_filtered_plugins'], 'is_string')))
                : array();
            $markedPlugins = array_values(array_unique(array_merge($filteredPlugins, $previewSelectedPlugins)));

            // The validated preview filter removes temporarily unloaded plugins
            // from active_plugins for the whole request. Add those known plugin
            // paths back to the selector so they remain visible and highlighted.
            if ( ! empty($previewSelectedPlugins)) {
                if ( ! function_exists('get_plugins')) {
                    require_once ABSPATH . 'wp-admin/includes/plugin.php';
                }

                $knownPlugins = get_plugins();
                $listedPluginPaths = array();
                foreach ($activePlugins as $activePluginData) {
                    if (isset($activePluginData['path']) && is_string($activePluginData['path'])) {
                        $listedPluginPaths[$activePluginData['path']] = true;
                    }
                }

                foreach ($previewSelectedPlugins as $previewPluginPath) {
                    $previewPluginPath = plugin_basename($previewPluginPath);
                    if ($previewPluginPath === ''
                        || isset($listedPluginPaths[$previewPluginPath])
                        || ! isset($knownPlugins[$previewPluginPath])) {
                        continue;
                    }

                    $activePlugins[] = array(
                        'title'             => ! empty($knownPlugins[$previewPluginPath]['Name'])
                            ? $knownPlugins[$previewPluginPath]['Name']
                            : $previewPluginPath,
                        'path'              => $previewPluginPath,
                        'network_activated' => false
                    );
                    $listedPluginPaths[$previewPluginPath] = true;
                }
            }
		    uasort($activePlugins, function($a, $b) {
			    return strcmp($a['title'], $b['title']);
		    });

		    $pluginsIcons = MiscAdmin::getAllActivePluginsIcons();
		    foreach ($activePlugins as $pluginData) {
			    $pluginTitle = $pluginData['title'];
			    $pluginPath = $pluginData['path'];
			    list($pluginDir) = explode('/', $pluginPath);
			    ?>
                <tr class="wpacu_plugin_row_debug_unload <?php if (in_array($pluginPath, $markedPlugins, true)) { echo 'wpacu_plugin_row_debug_unload_marked'; } ?>">
                    <td style="padding: 0; width: 46px; text-align: center;">
                        <label style="cursor: pointer; margin: -12px 0 0 12px;" class="wpacu_plugin_unload_debug_container" for="wpacu_filter_plugin_<?php echo esc_attr($pluginPath); ?>">
                            <input type="checkbox"
                                   class="wpacu_plugin_unload_debug_checkbox"
                                   style="cursor: pointer; width: 20px; height: 20px;"
                                   id="wpacu_filter_plugin_<?php echo esc_attr($pluginPath); ?>"
                                   name="wpacu_filter_plugins[]"
                                   value="<?php echo esc_attr($pluginPath); ?>"
							    <?php if (in_array($pluginPath, $markedPlugins, true)) { echo 'checked="checked"'; } ?> />
                            <span class="wpacu_plugin_unload_debug_checkbox_checkmark"></span>
                        </label>
                    </td>
                    <td style="padding: 5px; text-align: center; cursor: pointer;">
                        <label style="cursor: pointer;" for="wpacu_filter_plugin_<?php echo esc_attr($pluginPath); ?>">
						    <?php if(isset($pluginsIcons[$pluginDir])) { ?>
                                <img width="40" height="40" alt="" src="<?php echo esc_attr($pluginsIcons[$pluginDir]); ?>" />
						    <?php } else { ?>
								<div class="wpacu-debug-plugin-placeholder" aria-hidden="true">
                                    <svg width="40" height="40" viewBox="0 0 40 40" focusable="false" role="img">
                                        <rect x="1" y="1" width="38" height="38" rx="8" fill="#f1f4f5" stroke="#d8e1e5" stroke-width="2" />
                                        <path d="M16 10v6m8-6v6M13 16h14v4a7 7 0 0 1-5 6.71V31h-4v-4.29A7 7 0 0 1 13 20v-4Z" fill="none" stroke="#60727b" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                </div>
						    <?php } ?>
                        </label>
                    </td>
                    <td style="padding: 10px;">
                        <label class="wpacu-debug-plugin-info-label" for="wpacu_filter_plugin_<?php echo esc_attr($pluginPath); ?>">
                            <span class="wpacu_plugin_title" style="font-weight: 500;"><?php echo esc_html($pluginTitle); ?></span>
                            <?php if (in_array($pluginPath, $pluginsManagerRulePlugins, true)) { ?>
                                <span class="wpacu-debug-plugin-rule-badge" title="<?php esc_attr_e('Already unloaded by a saved Plugins Manager rule', 'wp-asset-clean-up-pro'); ?>"><?php esc_html_e('Plugins Manager rule', 'wp-asset-clean-up-pro'); ?></span>
                            <?php } ?>
                            <span class="wpacu_plugin_path" style="font-style: italic;"><small><?php echo esc_attr($pluginPath); ?></small></span>
                        </label>
                    </td>
                </tr>
			    <?php
		    }
		    ?>
        </table>
        </section>
        <?php
    }
}
