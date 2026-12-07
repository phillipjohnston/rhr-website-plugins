<?php
if (! isset($data, $pluginsManagerThirdTab)) { exit; }
$pluginsManagerRuleTabs = array('front-end-rules' => __('Front-end rules', 'wp-asset-clean-up'), 'dashboard-rules' => __('Dashboard rules', 'wp-asset-clean-up'));
$pluginsManagerSettingsUrl = admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_settings&wpacu_selected_tab_area=wpacu-setting-plugin-usage-settings&wpacu_selected_sub_tab_area=wpacu-plugin-usage-settings-plugins-manager');
?>
<nav class="wpacu-cssjs-settings-tabs" data-wpacu-third-tabs-parent="wpacu-plugin-usage-settings-plugins-manager" role="tablist" aria-label="<?php esc_attr_e('Plugins Manager rule environments', 'wp-asset-clean-up'); ?>">
    <?php foreach ($pluginsManagerRuleTabs as $key => $label) {
        $ruleTabNeedsSetup = $key === 'dashboard-rules' && !$isDashboardFilteringAvailable;
        $ruleTabPaused = !$ruleTabNeedsSetup && ($key === 'front-end-rules' ? $pluginsManagerFrontDisable : $pluginsManagerDashDisable);
        $ruleTabStatus = $ruleTabNeedsSetup ? __('Not enabled', 'wp-asset-clean-up') : ($ruleTabPaused ? __('Paused', 'wp-asset-clean-up') : '');
        ?>
        <a id="wpacu-pm-tab-<?php echo esc_attr($key); ?>" role="tab" class="<?php echo $ruleTabNeedsSetup ? 'is-unavailable' : ($ruleTabPaused ? 'is-paused' : ''); ?>"
           data-wpacu-setup-required="<?php echo $ruleTabNeedsSetup ? '1' : '0'; ?>"
           href="<?php echo esc_url($pluginsManagerSettingsUrl . '&wpacu_selected_sub_sub_tab_area=' . $key . '#wpacu-pm-rule-delivery'); ?>"
           data-wpacu-third-tab="<?php echo esc_attr($key); ?>"
           aria-controls="wpacu-pm-settings-<?php echo esc_attr($key); ?>"
           aria-selected="<?php echo $pluginsManagerThirdTab === $key ? 'true' : 'false'; ?>"
           tabindex="<?php echo $pluginsManagerThirdTab === $key ? '0' : '-1'; ?>"><span><?php echo esc_html($label); ?></span><span class="wpacu-pm-settings-tab-status <?php echo $ruleTabNeedsSetup ? 'is-unavailable' : ($ruleTabPaused ? 'is-paused' : ''); ?>" aria-live="polite" <?php if ($ruleTabStatus === '') { echo 'hidden'; } ?>><?php echo esc_html($ruleTabStatus); ?></span></a>
    <?php } ?>
</nav>
