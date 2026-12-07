<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Misc;

/** Licensed release rollback. All hooks, UI, API calls and installation live here. */
final class RollbackPro
{
    /**
     * @var string
     */
    private $targetVersion = '';
    /**
     * @var
     */
    private $updateOffer;

    /**
     * @return void
     */
    public function init()
    {
        add_action('admin_menu',                                              array($this, 'registerPage'), 20);
        add_action('network_admin_menu',                                      array($this, 'registerPage'));
        add_action('admin_head',                                              array($this, 'preloadSpinner'));

        add_filter('plugin_action_links_' . WPACU_PLUGIN_BASE,                array($this, 'actionLink'), 20);
        add_filter('network_admin_plugin_action_links_' . WPACU_PLUGIN_BASE,  array($this, 'actionLink'), 20);

        add_filter('wpacu_internal_tools_sections',                           array($this, 'toolsSections'));
        add_action('wpacu_internal_tools_navigation',                         array($this, 'toolsTab'));
        add_action('wpacu_internal_tools_content',                            array($this, 'toolsContent'));
    }

    /**
     * @return bool
     */
    private function allowed()
    {
        return is_user_logged_in() && current_user_can('update_plugins') && ( ! is_multisite() || is_network_admin() );
    }

    /** Warm both WordPress spinner sizes before a hidden spinner becomes visible. */
    public function preloadSpinner()
    {
        if ( ! $this->allowed() || ! isset($_GET['page']) || $_GET['page'] !== WPACU_PLUGIN_ID . '_tools') {
            return;
        }

        $isRollback = isset($_GET['wpacu_for']) && $_GET['wpacu_for'] === 'rollback';
        if ( ! $isRollback && ! is_network_admin() && \WpAssetCleanUp\Menu::userCanAccessPlugin()) {
            return;
        }

        foreach (array('spinner.gif', 'spinner-2x.gif') as $image) {
            echo '<link rel="preload" as="image" href="' . esc_url(admin_url('images/' . $image)) . '">' . "\n";
        }
    }

    /**
     * @return string
     */
    private function pageUrl()
    {
        return self_admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_tools&wpacu_for=rollback');
    }

    /**
     * @return void
     */
    public function registerPage()
    {
        // The regular plugin menu already registers Tools for plugin managers.
        // Keep a hidden route for Network Admin and users who can update plugins only.
        if ($this->allowed() && (is_network_admin() || ! \WpAssetCleanUp\Menu::userCanAccessPlugin())) {
            add_submenu_page('', __('Asset CleanUp Pro — Tools', 'wp-asset-clean-up-pro'), __('Tools', 'wp-asset-clean-up-pro'), 'update_plugins', WPACU_PLUGIN_ID . '_tools', array($this, 'renderToolsPage'));
        }
    }

    /** Render only rollback on the fallback Tools route. */
    public function renderToolsPage()
    {
        if ( ! $this->allowed()) {
            wp_die(esc_html__('You do not have permission to update plugins.', 'wp-asset-clean-up-pro'), '', array('response' => 403));
        }

        $tools = new \WpAssetCleanUp\Admin\Tools();
        $tools->wpacuFor = 'rollback';
        $tools->toolsPage();
    }

    /**
     * @param $links
     *
     * @return mixed
     */
    public function actionLink($links)
    {
        if ($this->allowed()) {
            $links['rollback'] = '<a href="' . esc_url($this->pageUrl()) . '">' . esc_html__('Rollback', 'wp-asset-clean-up-pro') . '</a>';
        }
        return $links;
    }

    /**
     * @param array $sections
     * @return array
     */
    public function toolsSections($sections)
    {
        $sections[] = 'rollback';
        return $sections;
    }

    /** @param string $section */
    public function toolsTab($section)
    {
        if ( ! $this->allowed()) {
            return;
        }

        $active = $section === 'rollback';
        echo '<a href="' . esc_url($this->pageUrl()) . '" class="wpacu-nav-tab wpacu-tools-nav__rollback' . ($active ? ' wpacu-nav-tab-active' : '') . '"' . ($active ? ' aria-current="page"' : '') . '><span class="dashicons dashicons-backup" aria-hidden="true"></span><span>' . esc_html__('Rollback', 'wp-asset-clean-up-pro') . '</span></a>';
    }

    /** @param string $section */
    public function toolsContent($section)
    {
        if ($section === 'rollback') {
            $this->renderPage();
        }
    }

    /**
     * @return mixed|string
     */
    private function installedVersion()
    {
        if ( ! function_exists('get_plugin_data') ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }
        $data = get_plugin_data(WPACU_PLUGIN_FILE, false, false);
        return isset($data['Version']) && $this->validVersion($data['Version']) ? $data['Version'] : '';
    }

    /**
     * @param $version
     *
     * @return bool
     */
    private function validVersion($version)
    {
        return is_string($version) && strlen($version) <= 40 && (bool)preg_match('/^\d+(?:\.\d+){1,5}$/D', $version);
    }

    /**
     * @return string
     */
    private function cacheKey()
    {
        return 'wpacu_rollback_' . hash('sha256', (string)get_option(WPACU_PLUGIN_ID . '_pro_license_key', '') . '|' . home_url() . '|' . $this->installedVersion());
    }

    /**
     * Clear the release list cached for this site's current license and version.
     *
     * @return void
     */
    public function clearVersionsCache()
    {
        delete_transient($this->cacheKey());
    }

    /**
     * @return array|mixed|\WP_Error
     */
    public function getVersions()
    {
        if ( ! $this->allowed()) {
            return new \WP_Error('forbidden', __('You do not have permission to update plugins.', 'wp-asset-clean-up-pro'));
        }

        if ( ! trim((string)get_option(WPACU_PLUGIN_ID . '_pro_license_key', '')) ) {
            return new \WP_Error('license_required', __('Enter your genuine license key on the License page to use rollback.', 'wp-asset-clean-up-pro'));
        }

        $key    = $this->cacheKey();
        $cached = get_transient($key);

        if ($cached !== false) {
            return $cached;
        }

        $result = $this->apiRequest('wpacu_rollback_versions');

        if ( ! is_wp_error($result)) {
            if ( ! isset($result['versions'], $result['latest_version'], $result['license_status']) || ! is_array($result['versions'])
                || count($result['versions']) > 3 || ! $this->validVersion($result['latest_version'])
                || ! in_array($result['license_status'], array('valid', 'expired'), true)) {
                $result = $this->responseError();
            } else {
                foreach ($result['versions'] as $record) {
                    if ( ! is_array($record) || ! isset($record['version'], $record['release_date']) || ! $this->validVersion($record['version'])
                        || ! is_string($record['release_date']) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $record['release_date'])
                        || ! version_compare($record['version'], $this->installedVersion(), '<')) {
                        $result = $this->responseError();
                        break;
                    }
                }
            }
        }

        set_transient($key, $result, is_wp_error($result) ? 60 : 600);

        return $result;
    }

    /**
     * @param $action
     * @param $target
     *
     * @return array|\WP_Error
     */
    private function apiRequest($action, $target = '')
    {
        $key = trim((string)get_option(WPACU_PLUGIN_ID . '_pro_license_key', ''));

        if ( ! preg_match('/^[a-zA-Z0-9_-]{8,128}$/D', $key)) {
            return new \WP_Error('license_required', __('A genuine license key is required for rollback.', 'wp-asset-clean-up-pro'));
        }

        $endpoint = defined('WPACU_PRO_PLUGIN_STORE_URL') ? rtrim(WPACU_PRO_PLUGIN_STORE_URL, '/') . '/' : 'https://www.gabelivan.com/';

        if (wp_parse_url($endpoint, PHP_URL_SCHEME) !== 'https') {
            return new \WP_Error('insecure_endpoint', __('The rollback service requires HTTPS.', 'wp-asset-clean-up-pro'));
        }

        $body = array('edd_action' => $action, 'license' => $key, 'item_id' => '17193', 'url' => home_url(), 'installed_version' => $this->installedVersion());

        if ($target !== '') {
            $body['target_version'] = $target;
        }

        $response = wp_safe_remote_post($endpoint, array('timeout' => 20, 'redirection' => 0, 'sslverify' => true, 'limit_response_size' => 65536, 'body' => $body));

        if (is_wp_error($response)) {
            return new \WP_Error('connection_failed', __('The rollback service could not be reached. Please try again shortly.', 'wp-asset-clean-up-pro'));
        }

        $decoded = json_decode(wp_remote_retrieve_body($response), true);

        if (wp_remote_retrieve_response_code($response) !== 200 || ! is_array($decoded) || empty($decoded['success'])) {
            $message = is_array($decoded) && isset($decoded['message']) && is_string($decoded['message']) ? $decoded['message'] : __('The rollback service is unavailable. Please try again shortly.', 'wp-asset-clean-up-pro');
            return new \WP_Error('rollback_unavailable', $message);
        }

        return isset($decoded['data']) && is_array($decoded['data']) ? $decoded['data'] : $this->responseError();
    }

    /**
     * @return \WP_Error
     */
    private function responseError()
    {
        return new \WP_Error('invalid_response', __('The rollback service returned an invalid response. No files were changed.', 'wp-asset-clean-up-pro'));
    }

    /**
     * @return void
     */
    public function renderPage()
    {
        if ( ! $this->allowed()) {
            wp_die(esc_html__('You do not have permission to update plugins.', 'wp-asset-clean-up-pro'), '', array('response' => 403));
        }

        echo '<div class="wpacu-rollback-panel">';

        $installed = $this->installedVersion();

        echo '<div class="wpacu-rollback-intro wpacu-tools-intro">';
        echo '<span class="dashicons dashicons-backup" aria-hidden="true"></span><div>';
        echo '<h2>' . esc_html__('Restore a previous version', 'wp-asset-clean-up-pro') . '</h2>';
        echo '<p>' . esc_html__('Installed version:', 'wp-asset-clean-up-pro') . ' <strong>' . esc_html($installed) . '</strong></p>';
        echo '<p>' . esc_html__('Choose an earlier release if you experienced a problem after updating. Keep a current site backup before proceeding.', 'wp-asset-clean-up-pro') . '</p>';
        echo '</div></div>';

        global $wp_version;

        if (version_compare($wp_version, '6.3', '<')) {
            $this->notice(__('Rollback requires WordPress 6.3 or newer for its installation backup support.', 'wp-asset-clean-up-pro'));
            echo '</div>';
            return;
        }

        $isPost = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
        $step = $isPost && isset($_POST['rollback_step']) && is_string($_POST['rollback_step']) ? $_POST['rollback_step'] : '';
        $target = $isPost && isset($_POST['target_version']) && is_string($_POST['target_version']) ? wp_unslash($_POST['target_version']) : '';

        if ($step === 'run') {
            if ( ! $this->validVersion($target)) {
                wp_die('Invalid rollback version.', '', array('response' => 400));
            }

            check_admin_referer('wpacu_rollback_run_' . $installed . '_' . $target, Misc::getPostNonceFieldName('wpacu_rollback_run_nonce'));

            if ( ! isset($_POST['confirm_rollback']) || $_POST['confirm_rollback'] !== '1') {
                wp_die('Please confirm the rollback.', '', array('response' => 400));
            }

            $result = $this->runRollback($target, isset($_POST['disable_auto_updates']) && $_POST['disable_auto_updates'] === '1');

            if (is_wp_error($result)) {
                $this->notice($result->get_error_message());
            } else {
                $this->notice(sprintf(__('Asset CleanUp Pro was rolled back to version %s. Your settings were preserved.', 'wp-asset-clean-up-pro'), $target), true);
                echo '<p>' . esc_html__('Older releases may not include this rollback screen. Use the Plugins page to manage the installed version.', 'wp-asset-clean-up-pro') . '</p>';
            }

            echo '<p><a class="button button-primary" href="' . esc_url(self_admin_url('plugins.php')) . '">' . esc_html__('Return to Plugins', 'wp-asset-clean-up-pro') . '</a></p></div>';

            return;
        }

        if ($step === 'refresh' || $step === 'review') {
            $nonceField = $step === 'refresh' ? 'wpacu_rollback_refresh_nonce' : 'wpacu_rollback_review_nonce';
            check_admin_referer('wpacu_rollback_select', Misc::getPostNonceFieldName($nonceField));

            if ($step === 'refresh') {
                $this->clearVersionsCache();
            }
        }

        $catalog = $this->getVersions();

        if (is_wp_error($catalog)) {
            $this->notice($catalog->get_error_message());
            echo '</div>';
            return;
        }

        if ($catalog['license_status'] === 'expired') {
            echo '<div class="notice notice-warning inline"><p>' . esc_html__('Your license has expired. Only eligible releases published on or before its expiration date are available.', 'wp-asset-clean-up-pro') . '</p></div>';
        }

        if ($step === 'review') {
            $found = false;

            foreach ($catalog['versions'] as $record) {
                if ($record['version'] === $target) {
                    $found = true;
                    break;
                }
            }

            if ( ! $found) {
                $this->notice(__('The selected version is no longer available. Refresh the list and try again.', 'wp-asset-clean-up-pro'));
            } else {
                echo '<h2>' . esc_html(sprintf(__('Confirm rollback: %1$s → %2$s', 'wp-asset-clean-up-pro'), $installed, $target)) . '</h2>';
                echo '<p>' . esc_html__('This replaces the plugin files and keeps your settings. Check that the older release supports the features and settings you use.', 'wp-asset-clean-up-pro') . '</p>';
                echo '<form method="post" action="' . esc_url($this->pageUrl()) . '" id="wpacu-rollback-confirm">';

                wp_nonce_field('wpacu_rollback_run_' . $installed . '_' . $target, 'wpacu_rollback_run_nonce');

                echo '<input type="hidden" name="rollback_step" value="run"><input type="hidden" name="target_version" value="' . esc_attr($target) . '">';
                echo '<p><label><input type="checkbox" name="confirm_rollback" value="1" required> ' . esc_html(sprintf(__('I confirm that I want to install version %s.', 'wp-asset-clean-up-pro'), $target)) . '</label></p>';
                echo '<p><label><input type="checkbox" name="disable_auto_updates" value="1" checked> ' . esc_html__('Disable WordPress automatic updates for Asset CleanUp Pro to keep this version installed.', 'wp-asset-clean-up-pro') . '</label></p>';

                echo '<div class="wpacu-rollback-actions">';
                submit_button(sprintf(__('Roll back to version %s', 'wp-asset-clean-up-pro'), $target), 'primary', 'submit', false);
                echo '<span class="spinner" aria-hidden="true"></span></div>';

                echo '<p role="status" id="wpacu-rollback-progress"></p></form>';
                echo '<p><a href="' . esc_url($this->pageUrl()) . '">' . esc_html__('Cancel', 'wp-asset-clean-up-pro') . '</a></p>';

                $progress = wp_json_encode(__('Installing the selected version. Please keep this page open…', 'wp-asset-clean-up-pro'));

                echo '<script>
                    document.getElementById("wpacu-rollback-confirm").addEventListener("submit", function () {
                        var button = this.querySelector("input[type=submit]");
                        button.value += "…";
                        button.disabled = true;
                        this.setAttribute("aria-busy", "true");
                        this.querySelector(".spinner").classList.add("is-active");
                        document.getElementById("wpacu-rollback-progress").textContent = ' . $progress . ';
                    });
                </script></div>';

                return;
            }
        }

        if (empty($catalog['versions'])) {
            echo '<p>' . esc_html__('No eligible rollback versions are available for this license and installed version.', 'wp-asset-clean-up-pro') . '</p>';
        } else {
            echo '<form id="wpacu-rollback-select" method="post" action="' . esc_url($this->pageUrl()) . '">';

                wp_nonce_field('wpacu_rollback_select', 'wpacu_rollback_review_nonce');

                echo '<input type="hidden" name="rollback_step" value="review"><p><label for="wpacu-rollback-version">' . esc_html__('Version to restore', 'wp-asset-clean-up-pro') . '</label></p>';
                echo '<select id="wpacu-rollback-version" name="target_version" required><option value="">' . esc_html__('Select a version…', 'wp-asset-clean-up-pro') . '</option>';

                foreach ($catalog['versions'] as $record) {
                    $releaseDate = \DateTimeImmutable::createFromFormat('!Y-m-d', $record['release_date'], new \DateTimeZone('UTC'));
                    $releaseLabel = $releaseDate ? wp_date('j F Y', $releaseDate->getTimestamp(), new \DateTimeZone('UTC')) : $record['release_date'];
                    echo '<option value="' . esc_attr($record['version']) . '">' . esc_html($record['version'] . ' — ' . $releaseLabel) . '</option>';
                }

                echo '</select>';

            echo '</form>';
        }

        echo '<div class="wpacu-rollback-actions">';
        if ( ! empty($catalog['versions'])) {
            submit_button(__('Review rollback', 'wp-asset-clean-up-pro'), 'primary', 'submit', false, array('form' => 'wpacu-rollback-select'));
            echo '<span id="wpacu-rollback-select-spinner" class="spinner" aria-hidden="true" hidden></span>';
        }

        echo '<form id="wpacu-rollback-refresh" method="post" action="' . esc_url($this->pageUrl()) . '">';
            wp_nonce_field('wpacu_rollback_select', 'wpacu_rollback_refresh_nonce');
            echo '<input type="hidden" name="rollback_step" value="refresh">';
            submit_button(__('Refresh versions', 'wp-asset-clean-up-pro'), 'secondary', 'submit', false);
        echo '</form>';
        echo '</div>';

        if ( ! empty($catalog['versions'])) {
            echo '<script>
                document.getElementById("wpacu-rollback-select").addEventListener("submit", function () {
                    var button = this.elements.namedItem("submit");
                    var spinner = document.getElementById("wpacu-rollback-select-spinner");
                    button.value += "…";
                    button.disabled = true;
                    document.getElementById("wpacu-rollback-refresh").elements.namedItem("submit").disabled = true;
                    this.setAttribute("aria-busy", "true");
                    spinner.hidden = false;
                    spinner.classList.add("is-active");
                });
            </script>';
        }

        echo '</div>';
    }

    /**
     * @param $message
     * @param $success
     *
     * @return void
     */
    private function notice($message, $success = false)
    {
        echo '<div class="notice ' . ($success ? 'notice-success' : 'notice-error') . ' inline"><p>' . esc_html($message) . '</p></div>';
    }

    /** Called only after the version-bound confirmation nonce has passed in renderPage(). */
    public function runRollback($target, $disableAutoUpdates)
    {
        global $wp_version;
        if ( ! $this->allowed()) {
            return new \WP_Error('forbidden', __('You do not have permission to update plugins.', 'wp-asset-clean-up-pro'));
        }
        if (WPACU_PLUGIN_BASE !== 'wp-asset-clean-up-pro/wpacu.php') {
            return new \WP_Error('renamed_plugin', __('Rollback requires the standard wp-asset-clean-up-pro plugin directory. Restore that directory name before using rollback.', 'wp-asset-clean-up-pro'));
        }
        $installed = $this->installedVersion();
        if ( ! $this->validVersion($target) || ! $this->validVersion($installed) || ! version_compare($target, $installed, '<')) {
            return new \WP_Error('invalid_target', __('Select an earlier plugin version.', 'wp-asset-clean-up-pro'));
        }
        if (version_compare($wp_version, '6.3', '<')) {
            return new \WP_Error('unsupported_wordpress', __('Rollback requires WordPress 6.3 or newer.', 'wp-asset-clean-up-pro'));
        }
        // Never reuse a package URL or authorization from the catalog cache.
        $package = $this->apiRequest('wpacu_rollback_package', $target);
        if (is_wp_error($package)) {
            return $package;
        }
        if ( ! isset($package['version'], $package['download_url']) || $package['version'] !== $target || ! $this->validPackageUrl($package['download_url'])) {
            return $this->responseError();
        }
        if ( ! class_exists('Plugin_Upgrader')) {
            require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
        }
        if ( ! \WP_Upgrader::create_lock('wpacu_rollback', 300)) {
            return new \WP_Error('rollback_locked', __('Another rollback is running. Please try again shortly.', 'wp-asset-clean-up-pro'));
        }
        if ( ! \WP_Upgrader::create_lock('auto_updater', 300)) {
            \WP_Upgrader::release_lock('wpacu_rollback');
            return new \WP_Error('update_locked', __('An automatic update is running. Please wait for it to finish.', 'wp-asset-clean-up-pro'));
        }

        $cacheKey = $this->cacheKey();
        $this->targetVersion = $target;
        $this->updateOffer = (object)array('slug' => 'wp-asset-clean-up-pro', 'plugin' => WPACU_PLUGIN_BASE, 'new_version' => $target, 'package' => $package['download_url']);
        add_filter('pre_site_transient_update_plugins', array($this, 'rollbackOffer'), PHP_INT_MAX);
        add_filter('upgrader_source_selection', array($this, 'validatePackage'), 20, 4);
        try {
            // The native single-item bulk path preserves the activation state and uses
            // WordPress temporary backups to restore files if installation fails.
            $skin = new \WP_Ajax_Upgrader_Skin();
            $upgrader = new \Plugin_Upgrader($skin);
            $results = $upgrader->bulk_upgrade(array(WPACU_PLUGIN_BASE), array('clear_update_cache' => true));
            $result = is_array($results) && isset($results[WPACU_PLUGIN_BASE]) ? $results[WPACU_PLUGIN_BASE] : false;
            if (is_wp_error($result)) {
                return $result;
            }
            if ( ! $result) {
                return new \WP_Error('rollback_failed', __('Rollback did not complete. Check filesystem permissions and available disk space, then try again.', 'wp-asset-clean-up-pro'));
            }
            if ($this->installedVersion() !== $target) {
                return new \WP_Error('version_mismatch', __('The installed version could not be verified. Check the Plugins page before continuing.', 'wp-asset-clean-up-pro'));
            }
            if ($disableAutoUpdates) {
                $updates = (array)get_site_option('auto_update_plugins', array());
                update_site_option('auto_update_plugins', array_values(array_diff($updates, array(WPACU_PLUGIN_BASE))));
            }
            delete_transient($cacheKey);
            return true;
        } finally {
            remove_filter('pre_site_transient_update_plugins', array($this, 'rollbackOffer'), PHP_INT_MAX);
            remove_filter('upgrader_source_selection', array($this, 'validatePackage'), 20);
            $this->targetVersion = '';
            $this->updateOffer = null;
            \WP_Upgrader::release_lock('auto_updater');
            \WP_Upgrader::release_lock('wpacu_rollback');
        }
    }

    /**
     * @param $transient
     *
     * @return mixed|\stdClass
     */
    public function rollbackOffer($transient)
    {
        $transient = is_object($transient) ? clone $transient : new \stdClass();
        $transient->response = isset($transient->response) && is_array($transient->response) ? $transient->response : array();
        $transient->response[WPACU_PLUGIN_BASE] = $this->updateOffer;
        return $transient;
    }

    /**
     * @param $url
     *
     * @return bool
     */
    private function validPackageUrl($url)
    {
        if ( ! is_string($url)) {
            return false;
        }
        $parts = wp_parse_url($url);
        return is_array($parts) && isset($parts['scheme'], $parts['host']) && $parts['scheme'] === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['fragment'])
            && (!isset($parts['port']) || $parts['port'] === 443)
            && (bool)preg_match('/(?:^|\.)s3(?:[.-][a-z0-9-]+)?\.amazonaws\.com$/D', strtolower($parts['host']));
    }

    /** Validate the extracted package before WordPress moves or deletes installed files. */
    public function validatePackage($source, $remoteSource, $upgrader, $extra)
    {
        if (is_wp_error($source) || ! isset($extra['plugin']) || $extra['plugin'] !== WPACU_PLUGIN_BASE) {
            return $source;
        }
        global $wp_filesystem, $wp_version;
        if (basename(rtrim($source, '/\\')) !== 'wp-asset-clean-up-pro' || ! $this->validVersion($this->targetVersion)) {
            return new \WP_Error('wrong_package', __('The downloaded archive is not the expected Asset CleanUp Pro package.', 'wp-asset-clean-up-pro'));
        }
        $body = $wp_filesystem->get_contents(rtrim($source, '/\\') . '/wpacu.php');
        if ( ! is_string($body)) {
            return new \WP_Error('wrong_package', __('The downloaded archive has no readable plugin entry point.', 'wp-asset-clean-up-pro'));
        }
        $headers = array();
        foreach (array('Plugin Name', 'Version', 'Requires PHP', 'Requires at least') as $name) {
            preg_match('/^[ \t\/*#@]*' . preg_quote($name, '/') . ':(.*)$/mi', substr($body, 0, 8192), $matches);
            $headers[$name] = isset($matches[1]) ? trim(preg_replace('/\s*(?:\*\/|\?>).*/', '', $matches[1])) : '';
        }
        if (strpos($headers['Plugin Name'], 'Asset CleanUp Pro') !== 0 || $headers['Version'] !== $this->targetVersion) {
            return new \WP_Error('wrong_package', __('The downloaded plugin identity or version does not match your selection.', 'wp-asset-clean-up-pro'));
        }
        if (($headers['Requires PHP'] !== '' && version_compare(PHP_VERSION, $headers['Requires PHP'], '<'))
            || ($headers['Requires at least'] !== '' && version_compare($wp_version, $headers['Requires at least'], '<'))) {
            return new \WP_Error('incompatible_package', __('The selected release requires a newer PHP or WordPress version.', 'wp-asset-clean-up-pro'));
        }
        return $source;
    }
}
