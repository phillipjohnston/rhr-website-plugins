<?php
/*
 * No direct access to this file
 */

use WpAssetCleanUp\AssetsManager;

// [wpacu_pro]
use WpAssetCleanUp\Misc;
// [/wpacu_pro]

if (! isset($data)) {
	exit;
}

include_once __DIR__ . '/_top-area.php';

do_action('wpacu_admin_notices');

if ( ! AssetsManager::instance()->currentUserCanViewAssetsList() ) {
	?>
    <div class="wpacu-error" style="padding: 10px;">
		<?php echo sprintf(esc_html__('Only the administrators listed here can manage plugins: %s"Settings" &#10141; "Plugin Usage Preferences" &#10141; "Allow managing assets to:"%s. If you believe you should have access to managing plugins, you can add yourself to that list.', 'wp-asset-clean-up'), '<a target="_blank" href="'.esc_url(admin_url('admin.php?page=wpassetcleanup_settings&wpacu_selected_tab_area=wpacu-setting-plugin-usage-settings')).'">', '</a>'); ?></div>
	<?php
	return;
}

// [wpacu_pro]
if ( $data['mu_file_missing']
    ) {
    ?>
    <div class="wpacu-plugins-manager-width" style="border-radius: 5px; line-height: 20px; background: white; padding: 10px 10px 12px 12px; margin-bottom: 16px; border-left: 4px solid #CC0000; border-top: 1px solid #e7e7e7; border-right: 1px solid #e7e7e7; border-bottom: 1px solid #e7e7e7;">
        The MU plugin file filtering the plugins' rules wasn't copied successfully to <code><?php echo esc_html($data['mu_file_rel_path']); ?></code>. Please make sure the MU plugin directory is writeable or copy the file manually from <code>/<?php echo Misc::getPluginsDir(); ?>/wp-asset-clean-up-pro/pro/mu-plugins/to-copy/wpacu-plugins-filter.php</code> to <code><?php echo esc_html($data['mu_file_rel_path']); ?></code>.
    </div>
    <?php
    return;
}
// [/wpacu_pro]
?>

<script>
    var wpacuSpinnerAreaWrap = document.querySelector('.wpacu-spinner-area-not-ready');

    var wpacuSpinnerAreaStopCentering = wpacuCenterSpinnerInView(wpacuSpinnerAreaWrap, {
        edgePadding: 8
    });

    document.addEventListener('DOMContentLoaded', function () {
        if (wpacuSpinnerAreaWrap) {
            wpacuSpinnerAreaWrap.classList.remove(
                'wpacu-spinner-area-not-ready',
                'wpacu-spinner-position-visible-center'
            );
        }
    });
</script>

<div class="wpacu-sub-page-tabs-wrap wpacu-css-js-tabs-toolbar wpacu-plugins-tabs-toolbar" data-wpacu-master-toolbar> <!-- Sub-tabs wrap -->
    <!-- Sub-nav menu -->
    <label id="wpacu-sub-page-nav-plugins-manager-front"
           class="wpacu-sub-page-nav-label
<?php /* [wpacu_pro] */ if ( ! $data['plugins_manager_front_enable'] ) { ?> wpacu-disabled <?php } /* [/wpacu_pro] */ ?>
<?php if ( $data['wpacu_sub_page'] === 'manage_plugins_front' ) { ?>wpacu-selected<?php } ?>
">
        <a href="<?php echo esc_url(admin_url('admin.php?page=wpassetcleanup_plugins_manager&wpacu_sub_page=manage_plugins_front')); ?>"><span class="dashicons dashicons-admin-home"></span> IN FRONTEND VIEW (your visitors)</a>
    </label>
    <label id="wpacu-sub-page-nav-plugins-manager-dash"
           <?php if ( wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER') ) { ?>data-wpacu-activated-via-code="1"<?php } ?>
           class="wpacu-sub-page-nav-label
<?php /* [wpacu_pro] */ if ( ! wpacuPluginsManagerIsEnabled('dash') ) { ?> wpacu-disabled <?php } /* [/wpacu_pro] */ ?>
<?php if ( $data['wpacu_sub_page'] === 'manage_plugins_dash' ) { ?> wpacu-selected <?php } ?>
">
        <a href="<?php echo esc_url(admin_url('admin.php?page=wpassetcleanup_plugins_manager&wpacu_sub_page=manage_plugins_dash')); ?>"><span class="dashicons dashicons-dashboard"></span> IN THE DASHBOARD /wp-admin/</a>
    </label>
    <!-- /Sub-nav menu -->
</div> <!-- /Sub-tabs wrap -->

<?php
// [wpacu_pro]
if ( ! empty($data['dormant_plugin_rules']['total'])) {
    $wpacuDormantRulesTotal        = (int)$data['dormant_plugin_rules']['total'];
    $wpacuDormantRulesInactive     = (int)$data['dormant_plugin_rules']['inactive'];
    $wpacuDormantRulesNotInstalled = (int)$data['dormant_plugin_rules']['not_installed'];
    $wpacuDormantRulesLocation     = ($data['wpacu_sub_page'] === 'manage_plugins_front')
        ? __('front-end', 'wp-asset-clean-up')
        : __('Dashboard', 'wp-asset-clean-up');
    $wpacuDormantRulesOverviewId   = ($data['wpacu_sub_page'] === 'manage_plugins_front')
        ? 'wpacu-overview-section-plugins-front'
        : 'wpacu-overview-section-plugins-admin';
    $wpacuDormantRulesOverviewUrl  = admin_url(
        'admin.php?page=wpassetcleanup_overview&wpacu_edit_mode=1#' . $wpacuDormantRulesOverviewId
    );

    $wpacuDormantRulesStates = array();

    if ($wpacuDormantRulesInactive > 0) {
        $wpacuDormantRulesStates[] = sprintf(
            __('%d inactive', 'wp-asset-clean-up'),
            $wpacuDormantRulesInactive
        );
    }

    if ($wpacuDormantRulesNotInstalled > 0) {
        $wpacuDormantRulesStates[] = sprintf(
            __('%d not installed', 'wp-asset-clean-up'),
            $wpacuDormantRulesNotInstalled
        );
    }
    ?>
    <div class="wpacu-notice-info wpacu-plugins-manager-width" style="margin: 0 0 16px; padding: 8px 12px; border-left-width: 3px; color: #50575e; font-size: 13px; line-height: 1.5;">
        <span class="dashicons dashicons-info-outline" style="margin-right: 4px; color: #008f9c; font-size: 17px; line-height: initial; vertical-align: text-top;" aria-hidden="true"></span>
        <strong>
            <?php
            printf(
                esc_html__('Dormant %1$s rules are being preserved for %2$s', 'wp-asset-clean-up'),
                esc_html($wpacuDormantRulesLocation),
                esc_html(
                    sprintf(
                        _n('%d plugin', '%d plugins', $wpacuDormantRulesTotal, 'wp-asset-clean-up'),
                        $wpacuDormantRulesTotal
                    )
                )
            );
            ?>
        </strong>
        <?php if ( ! empty($wpacuDormantRulesStates) ) { ?>
            <span><?php echo esc_html(' (' . implode(', ', $wpacuDormantRulesStates) . ')'); ?></span>
        <?php } ?>.
        <a href="<?php echo esc_url($wpacuDormantRulesOverviewUrl); ?>" style="margin-left: 3px; color: #004567; text-decoration: none;">
            <?php esc_html_e('Review or remove them in Overview', 'wp-asset-clean-up'); ?> &rarr;
        </a>
    </div>
    <?php
}
// [/wpacu_pro]
?>

<?php if ($data['wpacu_sub_page'] === 'manage_plugins_front') { ?>
    <div id="wpacu-plugins-manage-front-notice-top">
        <button type="button" class="wpacu-pm-remember-toggle" hidden aria-expanded="true" aria-controls="wpacu-pm-remember-content"
                aria-label="<?php esc_attr_e('Collapse notice', 'wp-asset-clean-up-pro'); ?>"
                data-collapse-label="<?php esc_attr_e('Collapse notice', 'wp-asset-clean-up-pro'); ?>"
                data-expand-label="<?php esc_attr_e('Expand notice', 'wp-asset-clean-up-pro'); ?>"></button>
        <div id="wpacu-pm-remember-content">
        <p style="margin-top: 0;"><strong>Remember:</strong> Please be careful when using this feature as it would not only unload all the CSS/JS that is loading from a plugin, but everything else (e.g. its backend PHP code, HTML output printed via <code>wp_head()</code> or <code>wp_footer()</code> action hooks, any cookies that are set, .etc). It would be like the plugin is deactivated for the pages where it's chosen to be unloaded. Consider enabling "Test Mode" in plugin's "Settings" if you're unsure about anything. All the rules set below are applied in the front-end view only. They are not taking effect within the Dashboard (the function <code style="font-size: inherit;">is_admin()</code> is used to verify that) to make sure nothing will get broken while you're configuring any plugins' settings. <a style="text-decoration: none; color: #004567;" target="_blank" href="https://www.assetcleanup.com/docs/?p=372"><span class="dashicons dashicons-info"></span>&nbsp;Read more</a></p>
        <p style="margin-bottom: 0;">If you wish to completely stop using a plugin in both admin/frontend pages, the most effective way would be to deactivate it from the "Plugins" -&gt; "Installed Plugins" area.</p>
        </div>
    </div>
    <div id="wpacu-plugins-manager-workspace">
<?php
    include_once __DIR__.'/_admin-page-plugins-manager/_front.php';
?>
    </div>
<?php
} elseif ($data['wpacu_sub_page'] === 'manage_plugins_dash') {
    // [wpacu_pro]
	$wpacuShowPluginManagerForDash = true;

    $wpacuIsDashConstantSetToTrue   = wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER');
    $wpacuIsDashConstantNotInEffect = wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER_NOT_IN_EFFECT');

    if ($wpacuIsDashConstantSetToTrue && $wpacuIsDashConstantNotInEffect) {
	    $wpacuShowPluginManagerForDash = false;
        ?>
        <div class="wpacu-plugins-manager-width" style="border-radius: 5px; line-height: 20px; background: white; padding: 10px 10px 12px 12px; margin-bottom: 16px; border-left: 4px solid #cc0000; border-top: 1px solid #e7e7e7; border-right: 1px solid #e7e7e7; border-bottom: 1px solid #e7e7e7;">
            <p style="margin-top: 0;"><strong><span class="dashicons dashicons-warning" style="color: #cc0000;"></span> It looks like the required change was not done correctly within <em>wp-config.php</em></strong>. <span class="dashicons dashicons-info"></span> <a target="_blank" href="https://www.assetcleanup.com/docs/?p=1128">Read more</a>. The snippet below, should be added, <strong>BEFORE</strong> the line with the following text: <em style="color: grey;">/** Sets up WordPress vars and included files. */</em>:</p>
            <p style="margin-top: 0;"><code>define('WPACU_ALLOW_DASH_PLUGIN_FILTER', true);</code></p>
            <p style="margin-top: 0;">This is what it should look like:</p>
            <div style="margin-top: 0;">
            <pre style="margin: 0;"><code>define('WPACU_ALLOW_DASH_PLUGIN_FILTER', true);

/** Sets up WordPress vars and included files. */
require_once(ABSPATH . 'wp-settings.php');</code>
                </pre>
            </div>
            <p style="margin: 0;">Once the snippet is added correctly, this notice will disappear and the list of plugins will show up for management.</p>
        </div>
        <?php
    } elseif (! $wpacuIsDashConstantSetToTrue) {
	    $wpacuShowPluginManagerForDash = false;
    ?>
        <div class="wpacu-plugins-manager-width" style="border-radius: 5px; line-height: 20px; background: white; padding: 10px 10px 12px 12px; margin-bottom: 16px; border-left: 4px solid #cc0000; border-top: 1px solid #e7e7e7; border-right: 1px solid #e7e7e7; border-bottom: 1px solid #e7e7e7;">
            <p style="margin-top: 0;">Due to the nature of this feature which requires extra care when unloading plugins within the Dashboard, a code snippet (PHP constant) has to be enabled in <a target="_blank" href="https://wordpress.org/support/article/editing-wp-config-php/">the file <strong>wp-config.php</strong></a>.</p>

            <p style="margin-top: 0;">
                <?php if (wpacuGetConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER') === false) { ?>
                    Currently, the constant is set to <strong>false</strong>.
                <?php } elseif ( ! defined('WPACU_ALLOW_DASH_PLUGIN_FILTER') ) { ?>
                    Currently, the constant is not set at all.
                <?php } ?>

                The snippet below should be added, ideally before the line with the following text: <em style="color: grey;">/** Sets up WordPress vars and included files. */</em>:
            </p>

            <div style="margin: 0 0 10px; padding: 10px; border: 1px solid #e7e7e7;">
                <code style="background: none; padding: 0;"><span style="color: rgb(0, 127, 170); font-weight: 400;">define</span>(<span style="color: rgb(0, 128, 0); font-weight: 400;">'WPACU_ALLOW_DASH_PLUGIN_FILTER'</span>, <span style="color: rgb(170, 93, 0); font-weight: 400;">true</span>);</code>
            </div>

            <p style="margin: 20px 0 5px;">This is how the area would look like after you update the file:</p>
            <div style="margin-top: 10px;">

            <div style="margin: 0 0 10px; padding: 0 10px; border: 1px solid #e7e7e7;">
                <pre style="margin: 0; padding: 0; display: flex; line-height: normal;">
                <code style="background: none; padding: 0;">
<span style="color: rgb(0, 127, 170); font-weight: 400;">define</span>(<span style="color: rgb(0, 128, 0); font-weight: 400;">'WPACU_ALLOW_DASH_PLUGIN_FILTER'</span>, <span style="color: rgb(170, 93, 0); font-weight: 400;">true</span>);

<span style="color: rgb(105, 105, 105); font-weight: 400;">/** Sets up WordPress vars and included files. */</span>
<span style="color: rgb(121, 40, 161); font-weight: 400;">require_once</span>(ABSPATH . <span style="color: rgb(0, 128, 0); font-weight: 400;">'wp-settings.php'</span>);
                </code>
                    </pre>
            </div>

            </div>
            <p style="margin: 0;">Once the snippet is added correctly, this notice will disappear and the list of plugins will show up for management. <span class="dashicons dashicons-info"></span> <a target="_blank" href="https://www.assetcleanup.com/docs/?p=1128">Read more</a></p>
        </div>
    <?php
    }
	// [/wpacu_pro]
    ?>
    <div id="wpacu-plugins-manage-dash-notice-top" style="padding: 10px 10px 12px 12px;">
        <p style="margin-top: 0;"><strong>Remember:</strong> Using this feature is only recommended for advanced users (e.g. developers/admins that know very well their website and the consequences of having plugins unloaded for certain pages) &amp; who really need it. A set rule would not only unload all the CSS/JS loading from a plugin, but everything else (e.g. its backend PHP code, HTML output printed via <code>admin_head()</code> or <code>admin_footer()</code> action hooks, any cookies that are set, etc.).</p>
        <p style="margin-top: 0;">Reasons for using this feature include: some admin pages are very slow, you want to avoid a conflict between two plugins, etc. It would be like the plugin is deactivated within the Dashboard for the pages where it's chosen to be unloaded. The function <code style="font-size: inherit;">is_admin()</code> is used to perform the verification to determine if the user is inside a Dashboard page. If you make a mistake and set a rule that doesn't allow you to access a page anymore, you can cancel it by appending the following query string to the URL: <code>&amp;wpacu_no_dash_plugin_unload</code>, thus allowing you to change/remove the rule in this management page. <a style="text-decoration: none; color: #004567;" target="_blank" href="https://www.assetcleanup.com/docs/?p=1128"><span class="dashicons dashicons-info"></span>&nbsp;Read more</a></p>
        <p style="margin-bottom: 0;">If you wish to completely stop using a plugin in both admin/frontend pages, the most effective way would be to deactivate it from the "Plugins" --&gt; "Installed Plugins" area.</p>
    </div>
<?php
    // [wpacu_pro]
    if (! $wpacuShowPluginManagerForDash) {
        return; // stop here as the option is not enabled
    }
    // [/wpacu_pro]
?>
    <div id="wpacu-plugins-manager-workspace">
<?php
	include_once __DIR__.'/_admin-page-plugins-manager/_dash.php';
?>
    </div>
<?php
}
?>
<?php
echo \WpAssetCleanUp\OwnAssets::getInlineScriptTag(<<<'JS'
(function () {
    var pageArea = document.querySelector('.wpacu-pm-page--dashboard');
    var pluginArea = document.getElementById('wpacu-plugins-load-manager-wrap');
    var workspace = document.getElementById('wpacu-plugins-manager-workspace');
    var area = workspace || pageArea || pluginArea;
    if (!area || typeof wpacuShowAreaSpinner !== 'function') { return; }
    var stopSpinner = wpacuShowAreaSpinner(area, {position: 'center', edgePadding: 8});
    var wasInert = area.hasAttribute('inert');
    area.setAttribute('inert', '');
    var reveal = function () {
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                stopSpinner();
                if (!wasInert) { area.removeAttribute('inert'); }
            });
        });
    };
    var readyArea = pageArea || (workspace ? pluginArea : null);
    if (readyArea) {
        // Each layout signals when its controls and saved-state baseline are ready.
        var readyEvent = pageArea ? 'wpacu:plugins-by-page-ready' : 'wpacu:plugins-by-plugin-ready';
        if (readyArea.dataset.wpacuReady === '1') { reveal(); }
        else { readyArea.addEventListener(readyEvent, reveal, {once: true}); }
    } else if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', reveal, {once: true});
    } else {
        reveal();
    }
}());
JS
);
?>
