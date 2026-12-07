<?php

namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Main;
use WpAssetCleanUpPro\OptimiseAssets\FontsGoogleLocalPro;

/**
 * Pro controls layered onto the common Google Fonts local-hosting card.
 */
class FontsGoogleLocalAdminPro
{
    /**
     * @param array $config
     *
     * @return array
     */
    public static function filterAdminConfig($config)
    {
        $config = is_array($config) ? $config : array();
        $settings = class_exists('WpAssetCleanUp\\Main') && is_array(Main::instance()->settings)
            ? Main::instance()->settings
            : array();

        $config['edition'] = 'pro';
        $config['automaticProcessing'] = ! empty($settings['google_fonts_local_auto_process']);
        $config['automation'] = array(
            'enabled'          => ! empty($settings['google_fonts_local_auto_process']),
            'browserDiscovery' => ! empty($settings['google_fonts_local_browser_discovery']),
            'refreshDays'      => isset($settings['google_fonts_local_refresh_days'])
                ? max(1, min(365, (int) $settings['google_fonts_local_refresh_days']))
                : 30,
            'exceptions'       => isset($settings['google_fonts_local_exceptions']) && is_string($settings['google_fonts_local_exceptions'])
                ? $settings['google_fonts_local_exceptions']
                : '',
            'nextRun'          => function_exists('wp_next_scheduled') ? (int) wp_next_scheduled(FontsGoogleLocalPro::CRON_HOOK) : 0,
        );

        return $config;
    }

    /**
     * @param array  $data
     * @param string $settingsName
     * @param array  $config
     *
     * @return void
     */
    public static function renderSettings($data, $settingsName, $config = array())
    {
        $data = is_array($data) ? $data : array();
        $config = is_array($config) ? $config : array();
        $automation = isset($config['automation']) && is_array($config['automation'])
            ? $config['automation']
            : array();

        $autoProcess = isset($data['google_fonts_local_auto_process'])
            ? (int) $data['google_fonts_local_auto_process']
            : (! empty($automation['enabled']) ? 1 : 0);
        $browserDiscovery = isset($data['google_fonts_local_browser_discovery'])
            ? (int) $data['google_fonts_local_browser_discovery']
            : (! empty($automation['browserDiscovery']) ? 1 : 0);
        $refreshDays = isset($data['google_fonts_local_refresh_days'])
            ? max(1, min(365, (int) $data['google_fonts_local_refresh_days']))
            : (isset($automation['refreshDays']) ? (int) $automation['refreshDays'] : 30);
        $exceptions = isset($data['google_fonts_local_exceptions']) && is_string($data['google_fonts_local_exceptions'])
            ? $data['google_fonts_local_exceptions']
            : (isset($automation['exceptions']) ? (string) $automation['exceptions'] : '');
        ?>
        <div class="wpacu-google-fonts-local-pro" aria-labelledby="wpacuGoogleFontsLocalAutomationTitle">
            <div class="wpacu-google-fonts-local-pro__heading">
                <span class="dashicons dashicons-controls-repeat" aria-hidden="true"></span>
                <div>
                    <h4 id="wpacuGoogleFontsLocalAutomationTitle"><?php esc_html_e('Continuous optimization (Pro)', 'wp-asset-clean-up'); ?></h4>
                    <p><?php esc_html_e('Process new configurations in a bounded WP-Cron queue, retry failures and refresh stale copies without downloading anything during a visitor request.', 'wp-asset-clean-up'); ?></p>
                </div>
            </div>

            <div class="wpacu-google-fonts-local-pro__grid">
                <div class="wpacu-google-fonts-local-pro__control">
                    <input type="hidden" name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_auto_process]" value="0" />
                    <label>
                        <input type="checkbox"
                               name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_auto_process]"
                               value="1" <?php checked($autoProcess, 1); ?> />
                        <span>
                            <strong><?php esc_html_e('Process newly discovered configurations automatically', 'wp-asset-clean-up'); ?></strong>
                            <small><?php esc_html_e('Runs one small background batch at a time and prevents overlapping workers.', 'wp-asset-clean-up'); ?></small>
                        </span>
                    </label>
                </div>

                <div class="wpacu-google-fonts-local-pro__control wpacu-google-fonts-local-pro__browser-discovery">
                    <input type="hidden" name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_browser_discovery]" value="0" />
                    <div class="wpacu-google-fonts-local-pro__browser-discovery-heading">
                        <label>
                            <input type="checkbox"
                                   name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_browser_discovery]"
                                   value="1" <?php checked($browserDiscovery, 1); ?> />
                            <strong><?php esc_html_e('Detect fonts injected later by JavaScript', 'wp-asset-clean-up'); ?></strong>
                        </label>
                        <a class="wpacu-google-fonts-local-action__help"
                           data-wpacu-modal-target="wpacu-google-fonts-browser-discovery-info-target"
                           href="#wpacu-google-fonts-browser-discovery-info"
                           aria-label="<?php esc_attr_e('How does JavaScript font detection work?', 'wp-asset-clean-up'); ?>"><span class="dashicons dashicons-editor-help" aria-hidden="true"></span></a>
                    </div>
                    <small><?php esc_html_e('Find Google Fonts added after the initial page HTML. The check runs for approximately 2% of public browsers; authorized administrators always run the check. No collector is added and no REST request is made while this option is off.', 'wp-asset-clean-up'); ?></small>
                </div>

                <label class="wpacu-google-fonts-local-pro__field">
                    <span><?php esc_html_e('Refresh ready copies every', 'wp-asset-clean-up'); ?></span>
                    <span class="wpacu-google-fonts-local-pro__number">
                        <input type="number"
                               min="1"
                               max="365"
                               step="1"
                               name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_refresh_days]"
                               value="<?php echo esc_attr($refreshDays); ?>" />
                        <span><?php esc_html_e('days', 'wp-asset-clean-up'); ?></span>
                    </span>
                </label>
            </div>

            <label class="wpacu-google-fonts-local-pro__exceptions">
                <span><?php esc_html_e('Exclude from local hosting and automatic processing', 'wp-asset-clean-up'); ?></span>
                <textarea rows="3"
                          name="<?php echo esc_attr($settingsName); ?>[google_fonts_local_exceptions]"
                          placeholder="family=Material+Icons&#10;/icon"><?php echo esc_textarea($exceptions); ?></textarea>
                <small><?php esc_html_e('One literal, case-insensitive URL substring per line. Matching configurations use their original Google Fonts URLs and stay available for manual processing.', 'wp-asset-clean-up'); ?></small>
            </label>
        </div>

        <div id="wpacu-google-fonts-browser-discovery-info" class="wpacu-modal wpacu-bulk-info-modal wpacu-google-fonts-cache-modal" role="dialog" aria-modal="true" aria-labelledby="wpacu-google-fonts-browser-discovery-info-title">
            <div class="wpacu-modal-content wpacu-bulk-info-modal__content wpacu-google-fonts-cache-modal__content">
                <button type="button" class="wpacu-close wpacu-bulk-info-modal__close" aria-label="<?php esc_attr_e('Close', 'wp-asset-clean-up'); ?>">&times;</button>
                <header class="wpacu-bulk-info-modal__header">
                    <span class="wpacu-bulk-info-modal__eyebrow"><?php esc_html_e('Browser-side discovery', 'wp-asset-clean-up'); ?></span>
                    <h2 id="wpacu-google-fonts-browser-discovery-info-title"><?php esc_html_e('Detect Google Fonts added later by JavaScript', 'wp-asset-clean-up'); ?></h2>
                    <p><?php esc_html_e('Catch font stylesheets that do not exist in the initial WordPress HTML and therefore cannot be discovered reliably by PHP alone.', 'wp-asset-clean-up'); ?></p>
                </header>
                <div class="wpacu-bulk-info-modal__body wpacu-google-fonts-cache-modal__body">
                    <section class="wpacu-bulk-info-modal__summary">
                        <span class="wpacu-bulk-info-modal__summary-icon"><span class="dashicons dashicons-visibility" aria-hidden="true"></span></span>
                        <div>
                            <strong><?php esc_html_e('Browser discovery reports the configuration; it does not download fonts during the visitor request', 'wp-asset-clean-up'); ?></strong>
                            <span><?php esc_html_e('The lightweight collector waits until the browser is idle, observes loaded resources and reports at most one previously unknown Google Fonts stylesheet URL.', 'wp-asset-clean-up'); ?></span>
                        </div>
                    </section>

                    <ul>
                        <li><strong><?php esc_html_e('When it helps:', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('a popup, page builder, consent tool, or another delayed component inserts a Google Fonts stylesheet after the page has loaded.', 'wp-asset-clean-up'); ?></li>
                        <li><strong><?php esc_html_e('Processing flow:', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('Browser → REST report → Pending → Ready. A background queue later downloads and validates the complete local copy.', 'wp-asset-clean-up'); ?></li>
                        <li><strong><?php esc_html_e('Visitor impact:', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('The collector is opt-in and runs for approximately 2% of public browsers, with each browser selection kept for seven days from selection. Authorized administrators bypass sampling for immediate testing. Browsers outside the sample stop before observing resources or making a REST request.', 'wp-asset-clean-up'); ?></li>
                        <li><strong><?php esc_html_e('Duplicate protection:', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('Known configurations and URLs already reported by that browser are skipped. The endpoint also validates the exact Google host, a short-lived token, the site origin, and a rate limit.', 'wp-asset-clean-up'); ?></li>
                        <li><strong><?php esc_html_e('First encounter:', 'wp-asset-clean-up'); ?></strong> <?php esc_html_e('The first encounter can still use Google. Replacement begins only after every required local CSS and font file has been downloaded, validated, and marked Ready.', 'wp-asset-clean-up'); ?></li>
                    </ul>

                    <section class="wpacu-google-fonts-cache-modal__replacement">
                        <h3><?php esc_html_e('What changes after the local copy is ready', 'wp-asset-clean-up'); ?></h3>
                        <p><?php esc_html_e('The JavaScript remains in place; only the stylesheet URL is replaced. The paths below are representative examples.', 'wp-asset-clean-up'); ?></p>
                        <div class="wpacu-google-fonts-cache-modal__code-comparison">
                            <div class="wpacu-google-fonts-cache-modal__code-example is-before">
                                <strong><?php esc_html_e('Before', 'wp-asset-clean-up'); ?></strong>
                                <code>link.href = '<span class="wpacu-google-fonts-cache-modal__changed-url is-remote">https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700</span>';</code>
                            </div>
                            <div class="wpacu-google-fonts-cache-modal__code-example is-after">
                                <strong><?php esc_html_e('After', 'wp-asset-clean-up'); ?></strong>
                                <code>link.href = '<span class="wpacu-google-fonts-cache-modal__changed-url is-local">/wp-content/uploads/asset-cleanup/one/google-fonts/css/open-sans-400-700.css</span>';</code>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
        <?php
    }
}
