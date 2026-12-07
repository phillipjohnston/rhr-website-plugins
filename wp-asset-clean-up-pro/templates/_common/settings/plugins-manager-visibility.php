<?php
if (!isset($data, $settingsName) || !current_user_can(\WpAssetCleanUp\Menu::$defaultAccessRole)) { return; }
$policy = \WpAssetCleanUpPro\SettingsPro::normalizeManagerVisibility(isset($data['plugins_manager_visibility']) ? $data['plugins_manager_visibility'] : null);
$selectedVisibility = $policy['scope'] === 'selected';
$policyName = $settingsName.'[plugins_manager_visibility]';
$eligibleRoles = \WpAssetCleanUp\Admin\SettingsAdminOnlyForAdmin::getAllRolesWithPluginAccess();
$eligibleUsers = \WpAssetCleanUp\Admin\SettingsAdminOnlyForAdmin::getAllUsersWithPluginAccess();
$enhanced = \WpAssetCleanUp\Settings::useEnhancedInputs($data);
?>
<section id="wpacu-pm-visibility" class="wpacu-cssjs-section" aria-labelledby="wpacuPmVisibilityTitle">
    <div class="wpacu-cssjs-section__heading">
        <span class="wpacu-cssjs-section__number" aria-hidden="true">2</span>
        <div><h3 id="wpacuPmVisibilityTitle"><?php esc_html_e('Plugins Manager visibility', 'wp-asset-clean-up-pro'); ?></h3>
        <p><?php esc_html_e('Choose who works with plugin rules. This preference is independent of CSS/JS Manager visibility.', 'wp-asset-clean-up-pro'); ?></p></div>
    </div>
    <article class="wpacu-cssjs-setting-card wpacu-cssjs-access-card">
        <div class="wpacu-cssjs-card-heading">
            <span class="wpacu-cssjs-card-heading__icon" aria-hidden="true"><span class="dashicons dashicons-visibility"></span></span>
            <div><span class="wpacu-cssjs-kicker"><?php esc_html_e('Optimization workflow', 'wp-asset-clean-up-pro'); ?></span>
                <h4><?php esc_html_e('Who should see and use the Plugins Manager?', 'wp-asset-clean-up-pro'); ?></h4>
                <p><?php esc_html_e('This preference applies to the manager in wp-admin, edit screens, and the front-end view.', 'wp-asset-clean-up-pro'); ?></p></div>
        </div>
        <fieldset class="wpacu-cssjs-choice-group wpacu-cssjs-choice-group--compact">
            <legend class="screen-reader-text"><?php esc_html_e('Plugins Manager visibility', 'wp-asset-clean-up-pro'); ?></legend>
            <label class="wpacu-cssjs-choice" for="wpacu-pm-visibility-all">
                <input id="wpacu-pm-visibility-all" type="radio" name="<?php echo esc_attr($policyName); ?>[scope]" value="all" <?php checked(!$selectedVisibility); ?> aria-controls="wpacu-pm-visibility-selected-options">
                <span class="wpacu-cssjs-choice__body"><span class="wpacu-cssjs-choice__top"><strong><?php esc_html_e('Everyone with Asset CleanUp access', 'wp-asset-clean-up-pro'); ?></strong><span class="wpacu-cssjs-choice__badge"><?php esc_html_e('Default', 'wp-asset-clean-up-pro'); ?></span></span><small><?php esc_html_e('Show the manager to everyone already allowed to use the plugin.', 'wp-asset-clean-up-pro'); ?></small></span>
            </label>
            <label class="wpacu-cssjs-choice" for="wpacu-pm-visibility-selected">
                <input id="wpacu-pm-visibility-selected" type="radio" name="<?php echo esc_attr($policyName); ?>[scope]" value="selected" <?php checked($selectedVisibility); ?> aria-controls="wpacu-pm-visibility-selected-options">
                <span class="wpacu-cssjs-choice__body"><span class="wpacu-cssjs-choice__top"><strong><?php esc_html_e('Only selected roles or specific users', 'wp-asset-clean-up-pro'); ?></strong></span><small><?php esc_html_e('Choose who sees the manager from those who already have plugin access.', 'wp-asset-clean-up-pro'); ?></small></span>
            </label>
        </fieldset>
        <div id="wpacu-pm-visibility-selected-options"<?php echo $selectedVisibility ? '' : ' class="wpacu_hide"'; ?>>
            <div class="wpacu-cssjs-access-fields">
                <?php foreach (array('roles'=>__('Selected roles', 'wp-asset-clean-up-pro'), 'users'=>__('Selected users', 'wp-asset-clean-up-pro')) as $group=>$label) { ?>
                <section class="wpacu-cssjs-visibility-panel">
                    <input type="hidden" name="<?php echo esc_attr($policyName.'['.$group.'_enabled]'); ?>" value="0">
                    <label class="wpacu-cssjs-visibility-checkbox" for="wpacu-pm-visibility-<?php echo esc_attr($group); ?>-enabled">
                        <input id="wpacu-pm-visibility-<?php echo esc_attr($group); ?>-enabled" type="checkbox" name="<?php echo esc_attr($policyName.'['.$group.'_enabled]'); ?>" value="1" <?php checked($policy[$group.'_enabled']); ?>>
                        <span><strong><?php echo esc_html($label); ?></strong><small><?php echo $group === 'roles' ? esc_html__('Include everyone with one of the roles selected below.', 'wp-asset-clean-up-pro') : esc_html__('Add individual accounts not already covered by a selected role.', 'wp-asset-clean-up-pro'); ?></small></span>
                    </label>
                    <div id="wpacu-pm-visibility-<?php echo esc_attr($group); ?>-options" class="wpacu-cssjs-visibility-options<?php echo $policy[$group.'_enabled'] ? '' : ' wpacu_hide'; ?>">
                        <label for="wpacu-pm-visibility-<?php echo esc_attr($group); ?>"><?php echo esc_html($label); ?></label>
                        <select id="wpacu-pm-visibility-<?php echo esc_attr($group); ?>" multiple name="<?php echo esc_attr($policyName.'['.$group.'][]'); ?>"<?php echo $enhanced ? ' class="wpacu_chosen_can_be_later_enabled"' : ''; ?> data-placeholder="<?php echo esc_attr($group === 'roles' ? __('Choose roles', 'wp-asset-clean-up-pro') : __('Choose users', 'wp-asset-clean-up-pro')); ?>">
                            <?php if ($group === 'roles') { foreach ($eligibleRoles as $slug=>$name) { ?>
                                <option value="<?php echo esc_attr($slug); ?>" <?php selected(in_array($slug, $policy['roles'], true)); ?>><?php echo esc_html($name); ?></option>
                            <?php } } else { foreach ($eligibleUsers as $user) { ?>
                                <option value="<?php echo esc_attr($user->ID); ?>" data-wpacu-user-roles="<?php echo esc_attr(implode(' ', (array)$user->roles)); ?>" <?php selected(in_array((int)$user->ID, $policy['users'], true)); ?>><?php echo esc_html($user->display_name.' ('.$user->user_email.')'.((int)$user->ID === get_current_user_id() ? ' — '.__('You', 'wp-asset-clean-up-pro') : '')); ?></option>
                            <?php } } ?>
                        </select>
                        <?php if ($group === 'roles') { ?>
                            <p class="wpacu-cssjs-field-help"><?php
                                printf(
                                    /* translators: %s: Link to Plugin Access settings. */
                                    esc_html__('Only roles with Asset CleanUp access are listed. To grant access to other roles, use %s.', 'wp-asset-clean-up-pro'),
                                    '<a data-wpacu-vertical-link-target="wpacu-setting-plugin-usage-settings" data-wpacu-sub-tab-target="wpacu-plugin-usage-settings-access" href="'.esc_url(admin_url('admin.php?page='.WPACU_PLUGIN_ID.'_settings&wpacu_selected_tab_area=wpacu-setting-plugin-usage-settings&wpacu_selected_sub_tab_area=wpacu-plugin-usage-settings-access')).'">'.esc_html__('Plugin Access', 'wp-asset-clean-up-pro').'</a>'
                                );
                            ?></p>
                        <?php } ?>
                    </div>
                </section>
                <?php } ?>
                <p class="wpacu-cssjs-field-help wpacu-cssjs-visibility-summary"><?php esc_html_e('Select roles, specific users, or both. Without a selection, the manager remains visible to everyone with Asset CleanUp access.', 'wp-asset-clean-up-pro'); ?></p>
            </div>
        </div>
        <aside class="wpacu-cssjs-callout wpacu-cssjs-callout--neutral">
            <span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
            <p><strong><?php esc_html_e('Workflow preference.', 'wp-asset-clean-up-pro'); ?></strong> <?php esc_html_e('Only administrators can change this preference, including administrators who hide the manager for themselves. Hiding the manager does not pause saved plugin rules.', 'wp-asset-clean-up-pro'); ?></p>
        </aside>
    </article>
</section>
<script>
jQuery(function ($) {
    var $root = $('#wpacu-pm-visibility'), $options = $('#wpacu-pm-visibility-selected-options');
    function updateVisibility() {
        var selected = $('#wpacu-pm-visibility-selected').prop('checked');
        $options.toggleClass('wpacu_hide', !selected).find('input,select').prop('disabled', !selected);
        if (!selected) { return; }
        ['roles', 'users'].forEach(function (group) {
            var enabled = $('#wpacu-pm-visibility-' + group + '-enabled').prop('checked');
            var $area = $('#wpacu-pm-visibility-' + group + '-options'), $select = $area.find('select');
            $area.toggleClass('wpacu_hide', !enabled);
            $select.prop('disabled', !enabled);
            if (enabled && $select.hasClass('wpacu_chosen_can_be_later_enabled') && !$select.data('chosen')) {
                window.wpacuInitChosen($select);
            }
            $select.trigger('chosen:updated');
        });
        var roles = $('#wpacu-pm-visibility-roles-enabled').prop('checked') ? ($('#wpacu-pm-visibility-roles').val() || []) : [];
        $('#wpacu-pm-visibility-users option').each(function () {
            var userRoles = String($(this).attr('data-wpacu-user-roles') || '').split(/\s+/);
            var covered = roles.some(function (role) { return userRoles.indexOf(role) !== -1; });
            $(this).prop('disabled', covered);
        });
        $('#wpacu-pm-visibility-users').trigger('chosen:updated');
    }
    $root.find('input,select').on('change.wpacuPluginVisibility', updateVisibility);
    $root.closest('form').on('submit.wpacuPluginVisibility', function () {
        var hasSelection = ['roles', 'users'].some(function (group) {
            return $('#wpacu-pm-visibility-' + group + '-enabled').is(':checked')
                && ($('#wpacu-pm-visibility-' + group).val() || []).length > 0;
        });
        if (!hasSelection) {
            $('#wpacu-pm-visibility-all').prop('checked', true);
            updateVisibility();
        }
    });
    updateVisibility();
});
</script>
