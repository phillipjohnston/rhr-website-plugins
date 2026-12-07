<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUp\Menu;

/** Page-oriented presentation of the existing frontend plugin rules. */
class PluginsManagerPageView
{
    public static function mode()
    {
        if (isset($_GET['wpacu_pm_view']) && in_array($_GET['wpacu_pm_view'], array('plugin', 'page'), true)) {
            return $_GET['wpacu_pm_view'];
        }
        return get_user_meta(get_current_user_id(), self::preferenceKey(), true) === 'page' ? 'page' : 'plugin';
    }

    private static function preferenceKey()
    {
        return 'wpacu_plugins_manager_view_' . get_current_blog_id();
    }

    /**
     * @param array $context Resolved By page selection.
     *
     * @return string|false Source of a full bypass for this particular page.
     */
    public static function pageExclusion($context)
    {
        // A sample URL for a group (e.g. all date archives) cannot stand for every URL in it.
        if (empty($context['valid']) || empty($context['url']) ||
            (empty($context['is_homepage']) && empty($context['post_id']) &&
             ! in_array($context['unload_key'], array('unload_via_tax_term', 'unload_via_author_archive'), true))) {
            return false;
        }

        return assetCleanUpHasNoLoadMatches($context['url'], true);
    }

    public static function savePreference()
    {
        if (!isset($_POST['wpacu_pm_view_choice'])) {
            return;
        }
        if (!PluginsManagerAdmin::currentUserCanViewManager()) {
            wp_die(esc_html__('You cannot manage plugin rules.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
        }
        check_admin_referer('wpacu_plugins_manager_view', 'wpacu_pm_view_nonce');
        $mode = $_POST['wpacu_pm_view_choice'];
        if (!in_array($mode, array('plugin', 'page'), true)) {
            wp_die(esc_html__('Invalid view.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
        }
        update_user_meta(get_current_user_id(), self::preferenceKey(), $mode);
        wp_safe_redirect(self::url(array('wpacu_pm_view'=>$mode)));
        exit;
    }

    public static function url($args = array())
    {
        $base = array('page'=>WPACU_PLUGIN_ID.'_plugins_manager', 'wpacu_sub_page'=>'manage_plugins_front', 'wpacu_pm_view'=>'page');
        foreach (array('wpacu_debug', 'wpacu_no_dash_plugin_unload', 'lang') as $key) {
            if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
                $base[$key] = sanitize_text_field(wp_unslash($_GET[$key]));
            }
        }
        return add_query_arg(array_merge($base, $args), admin_url('admin.php'));
    }

    /**
     * Enqueue the contextual rule editor and its Dashboard navigation helpers.
     *
     * @return void
     */
    public static function enqueueAssets()
    {
        if (isset($_GET['wpacu_sub_page']) && $_GET['wpacu_sub_page'] !== 'manage_plugins_front') {
            return;
        }
        $suffix             = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ? '' : '.min';
        $handle             = WPACU_PLUGIN_ID.'-plugins-manager-by-page';
        $base               = '/assets/admin/plugins-manager/layouts/by-page';
        $autocompleteSearch = isset($_GET['wpacu_for']) && in_array($_GET['wpacu_for'], array('posts', 'pages', 'custom_post_types', 'category', 'tag', 'custom_taxonomies', 'author', 'media_attachment'), true);

        $navigationHandle = WPACU_PLUGIN_ID . '-plugins-manager-context-navigation';
        $navigationBase   = '/assets/admin/plugins-manager/layouts/by-page-navigation';
        wp_enqueue_script($navigationHandle, WPACU_PLUGIN_URL . $navigationBase . $suffix . '.js', array(), filemtime(WPACU_PLUGIN_DIR . $navigationBase . $suffix . '.js'), true);
        $dependencies = $autocompleteSearch ? array('jquery', 'jquery-ui-autocomplete', $navigationHandle) : array($navigationHandle);

        wp_enqueue_style($handle, WPACU_PLUGIN_URL.$base.$suffix.'.css', array(WPACU_PLUGIN_ID.'-plugins-manager-front-layout-common'), filemtime(WPACU_PLUGIN_DIR.$base.$suffix.'.css'));
        wp_enqueue_script($handle, WPACU_PLUGIN_URL.$base.$suffix.'.js', $dependencies, filemtime(WPACU_PLUGIN_DIR.$base.$suffix.'.js'), true);
        if ($autocompleteSearch) {
            wp_enqueue_style(
                \WpAssetCleanUp\OwnAssets::$ownAssets['styles']['autocomplete_search_jquery_ui_custom']['handle'],
                plugins_url(\WpAssetCleanUp\OwnAssets::$ownAssets['styles']['autocomplete_search_jquery_ui_custom']['rel_path'], WPACU_PLUGIN_FILE),
                array(), null
            );
        }
        wp_localize_script($handle, 'wpacuPluginsByPage', self::scriptData());
        if (isset($_GET['wpacu_for']) && in_array($_GET['wpacu_for'], array('custom_taxonomies', 'custom_post_types'), true)) {
            \WpAssetCleanUp\Admin\AssetsManagerAdmin::enqueueCustomTaxonomyPicker();
        }
    }

    /**
     * Return localized labels and authenticated actions used by the rule editor.
     *
     * @return array
     */
    public static function scriptData()
    {
        return array(
            'redirectAction'=>WPACU_PLUGIN_ID.'_plugins_page_redirect_check',
            'redirectNonce'=>wp_create_nonce(WPACU_PLUGIN_ID.'_plugins_page_redirect_check'),
            'rowStateAction'=>WPACU_PLUGIN_ID.'_update_plugins_row_state_in_area',
            'rowStateNonce'=>wp_create_nonce('wpacu_area_update_plugins_row_state_nonce'),
            'rowStateError'=>__('The display state could not be saved. Please try again.', 'wp-asset-clean-up-pro'),
            'listSettingAction'=>WPACU_PLUGIN_ID.'_update_plugin_setting',
            'listSettingNonce'=>wp_create_nonce('wpacu_update_plugin_setting_nonce'),
            'listSaving'=>__('Saving grouping…', 'wp-asset-clean-up-pro'),
            'listSaved'=>__('Grouping saved in Settings.', 'wp-asset-clean-up-pro'),
            'listSaveError'=>__('The grouping could not be saved. Please try again.', 'wp-asset-clean-up-pro'),
            'ajaxUrl'=>admin_url('admin-ajax.php'),
            'nonce'=>wp_create_nonce('wpacu_autocomplete_search_nonce'),
            'action'=>WPACU_PLUGIN_ID.'_autocomplete_search',
            'termAction'=>WPACU_PLUGIN_ID.'_search_taxonomy_terms_for_plugins_manager',
            'termNonce'=>wp_create_nonce(WPACU_PLUGIN_ID.'_search_taxonomy_terms_for_plugins_manager'),
            'enhanced'=>\WpAssetCleanUp\Settings::useEnhancedInputs((new \WpAssetCleanUp\Settings())->getAll()),
            'moreTerms'=>__('More terms match. Refine your search to find a specific term.', 'wp-asset-clean-up-pro'),
            'moreTermsButton'=>__('Show more results', 'wp-asset-clean-up-pro'),
            'searching'=>__('Searching…', 'wp-asset-clean-up-pro'),
            'empty'=>__('No matching entries. Try another title or ID.', 'wp-asset-clean-up-pro'),
            'error'=>__('Search could not be completed. Try again or enter an ID below.', 'wp-asset-clean-up-pro'),
            'unsaved'=>__('You have unsaved plugin rule changes. Leave this page?', 'wp-asset-clean-up-pro'),
            'contextLoading'=>__('Loading your selection…', 'wp-asset-clean-up-pro'),
            'contextError'=>__('The selected view could not be loaded. Your current view and changes have been kept. Please try again.', 'wp-asset-clean-up-pro'),
            'contextUnsavedTitle'=>__('Unsaved plugin rule changes', 'wp-asset-clean-up-pro'),
            'contextUnsaved'=>__('Changing this selection will close the current Plugins Manager view. Your plugin rule changes have not been saved. Stay here and save them first if you want to keep them.', 'wp-asset-clean-up-pro'),
            'contextStay'=>__('Stay in this manager', 'wp-asset-clean-up-pro'),
            'contextContinue'=>__('Continue without saving', 'wp-asset-clean-up-pro'),
            'saving'=>__('Saving changes…', 'wp-asset-clean-up-pro'),
            'changed'=>__('Plugins with unsaved changes: %d', 'wp-asset-clean-up-pro'),
            'optionChanged'=>__('Page option changed', 'wp-asset-clean-up-pro'),
            'saved'=>__('No unsaved changes', 'wp-asset-clean-up-pro')
        );
    }

    /**
     * Checks the server-resolved selected URL without changing the rule context.
     */
    public static function ajaxCheckRedirect()
    {
        if (!PluginsManagerAdmin::currentUserCanViewManager()) {
            wp_send_json_error(array('message'=>__('Access denied.', 'wp-asset-clean-up-pro')), 403);
        }
        check_ajax_referer(WPACU_PLUGIN_ID.'_plugins_page_redirect_check', 'nonce');
        $input = isset($_POST['context']) && is_string($_POST['context']) ? wp_unslash($_POST['context']) : '';
        if (strlen($input) > 4096) { wp_send_json_error(array(), 400); }
        $selection = json_decode($input, true);
        if (!is_array($selection)) { wp_send_json_error(array(), 400); }
        $context = PluginsManagerPageContext::resolve($selection);
        if ((!$context['valid'] && empty($context['diagnostic_only'])) || !$context['url']) {
            wp_send_json_error(array(), 400);
        }
        wp_send_json_success(self::inspectUrlRedirect($context['url']));
    }

    /**
     * Probes a public request. Meaningful redirects are reported, never followed.
     *
     * @param string $url
     * @return array
     */
    public static function inspectUrlRedirect($url)
    {
        $result  = array('status'=>'unverified', 'requested_url'=>$url, 'redirected_url'=>'');
        $current = $url;
        $visited = array();
        for ($hop = 0; $hop < 3; $hop++) {
            if (isset($visited[$current]) || !\WpAssetCleanUp\Admin\MainAdmin::isAllowedAjaxFetchUrl($current)) { return $result; }
            $visited[$current] = true;
            $response = wp_safe_remote_get($current, array('timeout'=>5, 'redirection'=>0, 'limit_response_size'=>1024, 'cookies'=>array()));
            if (is_wp_error($response)) { return $result; }
            $code = (int)wp_remote_retrieve_response_code($response);
            if (!in_array($code, array(301,302,303,307,308), true)) {
                $result['status'] = ($code >= 200 && $code < 300) || $code === 404 ? 'ok' : 'unverified';
                return $result;
            }
            $location = wp_remote_retrieve_header($response, 'location');
            $next     = is_string($location) && $location !== '' ? esc_url_raw(\WP_Http::make_absolute_url($location, $current), array('http','https')) : '';
            if ($next === '') { return $result; }
            if (\WpAssetCleanUp\Admin\MainAdmin::fetchedUrlRedirectedToDifferentLocation($url, $next)) {
                $result['status']         = 'redirect';
                $result['redirected_url'] = $next;
                return $result;
            }
            $current = $next;
        }
        return $result;
    }

    public static function hasUnloadRules($rule)
    {
        foreach (isset($rule['status']) && is_array($rule['status']) ? $rule['status'] : array() as $status) {
            if (is_string($status) && strpos($status, 'unload_') === 0) { return true; }
        }
        return false;
    }

    public static function allowedPaths()
    {
        return array_column(PluginsManagerAdmin::getActivePlugins(true), 'path');
    }

    public static function controlLabel($key, $context)
    {
        $unload = strpos($key, 'unload_') === 0;
        $suffix = substr($key, $unload ? 7 : 5);
        $prefix = $unload ? __('Unload', 'wp-asset-clean-up-pro').' ' : '';
        if ($suffix === 'home_page' && !empty($context['is_homepage'])) {
            return $unload ? __('Unload on this homepage', 'wp-asset-clean-up-pro') : __('On this homepage', 'wp-asset-clean-up-pro');
        }
        if ($suffix === 'via_author_archive') {
            $label = $unload ? __('Unload on this author archive page', 'wp-asset-clean-up-pro') : __('On this author archive page', 'wp-asset-clean-up-pro');
            return $label . (!empty($context['author_slug']) ? ' / ' . $context['author_slug'] : '');
        }
        if ($suffix === 'via_archive' && $context['archive_type'] === 'search') {
            return $unload
                ? __('Unload on this page type (any Search Results page)', 'wp-asset-clean-up-pro')
                : __('On this page type (any Search Results page)', 'wp-asset-clean-up-pro');
        }
        if ($suffix === 'via_archive' && $context['archive_type'] === 'author') {
            return $unload ? __('Unload on All Author Archive Pages', 'wp-asset-clean-up-pro') : __('On All Author Archive Pages', 'wp-asset-clean-up-pro');
        }
        if ($suffix === 'via_post_type') {
            switch ($context['post_type']) {
                case 'page':
                    return $unload
                        ? __('Unload this plugin on all WordPress pages', 'wp-asset-clean-up-pro')
                        : __('On all WordPress pages', 'wp-asset-clean-up-pro');
                case 'post':
                    return $unload
                        ? __('Unload this plugin on all blog posts', 'wp-asset-clean-up-pro')
                        : __('On all blog posts', 'wp-asset-clean-up-pro');
                case 'product':
                    return $unload
                        ? __('Unload this plugin on all product pages', 'wp-asset-clean-up-pro')
                        : __('On all product pages', 'wp-asset-clean-up-pro');
                default:
                    $postTypeObject = get_post_type_object($context['post_type']);
                    $postTypeLabel  = $postTypeObject && !empty($postTypeObject->labels->name)
                        ? $postTypeObject->labels->name
                        : $context['post_type'];

                    return sprintf(
                        $unload
                            ? __('Unload this plugin on all %1$s ("%2$s" post type)', 'wp-asset-clean-up-pro')
                            : __('On all %1$s ("%2$s" post type)', 'wp-asset-clean-up-pro'),
                        $postTypeLabel,
                        $context['post_type']
                    );
            }
        }
        if ($key === 'unload_via_tax') {
            return sprintf(__('Unload plugin on all pages of "%s" taxonomy type', 'wp-asset-clean-up-pro'), $context['taxonomy']);
        }
        if ($suffix === 'via_tax_term' && isset($context['term_name']) && $context['term_name'] !== '') {
            return sprintf($unload
                ? __('Unload on this specific %s taxonomy page', 'wp-asset-clean-up-pro')
                : __('On this specific %s taxonomy page', 'wp-asset-clean-up-pro'), $context['taxonomy'])
                . ': `' . sanitize_text_field($context['term_name']) . '`';
        }
        if ($suffix === 'via_archive' && strpos($context['archive_type'], 'custom_post_type_archive_') === 0) {
            return sprintf($unload
                ? __('Unload on this archive page: `%s`', 'wp-asset-clean-up-pro')
                : __('On this archive page: `%s`', 'wp-asset-clean-up-pro'),
                substr($context['archive_type'], strlen('custom_post_type_archive_')));
        }
        if ($suffix === 'via_archive' && $context['archive_type'] === 'date') {
            return $unload
                ? __('Unload on all date archive pages', 'wp-asset-clean-up-pro')
                : __('On all date archive pages', 'wp-asset-clean-up-pro');
        }
        if ($suffix === 'via_post_tax') {
            switch ($context['post_type']) {
                case 'page':
                    return $unload
                        ? __('Unload this plugin on all WordPress pages assigned to any term in these taxonomies', 'wp-asset-clean-up-pro')
                        : __('On all WordPress pages assigned to any term in these taxonomies', 'wp-asset-clean-up-pro');
                case 'post':
                    return $unload
                        ? __('Unload this plugin on all blog posts assigned to any term in these taxonomies', 'wp-asset-clean-up-pro')
                        : __('On all blog posts assigned to any term in these taxonomies', 'wp-asset-clean-up-pro');
                case 'product':
                    return $unload
                        ? __('Unload this plugin on all product pages assigned to any term in these taxonomies', 'wp-asset-clean-up-pro')
                        : __('On all product pages assigned to any term in these taxonomies', 'wp-asset-clean-up-pro');
                default:
                    $postTypeObject = get_post_type_object($context['post_type']);
                    $postTypeLabel  = $postTypeObject && !empty($postTypeObject->labels->name)
                        ? $postTypeObject->labels->name
                        : $context['post_type'];

                    return sprintf($unload
                        ? __('Unload this plugin on all %1$s ("%2$s" post type) assigned to any term in these taxonomies', 'wp-asset-clean-up-pro')
                        : __('On all %1$s ("%2$s" post type) assigned to any term in these taxonomies', 'wp-asset-clean-up-pro'),
                        $postTypeLabel,
                        $context['post_type']
                    );
            }
        }
        if ($key === $context[$unload ? 'unload_key' : 'load_key']) {
            $label = $context['selection']['wpacu_scope'] === 'all'
                ? sprintf(__('on %s', 'wp-asset-clean-up-pro'), $context['label'])
                : __('on this page', 'wp-asset-clean-up-pro');
        } else {
            $labels = array(
                'site_wide'=>__('site-wide • everywhere', 'wp-asset-clean-up-pro'),
                'home_page'=>__('on the homepage', 'wp-asset-clean-up-pro'),
                'via_tax'=>sprintf(__('on all "%s" taxonomy archives', 'wp-asset-clean-up-pro'), $context['taxonomy']),
                'via_archive'=>__('on all author archives', 'wp-asset-clean-up-pro')
            );
            $label = isset($labels[$suffix]) ? $labels[$suffix] : '';
        }
        $conditional = array(
            'via_post_tax_term'=>__('on pages with any of these taxonomy terms', 'wp-asset-clean-up-pro'),
            'via_regex'=>__('if the request URI matches any of these rules', 'wp-asset-clean-up-pro'),
            'logged_in'=>__('if the user is logged in', 'wp-asset-clean-up-pro'),
            'logged_in_via_role'=>__('if the logged-in user has any of these roles', 'wp-asset-clean-up-pro')
        );
        if (isset($conditional[$suffix])) { $label = $conditional[$suffix]; }
        if ($suffix === 'via_post_tax_term') {
            switch ($context['post_type']) {
                case 'page':
                    return $unload
                        ? __('Unload this plugin on all WordPress pages assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro')
                        : __('On all WordPress pages assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro');
                case 'post':
                    return $unload
                        ? __('Unload this plugin on all blog posts assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro')
                        : __('On all blog posts assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro');
                case 'product':
                    return $unload
                        ? __('Unload this plugin on all product pages assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro')
                        : __('On all product pages assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro');
                default:
                    $postTypeObject = get_post_type_object($context['post_type']);
                    $postTypeLabel  = $postTypeObject && !empty($postTypeObject->labels->name)
                        ? $postTypeObject->labels->name
                        : $context['post_type'];

                    return sprintf($unload
                        ? __('Unload this plugin on all %1$s ("%2$s" post type) assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro')
                        : __('On all %1$s ("%2$s" post type) assigned to any of these specific taxonomy terms', 'wp-asset-clean-up-pro'),
                        $postTypeLabel,
                        $context['post_type']
                    );
            }
        }
        return ucfirst($prefix.$label);
    }

    /** Group the bounded initial list and saved terms using the existing taxonomy tree builder. */
    public static function termOptions($selected, $postType = '')
    {
        static $optionsByPostType = array();
        $taxonomies = get_taxonomies(array('public'=>true, 'show_ui'=>true));
        if ($postType !== '') { $taxonomies = array_intersect($taxonomies, get_object_taxonomies($postType)); }
        if (!isset($optionsByPostType[$postType])) {
            $optionsByPostType[$postType] = array();
            $terms = $taxonomies ? get_terms(array('taxonomy'=>array_values($taxonomies), 'hide_empty'=>false, 'number'=>200)) : array();
            if (!is_wp_error($terms)) {
                foreach ($terms as $term) { $optionsByPostType[$postType][$term->term_taxonomy_id] = $term; }
            }
        }
        $result = $optionsByPostType[$postType];
        $missing = array();
        foreach ((array)$selected as $id) {
            if (isset($result[$id])) { continue; }
            $term = get_term_by('term_taxonomy_id', (int)$id);
            if ($term && ! is_wp_error($term)) { $result[$id] = $term; }
            else { $missing[$id] = array('name'=>sprintf(__('Term ID: %d', 'wp-asset-clean-up-pro'), $id), 'depth'=>0, 'count'=>null); }
        }
        $groups = array();
        foreach ($result as $term) {
            $taxonomy = $term->taxonomy;
            if (!isset($groups[$taxonomy])) {
                $object = get_taxonomy($taxonomy);
                $label = ($object ? $object->labels->name : $taxonomy).' ('.$taxonomy.')';
                if ($postType !== '' && !in_array($taxonomy, $taxonomies, true)) {
                    $label = sprintf(__('Previously saved: %s (outside this post type)', 'wp-asset-clean-up-pro'), $label);
                }
                $groups[$taxonomy] = array('label'=>$label, 'terms'=>array());
            }
            $groups[$taxonomy]['terms'][] = $term;
        }
        foreach ($groups as $taxonomy => &$group) {
            $group['terms'] = PluginsManagerAdminPro::prepareTaxonomyTermsForDd($group['terms'], is_taxonomy_hierarchical($taxonomy));
        }
        unset($group);
        PluginsManagerAdminPro::sortTaxonomyGroups($groups);
        if ($missing) { $groups[''] = array('label'=>__('Unavailable terms', 'wp-asset-clean-up-pro'), 'terms'=>$missing); }
        return $groups;
    }

    /**
     * Explain saved matching scopes without pretending to simulate a visitor request.
     *
     * @param array $rule
     * @param array $context
     *
     * @return array
     */
    public static function otherRules($rule, $context)
    {
        $matches = array();
        $scopes = array('site_wide'=>array(null, __('Site-wide', 'wp-asset-clean-up-pro')));
        if ($context['is_homepage']) {
            $scopes['home_page'] = array(null, __('Homepage', 'wp-asset-clean-up-pro'));
        }
        if ($context['post_type']) {
            $scopes['via_post_type'] = array(array($context['post_type']), __('Post type', 'wp-asset-clean-up-pro'));
        }
        if ($context['post_id']) {
            $scopes['via_post'] = array(PluginsManagerPageContext::postIds($context['post_id']), __('Selected page', 'wp-asset-clean-up-pro'));

            // The provider may be unloaded, so use the same registry-independent assignments as MU.
            if ($context['post_type'] && function_exists('wpacuGetPostTaxonomyScopeValuesEarly')) {
                $scopes['via_post_tax'] = array(
                    wpacuGetPostTaxonomyScopeValuesEarly($context['post_id'], $context['post_type']),
                    __('Taxonomies assigned to this page', 'wp-asset-clean-up-pro')
                );
            }
        }
        if ($context['term_taxonomy_ids']) {
            $scopes['via_post_tax_term'] = array($context['term_taxonomy_ids'], __('Terms assigned to this page', 'wp-asset-clean-up-pro'));
        }
        if ($context['taxonomy']) {
            $scopes['via_tax'] = array(array(PluginsManagerPageRules::taxonomyValue($context['taxonomy'])), __('Taxonomy archives', 'wp-asset-clean-up-pro'));
        }
        if ($context['archive_type']) {
            $scopes['via_archive'] = array(array($context['archive_type']), __('Archive type', 'wp-asset-clean-up-pro'));
        }
        foreach (array('unload', 'load') as $action) {
            foreach ($scopes as $suffix=>$scope) {
                $key = $action.'_'.$suffix;
                if ($key !== $context[$action.'_key'] && PluginsManagerPageRules::isSelected($rule, $key, $scope[0])) {
                    $matches[$key] = sprintf($action === 'load' ? __('Load exception: %s', 'wp-asset-clean-up-pro') : __('Unload rule: %s', 'wp-asset-clean-up-pro'), $scope[1]);
                }
            }
        }
        $status = PluginsManagerPageRules::statuses($rule);
        foreach (array('via_regex'=>__('URL / RegEx', 'wp-asset-clean-up-pro'), 'logged_in'=>__('Logged-in visitors', 'wp-asset-clean-up-pro'), 'logged_in_via_role'=>__('User roles', 'wp-asset-clean-up-pro')) as $suffix=>$label) {
            foreach (array('unload', 'load') as $action) {
                $key = $action.'_'.$suffix;
                if (in_array($key, $status, true) || !empty($rule[$key]['enable'])) {
                    $matches[$key] = sprintf($action === 'load' ? __('Conditional load exception: %s', 'wp-asset-clean-up-pro') : __('Conditional unload rule: %s', 'wp-asset-clean-up-pro'), $label);
                }
            }
        }
        return $matches;
    }
}
