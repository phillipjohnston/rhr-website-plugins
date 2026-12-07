<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MainFront;

/**
 *
 */
class AssetsManagerPro
{
    /**
     * @param array $data
     *
     * @return array
     */
    public static function filterTextRulesToShowInCssJsManager($data)
    {
        $pageType = Misc::getVar(
            'post',
            'page_type',
            Misc::getVar('post', 'wpacu_archive_page_type', '')
        );

        if (is_404() || $pageType === '404') {
            $data['page_unload_text'] = __('Unload on this page type (any 404 Not Found URL)', 'wp-asset-clean-up');
            $data['page_load_text']   = __('On this page type (any 404 Not Found URL)', 'wp-asset-clean-up');
        }

        if (is_search() || $pageType === 'search') {
            $data['page_unload_text'] = __('Unload on this page type (any Search Results page)', 'wp-asset-clean-up');
            $data['page_load_text']   = __('On this page type (any Search Results page)', 'wp-asset-clean-up');
        }

        if (is_date() || $pageType === 'date') {
            $data['page_unload_text'] = __('Unload on this page type (any Date Archive page)', 'wp-asset-clean-up');
            $data['page_load_text']   = __('On this page type (any Date Archive page)', 'wp-asset-clean-up');
        }

        // [START] Archive Page
        $wpacuQueriedObjForCustomPostType = MainPro::isCustomPostTypeArchivePage();

        $archiveName = false;

        if (isset($wpacuQueriedObjForCustomPostType->name)) {
            $archiveName = $wpacuQueriedObjForCustomPostType->name;
        } elseif (in_array($pageType, array('archive', 'custom_post_type_archive'), true)) {
            $archiveName = Misc::getVar('post', 'archive_name', Misc::getVar('post', 'archive_post_type'));
        }

        if ($archiveName) {
            $data['page_unload_text'] = __('Unload on this archive page', 'wp-asset-clean-up') . ': `' . $archiveName . '`';
            $data['page_load_text']   = __('On this archive page', 'wp-asset-clean-up') . ': `' . $archiveName . '`';
        }
        // [END] Archive Page

        // [START] Author Archive
        $authorData = array();

        if (is_author()) {
            $userData = get_userdata(get_query_var('author'));
        } elseif ($pageType === 'author') {
            $authorId = Misc::getVar('post', 'author_id');
            $userData = get_userdata($authorId);
        }

        if ( isset($userData->data->user_nicename) && $userData->data->user_nicename ) {
            $authorData = array( 'author_nice_name' => $userData->data->user_nicename );
        }

        if ( ! empty($authorData) ) {
            $data['page_unload_text'] = __('Unload on this author archive page', 'wp-asset-clean-up') . ' / ' . $authorData['author_nice_name'];
            $data['page_load_text']   = __('On this author archive page', 'wp-asset-clean-up') . ' / ' . $authorData['author_nice_name'];
        }
        // [END] Author Archive

        // Check for both front-end, Dashboard view and the printing of the hardcoded assets in the front-end view
        $taxData = false;

        $taxonomy = Misc::getVar('post', 'wpacu_taxonomy', Misc::getVar('post', 'taxonomy', ''));

        if ($termId = Misc::getVar('post', 'tag_id')) {
            $taxData = $taxonomy
                ? get_term((int) $termId, $taxonomy)
                : get_term((int) $termId);
        } elseif ( ! is_admin() && MainFront::isAnyTaxPage() ) {
            global $wp_query;
            $taxData = $wp_query->get_queried_object();
        }

        if ( isset($taxData->taxonomy) && $taxData->taxonomy && $taxData->name ) {
            $data['page_unload_text'] = sprintf(__('Unload on this specific %s taxonomy page', 'wp-asset-clean-up'), $taxData->taxonomy) . ': `' . sanitize_text_field($taxData->name) . '`';
            $data['page_load_text']   = sprintf(__('On this specific %s taxonomy page', 'wp-asset-clean-up'), $taxData->taxonomy) . ': `' . sanitize_text_field($taxData->name) . '`';
        }

        return $data;
    }
}
