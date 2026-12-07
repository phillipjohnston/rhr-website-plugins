<?php if (!isset($data, $settingsName)) { exit; } ?>
<div id="wpacu-plugins-manager-preferences" class="wpacu-cssjs-page">
    <section class="wpacu-cssjs-panel" aria-labelledby="wpacuPmSetupTitle">
        <header class="wpacu-cssjs-header">
            <div class="wpacu-cssjs-header__copy">
                <div class="wpacu-cssjs-eyebrow"><?php esc_html_e('Plugins Manager setup', 'wp-asset-clean-up-pro'); ?></div>
                <h2 id="wpacuPmSetupTitle"><?php esc_html_e('Choose where and how you manage plugins', 'wp-asset-clean-up-pro'); ?></h2>
                <p><?php esc_html_e('Configure the management locations, who can use Plugins Manager, how plugin lists open, and where saved unload rules take effect. These preferences do not delete existing rules.', 'wp-asset-clean-up-pro'); ?></p>
            </div>
            <div class="wpacu-cssjs-header__actions">
                <span class="wpacu-cssjs-header__badge"><?php esc_html_e('Manager preferences', 'wp-asset-clean-up-pro'); ?></span>
                <?php if (\WpAssetCleanUp\Admin\PluginsManagerAdmin::currentUserCanViewManager()) { ?>
                <a class="wpacu-cssjs-header__action wpacu-new-style-external-link" href="<?php echo esc_url(admin_url('admin.php?page='.WPACU_PLUGIN_ID.'_plugins_manager')); ?>" target="_blank" rel="noopener noreferrer">
                    <span class="wpacu-new-style-external-link__text"><?php esc_html_e('Open Plugins Manager', 'wp-asset-clean-up-pro'); ?></span>
                    <span class="dashicons dashicons-external" aria-hidden="true"></span>
                </a>
                <?php } ?>
            </div>
        </header>
        <div class="wpacu-cssjs-body">
            <nav class="wpacu-cssjs-quick-nav" aria-label="<?php esc_attr_e('Plugins Manager settings sections', 'wp-asset-clean-up-pro'); ?>">
                <a href="#wpacu-pm-management-locations"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php esc_html_e('Workspaces', 'wp-asset-clean-up-pro'); ?></a>
                <?php if (current_user_can(\WpAssetCleanUp\Menu::$defaultAccessRole)) { ?>
                <a href="#wpacu-pm-visibility"><span class="dashicons dashicons-visibility" aria-hidden="true"></span><?php esc_html_e('Visibility', 'wp-asset-clean-up-pro'); ?></a>
                <?php } ?>
                <a href="#wpacu-pm-list-appearance"><span class="dashicons dashicons-screenoptions" aria-hidden="true"></span><?php esc_html_e('List appearance', 'wp-asset-clean-up-pro'); ?></a>
                <span class="wpacu-cssjs-quick-nav__divider" aria-hidden="true"></span>
                <?php $wpacuPmPausedCount = (int)$pluginsManagerFrontDisable + (int)($isDashboardFilteringAvailable && $pluginsManagerDashDisable); ?>
                <a id="wpacu-pm-rule-status-link" href="#wpacu-pm-rule-delivery"<?php if ($wpacuPmPausedCount) { ?> class="is-paused"<?php } ?>>
                    <span class="dashicons <?php echo $wpacuPmPausedCount ? 'dashicons-controls-pause' : 'dashicons-controls-play'; ?>" aria-hidden="true"></span><?php esc_html_e('Apply plugin rules', 'wp-asset-clean-up-pro'); ?>
                    <span class="wpacu-pm-rule-status-count<?php if (!$wpacuPmPausedCount) { ?> is-active<?php } ?>" data-active-label="<?php esc_attr_e('ON', 'wp-asset-clean-up-pro'); ?>" data-paused-label="<?php esc_attr_e('%d paused', 'wp-asset-clean-up-pro'); ?>" aria-live="polite"><?php echo $wpacuPmPausedCount ? esc_html(sprintf(__('%d paused', 'wp-asset-clean-up-pro'), $wpacuPmPausedCount)) : esc_html__('ON', 'wp-asset-clean-up-pro'); ?></span>
                </a>
            </nav>
            <div class="wpacu-cssjs-manager-wrap">
                <section class="wpacu-cssjs-scope-heading wpacu-cssjs-scope-heading--manager" aria-labelledby="wpacuPmPreferencesTitle">
                    <span class="wpacu-cssjs-scope-heading__icon" aria-hidden="true"><span class="dashicons dashicons-admin-settings"></span></span>
                    <div>
                        <span class="wpacu-cssjs-scope-heading__eyebrow"><?php esc_html_e('Manage plugins', 'wp-asset-clean-up-pro'); ?></span>
                        <h3 id="wpacuPmPreferencesTitle"><?php esc_html_e('Plugins management preferences', 'wp-asset-clean-up-pro'); ?></h3>
                        <p><?php esc_html_e('Configure where Plugins Manager appears, who can use it, and how plugin lists open while editing content.', 'wp-asset-clean-up-pro'); ?></p>
                    </div>
                </section>
    <section id="wpacu-pm-management-locations" class="wpacu-cssjs-section" aria-labelledby="wpacuPmLocationsTitle">
        <div class="wpacu-cssjs-section__heading">
            <span class="wpacu-cssjs-section__number" aria-hidden="true">1</span>
            <div><h3 id="wpacuPmLocationsTitle"><?php esc_html_e('Management locations', 'wp-asset-clean-up-pro'); ?></h3>
                <p><?php esc_html_e('The dedicated Dashboard manager is always available to users allowed by Plugins Manager visibility. View and manage the same plugin rules in additional locations below.', 'wp-asset-clean-up-pro'); ?></p></div>
        </div>
        <article class="wpacu-cssjs-workspace" aria-labelledby="wpacuPmDashboardTitle">
            <div class="wpacu-cssjs-master-row">
                <div class="wpacu-cssjs-master-row__copy" style="grid-column: 1 / -1; padding: 4px 0; border: 0;">
                    <span class="wpacu-cssjs-kicker"><?php esc_html_e('Dedicated workspace', 'wp-asset-clean-up-pro'); ?></span>
                    <h4 id="wpacuPmDashboardTitle"><?php esc_html_e('Dashboard Plugins Manager', 'wp-asset-clean-up-pro'); ?></h4>
                    <p><?php esc_html_e('Manage plugin rules from the dedicated Plugins Manager page in wp-admin, independently of the additional locations below.', 'wp-asset-clean-up-pro'); ?></p>
                </div>
            </div>
        </article>
        <?php include __DIR__.'/plugins-manager-editor.php'; ?>
        <article class="wpacu-cssjs-workspace" aria-labelledby="wpacuPmFrontendManagementTitle">
            <div class="wpacu-cssjs-master-row">
                <div class="wpacu-cssjs-master-row__control">
                    <input type="hidden" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_frontend_show]" value="0">
                    <label class="wpacu_switch" for="wpacu_plugins_manager_frontend_show">
                        <input id="wpacu_plugins_manager_frontend_show" type="checkbox" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_frontend_show]" value="1" <?php checked(!empty($data['plugins_manager_frontend_show'])); ?>>
                        <span class="wpacu_slider wpacu_round" aria-hidden="true"></span>
                    </label>
                    <label class="wpacu-cssjs-control-label" for="wpacu_plugins_manager_frontend_show">
                        <strong><?php esc_html_e('Open the manager automatically on the front-end', 'wp-asset-clean-up-pro'); ?></strong>
                        <span><?php esc_html_e('You can also open it from Optimize page in the admin bar.', 'wp-asset-clean-up-pro'); ?></span>
                    </label>
                </div>
                <div class="wpacu-cssjs-master-row__copy">
                    <span class="wpacu-cssjs-kicker"><?php esc_html_e('Additional location', 'wp-asset-clean-up-pro'); ?></span>
                    <h4 id="wpacuPmFrontendManagementTitle"><?php esc_html_e('Front-end Plugins Manager', 'wp-asset-clean-up-pro'); ?></h4>
                    <p><?php esc_html_e('Show Plugins Manager at the bottom of public pages for users allowed by Plugins Manager visibility. Switch between the managers available to your account using the tabs.', 'wp-asset-clean-up-pro'); ?></p>
                    <p><?php esc_html_e('The front-end manager respects the hidden-URI preferences configured for the CSS/JS front-end workspace.', 'wp-asset-clean-up-pro'); ?></p>
                </div>
            </div>
        </article>
    </section>
    <?php include __DIR__.'/plugins-manager-visibility.php'; ?>
    <section id="wpacu-pm-list-appearance" class="wpacu-cssjs-section" aria-labelledby="wpacuPmAppearanceTitle">
        <div class="wpacu-cssjs-section__heading">
            <span class="wpacu-cssjs-section__number" aria-hidden="true"><?php echo current_user_can(\WpAssetCleanUp\Menu::$defaultAccessRole) ? '3' : '2'; ?></span>
            <div><h3 id="wpacuPmAppearanceTitle"><?php esc_html_e('List appearance', 'wp-asset-clean-up-pro'); ?></h3><p><?php esc_html_e('Choose how plugins are grouped without changing any rules.', 'wp-asset-clean-up-pro'); ?></p></div>
        </div>
        <article class="wpacu-cssjs-setting-card wpacu-cssjs-layout-card">
            <div class="wpacu-cssjs-setting-row wpacu-cssjs-setting-row--layout">
                <div class="wpacu-cssjs-setting-row__copy">
                    <span class="wpacu-cssjs-card-heading__icon" aria-hidden="true"><span class="dashicons dashicons-screenoptions"></span></span>
                    <div><h4><?php esc_html_e('Group plugins', 'wp-asset-clean-up-pro'); ?></h4><p><?php esc_html_e('Applies to both “By plugin” and “By page”, including the editor and the front-end manager. Changes made in either plugin list also update this preference.', 'wp-asset-clean-up-pro'); ?></p></div>
                </div>
                <div class="wpacu-cssjs-field">
                    <label for="wpacu_plugins_manager_page_list_layout"><?php esc_html_e('Grouping strategy', 'wp-asset-clean-up-pro'); ?></label>
                    <?php $wpacuPageListLayout = isset($data['plugins_manager_page_list_layout']) && $data['plugins_manager_page_list_layout'] === 'by-unload-rules' ? 'by-unload-rules' : 'all'; ?>
                    <select id="wpacu_plugins_manager_page_list_layout" name="<?php echo esc_attr($settingsName); ?>[plugins_manager_page_list_layout]">
                        <option value="all" <?php selected($wpacuPageListLayout, 'all'); ?>><?php esc_html_e('All plugins in one list', 'wp-asset-clean-up-pro'); ?></option>
                        <option value="by-unload-rules" <?php selected($wpacuPageListLayout, 'by-unload-rules'); ?>><?php esc_html_e('Grouped by having at least one unload rule & no unload rules', 'wp-asset-clean-up-pro'); ?></option>
                    </select>
                </div>
            </div>
        </article>
    </section>
            </div>
        </div>
    </section>
</div>
