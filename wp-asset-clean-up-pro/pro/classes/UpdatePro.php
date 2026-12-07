<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Admin\Overview;
use WpAssetCleanUp\Admin\PluginsManagerStorage;
use WpAssetCleanUp\Admin\SiteOptionLock;
use WpAssetCleanUp\AssetsManager;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MiscArray;
use WpAssetCleanUp\Regex;
use WpAssetCleanUp\Update;
/**
 * Class UpdatePro
 *
 * @package WpAssetCleanUpPro
 */
class UpdatePro
{
	/**
	 * Legacy Pro hooks triggered as part of a wpacu_internal_* bridge.
	 * Used to avoid running the same Pro callback twice while still triggering old third-party callbacks.
	 *
	 * @var array
	 */
	private $legacyActionsBeingTriggered = array();

	/**
	 *
	 */
	public function init()
	{
		// Called from frontendUpdate()

		// "Everywhere" defer, async checkbox ticked
		add_action('wpacu_internal_asset_global_info_update', array($this, 'assetGlobalInfoUpdateWithBackwardCompatibility'));

		// Backward compatibility for older internal-ish Pro hooks.
		add_action('wpacu_pro_asset_global_info_update', array($this, 'assetGlobalInfoUpdateLegacy'));

		// "On this page" defer, async checkbox ticked
		add_action('wpacu_internal_asset_info_update', array($this, 'assetInfoUpdateWithBackwardCompatibility'), 10, 2);

		// Backward compatibility for older internal-ish Pro hooks.
		add_action('wpacu_pro_asset_info_update', array($this, 'assetInfoUpdateLegacy'), 10, 2);

        // Are there any plugins such as "WPML Multilingual CMS" that have the same page translated in several languages
        // each having its own ID in the "posts" table? Make sure to sync all of them whenever a specific page setting is applied
        add_filter('wpacu_get_all_assoc_tax_ids', array($this, 'getAllAssocTaxIds'));

		// Triggers after "Update" button on the front-end view is clicked
		// Called from Update.php, method frontendUpdate()
		add_action('wpacu_internal_frontend_update', array($this, 'frontendUpdateWithBackwardCompatibility'));

		// Backward compatibility for older internal-ish Pro hooks.
		add_action('wpacu_pro_frontend_update', array($this, 'frontendUpdateLegacy'));

		add_action('wpacu_internal_frontend_update_before_common_updates', array($this, 'frontendUpdateBeforeCommonUpdates'));
		add_action('wpacu_internal_frontend_update_after_common_updates',  array($this, 'frontendUpdateAfterCommonUpdates'));

		add_action('wpacu_internal_front_page_update_before_common_updates', array($this, 'frontPageUpdateBeforeCommonUpdates'));
		add_action('wpacu_internal_front_page_update_after_common_updates',  array($this, 'frontPageUpdateAfterCommonUpdates'));

		add_action('wpacu_internal_post_update_after_bulk_changes', array($this, 'postUpdateAfterBulkChanges'));
		add_action('wpacu_internal_after_common_update_rules_stored', array(__CLASS__, 'storeHardcodedAssetsInfo'));

		add_action('wpacu_internal_update_post_request_uri_path', array($this, 'updatePostRequestUriPathWithBackwardCompatibility'), 10, 1);
		add_action('wpacu_internal_clear_load_exceptions', array($this, 'clearLoadExceptionsWithBackwardCompatibility'));
		add_action('wpacu_internal_update_load_exceptions', array($this, 'updateLoadExceptionsWithBackwardCompatibility'), 10, 1);

		// Triggers for archive-like pages managed from the plugin's Dashboard CSS/JS Manager
		add_action('wpacu_internal_dashboard_archive_page_update', array($this, 'dashboardArchivePageUpdate'), 10, 2);

		// Triggers for edit taxonomy page within the Dashboard
		add_action('admin_init', array($this, 'dashboardUpdateForEditTaxonomyPage'));

		// "Updated CSS/JS positions" tab within "BULK CHANGES" - "Restore CSS/JS positions"
		add_action('admin_init', array($this, 'restoreAssetsPositions'));

		// "Defer & Async used on all pages" tab within "BULK CHANGES" -> "Remove chosen site-wide attributes"
		add_action('admin_init', array($this, 'removeEverywhereScriptsAttributesViaBulkChanges'));

		// Case 1: Unload it for URLs matching this RegEx
		// Case 2: Load it for URLs matching this RegEx (make an exception * relevant IF any of bulk rule above is selected)
            // This action takes priority over the unloading via RegEx action
            // e.g. if unload regex matches URL, but there is an unload rule to make an exception as well, then the asset will be loaded
		add_action('wpacu_internal_update_regex_rules', array($this, 'updateRegExRulesWithBackwardCompatibility'), 10, 1);

		// Backward compatibility for older internal-ish Pro hooks.
		add_action('wpacu_pro_update_regex_rules', array($this, 'updateRegExRulesLegacy'), 10, 1);

		add_action('admin_init', array($this, 'updatePluginRules'), 10, 1);
        add_action('admin_post_wpacu_plugins_frontend_update', array($this, 'updatePluginRules'));
        add_action('admin_post_wpacu_plugins_editor_update', array($this, 'updatePluginRules'));

		// If called from "BULK CHANGES" -> "RegEx Unloads" -> "Apply changes" (button)
		add_action('admin_init', static function() {
		    self::maybeUpdateBulkRegExUnloads();
			self::maybeUpdateBulkRegExLoadExceptions();
		});


		// Keep hardcoded asset output minification in Pro while Update.php stays common.
		add_filter('wpacu_internal_update_handles_info_asset_array', array(__CLASS__, 'maybeUpdateHardcodedAssetOutputMin'), 10, 5);

		// e.g. when "+" or "-" is used within an asset's row (CSS/JS manager), the state is updated in the background to be remembered
		add_action( 'wp_ajax_' . WPACU_PLUGIN_ID . '_update_plugin_row_state',          array($this, 'ajaxUpdatePluginRowState') );
		add_action( 'wp_ajax_' . WPACU_PLUGIN_ID . '_update_plugins_row_state_in_area', array($this, 'ajaxUpdatePluginsRowStateInArea') );
	}

	/**
	 * @param string $hookName
	 * @param array  $args
	 *
	 * @return void
	 */
	private function doLegacyAction($hookName, $args = array())
	{
		$this->legacyActionsBeingTriggered[$hookName] = true;
		do_action_ref_array($hookName, $args);
		unset($this->legacyActionsBeingTriggered[$hookName]);
	}

	/**
	 * @param string $hookName
	 *
	 * @return bool
	 */
	private function isLegacyActionBeingTriggered($hookName)
	{
		return ! empty($this->legacyActionsBeingTriggered[$hookName]);
	}

	/**
	 * @return void
	 */
	public function assetGlobalInfoUpdateWithBackwardCompatibility()
	{
		$this->assetGlobalInfoUpdate();
		$this->doLegacyAction('wpacu_pro_asset_global_info_update');
	}

	/**
	 * @return void
	 */
	public function assetGlobalInfoUpdateLegacy()
	{
		if ($this->isLegacyActionBeingTriggered('wpacu_pro_asset_global_info_update')) {
			return;
		}

		$this->assetGlobalInfoUpdate();
	}

	/**
	 * @param string $type
	 * @param int    $dataId
	 *
	 * @return void
	 */
	public function assetInfoUpdateWithBackwardCompatibility($type, $dataId = 0)
	{
		$this->assetInfoUpdate($type, $dataId);
		$this->doLegacyAction('wpacu_pro_asset_info_update', array($type, $dataId));
	}

	/**
	 * @param string $type
	 * @param int    $dataId
	 *
	 * @return void
	 */
	public function assetInfoUpdateLegacy($type, $dataId = 0)
	{
		if ($this->isLegacyActionBeingTriggered('wpacu_pro_asset_info_update')) {
			return;
		}

		$this->assetInfoUpdate($type, $dataId);
	}

	/**
	 * @return void
	 */
	public function frontendUpdateWithBackwardCompatibility()
	{
		$this->frontendUpdate();
		$this->doLegacyAction('wpacu_pro_frontend_update');
	}

	/**
	 * @return void
	 */
	public function frontendUpdateLegacy()
	{
		if ($this->isLegacyActionBeingTriggered('wpacu_pro_frontend_update')) {
			return;
		}

		$this->frontendUpdate();
	}

	/**
	 * @param string $ruleType
	 *
	 * @return void
	 */
	public function updateRegExRulesWithBackwardCompatibility($ruleType)
	{
		$this->updateRegExRules($ruleType);
		$this->doLegacyAction('wpacu_pro_update_regex_rules', array($ruleType));
	}

	/**
	 * @param string $ruleType
	 *
	 * @return void
	 */
	public function updateRegExRulesLegacy($ruleType)
	{
		if ($this->isLegacyActionBeingTriggered('wpacu_pro_update_regex_rules')) {
			return;
		}

		$this->updateRegExRules($ruleType);
	}

	/**
	 * @param int $postId
	 *
	 * @return void
	 */
	public function updatePostRequestUriPathWithBackwardCompatibility($postId)
	{
		$this->doLegacyAction('wpacu_pro_update_post_request_uri_path', array($postId));
	}

	/**
	 * @return void
	 */
	public function clearLoadExceptionsWithBackwardCompatibility()
	{
		$this->doLegacyAction('wpacu_pro_clear_load_exceptions');
	}

	/**
	 * @param string $jsonLoadExceptions
	 *
	 * @return void
	 */
	public function updateLoadExceptionsWithBackwardCompatibility($jsonLoadExceptions)
	{
		$this->doLegacyAction('wpacu_pro_update_load_exceptions', array($jsonLoadExceptions));
	}

	/**
	 * Runs before the common frontend update logic continues.
	 *
	 * @return void
	 */
	public function frontendUpdateBeforeCommonUpdates()
	{
		// Unload it on pages that matches RegEx
		do_action('wpacu_internal_update_regex_rules', 'unload');

		// Load it on pages that matches RegEx (global rule, different from "load it on this page")
		do_action('wpacu_internal_update_regex_rules', 'load_exception');

		// Any positions changed?
		self::updateAssetsPositions();
		self::updateHandleMediaQueriesLoad();
	}

	/**
	 * Runs after the common frontend update logic has finished.
	 *
	 * @return void
	 */
	public function frontendUpdateAfterCommonUpdates()
	{
		// Form Submitted from a page such as taxonomy (e.g. 'category'), author page, 404 page, search page etc.
		do_action('wpacu_internal_frontend_update');

		// When any unload rule for a hardcoded asset is set in the form, the contents of the tag will be stored in the database
		// To be later viewed in places such as "Overview"
		// This one NEEDS to trigger AFTER all other updates have been made
		self::storeHardcodedAssetsInfo();
	}

	/**
	 * @return void
	 */
	public function frontPageUpdateBeforeCommonUpdates()
	{
		// The following is for the Pro version only
		do_action('wpacu_internal_asset_info_update', 'homepage', 0);

		// Unload it on pages that matches RegEx
		do_action('wpacu_internal_update_regex_rules', 'unload');

		// Load it on pages that matches RegEx (global rule, different from "load it on this page")
		do_action('wpacu_internal_update_regex_rules', 'load_exception');
	}

	/**
	 * @return void
	 */
	public function frontPageUpdateAfterCommonUpdates()
	{
		// The following is for the Pro version only
		// Any positions changed?
		self::updateAssetsPositions();
		self::updateHandleMediaQueriesLoad();

		// When any unload rule for a hardcoded asset is set in the form, the contents of the tag will be stored in the database
		// To be later viewed in places such as "Overview"
		// This one NEEDS to trigger AFTER all other updates have been made
		self::storeHardcodedAssetsInfo();
	}

	/**
	 * @param string $postType
	 *
	 * @return void
	 */
	public function postUpdateAfterBulkChanges($postType)
	{
		self::updateAssetsPositions(); // Any positions changed?
		self::updateHandleMediaQueriesLoad();
		self::updateTaxonomyValuesAssocToPostType($postType);
		self::updateTaxonomyValuesAssocToPostTypeLoadExceptions($postType);
	}

	/**
	 * @param array  $assetArray
	 * @param string $assetType
	 * @param string $globalKey
	 * @param string $assetHandle
	 * @param array  $existingList
	 *
	 * @return array|false
	 */
	public static function maybeUpdateHardcodedAssetOutputMin($assetArray, $assetType, $globalKey, $assetHandle, $existingList)
	{
		if (isset($assetArray['output'])) { // hardcoded assets have an 'output' value
			// Is there already an entry for the same handle with a value set for 'output' and 'output_min'
			if (isset($existingList[$assetType][$globalKey][$assetHandle]['output'], $existingList[$assetType][$globalKey][$assetHandle]['output_min'])
			    && $existingList[$assetType][$globalKey][$assetHandle]['output']
			    && $existingList[$assetType][$globalKey][$assetHandle]['output_min']) {
				// Save resources: do not update the same values and skip the minification (good to avoid large inline content)
				return false;
			}

			if ( ! isset($assetArray['output_min']) ) {
				$assetArray['output_min'] = '';

				// Reference: $wpacuHardcodedInfoToStoreAfterSubmit from view-hardcoded-default.php
				if (strncmp($assetHandle, 'wpacu_hardcoded_script_', 23) === 0) {
					$outputMin = \WpAssetCleanUp\OptimiseAssets\MinifyJs::applyMinification($assetArray['output']);
					if ($assetArray['output'] !== $outputMin) {
						$assetArray['output_min'] = $outputMin;
					}
				} elseif ((strncmp($assetHandle, 'wpacu_hardcoded_link_', 21) === 0)
				          || (strncmp($assetHandle, 'wpacu_hardcoded_style_', 22) === 0)) {
					$outputMin = \WpAssetCleanUp\OptimiseAssets\MinifyCss::applyMinification($assetArray['output']);
					if ($assetArray['output'] !== $outputMin) {
						$assetArray['output_min'] = $outputMin;
					}
				}

				if ($assetArray['output_min'] === '') {
					unset($assetArray['output_min']);
				}
			}
		}

		return $assetArray;
	}

    /**
     * @param int $termId
     *
     * @return array
     */
    public function getAllAssocTaxIds($termId)
    {
        $allTaxIds = array($termId); // default (the original ID)

        // "WPML Multilingual CMS" compatibility: Syncing post changes on all its associated translated taxonomies
        // e.g. if a taxonomy (e.g. category) in Spanish is having a CSS unloaded, then that unload will also apply for the German version of the taxonomy
        // If, for any reason, one wants to stop syncing on translated pages, the following snippet could be used in functions.php (Child Theme)
        // add_filter('wpacu_manage_assets_update_sync_wpml_translated_tax', '__return_false');
        if ( wpacuIsPluginActive('sitepress-multilingual-cms/sitepress.php')
             && apply_filters('wpacu_manage_assets_update_sync_wpml_translated_tax', true) ) {
            $allTaxIds = Update::getAllAssocTermIdsForWpml($termId);
        }

        return array_unique($allTaxIds);
    }

	/**
	 * This method is triggered from the plugin's own Dashboard CSS/JS Manager for archive-like pages
	 * that do not have a singular post ID: taxonomy, author, search, date and 404.
	 *
	 * @param string $for
	 * @param array  $wpacuNoLoadAssets
	 *
	 * @return void
	 */
	public function dashboardArchivePageUpdate($for, $wpacuNoLoadAssets)
	{
		global $wpdb;

		$this->updateGlobalUnloads();

		$archiveType = Misc::getVar('post', 'wpacu_archive_page_type', '');

		if (! $archiveType) {
			return;
		}

		Update::updateSettingsChangedOutsideTheMainArea();

		// Unload it on pages that matches RegEx
		do_action('wpacu_internal_update_regex_rules', 'unload');

		// Load it on pages that matches RegEx (global rule, different from "load it on this page")
		do_action('wpacu_internal_update_regex_rules', 'load_exception');

		// Any positions changed?
		self::updateAssetsPositions();
		self::updateHandleMediaQueriesLoad();

		if ($archiveType === 'taxonomy') {
			$termId   = (int)Misc::getVar('post', 'wpacu_archive_term_id', 0);
			$taxonomy = Misc::getVar('post', 'wpacu_archive_taxonomy', '');

			if ($termId < 1 || ! $taxonomy) {
				return;
			}

			$term = get_term($termId, $taxonomy);

			if (! $term || is_wp_error($term)) {
				return;
			}

			$allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);

            self::saveTaxonomyUnloads($allTaxIds, $wpacuNoLoadAssets);

			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}

			$this->saveToBulkUnloads('taxonomy', $term);
			$this->removeBulkUnloads(array(), array(), 'taxonomy', 'post');

			// e.g. site-wide rule is applied, and the following load exception is used: 'On All Pages of "category" taxonomy type
			$this->saveLoadExceptionsTaxType($taxonomy);

			foreach ($allTaxIds as $taxId) {
				$this->assetInfoUpdate('taxonomy', $taxId);
			}
		} elseif ($archiveType === 'author') {
			$authorId = (int)Misc::getVar('post', 'wpacu_archive_author_id', 0);

			if ($authorId < 1 || ! get_userdata($authorId)) {
				return;
			}

			if (empty($wpacuNoLoadAssets)) {
				$wpdb->delete(
					$wpdb->usermeta,
					array('user_id' => $authorId, 'meta_key' => '_' . WPACU_PLUGIN_ID . '_no_load')
				);
			} else {
				$jsonNoAssetsLoadList = wp_json_encode($wpacuNoLoadAssets);

				if (! add_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_no_load', $jsonNoAssetsLoadList, true)) {
					update_user_meta($authorId, '_' . WPACU_PLUGIN_ID . '_no_load', $jsonNoAssetsLoadList);
				}
			}

			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}

			$this->saveToBulkUnloads('author');
			$this->removeBulkUnloads(array(), array(), 'author', 'post');

			// e.g. site-wide rule is applied, and the following load exception is used: 'On All Author Archive Pages'
			$this->saveLoadExceptionsAuthorType();

			$this->assetInfoUpdate('author', $authorId);
		} elseif (in_array($archiveType, array('404', 'search', 'date', 'custom_post_type_archive'))) {
			$bulkType = $archiveType;

			if ($archiveType === 'custom_post_type_archive') {
				$archivePostType = sanitize_key(Misc::getVar('post', 'wpacu_archive_post_type', ''));

				if ($archivePostType === '') {
					return;
				}

				$postTypeObj = get_post_type_object($archivePostType);

				if (! $postTypeObj || empty($postTypeObj->has_archive) || ! get_post_type_archive_link($archivePostType)) {
					return;
				}

				$bulkType = 'custom_post_type_archive_' . $archivePostType;
			}

			// async, defer etc.
			$this->assetInfoUpdate($bulkType);

			$existingListJson = get_option(WPACU_PLUGIN_ID . '_bulk_unload');

			$existingListEmpty = array(
				'styles'  => array($bulkType => array()),
				'scripts' => array($bulkType => array())
			);

			$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
			$existingList     = $existingListData['list'];

			$existingList['styles'][$bulkType]  = array();
			$existingList['scripts'][$bulkType] = array();

			foreach (array('styles', 'scripts') as $assetType) {
				if (empty($wpacuNoLoadAssets[$assetType])) {
					$existingList[$assetType][$bulkType] = array();
					continue;
				}

				$existingList[$assetType][$bulkType] = $wpacuNoLoadAssets[$assetType];
			}

			Misc::addUpdateOption(WPACU_PLUGIN_ID . '_bulk_unload', wp_json_encode(MiscArray::filterList($existingList)));

			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}
		}

		// Any preloads
		Update::updatePreloads();

		// Any handle notes?
		Update::updateHandleNotes();

		// Any always load it if a user is logged in?
		Update::saveGlobalLoadExceptions();

		// Any ignore deps
		Update::updateIgnoreChild();

		// When any unload rule for a hardcoded asset is set in the form, the contents of the tag will be stored in the database
		// To be later viewed in places such as "Overview"
		// This one NEEDS to trigger AFTER all other updates have been made
		self::storeHardcodedAssetsInfo();

		Update::clearTransients();
	}

	/**
	 * This method should be triggered via "wpacu_internal_frontend_update" action
	 * For is_archive(), author, search, 404 pages
	 *
	 * @return void
	 */
	public function frontendUpdate()
	{
		global $wp_query, $wpdb;

		$this->updateGlobalUnloads();

		// Sometimes is_404() returns true for singular pages that are set to be 404 ones
		// Example: Through the "404page – your smart custom 404 error page" plugin
		if (Misc::getVar('post', 'wpacu_is_singular_page')) {
			return;
		}

		/*
			Possible pages:
		        - 404 page (loaded from 404.php within the theme)
		        - Search page - Default WordPress - (loaded from search.php within the theme)
				- Date page (any requested date)

		   Note: The unload list will be added to bulk unloads: "wpassetcleanup_bulk_unload" option
		*/

		$wpacuNoLoadAssets = Misc::getVar('post', WPACU_PLUGIN_ID, array());

		$bulkType = false;

		if (is_404()) {
			$bulkType = '404';
		} elseif (Main::isWpDefaultSearchPage()) {
			$bulkType = 'search';
		} elseif (is_date()) {
			$bulkType = 'date';
		} elseif ($wpacuQueriedObjForCustomPostType = MainPro::isCustomPostTypeArchivePage()) {
		    $bulkType = 'custom_post_type_archive_' . $wpacuQueriedObjForCustomPostType->name;
        }

		if ($bulkType) {
			// async, defer etc.
			$this->assetInfoUpdate($bulkType);

			// Is there any entry already in JSON format?
			$existingListJson = get_option( WPACU_PLUGIN_ID . '_bulk_unload');

			// Default list as array
			$existingListEmpty = array(
				'styles'  => array($bulkType => array()),
				'scripts' => array($bulkType => array())
			);

			$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
			$existingList = $existingListData['list'];

			if ($existingListData['not_empty']) {
				$existingList['styles'][$bulkType] = $existingList['scripts'][$bulkType] = array();

				foreach (array('styles', 'scripts') as $assetType) {
					// Is the list empty? Then set it to empty for $existingList which will later be updated in the database
					if (empty($wpacuNoLoadAssets[$assetType])) {
						$existingList[$assetType][$bulkType] = array();
						continue;
					}

					$existingList[$assetType][$bulkType] = $wpacuNoLoadAssets[$assetType];
				}
			}

			Misc::addUpdateOption(WPACU_PLUGIN_ID . '_bulk_unload', wp_json_encode(MiscArray::filterList($existingList)));

			// If globally disabled, make an exception to load for submitted assets
			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}

			return;
		}

		$object = $wp_query->get_queried_object();

    	/*
    	* Taxonomy page (e.g. 'product_cat' (WooCommerce) or default WordPress 'category', 'post_tag')
    	*/
		if (isset($object->taxonomy)) {
            $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $object->term_id);
            self::saveTaxonomyUnloads($allTaxIds, $wpacuNoLoadAssets);

			// If globally disabled, make an exception to load for submitted assets
			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}

			$this->saveToBulkUnloads('taxonomy', $object);
			$this->removeBulkUnloads(array(), array(), 'taxonomy', 'post');

            // e.g. site-wide rule is applied, and the following load exception is used: 'On All Pages of "category" taxonomy type
            $this->saveLoadExceptionsTaxType($object->taxonomy);

			// async, defer etc.
            foreach ($allTaxIds as $taxId) {
			    $this->assetInfoUpdate('taxonomy', $taxId);
            }

			return;
		}

		/*
		 * Author page
		 * */
		if (is_author() && ($author_id = MainPro::getAuthorIdOnAuthorArchivePage(__FILE__, __LINE__))) {
			$noUpdate = false;

			// Is the list empty?
			if (empty($wpacuNoLoadAssets)) {
				// Remove any row with no results
				$wpdb->delete(
					$wpdb->usermeta,
					array('user_id' => $author_id, 'meta_key' => '_' . WPACU_PLUGIN_ID . '_no_load')
				);

				$noUpdate = true;
			}

			if (! $noUpdate) {
				$jsonNoAssetsLoadList = wp_json_encode($wpacuNoLoadAssets);

				if (! add_user_meta($author_id, '_' . WPACU_PLUGIN_ID . '_no_load', $jsonNoAssetsLoadList, true)) {
					update_user_meta($author_id, '_' . WPACU_PLUGIN_ID . '_no_load', $jsonNoAssetsLoadList);
				}
			}

			// If globally disabled, make an exception to load for submitted assets
			if (class_exists('\\WpAssetCleanUp\\Update')) {
				$updateWpacu = new Update();
				$updateWpacu->saveLoadExceptions('for_pro');
			}

			$this->saveToBulkUnloads('author');
			$this->removeBulkUnloads(array(), array(), 'author', 'post');

            // e.g. site-wide rule is applied, and the following load exception is used: 'On All Author Archive Pages'
            $this->saveLoadExceptionsAuthorType();

			// async, defer etc.
			$this->assetInfoUpdate('author', $author_id);

			return;
		}

		// Unload it on pages that matches RegEx
		do_action('wpacu_internal_update_regex_rules', 'unload');

		// Load it on pages that matches RegEx (global rule, different from "load it on this page")
		do_action('wpacu_internal_update_regex_rules', 'load_exception');

		// Note: the caching is cleared after the page is updated (via AJAX)
    }

	/**
	 * @param $type
	 * @param int $dataId
	 */
	public function assetInfoUpdate($type, $dataId = 0)
    {
	    // Do not apply async, defer attributes on this page, if site-wide is enabled (make an exception)
	    // This will be the same as not having defer or async added in the first place for this page
		$this->updateAssetAttributesLoadExceptions($type, $dataId);

	    // Apply / Remove async, defer everywhere (site-wide)
	    do_action('wpacu_internal_asset_global_info_update');

	    // Apply / Remove async, defer (on this page)
	    $this->doAttributesUpdate($type, $dataId);
    }

	/**
	 *
	 */
	public function assetGlobalInfoUpdate()
    {
	    $this->removeEverywhereScriptsAttributes();

	    $asyncPost = ! empty($_POST['wpacu_async']);
	    $deferPost = ! empty($_POST['wpacu_defer']);

	    if (! $asyncPost && ! $deferPost) {
		    return;
	    }

	    $optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
	    $globalKey = 'everywhere';

	    $existingListEmpty = array('scripts' => array($globalKey => array()));
	    $existingListJson = get_option($optionToUpdate);

	    $existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
	    $existingList = $existingListData['list'];

	    foreach (array('async', 'defer') as $attrType) {
	    	$attrIndex = 'wpacu_'.$attrType;

		    if (! isset($_POST[$attrIndex])) {
			    continue;
		    }

		    foreach ($_POST[$attrIndex] as $asset => $value) {
			    if ($value === $globalKey) {
				    $existingList['scripts'][$globalKey][$asset]['attributes'][] = $attrType;
                    $existingList['scripts'][$globalKey][$asset]['attributes'] = array_unique($existingList['scripts'][$globalKey][$asset]['attributes']);
			    }
		    }
	    }

	    Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
    }

	/**
	 *
	 */
	public static function updateHandleMediaQueriesLoad()
	{
		$useGlobalPost = false;

		if ( ! empty($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) || ! empty($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) ) {
			$mainVarToUse = self::updateHandleMediaQueriesLoadAdapt($_POST[WPACU_FORM_ASSETS_POST_KEY]); // New form fields (starting from v1.1.9.9)
		} elseif (Misc::isValidRequest('post', 'wpacu_media_queries_load')) {
			$useGlobalPost = true;
		} else {
			return;
		}

	    $optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
		$globalKey = 'media_queries_load';

		$existingListEmpty = array('styles' => array($globalKey => array()), 'scripts' => array($globalKey => array()));
		$existingListJson = get_option($optionToUpdate);

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

		if (! $useGlobalPost && isset($mainVarToUse['wpacu_media_queries_load'])) {
			$bucketToUse = $mainVarToUse['wpacu_media_queries_load'];
		} elseif (isset($_POST['wpacu_media_queries_load'])) {
			$bucketToUse = $_POST['wpacu_media_queries_load'];
		}

		if (! isset($bucketToUse['styles']) && ! isset($bucketToUse['scripts'])) {
			return;
		}

		foreach ( array( 'styles', 'scripts' ) as $assetType ) {
			if ( ! empty( $bucketToUse[ $assetType ] ) ) {
				foreach ( $bucketToUse[ $assetType ] as $assetHandle => $assetMediaQueryArray ) {
                    // 'enable' could be:
                    // "1": a specified media query
                    // "2": the media query already assigned to the tag
					$mediaQueryLoadStatus = isset( $assetMediaQueryArray['enable'] ) ? (int)$assetMediaQueryArray['enable'] : false;
					$mediaQueryLoadValue  = isset( $assetMediaQueryArray['value'] )  ? stripslashes( trim( $assetMediaQueryArray['value'] ) ) : '';

					// If the status is "1" and the media query was not specified, delete the rule (leave it as default, to load for all screens)
					if ( $mediaQueryLoadStatus === 1 && $mediaQueryLoadValue === '' ) {
						unset( $existingList[ $assetType ][ $globalKey ][ $assetHandle ] );
                        continue;
					}

                    if ( $mediaQueryLoadStatus === 2 ) {
                        $mediaQueryLoadValue = 'current';
                    }

                    if ( $mediaQueryLoadStatus === 1 ) {
                        $mediaQueryLoadValue = trim(str_ireplace('@media', '', $mediaQueryLoadValue));

                        // Auto fix in case the user forgot to use the parenthesis
                        // Does not start with "(" and ")"
                        if ( $mediaQueryLoadValue[0] !== '(' && substr($mediaQueryLoadValue, -1) !== ')' ) {
                            // Check if it starts with "min-" or "max-"
                            if ((strncmp($mediaQueryLoadValue, 'min-', 4) === 0 || strncmp($mediaQueryLoadValue, 'max-', 4) === 0)
                                && (substr($mediaQueryLoadValue, -2) === 'px' || substr($mediaQueryLoadValue, -2) === 'em')) {
                                $mediaQueryLoadValue = '(' . $mediaQueryLoadValue . ')';
                            }
                        }
                    }

                    $existingList[ $assetType ][ $globalKey ][ $assetHandle ] = array(
                        'enable' => $mediaQueryLoadStatus,
                        'value'  => $mediaQueryLoadValue
                    );

				}
			}
		}

        Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
	}

	/**
	 * @param $mainFormArray
	 *
	 * @return array
	 */
	public static function updateHandleMediaQueriesLoadAdapt($mainFormArray)
    {
	    $wpacuMediaQueryList = array();

	    foreach (array('styles', 'scripts') as $assetKey) {
		    if ( ! empty($mainFormArray[$assetKey]) ) {
			    foreach ($mainFormArray[$assetKey] as $assetHandle => $assetData) {
				    $wpacuMediaQueryList['wpacu_media_queries_load'][$assetKey][$assetHandle] = array('enable' => ''); // default

				    if (isset($assetData['media_query_load']['enable']) && $assetData['media_query_load']['enable']) {
                        $enableStatus = (int)$assetData['media_query_load']['enable'];

                        if ($enableStatus === 1) {
                            $wpacuMediaQueryList['wpacu_media_queries_load'][$assetKey][$assetHandle] = array(
                                'enable' => 1,
                                'value'  => $assetData['media_query_load']['value']
                            );
                        } elseif ($enableStatus === 2) {
                            $wpacuMediaQueryList['wpacu_media_queries_load'][$assetKey][$assetHandle] = array(
                                'enable' => 2,
                                'value'  => 'current' // for reference
                            );
                        }
				    }
			    }
		    }
	    }

	    return $wpacuMediaQueryList;
    }

	/**
	 * This is only triggered within the Dashboard on pages such as the following below:
	 * Edit Category | Edit Tag | Edit Custom Taxonomy (e.g. `product_cat` from WooCommerce)
	 *
	 * @return void
	 */
	public function dashboardUpdateForEditTaxonomyPage()
    {
        // A normal term edit, or a list that has not finished fetching, must not clear saved rules.
        if ( ! is_admin() || ! isset($_POST['tag_ID'], $_POST['taxonomy'], $_POST['action'], $_POST['wpacu_unload_assets_area_loaded'])
            || ! is_scalar($_POST['tag_ID']) || ! preg_match('/^[1-9][0-9]*$/D', (string)$_POST['tag_ID'])
            || ! is_string($_POST['taxonomy']) || $_POST['taxonomy'] === ''
            || $_POST['action'] !== 'editedtag' || $_POST['wpacu_unload_assets_area_loaded'] !== '1'
            || empty(Main::instance()->settings['show_assets_meta_box']) || empty(Main::instance()->settings['dashboard_show'])
            || ! Menu::userCanAccessPlugin() || ! AssetsManager::currentUserCanViewAssetsList() ) {
            return;
        }

        $termId   = (int)$_POST['tag_ID'];
        $taxonomy = $_POST['taxonomy'];
        $nonce    = isset($_POST['wpacu_archive_editor_nonce']) ? $_POST['wpacu_archive_editor_nonce'] : null;
        $wpNonce  = isset($_POST['_wpnonce']) ? $_POST['_wpnonce'] : null;

        // admin_init runs before WordPress checks the native edit-term form.
        if ( ! current_user_can('edit_term', $termId)
            || ! is_string($nonce) || ! wp_verify_nonce($nonce, 'wpacu_archive_editor_' . $taxonomy . '_' . $termId)
            || ! is_string($wpNonce) || ! wp_verify_nonce($wpNonce, 'update-tag_' . $termId) ) {
            return;
        }

        $term = get_term($termId, $taxonomy);

        if ( ! $term || is_wp_error($term) || $term->taxonomy !== $taxonomy ) {
            return;
        }

        global $wpdb;

	    $this->updateGlobalUnloads();

	    $wpacuNoLoadAssets = Misc::getVar('post', WPACU_PLUGIN_ID, array());

        $allTaxIds = apply_filters('wpacu_get_all_assoc_tax_ids', $termId);
        self::saveTaxonomyUnloads($allTaxIds, $wpacuNoLoadAssets);

	    // If globally disabled, make an exception to load for submitted assets
	    if (class_exists('\\WpAssetCleanUp\\Update')) {
		    $updateWpacu = new Update();
		    $updateWpacu->saveLoadExceptions( 'for_pro' );
	    }

        $this->saveToBulkUnloads( 'taxonomy', $term );
	    $this->removeBulkUnloads(array(), array(), 'taxonomy', 'post');

	    // Was the "Assets' List Layout" changed?
	    Update::updateSettingsChangedOutsideTheMainArea();

	    // async, defer etc.
        foreach ($allTaxIds as $taxId) {
            $this->assetInfoUpdate('taxonomy', $taxId);
        }

        // Unload it on pages that matches RegEx
        do_action('wpacu_internal_update_regex_rules', 'unload');

        // Load it on pages that matches RegEx (global rule, different from "load it on this page")
        do_action('wpacu_internal_update_regex_rules', 'load_exception');

        // Any positions changed?
        self::updateAssetsPositions();
        self::updateHandleMediaQueriesLoad();

        // e.g. site-wide rule is applied, and the following is used: 'On All Pages of "category" taxonomy type
        $wpacuTerm = get_term($termId);
        $wpacuTaxName = $wpacuTerm->taxonomy;

        $this->saveLoadExceptionsTaxType($wpacuTaxName);

        // Any preloads
	    Update::updatePreloads();

	    // Any handle notes?
	    Update::updateHandleNotes();

	    // Any always load it if the user is logged in?
	    Update::saveGlobalLoadExceptions();

	    // Any ignore deps
	    Update::updateIgnoreChild();

        // When any unload rule for a hardcoded asset is set in the form, the contents of the tag will be stored in the database
        // To be later viewed in places such as "Overview"
        // This one NEEDS to trigger AFTER all other updates have been made
        self::storeHardcodedAssetsInfo();

	    Update::clearTransients();

	    // Note: the cache is cleared via AJAX after the taxonomy is updated
    }

	/**
	 *
	 */
	public function restoreAssetsPositions()
	{
		// It has to be on the right page: "wpacu_bulk_menu_tab=assets_positions"
		// "Updated CSS/JS positions" tab
		if ( ! (isset($_REQUEST['wpacu_bulk_menu_tab']) && $_REQUEST['wpacu_bulk_menu_tab'] === 'assets_positions') ) {
			return;
		}

		$chosenStyles = (isset($_POST['wpacu_styles_new_positions'])  && ! empty($_POST['wpacu_styles_new_positions']));
		$chosenScripts = (isset($_POST['wpacu_scripts_new_positions']) && ! empty($_POST['wpacu_scripts_new_positions']));

		if (! ($chosenStyles || $chosenScripts)) {
			return;
		}

		check_admin_referer('wpacu_restore_assets_positions', 'wpacu_restore_assets_positions_nonce');

		$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
		$globalKey = 'positions'; // HEAD or BODY

		$existingListEmpty = array('styles' => array($globalKey => array()), 'scripts' => array($globalKey => array()));
		$existingListJson = get_option($optionToUpdate);

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

		if ($chosenStyles) {
			foreach ($_POST['wpacu_styles_new_positions'] as $styleHandle => $action) {
				if ($action === 'remove') {
					unset($existingList['styles']['positions'][$styleHandle]);
				}
			}
		}

		if ($chosenScripts) {
			foreach ($_POST['wpacu_scripts_new_positions'] as $scriptHandle => $action) {
				if ($action === 'remove') {
					unset($existingList['scripts']['positions'][$scriptHandle]);
				}
			}
		}

		Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));

		add_action('wpacu_admin_notices', function() {
			?>
			<div class="updated notice wpacu-notice wpacu-reset-notice is-dismissible">
				<p><span class="dashicons dashicons-yes"></span> The chosen CSS/JS were restored to their original location, thus they are not showing anymore in the list below.</p>
			</div>
			<?php
		});
	}

	/**
	 * This method triggers on pages such as: taxonomy, 404, search, date archives etc.
	 */
	public function updateGlobalUnloads()
    {
	    // Initialize "Update" class from the standard (free) plugin
	    if (class_exists('\\WpAssetCleanUp\\Update')) {
		    $updateWpacu = new Update();
		    $updateWpacu->updateEverywhereUnloads();
	    }
    }

	/**
	 * @param $forBulkType
	 * @param $object
	 */
	public function saveToBulkUnloads($forBulkType, $object = null)
    {
	    $postStyles  = Misc::getVar('post', 'wpacu_bulk_unload_styles', array());
	    $postScripts = Misc::getVar('post', 'wpacu_bulk_unload_scripts', array());

	    // Is there any entry already in JSON format?
	    $existingListJson = get_option( WPACU_PLUGIN_ID . '_bulk_unload');

	    // Default list as an array
	    if ($forBulkType === 'taxonomy' && isset($object->taxonomy)) {
		    $existingListEmpty = array(
			    'styles'  => array( $forBulkType => array( $object->taxonomy => array() ) ),
			    'scripts' => array( $forBulkType => array( $object->taxonomy => array() ) )
		    );
	    } elseif ($forBulkType === 'author') {
		    $existingListEmpty = array(
			    'styles'  => array( $forBulkType => array( 'all' => array() ) ),
			    'scripts' => array( $forBulkType => array( 'all' => array() ) )
		    );
	    } else {
            // Error: $forBulkType has to be one of the following: 'taxonomy', 'author'
            return;
        }

	    $existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
	    $existingList = $existingListData['list'];

        // Append to the list anything from the POST (if any)
	    // Make sure all entries are unique (no handle duplicates)
	    $list = array();

	    foreach (array('styles', 'scripts') as $assetType) {
		    if ($assetType === 'styles') {
			    $list = $postStyles;
		    } elseif ($assetType === 'scripts') {
			    $list = $postScripts;
		    }

		    if (empty($list)) {
			    continue;
		    }

		    foreach ($list as $bulkType => $values) {
			    if (empty($values)) {
				    continue;
			    }

                if ($bulkType === 'taxonomy') {
					foreach ($values as $taxonomySlug => $handles ) {
						foreach (array_unique($handles) as $handle ) {
							$existingList[$assetType][$bulkType][$taxonomySlug][] = $handle;
						}

						$existingList[$assetType][$bulkType][$taxonomySlug] = array_unique( $existingList[$assetType][$bulkType][$taxonomySlug]);
					}
				} elseif ($bulkType === 'author' && isset($list['author']['all']) && ! empty($list['author']['all'])) {
			    	foreach ($list['author']['all'] as $handle) {
					    $existingList[$assetType][$bulkType]['all'][] = $handle;
				    }

					$existingList[$assetType][$bulkType]['all'] = array_unique($existingList[$assetType][$bulkType]['all']);
				}
		    }
	    }

        Misc::addUpdateOption( WPACU_PLUGIN_ID . '_bulk_unload', wp_json_encode(MiscArray::filterList($existingList)));
    }

	/**
	 * Applies for taxonomy, author page
	 * Triggers when "Remove bulk rule" radio button is selected
	 *
	 * @param array $stylesList
	 * @param array $scriptsList
	 * @param string $bulkType Taxonomy or author rules.
	 * @param string $checkType Use 'post' to read the lists from POST, or '' for explicit lists.
	 * @return void
	 */
	public function removeBulkUnloads($stylesList = array(), $scriptsList = array(), $bulkType = 'taxonomy', $checkType = 'post')
	{
        if ($checkType === 'post') {
            $stylesList  = Misc::getVar('post', 'wpacu_options_' . $bulkType . '_styles', array());
            $scriptsList = Misc::getVar('post', 'wpacu_options_' . $bulkType . '_scripts', array());
        }

		$removeStylesList = $removeScriptsList = array();

		if (! empty($stylesList)) {
			foreach ($stylesList as $handle => $value) {
				if ($value === 'remove') {
					$removeStylesList[] = $handle;
				}
			}
		}

		if (! empty($scriptsList)) {
			foreach ($scriptsList as $handle => $value) {
				if ($value === 'remove') {
					$removeScriptsList[] = $handle;
				}
			}
		}

        if (empty($removeStylesList) && empty($removeScriptsList)) {
            return;
        }

		$optionToUpdate = WPACU_PLUGIN_ID . '_bulk_unload';

		$existingListJson = get_option($optionToUpdate);

		if (! $existingListJson) {
			return;
		}

		$existingList = json_decode($existingListJson, true);

		if (wpacuJsonLastError() === JSON_ERROR_NONE) {
			$list = array();

			foreach (array('styles', 'scripts') as $assetType) {
				if ($assetType === 'styles') {
					$list = $removeStylesList;
				} elseif ($assetType === 'scripts') {
					$list = $removeScriptsList;
				}

				if (empty($list)) {
					continue;
				}

				if (! isset($existingList[ $assetType ][ $bulkType ])) {
					return;
				}

				// $bulkTypeKey could be:
				// If Taxonomy: 'category', 'product_cat', 'post_tag' etc.
				// If Author: 'all'
				foreach ( $existingList[ $assetType ][ $bulkType ] as $bulkTypeKey => $values ) {
					foreach ($values as $handleKey => $handle) {
						if ( in_array( $handle, $list ) ) {
							unset( $existingList[ $assetType ][ $bulkType ] [$bulkTypeKey] [ $handleKey ] );
						}
					}
				}
			}

			Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
		}
	}

	/**
	 *
	 */
	public function removeEverywhereScriptsAttributesViaBulkChanges()
	{
		// It has to be on the right page: "wpacu_bulk_menu_tab=assets_positions"
		// "Updated CSS/JS positions" tab
		if ( ! (isset($_REQUEST['wpacu_bulk_menu_tab']) && $_REQUEST['wpacu_bulk_menu_tab'] === 'script_attrs') ) {
			return;
		}

	    if (! Misc::getVar('post', 'wpacu_remove_global_attrs_nonce')) {
	        return;
	    }

		$asyncAttrs = (isset($_POST['wpacu_options_global_attribute_scripts']['async']) && ! empty($_POST['wpacu_options_global_attribute_scripts']['async']));
		$deferAttrs = (isset($_POST['wpacu_options_global_attribute_scripts']['defer']) && ! empty($_POST['wpacu_options_global_attribute_scripts']['defer']));

		if (! ($asyncAttrs || $deferAttrs)) {
			return;
		}

		check_admin_referer('wpacu_remove_global_attrs', 'wpacu_remove_global_attrs_nonce');

	    $this->removeEverywhereScriptsAttributes();

		add_action('wpacu_admin_notices', function() {
            ?>
            <div class="updated notice wpacu-notice wpacu-reset-notice is-dismissible">
                <p><span class="dashicons dashicons-yes"></span> The async/defer attributes were removed on all pages for the chosen script tags.</p>
            </div>
			<?php
		});
	}

	/**
	 * @return bool
	 */
	public function removeEverywhereScriptsAttributes()
	{
		$scriptsToUpdate = Misc::getVar('post', 'wpacu_options_global_attribute_scripts', array());

		// Nothing selected for removal by the admin
		if (empty($scriptsToUpdate)) {
			return false;
		}

		$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
		$globalKey = 'everywhere';

		$isUpdated = false;

		$existingListJson = get_option($optionToUpdate);

		// Nothing to update from the database?
		if (! $existingListJson) {
			return false;
		}

		$existingList = json_decode($existingListJson, true);

		// JSON has to be valid
		if (wpacuJsonLastError() !== JSON_ERROR_NONE) {
			return false;
		}

		foreach ($scriptsToUpdate as $attrType => $values) {
			foreach ($values as $handle => $action) {
				$existingListAttrs = array();

				if (isset($existingList['scripts'][$globalKey][$handle]['attributes'])) {
					$existingListAttrs = $existingList['scripts'][$globalKey][$handle]['attributes'];
				}

				if ($action === 'remove' && in_array($attrType, $existingListAttrs)) {
					$targetKey = array_search($attrType, $existingListAttrs);
					unset($existingList['scripts'][$globalKey][$handle]['attributes'][$targetKey]);

					$isUpdated = true;
				}
			}
		}

		if ($isUpdated) {
			Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
		}

		return $isUpdated;
	}

	/**
	 * @param string $type
	 * @param int $dataId
	 */
	public function doAttributesUpdate($type, $dataId = 0)
	{
		$asyncPost = ! empty($_POST['wpacu_async']);
		$deferPost = ! empty($_POST['wpacu_defer']);

		// [START] Remove existing entries per page (if any)
		$attrsData = $this->getAttrsData($type, $dataId);

		$existingListJson = $attrsData['existing_list_json'];
		$pageType = $attrsData['page_type'];

		if (! $asyncPost && ! $deferPost && ! $existingListJson && ! $pageType) {
			return;
		}

		$existingListData = Main::instance()->existingList($existingListJson, array());
		$existingList = $existingListData['list'];

		// Has to be valid JSON format
		if ($existingListData['not_empty'] && isset($existingList['scripts'])) {
			$targetList = array();

			if ($pageType === 'single') {
				$targetList = ! empty($existingList['scripts']) ? $existingList['scripts'] : array();
			} elseif ($pageType === 'bulk') {
				$targetList = isset($existingList['scripts'][$type]) ? $existingList['scripts'][$type] : array();
			}

			if (! empty($targetList)) {
				// Clear any existing attributes (in case checkboxes were unchecked for "on this page")
				foreach ($targetList as $handle => $values) {
					if (isset($existingList['scripts'][$type][$handle]['attributes']) && $pageType === 'bulk') {
						unset($existingList['scripts'][$type][$handle]['attributes']);
					}

					if (isset($existingList['scripts'][$handle]['attributes']) && $pageType === 'single') {
						unset($existingList['scripts'][$handle]['attributes']);
					}
				}

				// If new checkboxes were checked or existing ones remained checked, they will be added / kept
				// by the code below that generates the new list of attributes
			}
		}
		// [END] Remove existing entries per page (if any)

		// [START] Generate the new list of attributes
		$newList = ! empty($existingList) ? $existingList : array();

		if ($pageType === 'single') {
			foreach (array('async', 'defer') as $attrType) {
				$attrIndex = 'wpacu_'.$attrType;

				if (! isset($_POST[$attrIndex])) {
					continue;
				}

				foreach ($_POST[$attrIndex] as $asset => $value) {
					if ($value === 'on_this_page') {
						$newList['scripts'][$asset]['attributes'][] = $attrType;
					}
				}
			}
		} elseif ($pageType === 'bulk') {
			foreach (array('async', 'defer') as $attrType) {
				$attrIndex = 'wpacu_'.$attrType;

				if (! isset($_POST[$attrIndex])) {
					continue;
				}

				foreach ($_POST[$attrIndex] as $asset => $value) {
					if ($value === 'on_this_page') {
						$newList['scripts'][$type][$asset]['attributes'][] = $attrType;
					}
				}
			}
		}
		// [END] Generate the new list of attributes

        $this->updateAttrsData($existingListJson, wp_json_encode(MiscArray::filterList($newList)), $type, $dataId);
	}

	/**
	 * @param $type
	 * @param int $dataId
	 */
	public function updateAssetAttributesLoadExceptions($type, $dataId = 0)
	{
		$existingList = array();

		$attrsData = $this->getAttrsData($type, $dataId);

		$existingListJson = $attrsData['existing_list_json'];
		$pageType = $attrsData['page_type'];

		$listKey = 'scripts_attributes_no_load';

		// Clear existing data first (before applying the new one)
		if ($existingListJson) {
			$existingList = json_decode( $existingListJson, true );

			// Has to be valid JSON format
			if (isset($existingList[$listKey]) && wpacuJsonLastError() === JSON_ERROR_NONE) {
				if (! empty($existingList[$listKey])) {
					$targetList = array();

					if ($pageType === 'single') {
						$targetList = $existingList[$listKey];
					} elseif ($pageType === 'bulk') {
						$targetList = isset($existingList[$listKey][$type]) ? $existingList[$listKey][$type] : array();
					}

					if (! empty($targetList)) {
						foreach ( $targetList as $handle => $values ) {
							if ( isset( $existingList[ $listKey ][ $type ][ $handle ] ) && $pageType === 'bulk' ) {
								unset( $existingList[ $listKey ][ $type ][ $handle ] );
							}

							if ( isset( $existingList[ $listKey ][ $handle ] ) && $pageType === 'single' ) {
								unset( $existingList[ $listKey ][ $handle ] );
							}
						}
					}
				}
			}
		}

		// [START] Generate the new list of attributes "no load" exceptions
		$newList = ! empty($existingList) ? $existingList : array();

		foreach (array('async', 'defer') as $attrType) {
			if (isset($_POST['wpacu_'.$attrType]['no_load']) && ! empty($_POST['wpacu_'.$attrType]['no_load'])) {
				foreach ($_POST['wpacu_'.$attrType]['no_load'] as $handle) {
					if ($pageType === 'single') {
						$newList[$listKey][$handle][] = $attrType;
					}

					if ($pageType === 'bulk') {
						$newList[$listKey][$type][$handle][] = $attrType;
					}
				}
			}
		}
		// [END] Generate the new list of attributes "no load" exceptions

		$this->updateAttrsData($existingListJson, wp_json_encode(MiscArray::filterList($newList)), $type, $dataId);
	}

	/**
	 * @param $type
	 * @param $dataId
	 *
	 * @return array
	 */
	public function getAttrsData($type, $dataId)
	{
		$existingListJson = $pageType = false;

		// HOME PAGE (e.g. latest posts, not a single page assigned as front page)
		if ($type === 'homepage' && $dataId < 1) {
			$pageType = 'single';
			$existingListJson = get_option( WPACU_PLUGIN_ID . '_front_page_data');

		// POST, PAGE, PAGE set as front-page, CUSTOM POST TYPE
		} elseif ($type === 'post' && $dataId > 0) {
			$pageType = 'single';
			$existingListJson = get_post_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', true);
		}

		// CATEGORIES, TAGS etc.
		elseif ($type === 'taxonomy' && $dataId > 0) {
			$pageType = 'single';
			$existingListJson = get_term_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', true);
		}

		// AUTHOR
		elseif ($type === 'author' && $dataId > 0) {
			$pageType = 'single';
			$existingListJson = get_user_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', true);

		// BULK PAGES
		} elseif ((in_array($type, array('404', 'search', 'date')) || (strpos($type, 'custom_post_type_archive_') !== false)) && $dataId < 1) {
			$pageType = 'bulk';
			$existingListJson = get_option( WPACU_PLUGIN_ID . '_global_data');
		}

		return array(
			'page_type' => $pageType,
			'existing_list_json' => $existingListJson
		);
	}

	/**
	 * @param $existingListJson
	 * @param $jsonNewList
	 * @param $type
	 * @param $dataId
	 */
	public function updateAttrsData($existingListJson, $jsonNewList, $type, $dataId)
	{
		// Note: As in some cases (at least with older version of WordPress), update_option() didn't 'behave' exactly like add_option() (when it should have)
		// both add_option() and update_option() would be used for maximum compatibility

		// HOME PAGE
		if ($type === 'homepage' && $dataId < 1) {
			Misc::addUpdateOption(WPACU_PLUGIN_ID . '_front_page_data', $jsonNewList);
		}

		// POST, PAGE, CUSTOM POST TYPE, HOME PAGE (static page selected as front page)
		elseif ($type === 'post' && $dataId > 0) {
			if ($existingListJson) {
				update_post_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList);
			} else {
				add_post_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList, true);
			}
		}

		// TAXONOMY
		elseif ($type === 'taxonomy') {
			if ($existingListJson) {
				update_term_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList);
			} else {
				add_term_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList, true);
			}
		}

		// AUTHOR
		elseif ($type === 'author') {
			if ($existingListJson) {
				update_user_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList);
			} else {
				add_user_meta($dataId, '_' . WPACU_PLUGIN_ID . '_data', $jsonNewList, true);
			}
		}

		// 404, SEARCH, DATE
		// These ones would trigger only in the front-end view as there is no Dashboard view available for them
		elseif ((in_array($type, array('404', 'search', 'date')) || (strpos($type, 'custom_post_type_archive_') !== false)) && $dataId < 1) {
			Misc::addUpdateOption(WPACU_PLUGIN_ID . '_global_data', $jsonNewList);
		}
	}

	/**
	 * Move scripts from HEAD to BODY or vice-versa
	 */
	public static function updateAssetsPositions()
	{
		// No $mainVarToUse passed? Then it's a $_POST
		// Check if $_POST is empty via Misc::isValidRequest()
		$useGlobalPost = false;

        if ( (isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) && ! empty($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']))
             || (isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) && ! empty($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts'])) ) {
            $mainVarToUse = self::updateAssetsPositionsAdapt($_POST[WPACU_FORM_ASSETS_POST_KEY]); // New form fields (starting from v1.1.9.9)
        } elseif (Misc::isValidRequest('post', 'wpacu_styles_positions')
              || Misc::isValidRequest('post', 'wpacu_scripts_positions')) {
	        $useGlobalPost = true;
        } else {
            return;
        }

		$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
		$globalKey = 'positions'; // HEAD or BODY

		$existingListEmpty = array('styles' => array($globalKey => array()), 'scripts' => array($globalKey => array()));
		$existingListJson = get_option($optionToUpdate);

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

		foreach (array('styles', 'scripts') as $assetKey) {
			$postKey = 'wpacu_'.$assetKey.'_positions';

			if (! $useGlobalPost && isset($mainVarToUse[$postKey])) {
				$bucketToUse = $mainVarToUse[ $postKey ];
			} else if (isset($_POST[$postKey])) {
			    $bucketToUse = $_POST[$postKey];
			}

			if (isset($bucketToUse) && ! empty($bucketToUse)) {
				foreach ($bucketToUse as $handle => $position) {
					if (! $position || $position === 'initial') {
						if (isset($existingList[$assetKey][$globalKey][$handle])) {
							unset( $existingList[ $assetKey ][ $globalKey ][ $handle ] );
						}
					} elseif (in_array($position, array('head', 'body'))) {
						$existingList[$assetKey][$globalKey][$handle] = $position;
					}
				}
			}
			}

		update_option($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
	}

	/**
	 * @param $mainFormArray
	 *
	 * @return array
	 */
	public static function updateAssetsPositionsAdapt($mainFormArray)
    {
	    $wpacuPositionsList = array();

	    foreach (array('styles', 'scripts') as $assetKey) {
		    if (isset($mainFormArray[$assetKey]) && ! empty($mainFormArray[$assetKey])) {
		        $postKey = 'wpacu_'.$assetKey.'_positions';
			    foreach ($mainFormArray[$assetKey] as $assetHandle => $assetData) {
				    $wpacuPositionsList[$postKey][$assetHandle] = ''; // default

				    if (isset($assetData['position']) && $assetData['position']) {
					    $wpacuPositionsList[$postKey][$assetHandle] = $assetData['position'];
				    }
			    }
		    }
	    }

	    return $wpacuPositionsList;
    }

	/**
	 * @param $currentPostType
	 */
	public static function updateTaxonomyValuesAssocToPostType($currentPostType)
    {
	    $allFormStyles  = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles'])
            ? array_keys($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) : array();
	    $allFormScripts  = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts'])
		    ? array_keys($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) : array();

        // Is there any entry already in JSON format?
	    $existingListJson = get_option( WPACU_PLUGIN_ID . '_bulk_unload');

	    // Default list as array
	    $existingListEmpty = array(
		    'styles'  => array('post_type_via_tax' => array($currentPostType => array())),
		    'scripts' => array('post_type_via_tax' => array($currentPostType => array()))
	    );

	    $existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
	    $existingList = $existingListData['list'];

	    // Append to the list anything from the POST (if any)
	    // Make sure all entries are unique (no handle duplicates)
	    $list = array();

	    foreach (array('styles', 'scripts') as $assetType) {
		    if ($assetType === 'styles') {
			    $list = $allFormStyles;
		    } elseif ($assetType === 'scripts') {
			    $list = $allFormScripts;
		    }

		    if (empty($list)) {
			    continue;
		    }

		    foreach ($list as $handle) {
			    $enable = isset($_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['unload_post_type_via_tax'][$handle]['enable']) ? $_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['unload_post_type_via_tax'][$handle]['enable'] : false;
			    $taxTermsIds = isset($_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['unload_post_type_via_tax'][$handle]['values']) ? $_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['unload_post_type_via_tax'][$handle]['values'] : array();

			    if ( $enable ) {
                    // Marked as enabled without any terms set (leave it as it was, unchecked)
                    if (empty($taxTermsIds)) {
	                    unset( $existingList[ $assetType ]['post_type_via_tax'][ $currentPostType ][ $handle ] );
                    } else {
	                    // Enabled with terms set
	                    $existingList[ $assetType ]['post_type_via_tax'][ $currentPostType ][ $handle ] = array('enable' => $enable, 'values' => $taxTermsIds);
                    }
                } elseif ( ! empty($taxTermsIds) ) {
                    // Preserve any terms set there
                    $existingList[ $assetType ]['post_type_via_tax'][ $currentPostType ][ $handle ] = array('values' => $taxTermsIds);
                } else {
                    // Not enabled and without any terms? Clear it
                    unset( $existingList[ $assetType ]['post_type_via_tax'][ $currentPostType ][ $handle ] );
                }
		    }
	    }

	    Misc::addUpdateOption( WPACU_PLUGIN_ID . '_bulk_unload', wp_json_encode(MiscArray::filterList($existingList)));
    }

	/**
	 * @param $currentPostType
	 */
	public static function updateTaxonomyValuesAssocToPostTypeLoadExceptions($currentPostType)
	{
		$allFormStyles  = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles'])
			? array_keys($_POST[WPACU_FORM_ASSETS_POST_KEY]['styles']) : array();
		$allFormScripts  = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts'])
			? array_keys($_POST[WPACU_FORM_ASSETS_POST_KEY]['scripts']) : array();

		// Is there any entry already in JSON format?
		$existingListJson = get_option( WPACU_PLUGIN_ID . '_post_type_via_tax_load_exceptions' );

		// Default list as array
		$existingListEmpty = array( $currentPostType => array('styles' => array(), 'scripts' => array()) );

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

		// Append to the list anything from the POST (if any)
		// Make sure all entries are unique (no handle duplicates)
		$list = array();

		foreach (array('styles', 'scripts') as $assetType) {
			if ($assetType === 'styles') {
				$list = $allFormStyles;
			} elseif ($assetType === 'scripts') {
				$list = $allFormScripts;
			}

			if (empty($list)) {
				continue;
			}

			foreach ($list as $handle) {
				$enable = isset($_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['load_it_post_type_via_tax'][$handle]['enable'])
                    ? $_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['load_it_post_type_via_tax'][$handle]['enable'] : false;
				$taxTermsIds = isset($_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['load_it_post_type_via_tax'][$handle]['values'])
                    ? $_POST[WPACU_FORM_ASSETS_POST_KEY][$assetType]['load_it_post_type_via_tax'][$handle]['values'] : array();

				if ( $enable ) {
					// Marked as enabled without any terms set (leave it as it was, unchecked)
					if (empty($taxTermsIds)) {
						unset( $existingList[ $currentPostType ][ $assetType ][ $handle ] );
					} else {
						// Enabled with terms set
						$existingList[ $currentPostType ][ $assetType ][ $handle ] = array('enable' => $enable, 'values' => $taxTermsIds);
					}
				} else if ( ! empty($taxTermsIds) ) {
					// Preserve any terms set there
					$existingList[ $currentPostType ][ $assetType ][ $handle ] = array('values' => $taxTermsIds);
				} else {
					// Not enabled and without any terms? Clear it
					unset( $existingList[ $currentPostType ][ $assetType ][ $handle ] );
				}
			}
		}

		Misc::addUpdateOption( WPACU_PLUGIN_ID . '_post_type_via_tax_load_exceptions', wp_json_encode(MiscArray::filterList($existingList)));
	}

    /**
     * Preserve archive rules whose controls were not available in this form.
     *
     * @param array $submitted
     * @param array $stored
     * @param bool $requireEditableUnload
     *
     * @return array
     */
    private static function mergeArchiveAssetLists($submitted, $stored, $requireEditableUnload = false)
    {
        $form = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]) && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY])
            ? $_POST[WPACU_FORM_ASSETS_POST_KEY] : array();
        $list = array();

        foreach (array('styles', 'scripts') as $type) {
            $list[$type] = isset($submitted[$type]) && is_array($submitted[$type])
                ? array_values(array_filter($submitted[$type], 'is_string')) : array();
            $rows        = isset($form[$type]) && is_array($form[$type]) ? $form[$type] : array();
            $represented = array();

            foreach ($rows as $handle => $row) {
                if ( $requireEditableUnload && ( ! is_array($row) || ! isset($row['unload_editable']) || $row['unload_editable'] !== '1') ) {
                    continue;
                }

                $represented[] = (string)$handle;
            }

            foreach (isset($stored[$type]) && is_array($stored[$type]) ? $stored[$type] : array() as $handle) {
                if ( is_string($handle) && ! in_array($handle, $represented, true) ) {
                    $list[$type][] = $handle;
                }
            }

            $list[$type] = array_values(array_unique($list[$type]));
        }

        return $list;
    }

    /**
     * @param array $termIds
     * @param array $submitted
     *
     * @return void
     */
    private static function saveTaxonomyUnloads($termIds, $submitted)
    {
        $key = '_' . WPACU_PLUGIN_ID . '_no_load';

        foreach ($termIds as $termId) {
            $stored = json_decode(get_term_meta($termId, $key, true), true);
            $list   = self::mergeArchiveAssetLists($submitted, is_array($stored) ? $stored : array(), true);

            if (empty($list['styles']) && empty($list['scripts'])) {
                delete_term_meta($termId, $key);
            } else {
                update_term_meta($termId, $key, wp_slash(wp_json_encode($list)));
            }
        }
    }

    /**
     * @param string $taxName
     *
     * @return void
     */
    public function saveLoadExceptionsTaxType($taxName)
    {
        if ( ! is_string($taxName) || $taxName === '' ) {
            return;
        }

        $option    = WPACU_PLUGIN_ID . '_tax_type_load_exceptions';
        $stored    = json_decode(get_option($option), true);
        $stored    = is_array($stored) ? $stored : array();
        $submitted = isset($_POST[WPACU_FORM_ASSETS_POST_KEY]['load_it_tax_type'])
            && is_array($_POST[WPACU_FORM_ASSETS_POST_KEY]['load_it_tax_type'])
            ? $_POST[WPACU_FORM_ASSETS_POST_KEY]['load_it_tax_type'] : array();
        $existing  = isset($stored[$taxName]) && is_array($stored[$taxName]) ? $stored[$taxName] : array();

        $stored[$taxName] = self::mergeArchiveAssetLists($submitted, $existing);

        Misc::addUpdateOption($option, wp_json_encode(MiscArray::filterList($stored)));
    }

    /**
     * @param $taxName
     *
     * @return void
     */
    public function saveLoadExceptionsAuthorType()
    {
        $optionToUpdate = WPACU_PLUGIN_ID . '_author_type_load_exceptions';

        // On all pages of author archive (any author)
        $referenceKey = WPACU_FORM_ASSETS_POST_KEY;

        $loadExceptions = array('styles' => array(), 'scripts' => array());

        foreach (array('styles', 'scripts') as $assetType) {
            if ( ! empty( $_POST[$referenceKey]['load_it_author_type'][$assetType] ) ) {
                foreach ( $_POST[$referenceKey]['load_it_author_type'][$assetType] as $assetHandle ) {
                    $loadExceptions[$assetType][] = $assetHandle;
                }
            }

            if (empty($loadExceptions[$assetType])) {
                unset($loadExceptions[$assetType]);
            }
        }

        $jsonLoadExceptionsToAdd = wp_json_encode($loadExceptions);

        Misc::addUpdateOption( $optionToUpdate, $jsonLoadExceptionsToAdd );
    }

	/**
     * @param $for
     *
     * Case 1: Load it for URLs matching this RegExp
	 * Case 2: Unload it for URLs matching this RegExp
     *
	 * Enable/Disable and update the input value
	 */
	public function updateRegExRules($for)
	{
		// Form Key (taken from the management form)
		// DB Key (how it's saved in the database)
	    if ($for === 'load_exception') {
		    $formKey   = 'wpacu_handle_load_regex';
		    $globalKey = 'load_regex';
        } else {
		    $formKey   = 'wpacu_handle_unload_regex';
		    $globalKey = 'unload_regex';
	    }

		if (! Misc::isValidRequest('post', $formKey)) {
			return;
		}

		if (! isset($_POST[$formKey]['styles']) && ! isset($_POST[$formKey]['scripts'])) {
			return;
		}

		$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';

		$existingListEmpty = array('styles' => array($globalKey => array()), 'scripts' => array($globalKey => array()));
		$existingListJson = get_option($optionToUpdate);

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

        foreach (array('styles', 'scripts') as $assetKey) {
			if ( ! empty( $_POST[ $formKey ][$assetKey] ) ) {
                foreach ( $_POST[ $formKey ][$assetKey] as $assetHandle => $assetRegExData ) {
					$regExpEnable = isset( $assetRegExData['enable'] ) && $assetRegExData['enable'];
					$regExpValue  = isset( $assetRegExData['value'] ) ? stripslashes( trim($assetRegExData['value']) ) : '';

                    if ($regExpValue) {
                        $regExpValue = Regex::purifyTextareaRegexValue($regExpValue, true);
                    }

					// If enabled, it needs an input (regular expression / string), otherwise it's useless
					if ( $regExpValue === '' ) {
						unset( $existingList[$assetKey][ $globalKey ][ $assetHandle ] );
					} else {
						$existingList[$assetKey][ $globalKey ][ $assetHandle ] = array(
							'enable' => $regExpEnable,
							'value'  => $regExpValue
						);
					}
				}
			}
		}

        Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
	}

	/**
	 * For "BULK CHANGES" -> "RegEx Unloads" -> "Apply changes" (button)
	 */
	public static function maybeUpdateBulkRegExUnloads()
    {
	    $nonceAction = 'wpacu_bulk_regex_update_unloads';
	    $nonceName = $nonceAction.'_nonce';

	    if (! isset($_POST[$nonceName])) {
		    return;
	    }

	    if (! wp_verify_nonce($_POST[$nonceName], $nonceAction)) {
	        $postUrlAnchor = $_SERVER['REQUEST_URI'].'#wpacu_wrap_assets';
		    wp_die(
			    sprintf(
				    __('The nonce expired or is not correct, thus the request was not processed. %sPlease retry%s.', 'wp-asset-clean-up'),
				    '<a href="'.$postUrlAnchor.'">',
				    '</a>'
			    ),
			    __('Nonce Expired', 'wp-asset-clean-up')
		    );
	    }

	    do_action('wpacu_internal_update_regex_rules', 'unload');

	    add_action('wpacu_admin_notices', static function() {
	        ?>
            <div class="updated notice wpacu-notice is-dismissible">
                <p><span class="dashicons dashicons-yes"></span> The RegEx unload rules have been successfully updated.</p>
            </div>
            <?php
        });
    }

	/**
	 * For "BULK CHANGES" -> "RegEx Load Exceptions" (relevant if any bulk rule is already applied like unload site-wide) -> "Apply changes" (button)
	 */
	public static function maybeUpdateBulkRegExLoadExceptions()
	{
	    $nonceAction = 'wpacu_bulk_regex_update_load_exceptions';
	    $nonceName = $nonceAction.'_nonce';

	    if (! isset($_POST[$nonceName])) {
	        return;
        }

		if (! wp_verify_nonce($_POST[$nonceName], $nonceAction)) {
			$postUrlAnchor = $_SERVER['REQUEST_URI'].'#wpacu_wrap_assets';
			wp_die(
				sprintf(
					__('The nonce expired or is not correct, thus the request was not processed. %sPlease retry%s.', 'wp-asset-clean-up'),
					'<a href="'.$postUrlAnchor.'">',
					'</a>'
				),
				__('Nonce Expired', 'wp-asset-clean-up')
			);
		}

		do_action('wpacu_internal_update_regex_rules', 'load_exception');

		add_action('wpacu_admin_notices', static function() {
			?>
            <div class="updated notice wpacu-notice is-dismissible">
                <p><span class="dashicons dashicons-yes"></span> The RegEx load exception rules have been successfully updated.</p>
            </div>
			<?php
		});
	}

	/**
	 * Triggers in /wp-admin/admin.php?page=wpassetcleanup_plugins_manager (form submit)
     *
     * @param int $nativeEditorPostId
     *
     * @return void
	 */
	public function updatePluginRules($nativeEditorPostId = 0)
	{
        $frontend = isset($_POST['action']) && $_POST['action'] === 'wpacu_plugins_frontend_update';
        $nativeEditor = (int)$nativeEditorPostId > 0 && current_filter() === 'save_post';
        $editor = $nativeEditor || (isset($_POST['action']) && $_POST['action'] === 'wpacu_plugins_editor_update');
        // Native editor rules are saved only after WordPress validates and saves the post.
        if (($frontend || $editor || isset($_POST['wpacu_plugins_native_editor']) || isset($_POST['wpacu_plugins_editor_payload'])) && current_filter() === 'admin_init') { return; }
		if (! Misc::getVar('post', 'wpacu_plugins_manager_submit')) {
			return;
		}

        if (!\WpAssetCleanUp\Admin\PluginsManagerAdmin::currentUserCanViewManager()) {
            wp_die(esc_html__('Plugins Manager is hidden for your account by its visibility preferences.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
        }

        if ($nativeEditor) {
            if (!isset($_POST['wpacu_plugin_manager_nonce']) || !is_string($_POST['wpacu_plugin_manager_nonce'])
                || !wp_verify_nonce($_POST['wpacu_plugin_manager_nonce'], 'wpacu_plugin_manager_update')) {
                wp_die(esc_html__('The plugin rules security nonce is invalid. Reload the editor.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
            }
        } else { check_admin_referer('wpacu_plugin_manager_update', 'wpacu_plugin_manager_nonce'); }
        $editorContext = $editor ? \WpAssetCleanUpPro\Admin\PluginsManagerMetaBox::authorizedContext($_POST) : null;
        if ($editor && (!isset($_POST['wpacu_plugins_manager_by_page']) || $_POST['wpacu_plugins_manager_by_page'] !== '1')) {
            wp_die(esc_html__('Invalid editor form.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
        }
        $frontendReturn = '';
        if ($frontend) {
            if (!\WpAssetCleanUp\Menu::userCanAccessPlugin()
                || (empty(Main::instance()->settings['plugins_manager_frontend_show'])
                    && (! isset($_POST['wpacu_frontend_open_nonce']) || ! is_string($_POST['wpacu_frontend_open_nonce'])
                        || ! wp_verify_nonce($_POST['wpacu_frontend_open_nonce'], 'wpacu_frontend_open_plugins')))) {
                wp_die(esc_html__('Front-end plugin management is not available.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
            }
            $frontendReturn = isset($_POST['wpacu_plugins_frontend_return']) && is_string($_POST['wpacu_plugins_frontend_return'])
                ? wp_validate_redirect(esc_url_raw(wp_unslash($_POST['wpacu_plugins_frontend_return'])), '') : '';
            if ($frontendReturn === '' || !isset($_POST['wpacu_plugins_manager_by_page']) || $_POST['wpacu_plugins_manager_by_page'] !== '1') {
                wp_die(esc_html__('Invalid front-end return URL or form.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
            }
        }

		$wpacuSubPage = (isset($_GET['wpacu_sub_page']) && $_GET['wpacu_sub_page']) ? $_GET['wpacu_sub_page'] : 'manage_plugins_front';
        if ($editor) { $wpacuSubPage = 'manage_plugins_front'; }

		// For assets, it's either 'styles' or 'scripts' |  for plugins it's "plugins" (frontend view) or "plugins_dash" (Dashboard view)
		if ($wpacuSubPage === 'manage_plugins_front') {
			$mainGlobalKey = 'plugins';
		} elseif ($wpacuSubPage === 'manage_plugins_dash') {
			$mainGlobalKey = 'plugins_dash';
		} else {
            return; // something's not right
        }

		$formKey = 'wpacu_plugins';
        $byPage = isset($_POST['wpacu_plugins_manager_by_page']) && $_POST['wpacu_plugins_manager_by_page'] === '1';

		if (!$byPage && ! Misc::isValidRequest('post', $formKey)) { // also check if it's NOT empty
			return;
		}

		$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';

        $saveLock = PluginsManagerStorage::lock();
		$existingListEmpty = array($mainGlobalKey => array());
		$existingListJson = get_option($optionToUpdate);

		$existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
		$existingList = $existingListData['list'];

        if ($byPage) {
            if ($mainGlobalKey !== 'plugins' || !\WpAssetCleanUp\Menu::userCanAccessPlugin()) {
                wp_die(esc_html__('You cannot manage these plugin rules.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
            }
            // A trailing marker catches PHP max_input_vars / incomplete form submissions.
            if (!isset($_POST['wpacu_plugins_page_complete']) || $_POST['wpacu_plugins_page_complete'] !== '1' || !isset($_POST['wpacu_page_context'])
                || !is_array($_POST['wpacu_page_context'])) {
                wp_die(esc_html__('The form was incomplete. Reload the page and try again.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
            }
            foreach (array_keys(\WpAssetCleanUpPro\Admin\PluginsManagerPageContext::selection(array())) as $contextKey) {
                if (!isset($_POST['wpacu_page_context'][$contextKey]) || !is_string($_POST['wpacu_page_context'][$contextKey])) {
                    wp_die(esc_html__('The page selection was incomplete. Reload the manager.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
                }
            }
            if ($editor && \WpAssetCleanUpPro\Admin\PluginsManagerPageContext::selection($_POST['wpacu_page_context']) !== $editorContext['selection']) {
                wp_die(esc_html__('The editor page selection was changed. Reload the manager.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
            }
            $pageContext = $editor ? $editorContext : \WpAssetCleanUpPro\Admin\PluginsManagerPageContext::resolve($_POST['wpacu_page_context']);
            if (!$pageContext['valid']) {
                wp_die(esc_html__('The selected page or archive is no longer available. Reload the manager.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
            }
            $hasPageOptions = !$editor && ($pageContext['is_homepage'] || $pageContext['post_id'] > 0);
            if (isset($_POST['wpacu_pm_no_load_initial'])) {
                if (!$hasPageOptions || !in_array($_POST['wpacu_pm_no_load_initial'], array('0', '1'), true)) {
                    wp_die(esc_html__('Reload Page Options and try again.', 'wp-asset-clean-up-pro'), '', array('response' => 400));
                }
                check_admin_referer('wpacu_pm_no_load_' . (int)$pageContext['post_id'] . '_' . $_POST['wpacu_pm_no_load_initial'], 'wpacu_pm_no_load_nonce');
                if ($pageContext['post_id'] > 0) {
                    wp_cache_delete($pageContext['post_id'], 'post_meta');
                }
            }
            $exclusion = !$editor && !$frontend ? \WpAssetCleanUpPro\Admin\PluginsManagerPageView::pageExclusion($pageContext) : false;
            if (isset($_POST['wpacu_pm_recover_page'])) {
                if ($exclusion !== 'is_set_in_page' || !$hasPageOptions || !isset($_POST['wpacu_pm_no_load_initial']) || $_POST['wpacu_pm_no_load_initial'] !== '1') {
                    wp_die(esc_html__('The page exclusion has changed. Reload the manager.', 'wp-asset-clean-up-pro'), '', array('response' => 409));
                }
                $savedChanges = array();
                if (\WpAssetCleanUpPro\Admin\PagePluginLoading::applySelection($existingList, $pageContext['post_id'])) {
                    $savedChanges = self::savePluginManagerRules($mainGlobalKey, $existingList, $existingListData['list'], $saveLock);
                }
                if (\WpAssetCleanUpPro\Admin\PagePluginLoading::savePageBypass($pageContext['post_id'], $savedChanges, $saveLock)) {
                    set_transient(WPACU_PLUGIN_ID . '_plugins_manager_updated', 'cache_cleared', 30);
                }
                wp_safe_redirect(\WpAssetCleanUpPro\Admin\PluginsManagerPageView::url($pageContext['selection']));
                exit;
            }
            if ($exclusion) {
                wp_die(esc_html__('Asset CleanUp Pro is disabled on this page. Reload Plugins Manager to review the exclusion before saving plugin rules.', 'wp-asset-clean-up-pro'), '', array('response' => 409, 'back_link' => true));
            }
            try {
                $wpacuPluginsPostData = \WpAssetCleanUpPro\Admin\PluginsManagerPageRules::apply(
                    isset($existingList['plugins']) ? $existingList['plugins'] : array(),
                    isset($_POST['wpacu_plugins_page']) ? wp_unslash($_POST['wpacu_plugins_page']) : array(),
                    $pageContext,
                    \WpAssetCleanUpPro\Admin\PluginsManagerPageView::allowedPaths()
                );
            } catch (\InvalidArgumentException $exception) {
                wp_die(esc_html($exception->getMessage()), '', array('response'=>400));
            }
            if ( $frontend && ! Admin\PluginPro::copyMuPluginFilter() ) {
                wp_die(
                    sprintf(
                        esc_html__('Plugin rules could not be saved. Ask your site administrator to install the Asset CleanUp Pro loader at %s, then try saving again.', 'wp-asset-clean-up-pro'),
                        '<code>' . esc_html(WPMU_PLUGIN_DIR . '/' . Admin\PluginPro::$muPluginFileName) . '</code>'
                    ),
                    '', array('response' => 500, 'back_link' => true)
                );
            }
        } else {
            $wpacuPluginsPostData = $_POST[$formKey];
            if ($mainGlobalKey === 'plugins' && is_array($wpacuPluginsPostData)) {
                foreach ($wpacuPluginsPostData as $path => $submitted) {
                    if (!is_array($submitted)) { continue; }
                    $wpacuPluginsPostData[$path] = \WpAssetCleanUpPro\Admin\PluginsManagerPageRules::retainPageTaxonomyRules(
                        isset($existingList['plugins'][$path]) ? $existingList['plugins'][$path] : array(), $submitted
                    );
                }
            }
        }

        $allKeysToCheckForEmptyValue = array(
            'unload_via_regex',
            'load_via_regex',

            'unload_via_post_type',
            'load_via_post_type',

            'unload_via_post',
            'load_via_post',

            'unload_via_post_tax_term',
            'load_via_post_tax_term',

            'unload_via_post_tax',
            'load_via_post_tax',

            'unload_via_tax_term',
            'load_via_tax_term',

            'unload_via_tax',
            'load_via_tax',

            'unload_via_archive',
            'load_via_archive',

            'unload_via_author_archive',
            'load_via_author_archive',

            'unload_logged_in_via_role',
	        'load_logged_in_via_role'
        );

		foreach ( $wpacuPluginsPostData as $pluginPath => $pluginRuleData ) {
			foreach ($allKeysToCheckForEmptyValue as $keyStatus) {
                if ($byPage) {
                    $storedRow = isset($existingList['plugins'][$pluginPath]) ? $existingList['plugins'][$pluginPath] : array();
                    $beforeValue = isset($storedRow[$keyStatus]) ? $storedRow[$keyStatus] : null;
                    $afterValue = isset($pluginRuleData[$keyStatus]) ? $pluginRuleData[$keyStatus] : null;
                    if ($beforeValue === $afterValue) {
                        continue; // Unedited scopes came from storage, not from this form.
                    }
                }
			    if (in_array($keyStatus, array('unload_via_regex', 'load_via_regex'))) {
                    // Case 1: One value (sometimes split into new lines)
				    $hasValueAndEmpty = isset( $pluginRuleData[ $keyStatus ]['value'] ) && $pluginRuleData[ $keyStatus ]['value'] === '';

				    if ( $hasValueAndEmpty ) {
					    unset( $wpacuPluginsPostData[ $pluginPath ][ $keyStatus ] );
				    }

				    // Has value (not empty)
				    if ( isset( $pluginRuleData[ $keyStatus ]['value'] ) && $pluginRuleData[ $keyStatus ]['value'] ) {
					    $textareaValue = Regex::purifyTextareaRegexValue($pluginRuleData[$keyStatus]['value'], true);

					    if ( $textareaValue ) {
						    $wpacuPluginsPostData[ $pluginPath ][ $keyStatus ]['value'] = $textareaValue;
					    } else {
						    unset( $wpacuPluginsPostData[ $pluginPath ][ $keyStatus ] );
					    }
				    }
			    } elseif (in_array(
                    $keyStatus,
                    array(
	                    'unload_via_post_type',
	                    'load_via_post_type',

                        'unload_via_post',
                        'load_via_post',

                        'unload_via_post_tax_term',
                        'load_via_post_tax_term',

                        'unload_via_post_tax',
                        'load_via_post_tax',

                        'unload_via_tax_term',
                        'load_via_tax_term',

                        'unload_via_tax',
	                    'load_via_tax',

                        'unload_via_archive',
	                    'load_via_archive',

                        'unload_via_author_archive',
                        'load_via_author_archive',

                        'unload_logged_in_via_role',
                        'load_logged_in_via_role'
                    )
                )) {
                    // Case 2: Multiple array values

                    $isEmptyList = isset( $pluginRuleData[ $keyStatus ]['values'] ) && empty( $pluginRuleData[ $keyStatus ]['values'] );

				    if ( $isEmptyList ) {
					    unset( $wpacuPluginsPostData[ $pluginPath ][ $keyStatus ] );
				    }

                    // The list has at least one value.
                    if (
                        ! empty($pluginRuleData[$keyStatus]['values'])
                        && ($ruleValues = $pluginRuleData[$keyStatus]['values'])
                    ) {
                        $taxonomyTermRuleKeys = array(
                            'unload_via_post_tax_term',
                            'load_via_post_tax_term',
                            'unload_via_tax_term',
                            'load_via_tax_term'
                        );

                        $singularPostRuleKeys = array(
                            'unload_via_post',
                            'load_via_post'
                        );

                        $authorArchiveRuleKeys = array(
                            'unload_via_author_archive',
                            'load_via_author_archive'
                        );

                        if (in_array($keyStatus, $taxonomyTermRuleKeys, true)) {
                            $ruleValues = array_values(
                                array_unique(
                                    array_filter(
                                        array_map('absint', (array)$ruleValues)
                                    )
                                )
                            );

                            $ruleValues = apply_filters(
                                'wpacu_plugins_manager_expand_term_taxonomy_ids',
                                $ruleValues
                            );

                            $ruleValues = array_values(
                                array_unique(
                                    array_filter(
                                        array_map('absint', (array)$ruleValues)
                                    )
                                )
                            );
                        } elseif (in_array($keyStatus, $singularPostRuleKeys, true)) {
                            $selectedPostIds = array_values(
                                array_unique(
                                    array_filter(
                                        array_map('absint', (array)$ruleValues)
                                    )
                                )
                            );

                            $allAssociatedPostIds = array();

                            foreach ($selectedPostIds as $postId) {
                                $associatedPostIds = apply_filters(
                                    'wpacu_get_all_assoc_post_ids',
                                    $postId
                                );

                                if ( ! is_array($associatedPostIds)) {
                                    $associatedPostIds = array($postId);
                                }

                                foreach ($associatedPostIds as $associatedPostId) {
                                    $associatedPostId = absint($associatedPostId);

                                    if ($associatedPostId > 0) {
                                        $allAssociatedPostIds[] = $associatedPostId;
                                    }
                                }
                            }

                            $ruleValues = array_values(
                                array_unique($allAssociatedPostIds)
                            );
                        } elseif (in_array($keyStatus, $authorArchiveRuleKeys, true)) {
                            $ruleValues = array_values(
                                array_unique(
                                    array_filter(
                                        array_map('absint', (array)$ruleValues)
                                    )
                                )
                            );
                        }

                        // The submitted list can become empty after ID normalisation or translation expansion.
                        if (empty($ruleValues)) {
                            unset($wpacuPluginsPostData[$pluginPath][$keyStatus]);
                        } else {
                            $wpacuPluginsPostData[$pluginPath][$keyStatus]['values'] = $ruleValues;
                        }
                    }
			    }
			}
		}

        if (!$byPage) {
            $wpacuPluginsPostData = array_map('stripslashes_deep', $wpacuPluginsPostData);
        }

		// Remove statuses whose required value payload is missing, and keep the status list indexed as a JSON array.
        // Only normalise submitted plugins; rules for plugins that are not present in the form must stay untouched.
        foreach ($wpacuPluginsPostData as $pluginPath => $values) {
            if ( ! isset($values['status'])) {
                continue;
            }

            $validStatuses = array();

            foreach ((array)$values['status'] as $status) {
                if ( ! is_string($status) || $status === '') {
                    continue;
                }

                if (
                    in_array($status, $allKeysToCheckForEmptyValue, true)
                    && ! isset($values[$status])
                ) {
                    continue;
                }

                $validStatuses[] = $status;
            }

            $validStatuses = array_values(array_unique($validStatuses));

            if (empty($validStatuses)) {
                unset($wpacuPluginsPostData[$pluginPath]['status']);
            } else {
                $wpacuPluginsPostData[$pluginPath]['status'] = $validStatuses;
            }
        }

        if ( ! isset($existingList[$mainGlobalKey]) || ! is_array($existingList[$mainGlobalKey])) {
            $existingList[$mainGlobalKey] = array();
        }

        // Plugins Manager renders active plugins only. Replace the rules for submitted rows while preserving
        // stored rules belonging to inactive or not-installed plugins, which are intentionally absent from the form.
        $existingList[$mainGlobalKey] = array_replace(
            $existingList[$mainGlobalKey],
            $wpacuPluginsPostData
        );

        if ($byPage && !$editor && ($pageContext['is_homepage'] || $pageContext['post_id'] > 0)) {
            \WpAssetCleanUpPro\Admin\PagePluginLoading::applySelection($existingList, $pageContext['post_id']);
        }

        $savedChanges = self::savePluginManagerRules($mainGlobalKey, MiscArray::filterList($existingList), $existingListData['list'], $saveLock);

		if ($nativeEditor) { return; } // WordPress owns the editor response and redirect.
		/* Redirect after update */
        $cacheCleared = $byPage && $hasPageOptions && \WpAssetCleanUpPro\Admin\PagePluginLoading::savePageBypass($pageContext['post_id'], $savedChanges, $saveLock);
        unset($saveLock);
        set_transient(WPACU_PLUGIN_ID . '_plugins_manager_updated', $cacheCleared ? 'cache_cleared' : 1, 30);
        if ($editor) {
            wp_safe_redirect(\WpAssetCleanUpPro\Admin\PluginsManagerMetaBox::url($pageContext['post_id'], true));
            exit;
        }
        if ($frontend) {
            if ($cacheCleared) {
                delete_transient(WPACU_PLUGIN_ID.'_plugins_frontend_updated_'.get_current_user_id());
            } else {
                set_transient(WPACU_PLUGIN_ID.'_plugins_frontend_updated_'.get_current_user_id(), true, 60);
            }
            $frontendReturn = preg_replace('/#.*$/', '', $frontendReturn);
            $returnUrl = \WpAssetCleanUp\FrontendManagerFrame::managerUrl($frontendReturn, 'plugins', true);
            wp_safe_redirect(apply_filters('wpacu_internal_frontend_success_url', $returnUrl));
            exit;
        }

		$wpacuQueryString = array(
			'page' => 'wpassetcleanup_plugins_manager',
			'wpacu_sub_page' => $wpacuSubPage,
			'wpacu_time' => time()
		);
        if ($byPage) {
            $wpacuQueryString = array_merge($wpacuQueryString, $pageContext['selection'], array('wpacu_pm_view'=>'page'));
        } elseif ($mainGlobalKey === 'plugins') {
            $wpacuQueryString['wpacu_pm_view'] = 'plugin';
        }

		if ( isset($_GET['wpacu_no_dash_plugin_unload']) ) {
		    $wpacuQueryString['wpacu_no_dash_plugin_unload'] = 1;
		}

		wp_redirect(add_query_arg($wpacuQueryString, esc_url(admin_url('admin.php'))));
		exit();
	}

    /**
     * Verify the manager settings independently of unrelated global data and the generated context map.
     *
     * @param string $mainGlobalKey
     * @param array $requested
     * @param array $previous
     * @param SiteOptionLock|null $saveLock
     *
     * @return array Manager settings changed by this save.
     */
    private static function savePluginManagerRules($mainGlobalKey, $requested, $previous, $saveLock = null)
    {
        $optionName = WPACU_PLUGIN_ID . '_global_data';
        do_action('wpacu_internal_plugins_manager_rules_before_save', $mainGlobalKey);
        PluginsManagerStorage::verifyLock($saveLock);
        Misc::addUpdateOption($optionName, wp_json_encode($requested));

        // The option helper mirrors even a rejected write in the request-local cache.
        $saved   = wpacuJsonDecodeToArray(get_option($optionName));
        $changed = array();
        $matched = true;
        foreach (array($mainGlobalKey, 'plugins_keep_loaded_pages') as $key) {
            $before = isset($previous[$key]) ? $previous[$key] : array();
            $after  = isset($saved[$key]) ? $saved[$key] : array();
            $wanted = isset($requested[$key]) ? $requested[$key] : array();
            if ($before !== $after) {
                $changed[$key] = true;
            }
            if ($wanted !== $after) {
                $matched = false;
            }
        }

        if ( ! $matched ) {
            if ($saveLock) {
                $saveLock->release();
            }
            unset($GLOBALS['wpacu_global_data_json_decoded']);
            if ($changed) {
                \WpAssetCleanUpPro\Admin\PagePluginLoading::clearCaches();
            }
            wp_die(
                esc_html__('Plugins Manager could not save all of your changes. Reload the manager and review the plugin rules and loading setting before trying again.', 'wp-asset-clean-up-pro'),
                '', array('response' => 500)
            );
        }

        return $changed;
    }

	/**
	 * This function is called via AJAX whenever "+" or "-" is used on a plugin row.
	 *
	 * @param mixed $newState
	 * @param mixed $pluginPath
	 * @param mixed $area
	 *
	 * @return array|false
	 */
	public static function updatePluginRowStatus($newState, $pluginPath, $area)
	{
        $newState  = self::sanitizePluginRowState($newState);
        $pluginPath = self::sanitizePluginPathForRowState($pluginPath);
        $area       = self::sanitizePluginManagerArea($area);

        if ($newState === '' || $pluginPath === '' || $area === '') {
            return false;
        }

        $saveLock = PluginsManagerStorage::lock();
        list($globalKey, $existingList) = self::getPluginRowStatusStorage();

        self::applyPluginRowStatusToList($existingList, $newState, $pluginPath, $area, $globalKey);
        PluginsManagerStorage::write(MiscArray::filterList($existingList), $saveLock);

        return $existingList;
	}

    /**
     * @return array
     */
    private static function getPluginRowStatusStorage()
    {
        $optionToUpdate    = WPACU_PLUGIN_ID . '_global_data';
        $globalKey         = 'plugin_row_contracted';
        $existingListEmpty = array($globalKey => array('front' => array(), 'dash' => array()));
        $existingListJson  = get_option($optionToUpdate);
        $existingListData  = Main::instance()->existingList($existingListJson, $existingListEmpty);

        return array($globalKey, $existingListData['list']);
    }

    /**
     * @param array  $existingList
     * @param string $newState
     * @param string $pluginPath
     * @param string $area
     * @param string $globalKey
     *
     * @return void
     */
    private static function applyPluginRowStatusToList(&$existingList, $newState, $pluginPath, $area, $globalKey)
    {
        if ( ! isset($existingList[$globalKey]) || ! is_array($existingList[$globalKey]) ) {
            $existingList[$globalKey] = array();
        }

        if ( ! isset($existingList[$globalKey][$area]) || ! is_array($existingList[$globalKey][$area]) ) {
            $existingList[$globalKey][$area] = array();
        }

        if ($newState === 'expanded') {
            unset($existingList[$globalKey][$area][$pluginPath]);
        } else {
            $existingList[$globalKey][$area][$pluginPath] = 1;
        }

        if (empty($existingList[$globalKey][$area])) {
            unset($existingList[$globalKey][$area]);
        }
    }

    /**
     * @param mixed $newState
     *
     * @return string
     */
    private static function sanitizePluginRowState($newState)
    {
        $newState = is_scalar($newState) ? sanitize_key(wp_unslash((string)$newState)) : '';

        return in_array($newState, array('contracted', 'expanded'), true) ? $newState : '';
    }

    /**
     * @param mixed $area
     *
     * @return string
     */
    private static function sanitizePluginManagerArea($area)
    {
        $area = is_scalar($area) ? sanitize_key(wp_unslash((string)$area)) : '';

        return in_array($area, array('front', 'dash'), true) ? $area : '';
    }

    /**
     * @param mixed $pluginPath
     *
     * @return string
     */
    private static function sanitizePluginPathForRowState($pluginPath)
    {
        if ( ! is_scalar($pluginPath) ) {
            return '';
        }

        $pluginPath = wp_normalize_path(trim(sanitize_text_field(wp_unslash((string)$pluginPath))));

        if ($pluginPath === ''
            || strlen($pluginPath) > 500
            || strpos($pluginPath, "\0") !== false
            || strpos($pluginPath, '/') === 0
            || preg_match('#^[A-Za-z]:/#', $pluginPath)
            || preg_match('#(^|/)\.{1,2}(/|$)#', $pluginPath)) {
            return '';
        }

        return $pluginPath;
    }

	/**
	 * Persist the expanded/contracted state for one plugin row.
	 *
	 * @return void
	 */
	public function ajaxUpdatePluginRowState()
	{
        if ( ! \WpAssetCleanUp\Menu::userCanAccessPlugin() ) {
            wp_send_json_error(array('message' => 'You are not allowed to update plugin row states.'));
        }

        $nonce = isset($_POST['wpacu_nonce']) && is_string($_POST['wpacu_nonce'])
            ? wp_unslash($_POST['wpacu_nonce'])
            : '';

        if ( ! wp_verify_nonce($nonce, 'wpacu_update_plugin_row_state_nonce') ) {
            wp_send_json_error(array('message' => 'The security check has failed.'));
        }

        $requestFlag = isset($_POST['wpacu_update_plugin_row_state']) && is_string($_POST['wpacu_update_plugin_row_state'])
            ? wp_unslash($_POST['wpacu_update_plugin_row_state'])
            : '';

        if ($requestFlag !== 'yes') {
            wp_send_json_error(array('message' => 'The request is not valid.'));
        }

        $existingList = self::updatePluginRowStatus(
            isset($_POST['wpacu_plugin_row_state']) ? $_POST['wpacu_plugin_row_state'] : '',
            isset($_POST['wpacu_plugin_path']) ? $_POST['wpacu_plugin_path'] : '',
            isset($_POST['wpacu_manage_plugins_in_area']) ? $_POST['wpacu_manage_plugins_in_area'] : ''
        );

        if ($existingList === false) {
            wp_send_json_error(array('message' => 'The plugin row state parameters are not valid.'));
        }

        wp_send_json_success(array('stored' => true));
	}

	/**
	 * Persist one state for all supplied plugin rows with one option write.
	 *
	 * @return void
	 */
	public function ajaxUpdatePluginsRowStateInArea()
	{
        if ( ! \WpAssetCleanUp\Menu::userCanAccessPlugin() ) {
            wp_send_json_error(array('message' => 'You are not allowed to update plugin row states.'));
        }

        $nonce = isset($_POST['wpacu_nonce']) && is_string($_POST['wpacu_nonce'])
            ? wp_unslash($_POST['wpacu_nonce'])
            : '';

        if ( ! wp_verify_nonce($nonce, 'wpacu_area_update_plugins_row_state_nonce') ) {
            wp_send_json_error(array('message' => 'The security check has failed.'));
        }

        $requestFlag = isset($_POST['wpacu_area_update_plugins_row_state']) && is_string($_POST['wpacu_area_update_plugins_row_state'])
            ? wp_unslash($_POST['wpacu_area_update_plugins_row_state'])
            : '';

        if ($requestFlag !== 'yes') {
            wp_send_json_error(array('message' => 'The request is not valid.'));
        }

        $newState = self::sanitizePluginRowState(
            isset($_POST['wpacu_area_plugins_row_state']) ? $_POST['wpacu_area_plugins_row_state'] : ''
        );
        $area = self::sanitizePluginManagerArea(
            isset($_POST['wpacu_manage_plugins_in_area']) ? $_POST['wpacu_manage_plugins_in_area'] : ''
        );
        $rawPluginPaths = isset($_POST['wpacu_area_plugins']) && is_array($_POST['wpacu_area_plugins'])
            ? $_POST['wpacu_area_plugins']
            : array();

        if ($newState === '' || $area === '' || empty($rawPluginPaths)) {
            wp_send_json_error(array('message' => 'The plugin row state parameters are not valid.'));
        }

        $saveLock = PluginsManagerStorage::lock();
        list($globalKey, $existingList) = self::getPluginRowStatusStorage();
        $updated = 0;
        $seen    = array();

        foreach ($rawPluginPaths as $rawPluginPath) {
            $pluginPath = self::sanitizePluginPathForRowState($rawPluginPath);

            if ($pluginPath === '' || isset($seen[$pluginPath])) {
                continue;
            }

            $seen[$pluginPath] = true;
            self::applyPluginRowStatusToList($existingList, $newState, $pluginPath, $area, $globalKey);
            $updated++;
        }

        if ($updated < 1) {
            wp_send_json_error(array('message' => 'No valid plugin rows were supplied.'));
        }

        PluginsManagerStorage::write(MiscArray::filterList($existingList), $saveLock);
        unset($saveLock);

        wp_send_json_success(array('updated' => $updated));
	}

	/**
	 * Make sure to check if the hardcoded asset has at least one unload rule
     * as there is no point in overwhelming the database with hardcoded data of assets that have no rules
	 */
	public static function storeHardcodedAssetsInfo()
	{
		$formKey = 'wpacu_assets_info_hardcoded_data';

		if (empty($_POST[$formKey]) || ! is_array($_POST[$formKey])) {
			return;
		}

		/*
		 * The information is global, while a single Dashboard submission can update
		 * several associated posts (e.g. WPML translations) and can trigger this
		 * method through more than one internal update path. Process it once only.
		 */
		static $alreadyProcessed = false;

		if ($alreadyProcessed) {
			return;
		}

		$alreadyProcessed = true;

		$wpacuHardcodedInfoToStore = array();

		foreach (array('styles', 'scripts') as $assetType) {
			if (empty($_POST[$formKey][$assetType]) || ! is_array($_POST[$formKey][$assetType])) {
				continue;
			}

			foreach ($_POST[$formKey][$assetType] as $generatedHandle => $value) {
				if ( ! is_string($value)) {
					continue;
				}

				$decodedValue = json_decode(base64_decode($value, true), true);

				if (is_array($decodedValue)) {
					$wpacuHardcodedInfoToStore[$assetType][$generatedHandle] = $decodedValue;
				}
			}
		}

		if ( ! empty($wpacuHardcodedInfoToStore)) {
			/*
			 * Do not call Overview::handlesWithAtLeastOneRule() here. It scans the
			 * WordPress metadata tables and made an interactive save unnecessarily
			 * expensive. Stale entries are removed by the daily maintenance task.
			 */
			Update::updateHandlesInfo($wpacuHardcodedInfoToStore);
		}
	}

	/**
	 * No need to keep the information of the hardcoded assets as there are no unload rules set anymore?
	 * Remove the entry from the database, making the `options` table smaller (some hardcoded tags can be large)
	 *
	 * @param $generatedHandle
	 * @param $assetType
	 */
	public static function hardcodedAssetRemoveItsInfo($generatedHandle, $assetType)
    {
    	$optionToUpdate = WPACU_PLUGIN_ID . '_global_data';
	    $globalKey = 'assets_info';

	    $existingListEmpty = array('styles' => array($globalKey => array()), 'scripts' => array($globalKey => array()));
	    $existingListJson = get_option($optionToUpdate);

	    $existingListData = Main::instance()->existingList($existingListJson, $existingListEmpty);
	    $existingList = $existingListData['list'];

	    // $assetType could be 'styles' or 'scripts'
		if (isset($existingList[$assetType][$globalKey][$generatedHandle])) {
			unset($existingList[$assetType][$globalKey][$generatedHandle]);
		}

	    Misc::addUpdateOption($optionToUpdate, wp_json_encode(MiscArray::filterList($existingList)));
    }
}
