<?php
namespace WpAssetCleanUpPro;

/**
 * Allows plugins to use their own update API.
 *
 * @author Easy Digital Downloads
 * @version 1.9.2
 */
class PluginUpdaterPro {

	/**
	 * @var string
	 */
	private $api_url              = '';
    /**
     * @var array|null
     */
    private $api_data             = array();
	private $plugin_file          = '';
	private $name                 = '';
	private $slug                 = '';
	private $version              = '';
	private $wp_override          = false;
	private $beta                 = false;
	private $failed_request_cache_key;

	/**
	 * Class constructor.
	 *
	 * @uses plugin_basename()
	 * @uses hook()
	 *
	 * @param string  $_api_url     The URL pointing to the custom API endpoint.
	 * @param string  $_plugin_file Path to the plugin file.
	 * @param array   $_api_data    Optional data to send with API calls.
	 */
	public function __construct( $_api_url, $_plugin_file, $_api_data = null ) {
		global $edd_plugin_data;

		$this->api_url                  = trailingslashit( $_api_url );
		$this->api_data                 = $_api_data;
		$this->plugin_file              = $_plugin_file;
		$this->name                     = plugin_basename( $_plugin_file );
		$this->slug                     = basename( $_plugin_file, '.php' );
		$this->version                  = $_api_data['version'];
		$this->wp_override              = isset( $_api_data['wp_override'] ) ? (bool) $_api_data['wp_override'] : false;
		$this->beta                     = ! empty( $this->api_data['beta'] ) ? true : false;
		$this->failed_request_cache_key = WPACU_PLUGIN_ID . '_edd_sl_failed_http_' . md5( $this->api_url );

		$edd_plugin_data[ $this->slug ] = $this->api_data;

		/**
		 * Fires after the $edd_plugin_data is set up.
		 *
		 * @since x.x.x
		 *
		 * @param array $edd_plugin_data Array of EDD SL plugin data.
		 */
		do_action( 'post_edd_sl_plugin_updater_setup', $edd_plugin_data );



        // [WPACU Custom]
        add_action('admin_init', function() {
            if ( ! current_user_can('update_plugins') ) {
                return;
            }

            if (isset($_GET['wpacu_force_plugin_updater'])) {
                check_admin_referer('wpacu_force_plugin_updater');
                $this->force_plugin_updater();

                set_transient(
                    WPACU_PLUGIN_ID . '_plugin_updater_forced_' . get_current_user_id(),
                    true,
                    MINUTE_IN_SECONDS
                );

                wp_safe_redirect(admin_url('plugins.php'));
                exit();
            }

            $noticeTransient = WPACU_PLUGIN_ID . '_plugin_updater_forced_' . get_current_user_id();

            if (get_transient($noticeTransient)) {
                delete_transient($noticeTransient);

                add_action('admin_notices', function() {
                    ?>
                    <div class="notice wpacu-notice-info is-dismissible">
                        <strong>Asset CleanUp Pro:</strong> The plugin versioning cache was cleared and a check for a new version was made. If there's any new release, it will be mentioned in the list below (in yellow background below the plugin title). Otherwise, you're already using the latest version.
                    </div>
                    <?php
                });
            }
        });
        // [/WPACU Custom]
    }

	/**
	 * Set up WordPress filters to hook into WP's update process.
	 *
	 * @uses add_filter()
	 *
	 * @return void
	 */
	public function init() {
		add_filter( 'pre_set_site_transient_update_plugins', array( $this, 'pre_set_check_update') );
		add_filter( 'plugins_api', array( $this, 'plugins_api_filter' ), 10, 3 );
		add_action( 'after_plugin_row', array( $this, 'show_update_notification' ), 10, 2 );
		add_action( 'admin_init', array( $this, 'show_changelog' ) );

        add_action( 'wp_ajax_'.WPACU_PLUGIN_ID.'_pro_force_plugin_updater', array($this, 'ajax_force_plugin_updater') );
        add_action( 'admin_footer', array( $this, 'admin_footer_scripts' ) );
    }

	/**
	 * Check if there's a new version before gathering further information and showing any update notification
	 *
	 * @return bool
	 */
	public function decide_to_call_repo() {
		$check_latest_version_response_code = false;

		$response = wp_safe_remote_get( 'https://drm6aghn7w1h8.cloudfront.net/_wpacu-pro-latest-version.txt' );

		if ( ! is_wp_error( $response ) ) {
			$check_latest_version_response_code = $response['response']['code'];
		}

		$latest_version_check_response_successful = ! is_wp_error( $check_latest_version_response_code ) &&
            $check_latest_version_response_code >= 200 &&
            $check_latest_version_response_code < 300;

		if ($latest_version_check_response_successful && isset($response['body']) && $response['body']) {
			$latest_version = trim($response['body']);

            if ( ! preg_match('/^\d+\.\d+\.\d+(?:\.\d+)*$/', $latest_version) ) {
                return false;
            }

            if (version_compare($latest_version, WPACU_PRO_PLUGIN_VERSION, '>')) {
                return true;
            }
		}

		return false;
	}

    /**
     * @param mixed $_transient_data
     *
     * e.g. v1.2.7.3 issue
     *
     * @return object
     */
    private function remove_legacy_wrong_update_entry( $_transient_data ) {
        $_transient_data = $this->normalize_update_transient_data( $_transient_data );

        $pluginDir = dirname( $this->name );

        if ( $pluginDir === '.' || $pluginDir === '' ) {
            return $_transient_data;
        }

        $legacyWrongPluginBasename = $pluginDir . '/early-triggers.php';

        foreach ( array( 'response', 'no_update', 'checked' ) as $property ) {
            if ( isset( $_transient_data->{$property} ) && is_array( $_transient_data->{$property} ) ) {
                unset( $_transient_data->{$property}[ $legacyWrongPluginBasename ] );
            }
        }

        return $_transient_data;
    }

	/**
	 * Check for Updates at the defined API endpoint and modify the update array.
	 *
	 * This function dives into the update API just when WordPress creates its update array,
	 * then adds a custom API call and injects the custom plugin data retrieved from the API.
	 * It is reassembled from parts of the native WordPress plugin update code.
	 * See wp-includes/update.php line 121 for the original wp_update_plugins() function.
	 *
	 * @uses api_request()
	 *
	 * @param array   $_transient_data Update array build by WordPress.
	 * @return array Modified update array with custom plugin data.
	 */
	public function pre_set_check_update( $_transient_data ) {
        if (doing_action('admin_post_wpacu_remove_local_license')) {
            return $_transient_data;
        }

        $_transient_data = $this->normalize_update_transient_data( $_transient_data );

        $_transient_data = $this->remove_legacy_wrong_update_entry( $_transient_data );

        if ( ! $this->decide_to_call_repo() ) {
            return $_transient_data;
        }

        $this->clear_cache_from_edd();

		if ( ! empty( $_transient_data->response ) && ! empty( $_transient_data->response[ $this->name ] ) && false === $this->wp_override ) {
			return $_transient_data;
		}

		$current = $this->get_repo_api_data();

		if ( false !== $current && is_object( $current ) && isset( $current->new_version ) ) {
			if ( version_compare( $this->version, $current->new_version, '<' ) ) {
				$_transient_data->response[ $this->name ] = $current;
			} else {
				// Populating the no_update information is required to support auto-updates in WordPress 5.5.
				$_transient_data->no_update[ $this->name ] = $current;
			}
		}
		$_transient_data->last_checked           = time();
		$_transient_data->checked[ $this->name ] = $this->version;

		return $_transient_data;
	}

    /**
     * @return void
     */
    public function force_reset_update_plugins_site_transient_for_wpacu() {
        $_transient_data = get_site_transient('update_plugins');

        $_transient_data = $this->normalize_update_transient_data( $_transient_data );

        $_transient_data = $this->remove_legacy_wrong_update_entry( $_transient_data );

        $current = $this->get_repo_api_data();

        if ( false !== $current && is_object( $current ) && isset( $current->new_version ) ) {
            if ( version_compare( $this->version, $current->new_version, '<' ) ) {
                $_transient_data->response[ $this->name ] = $current;
            } else {
                // Populating the no_update information is required to support auto-updates in WordPress 5.5.
                $_transient_data->no_update[ $this->name ] = $current;
            }
        }

        $_transient_data->last_checked           = time();
        $_transient_data->checked[ $this->name ] = $this->version;

        set_site_transient('update_plugins', $_transient_data);
    }

    /**
     * If the latest version is not detected, it will force fetching it and attempt to update the plugin
     * in case a newer version is indeed detected
     *
     * @return void
     */
    public function force_update() {
        $this->force_reset_update_plugins_site_transient_for_wpacu();

        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $plugin        = $this->name;

        $title         = sprintf( __( '%s Update', 'wp-asset-clean-up-pro' ), WPACU_PRO_PLUGIN_STORE_ITEM_NAME );
        $nonce         = 'upgrade-plugin_' . $plugin;
        $url           = 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $plugin );
        $upgrader_skin = new \Plugin_Upgrader_Skin( compact( 'title', 'nonce', 'url', 'plugin' ) );
        $upgrader      = new \Plugin_Upgrader( $upgrader_skin );

        $upgrader->upgrade( $plugin );
    }

    /**
     * Makes sure the update_plugins transient has the expected object/array structure.
     *
     * @param mixed $_transient_data
     *
     * @return object
     */
    private function normalize_update_transient_data( $_transient_data ) {
        if ( ! is_object( $_transient_data ) ) {
            $_transient_data = new \stdClass();
        }

        foreach ( array( 'response', 'no_update', 'checked' ) as $property ) {
            if ( ! isset( $_transient_data->{$property} ) || ! is_array( $_transient_data->{$property} ) ) {
                $_transient_data->{$property} = array();
            }
        }

        return $_transient_data;
    }

	/**
	 * Get repo API data from store.
	 * Save to cache.
	 *
	 * @return \stdClass
	 */
	public function get_repo_api_data() {
		$version_info = $this->get_cached_version_info();

		if ( false === $version_info ) {
			$version_info = $this->api_request(
				'plugin_latest_version',
				array(
					'slug' => $this->slug,
					'beta' => $this->beta,
				)
			);
			if ( ! $version_info ) {
				return false;
			}

			// This is required for your plugin to support auto-updates in WordPress 5.5.
			$version_info->plugin = $this->name;
			$version_info->id     = $this->name;
			$version_info->tested = $this->get_tested_version( $version_info );

			$this->set_version_info_cache( $version_info );
		}

		return $version_info;
	}

	/**
	 * Gets the plugin's tested version.
	 *
	 * @since 1.9.2
	 * @param object $version_info
	 * @return null|string
	 */
	private function get_tested_version( $version_info ) {

		// There is no tested version.
		if ( empty( $version_info->tested ) ) {
			return null;
		}

		// Strip off extra version data so the result is x.y or x.y.z.
		list( $current_wp_version ) = explode( '-', get_bloginfo( 'version' ) );

		// The tested version is greater than or equal to the current WP version, no need to do anything.
		if ( version_compare( $version_info->tested, $current_wp_version, '>=' ) ) {
			return $version_info->tested;
		}
		$current_version_parts = explode( '.', $current_wp_version );
		$tested_parts          = explode( '.', $version_info->tested );

		// The current WordPress version is x.y.z, so update the tested version to match it.
		if ( isset( $current_version_parts[2] ) && $current_version_parts[0] === $tested_parts[0] && $current_version_parts[1] === $tested_parts[1] ) {
			$tested_parts[2] = $current_version_parts[2];
		}

		return implode( '.', $tested_parts );
	}

	/**
	 * Show the update notification on multisite subsites.
	 *
	 * @param string  $file
	 * @param array   $plugin
	 */
	public function show_update_notification( $file, $plugin ) {

		// Return early if in the network admin, or if this is not a multisite installation.
		if ( is_network_admin() || ! is_multisite() ) {
			return;
		}

		// Allow single site admins to see that an update is available.
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( $this->name !== $file ) {
			return;
		}

		// Do not print any message if update does not exist.
		$update_cache = get_site_transient( 'update_plugins' );

		if ( ! isset( $update_cache->response[ $this->name ] ) ) {
			if ( ! is_object( $update_cache ) ) {
				$update_cache = new \stdClass();
			}
			$update_cache->response[ $this->name ] = $this->get_repo_api_data();
		}

		// Return early if this plugin isn't in the transient->response or if the site is running the current or newer version of the plugin.
		if ( empty( $update_cache->response[ $this->name ] ) || version_compare( $this->version, $update_cache->response[ $this->name ]->new_version, '>=' ) ) {
			return;
		}

		printf(
			'<tr class="plugin-update-tr %3$s" id="%1$s-update" data-slug="%1$s" data-plugin="%2$s">',
			$this->slug,
			$file,
			in_array( $this->name, $this->get_active_plugins(), true ) ? 'active' : 'inactive'
		);

		echo '<td colspan="3" class="plugin-update colspanchange">';
		echo '<div class="update-message notice inline notice-warning notice-alt"><p>';

		$changelog_link = '';
		if ( ! empty( $update_cache->response[ $this->name ]->sections->changelog ) ) {
			$changelog_link = add_query_arg(
				array(
					'edd_sl_action' => 'view_plugin_changelog',
					'plugin'        => urlencode( $this->name ),
					'slug'          => urlencode( $this->slug ),
					'TB_iframe'     => 'true',
					'width'         => 77,
					'height'        => 911,
				),
				self_admin_url( 'index.php' )
			);
		}
		$update_link = add_query_arg(
			array(
				'action' => 'upgrade-plugin',
				'plugin' => urlencode( $this->name ),
			),
			self_admin_url( 'update.php' )
		);

		printf(
			/* translators: the plugin name. */
			esc_html__( 'There is a new version of %1$s available.', 'easy-digital-downloads' ),
			esc_html( $plugin['Name'] )
		);

		if ( ! current_user_can( 'update_plugins' ) ) {
			echo ' ';
			esc_html_e( 'Contact your network administrator to install the update.', 'easy-digital-downloads' );
		} elseif ( empty( $update_cache->response[ $this->name ]->package ) && ! empty( $changelog_link ) ) {
			echo ' ';
			printf(
				/* translators: 1. opening anchor tag, do not translate 2. the new plugin version 3. closing anchor tag, do not translate. */
				__( '%1$sView version %2$s details%3$s.', 'easy-digital-downloads' ),
				'<a target="_blank" class="thickbox open-plugin-details-modal" href="' . esc_url( $changelog_link ) . '">',
				esc_html( $update_cache->response[ $this->name ]->new_version ),
				'</a>'
			);
		} elseif ( ! empty( $changelog_link ) ) {
			echo ' ';
			printf(
				__( '%1$sView version %2$s details%3$s or %4$supdate now%5$s.', 'easy-digital-downloads' ),
				'<a target="_blank" class="thickbox open-plugin-details-modal" href="' . esc_url( $changelog_link ) . '">',
				esc_html( $update_cache->response[ $this->name ]->new_version ),
				'</a>',
				'<a target="_blank" class="update-link" href="' . esc_url( wp_nonce_url( $update_link, 'upgrade-plugin_' . $file ) ) . '">',
				'</a>'
			);
		} else {
			printf(
				' %1$s%2$s%3$s',
				'<a target="_blank" class="update-link" href="' . esc_url( wp_nonce_url( $update_link, 'upgrade-plugin_' . $file ) ) . '">',
				esc_html__( 'Update now.', 'easy-digital-downloads' ),
				'</a>'
			);
		}

		do_action( "in_plugin_update_message-{$file}", $plugin, $plugin );

		echo '</p></div></td></tr>';
	}

	/**
	 * Gets the plugins active in a multisite network.
	 *
	 * @return array
	 */
	private function get_active_plugins() {
		$active_plugins         = (array) get_option( 'active_plugins' );
		$active_network_plugins = (array) get_site_option( 'active_sitewide_plugins' );

		return array_merge( $active_plugins, array_keys( $active_network_plugins ) );
	}

	/**
	 * Updates information on the "View version x.x details" page with custom data.
	 *
	 * @uses api_request()
	 *
	 * @param mixed   $_data
	 * @param string  $_action
	 * @param object  $_args
	 * @return object $_data
	 */
	public function plugins_api_filter( $_data, $_action = '', $_args = null ) {

		if ( 'plugin_information' !== $_action ) {

			return $_data;

		}

		if ( ! isset( $_args->slug ) || ( $_args->slug !== $this->slug ) ) {

			return $_data;

		}

		$to_send = array(
			'slug'   => $this->slug,
			'is_ssl' => is_ssl(),
			'fields' => array(
				'banners' => array(),
				'reviews' => false,
				'icons'   => array(),
			),
		);

		// Get the transient where we store the api request for this plugin for 24 hours
		$edd_api_request_transient = $this->get_cached_version_info();

		//If we have no transient-saved value, run the API, set a fresh transient with the API value, and return that value too right now.
		if ( empty( $edd_api_request_transient ) ) {

			$api_response = $this->api_request( 'plugin_information', $to_send );

			// Expires in 3 hours
			$this->set_version_info_cache( $api_response );

			if ( false !== $api_response ) {
				$_data = $api_response;
			}
		} else {
			$_data = $edd_api_request_transient;
		}

		// Convert sections into an associative array, since we're getting an object, but Core expects an array.
		if ( isset( $_data->sections ) && ! is_array( $_data->sections ) ) {
			$_data->sections = $this->convert_object_to_array( $_data->sections );
		}

		// Convert banners into an associative array, since we're getting an object, but Core expects an array.
		if ( isset( $_data->banners ) && ! is_array( $_data->banners ) ) {
			$_data->banners = $this->convert_object_to_array( $_data->banners );
		}

		// Convert icons into an associative array, since we're getting an object, but Core expects an array.
		if ( isset( $_data->icons ) && ! is_array( $_data->icons ) ) {
			$_data->icons = $this->convert_object_to_array( $_data->icons );
		}

		// Convert contributors into an associative array, since we're getting an object, but Core expects an array.
		if ( isset( $_data->contributors ) && ! is_array( $_data->contributors ) ) {
			$_data->contributors = $this->convert_object_to_array( $_data->contributors );
		}

		if ( ! isset( $_data->plugin ) ) {
			$_data->plugin = $this->name;
		}

		// The get_version response uses new_version, while the plugins API expects version.
		if ( empty( $_data->version ) && ! empty( $_data->new_version ) && is_string( $_data->new_version ) ) {
			$_data->version = $_data->new_version;
		}

		return $_data;
	}

	/**
	 * Convert some objects to arrays when injecting data into the update API
	 *
	 * Some data like sections, banners, and icons are expected to be an associative array, however due to the JSON
	 * decoding, they are objects. This method allows us to pass in the object and return an associative array.
	 *
	 * @since 3.6.5
	 *
	 * @param \stdClass $data
	 *
	 * @return array
	 */
	private function convert_object_to_array( $data ) {
		if ( ! is_array( $data ) && ! is_object( $data ) ) {
			return array();
		}
		$new_data = array();
		foreach ( $data as $key => $value ) {
			$new_data[ $key ] = is_object( $value ) ? $this->convert_object_to_array( $value ) : $value;
		}

		return $new_data;
	}

	/**
	 * Disable SSL verification in order to prevent download update failures
	 *
	 * @param array   $args
	 * @param string  $url
	 * @return object $array
	 */
	public function http_request_args( $args, $url ) {

		if ( strpos( $url, 'https://' ) !== false && strpos( $url, 'edd_action=package_download' ) ) {
			$args['sslverify'] = $this->verify_ssl();
		}
		return $args;

	}

	/**
	 * Calls the API and, if successfull, returns the object delivered by the API.
	 *
	 * @uses get_bloginfo()
	 * @uses wp_remote_post()
	 * @uses is_wp_error()
	 *
	 * @param string  $_action The requested action.
	 * @param array   $_data   Parameters for the API action.
	 * @return false|object|void
	 */
	private function api_request( $_action, $_data ) {
		$data = array_merge( $this->api_data, $_data );

		if ( $data['slug'] !== $this->slug ) {
			return;
		}

		// Don't allow a plugin to ping itself
		if ( trailingslashit( home_url() ) === $this->api_url ) {
			return false;
		}

		if ( $this->request_recently_failed() ) {
			return false;
		}

		return $this->get_version_from_remote();
	}

	/**
	 * Determines if a request has recently failed.
	 *
	 * @since 1.9.1
	 *
	 * @return bool
	 */
	private function request_recently_failed() {
		$failed_request_details = get_option( $this->failed_request_cache_key );

		// Request has never failed.
		if ( empty( $failed_request_details ) || ! is_numeric( $failed_request_details ) ) {
			return false;
		}

		/*
		 * Request previously failed, but the timeout has expired.
		 * This means we're allowed to try again.
		 */
		if ( time() > $failed_request_details ) {
			delete_option( $this->failed_request_cache_key );

			return false;
		}

		return true;
	}

	/**
	 * Logs a failed HTTP request for this API URL.
	 * We set a timestamp for 1 hour from now. This prevents future API requests from being
	 * made to this domain for 1 hour. Once the timestamp is in the past, API requests
	 * will be allowed again. This way if the site is down for some reason we don't bombard
	 * it with failed API requests.
	 *
	 * @see EDD_SL_Plugin_Updater::request_recently_failed
	 *
	 * @since 1.9.1
	 */
	private function log_failed_request() {
		update_option( $this->failed_request_cache_key, strtotime( '+1 hour' ) );
	}

	/**
	 * If available, show the changelog for sites in a multisite installation.
	 */
	public function show_changelog() {

		if ( empty( $_REQUEST['edd_sl_action'] ) || 'view_plugin_changelog' !== $_REQUEST['edd_sl_action'] ) {
			return;
		}

		if ( empty( $_REQUEST['plugin'] ) ) {
			return;
		}

		if ( empty( $_REQUEST['slug'] ) || $this->slug !== $_REQUEST['slug'] ) {
			return;
		}

		if ( ! current_user_can( 'update_plugins' ) ) {
			wp_die( esc_html__( 'You do not have permission to install plugin updates', 'easy-digital-downloads' ), esc_html__( 'Error', 'easy-digital-downloads' ), array( 'response' => 403 ) );
		}

		$version_info = $this->get_repo_api_data();
		if ( isset( $version_info->sections ) ) {
			$sections = $this->convert_object_to_array( $version_info->sections );
			if ( ! empty( $sections['changelog'] ) ) {
				echo '<div style="background:#fff;padding:10px;">' . wp_kses_post( $sections['changelog'] ) . '</div>';
			}
		}

		exit;
	}

	/**
	 * Gets the current version information from the remote site.
	 *
	 * @return array|false
	 */
	private function get_version_from_remote() {
		$api_params = array(
			'edd_action'  => 'get_version',
			'license'     => ! empty( $this->api_data['license'] ) ? $this->api_data['license'] : '',
			'item_name'   => isset( $this->api_data['item_name'] ) ? $this->api_data['item_name'] : false,
			'item_id'     => isset( $this->api_data['item_id'] )   ? $this->api_data['item_id'] : false,
			'version'     => isset( $this->api_data['version'] )   ? $this->api_data['version'] : false,
			'slug'        => $this->slug,
			'author'      => $this->api_data['author'],
			'url'         => home_url(),
			'beta'        => $this->beta,
			'php_version' => PHP_VERSION,
			'wp_version'  => get_bloginfo( 'version' ),
		);

        /**
         * Filters the parameters sent in the API request.
         *
         * @param array  $api_params  The array of data sent in the request.
         * @param array  $api_data    The array of data set up in the class constructor.
         * @param string $plugin_file The full path and filename of the file.
         */
		$api_params = apply_filters( 'edd_sl_plugin_updater_api_params', $api_params, $this->api_data, $this->plugin_file );

		$request = wp_remote_post(
			$this->api_url,
			array(
				'timeout'   => 15,
				'sslverify' => $this->verify_ssl(),
				'body'      => $api_params,
			)
		);

		if ( is_wp_error( $request ) || ( 200 !== wp_remote_retrieve_response_code( $request ) ) ) {
			$this->log_failed_request();

			return false;
		}

		$request = json_decode( wp_remote_retrieve_body( $request ) );

        if ( ! is_object( $request ) || ! isset( $request->sections ) ) {
			return false;
		}

		// Prefer native JSON collections, but keep compatibility with legacy EDD SL responses.
		foreach ( array( 'sections', 'banners', 'icons' ) as $collection_key ) {
			if ( ! isset( $request->$collection_key ) ) {
				if ( 'sections' === $collection_key ) {
					return false;
				}

				$request->$collection_key = array();
				continue;
			}

			$collection = $this->normalize_remote_collection( $request->$collection_key );

			if ( false === $collection ) {
				return false;
			}

			$request->$collection_key = $collection;
		}

		if ( ! empty( $request->sections ) ) {
			foreach ( $request->sections as $key => $section ) {
				$request->$key = (array) $section;
			}
		}

		return $request;
	}

	/**
	 * Normalize collection fields returned by current and legacy EDD SL endpoints.
	 *
	 * Native arrays/objects are preferred. Some older EDD SL versions return these
	 * fields as either JSON strings or serialized PHP arrays. Object payloads are
	 * never allowed by the serialized-data fallback.
	 *
	 * @param mixed $value Remote collection value.
	 * @return array|false
	 */
	private function normalize_remote_collection( $value ) {
		if ( is_array( $value ) || is_object( $value ) ) {
			return $this->convert_object_to_array( $value );
		}

		if ( ! is_string( $value ) ) {
			return false;
		}

		$json_value = json_decode( $value, true );

		if ( JSON_ERROR_NONE === json_last_error() && is_array( $json_value ) ) {
			return $json_value;
		}

		if ( ! is_serialized( $value ) ) {
			return false;
		}

		if ( PHP_VERSION_ID >= 70000 ) {
			$legacy_value = @unserialize( trim( $value ), array( 'allowed_classes' => false ) );
		} else {
			// PHP 5.6 has no allowed_classes option. Reject serialized object tokens
			// before parsing instead of allowing remote object instantiation.
			if ( preg_match( '/(?:^|[;{}])(O|C):\d+:/', trim( $value ) ) ) {
				return false;
			}

			$legacy_value = @unserialize( trim( $value ) );
		}

		if ( ! is_array( $legacy_value ) ) {
			return false;
		}

		if ( $this->remote_collection_contains_unsafe_value( $legacy_value ) ) {
			return false;
		}

		return $legacy_value;
	}

	/**
	 * @param array $collection Parsed legacy collection.
	 * @return bool
	 */
	private function remote_collection_contains_unsafe_value( $collection ) {
		foreach ( $collection as $value ) {
			if ( is_object( $value ) || is_resource( $value ) ) {
				return true;
			}

			if ( is_array( $value ) && $this->remote_collection_contains_unsafe_value( $value ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Get the version info from the cache, if it exists.
	 *
	 * @param string $cache_key
	 * @return object|bool
	 */
	public function get_cached_version_info( $cache_key = '' ) {

		if ( empty( $cache_key ) ) {
			$cache_key = $this->get_cache_key();
		}

		$cache = get_option( $cache_key );

		// Cache is expired
		if ( ! is_array( $cache ) || empty( $cache['timeout'] ) || time() > $cache['timeout'] || ! isset( $cache['value'] ) || ! is_string( $cache['value'] ) ) {
			return false;
		}

		// We need to turn the icons into an array, thanks to WP Core forcing these into an object at some point.
		$cached_value = json_decode( $cache['value'] );

		if ( JSON_ERROR_NONE !== json_last_error() || ! is_object( $cached_value ) ) {
			delete_option( $cache_key );

			return false;
		}

		if ( ! empty( $cached_value->icons ) ) {
			$cached_value->icons = (array) $cached_value->icons;
		}

		return $cached_value;

	}

	/**
	 * Adds the plugin version information to the database.
	 *
	 * @param string $value
	 * @param string $cache_key
	 */
	public function set_version_info_cache( $value = '', $cache_key = '' ) {

		if ( empty( $cache_key ) ) {
			$cache_key = $this->get_cache_key();
		}

		$data = array(
			'timeout' => strtotime( '+3 hours' ),
			'value'   => wp_json_encode( $value ),
		);

		update_option( $cache_key, $data, 'no' );

		// Delete any duplicate option
		delete_option( 'edd_api_request_' . md5( serialize( $this->slug . $this->api_data['license'] . $this->beta ) ) );
	}

	/**
	 * Returns if the SSL of the store should be verified.
	 *
	 * @since  1.6.13
	 * @return bool
	 */
	private function verify_ssl() {
		return (bool) apply_filters( 'edd_sl_api_request_verify_ssl', true, $this );
	}

	/**
	 * Gets the unique key (option name) for a plugin.
	 *
	 * @since 1.9.0
	 * @return string
	 */
	private function get_cache_key() {
		$string = $this->slug . $this->api_data['license'] . $this->beta;

		return WPACU_PLUGIN_ID . '_edd_sl_' . md5( serialize( $string ) );
	}

    // [WPACU Custom]

    /**
     * @return void
     */
    public function clear_cache_from_edd() {
        $cache_key = $this->get_cache_key();
        delete_option($cache_key);
    }

    /*
     * This forces the plugin to re-download the data needed for plugin updates
     * This is useful when there are errors downloading the update, and we need to clear the cache
     */
    public function force_plugin_updater() {
        $this->clear_cache_from_edd();
        $this->force_reset_update_plugins_site_transient_for_wpacu();
    }

    /**
     * @return void
     */
    public function ajax_force_plugin_updater()
    {
        // Validate the nonce before processing the request
        if ( ! isset($_POST['wpacu_nonce']) || ! wp_verify_nonce($_POST['wpacu_nonce'], 'wpacu_pro_force_plugin_updater_nonce') ) {
            wp_send_json_error(['message' => 'Nonce verification failed.']);
        }

        // Ensure the user has the right permissions
        if ( ! current_user_can('update_plugins') ) {
            wp_send_json_error(['message' => 'Permission denied']);
        }

        $this->force_plugin_updater();

        wp_send_json_success(['message' => 'Cache cleared successfully']);
    }
    // [/WPACU Custom]

    /**
     * @return void
     */
    public function admin_footer_scripts()
    {
        $currentScreen = get_current_screen();

        if ( ! (isset($currentScreen->base) && $currentScreen->base === 'plugins') ) {
            return;
        }
        ?>
        <script type="text/javascript">
            document.addEventListener('DOMContentLoaded', function() {
                // Ensure this runs only on the "Plugins" page
                if ( ! document.body.classList.contains('plugins-php') ) {
                    return; // Exit if not on the Plugins page
                }

                const pluginFile = '<?php echo esc_js( $this->name ); ?>';

                // Find the update notification row with "plugin-update-tr" class and correct data-plugin
                const updateRow = document.querySelector(`tr.plugin-update-tr[data-plugin="${pluginFile}"]`);

                if (updateRow) {
                    // Send AJAX request to refresh the updater cache when an update row is detected
                    fetch('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
                        method:  'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: new URLSearchParams({
                            action:      '<?php echo esc_js( WPACU_PLUGIN_ID ); ?>_pro_force_plugin_updater',
                            wpacu_nonce: '<?php echo esc_js( wp_create_nonce( 'wpacu_pro_force_plugin_updater_nonce' ) ); ?>'
                        })
                    }).then(response => response.json()).catch(error => {});
                }
            });
        </script>
        <?php
    }
}
