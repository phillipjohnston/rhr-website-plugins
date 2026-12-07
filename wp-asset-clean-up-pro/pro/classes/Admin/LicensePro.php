<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\MainAdmin;
use WpAssetCleanUp\Admin\SiteOptionLock;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;

/**
 * Class LicenseAdminPro
 * @package WpAssetCleanUpPro
 */
class LicensePro
{
    /** Development-only switch. Keep false in production. */
    const DEBUG_SIMULATE_LICENSE_CONNECTION_ERROR = false;

	/**
	 * Register license actions and local license information maintenance.
	 *
	 * @return void
	 */
	public function registerHooks()
	{
        LicenseInfoPro::registerHooks();
        add_filter('wpacu_internal_license_removal_guard', static function() {
            $guard = LicenseStatePro::acquire(LicenseStatePro::readKey());
            return $guard && $guard->invalidate() ? $guard : false;
        });

		add_action('admin_init',          array($this, 'activateLicense'));
		add_action('admin_init',          array($this, 'markLicenseAsActive'));
		add_action('admin_init',          array($this, 'deactivateLicense'));
		add_action('wpacu_admin_notices', array($this, 'adminNotices'));
        add_action('wpacu_admin_notices', array($this, 'localRemovalForm'), 20);
        add_action('admin_post_wpacu_remove_local_license', array($this, 'removeLocalLicense'));

		// In the plugins page, make sure to explain that the license has to be added and activated to qualify for Dashboard updates
		add_action('in_plugin_update_message-'.plugin_basename(WPACU_PLUGIN_FILE), array($this, 'licenseNotActivated'), 10, 2);

		add_action('admin_footer', array($this, 'getLicenseInfoScripts'));

	    add_action('wp_ajax_'.WPACU_PLUGIN_ID.'_get_license_info', array($this, 'ajaxGetLicenseInfo'));
	}

    /**
     * Render all forms for the license identity shown on this page.
     *
     * @return void
     */
	public function licensePage()
	{
        $state = LicenseStatePro::displayState();

        $data = array(
            'license_state' => $state,
            'license'       => $state ? $state['option_value'] : '',
            'status'        => get_option(WPACU_PLUGIN_ID . '_pro_license_status')
        );

		MainAdmin::instance()->parseTemplate('admin-page-license', $data, true);
	}

	/**
     * Activate the submitted license and remember its verified plan.
     *
     * @noinspection PhpUndefinedVariableInspection
     * @return void
     */
	public function activateLicense()
	{
		// listen for our activate button to be clicked
		if ( ! isset( $_POST['wpacu_license_activate'] ) ) {
			return;
		}

        $licenseData = null; // default
        $storedKey   = $this->submittedLicenseState('activate', WPACU_PLUGIN_ID . '_pro_nonce');

		// retrieve the license from the input
        $licenseKeyInputName = WPACU_PLUGIN_ID . '_pro_license_key';
		$licenseKeyValue = (isset($_POST[$licenseKeyInputName]) && trim($_POST[$licenseKeyInputName]) !== '') ? trim(sanitize_text_field($_POST[$licenseKeyInputName])) : '';

		// data to send in our API request
		$apiParams = array(
			'edd_action'      => 'activate_license',
			'activation_type' => 'manual',
			'license'         => $licenseKeyValue,
			'item_id'         => WPACU_PRO_PLUGIN_STORE_ITEM_ID, // The ID of the item in EDD Store
			'url'             => home_url()
		);

		// Call the custom API.
		$response = self::licenseApiRequest(
			WPACU_PRO_PLUGIN_STORE_LICENSE_ACTION_URL,
			array(
				'timeout' => 15,
				'body'    => $apiParams
			),
			'activate_license'
		);

        $licenseWrite = $this->beginManualLicenseWrite($storedKey);

		// make sure the response came back okay
		if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
            $message = '';

            if ( is_wp_error($response) ) {
                self::storeLicenseConnectionErrorReport($response, 'activate_license');
                $message = __('The license server could not be reached securely. Please copy the technical report shown below and send it to support.', 'wp-asset-clean-up');
            } else {
                // $response is array here (wp_remote_post success but non-200 code)
                $code   = (int) wp_remote_retrieve_response_code($response);
                $reason = wp_remote_retrieve_response_message($response);
                $reason = is_string($reason) ? sanitize_text_field($reason) : '';

                // Keep it user-friendly; include details only if available
                $message = __( 'An error occurred, please try again.', 'wp-asset-clean-up' );

                if ( $code ) {
                    $message .= ' (HTTP ' . $code . ( $reason !== '' ? ' - ' . $reason : '' ) . ')';
                }
            }

            // Check if anything passed on a message constituting a failure
            if ( $message ) {
                unset($licenseWrite);
                wp_redirect(add_query_arg(
                    array( 'wpacu_pro_activation' => 'false', 'message' => urlencode( $message ) ),
                    esc_url( admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license' ) )
                ));
                exit();
            }
		} else {
			$licenseData = json_decode(wp_remote_retrieve_body($response));

			if (isset($licenseData->error, $licenseData->upgrades_output) && $licenseData->error === 'no_activations_left') {
                $upgradesOutput = self::sanitizeRemoteUpgradeHtml($licenseData->upgrades_output);

                if ($upgradesOutput !== '') {
                    set_transient(WPACU_PLUGIN_ID . '_no_activations_left_upgrades_output', $upgradesOutput, 30);
                }
            }

			if (isset($licenseData->success, $licenseData->error) && false === $licenseData->success) {
				switch ($licenseData->error) {
					case 'expired':
                        $this->invalidateLicenseState($licenseWrite);
					    $dateFormatted = date_i18n( get_option( 'date_format' ), strtotime( $licenseData->expires, current_time( 'timestamp' ) ) );
					    $licenseRenewalUrl = self::generateRenewalLink($licenseKeyValue, $licenseData);

						$message = 'expired';
					    $messageToPrint = sprintf(
							__('The license key you submitted expired on %s. %s %sRenew it now (%s off)%s', 'wp-asset-clean-up'),
							$dateFormatted,
                            '&nbsp;<span style="color: green;" class="dashicons dashicons-update"></span>',
                            '<a target="_blank" style="font-weight: bold; color: green;" href="'.$licenseRenewalUrl.'">',
                            '15%',
                            '</a>'
						);

					    set_transient(WPACU_PLUGIN_ID . '_license_activation_failed_msg', $messageToPrint);

						Misc::addUpdateOption( WPACU_PLUGIN_ID . '_pro_license_key', $licenseKeyValue);
						Misc::addUpdateOption( WPACU_PLUGIN_ID . '_pro_license_status', 'expired');
                        LicenseInfoPro::remember($licenseKeyValue, $licenseData);
						break;

					case 'revoked':
						$message = esc_html__('Your license key has been disabled.', 'wp-asset-clean-up');
						break;

					case 'missing':
						$message = esc_html__('The license you submitted is invalid. Please update your license key with the one you received in your purchase email receipt and then activate it.', 'wp-asset-clean-up');
						break;

					case 'invalid':
					case 'site_inactive' :
						$message = esc_html__('Your license is not active for this URL.', 'wp-asset-clean-up');
						break;

					case 'item_name_mismatch':
						$message = sprintf(esc_html__('This appears to be an invalid license key for %s.', 'wp-asset-clean-up'), WPACU_PRO_PLUGIN_STORE_ITEM_NAME);
						break;

					case 'no_activations_left':
						$message = esc_html__('Your license key has reached its activation limit.', 'wp-asset-clean-up') . ' '.
						           esc_html__('You can increase the limit by upgrading the license type.', 'wp-asset-clean-up');
						break;

					default:
						$message = esc_html__('An error occurred, please try again.', 'wp-asset-clean-up');
						break;
				}

                // Check if anything passed on a message constituting a failure
                unset($licenseWrite);
                wp_redirect(add_query_arg(
                    array( 'wpacu_pro_activation' => 'false', 'message' => urlencode( $message ) ),
                    esc_url( admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license' ) )
                ));
                exit();
			}
		}

        if ($licenseData->license === 'valid') {
            $this->invalidateLicenseState($licenseWrite);
        }

		// $licenseData->license will be either "valid" or "invalid"
		Misc::addUpdateOption( WPACU_PLUGIN_ID . '_pro_license_status', $licenseData->license);

		$baseUrl = esc_url(admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license'));

		if ($licenseData->license === 'valid') {
			Misc::addUpdateOption( WPACU_PLUGIN_ID . '_pro_license_key', $licenseKeyValue);
			Misc::addUpdateOption( WPACU_PLUGIN_ID . '_pro_license_status', $licenseData->license);
            LicenseInfoPro::remember($licenseKeyValue, $licenseData);
		    $redirect = add_query_arg(array('wpacu_pro_activation' => 'true'), $baseUrl);
		    set_transient(WPACU_PLUGIN_ID . '_license_just_activated', true, 30);
		} else {
		    $redirect = $baseUrl;
		}

        unset($licenseWrite);
		wp_redirect($redirect);
		exit();
	}

    /**
     * Save an administrator's manual activation of the submitted key.
     *
     * @return void
     */
	public function markLicenseAsActive()
    {
        if ( ! (isset($_POST['wpacu_mark_license_valid_button']) && $_POST['wpacu_mark_license_valid_button']) ) {
            return;
        }

        $requestMethod = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'POST';

        // This has to be a normal POST request made by the right logged-in user in "License" page
        $isDoingAjax = function_exists('wp_doing_ajax')
            ? wp_doing_ajax()
            : (defined('DOING_AJAX') && DOING_AJAX);

        if ( strtoupper($requestMethod) !== 'POST' ||
             ! is_admin()                          ||
             $isDoingAjax                          ||
             ! Menu::userCanAccessPlugin() ) {
            return;
        }

        $storedKey = $this->submittedLicenseState('mark_active', 'wpacu_mark_license_valid_nonce');

        // retrieve the license from the input
        $licenseKeyInputName = WPACU_PLUGIN_ID . '_pro_license_key';
        $licenseKeyValue     = (isset($_POST[$licenseKeyInputName]) && trim($_POST[$licenseKeyInputName]) !== '')
                ? trim(sanitize_text_field($_POST[$licenseKeyInputName]))
                : '';

        $licenseWrite = $this->beginManualLicenseWrite($storedKey);
        $this->invalidateLicenseState($licenseWrite);
        Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_key',     $licenseKeyValue);
        Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_status', 'valid');
        unset($licenseWrite);

        wp_redirect(add_query_arg(
            array('wpacu_pro_activation' => 'true'),
            esc_url(admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_license'))
        ));

        exit();
    }

    /**
     * Request remote deactivation and offer local recovery if the store cannot confirm it.
     *
     * @return void
     */
	public function deactivateLicense()
	{
        // Only a manual deactivation submits this field.
        if ( ! isset( $_POST['wpacu_license_deactivate']) ) {
            return;
        }

        $storedKey = $this->submittedLicenseState('deactivate', WPACU_PLUGIN_ID . '_pro_nonce');
        $license   = trim($storedKey['option_value']);
        if ($license === '') {
            $this->licenseChangedRedirect();
        }

		// data to send in our API request
		$apiParams = array(
			'edd_action' => 'deactivate_license',
			'license'    => $license,
			'item_name'  => urlencode(WPACU_PRO_PLUGIN_STORE_ITEM_NAME), // the exact name of the product in EDD
			'item_id'    => WPACU_PRO_PLUGIN_STORE_ITEM_ID,
			'url'        => home_url()
		);

		// Call the custom API.
		$response = self::licenseApiRequest(WPACU_PRO_PLUGIN_STORE_LICENSE_ACTION_URL, array('timeout' => 15, 'body' => $apiParams), 'deactivate_license');

        $licenseWrite = $this->beginManualLicenseWrite($storedKey);

		// make sure the response came back okay
		if (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) {
			if (is_wp_error($response)) {
                self::storeLicenseConnectionErrorReport($response, 'deactivate_license');
                $message = __('The license server could not be reached securely. Please copy the technical report shown below and send it to support.', 'wp-asset-clean-up');
			} else {
				$message = __('An error occurred, please try again.', 'wp-asset-clean-up');
			}

			$this->deactivationErrorRedirect($message); // stop here and redirect
		}

        $licenseData = json_decode(wp_remote_retrieve_body($response));

        if ( ! isset($licenseData->license) || $licenseData->license !== 'deactivated'
            || (isset($licenseData->success) && $licenseData->success === false) ) {
            $this->deactivationErrorRedirect(__('The license server did not confirm deactivation for this site.', 'wp-asset-clean-up'));
        }

        $this->invalidateLicenseState($licenseWrite);
        delete_option(WPACU_PLUGIN_ID . '_pro_license_key');
        delete_option(WPACU_PLUGIN_ID . '_pro_license_status');

        set_transient(WPACU_PLUGIN_ID . '_license_just_deactivated', true, 30);
        unset($licenseWrite);

		wp_redirect( add_query_arg(array('wpacu_pro_deactivation' => 'true'), esc_url(admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license' ))) );
		exit();
	}

    /**
     * Return a guard for the complete local change, including recovery nonces.
     *
     * @param array|null|false $storedKey License identity observed when the operation began.
     *
     * @return LicenseStatePro
     */
    private function beginManualLicenseWrite($storedKey)
    {
        $guard = LicenseStatePro::acquire($storedKey);

        if ( ! $guard ) {
            $this->licenseChangedRedirect();
        }

        return $guard;
    }

    /**
     * Check the operation and the displayed identity before contacting the store.
     *
     * @param string $operation License form operation.
     * @param string $field Nonce field name.
     *
     * @return array
     */
    private function submittedLicenseState($operation, $field)
    {
        $state = LicenseStatePro::readKey(false);
        $nonce = Misc::getVar('post', $field);
        if ( ! $state || $state['generation'] === '' || ! is_string($nonce)
            || ! wp_verify_nonce($nonce, LicenseStatePro::nonceAction($operation, $state)) ) {
            $this->licenseChangedRedirect();
        }
        if ($operation === 'activate' || $operation === 'deactivate') {
            // Confirm this site can save the result before changing the store. Release
            // the guard before the HTTP call and recheck the identity on the response.
            $this->beginManualLicenseWrite($state);
        }
        return $state;
    }

    /**
     * @param LicenseStatePro $guard Current local write guard.
     *
     * @return void
     */
    private function invalidateLicenseState($guard)
    {
        if ( ! $guard->invalidate() ) {
            $this->licenseChangedRedirect();
        }
    }

    /**
     * @return void
     */
    private function licenseChangedRedirect()
    {
        $notice = SiteOptionLock::needsBackendReset() ? 'wpacu_license_lock_migration' : 'wpacu_license_changed';
        wp_safe_redirect(admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_license&' . $notice . '=1'));
        exit;
    }

	/**
	 * @param $message
	 */
	public function activationErrorRedirect($message)
    {
	    wp_redirect( add_query_arg(
		    array('wpacu_pro_activation' => 'false', 'message' => urlencode($message)),
		    esc_url(admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license' ))
	    ) );
	    exit();
    }

    /**
     * Return to the license screen with recovery available for this failed attempt.
     *
     * @param string $message
     *
     * @return void
     */
    public function deactivationErrorRedirect($message)
    {
        wp_redirect( add_query_arg(
            array(
                'wpacu_pro_deactivation' => 'false',
                'message'                => urlencode($message),
                'wpacu_recovery'         => wp_create_nonce(LicenseStatePro::nonceAction('deactivation_error', LicenseStatePro::readKey(false)))
            ),
            esc_url(admin_url( 'admin.php?page=' . WPACU_PLUGIN_ID . '_license' ))
        ) );
        exit();
    }

    /**
     * Offer local removal after a failed manual deactivation or via the support shortcut.
     *
     * @return void
     */
    public function localRemovalForm()
    {
        if ( ! isset($_GET['page']) || $_GET['page'] !== WPACU_PLUGIN_ID . '_license' || ! Menu::userCanAccessPlugin() ) {
            return;
        }

        $visible = isset($_GET['wpacu_pro_deactivation'], $_GET['wpacu_recovery'])
            && $_GET['wpacu_pro_deactivation'] === 'false' && is_string($_GET['wpacu_recovery'])
            && wp_verify_nonce($_GET['wpacu_recovery'], LicenseStatePro::nonceAction('deactivation_error', LicenseStatePro::displayState()));

        if (isset($_GET['wpacu_license_recovery']) && $_GET['wpacu_license_recovery'] === '1') {
            $visible = true;
        }

        if ($visible) {
            $this->renderLocalRemovalForm();
        }

        }

    /**
     * Render the nonce-protected form for removing this installation's license.
     *
     * @return void
     */
    private function renderLocalRemovalForm()
    {
        ?>
        <form id="wpacu-local-license-removal" class="submit" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="wpacu_remove_local_license" />
            <?php wp_nonce_field(LicenseStatePro::nonceAction('remove_local', LicenseStatePro::displayState()), 'wpacu_remove_license_nonce', false); ?>
            <button class="button button-secondary" type="submit"><?php esc_html_e('Forcefully remove license from this site', 'wp-asset-clean-up'); ?></button>
            <p class="description"><?php esc_html_e('Clears the license saved in this WordPress installation and keeps your Asset CleanUp settings and rules. The site may still occupy an activation in your customer dashboard.', 'wp-asset-clean-up'); ?></p>
        </form>
        <?php
    }

    /**
     * Remove this installation's license and cached licensing data without calling the store.
     *
     * @return void
     */
    public function removeLocalLicense()
    {
        if ( ! isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST' || ! Menu::userCanAccessPlugin() ) {
            wp_die(esc_html__('Permission denied.', 'wp-asset-clean-up'), '', array('response' => 403));
        }

        $state = LicenseStatePro::readKey(false);
        check_admin_referer(LicenseStatePro::nonceAction('remove_local', $state), 'wpacu_remove_license_nonce');

        $licenseWrite = $this->beginManualLicenseWrite($state);
        $this->invalidateLicenseState($licenseWrite);

        global $wpdb;

        // Rollback and legacy updater caches use the key being removed.
        $rollback = new RollbackPro();
        $rollback->clearVersionsCache();
        $license = trim((string)get_option(WPACU_PLUGIN_ID . '_pro_license_key', ''));
        delete_option('edd_api_request_' . md5(serialize(basename(WPACU_PLUGIN_FILE, '.php') . $license)));

        foreach (array('key', 'status', 'renewal_link', 'response') as $suffix) {
            delete_option(WPACU_PLUGIN_ID . '_pro_license_' . $suffix);
        }
        delete_option(LicenseInfoPro::OPTION_KEY);

        // Include orphaned version responses from earlier keys on this installation.
        $updaterOptions = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            $wpdb->esc_like(WPACU_PLUGIN_ID . '_edd_sl_') . '%'
        ));
        foreach ($updaterOptions as $option) {
            delete_option($option);
        }

        foreach (array('_license_activation_failed_msg', '_license_just_activated', '_license_just_deactivated',
            '_no_activations_left_upgrades_output', '_last_time_check_outside_license_page',
            '_license_connection_error_report_' . get_current_user_id()) as $suffix) {
            delete_transient(WPACU_PLUGIN_ID . $suffix);
        }

        // A multisite update offer belongs to the network rather than to this site's license.
        if ( ! is_multisite() ) {
            $updates = get_site_transient('update_plugins');
            if (isset($updates->response[WPACU_PLUGIN_BASE]) || isset($updates->no_update[WPACU_PLUGIN_BASE])) {
                unset($updates->response[WPACU_PLUGIN_BASE], $updates->no_update[WPACU_PLUGIN_BASE]);
                set_site_transient('update_plugins', $updates);
            }
        }

        unset($licenseWrite);
        wp_safe_redirect(admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_license&wpacu_local_license_removed=1'));
        exit;
    }

    /**
     * Display the result of license activation, deactivation or local removal.
     *
     * @return void
     */
	public function adminNotices()
	{
        if (isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID . '_license'
            && (SiteOptionLock::needsBackendReset() || (isset($_GET['wpacu_license_lock_migration']) && $_GET['wpacu_license_lock_migration'] === '1'))) {
            echo '<div class="notice notice-warning">' . SiteOptionLock::migrationNoticeHtml('license') . '</div>';
        } elseif (isset($_GET['page'], $_GET['wpacu_license_changed']) && $_GET['page'] === WPACU_PLUGIN_ID . '_license'
            && $_GET['wpacu_license_changed'] === '1') {
            echo '<div class="notice notice-warning"><p>' . esc_html__('Another request changed the license or is updating it. Review the current license before trying again.', 'wp-asset-clean-up') . '</p></div>';
        }

        if (isset($_GET['page'], $_GET['wpacu_local_license_removed']) && $_GET['page'] === WPACU_PLUGIN_ID . '_license'
            && $_GET['wpacu_local_license_removed'] === '1' && ! get_option(WPACU_PLUGIN_ID . '_pro_license_key')) {
            echo '<div class="notice notice-success"><p>' . esc_html__('License data removed from this WordPress installation.', 'wp-asset-clean-up') . '</p></div>';
        }

        if ( ! (isset($_GET['wpacu_pro_activation']) || isset($_GET['wpacu_pro_deactivation'])) ) {
            return;
        }

		static $noticeShown = false;

        $connectionErrorReport = self::getStoredLicenseConnectionErrorReport();

        if ($connectionErrorReport !== '') {
            echo self::getLicenseConnectionErrorHtml($connectionErrorReport);
        }

		// [Activate]
        if (isset($_GET['wpacu_pro_activation'])) {
            switch ($_GET['wpacu_pro_activation']) {
                case 'false':
                    if ( ! $noticeShown && isset($_GET['message']) ) {
                        if ($message = get_transient(WPACU_PLUGIN_ID . '_license_activation_failed_msg')) {
                            delete_transient(WPACU_PLUGIN_ID . '_license_activation_failed_msg');
                        } else {
                            $message = urldecode( $_GET['message'] );
                        }
                        ?>
                        <div class="wpacu-error">
                            <p><?php echo esc_html($message); ?></p>

                            <?php
                            if ($upgradesOutput = get_transient(WPACU_PLUGIN_ID . '_no_activations_left_upgrades_output')) {
                                delete_transient(WPACU_PLUGIN_ID . '_no_activations_left_upgrades_output');
                                echo self::sanitizeRemoteUpgradeHtml($upgradesOutput);
                             }
                            ?>
                        </div>
                        <?php
                    }
                    $noticeShown = true;
                break;

                case 'true':
                default:
                    $transName = WPACU_PLUGIN_ID . '_license_just_activated';

                    if ( ! $noticeShown && get_transient($transName) ) {
                        delete_transient($transName);
                        ?>
                        <div class="notice notice-success is-dismissible">
                            <span class="dashicons dashicons-yes"></span> <?php _e('The license has been activated successfully.', 'wp-asset-clean-up'); ?>
                        </div>
                        <?php
                    }
                    $noticeShown = true;
                break;
            }
        }
        // [/Activate]

        // [Deactivate]
        if (isset($_GET['wpacu_pro_deactivation'])) {
            switch ($_GET['wpacu_pro_deactivation']) {
                case 'false':
                    // The message is always in the query string-
                    if ( ! $noticeShown && isset($_GET['message']) ) {
                        $message = urldecode( $_GET['message'] );
                        ?>
                        <div class="wpacu-error">
                            <p><?php echo esc_html($message); ?></p>
                        </div>
                        <?php
                    }
                    $noticeShown = true;
                    break;

                case 'true':
                default:
                    $transName = WPACU_PLUGIN_ID . '_license_just_deactivated';

                    if ( ! $noticeShown && get_transient($transName) ) {
                        delete_transient($transName);
                        ?>
                        <div class="notice notice-success is-dismissible">
                            <span class="dashicons dashicons-yes"></span> <?php _e('The license has been deactivated successfully.', 'wp-asset-clean-up'); ?>
                        </div>
                        <?php
                    }
                    $noticeShown = true;
                    break;
            }
        }
        // [/Deactivate]
    }

	/**
	 * @param $pluginData
	 * @param $response
	 */
	public function licenseNotActivated($pluginData, $response)
	{
		static $shownLicenseNotActivatedMessage = false;

		$license = get_option( WPACU_PLUGIN_ID . '_pro_license_key');
		$status  = get_option( WPACU_PLUGIN_ID . '_pro_license_status');

		if ((($status !== 'valid') || (! $license)) && (! $shownLicenseNotActivatedMessage)) {
			echo '<strong><a href="'.esc_url(admin_url('admin.php?page=wpassetcleanup_license')).'">'.
			     '&nbsp;&nbsp;<span class="dashicons dashicons-warning"></span>&nbsp;'.'Please make sure you have a valid license activated in "License" plugin\'s page to qualify for plugin updates.'
			     .'</a></strong>';
			$shownLicenseNotActivatedMessage = true;
		}
	}

    /**
     * Sanitize promotional HTML received from the license server.
     *
     * @param mixed $html
     *
     * @return string
     */
    private static function sanitizeRemoteUpgradeHtml($html)
    {
        if ( ! is_string($html) || $html === '') {
            return '';
        }

        $allowedHtml = array(
            'a'      => array('href' => true, 'target' => true, 'rel' => true, 'class' => true),
            'b'      => array(),
            'br'     => array(),
            'code'   => array(),
            'div'    => array('class' => true),
            'em'     => array(),
            'h3'     => array('class' => true),
            'h4'     => array('class' => true),
            'i'      => array(),
            'img'    => array('src' => true, 'alt' => true, 'width' => true, 'height' => true, 'class' => true),
            'li'     => array('class' => true),
            'ol'     => array('class' => true),
            'p'      => array('class' => true),
            'small'  => array('class' => true),
            'span'   => array('class' => true),
            'strong' => array(),
            'ul'     => array('class' => true)
        );

        return wp_kses($html, $allowedHtml, array('http', 'https', 'mailto'));
    }

	/**
	 *
	 */
	public function getLicenseInfoScripts()
	{
		global $current_screen;

		$licenseKeyValue = get_option(WPACU_PLUGIN_ID . '_pro_license_key');

		if ( ! $licenseKeyValue ) {
		    return;
		}

        $currentPageIsPluginLicense = isset($_GET['page']) && $_GET['page'] === WPACU_PLUGIN_ID.'_license';

        // Trigger every {$hoursMax} hours (or whenever they are accessed, it could be after 10 hours since last time)
        // the plugin license check on any plugin page and a few key pages from the Dashboard
        $currentlyOnPagesToTriggerEveryXTime =
	        (isset($_GET['page']) && is_string($_GET['page']) && (strpos($_GET['page'], WPACU_PLUGIN_ID.'_') === 0)) ||
            $current_screen->base === 'dashboard' ||
            $current_screen->base === 'plugins' ||
            $current_screen->base === 'update-core';

		$triggerIf = $currentPageIsPluginLicense || $currentlyOnPagesToTriggerEveryXTime;

		if ( ! $triggerIf ) {
			return; // Nothing to check here
		}

		// Outside plugin's "License" page; Don't check too often
		if ( ! $currentPageIsPluginLicense && $currentlyOnPagesToTriggerEveryXTime ) {
            $lastTimeCheckOutsideLicensePage = get_transient(WPACU_PLUGIN_ID . '_last_time_check_outside_license_page');

            if ($lastTimeCheckOutsideLicensePage) {
	            $hoursMax = 8;

                $diffFromLastCheckUntilNowSeconds = (time() - $lastTimeCheckOutsideLicensePage);

                if (($diffFromLastCheckUntilNowSeconds / 3600) < $hoursMax) {
                    // If less than $hoursMax hours have passed since the last check, don't trigger it
                    return;
                }
		    }

			set_transient(WPACU_PLUGIN_ID . '_last_time_check_outside_license_page', time());
		}

		?>
		<script type="text/javascript">
            /*
             *
            */
            function wpacuUpdateLicenseStatusFromMenu($, wpacuJsonResponse)
            {
                var wpacuLicenseStatusUpdated = wpacuJsonResponse.new_license_status;
                var wpacuLicenseStatus        = wpacuJsonResponse.license_status;

                var wpacuMenuLicenseTargetEl  = '.wpacu-tab-current .extra-info.license-status';

                // Update the status from the top menu within "License" tab
                if ($(wpacuMenuLicenseTargetEl).length > 0) {
                    /*
                     * The license status was updated during the checking (e.g. from expired to valid as the license was renewed)
                     */
                    if (wpacuLicenseStatusUpdated === 'valid') {
                        $(wpacuMenuLicenseTargetEl).removeClass('inactive').addClass('active').html('active');
                        $('#wpacu-sidebar-menu-license-status').hide();
                    } else {
                        /*
                         * No license status was updated during the checking (e.g. from expired to active after a license renewal)
                         */
                        if (wpacuLicenseStatus === 'expired') {
                            $(wpacuMenuLicenseTargetEl).removeClass('active').addClass('inactive').html('expired');
                        } else if (wpacuLicenseStatus === 'site_inactive' || wpacuLicenseStatus === 'invalid') {
                            // e.g. Moved from one domain to another without reactivating the license
                            $(wpacuMenuLicenseTargetEl).removeClass('active').addClass('inactive').html('inactive');
                        } else if (wpacuLicenseStatus === 'disabled') {
                            // e.g. Moved from one domain to another without reactivating the license
                            $(wpacuMenuLicenseTargetEl).removeClass('active').addClass('inactive').html('disabled');
                        } else if (wpacuLicenseStatus === 'active') {
                            $(wpacuMenuLicenseTargetEl).removeClass('inactive').addClass('active').html('active');
                            $('#wpacu-sidebar-menu-license-status').hide();
                        }
                    }
                }
            }

            if ('undefined' !== typeof window.jQuery) {
                jQuery(document).ready(function ($) {
                    $(document).off('click.wpacuLicenseReport', '#wpacu-copy-license-error-report')
                        .on('click.wpacuLicenseReport', '#wpacu-copy-license-error-report', function () {
                            var reportText = $('#wpacu-license-error-report').val();
                            var $button = $(this);

                            if (navigator.clipboard && window.isSecureContext) {
                                navigator.clipboard.writeText(reportText).then(function () {
                                    $button.text('Copied');
                                });
                            } else {
                                $('#wpacu-license-error-report').trigger('focus').trigger('select');
                                document.execCommand('copy');
                                $button.text('Copied');
                            }
                        });

                    function showLicenseCheckError(reportHtml) {
                        $('#wpacu-initial-license-status').hide();
                        var $error = $('#wpacu-license-check-error');
                        if (reportHtml && !$('.wpacu-license-connection-error').length) {
                            $error.html(reportHtml);
                        } else {
                            $('#wpacu-license-check-unavailable').show();
                        }
                    }

                    $.ajax('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                        type: 'POST',
                        cache: false,
                        dataType: 'json',
                        timeout: 45000,
                        data: {
                            action:      '<?php echo WPACU_PLUGIN_ID . '_get_license_info'; ?>',
                            wpacu_nonce: '<?php echo wp_create_nonce('wpacu_pro_check_license'); ?>',
                            time_r: new Date().getTime()
                        },

                        success: function (wpacuResponseJson) {
                            // The current site was deactivated from the Dashboard or the Customer Dashboard
                            // It should not be kept as active, thus the license details will be removed
                            // The client could re-activate it, if it will ever be the case
                            if (wpacuResponseJson && wpacuResponseJson.site_not_activated == 1) {
                                window.location.href = wpacuResponseJson.redirect_to;
                                return;
                            }

                            if (!wpacuResponseJson || wpacuResponseJson.connection_error_html || !wpacuResponseJson.output) {
                                showLicenseCheckError(wpacuResponseJson && wpacuResponseJson.connection_error_html);
                            } else {
                                wpacuUpdateLicenseStatusFromMenu(jQuery, wpacuResponseJson);

                                var wpacuOutputTableRows   = wpacuResponseJson.output,
                                    wpacuRenewalLink       = wpacuResponseJson.renewal_link,
                                    wpacuLicenseStatusHtml = wpacuResponseJson.license_status_html;

                                // In case there are glitches and duplicate values are printed
                                $('tr.wpacu-license-extra-info').remove();

                                // Append the extra license info to the table
                                $('#wpacu-license-table-info tbody').prepend(wpacuOutputTableRows);

                                // Set renew license link
                                $('#wpacu-license-renewal-link').show().find('a').attr('href', wpacuRenewalLink);

                                if (wpacuLicenseStatusHtml) {
                                    $('#wpacu-license-status-area').html(wpacuLicenseStatusHtml);
                                }
                            }
                        },
                        error: function () {
                            showLicenseCheckError();
                        },
                        complete: function () {
                            $('#wpacu-license-spinner-for-all-info').hide();
                        }
                    });
                });
            }
		</script>
		<?php
	}

    /**
     * Send a license request with normal WordPress TLS certificate verification.
     *
     * @return array|\WP_Error
     */
    private static function licenseApiRequest($url, $args, $operation)
    {
        if (self::DEBUG_SIMULATE_LICENSE_CONNECTION_ERROR) {
            return new \WP_Error(
                'wpacu_debug_simulated_license_connection_error',
                'Simulated secure connection failure for testing the license error notice.'
            );
        }

        unset($args['sslverify']);

        return wp_remote_post($url, $args);
    }

    private static function buildLicenseConnectionErrorReport($error, $operation)
    {
        $endpointHost = wp_parse_url(WPACU_PRO_PLUGIN_STORE_LICENSE_ACTION_URL, PHP_URL_HOST);
        $curlVersion  = function_exists('curl_version') ? curl_version() : array();

        return implode("\n", array(
            'Asset CleanUp Pro license connection report',
            'Operation: ' . sanitize_key($operation),
            'UTC time: ' . gmdate('Y-m-d H:i:s'),
            'Endpoint host: ' . ($endpointHost ? $endpointHost : 'unknown'),
            'Site URL: ' . home_url(),
            'WordPress: ' . (isset($GLOBALS['wp_version']) ? $GLOBALS['wp_version'] : 'unknown'),
            'PHP: ' . PHP_VERSION,
            'Plugin: ' . (defined('WPACU_PLUGIN_VERSION') ? WPACU_PLUGIN_VERSION : 'unknown'),
            'Error code: ' . $error->get_error_code(),
            'Error message: ' . $error->get_error_message(),
            'cURL: ' . (! empty($curlVersion['version']) ? $curlVersion['version'] : 'unavailable'),
            'OpenSSL: ' . (defined('OPENSSL_VERSION_TEXT') ? OPENSSL_VERSION_TEXT : 'unavailable'),
            'Debug simulation: ' . (self::DEBUG_SIMULATE_LICENSE_CONNECTION_ERROR ? 'enabled' : 'disabled')
        ));
    }

    private static function storeLicenseConnectionErrorReport($error, $operation)
    {
        $userId = get_current_user_id();

        if ($userId < 1) {
            return;
        }

        set_transient(
            WPACU_PLUGIN_ID . '_license_connection_error_report_' . $userId,
            self::buildLicenseConnectionErrorReport($error, $operation),
            10 * MINUTE_IN_SECONDS
        );
    }

    private static function getStoredLicenseConnectionErrorReport()
    {
        $userId = get_current_user_id();

        if ($userId < 1) {
            return '';
        }

        $transientName = WPACU_PLUGIN_ID . '_license_connection_error_report_' . $userId;
        $report = get_transient($transientName);

        if ( ! is_string($report) || $report === '') {
            return '';
        }

        delete_transient($transientName);

        return $report;
    }

    private static function getLicenseConnectionErrorHtml($report)
    {
        $supportUrl = 'https://www.gabelivan.com/contact/?utm_source=wpacu_pro_plugin_license_page&utm_medium=license_connection_error';

        ob_start();
        ?>
        <div class="notice notice-error wpacu-license-connection-error" style="padding:14px 16px; margin:12px 0; border-left-width:4px;">
            <p style="margin-top:0;"><strong><?php esc_html_e('Asset CleanUp Pro could not connect securely to the license server.', 'wp-asset-clean-up'); ?></strong></p>
            <p><?php esc_html_e('The plugin functionality is not affected. Copy the technical report below and send it through the support form so the connection problem can be diagnosed.', 'wp-asset-clean-up'); ?></p>
            <textarea id="wpacu-license-error-report" readonly="readonly" rows="10" style="width:100%; max-width:900px; font-family:monospace; font-size:12px; white-space:pre;" onclick="this.select();"><?php echo esc_textarea($report); ?></textarea>
            <p style="margin-bottom:0;">
                <button type="button" class="button button-secondary" id="wpacu-copy-license-error-report"><?php esc_html_e('Copy technical report', 'wp-asset-clean-up'); ?></button>
                <a class="button button-primary" target="_blank" rel="noopener noreferrer" href="<?php echo esc_url($supportUrl); ?>"><?php esc_html_e('Open support form', 'wp-asset-clean-up'); ?></a>
            </p>
        </div>
        <script type="text/javascript">
        if (typeof window.jQuery !== 'undefined') {
            jQuery(function ($) {
                $('#wpacu-copy-license-error-report').off('click.wpacuLicenseReport').on('click.wpacuLicenseReport', function () {
                    var reportText = $('#wpacu-license-error-report').val();
                    var $button = $(this);

                    if (navigator.clipboard && window.isSecureContext) {
                        navigator.clipboard.writeText(reportText).then(function () {
                            $button.text('Copied');
                        });
                    } else {
                        $('#wpacu-license-error-report').trigger('focus').trigger('select');
                        document.execCommand('copy');
                        $button.text('Copied');
                    }
                });
            });
        }
        </script>
        <?php

        return ob_get_clean();
    }

    /**
     * @param $licenseKey
     * @param $itemId
     *
     * @return string
     */
    public static function generateCacheFileNameFromLicenseKey($licenseKey, $itemId = 17193)
    {
        $licensePrefix = substr($licenseKey, 0, 5);  // First 5 characters
        $licenseSuffix = substr($licenseKey, -5);   // Last 5 characters

        // Reverse the license key for added uniqueness
        $reversedLicense = strrev($licenseKey);

        // Generate a secure cache key using combinations of values
        return hash('sha256', $licensePrefix . $itemId .  $reversedLicense . $licenseSuffix);
    }

    /**
     * Check license via AWS: fallback to the default server
     *
     * @param string $licenseKey
     * @param int    $itemId
     * @param bool   $remember Whether to store the verified plan immediately.
     *
     * @return object|null Decoded license response when available.
     */
    public static function checkLicenseViaAwsGetJson($licenseKey, $itemId, $remember = true)
    {
        if (self::DEBUG_SIMULATE_LICENSE_CONNECTION_ERROR) {
            return null;
        }

        $storedKey = $remember ? LicenseStatePro::readKey() : null;
        $hash      = self::generateCacheFileNameFromLicenseKey($licenseKey, $itemId);

        $s3Url = 'https://wpacu-p.s3.amazonaws.com/cache/' .
                 'check-license-' . $itemId . '/' . $hash . '.json';

        // Facem request GET la S3
        $response = wp_remote_get($s3Url, array(
            'timeout'   => 5, // short
            'sslverify' => true
        ));

        // Dacă există eroare de rețea
        if (is_wp_error($response)) {
            return null; // fallback la serverul principal
        }

        $statusCode = wp_remote_retrieve_response_code($response);

        if ($statusCode !== 200) {
            return null; // fallback
        }

        $body = wp_remote_retrieve_body($response);

        $json = json_decode( $body ); // obiect (stdClass), nu array

        // Dacă JSON-ul e invalid sau nu are "license" setat
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_object( $json ) || ! isset( $json->license ) || $json->license === '' ) {
            return null; // fallback
        }

        if ($remember && (int)$itemId === (int)WPACU_PRO_PLUGIN_STORE_ITEM_ID) {
            self::rememberCheckedLicense($storedKey, $licenseKey, $json);
        }

        return $json; // JSON valid din S3
    }

    /**
     * @param $licenseKeyValue
     * @param $itemId
     * @param bool $remember Whether to store the verified plan immediately.
     *
     * @return array|\WP_Error - if valid, it will return the response
     */
    public static function checkLicenseViaMainGetResponse($licenseKeyValue, $itemId, $remember = true)
    {
        $storedKey = $remember ? LicenseStatePro::readKey() : null;

        // data to send in our API request
        $apiParams = array(
            'edd_action' => 'check_license',
            'license'    => $licenseKeyValue,
            'item_id'    => $itemId, // The ID of the item in EDD Store
            'url'        => home_url()
        );

        $apiUrl = add_query_arg(array(
            'wpacu_license_action' => 'check'
        ), WPACU_PRO_PLUGIN_STORE_LICENSE_ACTION_URL);

        // Call the custom API.
        $response = self::licenseApiRequest(
            $apiUrl,
            array(
                'timeout' => 15,
                'body'    => $apiParams
            ),
            'check_license'
        );

        if ($remember && (int)$itemId === (int)WPACU_PRO_PLUGIN_STORE_ITEM_ID
            && ! is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200 ) {
            self::rememberCheckedLicense($storedKey, $licenseKeyValue, json_decode(wp_remote_retrieve_body($response)));
        }

        return $response;
    }

    /**
     * @param $licenseKeyValue
     * @param $itemId
     * @param bool $remember Whether to store the verified plan immediately.
     *
     * @return object|null
     */
    public static function checkLicenseViaMainGetJson($licenseKeyValue, $itemId, $remember = true)
    {
        $response = self::checkLicenseViaMainGetResponse($licenseKeyValue, $itemId, $remember);

        // Dacă există eroare de rețea
        if (is_wp_error($response)) {
            return null;
        }

        $statusCode = wp_remote_retrieve_response_code($response);

        if ($statusCode !== 200) {
            return null;
        }

        $body = wp_remote_retrieve_body($response);

        $json = json_decode( $body ); // obiect (stdClass), nu array

        // Dacă JSON-ul e invalid sau nu are "license" setat
        if ( json_last_error() !== JSON_ERROR_NONE || ! is_object( $json ) || ! isset( $json->license ) || $json->license === '' ) {
            return null; // fallback
        }

        return $json; // JSON valid din S3
    }

    /**
     * Refresh the license details shown in the Dashboard.
     *
     * @return void
     */
	public function ajaxGetLicenseInfo()
	{
        $isRightAction           = isset($_POST['action']) && ($_POST['action'] === WPACU_PLUGIN_ID.'_get_license_info');

        if ( ! $isRightAction ) {
            exit();
        }

        if ( ! get_option(WPACU_PLUGIN_ID . '_pro_license_key', '') ) {
            exit();
        }

        check_ajax_referer('wpacu_pro_check_license', 'wpacu_nonce');

        if ( ! Menu::userCanAccessPlugin() ) {
            wp_send_json_error(
                array(
                    'message' => 'Insufficient permissions.'
                ),
                403
            );
        }

        $storedKey               = LicenseStatePro::readKey();
        $licenseKeyValue         = $storedKey ? trim($storedKey['option_value']) : '';
        $licenseKeyCurrentStatus = trim((string)get_option(WPACU_PLUGIN_ID . '_pro_license_status', ''));
        if ($licenseKeyValue === '') {
            exit();
        }

        $useFallback = true; // default

        // First, check AWS
        $licenseData = self::checkLicenseViaAwsGetJson($licenseKeyValue, WPACU_PRO_PLUGIN_STORE_ITEM_ID, false);

        if (is_object($licenseData) && isset($licenseData->license) && $licenseData->license !== '') {
            // All good
            $useFallback = false;
        }

        // S3 fetch failed, use the default method
        if ($useFallback) {
            $response = self::checkLicenseViaMainGetResponse($licenseKeyValue, WPACU_PRO_PLUGIN_STORE_ITEM_ID, false);

            // [Make sure the response came back okay]
            if ( is_wp_error( $response ) ) {
                $report = self::buildLicenseConnectionErrorReport($response, 'check_license');

                echo wp_json_encode(array(
                    'connection_error_html' => self::getLicenseConnectionErrorHtml($report),
                    'license_status_html'    => '',
                    'output'                 => ''
                ));
                exit();
            }

            $statusCode = (int) wp_remote_retrieve_response_code( $response );

            if ( $statusCode !== 200 ) {
                $body = wp_remote_retrieve_body( $response );

                // Try to extract a meaningful message from a JSON response (EDD sometimes returns JSON even on errors)
                $json = json_decode( $body );

                $extra = '';

                if ( is_object( $json ) ) {
                    // Common EDD patterns: "error", "message", sometimes "error_description"
                    if ( isset( $json->message ) && $json->message !== '' ) {
                        $extra = $json->message;
                    } elseif ( isset( $json->error_description ) && $json->error_description !== '' ) {
                        $extra = $json->error_description;
                    } elseif ( isset( $json->error ) && is_string( $json->error ) && $json->error !== '' ) {
                        $extra = $json->error;
                    }
                }

                if ( $extra === '' && is_string( $body ) && $body !== '' ) {
                    // Fallback: show a short, sanitized snippet (avoid dumping full HTML)
                    $snippet = wp_strip_all_tags( $body );
                    $snippet = trim( preg_replace( '/\s+/', ' ', $snippet ) );
                    $extra   = substr( $snippet, 0, 180 );
                }

                $html = 'License server returned an unexpected HTTP status code: <strong>' . $statusCode . '</strong>.';

                if ( $extra !== '' ) {
                    $html .= '<br /><em>' . esc_html( $extra ) . '</em>';
                }

                $responseArray['license_status_html'] = '<span style="color:#cc0000;">' . $html . '</span>';

                echo wp_json_encode( $responseArray );
                exit();
            }
            // [/Make sure the response came back okay]

            $licenseData = json_decode(wp_remote_retrieve_body($response));
        }

        if ( ! isset($licenseData->license) || ! is_string($licenseData->license) || $licenseData->license === '' ) {
            echo wp_json_encode(array());
            exit;
        }

        $currentSiteUrl        = home_url();
        $siteRemoved           = false;
        $siteNamesWereProvided = isset($licenseData->site_names)
                                 && (is_array($licenseData->site_names) || is_object($licenseData->site_names));

        if ($currentSiteUrl && $siteNamesWereProvided) {
            $currentSiteUrlInActivationList = false;

            $cleanCurrentSiteurl = trim(self::getCleanSiteUrl($currentSiteUrl), '/');

            if (isset($licenseData->site_names) && ! empty($licenseData->site_names)) {
                foreach ((array)$licenseData->site_names as $siteNameActivated) {
                    $cleanSiteNameActivated = trim(self::getCleanSiteUrl($siteNameActivated), '/');

                    if ($cleanSiteNameActivated === $cleanCurrentSiteurl) {
                        $currentSiteUrlInActivationList = true;
                        break;
                    }
                }
            }

            $siteRemoved = ! $currentSiteUrlInActivationList;
        }

        // A renewal needs a second HTTP call. Finish it before committing any results from either check.
        $newLicenseData = null;
        if ( ! $siteRemoved && $licenseData->license === 'valid' && $licenseKeyCurrentStatus === 'expired' ) {
            $newLicenseData = self::checkLicenseViaMainGetJson($licenseKeyValue, WPACU_PRO_PLUGIN_STORE_ITEM_ID, false);
        }

        $licenseWrite = LicenseStatePro::acquire($storedKey);
        if ( ! $licenseWrite ) {
            echo wp_json_encode(array());
            exit;
        }

        if ($siteRemoved) {
            if ( ! $licenseWrite->invalidate() ) {
                echo wp_json_encode(array());
                exit;
            }
            delete_option(WPACU_PLUGIN_ID . '_pro_license_key');
            delete_option(WPACU_PLUGIN_ID . '_pro_license_status');
            unset($licenseWrite);

            $redirectTo = add_query_arg(array(
                'page' => WPACU_PLUGIN_ID . '_license',
                'wpacu_site_not_activated' => 1
            ), esc_url(admin_url('admin.php')));

            echo wp_json_encode(array('site_not_activated' => 1, 'redirect_to' => $redirectTo));
            exit;
        }

        LicenseInfoPro::remember($licenseKeyValue, $licenseData);
        if ($newLicenseData !== null) {
            LicenseInfoPro::remember($licenseKeyValue, $newLicenseData);
        }

        ob_start();

if (isset($licenseData->price_id) && $licenseData->price_id) {
            ?>
            <tr valign="top" class="wpacu-license-extra-info">
                <th scope="row" valign="top">
                    <?php _e('Activation Limit', 'wp-asset-clean-up'); ?>
                </th>
                <td style="padding-bottom: 18px;">
                    <span style="background: rgba(255, 255, 255, 0.5); border: 1px solid #e7e7e7; border-radius: 4px; padding: 5px;">
                        <?php
                        $licenseLimit = ($licenseData->license_limit === 0) ? 'Unlimited' : $licenseData->license_limit;
                        echo (int)$licenseData->site_count.' / <strong>'.$licenseLimit.'</strong>';
                        ?>
                    </span>
                    <?php
                    echo '&nbsp;&nbsp;';

                    // For any license except the Unlimited one
                    if ($licenseData->license_limit > 0) {
                        if ($licenseLimit === 1) { // Single
                            echo ' &nbsp; If you need to use the license on more than one website, <a target="_blank" href="https://www.gabelivan.com/customer-dashboard/license-update/">click here to view the upgrade options.</a>';
                        } elseif ($licenseLimit > 1) { // Plus
                            if ($licenseData->site_count === $licenseLimit) {
                                echo '&nbsp;You have reached the maximum number of activations.';
                            }
                            echo '&nbsp;If you need to use the license on more websites, <a target="_blank" href="https://www.gabelivan.com/customer-dashboard/license-update/">click here to view the upgrade options.</a>';
                        }
                    }
                    ?>
                </td>
            </tr>
            <?php
        }

        if (isset($licenseData->expires) && $licenseData->expires) {
            ?>
            <tr valign="top" class="wpacu-license-extra-info">
                <th scope="row" valign="top">
                    <?php _e('Expiration Date', 'wp-asset-clean-up'); ?>
                </th>
                <td style="padding-bottom: 18px;">
                    <?php echo date(get_option('date_format'), strtotime($licenseData->expires)); ?>

                    <?php
                    if (isset($licenseData->license) && $licenseData->license === 'expired') {
                        echo ' * <em>this license has to be renewed in order to be eligible for updates &amp; premium customer support</em>';

                        // Mark it as expired
                        Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_status', 'expired');
                    }
                    ?>
                </td>
            </tr>
            <?php
        }

        $outputTableRows = ob_get_clean();

        $responseArray = array(
            'output'             => $outputTableRows,
            'license_status'     => $licenseData->license,
            'new_license_status' => '', // if any
            'renewal_link'       => ''  // it will get filled later on
        );

        if (in_array($licenseData->license, array('valid', 'expired', 'site_inactive', 'invalid', 'disabled'))) {
            ob_start();

            if ($licenseData->license === 'valid') {
                if ($newLicenseData !== null) {
                    $renewed = $newLicenseData->license === 'valid' && empty($newLicenseData->error);
                    $responseArray['new_license_status'] = $renewed ? 'valid' : 'inactive';
                    Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_status', $responseArray['new_license_status']);
                }
            ?>
                <span style="color: green; font-weight: bold;"><span class="dashicons dashicons-yes"></span> <?php _e('active', 'wp-asset-clean-up'); ?>&nbsp;&nbsp;</span>
            <?php } ?>

            <?php  if ($licenseData->license === 'expired') { ?>
                <span style="color: #cc0000; font-weight: bold;"><?php _e('expired', 'wp-asset-clean-up'); ?>&nbsp;&nbsp;</span> <span style="vertical-align: top;" id="wpacu-license-renewal-link">&nbsp;<a href="<?php echo esc_url(self::generateRenewalLink($licenseKeyValue, $licenseData)); ?>" class="button button-primary">Renew License for a 15% discount</a></span>
            <?php } ?>

            <?php if (in_array($licenseData->license, array('site_inactive', 'invalid', 'disabled'))) { ?>
                <span style="color: #cc0000; font-weight: bold;"><span class="dashicons dashicons-warning"></span> <?php
                    if ($licenseData->license === 'invalid') {
                        _e( 'invalid', 'wp-asset-clean-up' );
                        ?>
                        * <small style="font-weight: 300; font-style: italic;">It looks like the license is no longer valid. Please renew it!</small>
                        <?php
                    } elseif ($licenseData->license === 'disabled') {
                        // Mark it as expired
                        Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_status', 'disabled');

                        _e( 'disabled', 'wp-asset-clean-up' );
                        ?>
                        * <small style="font-weight: 300; font-style: italic;">It looks like the license has been disabled. It usually happens when a refund has been issued. If you believe this is a mistake and the license should be active, <a target="_blank" href="https://www.gabelivan.com/contact/">please write a support ticket</a>.</small>
                        <?php
                    } else {
                        _e( 'inactive', 'wp-asset-clean-up' );
                    }
                    ?>&nbsp;&nbsp;</span>
            <?php } ?>
            <?php
            $responseArray['license_status_html'] = ob_get_clean();
        }

        if ($licenseData->license === 'expired' && $responseArray['new_license_status'] === '') {
            $responseArray['renewal_link'] = self::generateRenewalLink($licenseKeyValue, $licenseData);

            Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_renewal_link', $responseArray['renewal_link']);
        }

        if ( $responseArray['new_license_status'] === 'valid' || (isset($licenseData->license) && $licenseData->license === 'valid') ) {
            delete_option(WPACU_PLUGIN_ID . '_pro_license_renewal_link'); // no need to store the renewal link if the license is active
        }

        // Store it, and show it in case the next "check_license" response fetch would fail for any reason
        Misc::addUpdateOption(WPACU_PLUGIN_ID . '_pro_license_response', $responseArray);
        unset($licenseWrite);

        echo wp_json_encode($responseArray);

		exit();
	}

	/**
	 * @param $licenseKeyValue
	 * @param $licenseData
	 *
	 * @return string
	 */
	public static function generateRenewalLink($licenseKeyValue, $licenseData)
	{
		$licenseKeyValueHiddenInUrl = strrev(
			substr_replace(
				$licenseKeyValue,
				str_replace('.', '', uniqid('', true)),
				6,
				20
			)
		);

		// Product ID & Payment ID
		$prIdPayId = strrev( WPACU_PRO_PLUGIN_STORE_ITEM_ID.'/' . $licenseData->payment_id );

		return WPACU_PRO_PLUGIN_STORE_URL.'/checkout/?nocache=true' .
		               '&wpacu_str_one=' . $licenseKeyValueHiddenInUrl .
		               '&wpacu_str_two=' . $prIdPayId;
	}

	/**
	 * @param $licenseKeyValue
	 * @param bool $licenseData
	 *
	 * @return array|bool|mixed|object
	 */
	public function autoActivationAttempt($licenseKeyValue, $licenseData = false)
	{
        $storedKey = LicenseStatePro::readKey();

		// data to send in our API request
		$apiParams = array(
			'edd_action' => 'activate_license',
			'license'    => $licenseKeyValue,
			'item_id'    => WPACU_PRO_PLUGIN_STORE_ITEM_ID, // The ID of the item in EDD Store
			'url'        => home_url()
		);

        $apiUrl = add_query_arg( array(
            'wpacu_activation_type' => 'automatic'
        ), WPACU_PRO_PLUGIN_STORE_LICENSE_ACTION_URL );

		// Call the custom API.
		$response = self::licenseApiRequest(
            $apiUrl,
			array(
				'timeout' => 15,
				'body'    => $apiParams
			),
            'automatic_activation'
		);

		// make sure the response came back okay
		if ( ! (is_wp_error($response) || 200 !== wp_remote_retrieve_response_code($response)) ) {
			// Overwrite the $license_data with a new one, that has the license active
			$licenseData = json_decode( wp_remote_retrieve_body( $response ) );
            self::rememberCheckedLicense($storedKey, $licenseKeyValue, $licenseData);
		}

		return $licenseData;
	}

    /**
     * Store a plan received by a standalone check only while its original key is current.
     *
     * @param array|null|false $storedKey License identity observed before the HTTP request.
     * @param string $licenseKeyValue Requested license key.
     * @param mixed $licenseData Decoded response.
     *
     * @return void
     */
    private static function rememberCheckedLicense($storedKey, $licenseKeyValue, $licenseData)
    {
        if ( ! $storedKey || trim($storedKey['option_value']) !== trim($licenseKeyValue) ) {
            return;
        }

        $licenseWrite = LicenseStatePro::acquire($storedKey);
        if ($licenseWrite) {
            LicenseInfoPro::remember($licenseKeyValue, $licenseData);
        }
    }

    /**
     * @param $url
     *
     * @return string
     */
    public static function getCleanSiteUrl($url)
    {
        $url = strtolower( $url );

        // strip www subdomain
        $url = str_replace( array( '://www.', ':/www.' ), '://', $url );

        // strip protocol
        $url = str_replace( array( 'http://', 'https://', 'http:/', 'https:/' ), '', $url );

        $port = parse_url( $url, PHP_URL_PORT );

        if ( $port ) {
            // strip port number
            $url = str_replace( ':' . $port, '', $url );
        }

        return sanitize_text_field( $url );
    }

	}
