<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MiscArray;

use WpAssetCleanUp\Admin\AssetsManagerAdmin;

/*
 * Note: Methods here are triggered by actions from \WpAssetCleanUp\saveLoadExceptions()
 * e.g. wpacu_pro_clear_load_exceptions, wpacu_pro_update_load_exceptions
 */

/**
 * Class LoadExceptions
 * @package WpAssetCleanUpPro
 */
class LoadExceptionsPro
{
	/**
	 * List of load exceptions on a page level for pages such as 404, search, date, author, custom post type archive page
	 *
	 * @var array
	 */
	public $extrasLoadExceptions = array();

	/**
	 *
	 */
	public function init()
	{
		// Load exceptions for specific pages: taxonomy (category, tag, etc.), author, date, 404, search results, custom post type archive page
		add_action( 'wpacu_pro_clear_load_exceptions',       array( $this, 'clearLoadExceptions' ) );
		add_action( 'wpacu_pro_update_load_exceptions',      array( $this, 'updateLoadExceptions' ) );

		add_filter( 'wpacu_load_exceptions_page_level_json', array( $this, 'getLoadExceptionsPageLevelJson' ) );

		// Managing "Load it (make an exception) for URLs matching this RegExp" is made in UpdatePro.php
	}

	/**
	 * @return string
	 */
	private function getDashboardArchiveType()
	{
		return isset($_POST['wpacu_archive_page_type']) ? sanitize_text_field($_POST['wpacu_archive_page_type']) : '';
	}

	/**
	 * @return int
	 */
	private function getDashboardArchiveTermId()
	{
		return isset($_POST['wpacu_archive_term_id']) ? (int)$_POST['wpacu_archive_term_id'] : 0;
	}

	/**
	 * @return int
	 */
	private function getDashboardArchiveAuthorId()
	{
		return isset($_POST['wpacu_archive_author_id']) ? (int)$_POST['wpacu_archive_author_id'] : 0;
	}

    /**
     * @return mixed|string
     */
    public function getLoadExceptionsPageLevelJson()
    {
        /*
         * [START] DASHBOARD VIEW ONLY
         */
        if (is_admin() && Main::instance()->settings['dashboard_show']) {
            /*
             * Direct taxonomy edit screen:
             * /wp-admin/term.php?taxonomy=category&tag_ID=1
             *
             * Keep both variants because older code might submit `tag_id`,
             * while WordPress normally uses `tag_ID`.
             */
            $termId = 0;

            if (isset($_REQUEST['tag_id'])) {
                $termId = (int) $_REQUEST['tag_id'];
            } elseif (isset($_REQUEST['tag_ID'])) {
                $termId = (int) $_REQUEST['tag_ID'];
            }

            if ($termId > 0) {
                return get_term_meta($termId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', true);
            }

            /*
             * Dashboard CSS/JS Manager contexts.
             */
            $dashboardLoadExceptions = $this->getLoadExceptionsPageLevelJsonForDashboard();

            if ($dashboardLoadExceptions !== null) {
                return $dashboardLoadExceptions;
            }

            return '';
        }
        /*
         * [END] DASHBOARD VIEW ONLY
         */

        /*
         * [START] FRONT-END VIEW ONLY
         */
        global $wp_query;

        /*
         * Taxonomy page.
         */
        $object = $wp_query->get_queried_object();

        if (isset($object->taxonomy, $object->term_id)) {
            return get_term_meta(
                $object->term_id,
                '_' . WPACU_PLUGIN_ID . '_load_exceptions',
                true
            );
        }

        /*
         * Author archive.
         */
        if (is_author()) {
            $authorId = MainPro::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__);

            if ($authorId !== null) {
                return get_user_meta(
                    $authorId,
                    '_' . WPACU_PLUGIN_ID . '_load_exceptions',
                    true
                );
            }
        }

        /*
         * 404.
         */
        if (is_404()) {
            return $this->getLoadExceptionsForExtraPage('404');
        }

        /*
         * Search.
         */
        if (Main::isWpDefaultSearchPage()) {
            return $this->getLoadExceptionsForExtraPage('search');
        }

        /*
         * Date archive.
         */
        if (is_date()) {
            return $this->getLoadExceptionsForExtraPage('date');
        }

        /*
         * Custom post type archive.
         */
        if ($customPostTypeObj = MainPro::isCustomPostTypeArchivePage()) {
            $targetKey = self::getDashboardLoadExceptionsTargetKey('custom_post_type_archive', $customPostTypeObj->name);
            return $targetKey !== '' ? $this->getLoadExceptionsForExtraPage($targetKey) : '';
        }
        /*
         * [END] FRONT-END VIEW ONLY
         */

        return '';
    }

    /**
     * Build the storage key used for archive-level load exceptions.
     *
     * @param string $archiveType
     * @param string $postType
     *
     * @return string
     */
    private function getDashboardLoadExceptionsTargetKey($archiveType, $postType = '')
    {
        $archiveType = sanitize_key($archiveType);

        if ($archiveType !== 'custom_post_type_archive') {
            return $archiveType;
        }

        if ($postType === '') {
            $postType = $this->getDashboardArchivePostType();
        }

        $postType = sanitize_key($postType);

        return $postType !== '' ? 'custom_post_type_archive_' . $postType : '';
    }

    /**
     * @return array|null
     */
    private function getDashboardArchiveContext()
    {
        /*
         * AJAX request.
         */
        if (isset($_REQUEST['page_type'])) {
            $pageType = sanitize_key(wp_unslash($_REQUEST['page_type']));

            $context = array(
                'page_type' => $pageType,
            );

            if ($pageType === 'custom_post_type_archive') {
                $context['post_type'] = isset($_REQUEST['archive_post_type'])
                    ? sanitize_key(wp_unslash($_REQUEST['archive_post_type']))
                    : '';
            }

            if (isset($_REQUEST['term_id'])) {
                $context['term_id'] = (int) $_REQUEST['term_id'];
            }

            if (isset($_REQUEST['author_id'])) {
                $context['author_id'] = (int) $_REQUEST['author_id'];
            }

            return $context;
        }

        /*
         * Normal Dashboard page request.
         */
        if ( ! isset($_REQUEST['page'], $_REQUEST['wpacu_for'])
            || $_REQUEST['page'] !== WPACU_PLUGIN_ID . '_assets_manager' ) {
            return null;
        }

        $wpacuFor = sanitize_key(wp_unslash($_REQUEST['wpacu_for']));

        if ($wpacuFor === 'custom_post_types') {
            $archivePageType = isset($_REQUEST['wpacu_archive_page_type'])
                ? sanitize_key(wp_unslash($_REQUEST['wpacu_archive_page_type']))
                : '';

            if ($archivePageType === 'custom_post_type_archive') {
                return array(
                    'page_type' => 'custom_post_type_archive',
                    'post_type' => isset($_REQUEST['wpacu_archive_post_type'])
                        ? sanitize_key(wp_unslash($_REQUEST['wpacu_archive_post_type']))
                        : '',
                );
            }
        }

        return array(
            'page_type' => $wpacuFor,
            'term_id'   => isset($_REQUEST['wpacu_term_id']) ? (int) $_REQUEST['wpacu_term_id'] : 0,
            'author_id' => isset($_REQUEST['wpacu_author_id']) ? (int) $_REQUEST['wpacu_author_id'] : 0,
        );
    }

    /**
     * @return mixed|string|null
     */
    private function getLoadExceptionsPageLevelJsonForDashboard()
    {
        $context = $this->getDashboardArchiveContext();

        if ($context === null) {
            return null;
        }

        $pageType = $context['page_type'];

        if ($pageType === 'custom_post_type_archive') {
            $postType = $context['post_type'];

            if ( ! $postType ) {
                return '';
            }

            return $this->getLoadExceptionsForExtraPage('custom_post_type_archive_' . $postType);
        }

        if (in_array($pageType, array('search', 'date'), true)) {
            return $this->getLoadExceptionsForExtraPage($pageType);
        }

        if ($pageType === '404' || $pageType === '404_not_found') {
            return $this->getLoadExceptionsForExtraPage('404');
        }

        if (in_array($pageType, array('category', 'tag', 'custom_taxonomy', 'custom_taxonomies'), true)) {
            $termId = isset($context['term_id']) ? (int) $context['term_id'] : 0;

            return $termId > 0
                ? get_term_meta($termId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', true)
                : '';
        }

        if ($pageType === 'author') {
            $authorId = isset($context['author_id']) ? (int) $context['author_id'] : 0;

            if ($authorId < 1) {
                $authorId = (int)AssetsManagerAdmin::getSingleUserIdForAuthorArchive();
            }

            return $authorId > 0
                ? get_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', true)
                : '';
        }

        return null;
    }

	/**
	 * This will retrieve all page level load exceptions for A SPECIFIC `EXTRA` PAGE (either 404, search, date, author or custom post type archive)
	 *
	 *
	 * @param $for
	 *
	 * @return string
	 */
	public function getLoadExceptionsForExtraPage($for)
	{
		$extrasExceptions = $this->getAllExtrasLoadExceptions();

		if ( ! empty($extrasExceptions[$for]) ) {
			return wp_json_encode($extrasExceptions[$for]);
		}

		return '';
	}

	/**
	 * This will retrieve all page level load exceptions for ALL `EXTRA` PAGES (404, search, date, author, custom post type archive)
	 *
	 * @return array|mixed|object
	 */
	public function getAllExtrasLoadExceptions()
	{
		if (empty($this->extrasLoadExceptions)) {
			$extrasLoadExceptionsJson = get_option( WPACU_PLUGIN_ID . '_extras_load_exceptions', '');

			if ($extrasLoadExceptionsJson === '') {
				$this->extrasLoadExceptions = array(); // no exceptions stored in the `options` table
			} else {
				$this->extrasLoadExceptions = json_decode( $extrasLoadExceptionsJson, true );

				if (wpacuJsonLastError() !== JSON_ERROR_NONE ) {
					$this->extrasLoadExceptions = array();
				}
			}

			// No errors? The JSON format is valid and there are exceptions; return them
			return $this->extrasLoadExceptions;
		}

		return $this->extrasLoadExceptions;
	}

	/*
	 * Triggers for: is_archive(), author, search, 404 pages
	 * Called from \WpAssetCleanUp\saveLoadExceptions which triggers by default
	 * for singular page and home/front page (in the lite version)
	*/
	public function clearLoadExceptions()
	{
		/*
		 * [START] DASHBOARD VIEW ONLY
		*/
			if (isset($_REQUEST['tag_ID']) && Main::instance()->settings['dashboard_show'] && is_admin()) {
				$termId = (int)$_REQUEST['tag_ID'];

				if ($termId > 0 && term_exists($termId)) {
                    $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);

                    foreach ($allTaxIds as $taxId) {
                        delete_term_meta($taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions');
                    }
				}
			}

            if ( is_admin() && Main::instance()->settings['dashboard_show'] && ($archiveType = $this->getDashboardArchiveType()) ) {
                if ($archiveType === 'taxonomy') {
                    $termId = $this->getDashboardArchiveTermId();

                    if ($termId > 0 && term_exists($termId)) {
                        $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);

                        foreach ($allTaxIds as $taxId) {
                            delete_term_meta($taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions');
                        }
                    }
                } elseif ($archiveType === 'author') {
                    $authorId = $this->getDashboardArchiveAuthorId();

                    if ($authorId > 0) {
                        global $wpdb;

                        $wpdb->delete(
                            $wpdb->usermeta,
                            array(
                                'user_id'  => $authorId,
                                'meta_key' => '_' . WPACU_PLUGIN_ID . '_load_exceptions',
                            )
                        );
                    }
                } elseif ($archiveType === 'custom_post_type_archive') {
                    $postType = $this->getDashboardArchivePostType();

                    if ($postType) {
                        $targetKey = self::getDashboardLoadExceptionsTargetKey('custom_post_type_archive', $postType);

                        $loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

                        if ($targetKey !== '' && array_key_exists($targetKey, $loadExtrasExceptions)) {
                            unset($loadExtrasExceptions[$targetKey]);
                            $this->updateExtrasLoadExceptions($loadExtrasExceptions);
                        }
                    }
                } elseif (in_array($archiveType, array('404', 'search', 'date'), true)) {
                    $loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

                    if (array_key_exists($archiveType, $loadExtrasExceptions)) {
                        unset($loadExtrasExceptions[$archiveType]);
                        $this->updateExtrasLoadExceptions($loadExtrasExceptions);
                    }
                }
            }
		/*
		 * [END] DASHBOARD VIEW ONLY
		*/

		// The code below should trigger only in front-end view while managing the assets; No need to have it run within the Dashboard
		// because managing CSS/JS for author, 404, search and date pages is done ONLY within the front-end view
		if (is_admin() || ! Main::instance()->isFrontendEditView) {
			return;
		}

		/*
		 * [START] FRONT-END VIEW ONLY
		*/
			global $wp_query, $wpdb;

			$object = $wp_query->get_queried_object();

			/*
			* Taxonomy page (e.g. 'product_cat' (WooCommerce) or default WordPress 'category', 'post_tag')
			*/
			if (isset($object->taxonomy, $object->term_id)) {
                $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $object->term_id);

                foreach ($allTaxIds as $taxId) {
                    delete_term_meta($taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions');
                }
			}

			/*
			 * Author page
			 * */
			if (is_author()) {
				$authorId = MainPro::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__);

				if ($authorId !== null) {
					$wpdb->delete( $wpdb->usermeta, array('user_id' => $authorId, 'meta_key' => '_' . WPACU_PLUGIN_ID . '_load_exceptions') );
				}
			}

			/*
			 * 404 (Not Found) Page
			*/
			elseif (is_404()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

				if ( ! empty($loadExtrasExceptions['404']) ) {
					unset($loadExtrasExceptions['404']); // clear
					$this->updateExtrasLoadExceptions($loadExtrasExceptions);
				}
			}

			/*
			 * Search page / WooCommerce Search page
			 * */
			elseif (Main::isWpDefaultSearchPage()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

				if ( ! empty($loadExtrasExceptions['search']) ) {
					unset($loadExtrasExceptions['search']); // clear
					$this->updateExtrasLoadExceptions($loadExtrasExceptions);
				}
			}

			/*
			 * Date Page
			*/
			elseif (is_date()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

				if ( ! empty($loadExtrasExceptions['date']) ) {
					unset($loadExtrasExceptions['date']); // clear
					$this->updateExtrasLoadExceptions($loadExtrasExceptions);
				}
			}

			/*
			* Archive custom post type page
			* */
			elseif ($customPostTypeObj = MainPro::isCustomPostTypeArchivePage()) {
                $targetKey = self::getDashboardLoadExceptionsTargetKey('custom_post_type_archive', $customPostTypeObj->name);

				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();

				if ( ! empty($loadExtrasExceptions[$targetKey]) ) {
					unset($loadExtrasExceptions[$targetKey]); // clear
					$this->updateExtrasLoadExceptions($loadExtrasExceptions);
				}
			}
		/*
		 * [END] FRONT-END VIEW ONLY
		*/
	}

	/**
	 * @param $jsonLoadExceptions
	 */
	public function updateLoadExceptions($jsonLoadExceptions)
	{
		/*
		 * [START] DASHBOARD VIEW ONLY
		*/
			if ( isset( $_REQUEST['tag_ID']) && is_admin() && Main::instance()->settings['dashboard_show'] ) {
				// Dashboard View
				$termId = (int)$_REQUEST['tag_ID'];

                if ( $termId > 0 && term_exists($termId) ) {
                    $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);

                    if ( ! empty( $allTaxIds ) ) {
                        foreach ( $allTaxIds as $taxId ) {
                            if ( ! add_term_meta( $taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions, true) ) {
                                update_term_meta( $taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions );
                            }
                        }
                    }
                }
			}

			if (is_admin() && Main::instance()->settings['dashboard_show'] && ($archiveType = $this->getDashboardArchiveType())) {
				if ($archiveType === 'taxonomy') {
					$termId = $this->getDashboardArchiveTermId();

					if ($termId > 0 && term_exists($termId)) {
						$allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);

						if ( ! empty($allTaxIds) ) {
							foreach ($allTaxIds as $taxId) {
								if ( ! add_term_meta($taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions, true) ) {
									update_term_meta($taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions);
								}
							}
						}
					}
				} elseif ($archiveType === 'author') {
					$authorId = $this->getDashboardArchiveAuthorId();

					if ($authorId > 0 && ! add_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions, true)) {
						update_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions);
					}
                } elseif (in_array($archiveType, array('custom_post_type_archive', '404', 'search', 'date'), true)) {
                    $targetKey = self::getDashboardLoadExceptionsTargetKey($archiveType);

                    if ($targetKey !== '') {
                        $loadExtrasExceptions = $this->getAllExtrasLoadExceptions();
                        $loadExtrasExceptions[$targetKey] = json_decode($jsonLoadExceptions, true);
                        $this->updateExtrasLoadExceptions($loadExtrasExceptions);
                    }
                }
			}
		/*
		 * [END] DASHBOARD VIEW ONLY
		*/

		// The code below should trigger only in front-end view while managing the assets; No need to have it run within the Dashboard
		// because managing CSS/JS for author, 404, search and date pages is done ONLY within the front-end view
		if (is_admin() || ! Main::instance()->isFrontendEditView) {
			return;
		}

		/*
		 * [START] FRONT-END VIEW ONLY
		*/
			global $wp_query;

			$object = $wp_query->get_queried_object();

			/*
			* Taxonomy page (e.g. 'product_cat' (WooCommerce) or default WordPress 'category', 'post_tag')
			*/
			if ( isset( $object->taxonomy, $object->term_id ) && ! add_term_meta( $object->term_id, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions, true ) ) {
                $allTaxIds = apply_filters( 'wpacu_get_all_assoc_tax_ids', $object->term_id );

                foreach ( $allTaxIds as $taxId ) {
                    update_term_meta( $taxId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions );
                }
			}

			/*
			 * Author page
			 * */
			$authorId = MainPro::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__);

			if ( $authorId !== null && ! add_user_meta( $authorId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions, true ) ) {
				update_user_meta( $authorId, '_' . WPACU_PLUGIN_ID . '_load_exceptions', $jsonLoadExceptions );
			}

			/*
			 * 404 (Not Found) Page
			 * */
			elseif (is_404()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();
				$loadExtrasExceptions['404'] = json_decode($jsonLoadExceptions, true);
				$this->updateExtrasLoadExceptions($loadExtrasExceptions);
			}

			/*
			* WordPress Default Search Page
			* */
			elseif (Main::isWpDefaultSearchPage()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();
				$loadExtrasExceptions['search'] = json_decode($jsonLoadExceptions, true);
				$this->updateExtrasLoadExceptions($loadExtrasExceptions);
			}

			/*
			* WordPress Date Page
			* */
			elseif (is_date()) {
				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();
				$loadExtrasExceptions['date'] = json_decode($jsonLoadExceptions, true);
				$this->updateExtrasLoadExceptions($loadExtrasExceptions);
			}

			/*
			* Archive custom post type page
			* */
			elseif ($customPostTypeObj = MainPro::isCustomPostTypeArchivePage()) {
                $targetKey = self::getDashboardLoadExceptionsTargetKey('custom_post_type_archive', $customPostTypeObj->name);

				$loadExtrasExceptions = $this->getAllExtrasLoadExceptions();
				$loadExtrasExceptions[$targetKey] = json_decode($jsonLoadExceptions, true);

				$this->updateExtrasLoadExceptions($loadExtrasExceptions);
			}
		/*
		 * [END] FRONT-END VIEW ONLY
		*/
	}

    /**
     * @return string
     */
    private function getDashboardArchivePostType()
    {
        if (isset($_REQUEST['wpacu_archive_post_type'])) {
            return sanitize_key(wp_unslash($_REQUEST['wpacu_archive_post_type']));
        }

        if (isset($_REQUEST['archive_post_type'])) {
            return sanitize_key(wp_unslash($_REQUEST['archive_post_type']));
        }

        return '';
    }

	/**
	 * @param array $loadExtrasExceptions
	 */
	public function updateExtrasLoadExceptions($loadExtrasExceptions = array())
	{
		$loadExtrasExceptionsJson = wp_json_encode(MiscArray::filterList($loadExtrasExceptions));
		Misc::addUpdateOption( WPACU_PLUGIN_ID . '_extras_load_exceptions', $loadExtrasExceptionsJson);
	}
}
