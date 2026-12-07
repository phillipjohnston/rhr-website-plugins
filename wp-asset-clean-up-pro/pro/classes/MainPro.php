<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\LoadExceptions;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\MainFront;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MiscArray;
use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\Preloads;
use WpAssetCleanUp\Regex;
use WpAssetCleanUpPro\OptimiseAssets\MatchMediaLoadPro;

/**
 * Class MainPro
 * @package WpAssetCleanUpPro
 */
class MainPro
{
	/**
     * These are special unloads that once applied, it could take effect on more than one page
     *
	 * @var array[]
	 */
	public static $unloads = array(
        // e.g. Unload CSS/JS if the URI matches a specific RegEx
        'regex' => array(
            // Values saved
            'styles'              => array(),
            'scripts'             => array(),
            '_set'                => false,

            // Any matches for the current URL? It will contain the list of handles
            'current_url_matches' => array( 'styles' => array(), 'scripts' => array() )
        ),

        // e.g. Unload CSS/JS on all post types that have a specific taxonomy (e.g. 'category')
        'post_type_via_tax' => array(
	        // Values saved
	        'styles'               => array(),
	        'scripts'              => array(),
            '_set'                 => false,

	        // Any matches for the current post? It will contain the list of handles
	        'current_post_matches' => array( 'styles' => array(), 'scripts' => array() )
        ),

        // e.g. Unload CSS/JS on all "category" pages, e.g. /category/food/
        'tax' => array(
            // Values saved
            'styles'               => array(),
            'scripts'              => array(),
            // '_set' is not relevant here as the function is called several times and returns different results
            //'_set'                 => false,
            // 'current_matches' --> this key is not needed as the values for the targeted taxonomy are built directly in "styles" and "scripts" (no extra check needed)
        ),

        // e.g. Unload CSS/JS on all author archive pages, e.g. /author/[any_author_here]/
        'author' => array(
            // Values saved
            'styles'               => array(),
            'scripts'              => array(),
            // '_set' is not relevant here as the function is called several times and returns different results
            //'_set'                 => false,
            // 'current_matches' --> this key is not needed as the values for the targeted taxonomy are built directly in "styles" and "scripts" (no extra check needed)
        ),
	);

	/**
     * These are special load exceptions that once applied, it could take effect
     * on more than one page by cancelling any unload rule set for that handle
     *
	 * @var array[]
	 */
	public static $loadExceptions = array(
        'regex' => array(
	        // Values saved
	        'styles'              => array(),
	        'scripts'             => array(),
            '_set'                => false,

	        // Any matches for the current URL? It will contain the list of handles
	        'current_url_matches' => array( 'styles' => array(), 'scripts' => array() )
        ),

        'post_type_via_tax' => array(
	        // Values saved
	        'styles'               => array(),
	        'scripts'              => array(),
            // '_set' is not relevant here as the function is called several times and returns different results
            //'_set'                 => false,

	        // Any matches for the current post? It will contain the list of handles
	        'current_post_matches' => array( 'styles' => array(), 'scripts' => array() )
        ),

        // e.g. a site-wide unloading rule could be set, but a load exception can be set
        // whenever a specific (e.g. 'category') taxonomy page is visited (e.g. URL could be like /category/food/)
        'tax' => array(
            // Values saved
            'styles'               => array(),
            'scripts'              => array(),
            // '_set' is not relevant here as the function is called several times and returns different results
            //'_set'                 => false,
            // 'current_matches' --> this key is not needed as the values for the targeted taxonomy are built directly in "styles" and "scripts" (no extra check needed)
        ),

        // e.g. a site-wide unloading rule could be set, but a load exception can be set
        // whenever any author archive page is visited, e.g. /author/[any_author_here]
        'author' => array(
            // Values saved
            'styles'               => array(),
            'scripts'              => array(),
            // '_set' is not relevant here as the function is called several times and returns different results
            //'_set'                 => false,
            // 'current_matches' --> this key is not needed as the values for the targeted taxonomy are built directly in "styles" and "scripts" (no extra check needed)
        ),
    );

    /**
     * @var array[]
     */
    public static $mediaQueryLoad = array('styles' => array(), 'scripts' => array());

	/**
	 * @var array
	 */
	public $asyncScripts = array();

	/**
	 * @var array
	 */
	public $deferScripts = array();

    /**
     * It refers to script attributes applied "on this page"
     *
     * @var array
     */
    public $onThisPageScriptsAttributes = array('async' => array(), 'defer' => array());

	/**
     * It refers to script attributes applied "everywhere"
     *
	 * @var array
	 */
	public $globalScriptsAttributes = array();

	/**
	 * @var bool
	 */
	public $scriptsAttributesChecked = false;

	/**
     * It refers to all script attributes that will be aplied on the current page (both "on this page" and "everywhere")
     *
	 * @var array
	 */
	public $scriptsAttrsToApplyOnCurrentPage = array('async' => array(), 'defer' => array());

	/**
     * "not here (exception)" option
	 * @var array
	 */
	public $onThisPageScriptsAttrsNoLoad = array('async' => array(), 'defer' => array());

    /**
     * @return bool
     */
    public static function preventChangePosition()
    {
        if (! Main::instance()->areAssetRulesEnabled()) {
            return true;
        }
        if (wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES')) {
            return true;
        }

        return false;
    }

    /**
     * @param $newPositionsList
     *
     * @return mixed
     */
    public static function filterNewPositionsList($newPositionsList)
    {
        // If "Optimize CSS delivery" from "File Optimization" in WP Rocket is active,
        // then prevent Asset CleanUp (Pro) from moving CSS files from their initial location
        // to avoid duplicated CSS files loading
        if (wpacuIsPluginActive('wp-rocket/wp-rocket.php') && function_exists('get_rocket_option') && get_rocket_option('async_css')) {
            unset($newPositionsList['styles']);
        }

        return $newPositionsList;
    }

    /**
	 *
	 */
	public function init()
	{
		$this->fallbacks();

		if ( ! is_admin() && ! Main::instance()->isGetAssetsCall && Main::instance()->areAssetRulesEnabled() ) {
            if ( ! wpacuIsDefinedConstant('WPACU_NO_POSITIONS_CHANGED_FOR_ASSETS')) {
                $assetsPositions = self::getAssetsPositions();
                if ( ! empty($assetsPositions['styles']) || ! empty($assetsPositions['scripts'])) {
                    add_action('init', static function () {
                        PositionsPro::setSignatures();
                    }, 20);
                }
            }

            if ( ! wpacuIsDefinedConstant('WPACU_NO_MEDIA_QUERIES_LOAD_RULES_SET_FOR_ASSETS')) {
                $mediaQueriesLoadOnlyValid = self::getMediaQueriesLoad('only_valid');

                if ( ! empty($mediaQueriesLoadOnlyValid['styles']) || ! empty($mediaQueriesLoadOnlyValid['scripts'])) {
                    add_action('init', static function () {
                        MatchMediaLoadPro::setConditionalLoadingScripts();
                    }, 20);
                }
            }
        }

		// Legacy public filters kept for backward compatibility; the shared Main.php uses internal hooks.
		add_filter('wpacu_pro_get_assets_unloaded',           array($this, 'getAssetsUnloadedPageLevel'));

		// This filter appends to the existing "all unloaded" list, assets belonging to the is_tax(), is_author() etc. group
		// This way, they will PRINT to the list of unloaded assets for management
		add_filter('wpacu_filter_styles_list_unload',          array($this, 'filterAssets'));
		add_filter('wpacu_filter_styles_list_load_exception',  array($this, 'filterAssets'));

		add_filter('wpacu_filter_scripts_list_unload',         array($this, 'filterAssets'));
		add_filter('wpacu_filter_scripts_list_load_exception', array($this, 'filterAssets'));

		add_filter('wpacu_object_data',                        array(__CLASS__, 'wpacuObjectData'));

		if (wpacuIsDefinedConstant('WPACU_ALLOW_ONLY_UNLOAD_RULES')) {
		    return; // stop here, do not do any alteration to the LINK/SCRIPT tags as only the unloading rules are allowed
        }

		// Only valid for front-end pages
		if (! is_admin()) {
			add_filter('style_loader_tag', array($this, 'styleLoaderTag'), 10, 2);

			// Add async, defer (if selected) for the loaded scripts
			add_filter('script_loader_tag', array($this, 'scriptLoaderTag'), 10, 2);
		}
	}

    /**
	 * Retrieve Pro page-level load exceptions through the legacy public filter.
	 *
	 * @param mixed $exceptionsListJson
	 * @param string $type
	 * @param string|int $postId
	 *
	 * @return mixed
	 */
	public static function getLoadExceptionsPageLevelJson($exceptionsListJson, $type = 'post', $postId = '')
	{
		if ( $type === 'for_pro' ) {
			return apply_filters('wpacu_load_exceptions_page_level_json', $exceptionsListJson ?: '');
		}

		return $exceptionsListJson;
	}

	/**
	 * Keep the old page-level unloaded-assets filter chain alive while Main uses the internal hook.
	 *
	 * @param mixed $assetsRemoved
	 *
	 * @return mixed
	 */
	public static function getAssetsUnloadedPageLevelViaFallbacks($assetsRemoved)
	{
		return apply_filters('wpacu_pro_get_assets_unloaded_page_level', $assetsRemoved);
	}

	/**
	 * Keep the old bulk-unloads filter chain alive while Pro uses the internal hook.
	 *
	 * @param array $data
	 *
	 * @return array
	 */
	public static function getBulkUnloadsViaFallbacks($data = array())
	{
        $data = self::getBulkUnloads($data);

        return apply_filters('wpacu_pro_get_bulk_unloads', $data); // Legacy
	}

	/**
	 * Keep the old positions filter chain alive while Pro uses the internal hook.
	 *
	 * @param array $newPositionsList
	 *
	 * @return array
	 */
	public static function getNewPositionsAssetsViaFallbacks($newPositionsList)
	{
		return apply_filters('wpacu_pro_new_positions_assets', $newPositionsList);
	}

	/**
	 * @param $assetsRemoved
	 *
	 * @return mixed|string
	 */
	public function getAssetsUnloadedPageLevel($assetsRemoved)
	{
	    $bulkType = '';

        $isDashboardView = is_admin() && Main::instance()->settings['dashboard_show'];

        if ($isDashboardView) {
            $pageType = Misc::getVar('post', 'page_type');

            $is404PageContext    = $pageType === '404';
            $isSearchPageContext = $pageType === 'search';
            $isDatePageContext   = $pageType === 'date';

            $archivePostType = sanitize_key(Misc::getVar('post', 'archive_post_type'));

            $isCustomPostTypeArchiveContext = $pageType === 'custom_post_type_archive' && $archivePostType !== '';

            $customPostTypeArchiveObj = $isCustomPostTypeArchiveContext ? get_post_type_object($archivePostType) : false;

            } else {
            $is404PageContext    = is_404() ;
            $isSearchPageContext = Main::isWpDefaultSearchPage();
            $isDatePageContext   = is_date();

            $customPostTypeArchiveObj       = self::isCustomPostTypeArchivePage();
            $isCustomPostTypeArchiveContext = (bool)$customPostTypeArchiveObj;
        }

	    /*
		 * NOTE: This list only includes assets that are unloaded on a page level
		 * A 404 page will have the same unloaded assets, as it returns a 404 response (no matter which URL is requested)
		*/

        /*
         * [START] FRONT-END OR DASHBOARD TARGET PAGE CONTEXT
         */
		/*
		  *
		  * Possible pages:
		  *
		  * 404 Page: Not Found (applies to any non-existent request)
		  * Default WordPress Search Page: Applies to any search request
		  * Date Archive Page: Applies to any date
		 *
		*/

        if ( $is404PageContext || $isSearchPageContext || $isDatePageContext || $isCustomPostTypeArchiveContext ) {
            $bulkUnloadJson = get_option( WPACU_PLUGIN_ID . '_bulk_unload' );

			@json_decode( $bulkUnloadJson );

			if ( empty( $bulkUnloadJson ) || ! (wpacuJsonLastError() === JSON_ERROR_NONE ) ) {
				return $assetsRemoved;
			}

			$bulkUnload = json_decode( $bulkUnloadJson, true );

            $ruleLabel = '';

            if ($is404PageContext) {
				$bulkType = '404';     // 404 (Not Found) WordPress page (located in 404.php)
                $ruleLabel = 'Unload on this <span><strong>404 (not found)</strong></span> page';
			} elseif ($isSearchPageContext) {
				$bulkType = 'search';  // Default WordPress Search Page
                $ruleLabel = 'Unload on this <span><strong>search</strong></span> (archive) page';
			} elseif ($isDatePageContext) {
				$bulkType = 'date';    // Show posts by date page
                $ruleLabel = 'Unload on this <span><strong>date</strong></span> (archive) page';
			} elseif ($isCustomPostTypeArchiveContext) {
                $archiveName = '';

                if (isset($customPostTypeArchiveObj->name)) {
                    $archiveName = $customPostTypeArchiveObj->name;
                }

                if ($archiveName) {
                    $bulkType = 'custom_post_type_archive_' . $archiveName;
                    $ruleLabel = 'Unload on this <span><strong>' . esc_html($archiveName) . '</strong></span> (archive) page';
                }
            }

			if ( ! $bulkType ) {
				// Shouldn't reach this; it's added just in case there's any conditional missing above
				return $assetsRemoved;
			}

            foreach (array('styles', 'scripts') as $assetType) {
                if ( ! empty($bulkUnload[$assetType][$bulkType]) ) {
                    foreach ($bulkUnload[$assetType][$bulkType] as $assetHandle) {
                        Main::addAssetToUnloadReasonList($assetHandle, $assetType, array('rule_label' => $ruleLabel));
                    }
                }
            }

            return wp_json_encode( array(
				'styles'  => isset($bulkUnload['styles'][$bulkType])  ? $bulkUnload['styles'][$bulkType]  : array(),
				'scripts' => isset($bulkUnload['scripts'][$bulkType]) ? $bulkUnload['scripts'][$bulkType] : array()
			) );
		}

        /*
         * [START] TAXONOMY AND AUTHOR PAGE-LEVEL UNLOADS
         *
         * Works for:
         * - Dashboard CSS/JS Manager requests
         * - Real front-end taxonomy and author archive pages
         */
        if ($isDashboardView) {
            /*
             * Dashboard view: Taxonomy archive
             *
             * "tag_id" is sent through the request made by the CSS/JS Manager.
             * It is not the same as "tag_ID" from WordPress taxonomy edit URLs.
             */
            if (isset($_POST['tag_id']) && $_POST['tag_id']) {
                $termId = (int)$_REQUEST['tag_id'];

                if ($termId > 0) {
                    return $this->getAssetsUnloadedForTaxonomyTerm($termId, $assetsRemoved);
                }
            }

            /*
             * Dashboard view: Author archive
             */
            if (isset($_REQUEST['author_id']) && $_REQUEST['author_id']) {
                $authorId = (int)$_REQUEST['author_id'];

                if ($authorId > 0) {
                    return $this->getAssetsUnloadedForAuthor($authorId, $assetsRemoved);
                }
            }
        }

        /*
         * Front-end view: Taxonomy archive
         */
        if (MainFront::isAnyTaxPage()) {
            global $wp_query;

            $queriedObject = $wp_query->get_queried_object();

            if (
                isset($queriedObject->taxonomy, $queriedObject->term_id)
                && (int) $queriedObject->term_id > 0
            ) {
                return $this->getAssetsUnloadedForTaxonomyTerm((int) $queriedObject->term_id, $assetsRemoved);
            }
        }

        /*
         * Front-end view: Author archive
         */
        if (is_author()) {
            $authorId = self::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__);

            if ($authorId !== null && (int) $authorId > 0) {
                return $this->getAssetsUnloadedForAuthor((int) $authorId, $assetsRemoved);
            }
        }
        /*
         * [END] TAXONOMY AND AUTHOR PAGE-LEVEL UNLOADS
         */
		/*
		 * [END] FRONT-END OR DASHBOARD TARGET PAGE CONTEXT
		 */

		return $assetsRemoved;
	}

    /**
     * @param int $postId
     *
     * @return string
     */
    public static function filterAssetsUnloadedPageLevelContextKey($postId)
    {
        $postId = (int) $postId;

        // Any fetch: singular post/page/custom post type
        if ($postId > 0) {
            $postType = get_post_type($postId);

            if (is_string($postType) && $postType !== '') {
                return 'post_' . $postType . '_' . $postId;
            }

            return '';
        }

        /*
         * Dashboard AJAX request
         */
        if (is_admin()) {
            $pageType = sanitize_key(
                Misc::getVar('post', 'page_type')
            );

            if ($pageType === 'homepage') {
                return 'home';
            }

            if (in_array($pageType, array('search', 'date', '404'), true)) {
                return $pageType;
            }

            if ($pageType === 'author') {
                $authorId = (int) Misc::getVar('post', 'author_id');

                return $authorId > 0
                    ? 'author_' . $authorId
                    : '';
            }

            if ($pageType === 'taxonomy') {
                $tagId = (int) Misc::getVar('post', 'tag_id');

                $taxonomy = sanitize_key(
                    Misc::getVar('post', 'wpacu_taxonomy')
                );

                return ($tagId > 0 && $taxonomy !== '')
                    ? 'taxonomy_' . $taxonomy . '_' . $tagId
                    : '';
            }

            if ($pageType === 'custom_post_type_archive') {
                $archivePostType = sanitize_key(
                    Misc::getVar('post', 'archive_post_type')
                );

                return $archivePostType !== ''
                    ? 'custom_post_type_archive_' . $archivePostType
                    : '';
            }

            return '';
        }

        /*
         * Real front-end request
         */
        if (is_404()) {
            return '404';
        }

        if (Main::isWpDefaultSearchPage()) {
            return 'search';
        }

        if (is_date()) {
            return 'date';
        }

        if ($customPostTypeObj = self::isCustomPostTypeArchivePage()) {
            return 'custom_post_type_archive_' . $customPostTypeObj->name;
        }

        if (MainFront::isAnyTaxPage()) {
            $queriedObject = get_queried_object();

            if (
                isset($queriedObject->taxonomy, $queriedObject->term_id)
                && (int) $queriedObject->term_id > 0
            ) {
                return 'taxonomy_'
                    . sanitize_key($queriedObject->taxonomy)
                    . '_'
                    . (int) $queriedObject->term_id;
            }
        }

        if (is_author()) {
            $authorId = self::getAuthorIdOnAuthorArchivePage(
                __FILE__,
                __LINE__
            );

            if ($authorId !== null && (int) $authorId > 0) {
                return 'author_' . (int) $authorId;
            }
        }

        return ''; // e.g. unrecognized WordPress page or invalid request)
    }

    /**
     * Get page-level asset unloads for a taxonomy term.
     *
     * @param int          $termId
     * @param mixed|string $assetsRemoved
     *
     * @return mixed|string
     */
    private function getAssetsUnloadedForTaxonomyTerm($termId, $assetsRemoved)
    {
        $termId = (int) $termId;

        if ($termId < 1) {
            return $assetsRemoved;
        }

        $term = get_term($termId);

        if (
            ! $term
            || is_wp_error($term)
            || ! isset($term->taxonomy, $term->term_id)
        ) {
            return $assetsRemoved;
        }

        $jsonList = get_term_meta(
            $termId,
            '_' . WPACU_PLUGIN_ID . '_no_load',
            true
        );

        if ( ! is_string($jsonList) || $jsonList === '') {
            return $assetsRemoved;
        }

        $anyAssetsList = json_decode($jsonList, true);

        if (
            ! is_array($anyAssetsList)
            || wpacuJsonLastError() !== JSON_ERROR_NONE
        ) {
            return $assetsRemoved;
        }

        $taxonomy = get_taxonomy($term->taxonomy);

        $taxLabel = (
            $taxonomy
            && isset($taxonomy->label)
            && $taxonomy->label
        )
            ? $taxonomy->label
            : $term->taxonomy;

        foreach (array('styles', 'scripts') as $assetType) {
            if (empty($anyAssetsList[$assetType])) {
                continue;
            }

            foreach ($anyAssetsList[$assetType] as $assetHandle) {
                Main::addAssetToUnloadReasonList(
                    $assetHandle,
                    $assetType,
                    array(
                        'rule_label' =>
                            'Unload on all <span><strong>'
                            . esc_html($taxLabel)
                            . '</strong></span> taxonomy archive pages with this name: '
                            . '<span><strong>'
                            . esc_html($term->name)
                            . '</strong></span> (ID: '
                            . (int) $term->term_id
                            . ')'
                    )
                );
            }
        }

        return $jsonList;
    }

    /**
     * Get page-level asset unloads for an author archive.
     *
     * @param int          $authorId
     * @param mixed|string $assetsRemoved
     *
     * @return mixed|string
     */
    private function getAssetsUnloadedForAuthor($authorId, $assetsRemoved)
    {
        $authorId = (int) $authorId;

        if ($authorId < 1) {
            return $assetsRemoved;
        }

        $user = get_userdata($authorId);

        if ( ! $user) {
            return $assetsRemoved;
        }

        $jsonList = get_user_meta(
            $authorId,
            '_' . WPACU_PLUGIN_ID . '_no_load',
            true
        );

        if ( ! is_string($jsonList) || $jsonList === '') {
            return $assetsRemoved;
        }

        $anyAssetsList = json_decode($jsonList, true);

        if (
            ! is_array($anyAssetsList)
            || wpacuJsonLastError() !== JSON_ERROR_NONE
        ) {
            return $assetsRemoved;
        }

        $authorName = get_the_author_meta('nicename', $authorId);

        if ( ! $authorName) {
            $authorName = $user->display_name;
        }

        foreach (array('styles', 'scripts') as $assetType) {
            if (empty($anyAssetsList[$assetType])) {
                continue;
            }

            foreach ($anyAssetsList[$assetType] as $assetHandle) {
                Main::addAssetToUnloadReasonList(
                    $assetHandle,
                    $assetType,
                    array(
                        'rule_label' => 'Unload on all <span><strong>' . esc_html($authorName) . '</strong></span> author archive pages'
                    )
                );
            }
        }

        return $jsonList;
    }

	/**
	 * @param $fromFile
	 * @param $fromLine
	 *
	 * @return string|null
	 */
	public static function getAuthorIdOnAuthorArchivePage($fromFile, $fromLine)
    {
	    $authorId = null;

	    if ( is_author() ) {
		    global $wp_query;
		    $object = $wp_query->get_queried_object();

		    if (isset($object->data->ID) && $object->data->ID) {
			    $authorId = $object->data->ID;
		    } elseif (function_exists('get_the_author_meta')) {
			    $authorId = get_the_author_meta('ID');
		    }

		    if ($authorId === null) {
			    error_log(WPACU_PLUGIN_TITLE . ': Error detecting the author ID when visiting an author archive page (you can raise a ticket about this to the support team) / File: '.$fromFile.' / Line: '.$fromLine);
		    }
        }

        return $authorId;
    }

	/**
     * Get bulk unloads for taxonomy and author pages
     *
	 * @param array $data (possible values: "post_type_via_tax" or "tax_and_author")
	 *
	 * @return array
	 */
	public static function getBulkUnloads($data = array())
	{
		if ( ! isset($data['fetch']) ) {
			$data['fetch'] = 'tax_and_author'; // default
		}

		if ($data['fetch'] === 'tax_and_author') {
			global $wp_query;

			$object = $wp_query->get_queried_object();

			$isDashboardAuthorContext = Main::instance()->settings['dashboard_show']
				&& is_admin()
				&& (
					(isset($data['page_type']) && $data['page_type'] === 'author')
					|| sanitize_key(Misc::getVar('post', 'page_type', Misc::getVar('post', 'wpacu_archive_page_type', ''))) === 'author'
				);

			if (isset($object->taxonomy) && ! is_admin()) {
				// Front-end View
				$data['is_bulk_unloadable']        = true;
				$data['bulk_unloaded']['taxonomy'] = Main::instance()->getBulkUnload('taxonomy', $object->taxonomy);
				$data['bulk_unloaded_type']        = 'taxonomy';
			} elseif (isset($_REQUEST['wpacu_taxonomy']) && Main::instance()->settings['dashboard_show'] && is_admin()) {
				// Dashboard View
				$data['is_bulk_unloadable']        = true;
				$data['bulk_unloaded']['taxonomy'] = Main::instance()->getBulkUnload('taxonomy', $_REQUEST['wpacu_taxonomy']);
				$data['bulk_unloaded_type']        = 'taxonomy';
			} elseif ($isDashboardAuthorContext) {
				// Dashboard view: any author archive page
				$data['is_bulk_unloadable']      = true;
				$data['bulk_unloaded']['author'] = Main::instance()->getBulkUnload('author');
				$data['bulk_unloaded_type']      = 'author';
			} elseif (is_author()) {
				// Front-end view
				$data['is_bulk_unloadable']      = true;
				$data['bulk_unloaded']['author'] = Main::instance()->getBulkUnload('author');
				$data['bulk_unloaded_type']      = 'author';
			}
		} elseif ($data['fetch'] === 'post_type_via_tax') {
			$data['is_bulk_unloadable']                 = true;
			$data['bulk_unloaded']['post_type_via_tax'] = Main::instance()->getBulkUnload('post_type_via_tax', $data['post_type']);
			$data['bulk_unloaded_type']                 = 'post_type_via_tax';
		}

		return $data;
	}

	/**
	 * Case 1: UNLOAD style/script (based on the handle) for URLs matching a specified RegExp
	 * Case 2: LOAD (make an exception) style/script (based on the handle) for URLs matching a specified RegExp
	 *
	 * @param $for ("unloads" or "load_exceptions")
	 *
	 * @return array
	 */
	public static function getRegExRules($for)
	{
        if ($for === 'unloads' && self::$unloads['regex']['_set']) {
            return self::$unloads['regex'];
        }

        if ($for === 'load_exceptions' && self::$loadExceptions['regex']['_set']) {
			return self::$loadExceptions['regex'];
		}

		$regExes = array('styles' => array(), 'scripts' => array());

        // No RegEx rules set for any assets; stop here
        if (wpacuIsDefinedConstant('WPACU_NO_REGEX_RULES_SET_FOR_ASSETS')) {
            if ($for === 'unloads') {
                self::$unloads['regex']         = $regExes;
                self::$unloads['regex']['_set'] = true;

                return self::$unloads['regex'];
            }

            self::$loadExceptions['regex']         = $regExes;
            self::$loadExceptions['regex']['_set'] = true;

            return self::$loadExceptions['regex'];
        }

		// DB Key (how it's saved in the database)
		if ($for === 'load_exceptions') {
			$globalKey = 'load_regex';
		} else {
			$globalKey = 'unload_regex';
		}

        $regExDbList = wpacuGetGlobalData();

		if ( ! empty($regExDbList) ) {
			// Are there any load exceptions / unload RegExes?
			foreach (array('styles', 'scripts') as $assetKey) {
				if ( ! empty( $regExDbList[$assetKey][$globalKey] ) ) {
					$regExes[$assetKey] = $regExDbList[$assetKey][$globalKey];
				}
			}
		}

		if ($for === 'unloads') {
			self::$unloads['regex']         = $regExes;
			self::$unloads['regex']['_set'] = true;

			return self::$unloads['regex'];
		}

        // If not 'unloads', then 'load_exceptions'
        self::$loadExceptions['regex']         = $regExes;
        self::$loadExceptions['regex']['_set'] = true;

        return self::$loadExceptions['regex'];
	}

	/**
	 * @param $list
	 *
	 * @return array
	 */
	public function filterAssets($list)
	{
        $keyToCheck = 'pro_'.current_filter();

        if (isset($GLOBALS[$keyToCheck])) {
            return $GLOBALS[$keyToCheck];
        }

	    // [unload list]
	    if (current_filter() === 'wpacu_filter_styles_list_unload') {
		    $list = $this->filterAssetsUnloadList($list, 'styles', 'unload');
        }
		elseif (current_filter() === 'wpacu_filter_scripts_list_unload') {
			$list = $this->filterAssetsUnloadList($list, 'scripts', 'unload');
		}
		// [/unload list]

		// [load exception list]
        elseif (current_filter() === 'wpacu_filter_styles_list_load_exception') {
	        $list = $this->filterAssetsUnloadList($list, 'styles', 'load_exception');
		}
		elseif (current_filter() === 'wpacu_filter_scripts_list_load_exception') {
			$list = $this->filterAssetsUnloadList($list, 'scripts', 'load_exception');
		}
		// [/load exception list]

		$GLOBALS[$keyToCheck] = $list;
		return $list;
	}

	/**
	 * @return false|object
	 */
	public static function isCustomPostTypeArchivePage()
	{
		// There are exceptions here, when the archive page is connected to a page ID such as the WooCommerce Shop page
		if (Main::$vars['is_woo_shop_page']) {
			return false;
		}

		$wpacuQueriedObj = get_queried_object();

		$wpacuIsCustomPostTypeArchivePage = is_archive()
            && isset($wpacuQueriedObj->label, $wpacuQueriedObj->query_var, $wpacuQueriedObj->capability_type, $wpacuQueriedObj->name)
            && $wpacuQueriedObj->name && $wpacuQueriedObj->query_var
            && ( in_array($wpacuQueriedObj->capability_type, array('post', 'product'))
                 || (isset($wpacuQueriedObj->_edit_link) && $wpacuQueriedObj->_edit_link === 'post.php?post=%d') );

		if ($wpacuIsCustomPostTypeArchivePage) {
			return $wpacuQueriedObj;
		}

		return false;
	}

    /**
     * @return bool
     */
    public static function isTaxonomyEditPage()
    {
        static $isTaxonomyEditPage;

        if ($isTaxonomyEditPage !== null) {
            return $isTaxonomyEditPage;
        }

        $isTaxonomyEditPage = false;
        $currentScreen       = \get_current_screen();

        if ( $currentScreen &&
             ! empty($currentScreen->taxonomy) &&
             strpos($currentScreen->id, 'edit') !== false
        ) {
            $isTaxonomyEditPage = true;
        }

        return $isTaxonomyEditPage;
    }

    /**
     * Supply the archive context used by the manager's asset retrieval requests.
     *
     * @param array $wpacuObjectData
     *
     * @return array
     */
    public static function wpacuObjectData($wpacuObjectData)
    {
	    if (is_admin()) {
            if (MainPro::isTaxonomyEditPage() && Misc::getVar('get', 'tag_ID') && Misc::getVar('get', 'taxonomy')) {
                $wpacuObjectData['page_type']                    = 'taxonomy';
                $wpacuObjectData['tag_id']                       = (int)Misc::getVar('get', 'tag_ID');
                $wpacuObjectData['wpacu_taxonomy']               = $wpacuObjectData['tax_name'] = Misc::getVar('get', 'taxonomy');
                $wpacuObjectData['is_tax_page']                  = true;
                $wpacuObjectData['selected_context_is_homepage'] = false;
            }
	    }

        if ( ! is_admin() ) {
            if ( MainFront::isAnyTaxPage() ) {
                $wpacuObjectData['page_type'] = 'taxonomy';
                $wpacuObjectData['is_tax_page'] = true;

                global $wp_query;
                $object = $wp_query->get_queried_object();

                $wpacuObjectData['tax_name'] = $object->taxonomy;

                $wpacuObjectData['tag_id'] = $object->term_id;
                $wpacuObjectData['wpacu_taxonomy'] = $object->taxonomy;
            } elseif ( is_author() ) {
                $wpacuObjectData['page_type'] = 'author';
                $wpacuObjectData['is_author_page'] = true;

                $authorData = get_userdata(get_query_var('author'));
                $wpacuObjectData['author_id'] = $authorData->data->ID;
                $wpacuObjectData['author_nice_name'] = $authorData->data->user_nicename;
            } elseif ( is_404() ) {
                $wpacuObjectData['page_type'] = '404';
                $wpacuObjectData['is_404_page']    = true;
            } elseif ( is_search() ) {
                $wpacuObjectData['page_type'] = 'search';
                $wpacuObjectData['is_search_page'] = true;
            } elseif ( is_date() ) {
                $wpacuObjectData['page_type'] = 'date';
                $wpacuObjectData['is_date_page']   = true;
            }

            // Archive page (list of all posts belonging to a specific post type)
            $wpacuQueriedObjForCustomPostType = self::isCustomPostTypeArchivePage();

            if (isset($wpacuQueriedObjForCustomPostType->name)) {
                $wpacuObjectData['is_archive_page'] = true;
                $wpacuObjectData['archive_name']    = $wpacuQueriedObjForCustomPostType->name;
            }
        }

	    return $wpacuObjectData;
    }

	/**
	 * @param array $data
	 *
	 * @return array
	 */
	public function getScriptAttributesToApplyOnCurrentPage($data = array())
    {
        if ($this->scriptsAttributesChecked || OptimizeCommon::preventAnyFrontendOptimization() || Main::instance()->preventAssetsSettings()) {
            return array('async' => $this->asyncScripts, 'defer' => $this->deferScripts);
        }

	    // Could be front-end view or Dashboard view
        // Various conditionals are set below as this method would be trigger on Front-end view (no AJAX call)
        // and from AJAX calls when a post / page / taxonomy or home page are managed within the Dashboard
	    if (isset($data['post_id'])) {
		    // AJAX Call (within the Dashboard)
            $postId = (int)$data['post_id'];
        } else {
	        // Regular view (either front-end edit mode or visitor accessing the page)
            // Either page, the ID is fetched in the same way
            $postId = (int)Main::instance()->getCurrentPostId();
        }

        // Any globally loaded attributes?
        if (wpacuIsDefinedConstant('WPACU_NO_SITE_WIDE_SCRIPT_ATTRS_SET')) {
            $scriptGlobalAttributes = $this->onThisPageScriptsAttributes;
        } else {
            $scriptGlobalAttributes = $this->getScriptGlobalAttributes();
        }

        $this->asyncScripts = $scriptGlobalAttributes['async'];
        $this->deferScripts = $scriptGlobalAttributes['defer'];

        $isDashboardView = is_admin() && Main::instance()->settings['dashboard_show'];

        $dashboardPageType = '';
        $dashboardAuthorId = 0;
        $dashboardArchivePostType = '';

        if ($isDashboardView) {
            $dashboardPageType = isset($data['page_type'])
                ? sanitize_key($data['page_type'])
                : sanitize_key(Misc::getVar('post', 'page_type', Misc::getVar('post', 'wpacu_archive_page_type', '')));

            $dashboardAuthorId = isset($data['author_id'])
                ? (int)$data['author_id']
                : (int)Misc::getVar('post', 'author_id', Misc::getVar('post', 'wpacu_archive_author_id', 0));

            $dashboardArchivePostType = isset($data['archive_post_type'])
                ? sanitize_key($data['archive_post_type'])
                : sanitize_key(Misc::getVar('post', 'archive_post_type', Misc::getVar('post', 'wpacu_archive_post_type', '')));
        }

        $taxID = false;
        $isForAuthorPage = false;
        $bulkTargetKey = '';

        $isForSingularPage = (Main::instance()->settings['dashboard_show'] && $postId > 1) || MainFront::isSingularPage();
        $isForFrontPage    = ! $isForSingularPage && ((isset($data['wpacu_type']) && $data['wpacu_type'] === 'front_page') || MainFront::isHomePage());

        if ($isForSingularPage) {
            // Post, Page, Custom Post Type, Home page (static page selected as front page)
            $list = get_post_meta($postId, '_' . WPACU_PLUGIN_ID . '_data', true);
        } elseif ($isForFrontPage) {
            // Home page (latest posts)
            $list = get_option(WPACU_PLUGIN_ID . '_front_page_data');
        } elseif ($isDashboardView && $dashboardPageType === 'author') {
            if ($dashboardAuthorId > 0) {
                $isForAuthorPage = true;
                $list = get_user_meta($dashboardAuthorId, '_' . WPACU_PLUGIN_ID . '_data', true);
            }
        } elseif ($isDashboardView && in_array($dashboardPageType, array('404', 'search', 'date'), true)) {
            $bulkTargetKey = $dashboardPageType;
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif (
            $isDashboardView
            && $dashboardPageType === 'custom_post_type_archive'
            && $dashboardArchivePostType !== ''
        ) {
            $bulkTargetKey = 'custom_post_type_archive_' . $dashboardArchivePostType;
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif (is_404()) {
            $bulkTargetKey = '404';
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif (Main::isWpDefaultSearchPage()) {
            $bulkTargetKey = 'search';
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif (is_date()) {
            $bulkTargetKey = 'date';
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif ($customPostTypeObj = self::isCustomPostTypeArchivePage()) {
            $bulkTargetKey = 'custom_post_type_archive_' . $customPostTypeObj->name;
            $list = get_option(WPACU_PLUGIN_ID . '_global_data');
        } elseif (is_author()) {
            $authorId = self::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__);

            if ($authorId !== null) {
                $isForAuthorPage = true;
                $list = get_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_data', true);
            }
        } else {
            global $wp_query;
            $object = $wp_query->get_queried_object();

            if (isset($object->taxonomy)) {
                $taxID = $object->term_id;
            } elseif (isset($_REQUEST['tag_id']) && Main::instance()->settings['dashboard_show'] && is_admin()) {
                $taxID = (int)$_REQUEST['tag_id'];
            }

            if ($taxID) {
                // Taxonomy page (e.g. category, tag pages)
                $list = get_term_meta($taxID, '_' . WPACU_PLUGIN_ID . '_data', true);
            }
        }

        if (! (isset($list) && $list)) {
            return array('async' => $this->asyncScripts, 'defer' => $this->deferScripts);
        }

        $list = json_decode($list, ARRAY_A);
        $targetLocation = array();
        $targetLocationNoLoads = array();

        if (wpacuJsonLastError() === JSON_ERROR_NONE) {
            $targetKeyNoLoads = 'scripts_attributes_no_load';

            if ($isForSingularPage || $isForFrontPage || $taxID || $isForAuthorPage) {
                $targetLocation        = isset($list['scripts']) ? $list['scripts'] : array();
                $targetLocationNoLoads = isset($list[$targetKeyNoLoads]) ? $list[$targetKeyNoLoads] : array();
            } elseif ($bulkTargetKey !== '') {
                $targetLocation        = isset($list['scripts'][$bulkTargetKey]) ? $list['scripts'][$bulkTargetKey] : array();
                $targetLocationNoLoads = isset($list[$targetKeyNoLoads][$bulkTargetKey]) ? $list[$targetKeyNoLoads][$bulkTargetKey] : array();
            }

            if ( ! empty($targetLocation) && is_array($targetLocation) ) {
                foreach ($targetLocation as $asset => $values) {
                    if (is_array($values) && ! empty($values['attributes']) && is_array($values['attributes'])) {
                        if (in_array('async', $values['attributes'], true)) {
                            $this->asyncScripts[] =
                            $this->onThisPageScriptsAttributes['async'][] =
                            $this->scriptsAttrsToApplyOnCurrentPage['async'][] = $asset;
                        }

                        if (in_array('defer', $values['attributes'], true)) {
                            $this->deferScripts[] =
                            $this->onThisPageScriptsAttributes['defer'][] =
                            $this->scriptsAttrsToApplyOnCurrentPage['defer'][] = $asset;
                        }
                    }
                }
            }
        }

        $this->scriptsAttributesChecked = true;

        if ($wpacuLoadJsAsyncHandles = Misc::getVar('get', 'wpacu_js_async')) {
            if (strpos($wpacuLoadJsAsyncHandles, ',') !== false) {
                foreach (explode(',', $wpacuLoadJsAsyncHandles) as $wpacuLoadJsAsyncHandle) {
                    if (trim($wpacuLoadJsAsyncHandle)) {
                        $this->asyncScripts[] = $wpacuLoadJsAsyncHandle;
                    }
                }
            } else {
                $this->asyncScripts[] = $wpacuLoadJsAsyncHandles;
            }
        }

        if ($wpacuLoadJsDeferHandles = Misc::getVar('get', 'wpacu_js_defer')) {
            if (strpos($wpacuLoadJsDeferHandles, ',') !== false) {
                foreach (explode(',', $wpacuLoadJsDeferHandles) as $wpacuLoadJsDeferHandle) {
                    if (trim($wpacuLoadJsDeferHandle)) {
                        $this->deferScripts[] = $wpacuLoadJsDeferHandle;
                    }
                }
            } else {
                $this->deferScripts[] = $wpacuLoadJsDeferHandles;
            }
        }

        // Any load exceptions? "not here (exception)" option.
        // Trigger the code only if at least one rule is set ("async" or "defer")
        if ((! empty($this->asyncScripts) || ! empty($this->deferScripts))
            && ! empty($targetLocationNoLoads) && is_array($targetLocationNoLoads)) {
            foreach ($targetLocationNoLoads as $handle => $values) {
                if ( ! is_array($values)) { continue; }
                if (in_array('async', $values, true)) {
                    $this->onThisPageScriptsAttrsNoLoad['async'][] = $handle;
                }

                if (in_array('defer', $values, true)) {
                    $this->onThisPageScriptsAttrsNoLoad['defer'][] = $handle;
                }
            }
        }

        return array('async' => $this->asyncScripts, 'defer' => $this->deferScripts);
    }

	/**
	 * @return array
	 */
	public function getScriptGlobalAttributes()
    {
        if (! empty($this->globalScriptsAttributes)) {
            return $this->globalScriptsAttributes;
        }

        $asyncGlobalScripts = $deferGlobalScripts = array();

	    $list = wpacuGetGlobalData();

	    // Empty list, no attributes to apply
        if (empty($list['scripts']['everywhere']) || ! is_array($list['scripts']['everywhere'])) {
		    $this->globalScriptsAttributes = array('async' => $asyncGlobalScripts, 'defer' => $deferGlobalScripts);
		    return $this->globalScriptsAttributes;
        }

	    // Is it in a valid JSON format and global attributes (applied everywhere) are stored there?
        foreach ( $list['scripts']['everywhere'] as $asset => $values ) {
            if (is_array($values) && ! empty($values['attributes']) && is_array($values['attributes'])) {
                if (in_array('async', $values['attributes'])) {
                    $asyncGlobalScripts[] = $asset;
                }

                if (in_array('defer', $values['attributes'])) {
                    $deferGlobalScripts[] = $asset;
                }
            }
        }

	    $this->globalScriptsAttributes = array('async' => $asyncGlobalScripts, 'defer' => $deferGlobalScripts);

	    return $this->globalScriptsAttributes;
    }

	/**
     * @param string $fetchType ("all", "only_valid")
     *
	 * @return array
	 */
	public static function getMediaQueriesLoad($fetchType = 'all')
	{
        $fetchCacheKey = 'wpacu_media_queries_load_' . $fetchType;

	    if ( $handleData = ObjectCache::wpacu_cache_get($fetchCacheKey) ) {
	        return $handleData;
	    }

		$handleData = self::$mediaQueryLoad;

		$globalKey = 'media_queries_load';

		$handleDataList = wpacuGetGlobalData();

		if ( ! empty($handleDataList) ) {
			// Are new positions set for styles and scripts?
			foreach ( array('styles', 'scripts') as $assetType ) {
				if ( ! empty( $handleDataList[$assetType][$globalKey] ) ) {
                    if ( $fetchType === 'all' ) {
                        // Fetch all (e.g. for internal purposes)
                        $handleData[$assetType] = $handleDataList[$assetType][$globalKey];
                    } else {
                        // Fetch all valid ones (e.g. to apply in the front-end view)
                        foreach ( $handleDataList[$assetType][$globalKey] as $assetData ) {
                            if ( isset($assetData['enable'], $assetData['value']) && (int)$assetData['enable'] === 1 && $assetData['value'] ) {
                                $handleData[$assetType] = $handleDataList[$assetType][$globalKey];
                            }
                        }
                    }
                }
			}
		}

		ObjectCache::wpacu_cache_add($fetchCacheKey, $handleData);

		return $handleData;
	}

    /**
     * This function is used first, and in case there are entries, call /pro/classes/MatchMediaLoadPro.php
     * This helps reduce resources as calling too many classes/methods/functions adds up to the total load time of the plugin
     *
     * @param string $htmlSource
     * @param string $assetType
     *
     * @return array
     */
    public static function anyMediaQueryLoadAssetsFor($htmlSource, $assetType)
    {
        if (strpos($htmlSource, 'data-wpacu-apply-media-query') === false) {
            return array();
        }

        if ($assetType === 'styles') {
            if ( isset($_GET['wpacu_no_media_query_load_for_css']) ) {
                return array();
            }

            preg_match_all('#<link[^>]*(data-wpacu-apply-media-query)[^>]*(>)#Umi', $htmlSource, $matchesSourcesFromTags, PREG_SET_ORDER);

            return $matchesSourcesFromTags;
        }

        if ($assetType === 'scripts') {
            if ( isset($_GET['wpacu_no_media_query_load_for_js']) ) {
                return array();
            }

            preg_match_all(
                '#(<script[^>]*(data-wpacu-apply-media-query)(|\s+)=(|\s+)[^>]*>)|(<link[^>]*(as(\s+|)=(\s+|)(|"|\')script(|"|\'))(.*)data-wpacu-apply-media-query(.*)[^>]*>|<link[^>]*(.*)data-wpacu-apply-media-query(.*)(as(\s+|)=(\s+|)(|"|\')script(|"|\'))[^>]*>)#Umi',
                $htmlSource,
                $matchesSourcesFromTags,
                PREG_SET_ORDER
            );

            return $matchesSourcesFromTags;
        }

        return array();
    }

	/**
	 * @param $tag
	 * @param $handle
	 * @return mixed
	 */
	public function styleLoaderTag($tag, $handle)
	{
        if (! Main::instance()->areAssetRulesEnabled()) {
            return $tag;
        }
		/* [wpacu_timing] */ $wpacuTimingName = 'style_loader_tag_pro_changes'; Misc::scriptExecTimer( $wpacuTimingName ); /* [/wpacu_timing] */
        if ( ! wpacuIsDefinedConstant('WPACU_NO_MEDIA_QUERIES_LOAD_RULES_SET_FOR_ASSETS') ) {
            $mediaQueriesLoad = self::getMediaQueriesLoad('only_valid');

            $enableStatus          = isset($mediaQueriesLoad['styles'][$handle]['enable']) ? (int)$mediaQueriesLoad['styles'][$handle]['enable'] : 0;
            $mediaQueryCustomValue = isset($mediaQueriesLoad['styles'][$handle]['value']) ? $mediaQueriesLoad['styles'][$handle]['value'] : '';

            $reps = array();

            // Case 1: Make the browser download the file only if this media query is matched: $mediaQueryCustomValue
            if ($enableStatus === 1 && $mediaQueryCustomValue !== '') {
                $reps = array('<link ' => '<link data-wpacu-apply-media-query=\'' . esc_attr($mediaQueriesLoad['styles'][$handle]['value']) . '\' ');
            }

            // Case 2: Make the browser download the file only if its current media query is matched
            // The LINK tag already has a "media" attribute different from "all"
            if ($enableStatus === 2) {
                $mediaAttrValue = Misc::getValueFromTag($tag, 'media');

                if ($mediaAttrValue !== 'all') {
                    $reps = array('<link ' => '<link data-wpacu-apply-media-query=\'' . esc_attr($mediaAttrValue) . '\' ');
                }
            }


            if ( ! empty($reps) ) {
                // Perform the replacement
                $tag = str_replace(array_keys($reps), array_values($reps), $tag);

                if (strpos($tag, 'data-wpacu-style-handle') === false) {
                    // This is for a hardcoded LINK with "href"
                    $reps = array('<link ' => '<link data-wpacu-style-handle=\'' . $handle . '\' ');
                    $tag  = str_replace(array_keys($reps), array_values($reps), $tag);
                }

                ObjectCachePro::cacheAddToArray('wpacu_css_media_queries_load_current_page', $handle);
            }
        }

		/* [wpacu_timing] */ Misc::scriptExecTimer( $wpacuTimingName, 'end' ); /* [/wpacu_timing] */
		return $tag;
	}

	/**
	 * @param $tag
	 * @param $handle
     *
	 * @return mixed
	 */
	public function scriptLoaderTag($tag, $handle)
	{
        if (! Main::instance()->areAssetRulesEnabled()) {
            return $tag;
        }
		/* [wpacu_timing] */ $wpacuTimingName = 'script_loader_tag_pro_changes'; Misc::scriptExecTimer( $wpacuTimingName ); /* [/wpacu_timing] */

		$applyAsyncOrDeferFromSetRules = true;

		// Prevent adding both 'async' and 'defer' attributes for debugging purposes
		if ( ! empty($_REQUEST) && array_key_exists('wpacu_no_async', $_REQUEST) && array_key_exists('wpacu_no_defer', $_REQUEST) ) {
			$applyAsyncOrDeferFromSetRules = false;
		}

        if ($applyAsyncOrDeferFromSetRules) {
	        $attrs = $this->getScriptAttributesToApplyOnCurrentPage();

	        foreach ( array( 'async', 'defer' ) as $attrType ) {
		        if ( ! empty( $_REQUEST ) && array_key_exists( 'wpacu_no_' . $attrType, $_REQUEST ) ) {
			        continue; // prevent adding any async/defer attributes for debugging purposes
		        }

		        if ( in_array( $handle, $attrs[ $attrType ] ) && ( ! in_array( $handle, $this->onThisPageScriptsAttrsNoLoad[ $attrType ] ) ) ) {
			        $tag = str_replace( ' src=', ' ' . $attrType . '=\'' . $attrType . '\' src=', $tag );
		        }
	        }
        }

        if ( ! wpacuIsDefinedConstant('WPACU_NO_MEDIA_QUERIES_LOAD_RULES_SET_FOR_ASSETS') ) {
            $mediaQueriesLoad = self::getMediaQueriesLoad('only_valid');

            if ( isset($mediaQueriesLoad['scripts'][$handle]['enable'], $mediaQueriesLoad['scripts'][$handle]['value']) &&
                $mediaQueriesLoad['scripts'][$handle]['enable'] && $mediaQueriesLoad['scripts'][$handle]['value'] ) {
                $reps = array( '<script ' => '<script data-wpacu-apply-media-query=\'' . esc_attr($mediaQueriesLoad['scripts'][$handle]['value']) . '\' ' );
                $tag = str_replace( array_keys( $reps ), array_values( $reps ), $tag );

                if (strpos($tag, 'data-wpacu-script-handle') === false) {
                    $reps = array( '<script ' => '<script data-wpacu-script-handle=\'' . $handle . '\' ' );
                    $tag = str_replace( array_keys( $reps ), array_values( $reps ), $tag );

                    ObjectCachePro::cacheAddToArray( 'wpacu_js_media_queries_load_current_page', $handle );
                }
            }
        }

		/* [wpacu_timing] */ Misc::scriptExecTimer( $wpacuTimingName, 'end' ); /* [/wpacu_timing] */
		return $tag;
	}

	/**
     * Get the list of any position changes for the assets
     * If there are any values returned, then trigger the /classes/pro/PositionsPro.php class and its methods
     *
     * @param $filtered bool
     * If set to false, it will return the settings from the database as they are
     * The filtered version might have styles removed in case "Optimize CSS Delivery" from WP Rocket is enabled
     *
     * @return array
     */
    public static function getAssetsPositions($filtered = true)
    {
        $cacheKeyToCheck = $filtered ? '_filtered' : '_non_filtered';

        if ( $newPositionsAssets = ObjectCache::wpacu_cache_get('wpacu_assets_positions' . $cacheKeyToCheck) ) {
            return $newPositionsAssets;
        }

        $newPositionsAssets = array('styles' => array(), 'scripts' => array());

        $newPositionsList = wpacuGetGlobalData();

        if ( ! empty($newPositionsList) ) {
            if ($filtered) {
                $newPositionsList = apply_filters('wpacu_internal_pro_new_positions_assets', $newPositionsList);
            }

            // Are new positions set for styles and scripts?
            foreach (array('styles', 'scripts') as $assetKey) {
                if ( ! empty( $newPositionsList[$assetKey]['positions'] ) ) {
                    $newPositionsAssets[$assetKey] = $newPositionsList[$assetKey]['positions'];
                }
            }
        }

        /*
         * On page request, for testing purposes CSS/JS can be moved from HEAD to BODY and vice-versa
           e.g. /?wpacu_css_move_to_body=handle-here,another-handle | /?wpacu_js_move_to_body=handle-here,another-handle
                /?wpacu_css_move_to_head=handle-here,another-handle | /?wpacu_js_move_to_head=handle-here,another-handle
            * Note: A single handle can be used; Multiple handle names are separated by comma
        */
        foreach (array('head', 'body') as $wpacuChosenPosition) {
            foreach (array('css', 'js') as $assetExt) {
                if ($wpacuCssMoveToNewPositionHandles = Misc::getVar('get', 'wpacu_'.$assetExt.'_move_to_' . $wpacuChosenPosition)) {
                    $assetType = ($assetExt === 'css') ? 'styles' : 'scripts';

                    if (strpos($wpacuCssMoveToNewPositionHandles, ',') !== false) {
                        foreach (explode(',', $wpacuCssMoveToNewPositionHandles) as $wpacuCssMoveToBodyHandle) {
                            if (trim($wpacuCssMoveToBodyHandle)) {
                                $newPositionsAssets[$assetType][$wpacuCssMoveToBodyHandle] = $wpacuChosenPosition;
                            }
                        }
                    } else {
                        $newPositionsAssets[$assetType][$wpacuCssMoveToNewPositionHandles] = $wpacuChosenPosition;
                    }
                }
            }
        }

        ObjectCache::wpacu_cache_set('wpacu_assets_positions' . $cacheKeyToCheck, $newPositionsAssets);

        return $newPositionsAssets;
    }

    // [START HARDCODED RELATED METHODS]
    // Thess methods are called first to determine if it's worth loading the following classes:
    // -- /classes/HardcodedAssets.php
    // -- /pro/classes/HardcodedAssetsPro.php
    /**
     * @return bool
     */
    public static function triggerDifferentHtmlAlterationForFrontendView()
    {
        if ( is_admin() ) {
            return false;
        }

        // If "Smart Slider 3" plugin is not enabled, then this triggering method won't take effect
        if ( ! defined('SMARTSLIDER3_LIBRARY_PATH') ) {
            return false;
        }

        // Do not do continue if "Test Mode" is Enabled and the user is a guest
        if ( Main::instance()->settings['test_mode'] && ! Menu::userCanAccessPlugin() ) {
            return false;
        }

        return true;
    }

    /**
     * The '_has_hardcoded_rule' key is set to true when at least one hardcoded rule is in the list
     *
     * @return array[]
     */
    public static function getHardcodedRules()
    {
        $rules = array(
            'unload' => self::getHardcodedUnloadList(),
        );

        $allHardcodedUnloadHandles = array();

        if ( ! empty($rules['unload']) ) {
            foreach ( $rules['unload'] as $generatedHandles ) {
                if ( ! empty($generatedHandles) ) {
                    foreach ( $generatedHandles as $generatedHandle ) {
                        if ( strpos($generatedHandle, 'wpacu_hardcoded_') !== false ) {
                            $rules['_has_hardcoded_rule'] = true;
                            $allHardcodedUnloadHandles[] = $generatedHandle;
                        }
                    }
                }
            }
        }

        // [Positions]
        if ( ! wpacuIsDefinedConstant('WPACU_NO_POSITIONS_CHANGED_FOR_ASSETS') ) {
            $assetsPositions = self::getAssetsPositions();

            foreach ($assetsPositions as $assetType => $list) {
                if ( empty($list) ) {
                    unset($assetsPositions[$assetType]);
                    continue;
                }

                foreach (array_keys($list) as $dbHandle) {
                    if (strpos($dbHandle, 'wpacu_hardcoded_') === false || in_array($dbHandle, $allHardcodedUnloadHandles)) {
                        unset($assetsPositions[$assetType][$dbHandle]);

                        if (empty($assetsPositions[$assetType])) {
                            unset($assetsPositions[$assetType]);
                        }

                        continue;
                    }

                    $rules['_has_hardcoded_rule'] = true;
                }
            }

            if ( ! empty($assetsPositions) ) {
                $rules['positions'] = $assetsPositions;
            }
        }
        // [/Positions]

        // [Preloads]
        if ( ! wpacuIsDefinedConstant('WPACU_NO_ASSETS_PRELOADED') ) {
            $preloads = Preloads::instance()->getPreloads();

            foreach ($preloads as $assetType => $preloadList) {
                if ( empty($preloadList) ) {
                    unset($preloads[$assetType]);
                    continue;
                }

                foreach (array_keys($preloadList) as $dbHandle) {
                    if (strpos($dbHandle, 'wpacu_hardcoded_') === false || in_array($dbHandle, $allHardcodedUnloadHandles)) {
                        unset($preloads[$assetType][$dbHandle]);

                        if (empty($preloads[$assetType])) {
                            unset($preloads[$assetType]);
                        }

                        continue;
                    }

                    $rules['_has_hardcoded_rule'] = true;
                }
            }

            if ( ! empty($preloads) ) {
                $rules['preloads'] = $preloads;
            }
        }
        // [/Preloads]

        // [Media Queries Load]
        if ( ! wpacuIsDefinedConstant('WPACU_NO_MEDIA_QUERIES_LOAD_RULES_SET_FOR_ASSETS') ) {
            $mediaQueriesLoad = self::getMediaQueriesLoad();

            foreach ($mediaQueriesLoad as $assetType => $loadList) {
                if ( empty($loadList) ) {
                    unset($mediaQueriesLoad[$assetType]);
                    continue;
                }

                foreach ($loadList as $dbHandle => $loadValuesPerHandle) {
                    if ((empty($loadValuesPerHandle['enable']) || empty($loadValuesPerHandle['value'])) ||
                        strpos($dbHandle, 'wpacu_hardcoded_') === false ||
                        in_array($dbHandle, $allHardcodedUnloadHandles)) {
                        unset ($mediaQueriesLoad[$assetType][$dbHandle]);

                        if (empty($mediaQueriesLoad[$assetType])) {
                            unset($mediaQueriesLoad[$assetType]);
                        }

                        continue;
                    }

                    $rules['_has_hardcoded_rule'] = true;
                }
            }

            if ( ! empty($mediaQueriesLoad) ) {
                $rules['media_queries_load'] = $mediaQueriesLoad;
            }
        }
        // [/Media Queries Load]

        $applyAsyncOrDeferFromSetRules = true;

        // Prevent adding both 'async' and 'defer' attributes for debugging purposes
        if ( ! empty($_REQUEST) && array_key_exists('wpacu_no_async', $_REQUEST) && array_key_exists('wpacu_no_defer', $_REQUEST) ) {
            $applyAsyncOrDeferFromSetRules = false;
        }

        if ($applyAsyncOrDeferFromSetRules) {
            global $wpacuMainPro;

            if ( ! (is_object($wpacuMainPro) && method_exists($wpacuMainPro, 'getScriptAttributesToApplyOnCurrentPage')) ) {
                $wpacuMainPro = new self();
            }

            $scriptAttrs = $wpacuMainPro->getScriptAttributesToApplyOnCurrentPage();

            foreach ($scriptAttrs as $attrType => $attrsList) {
                if ( empty($attrsList) ) {
                    unset($scriptAttrs[$attrType]);
                    continue;
                }

                foreach ( $attrsList as $dbHandleKey => $dbHandle ) {
                    if (strpos($dbHandle, 'wpacu_hardcoded_') === false || in_array($dbHandle, $allHardcodedUnloadHandles)) {
                        unset($scriptAttrs[$attrType][$dbHandleKey]);

                        if (empty($scriptAttrs[$attrType])) {
                            unset($scriptAttrs[$attrType]);
                        }

                        continue;
                    }

                    $rules['_has_hardcoded_rule'] = true;
                }
            }

            if ( ! empty($scriptAttrs) ) {
                $rules['script_attrs'] = $scriptAttrs;
            }
        }

        return $rules;
    }

    /**
     * @return array
     */
    public static function getHardcodedUnloadList()
    {
        $hardcodedUnloadList['wpacu_hardcoded_links']                    = ObjectCache::wpacu_cache_get('wpacu_hardcoded_links')  ?: array();
        $hardcodedUnloadList['wpacu_hardcoded_styles']                   = ObjectCache::wpacu_cache_get('wpacu_hardcoded_styles') ?: array();
        $hardcodedUnloadList['wpacu_hardcoded_scripts_src']              = ObjectCache::wpacu_cache_get('wpacu_hardcoded_scripts_src') ?: array();
        $hardcodedUnloadList['wpacu_hardcoded_scripts_noscripts_inline'] = ObjectCache::wpacu_cache_get('wpacu_hardcoded_scripts_noscripts_inline') ?: array();

        return MiscArray::filterList($hardcodedUnloadList);
    }
    // [END HARDCODED RELATED METHODS]

    /**
	 * @param $postId
	 *
	 * @return array
	 */
	public static function getTaxonomyTermIdsAssocToPost($postId)
    {
        $postTaxonomies = get_post_taxonomies($postId);

        if (in_array('post_format', $postTaxonomies)) {
            $unsetKey = array_search('post_format', $postTaxonomies);
            unset($postTaxonomies[$unsetKey]);
        }

        // All terms associated to all taxonomies
        $allTermsIds = array();

        foreach ($postTaxonomies as $postTaxonomy) {
	        $allPostTerms = get_the_terms($postId, $postTaxonomy);

	        if (empty($allPostTerms)) {
	            continue;
	        }

	        foreach ($allPostTerms as $postTermData) {
	            $allTermsIds[] = $postTermData->term_id;
	        }
        }

        return $allTermsIds;
    }

	/**
	 * @param $postType
	 * @param $assetType
	 * @param $handle
	 *
	 * @return array|mixed
	 */
	public static function getTaxonomyValuesAssocToPostType($postType, $assetType = '', $handle = '')
    {
	    $existingListAllJson = get_option( WPACU_PLUGIN_ID . '_bulk_unload' );

	    if ( ! $existingListAllJson || ! $postType ) {
		    return array();
	    }

	    $existingListAll = json_decode( $existingListAllJson, true );

	    if (wpacuJsonLastError() !== JSON_ERROR_NONE ) {
		    return array();
	    }

	    if ( ! empty( $existingListAll[ $assetType ]['post_type_via_tax'][ $postType ] [ $handle ] ['values'] ) ) {
            /*
             * Fetch for a certain handle (either a CSS or a JS)
             */
            return $existingListAll[ $assetType ]['post_type_via_tax'][ $postType ] [ $handle ] ['values'];
        }

	    $finalList = array(); // default

	    if ( $assetType === '' && $handle === '' ) {
            /*
             * Fetch all CSS/JS that have rules for this post type
             */
            foreach ( array('styles', 'scripts') as $assetTypeTwo ) {
                if ( ! empty($existingListAll[ $assetTypeTwo ]['post_type_via_tax'][ $postType ]) ) {
                    $finalList[$assetTypeTwo] = $existingListAll[ $assetTypeTwo ]['post_type_via_tax'][ $postType ];
                }
            }

		    return $finalList;
        }

	    return array();
    }

    /**
	 * @param $list
	 * @param $assetType
	 * @param $filterType
	 *
	 * @return mixed
	 */
	public function filterAssetsUnloadList($list, $assetType, $filterType)
    {
	    $currentPost = Main::instance()->getCurrentPost();

        if ($filterType === 'unload') {
            if ( ! wpacuIsDefinedConstant('WPACU_NO_REGEX_RULES_SET_FOR_ASSETS') ) {
                self::$unloads['regex'] = self::getRegExRules('unloads');
            }

            // Page type: Any URL that mighty have its URI match any of the rules
	        if ( ! empty( self::$unloads['regex'][ $assetType ] ) ) {
		        foreach ( self::$unloads['regex'][ $assetType ] as $handle => $handleValues ) {
			        if ( isset( $handleValues['enable'], $handleValues['value'] ) && $handleValues['enable'] ) {
				        // We want to make sure the RegEx rules will be working fine if certain characters (e.g. Thai ones) are used
                    $requestUriAsItIs = rawurldecode(function_exists('wpacuPluginManagerRequestUri')
                        ? wpacuPluginManagerRequestUri($_SERVER['REQUEST_URI'])
                        : $_SERVER['REQUEST_URI']);

				        if ($matchedPattern = Regex::isRegExMatch($handleValues['value'], $requestUriAsItIs)) {
					        $list[] = $handle;
					        self::$unloads['regex']['current_url_matches'][ $assetType ][] = $handle;

                            Main::addAssetToUnloadReasonList($handle, $assetType, array(
                                'rule_label'      => 'Unload if the request URI matches the regex (or the plain string)',
                                'matched_value'   => $handleValues['value'],
                                'matched_pattern' => $matchedPattern
                            ));
				        }
			        }
		        }
	        }

	        // Page type: All posts that might have taxonomies (e.g. category) associated to it
            if (isset($currentPost->post_type) && $currentPost->post_type) {
                $postTaxonomies = get_object_taxonomies($currentPost->post_type);

                if ( ! empty($postTaxonomies) ) {
                    self::$unloads['post_type_via_tax'] = self::getTaxonomyValuesAssocToPostType($currentPost->post_type);

                    if ( ! empty(self::$unloads['post_type_via_tax'][$assetType]) && isset($currentPost->ID) && $currentPost->ID ) {
                        $currentPostTerms = self::getTaxonomyTermIdsAssocToPost($currentPost->ID);

                        foreach (self::$unloads['post_type_via_tax'][$assetType] as $assetHandle => $assetData) {
                            if (isset($assetData['enable']) && $assetData['enable'] && ! empty($assetData['values'])) {
                                // Go through the terms set and check if the current post ID is having the taxonomy value associated with it
                                foreach ($assetData['values'] as $termId) {
                                    if (in_array($termId, $currentPostTerms)) {
                                        $term     = get_term($termId);
                                        $taxonomy = get_taxonomy($term->taxonomy);
                                        $taxLabel = $taxonomy->label;

                                        // At least one match found; Stop here and add the asset to the unloading list
                                        $list[]                                                                   = $assetHandle;
                                        self::$unloads['post_type_via_tax']['current_post_matches'][$assetType][] = $assetHandle;

                                        Main::addAssetToUnloadReasonList($assetHandle, $assetType, array(
                                            'rule_label'    => 'Unload on this <span><strong>'.esc_html($currentPost->post_type).'</strong></span> page type when it has this taxonomy',
                                            'matched_value_html' =>  '<span><strong>' . esc_html($taxLabel) . '</strong></span> (slug: <em>'.esc_html($term->taxonomy).'</em>) / (Name: '.esc_html($term->name).', ID:'.(int)$termId.')',
                                        ));

                                        break;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            global $wp_query;
            $object = $wp_query->get_queried_object();

            if ( isset( $object->taxonomy ) && $object->taxonomy ) {
                self::$unloads['tax'] = Main::instance()->getBulkUnload('taxonomy', $object->taxonomy);
            } elseif (is_author()) {
                self::$unloads['author'] = Main::instance()->getBulkUnload('author');
            }

	        // Page type: A taxonomy page (e.g. category page), author page
            // e.g. "Unload on All Pages of category taxonomy type * bulk unload"
	        $bulkUnloads = apply_filters('wpacu_internal_pro_get_bulk_unloads', array());

            foreach (array('taxonomy', 'author') as $bulkType) {
                if ( ! empty( $bulkUnloads['bulk_unloaded'][$bulkType][ $assetType ] ) ) {
                    foreach ( $bulkUnloads['bulk_unloaded'][$bulkType][ $assetType ] as $assetHandle ) {
                        $list[] = $assetHandle;

                        if ($bulkType === 'taxonomy') {
                            global $wp_query;
                            $taxTermObject = $wp_query->get_queried_object();
                            $taxObj = get_taxonomy($taxTermObject->taxonomy);

                            Main::addAssetToUnloadReasonList($assetHandle, $assetType, array(
                                'rule_label'    => 'Unload on this taxonomy page',
                                'matched_value_html' =>  '<span><strong>' . esc_html($taxObj->label) . '</strong></span> (slug: <em>'.esc_html($taxTermObject->taxonomy).'</em>) / (Name: '.esc_html($taxTermObject->name).', ID: '.(int)$taxTermObject->term_id.')',
                            ));
                        }

                        if ($bulkType === 'author') {
                            Main::addAssetToUnloadReasonList($assetHandle, $assetType, array(
                                'rule_label'    => 'Unload on <span><strong>all</strong></span> author archive pages',
                            ));
                        }
                    }
                }
            }

	        }

        if ($filterType === 'load_exception') {
            if ( ! wpacuIsDefinedConstant('WPACU_NO_REGEX_RULES_SET_FOR_ASSETS') ) {
                self::$loadExceptions['regex'] = self::getRegExRules('load_exceptions');
            }

	        if ( ! empty( self::$loadExceptions['regex'][ $assetType ] ) ) {
		        foreach ( $list as $handleKey => $handle ) {
			        if ( isset( self::$loadExceptions['regex'][ $assetType ][ $handle ]['enable'], self::$loadExceptions['regex'][ $assetType ][ $handle ]['value'] )
			             && self::$loadExceptions['regex'][ $assetType ][ $handle ]['enable'] ) { // Needs to be marked as enabled
				        // We want to make sure the RegEx rules will be working fine if certain characters (e.g. Thai ones) are used
                    $requestUriAsItIs = rawurldecode(function_exists('wpacuPluginManagerRequestUri')
                        ? wpacuPluginManagerRequestUri($_SERVER['REQUEST_URI'])
                        : $_SERVER['REQUEST_URI']);

				        if (Regex::isRegExMatch(self::$loadExceptions['regex'][$assetType][$handle]['value'], $requestUriAsItIs)) {
					        unset( $list[ $handleKey ] );
					        self::$loadExceptions['regex']['current_url_matches'][ $assetType ][] = $handle;

					        // Are there any unloading rules via RegEx? Clean them up as the load exception takes priority
					        if ( isset( self::$unloads['regex'][ $assetType ][ $handle ] ) ) {
						        unset( self::$unloads['regex'][ $assetType ][ $handle ] );
					        }

					        if ( isset( self::$unloads['regex']['current_url_matches'][ $assetType ] )
					             && is_array( self::$unloads['regex']['current_url_matches'][ $assetType ] )
					             && in_array( $handle, self::$unloads['regex']['current_url_matches'][ $assetType ] ) ) {
						        $targetKey = array_search( $handle, self::$unloads['regex']['current_url_matches'][ $assetType ] );
						        unset( self::$unloads['regex']['current_url_matches'][ $assetType ][ $targetKey ] );
					        }
				        }
			        }
		        }
	        }

            if (isset($currentPost->post_type) && $currentPost->post_type) {
	            self::$loadExceptions['post_type_via_tax'] = LoadExceptions::getTaxonomyValuesAssocToPostTypeLoadExceptions($currentPost->post_type);

	            if ( ( ! empty( self::$loadExceptions['post_type_via_tax'][ $assetType ] ) ) && isset( $currentPost->ID ) && $currentPost->ID ) {
		            $currentPostTerms = self::getTaxonomyTermIdsAssocToPost( $currentPost->ID );

		            foreach ( self::$loadExceptions['post_type_via_tax'][ $assetType ] as $assetHandle => $assetData ) {
			            if ( isset( $assetData['enable'] ) && $assetData['enable'] && ! empty( $assetData['values'] ) ) {
				            // Go through the terms set and check if the current post ID is having the taxonomy value associated with it
				            foreach ( $assetData['values'] as $termId ) {
					            if ( in_array( $termId, $currentPostTerms ) && in_array( $assetHandle, $list ) ) {
						            // At least one match found; Stop here and remove the asset to the unloading list
						            $handleKey = array_search( $assetHandle, $list );
						            unset( $list[ $handleKey ] );
						            break;
					            }
				            }
			            }
		            }
	            }
            }

            if ( ! isset($object) ) {
                global $wp_query;
                $object = $wp_query->get_queried_object();
            }

            if (isset($object->taxonomy) && $object->taxonomy) {
                self::$loadExceptions['tax'] = LoadExceptions::getLoadExceptionsViaTaxType($object->taxonomy);

                if ( ! empty(self::$loadExceptions['tax'][$assetType]) ) {
                    foreach (self::$loadExceptions['tax'][$assetType] as $assetHandle) {
                        if (in_array($assetHandle, $list)) {
                            $handleKey = array_search($assetHandle, $list);
                            unset($list[$handleKey]);
                        }
                    }
                }
            } elseif (is_author()) {
                self::$loadExceptions['author'] = LoadExceptions::getLoadExceptionsViaAuthorType();

                if ( ! empty(self::$loadExceptions['author'][$assetType]) ) {
                    foreach (self::$loadExceptions['author'][$assetType] as $assetHandle) {
                        if (in_array($assetHandle, $list)) {
                            $handleKey = array_search($assetHandle, $list);
                            unset($list[$handleKey]);
                        }
                    }
                }
            }
        }

	    return $list;
    }

	/**
	 *
	 */
	public function fallbacks()
	{
		// Fallback for the old filters.
		// wpacu_pro_get_assets_unloaded_page_level -> wpacu_pro_get_assets_unloaded
		add_filter('wpacu_pro_get_assets_unloaded_page_level', function ($list) { return apply_filters('wpacu_pro_get_assets_unloaded', $list); });
	}
}
