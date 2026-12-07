<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\BulkChanges;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\Update;

/**
 *
 * Class BulkChangesPro
 * @package WpAssetCleanUpPro
 */
class BulkChangesPro
{
    /**
     * @var string
     */
    private static $wpacuPostType = 'post';

    /**
     * @var string
     */
    private static $wpacuTaxonomy = 'category';

    /**
     * @var bool
     */
    private static $requestContextInitialized = false;

    /**
     * Read and sanitize the request values only when they are first needed.
     *
     * @return void
     */
    private static function initializeRequestContext()
    {
        if (self::$requestContextInitialized) {
            return;
        }

        self::$wpacuPostType = sanitize_text_field(
            Misc::getVar('request', 'wpacu_post_type', self::$wpacuPostType)
        );

        self::$wpacuTaxonomy = sanitize_text_field(
            Misc::getVar('request', 'wpacu_taxonomy', self::$wpacuTaxonomy)
        );

        self::$requestContextInitialized = true;
    }

    /**
     * @param array       $values
     * @param BulkChanges $bulkChanges
     *
     * @return array
     */
    public static function filterGetCount($values, BulkChanges $bulkChanges)
    {
        if ($bulkChanges->wpacuFor === 'post_types' && strpos($bulkChanges->wpacuPostType, 'wpacu_custom_post_type_archive') !== false) {
            // For the archive page (if any available) and its pagination (e.g. /news/, /news/page/1/)
            $fetchStr = str_replace('wpacu_custom_post_type_archive_', 'custom_post_type_archive_', $bulkChanges->wpacuPostType);
            $values = Main::instance()->getBulkUnload($fetchStr);
        }

        if ($bulkChanges->wpacuFor === 'taxonomies') {
            self::initializeRequestContext();

            $values = Main::instance()->getBulkUnload('taxonomy', self::$wpacuTaxonomy);
        } elseif ($bulkChanges->wpacuFor === 'authors') {
            $values = Main::instance()->getBulkUnload('author');
        } elseif ($bulkChanges->wpacuFor === 'search_results') {
            $values = Main::instance()->getBulkUnload('search');
        } elseif ($bulkChanges->wpacuFor === 'dates') {
            $values = Main::instance()->getBulkUnload('date');
        } elseif ($bulkChanges->wpacuFor === '404_not_found') {
            $values = Main::instance()->getBulkUnload('404');
        }

        return $values;
    }

    /**
     * @param array       $data
     * @param BulkChanges $bulkChanges
     *
     * @return array
     */
    public static function filterPageBulkUnloadsData($data, BulkChanges $bulkChanges)
    {
        if (Misc::getVar('get', 'wpacu_bulk_menu_tab') === 'regex_unloads') {
            /*
             * RegEx Unloads (from v1.1.5.0 - Pro feature)
             * e.g. "Unload it for URLs with request URI matching this RegEx"
            */
            $data['values'] = MainPro::getRegExRules('unloads');
        } elseif(Misc::getVar('get', 'wpacu_bulk_menu_tab') === 'regex_load_exceptions') {
            /*
             * RegEx Load Exceptions (from v1.1.5.0 - Pro feature)
             * Only relevant when is used together with a bulk unload such as: unload site-wide, unload on all post types, etc.
             * e.g. "Load it for URLs with request URI matching this RegEx"
            */
            $data['values'] = MainPro::getRegExRules('load_exceptions');
        }

        return $data;
    }

    /**
     * @param array       $data
     * @param BulkChanges $bulkChanges
     *
     * @return array
     */
    public static function filterPageBulkUnloadsCommonData($data, BulkChanges $bulkChanges)
    {
        if ( $bulkChanges->wpacuFor === 'taxonomies' ) {
            self::initializeRequestContext();

            $data['taxonomy'] = self::$wpacuTaxonomy;

            // Get All Public Taxonomies List
            $postTypes                = get_taxonomies( array( 'public' => true ) );
            $data['taxonomies_list'] = self::filterTaxonomiesList( $postTypes );
        }

        return $data;
    }

    /**
     * @param $taxonomies
     *
     * @return mixed
     */
    public static function filterTaxonomiesList($taxonomies)
    {
        foreach ($taxonomies as $taxonomyKey => $taxonomyValue) {
            if ($taxonomyKey === 'category') {
                $taxonomies[$taxonomyKey] = 'category (Location: Posts &#10230; Categories)';
            }

            if ($taxonomyKey === 'post_tag') {
                $taxonomies[$taxonomyKey] = 'post_tag (Location: Posts &#10230; Tags)';
            }

            if ($taxonomyKey === 'download_category') {
                $taxonomies[$taxonomyKey] = 'download_category (Location: Downloads &#10230; Categories)';
            }

            if ($taxonomyKey === 'download_tag') {
                $taxonomies[$taxonomyKey] = 'download_tag (Location: Downloads &#10230; Tags)';
            }
        }

        return $taxonomies;
    }

    /**
     * @param BulkChanges $bulkChanges
     * @param Update      $wpacuUpdate
     *
     * @return void
     */
    public static function update(BulkChanges $bulkChanges, Update $wpacuUpdate)
    {
        self::initializeRequestContext();

        self::$wpacuPostType = $bulkChanges->wpacuPostType;

        // 'Custom Post Type Archive Page' or 'Custom Post Type Singular Page'
        $isCustomPostTypeArchivePageRequest = (strpos($bulkChanges->wpacuPostType, 'wpacu_custom_post_type_archive_') !== false);

        if ($bulkChanges->wpacuFor === 'post_types' && $isCustomPostTypeArchivePageRequest) {
            $targetCustomPostTypeKey = str_replace('wpacu_custom_post_type_archive_', 'custom_post_type_archive_', $bulkChanges->wpacuPostType);

            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), $targetCustomPostTypeKey, '', 'post');

            if ( $removed ) {
                add_action( 'wpacu_admin_notices', array(__CLASS__, 'noticeArchivePostTypesRemoved') );
            }
        }

        if ($bulkChanges->wpacuFor === 'taxonomies') {
            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), 'taxonomy', self::$wpacuTaxonomy, 'post');

            if ($removed) {
                add_action('wpacu_admin_notices', array(__CLASS__, 'noticeTaxonomiesRemoved'));
            }
        }

        if ($bulkChanges->wpacuFor === 'authors') {
            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), 'author', 'all', 'post');

            if ($removed) {
                add_action('wpacu_admin_notices', array(__CLASS__, 'noticeAuthorsRemoved'));
            }
        }

        if ($bulkChanges->wpacuFor === 'search_results') {
            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), 'search', '', 'post');

            if ($removed) {
                add_action('wpacu_admin_notices', array(__CLASS__, 'noticeSearchResultsRemoved'));
            }
        }

        if ($bulkChanges->wpacuFor === 'dates') {
            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), 'date', '', 'post');

            if ($removed) {
                add_action('wpacu_admin_notices', array(__CLASS__, 'noticeDatesRemoved'));
            }
        }

        if ($bulkChanges->wpacuFor === '404_not_found') {
            $removed = $wpacuUpdate->removeBulkUnloads(array(), array(), '404', '', 'post');

            if ($removed) {
                add_action('wpacu_admin_notices', array(__CLASS__, 'notice404Removed'));
            }
        }
    }

    /**
     *
     */
    public static function noticeArchivePostTypesRemoved()
    {
        self::initializeRequestContext();

        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p><span class="dashicons dashicons-yes"></span>
                <?php
                echo sprintf(
                    __('The unload rule for the chosen styles/scripts were removed from the archive page of <strong><u>%s</u></strong> custom post type and they will now load again, unless you have other rules that would prevent them from loading.', 'wp-asset-clean-up-pro'),
                    str_replace('wpacu_custom_post_type_archive_', '', self::$wpacuPostType)
                );
                ?>
            </p>
        </div>
        <?php
    }

    /**
     *
     */
    public static function noticeTaxonomiesRemoved()
    {
        self::initializeRequestContext();

        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p><span class="dashicons dashicons-yes"></span> The selected styles/scripts were removed from the unload list for <strong><u><?php echo esc_html(self::$wpacuTaxonomy); ?></u></strong>
                taxonomy type, and they will now load again, unless you have other rules that would prevent them from loading.</p>
        </div>
        <?php
    }

    /**
     *
     */
    public static function noticeAuthorsRemoved()
    {
        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p><span class="dashicons dashicons-yes"></span> The selected styles/scripts were removed from the unload list for all <strong>Author</strong> pages, and they will now load again, unless you have other rules that would prevent them from loading.</p>
        </div>
        <?php
    }

    /**
     *
     */
    public static function noticeSearchResultsRemoved()
    {
        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p>
                <span class="dashicons dashicons-yes"></span>
                The selected styles/scripts were removed from the unload list for all
                <strong>Search Results</strong> pages, and they will now load again,
                unless you have other rules that would prevent them from loading.
            </p>
        </div>
        <?php
    }

    /**
     *
     */
    public static function noticeDatesRemoved()
    {
        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p><span class="dashicons dashicons-yes"></span> The selected styles/scripts were removed from the unload list for all <strong>Dates</strong> pages (any date), and they will now load again, unless you have other rules that would prevent them from loading.</p>
        </div>
        <?php
    }

    /**
     *
     */
    public static function notice404Removed()
    {
        ?>
        <div class="updated notice wpacu-notice is-dismissible">
            <p><span class="dashicons dashicons-yes"></span> The selected styles/scripts were removed from the unload list for all <strong>404 Not Found</strong> pages (any URL), and they will now load again, unless you have other rules that would prevent them from loading.</p>
        </div>
        <?php
    }
}
