<?php
/**
 * Asset CleanUp Pro — Help Center.
 *
 * This page complements Getting Started. The onboarding page explains the safe
 * workflow; this page starts from a symptom and helps the administrator isolate
 * the responsible rule, scope, request type, cache layer, or Pro feature.
 *
 * PHP 5.6 compatible.
 */

if ( ! isset($data) ) {
    exit;
}

include_once __DIR__ . '/_top-area.php';

$wpacu_help_plugin_id = defined('WPACU_PLUGIN_ID') ? WPACU_PLUGIN_ID : 'wpassetcleanup';
$wpacu_help_admin_url = function_exists('admin_url') ? admin_url('admin.php') : 'admin.php';

$wpacu_help_urls = array(
    'getting_started' => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_getting_started',
    'test_mode'       => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_settings&wpacu_selected_tab_area=wpacu-setting-test-mode',
    'manager'         => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_assets_manager',
    'plugins_manager' => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_plugins_manager',
    'critical_css'    => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_assets_manager&wpacu_sub_page=manage_critical_css',
    'overview'        => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_overview',
    'settings'        => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_settings',
    'system_info'     => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_tools&wpacu_for=system_info',
    'debugging'       => $wpacu_help_admin_url . '?page=' . $wpacu_help_plugin_id . '_tools&wpacu_for=debug',
    'docs'            => 'https://www.assetcleanup.com/docs/',
    'support'         => 'https://www.gabelivan.com/contact/?utm_source=wpacu_pro_plugin_help_page&utm_medium=product_support',
    'hands_on'        => 'https://codeable.io/developers/gabriel-livan/?ref=d3TOr',
);

$wpacu_help_test_mode_enabled = false;

if (class_exists('\\WpAssetCleanUp\\Main')) {
    $wpacu_help_main_settings = \WpAssetCleanUp\Main::instance()->settings;
    $wpacu_help_test_mode_enabled = ! empty($wpacu_help_main_settings['test_mode']);
}

$wpacu_help_test_mode_class = $wpacu_help_test_mode_enabled ? ' is-on' : ' is-off';
$wpacu_help_test_mode_text  = $wpacu_help_test_mode_enabled
    ? esc_html__('Test Mode is ON', 'wp-asset-clean-up')
    : esc_html__('Test Mode is OFF', 'wp-asset-clean-up');

$wpacu_help_route_data = array(
    'no-effect' => array(
        'title'       => __('Trace the effective rule before widening its scope', 'wp-asset-clean-up'),
        'description' => __('Confirm the exact request, inspect the saved rule and any load exception in Overview, then rule out public, server, CDN, and generated-file caches.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Open the same URL and user state where the result is expected', 'wp-asset-clean-up'),
            __('Check the rule, scope, and exceptions in Overview', 'wp-asset-clean-up'),
            __('Clear every relevant cache and compare the Network panel again', 'wp-asset-clean-up'),
        ),
        'action'      => __('Follow the diagnostic order', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-diagnostic-order',
    ),
    'broken' => array(
        'title'       => __('Isolate the latest change without deleting the configuration', 'wp-asset-clean-up'),
        'description' => __('Use a temporary diagnostic switch on the affected URL, restore the latest rule if the feature returns, and retest after clearing caches.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Apply the narrowest temporary bypass for the changed layer', 'wp-asset-clean-up'),
            __('Confirm whether the missing layout or interaction returns', 'wp-asset-clean-up'),
            __('Reverse only the responsible rule and test the real interaction', 'wp-asset-clean-up'),
        ),
        'action'      => __('Use an emergency bypass', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-emergency-bypasses',
    ),
    'scope' => array(
        'title'       => __('Compare the intended scope with the request that actually matched', 'wp-asset-clean-up'),
        'description' => __('A singular page, archive, taxonomy, search request, author page, date archive, or RegEx match can reach a different set of requests than its label initially suggests.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Identify the current WordPress context', 'wp-asset-clean-up'),
            __('Review broader unload rules and narrower load exceptions together', 'wp-asset-clean-up'),
            __('Keep the smallest scope that covers the proven pattern', 'wp-asset-clean-up'),
        ),
        'action'      => __('Troubleshoot context-wide rules', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-control-layers',
    ),
    'plugin' => array(
        'title'       => __('Treat plugin loading as a request-level decision', 'wp-asset-clean-up'),
        'description' => __('Check whether the rule belongs to the front-end or Dashboard area and whether a separate AJAX, REST, account, checkout, or background request still needs the plugin.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Confirm the Plugins Manager area and matching condition', 'wp-asset-clean-up'),
            __('Test the page and every dynamic request it starts', 'wp-asset-clean-up'),
            __('Use the plugin bypass to verify causation before editing the rule', 'wp-asset-clean-up'),
        ),
        'action'      => __('Review plugin-level checks', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-control-layers',
    ),
    'delivery' => array(
        'title'       => __('Separate unloading from delivery changes', 'wp-asset-clean-up'),
        'description' => __('Defer, async, minification, combination, position changes, media-query loading, and Critical CSS should be isolated one layer at a time.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Return the latest delivery option to its previous value', 'wp-asset-clean-up'),
            __('Clear the generated CSS and JavaScript cache', 'wp-asset-clean-up'),
            __('Retest before changing another option', 'wp-asset-clean-up'),
        ),
        'action'      => __('Check delivery and Critical CSS', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-control-layers',
    ),
    'support' => array(
        'title'       => __('Prepare a focused report that can be reproduced', 'wp-asset-clean-up'),
        'description' => __('Product support can act faster when the request includes the affected URL or Dashboard screen, exact steps, expected result, actual result, error details, license key, and System Info file.', 'wp-asset-clean-up'),
        'steps'       => array(
            __('Confirm the issue is repeatable', 'wp-asset-clean-up'),
            __('Record the exact rule, screen, and error details', 'wp-asset-clean-up'),
            __('Download System Info and choose the correct support route', 'wp-asset-clean-up'),
        ),
        'action'      => __('Prepare a support request', 'wp-asset-clean-up'),
        'href'        => '#wpacu-help-support-options',
    ),
);

$wpacu_help_support_template = __("Affected URL or Dashboard screen:\n\nWhat I expected:\n\nWhat happened instead:\n\nSteps to reproduce:\n1. \n2. \n3. \n\nLatest Asset CleanUp rule or setting changed:\n\nTest Mode: ON / OFF\nCaches cleared: page / plugin / hosting / CDN / generated CSS-JS\n\nVisible error, browser console error, or PHP error:\n\nAsset CleanUp Pro version:\nWordPress version:\nPHP version:\n\nAdditional notes:", 'wp-asset-clean-up');
?>

<main
    id="wpacu-get-help-page-wrap"
    class="wpacu-help-page wpacu-help-page-pro wpacu-help-page--pro"
    aria-labelledby="wpacu-help-title"
    data-copy-success-text="<?php echo esc_attr__('Copied', 'wp-asset-clean-up'); ?>"
    data-copy-error-text="<?php echo esc_attr__('Copy failed. Select the text and copy it manually.', 'wp-asset-clean-up'); ?>"
>
    <svg class="wpacu-help-page__sprite" aria-hidden="true" focusable="false">
        <symbol id="wpacu-help-icon-arrow-right" viewBox="0 0 24 24">
            <path d="M5 12h14M13 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-book" viewBox="0 0 24 24">
            <path d="M4.5 5.5A2.5 2.5 0 0 1 7 3h5v17H7a2.5 2.5 0 0 0-2.5 2V5.5Zm15 0A2.5 2.5 0 0 0 17 3h-5v17h5a2.5 2.5 0 0 1 2.5 2V5.5Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-wrench" viewBox="0 0 24 24">
            <path d="M14.7 6.3a4.6 4.6 0 0 0-5.8 5.8L3.7 17.3a2.1 2.1 0 1 0 3 3l5.2-5.2a4.6 4.6 0 0 0 5.8-5.8l-2.8 2.8-3-3 2.8-2.8Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-bug" viewBox="0 0 24 24">
            <path d="M8 9V7a4 4 0 0 1 8 0v2m-9 2h10v5a5 5 0 0 1-10 0v-5Zm-3 1h3m10 0h3M4.5 17H7m10 0h2.5M8 4 6.5 2.5M16 4l1.5-1.5M12 11v9" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-briefcase" viewBox="0 0 24 24">
            <path d="M4 7h16a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2Zm4 0V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2m-14 5h20M10 12v2h4v-2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-check" viewBox="0 0 24 24">
            <path d="m5 12 4 4L19 6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-shield" viewBox="0 0 24 24">
            <path d="M12 2.7 20 6v5.4c0 5.1-3.2 8.2-8 10.1-4.8-1.9-8-5-8-10.1V6l8-3.3Zm-3.5 9 2.2 2.2 4.8-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-compass" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/>
            <path d="m15.5 8.5-2.1 4.9-4.9 2.1 2.1-4.9 4.9-2.1Z" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-info" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/>
            <path d="M12 10v6m0-9.3v.1" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-file" viewBox="0 0 24 24">
            <path d="M6 2.5h8l4 4V21H6V2.5Zm8 0v4h4M9 12h6m-6 4h6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-life-buoy" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-width="1.7"/>
            <circle cx="12" cy="12" r="3.5" fill="none" stroke="currentColor" stroke-width="1.7"/>
            <path d="m5.6 5.6 3.9 3.9m5 5 3.9 3.9m0-12.8-3.9 3.9m-5 5-3.9 3.9" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-external" viewBox="0 0 24 24">
            <path d="M14 4h6v6m0-6-9 9M19 13v7H4V5h7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-warning" viewBox="0 0 24 24">
            <path d="M12 3 2.7 20h18.6L12 3Zm0 6v5m0 3v.1" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-spark" viewBox="0 0 24 24">
            <path d="m12 2 1.5 5.5L19 9l-5.5 1.5L12 16l-1.5-5.5L5 9l5.5-1.5L12 2Zm7 12 .8 2.7 2.7.8-2.7.8L19 21l-.8-2.7-2.7-.8 2.7-.8L19 14Z" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-ticket" viewBox="0 0 24 24">
            <path d="M4 5h16v4a3 3 0 0 0 0 6v4H4v-4a3 3 0 0 0 0-6V5Zm8 3v1m0 2v2m0 2v1" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-layers" viewBox="0 0 24 24">
            <path d="m12 3 9 5-9 5-9-5 9-5Zm-9 10 9 5 9-5M3 17l9 5 9-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-plugin" viewBox="0 0 24 24">
            <path d="M8 2h3v4h2V2h3v4h2v4a6 6 0 0 1-5 5.9V22h-2v-6.1A6 6 0 0 1 6 10V6h2V2Zm0 6v2a4 4 0 0 0 8 0V8H8Z" fill="currentColor"/>
        </symbol>
        <symbol id="wpacu-help-icon-code" viewBox="0 0 24 24">
            <path d="m8.7 16.6-4.6-4.6 4.6-4.6 1.4 1.4L6.9 12l3.2 3.2-1.4 1.4Zm6.6 0-1.4-1.4 3.2-3.2-3.2-3.2 1.4-1.4 4.6 4.6-4.6 4.6ZM10.7 19l2.8-14 2 .4-2.8 14-2-.4Z" fill="currentColor"/>
        </symbol>
        <symbol id="wpacu-help-icon-cache" viewBox="0 0 24 24">
            <path d="M20 7.5C20 5.6 16.4 4 12 4S4 5.6 4 7.5 7.6 11 12 11s8-1.6 8-3.5Zm0 0V12c0 1.9-3.6 3.5-8 3.5S4 13.9 4 12V7.5m16 4.5v4.5c0 1.9-3.6 3.5-8 3.5s-8-1.6-8-3.5V12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-search" viewBox="0 0 24 24">
            <circle cx="10.5" cy="10.5" r="6.5" fill="none" stroke="currentColor" stroke-width="1.8"/>
            <path d="m15.5 15.5 5 5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
        </symbol>
        <symbol id="wpacu-help-icon-overview" viewBox="0 0 24 24">
            <path d="M3 3h8v8H3V3Zm2 2v4h4V5H5Zm8-2h8v5h-8V3Zm2 2v1h4V5h-4Zm-2 5h8v11h-8V10Zm2 2v7h4v-7h-4ZM3 13h8v8H3v-8Zm2 2v4h4v-4H5Z" fill="currentColor"/>
        </symbol>
        <symbol id="wpacu-help-icon-copy" viewBox="0 0 24 24">
            <rect x="8" y="8" width="11" height="12" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/>
            <path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
        </symbol>
    </svg>

    <header class="wpacu-help-hero">
        <div class="wpacu-help-hero__copy">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Asset CleanUp Pro · Troubleshooting and support', 'wp-asset-clean-up'); ?></div>
            <h1 id="wpacu-help-title"><?php esc_html_e('Start with the symptom, not another setting', 'wp-asset-clean-up'); ?></h1>
            <p class="wpacu-help-hero__intro">
                <?php esc_html_e('Getting Started explains the safe workflow. This Help Center helps you diagnose a rule that appears ineffective, reverse a regression, understand a broader scope, isolate Pro-specific behavior, and prepare a useful support request.', 'wp-asset-clean-up'); ?>
            </p>

            <div class="wpacu-help-actions">
                <a class="wpacu-help-button wpacu-help-button--primary" href="#wpacu-help-choose-path" data-find-path>
                    <svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-compass"/></svg>
                    <?php esc_html_e('Diagnose an issue', 'wp-asset-clean-up'); ?>
                </a>
                <a class="wpacu-help-button wpacu-help-button--secondary" href="#wpacu-help-support-options">
                    <svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-ticket"/></svg>
                    <?php esc_html_e('Choose a support route', 'wp-asset-clean-up'); ?>
                </a>
            </div>

            <ul class="wpacu-help-quick-links" aria-label="<?php esc_attr_e('Quick Help links', 'wp-asset-clean-up'); ?>">
                <li><a href="<?php echo esc_url($wpacu_help_urls['getting_started']); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-book"/></svg><?php esc_html_e('Getting Started', 'wp-asset-clean-up'); ?></a></li>
                <li><a href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-overview"/></svg><?php esc_html_e('Review Overview', 'wp-asset-clean-up'); ?></a></li>
                <li><a href="<?php echo esc_url($wpacu_help_urls['system_info']); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-file"/></svg><?php esc_html_e('System Info', 'wp-asset-clean-up'); ?></a></li>
                <li><a href="<?php echo esc_url($wpacu_help_urls['docs']); ?>" target="_blank" rel="noopener noreferrer"><svg aria-hidden="true"><use href="#wpacu-help-icon-external"/></svg><?php esc_html_e('Documentation', 'wp-asset-clean-up'); ?></a></li>
            </ul>
        </div>

        <aside class="wpacu-help-hero__aside" aria-label="<?php esc_attr_e('First troubleshooting checks', 'wp-asset-clean-up'); ?>">
            <div class="wpacu-help-hero__aside-head">
                <div class="wpacu-help-hero__aside-title">
                    <svg aria-hidden="true"><use href="#wpacu-help-icon-shield"/></svg>
                    <?php esc_html_e('Before changing anything else', 'wp-asset-clean-up'); ?>
                </div>
                <a class="wpacu-help-test-mode-status<?php echo esc_attr($wpacu_help_test_mode_class); ?>" href="<?php echo esc_url($wpacu_help_urls['test_mode']); ?>">
                    <?php echo esc_html($wpacu_help_test_mode_text); ?>
                </a>
            </div>

            <p><?php esc_html_e('Reproduce the same request first. A different URL, user state, device condition, archive type, AJAX call, or cached copy can make a correct rule look inconsistent.', 'wp-asset-clean-up'); ?></p>

            <ul class="wpacu-help-hero__aside-list">
                <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Note the exact affected URL or Dashboard screen.', 'wp-asset-clean-up'); ?></span></li>
                <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Identify the latest rule or delivery option that changed.', 'wp-asset-clean-up'); ?></span></li>
                <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Review its scope and exceptions in Overview.', 'wp-asset-clean-up'); ?></span></li>
                <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Clear every relevant cache after reversing a change.', 'wp-asset-clean-up'); ?></span></li>
            </ul>
        </aside>
    </header>

    <section class="wpacu-help-section" id="wpacu-help-choose-path" aria-labelledby="wpacu-help-choose-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Choose by symptom', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-choose-title"><?php esc_html_e('What is happening?', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Choose the closest match. The recommendation will give you a narrow diagnostic path rather than a list of unrelated settings to try.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-route-grid">
            <a class="wpacu-help-route-card is-accent-blue" href="#wpacu-help-diagnostic-order" data-help-route="no-effect">
                <span class="wpacu-help-route-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-search"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('CSS / JavaScript', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('A saved rule appears to have no effect', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('A file still loads, an attribute or position looks unchanged, or the public page does not match the administrator view.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Trace the effective rule', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>

            <a class="wpacu-help-route-card is-accent-red" href="#wpacu-help-emergency-bypasses" data-help-route="broken">
                <span class="wpacu-help-route-card__icon is-danger" aria-hidden="true"><svg><use href="#wpacu-help-icon-warning"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('Regression', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('A page or interaction broke after a change', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Styling, a menu, form, filter, modal, checkout step, or another real interaction stopped working.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Isolate the latest change', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>

            <a class="wpacu-help-route-card is-accent-violet" href="#wpacu-help-control-layers" data-help-route="scope">
                <span class="wpacu-help-route-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-layers"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('Scope', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('A broader rule affects the wrong requests', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('The rule reaches too many or too few pages, or a singular, taxonomy, archive, search, 404, author, date, or RegEx scope is unclear.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Check context and exceptions', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>

            <a class="wpacu-help-route-card is-accent-amber" href="#wpacu-help-control-layers" data-help-route="plugin">
                <span class="wpacu-help-route-card__icon is-caution" aria-hidden="true"><svg><use href="#wpacu-help-icon-plugin"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('Plugins Manager', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('A plugin-level rule behaves unexpectedly', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Plugin output remains, or a front-end, Dashboard, AJAX, REST, account, or background request loses required functionality.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Inspect request-level loading', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>

            <a class="wpacu-help-route-card is-accent-cyan" href="#wpacu-help-control-layers" data-help-route="delivery">
                <span class="wpacu-help-route-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-code"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('Delivery / Critical CSS', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('An optimization changes order or visual stability', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Defer, async, minification, combination, position changes, media-query loading, or Critical CSS caused a flash, error, or missing style.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Separate the changed layer', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>

            <a class="wpacu-help-route-card is-accent-green" href="#wpacu-help-support-options" data-help-route="support">
                <span class="wpacu-help-route-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-life-buoy"/></svg></span>
                <span class="wpacu-help-route-card__category"><?php esc_html_e('Support', 'wp-asset-clean-up'); ?></span>
                <h3><?php esc_html_e('I need documentation, product support, or hands-on help', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Choose between a known-feature question, a repeatable plugin or compatibility issue, and a site-specific optimization project.', 'wp-asset-clean-up'); ?></p>
                <span class="wpacu-help-route-card__footer"><?php esc_html_e('Choose the correct route', 'wp-asset-clean-up'); ?> <svg aria-hidden="true"><use href="#wpacu-help-icon-arrow-right"/></svg></span>
            </a>
        </div>

        <div class="wpacu-help-recommendation" data-recommendation hidden aria-live="polite" aria-atomic="true">
            <div class="wpacu-help-recommendation__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-compass"/></svg></div>
            <div class="wpacu-help-recommendation__content" data-recommendation-content>
                <div class="wpacu-help-recommendation__label"><?php esc_html_e('Recommended diagnostic path', 'wp-asset-clean-up'); ?></div>
                <h3 data-recommendation-title></h3>
                <p data-recommendation-description></p>
                <ol data-recommendation-steps></ol>
            </div>
            <a class="wpacu-help-button wpacu-help-button--primary wpacu-help-recommendation__action" href="#wpacu-help-diagnostic-order" data-recommendation-action><?php esc_html_e('Continue', 'wp-asset-clean-up'); ?></a>
        </div>

        <noscript><div class="wpacu-help-noscript"><?php esc_html_e('JavaScript is disabled, but every card still links directly to the relevant section.', 'wp-asset-clean-up'); ?></div></noscript>
    </section>

    <section class="wpacu-help-section" id="wpacu-help-diagnostic-order" aria-labelledby="wpacu-help-diagnostic-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('A controlled diagnostic pass', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-diagnostic-title"><?php esc_html_e('Diagnose in this order.', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Getting Started teaches the first safe rule. When something is unclear later, this sequence keeps the investigation narrow and preserves the working parts of the configuration.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-diagnostic-grid">
            <article class="wpacu-help-panel wpacu-help-panel--padded">
                <ol class="wpacu-help-diagnostic-list">
                    <li>
                        <span class="wpacu-help-diagnostic-list__number">1</span>
                        <div><strong><?php esc_html_e('Reproduce the exact request', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Use the same URL, page type, user state, device condition, and interaction. A front-end page and the AJAX or REST request it starts are different contexts.', 'wp-asset-clean-up'); ?></p></div>
                    </li>
                    <li>
                        <span class="wpacu-help-diagnostic-list__number">2</span>
                        <div><strong><?php esc_html_e('Name the latest changed layer', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Was it an asset unload, load exception, broader context rule, Plugins Manager rule, Critical CSS entry, or a delivery setting such as defer, async, minify, combine, or position?', 'wp-asset-clean-up'); ?></p></div>
                    </li>
                    <li>
                        <span class="wpacu-help-diagnostic-list__number">3</span>
                        <div><strong><?php esc_html_e('Inspect the effective rule in Overview', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Review the saved scope, exceptions, notes, attributes, positions, and any overlapping or dormant entry before adding another rule.', 'wp-asset-clean-up'); ?></p></div>
                    </li>
                    <li>
                        <span class="wpacu-help-diagnostic-list__number">4</span>
                        <div><strong><?php esc_html_e('Eliminate cached output', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Clear the page cache, optimization-plugin cache, hosting cache, CDN cache, and Asset CleanUp generated CSS or JavaScript cache. Then use a private window.', 'wp-asset-clean-up'); ?></p></div>
                    </li>
                    <li>
                        <span class="wpacu-help-diagnostic-list__number">5</span>
                        <div><strong><?php esc_html_e('Change one variable and retest the real feature', 'wp-asset-clean-up'); ?></strong><p><?php esc_html_e('Do not stop at a visual check. Use the menu, form, modal, filter, checkout step, account action, or other interaction that the page is meant to provide.', 'wp-asset-clean-up'); ?></p></div>
                    </li>
                </ol>
            </article>

            <aside class="wpacu-help-evidence-card">
                <div class="wpacu-help-evidence-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-file"/></svg></div>
                <div class="wpacu-help-eyebrow"><?php esc_html_e('Keep evidence', 'wp-asset-clean-up'); ?></div>
                <h3><?php esc_html_e('Record enough to compare one test with the next', 'wp-asset-clean-up'); ?></h3>
                <ul class="wpacu-help-evidence-list">
                    <li><?php esc_html_e('Exact URL or Dashboard screen', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Front-end, Dashboard, AJAX, REST, cron, or another request type', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Logged-in or logged-out state and device condition', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Rule, scope, exception, or setting that changed', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Expected result, actual result, and any visible error', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Which caches were cleared before the retest', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-card-actions">
                    <a class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Open Overview', 'wp-asset-clean-up'); ?></a>
                    <a class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['debugging']); ?>"><?php esc_html_e('Open Debugging tools', 'wp-asset-clean-up'); ?></a>
                </div>
            </aside>
        </div>
    </section>

    <section class="wpacu-help-section" id="wpacu-help-emergency-bypasses" aria-labelledby="wpacu-help-bypass-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Temporary diagnostic switches', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-bypass-title"><?php esc_html_e('Isolate the responsible layer without deleting the rule.', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Append one parameter to the affected URL, retest, and remove it when the check is complete. These switches do not edit or delete the saved configuration.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-bypass-note">
            <svg aria-hidden="true"><use href="#wpacu-help-icon-info"/></svg>
            <div>
                <strong><?php esc_html_e('Use “?” for the first query parameter and “&” when the URL already contains one.', 'wp-asset-clean-up'); ?></strong>
                <code>https://example.com/page/?wpacu_no_css_unload=1</code>
                <code>https://example.com/page/?preview=true&amp;wpacu_no_css_unload=1</code>
            </div>
        </div>

        <div class="wpacu-help-bypass-grid">
            <article class="wpacu-help-bypass-card">
                <span class="wpacu-help-bypass-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-code"/></svg></span>
                <h3><?php esc_html_e('Load CSS without unload rules', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use when the regression may come from an unloaded stylesheet rather than minification, combination, or Critical CSS.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-help-code-control"><code>wpacu_no_css_unload=1</code><button type="button" class="wpacu-help-copy-button" data-copy-value="wpacu_no_css_unload=1" aria-label="<?php esc_attr_e('Copy', 'wp-asset-clean-up'); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy', 'wp-asset-clean-up'); ?></span></button></div>
            </article>

            <article class="wpacu-help-bypass-card">
                <span class="wpacu-help-bypass-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-code"/></svg></span>
                <h3><?php esc_html_e('Load JavaScript without unload rules', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use when a menu, form, modal, filter, checkout action, or another interaction may depend on an unloaded script.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-help-code-control"><code>wpacu_no_js_unload=1</code><button type="button" class="wpacu-help-copy-button" data-copy-value="wpacu_no_js_unload=1" aria-label="<?php esc_attr_e('Copy', 'wp-asset-clean-up'); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy', 'wp-asset-clean-up'); ?></span></button></div>
            </article>

            <article class="wpacu-help-bypass-card is-higher-impact">
                <span class="wpacu-help-bypass-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-plugin"/></svg></span>
                <h3><?php esc_html_e('Load all front-end plugins', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use on the affected front-end request to check whether a Plugins Manager unload rule is responsible.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-help-code-control"><code>wpacu_no_plugin_unload=1</code><button type="button" class="wpacu-help-copy-button" data-copy-value="wpacu_no_plugin_unload=1" aria-label="<?php esc_attr_e('Copy', 'wp-asset-clean-up'); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy', 'wp-asset-clean-up'); ?></span></button></div>
            </article>

            <article class="wpacu-help-bypass-card is-higher-impact">
                <span class="wpacu-help-bypass-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-plugin"/></svg></span>
                <h3><?php esc_html_e('Load all plugins in the Dashboard', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use on a /wp-admin/ URL when a Dashboard plugin rule hides a screen, menu, action, or required functionality.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-help-code-control"><code>wpacu_no_dash_plugin_unload=1</code><button type="button" class="wpacu-help-copy-button" data-copy-value="wpacu_no_dash_plugin_unload=1" aria-label="<?php esc_attr_e('Copy', 'wp-asset-clean-up'); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy', 'wp-asset-clean-up'); ?></span></button></div>
            </article>

            <article class="wpacu-help-bypass-card">
                <span class="wpacu-help-bypass-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-layers"/></svg></span>
                <h3><?php esc_html_e('Skip HTML source alterations', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use when the issue may involve minification, combination, position changes, preload or attribute changes, or another HTML alteration.', 'wp-asset-clean-up'); ?></p>
                <div class="wpacu-help-code-control"><code>wpacu_no_html_changes=1</code><button type="button" class="wpacu-help-copy-button" data-copy-value="wpacu_no_html_changes=1" aria-label="<?php esc_attr_e('Copy', 'wp-asset-clean-up'); ?>"><svg aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy', 'wp-asset-clean-up'); ?></span></button></div>
            </article>
        </div>

        <div class="wpacu-help-safety-note">
            <svg aria-hidden="true"><use href="#wpacu-help-icon-warning"/></svg>
            <div><strong><?php esc_html_e('A bypass proves correlation, not the final fix.', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('After identifying the responsible layer, remove the parameter, correct the narrowest rule or setting, clear caches, and perform a normal logged-out test.', 'wp-asset-clean-up'); ?></div>
        </div>
    </section>

    <section class="wpacu-help-section" id="wpacu-help-control-layers" aria-labelledby="wpacu-help-layers-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Troubleshoot by control layer', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-layers-title"><?php esc_html_e('Check the area that made the decision.', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('The same visible symptom can come from a page-level asset rule, a broader context rule, a plugin-level decision, Critical CSS, delivery settings, or stale output. Start with the layer you changed.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-layer-grid">
            <article class="wpacu-help-layer-card">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-code"/></svg></span><span class="wpacu-help-layer-card__label"><?php esc_html_e('Asset level', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('CSS & JavaScript rules', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Confirm the handle and source still identify the resource you intended.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Review load exceptions and parent or child dependencies.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Distinguish a registered asset from a hardcoded, inline, or optimized copy.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Use Overview to find the effective rule before creating another one.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['manager']); ?>"><?php esc_html_e('Open CSS & JS Manager', 'wp-asset-clean-up'); ?></a><a href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Review Overview', 'wp-asset-clean-up'); ?></a></div>
            </article>

            <article class="wpacu-help-layer-card">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-layers"/></svg></span><span class="wpacu-help-layer-card__label"><?php esc_html_e('Broader scope', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('Context-wide rules and exceptions', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Confirm whether the request is singular, taxonomy, author, date, search, 404, or a custom post type archive.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Review a broad unload and its narrower load exception together.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('For RegEx rules, compare the pattern with the actual request URI.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Prefer the narrowest scope that covers the repeated, verified pattern.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['manager']); ?>"><?php esc_html_e('Manage broader rules', 'wp-asset-clean-up'); ?></a><a href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Audit matched rules', 'wp-asset-clean-up'); ?></a></div>
            </article>

            <article class="wpacu-help-layer-card is-higher-impact">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-plugin"/></svg></span><span class="wpacu-help-layer-card__label is-caution"><?php esc_html_e('Higher impact', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('Plugins Manager', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Check whether the rule belongs to the front-end or Dashboard area.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Test AJAX, REST, account, checkout, booking, cron, and background requests that may need the plugin separately.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Remember that cached HTML can remain even after plugin loading changes.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Use the front-end or Dashboard plugin bypass before editing a broad rule.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['plugins_manager']); ?>"><?php esc_html_e('Open Plugins Manager', 'wp-asset-clean-up'); ?></a><a href="#wpacu-help-emergency-bypasses"><?php esc_html_e('See plugin bypasses', 'wp-asset-clean-up'); ?></a></div>
            </article>

            <article class="wpacu-help-layer-card">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-wrench"/></svg></span><span class="wpacu-help-layer-card__label"><?php esc_html_e('Delivery', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('Defer, async, positions, minify, and combine', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Return only the latest changed option to its previous value.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Check execution order and browser console errors when scripts are delayed or combined.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Check media-query loading and moved HEAD or BODY positions separately from unloading.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Clear Asset CleanUp generated files before every comparison.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['settings']); ?>"><?php esc_html_e('Review Settings', 'wp-asset-clean-up'); ?></a><a href="<?php echo esc_url($wpacu_help_urls['debugging']); ?>"><?php esc_html_e('Open Debugging tools', 'wp-asset-clean-up'); ?></a></div>
            </article>

            <article class="wpacu-help-layer-card">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-spark"/></svg></span><span class="wpacu-help-layer-card__label"><?php esc_html_e('Above the fold', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('Critical CSS', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Confirm the current context and whether a more specific rule overrides a general one.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Clear page, CDN, and generated CSS caches after changing the Critical CSS entry.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Compare with Critical CSS disabled before editing unrelated unload rules.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Missing above-the-fold selectors and delayed full stylesheets are separate causes to inspect.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['critical_css']); ?>"><?php esc_html_e('Manage Critical CSS', 'wp-asset-clean-up'); ?></a><a href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Audit Critical CSS rules', 'wp-asset-clean-up'); ?></a></div>
            </article>

            <article class="wpacu-help-layer-card is-overview">
                <div class="wpacu-help-layer-card__top"><span class="wpacu-help-layer-card__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-overview"/></svg></span><span class="wpacu-help-layer-card__label"><?php esc_html_e('Central audit', 'wp-asset-clean-up'); ?></span></div>
                <h3><?php esc_html_e('Overview', 'wp-asset-clean-up'); ?></h3>
                <ul>
                    <li><?php esc_html_e('Find overlapping rules, exceptions, notes, attributes, positions, and dormant entries.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Remove obsolete rules instead of leaving compensating rules on top of them.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Edit supported entries centrally; return to the source area when deeper changes are required.', 'wp-asset-clean-up'); ?></li>
                    <li><?php esc_html_e('Use Overview as the final audit after a broader Pro rule is proven.', 'wp-asset-clean-up'); ?></li>
                </ul>
                <div class="wpacu-help-layer-card__actions"><a href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Review saved rules', 'wp-asset-clean-up'); ?></a></div>
            </article>
        </div>
    </section>

    <section class="wpacu-help-section" id="wpacu-help-quick-answers" aria-labelledby="wpacu-help-faq-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Quick answers', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-faq-title"><?php esc_html_e('Common Pro troubleshooting questions', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Open the question closest to the symptom. Each answer starts with the narrowest useful check.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-faq" data-accordion-group>
            <details>
                <summary><?php esc_html_e('I saved an unload rule, but the file still appears. Why?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('First confirm that you are viewing the exact context where the rule applies and that Test Mode matches the session being tested. Then clear public, server, CDN, and generated-file caches. In Overview, check for a load exception or a different broader rule. A similar URL can also be emitted as a hardcoded resource, inline code, or part of an optimized combined file, so compare the browser Network panel rather than the HTML source alone.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('Why does the result differ between my logged-in view and a private window?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('When Test Mode is enabled, the optimization rules apply only to the logged-in administrator, while normal visitors keep receiving the regular version. When Test Mode is disabled, a private window can still receive an older public cache variant. Confirm the Test Mode state, clear all public caches, and compare the same URL again.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('A page broke after an unload. What is the safest recovery?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('Apply the CSS or JavaScript bypass to the affected URL. If the feature returns, restore the latest unloaded asset or add the narrowest valid load exception. Clear all caches and retest the actual interaction. Avoid resetting the whole plugin when one rule can be identified and reversed.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('A context-wide rule reaches pages I did not intend. What should I do?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('Identify the current WordPress context and inspect the matched value in Overview. Narrow the original scope where possible; otherwise add a clear load exception for the smaller context that still needs the resource. Do not stack another broad unload rule to compensate for an over-broad one.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('A Plugins Manager rule affects AJAX, REST, account, or Dashboard behavior. Why?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('The visible page can start separate requests with different URLs and execution contexts. Keep the plugin available for every request that needs its PHP hooks or output. Check whether the rule is in the front-end or Dashboard area, review any advanced AJAX or REST configuration, and use the appropriate plugin bypass before changing the rule.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('Defer, async, minification, or combination caused a JavaScript error. What next?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('Return the latest delivery option to its previous value, clear generated JavaScript and page caches, and retest. Then reintroduce one option at a time while watching the browser console and the order of dependent scripts. An unload rule and an execution-order change should not be debugged simultaneously.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('Critical CSS caused missing styles or a flash. What should I check?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('Confirm which general or specific Critical CSS rule applies to the current context, then compare with Critical CSS disabled. Clear every CSS and page cache after changing the entry. Missing critical selectors and a delayed or unloaded full stylesheet are different problems and should be tested separately.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('What does a dormant rule in Overview mean?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('The saved rule no longer has an active source to match, for example after a page was deleted, a plugin was deactivated, or an asset handle disappeared. Review its original scope and remove it when it is no longer needed. Dormant rules are easier to maintain when cleaned up instead of left indefinitely.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>

            <details>
                <summary><?php esc_html_e('Should I use “Reset everything” when I am unsure which rule caused the issue?', 'wp-asset-clean-up'); ?></summary>
                <div class="wpacu-help-faq__answer">
                    <p><?php esc_html_e('Usually not. First use Test Mode, Overview, the temporary bypasses, and a cache-cleared retest to isolate the latest change. A full reset removes a much larger configuration and should be reserved for an intentional clean start, not routine troubleshooting.', 'wp-asset-clean-up'); ?></p>
                </div>
            </details>
        </div>
    </section>

    <section class="wpacu-help-section" id="wpacu-help-support-options" aria-labelledby="wpacu-help-support-title">
        <div class="wpacu-help-section__heading">
            <div class="wpacu-help-eyebrow"><?php esc_html_e('Use the right support route', 'wp-asset-clean-up'); ?></div>
            <h2 id="wpacu-help-support-title"><?php esc_html_e('Documentation, Pro support, or hands-on implementation?', 'wp-asset-clean-up'); ?></h2>
            <p><?php esc_html_e('Choosing the right route keeps a feature question, a product issue, and a site-specific optimization project from being mixed into the same request.', 'wp-asset-clean-up'); ?></p>
        </div>

        <div class="wpacu-help-support-prep">
            <div class="wpacu-help-support-prep__icon" aria-hidden="true"><svg><use href="#wpacu-help-icon-file"/></svg></div>
            <div>
                <h3><?php esc_html_e('Prepare a report that another person can reproduce', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Include the affected URL or Dashboard screen, exact steps, the rule or setting involved, expected and actual results, screenshots or error text, and which caches were cleared. For Pro support, also include the license key and the System Info text file.', 'wp-asset-clean-up'); ?></p>
            </div>
            <div class="wpacu-help-support-prep__actions">
                <button type="button" class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" data-copy-value="<?php echo esc_attr($wpacu_help_support_template); ?>"><svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-copy"/></svg><span><?php esc_html_e('Copy report template', 'wp-asset-clean-up'); ?></span></button>
                <a class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['system_info']); ?>"><svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-file"/></svg><?php esc_html_e('Open System Info', 'wp-asset-clean-up'); ?></a>
            </div>
        </div>

        <div class="wpacu-help-support-grid">
            <article class="wpacu-help-support-card">
                <div class="wpacu-help-support-card__label"><svg aria-hidden="true"><use href="#wpacu-help-icon-book"/></svg><?php esc_html_e('Documentation', 'wp-asset-clean-up'); ?></div>
                <h3><?php esc_html_e('A known feature or configuration question', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use the external documentation when you need the intended behavior, supported scopes, examples, constants, or implementation details for a specific feature.', 'wp-asset-clean-up'); ?></p>
                <ul class="wpacu-help-check-list">
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('How a setting or rule type is intended to work', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Examples for advanced scopes, RegEx, Critical CSS, or Plugins Manager', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Technical notes that are easier to keep current outside the plugin release cycle', 'wp-asset-clean-up'); ?></span></li>
                </ul>
                <div class="wpacu-help-support-card__footer">
                    <a class="wpacu-help-button wpacu-help-button--secondary" href="<?php echo esc_url($wpacu_help_urls['docs']); ?>" target="_blank" rel="noopener noreferrer"><svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-external"/></svg><?php esc_html_e('Browse documentation', 'wp-asset-clean-up'); ?></a>
                </div>
            </article>

            <article class="wpacu-help-support-card is-product-support">
                <div class="wpacu-help-support-card__label"><svg aria-hidden="true"><use href="#wpacu-help-icon-ticket"/></svg><?php esc_html_e('Asset CleanUp Pro support', 'wp-asset-clean-up'); ?></div>
                <h3><?php esc_html_e('A repeatable plugin, compatibility, license, or update issue', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use Pro support when Asset CleanUp itself appears to behave incorrectly or when a documented feature can be reproduced as failing in a specific environment.', 'wp-asset-clean-up'); ?></p>
                <ul class="wpacu-help-check-list">
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('A saved rule does not behave as documented after caches are ruled out', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('A PHP or JavaScript error appears to originate from Asset CleanUp', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('A compatibility, license activation, update, or download problem needs investigation', 'wp-asset-clean-up'); ?></span></li>
                </ul>
                <div class="wpacu-help-boundary"><?php esc_html_e('Product support covers the plugin and compatibility investigation. It does not include planning every site-specific optimization rule or performing a complete performance audit.', 'wp-asset-clean-up'); ?></div>
                <div class="wpacu-help-support-card__footer">
                    <a class="wpacu-help-button wpacu-help-button--primary" href="<?php echo esc_url($wpacu_help_urls['support']); ?>" target="_blank" rel="noopener noreferrer"><svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-external"/></svg><?php esc_html_e('Contact Pro support', 'wp-asset-clean-up'); ?></a>
                    <p class="wpacu-help-card-note"><?php esc_html_e('Have the license key and System Info file ready. The support form opens on an external website.', 'wp-asset-clean-up'); ?></p>
                </div>
            </article>

            <article class="wpacu-help-support-card is-hands-on">
                <div class="wpacu-help-support-card__label is-paid"><svg aria-hidden="true"><use href="#wpacu-help-icon-spark"/></svg><?php esc_html_e('Optional paid service', 'wp-asset-clean-up'); ?></div>
                <h3><?php esc_html_e('A site-specific audit, configuration, and testing project', 'wp-asset-clean-up'); ?></h3>
                <p><?php esc_html_e('Use hands-on help when the plugin works, but you prefer an expert to inspect the website, choose maintainable rules, test important flows, and identify bottlenecks outside Asset CleanUp.', 'wp-asset-clean-up'); ?></p>
                <ul class="wpacu-help-check-list">
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Audit important templates, contexts, and dynamic flows', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Configure and test asset-level and plugin-level rules', 'wp-asset-clean-up'); ?></span></li>
                    <li><svg aria-hidden="true"><use href="#wpacu-help-icon-check"/></svg><span><?php esc_html_e('Separate Asset CleanUp opportunities from hosting, image, cache, database, and third-party bottlenecks', 'wp-asset-clean-up'); ?></span></li>
                </ul>
                <div class="wpacu-help-confidence"><strong><?php esc_html_e('This is not required in order to use Asset CleanUp Pro.', 'wp-asset-clean-up'); ?></strong><span><?php esc_html_e('It is an optional route for complex websites or administrators who prefer to save implementation and testing time.', 'wp-asset-clean-up'); ?></span></div>
                <div class="wpacu-help-support-card__footer">
                    <a class="wpacu-help-button wpacu-help-button--secondary" href="<?php echo esc_url($wpacu_help_urls['hands_on']); ?>" target="_blank" rel="noopener noreferrer"><svg class="wpacu-help-button__icon" aria-hidden="true"><use href="#wpacu-help-icon-external"/></svg><?php esc_html_e('View the Codeable expert profile', 'wp-asset-clean-up'); ?></a>
                </div>
            </article>
        </div>
    </section>

    <section class="wpacu-help-section">
        <div class="wpacu-help-resource-band">
            <div>
                <div class="wpacu-help-eyebrow"><?php esc_html_e('A clean next step', 'wp-asset-clean-up'); ?></div>
                <h2><?php esc_html_e('Preserve the working configuration and send evidence—not guesses.', 'wp-asset-clean-up'); ?></h2>
                <p><?php esc_html_e('Review the effective rule, use one temporary bypass when needed, clear caches, and contact support with a reproducible case.', 'wp-asset-clean-up'); ?></p>
            </div>
            <div class="wpacu-help-actions">
                <a class="wpacu-help-button wpacu-help-button--primary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['overview']); ?>"><?php esc_html_e('Review Overview', 'wp-asset-clean-up'); ?></a>
                <a class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['system_info']); ?>"><?php esc_html_e('Open System Info', 'wp-asset-clean-up'); ?></a>
                <a class="wpacu-help-button wpacu-help-button--secondary wpacu-help-button--small" href="<?php echo esc_url($wpacu_help_urls['support']); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Contact Pro support', 'wp-asset-clean-up'); ?></a>
            </div>
        </div>
    </section>

    <p class="wpacu-help-footnote"><?php esc_html_e('Temporary diagnostic parameters affect only the request where they are added. They do not remove saved rules and should not be left in normal links.', 'wp-asset-clean-up'); ?></p>

    <div class="wpacu-help-toast" role="status" aria-live="polite" aria-atomic="true" data-copy-toast></div>
</main>

<script>
(function () {
    'use strict';

    var root = document.getElementById('wpacu-get-help-page-wrap');

    if (! root) {
        return;
    }

    root.classList.add('has-js');

    var routeData = <?php echo wp_json_encode($wpacu_help_route_data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var requestFrame = window.requestAnimationFrame || function (callback) {
        return window.setTimeout(callback, 16);
    };

    function updateLocationHash(targetId) {
        if (! window.history || typeof window.history.replaceState !== 'function') {
            return;
        }

        try {
            window.history.replaceState(
                null,
                '',
                window.location.pathname + window.location.search + '#' + targetId
            );
        } catch (error) {
            // Some embedded or local preview contexts do not allow history updates.
        }
    }

    function scrollToTarget(target, targetId, blockPosition) {
        if (! target) {
            return;
        }

        target.scrollIntoView({
            behavior: reducedMotion ? 'auto' : 'smooth',
            block: blockPosition || 'start'
        });

        updateLocationHash(targetId);
    }

    /*
     * The recommendation sits immediately below the route grid. Aligning it with
     * block: "nearest" leaves its bottom border flush with the viewport edge.
     * Scroll a little farther so the complete panel has visible breathing room.
     */
    function scrollRecommendationIntoView(target) {
        if (! target) {
            return;
        }

        var viewportHeight = window.innerHeight || document.documentElement.clientHeight || 0;
        var viewportWidth = window.innerWidth || document.documentElement.clientWidth || 0;
        var viewportGap = viewportWidth <= 782 ? 22 : 34;
        var currentScroll = window.pageYOffset || document.documentElement.scrollTop || 0;
        var targetRect = target.getBoundingClientRect();
        var targetScroll;

        if (targetRect.height + (viewportGap * 2) > viewportHeight) {
            targetScroll = currentScroll + targetRect.top - viewportGap;
        } else {
            targetScroll = currentScroll + targetRect.bottom - viewportHeight + viewportGap;
        }

        var documentHeight = Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight
        );
        var maximumScroll = Math.max(0, documentHeight - viewportHeight);

        targetScroll = Math.max(0, Math.min(targetScroll, maximumScroll));

        try {
            window.scrollTo({
                top: targetScroll,
                behavior: reducedMotion ? 'auto' : 'smooth'
            });
        } catch (error) {
            window.scrollTo(0, targetScroll);
        }

        updateLocationHash('wpacu-help-choose-path');
    }

    var routeGrid = root.querySelector('.wpacu-help-route-grid');
    var routeCards = Array.prototype.slice.call(root.querySelectorAll('[data-help-route]'));
    var recommendation = root.querySelector('[data-recommendation]');
    var recommendationContent = root.querySelector('[data-recommendation-content]');
    var recommendationIconUse = recommendation
        ? recommendation.querySelector('.wpacu-help-recommendation__icon use')
        : null;
    var recommendationTitle = root.querySelector('[data-recommendation-title]');
    var recommendationDescription = root.querySelector('[data-recommendation-description]');
    var recommendationSteps = root.querySelector('[data-recommendation-steps]');
    var recommendationAction = root.querySelector('[data-recommendation-action]');
    var recommendationAccentClasses = [
        'is-accent-blue',
        'is-accent-red',
        'is-accent-violet',
        'is-accent-amber',
        'is-accent-cyan',
        'is-accent-green'
    ];
    var recommendationChangeTimer = null;
    var recommendationSequence = 0;
    var activeRouteName = '';

    /*
     * With JavaScript available, the cards behave as one radio group. Without
     * JavaScript they remain normal links to the relevant troubleshooting area.
     */
    if (routeGrid) {
        routeGrid.setAttribute('role', 'radiogroup');
        routeGrid.setAttribute('aria-labelledby', 'wpacu-help-choose-title');
    }

    routeCards.forEach(function (card, index) {
        card.setAttribute('role', 'radio');
        card.setAttribute('aria-checked', 'false');
        card.setAttribute('tabindex', index === 0 ? '0' : '-1');
    });

    function getRouteCard(routeName) {
        for (var i = 0; i < routeCards.length; i++) {
            if (routeCards[i].getAttribute('data-help-route') === routeName) {
                return routeCards[i];
            }
        }

        return null;
    }

    function getAccentClass(card) {
        if (! card) {
            return 'is-accent-blue';
        }

        for (var i = 0; i < recommendationAccentClasses.length; i++) {
            if (card.classList.contains(recommendationAccentClasses[i])) {
                return recommendationAccentClasses[i];
            }
        }

        return 'is-accent-blue';
    }

    function renderRecommendation(selectedData, selectedCard) {
        recommendationAccentClasses.forEach(function (className) {
            recommendation.classList.remove(className);
        });
        recommendation.classList.add(getAccentClass(selectedCard));

        if (recommendationIconUse && selectedCard) {
            var selectedIconUse = selectedCard.querySelector('.wpacu-help-route-card__icon use');
            var selectedIconHref = selectedIconUse
                ? (selectedIconUse.getAttribute('href') || selectedIconUse.getAttribute('xlink:href'))
                : '';

            if (selectedIconHref) {
                recommendationIconUse.setAttribute('href', selectedIconHref);
            }
        }

        recommendationTitle.textContent = selectedData.title;
        recommendationDescription.textContent = selectedData.description;
        recommendationSteps.innerHTML = '';

        selectedData.steps.forEach(function (step) {
            var item = document.createElement('li');
            item.textContent = step;
            recommendationSteps.appendChild(item);
        });

        recommendationAction.textContent = selectedData.action;
        recommendationAction.setAttribute('href', selectedData.href);
    }

    function finishRecommendationUpdate(sequence, shouldScroll) {
        if (sequence !== recommendationSequence) {
            return;
        }

        recommendation.classList.remove('is-revealing', 'is-changing');
        recommendation.setAttribute('aria-busy', 'false');

        if (shouldScroll) {
            requestFrame(function () {
                scrollRecommendationIntoView(recommendation);
            });
        }
    }

    function selectRoute(routeName, shouldScroll) {
        var selectedData = routeData[routeName];
        var selectedCard = getRouteCard(routeName);

        if (! selectedData || ! recommendation || ! recommendationContent) {
            return;
        }

        routeCards.forEach(function (card) {
            var isSelected = card.getAttribute('data-help-route') === routeName;
            card.classList.toggle('is-selected', isSelected);
            card.setAttribute('aria-checked', isSelected ? 'true' : 'false');
            card.setAttribute('tabindex', isSelected ? '0' : '-1');
        });

        if (activeRouteName === routeName && ! recommendation.hidden) {
            if (shouldScroll) {
                scrollRecommendationIntoView(recommendation);
            }
            return;
        }

        activeRouteName = routeName;
        recommendationSequence += 1;

        var sequence = recommendationSequence;
        var isFirstReveal = recommendation.hidden;

        if (recommendationChangeTimer) {
            window.clearTimeout(recommendationChangeTimer);
            recommendationChangeTimer = null;
        }

        recommendation.setAttribute('aria-busy', 'true');

        if (reducedMotion) {
            renderRecommendation(selectedData, selectedCard);
            recommendation.hidden = false;
            finishRecommendationUpdate(sequence, shouldScroll);
            return;
        }

        if (isFirstReveal) {
            renderRecommendation(selectedData, selectedCard);
            recommendation.classList.add('is-revealing', 'is-changing');
            recommendation.hidden = false;

            /* Establish the hidden start state before transitioning into view. */
            void recommendation.offsetWidth;

            requestFrame(function () {
                finishRecommendationUpdate(sequence, shouldScroll);
            });
            return;
        }

        recommendation.classList.add('is-changing');

        recommendationChangeTimer = window.setTimeout(function () {
            recommendationChangeTimer = null;

            if (sequence !== recommendationSequence) {
                return;
            }

            renderRecommendation(selectedData, selectedCard);

            /* Keep the new copy hidden for one frame, then reveal it smoothly. */
            void recommendation.offsetWidth;

            requestFrame(function () {
                finishRecommendationUpdate(sequence, shouldScroll);
            });
        }, 170);
    }

    routeCards.forEach(function (card) {
        card.addEventListener('click', function (event) {
            var routeName = card.getAttribute('data-help-route');

            if (! routeData[routeName]) {
                return;
            }

            event.preventDefault();
            selectRoute(routeName, true);
        });

        card.addEventListener('keydown', function (event) {
            var key = event.key;
            var currentIndex = routeCards.indexOf(card);
            var nextIndex = currentIndex;

            if (key === ' ' || key === 'Spacebar') {
                event.preventDefault();
                selectRoute(card.getAttribute('data-help-route'), true);
                return;
            }

            if (key === 'ArrowLeft' || key === 'ArrowUp') {
                nextIndex = currentIndex > 0 ? currentIndex - 1 : routeCards.length - 1;
            } else if (key === 'ArrowRight' || key === 'ArrowDown') {
                nextIndex = currentIndex < routeCards.length - 1 ? currentIndex + 1 : 0;
            } else if (key === 'Home') {
                nextIndex = 0;
            } else if (key === 'End') {
                nextIndex = routeCards.length - 1;
            } else {
                return;
            }

            event.preventDefault();

            var nextCard = routeCards[nextIndex];
            var nextRouteName = nextCard.getAttribute('data-help-route');

            nextCard.focus();
            selectRoute(nextRouteName, false);
        });
    });

    var findPathButton = root.querySelector('[data-find-path]');

    if (findPathButton) {
        findPathButton.addEventListener('click', function (event) {
            var chooser = document.getElementById('wpacu-help-choose-path');

            if (! chooser) {
                return;
            }

            event.preventDefault();
            scrollToTarget(chooser, 'wpacu-help-choose-path');
        });
    }

    Array.prototype.slice.call(root.querySelectorAll('a[href^="#wpacu-help-"]')).forEach(function (control) {
        control.addEventListener('click', function (event) {
            if (control.hasAttribute('data-help-route') || control.hasAttribute('data-find-path')) {
                return;
            }

            var hash = control.getAttribute('href');
            var targetId = hash ? hash.slice(1) : '';
            var target = targetId ? document.getElementById(targetId) : null;

            if (! target) {
                return;
            }

            event.preventDefault();
            scrollToTarget(target, targetId);
        });
    });

    var copyToast = root.querySelector('[data-copy-toast]');
    var copyToastTimer = null;
    var copySuccessText = root.getAttribute('data-copy-success-text') || 'Copied';
    var copyErrorText = root.getAttribute('data-copy-error-text') || 'Copy failed';

    function showCopyToast(message, isError) {
        if (! copyToast) {
            return;
        }

        if (copyToastTimer) {
            window.clearTimeout(copyToastTimer);
        }

        copyToast.textContent = message;
        copyToast.classList.toggle('is-error', Boolean(isError));
        copyToast.classList.add('is-visible');

        copyToastTimer = window.setTimeout(function () {
            copyToast.classList.remove('is-visible');
            copyToastTimer = null;
        }, 2200);
    }

    function fallbackCopy(value) {
        var textarea = document.createElement('textarea');
        textarea.value = value;
        textarea.setAttribute('readonly', 'readonly');
        textarea.style.position = 'fixed';
        textarea.style.top = '-9999px';
        textarea.style.left = '-9999px';
        document.body.appendChild(textarea);
        textarea.select();

        var copied = false;

        try {
            copied = document.execCommand('copy');
        } catch (error) {
            copied = false;
        }

        document.body.removeChild(textarea);
        return copied;
    }

    function copyValue(value) {
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            return navigator.clipboard.writeText(value).then(function () {
                return true;
            }).catch(function () {
                return fallbackCopy(value);
            });
        }

        return window.Promise
            ? window.Promise.resolve(fallbackCopy(value))
            : null;
    }

    Array.prototype.slice.call(root.querySelectorAll('[data-copy-value]')).forEach(function (button) {
        button.addEventListener('click', function () {
            var value = button.getAttribute('data-copy-value') || '';

            if (! value) {
                return;
            }

            var result = copyValue(value);

            if (result && typeof result.then === 'function') {
                result.then(function (copied) {
                    showCopyToast(copied ? copySuccessText : copyErrorText, ! copied);
                });
            } else {
                var copiedWithoutPromise = fallbackCopy(value);
                showCopyToast(
                    copiedWithoutPromise ? copySuccessText : copyErrorText,
                    ! copiedWithoutPromise
                );
            }
        });
    });

    function SmoothDetails(details) {
        this.details = details;
        this.summary = details.querySelector('summary');
        this.content = details.querySelector('.wpacu-help-faq__answer');
        this.animation = null;
        this.isClosing = false;
        this.isExpanding = false;

        if (! this.summary || ! this.content) {
            return;
        }

        this.summary.addEventListener('click', this.onClick.bind(this));
    }

    SmoothDetails.prototype.cancelAnimation = function () {
        if (! this.animation) {
            return;
        }

        this.animation.onfinish = null;
        this.animation.oncancel = null;
        this.animation.cancel();
        this.animation = null;
    };

    SmoothDetails.prototype.onClick = function (event) {
        event.preventDefault();

        if ((this.details.open && ! this.isClosing) || this.isExpanding) {
            this.close();
        } else {
            this.open();
        }
    };

    SmoothDetails.prototype.open = function () {
        var self = this;

        accordionControllers.forEach(function (other) {
            if (other !== self && (other.details.open || other.isExpanding)) {
                other.close();
            }
        });

        if (reducedMotion || typeof this.details.animate !== 'function') {
            this.cancelAnimation();
            this.details.open = true;
            this.finish(true);
            return;
        }

        var startHeight = this.details.offsetHeight;

        this.cancelAnimation();
        this.isClosing = false;
        this.isExpanding = true;
        this.details.classList.remove('is-closing');
        this.details.classList.add('is-animating', 'is-expanding');
        this.details.style.height = startHeight + 'px';
        this.details.open = true;

        requestFrame(function () {
            var endHeight = self.summary.offsetHeight + self.content.offsetHeight;

            self.animation = self.details.animate(
                { height: [startHeight + 'px', endHeight + 'px'] },
                { duration: 360, easing: 'cubic-bezier(.22, 1, .36, 1)' }
            );

            self.animation.onfinish = function () {
                self.finish(true);
            };

            self.animation.oncancel = function () {
                self.isExpanding = false;
            };
        });
    };

    SmoothDetails.prototype.close = function () {
        var self = this;

        if (! this.details.open && ! this.isExpanding) {
            return;
        }

        if (reducedMotion || typeof this.details.animate !== 'function') {
            this.cancelAnimation();
            this.details.open = false;
            this.finish(false);
            return;
        }

        var startHeight = this.details.offsetHeight;
        var endHeight = this.summary.offsetHeight;

        this.cancelAnimation();
        this.isClosing = true;
        this.isExpanding = false;
        this.details.classList.remove('is-expanding');
        this.details.classList.add('is-animating', 'is-closing');

        this.animation = this.details.animate(
            { height: [startHeight + 'px', endHeight + 'px'] },
            { duration: 300, easing: 'cubic-bezier(.4, 0, .2, 1)' }
        );

        this.animation.onfinish = function () {
            self.finish(false);
        };

        this.animation.oncancel = function () {
            self.isClosing = false;
        };
    };

    SmoothDetails.prototype.finish = function (isOpen) {
        this.details.open = isOpen;
        this.details.classList.remove('is-animating', 'is-expanding', 'is-closing');
        this.details.style.height = '';
        this.isClosing = false;
        this.isExpanding = false;
        this.animation = null;
    };

    var accordionControllers = Array.prototype.slice
        .call(root.querySelectorAll('[data-accordion-group] details'))
        .map(function (details) {
            return new SmoothDetails(details);
        });
}());
</script>
