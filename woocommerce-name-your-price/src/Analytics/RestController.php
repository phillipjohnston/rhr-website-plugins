<?php
/**
 * REST API controller for NYP Analytics Reports.
 *
 * @package WooCommerce Name Your Price/Features
 * @since   4.0.0
 * @version 4.0.0
 */

namespace Backcourt\NameYourPrice\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Base class, picked by what WooCommerce has loaded.
// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound, Squiz.Commenting.ClassComment.Missing
if ( ! class_exists( __NAMESPACE__ . '\AbstractRestController' ) ) {
	if ( class_exists( '\WC_REST_Reports_Controller' ) ) {
		class AbstractRestController extends \WC_REST_Reports_Controller {}
	} else {
		class AbstractRestController extends \WP_REST_Controller {}
	}
}
// phpcs:enable Squiz.Commenting.ClassComment.Missing

/**
 * RestController class.
 */
class RestController extends AbstractRestController {

	/**
	 * Route namespace.
	 *
	 * @var string
	 */
	protected $namespace = 'wc-analytics';

	/**
	 * Route base.
	 *
	 * @var string
	 */
	protected $rest_base = 'reports/nyp';

	/**
	 * Register REST API routes.
	 */
	public function register_routes() {
		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_items' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
					'args'                => $this->get_collection_params(),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/rates',
			array(
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'resolve_rates' ),
					'permission_callback' => array( $this, 'manage_items_permissions_check' ),
					'args'                => array(
						'estimate' => array(
							'description' => __( 'Estimate rates that cannot be found using today\'s exchange rate.', 'wc_name_your_price' ),
							'type'        => 'boolean',
							'default'     => false,
						),
					),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			'/' . $this->rest_base . '/backfill',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_backfill_status' ),
					'permission_callback' => array( $this, 'get_items_permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'run_backfill' ),
					'permission_callback' => array( $this, 'manage_items_permissions_check' ),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'dismiss_backfill' ),
					'permission_callback' => array( $this, 'manage_items_permissions_check' ),
				),
			)
		);
	}

	/**
	 * Check permissions to view the report.
	 *
	 * @param \WP_REST_Request $request
	 * @return bool|\WP_Error
	 */
	public function get_items_permissions_check( $request ) {
		if ( ! current_user_can( 'view_woocommerce_reports' ) ) {
			return new \WP_Error( 'woocommerce_rest_cannot_view', __( 'Sorry, you cannot list resources.', 'wc_name_your_price' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Check permissions to change the report's data: resolve exchange rates, and run or dismiss the historical import.
	 *
	 * Matches the import's admin screen trigger, `Backfill::handle_manual_trigger()`.
	 *
	 * @since 4.0.0
	 *
	 * @param \WP_REST_Request $request
	 * @return bool|\WP_Error
	 */
	public function manage_items_permissions_check( $request ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new \WP_Error( 'woocommerce_rest_cannot_edit', __( 'Sorry, you are not allowed to change this report\'s data.', 'wc_name_your_price' ), array( 'status' => rest_authorization_required_code() ) );
		}

		return true;
	}

	/**
	 * Retrieve NYP Analytics Report Data.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_items( $request ) {
		try {
			$data_store = \WC_Data_Store::load( 'reports-nyp' );
		} catch ( \Exception $e ) {
			$data_store = new DataStore();
		}

		$params = $request->get_params();
		foreach ( array( 'before', 'after', 'products', 'currency' ) as $param_key ) {
			if ( isset( $params[ $param_key ] ) && '' === trim( (string) $params[ $param_key ] ) ) {
				unset( $params[ $param_key ] );
			}
		}

		$data = (array) $data_store->get_data( $params );

		// The report itself is cached, but the backfill state changes underneath it, so it is read fresh on every request.
		$data['backfill_status'] = array(
			'needs_backfill' => Backfill::needs_backfill(),
			'progress'       => Backfill::get_progress(),
		);

		return rest_ensure_response( $data );
	}

	/**
	 * Collection parameters.
	 *
	 * @return array
	 */
	public function get_collection_params() {
		return array(
			'after'    => array(
				'description'       => __( 'Limit response to resources published after a given date.', 'wc_name_your_price' ),
				'type'              => 'string',
				'format'            => 'date-time',
				'validate_callback' => 'rest_validate_request_arg',
			),
			'before'   => array(
				'description'       => __( 'Limit response to resources published before a given date.', 'wc_name_your_price' ),
				'type'              => 'string',
				'format'            => 'date-time',
				'validate_callback' => 'rest_validate_request_arg',
			),
			'products' => array(
				'description'       => __( 'Limit response to resources assigned to specific product IDs.', 'wc_name_your_price' ),
				'type'              => 'string',
				'validate_callback' => 'rest_validate_request_arg',
			),
			'currency' => array(
				'description'       => __( 'Currency to report in. "base" converts every order to the store currency at its own exchange rate; an ISO code shows only that currency, unconverted.', 'wc_name_your_price' ),
				'type'              => 'string',
				'default'           => 'base',
				'validate_callback' => 'rest_validate_request_arg',
			),
			'page'     => array(
				'description'       => __( 'Current page of the collection.', 'wc_name_your_price' ),
				'type'              => 'integer',
				'default'           => 1,
				'sanitize_callback' => 'absint',
			),
			'per_page' => array(
				'description'       => __( 'Maximum number of items to be returned in result set.', 'wc_name_your_price' ),
				'type'              => 'integer',
				'default'           => 25,
				'sanitize_callback' => 'absint',
			),
		);
	}

	/**
	 * Get backfill progress status.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function get_backfill_status( $request ) {
		$progress = Backfill::get_progress();
		return rest_ensure_response( $progress );
	}

	/**
	 * Run manual backfill tool via REST API.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function run_backfill( $request ) {
		$backfill_instance = Backfill::get_instance();
		$result            = $backfill_instance->start_backfill();

		return rest_ensure_response(
			array(
				'success' => true,
				'status'  => isset( $result['status'] ) ? $result['status'] : 'running',
				'message' => isset( $result['message'] ) ? $result['message'] : __( 'Historical backfill process initiated.', 'wc_name_your_price' ),
				'updated' => isset( $result['updated'] ) ? $result['updated'] : 0,
				'scanned' => isset( $result['scanned'] ) ? $result['scanned'] : 0,
			)
		);
	}

	/**
	 * Resolve exchange rates for historical items that have none, optionally estimating them.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function resolve_rates( $request ) {
		$result = Backfill::get_instance()->start_rate_resolution( (bool) $request->get_param( 'estimate' ) );

		return rest_ensure_response(
			array(
				'success'     => true,
				'status'      => $result['status'],
				'unconverted' => $result['unconverted'],
			)
		);
	}

	/**
	 * Dismiss historical backfill.
	 *
	 * @param \WP_REST_Request $request
	 * @return \WP_REST_Response
	 */
	public function dismiss_backfill( $request ) {
		$backfill_instance = Backfill::get_instance();
		$backfill_instance->dismiss_backfill();

		return rest_ensure_response(
			array(
				'success'   => true,
				'status'    => 'completed',
				'completed' => true,
				'message'   => __( 'Historical data import prompt dismissed.', 'wc_name_your_price' ),
			)
		);
	}
}
