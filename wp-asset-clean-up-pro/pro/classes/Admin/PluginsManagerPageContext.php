<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\MetaBoxes;

/** Resolve a Dashboard selection into the existing Plugins Manager rule scope. */
class PluginsManagerPageContext
{
    /**
     * Adapt the MU runtime's detection to the existing By page form, without another URL parser.
     *
     * @return array
     */
    public static function fromCurrentRequest()
    {
        $uri       = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $uri       = function_exists('wpacuPluginManagerRequestUri') ? wpacuPluginManagerRequestUri($uri) : $uri;
        $rules     = wpacuGetGlobalData();
        $selection = self::selection(array());

        if (wpacuIsHomePageUrl($uri)) {
            return self::resolve($selection);
        }

        $type     = wpacuUrlToPageType($uri);
        $singular = wpacuGetCurrentSingularRequestContextForPluginRules($rules, $uri);
        $taxonomy = wpacuGetCurrentTaxonomyTermContextForPluginRules($rules, $uri);
        $archive  = wpacuGetCurrentPostTypeArchiveContextForPluginRules($rules, $uri);
        $author   = wpacuGetCurrentAuthorArchiveUserIdForPluginRules($rules, $uri);

        if ( ! empty($taxonomy['term_taxonomy_id']) ) {
            $term = wpacuGetTaxonomyTermDataByTermTaxonomyId((int)$taxonomy['term_taxonomy_id']);

            if ($term) {
                $type = array('is_taxonomy' => true, 'page_type' => $term['taxonomy'], 'ID' => $term['term_id']);
            }
        } elseif ( ! empty($archive) ) {
            $type = $archive;
        } elseif ($author) {
            $type = array('is_archive_type' => true, 'page_type' => 'author');
        }

        // The completed WP query also covers first-use contexts with no MU rule map yet.
        if (empty($type) && (is_category() || is_tag() || is_tax())) {
            $term = get_queried_object();
            $type = array('is_taxonomy' => true, 'page_type' => $term->taxonomy, 'ID' => $term->term_id);
        } elseif (empty($type) && is_post_type_archive()) {
            $object = get_queried_object();
            $type   = array('is_archive_type' => true, 'page_type' => 'custom_post_type_archive_' . $object->name);
        } elseif (empty($type) && is_author()) {
            $author = get_queried_object_id();
            $type   = array('is_archive_type' => true, 'page_type' => 'author');
        }

        if ( ! empty($type['is_taxonomy']) ) {
            $tax = $type['page_type'];

            $selection['wpacu_for']       = $tax === 'category' ? 'category' : ($tax === 'post_tag' ? 'tag' : 'custom_taxonomies');
            $selection['wpacu_taxonomy']  = $tax;
            $selection['wpacu_target_id'] = (string)$type['ID'];
        } elseif ( ! empty($type['is_archive_type']) ) {
            $kind = $type['page_type'];

            if (strpos($kind, 'custom_post_type_archive_') === 0) {
                $selection['wpacu_for']       = 'custom_post_types';
                $selection['wpacu_post_type'] = substr($kind, strlen('custom_post_type_archive_'));
                $selection['wpacu_scope']     = 'archive';
            } elseif ($kind === 'author' && $author) {
                $selection['wpacu_for']       = 'author';
                $selection['wpacu_target_id'] = (string)$author;
            } elseif (in_array($kind, array('search', 'date'), true)) {
                $selection['wpacu_for'] = $kind;
            } else {
                $selection['wpacu_for'] = '';
            }
        } else {
            $postId = ! empty($singular['post_id']) ? (int)$singular['post_id'] : (! empty($type['ID']) ? (int)$type['ID'] : 0);

            // A first rule may not have MU metadata yet. Reuse WordPress's completed query.
            if ( ! $postId && is_singular() ) {
                $postId = get_queried_object_id();
            }

            if ($postId) {
                $postType = get_post_type($postId);

                $selection['wpacu_for']       = $postType === 'post'
                    ? 'posts'
                    : ($postType === 'page' ? 'pages' : ($postType === 'attachment' ? 'media_attachment' : 'custom_post_types'));
                $selection['wpacu_post_type'] = $postType;
                $selection['wpacu_target_id'] = (string)$postId;
            } elseif (is_search()) {
                $selection['wpacu_for'] = 'search';
            } elseif (is_date()) {
                $selection['wpacu_for'] = 'date';
            } elseif (is_home() && get_option('page_for_posts')) {
                $selection['wpacu_for']       = 'pages';
                $selection['wpacu_target_id'] = (string)get_option('page_for_posts');
            } else {
                $selection['wpacu_for'] = '';
            }
        }

        $context = self::resolve($selection);

        // MU can unload the very plugin registering this public type. Its stored
        // runtime context still identifies the page even when WP now returns 404.
        // Only adapt server-detected contexts; posted selections still use resolve().
        if ( ! $context['valid'] && ! empty($singular['post_id'])
            && ($post = get_post((int)$singular['post_id'])) && $post->post_status === 'publish'
            && ! post_type_exists($post->post_type) ) {
            $context['post_id']           = (int)$post->ID;
            $context['post_type']         = $post->post_type;
            $context['term_taxonomy_ids'] = wpacuGetPostTermTaxonomyIdsEarly($post->ID);
            $context['label']             = $post->post_title;
            $context['values']            = self::postIds($post->ID);
            $context['unload_key']        = 'unload_via_post';
            $context['load_key']          = 'load_via_post';
            $context['valid']             = true;
            $context['provider_unloaded'] = true;
        } elseif ( ! $context['valid'] && ! empty($taxonomy['term_taxonomy_id'])
            && ! empty($term['taxonomy']) && ! taxonomy_exists($term['taxonomy']) ) {
            $context['taxonomy']          = $term['taxonomy'];
            $context['label']             = $term['term_name'];
            $context['term_name']         = $term['term_name'];
            $context['values']            = self::termIds($taxonomy['term_taxonomy_id']);
            $context['unload_key']        = 'unload_via_tax_term';
            $context['load_key']          = 'load_via_tax_term';
            $context['valid']             = true;
            $context['provider_unloaded'] = true;
        } elseif ( ! $context['valid'] && ! empty($archive['post_type'])
            && ! post_type_exists($archive['post_type']) ) {
            $context['archive_type']      = $archive['page_type'];
            $context['label']             = $archive['post_type'] . ' — ' . __('archive', 'wp-asset-clean-up-pro');
            $context['values']            = array($archive['page_type']);
            $context['unload_key']        = 'unload_via_archive';
            $context['load_key']          = 'load_via_archive';
            $context['valid']             = true;
            $context['provider_unloaded'] = true;
        }

        if ($context['valid']) {
            $context['error'] = '';

            // The displayed page address excludes editor-only navigation parameters.
            $pageUrl        = explode('#', \WpAssetCleanUp\Misc::getCurrentPageUrl(false), 2);
            $context['url'] = function_exists('wpacuPluginManagerRequestUri') ? wpacuPluginManagerRequestUri($pageUrl[0]) : $pageUrl[0];
        }

        if ( ! $context['valid'] ) {
            $context['error'] = __('This page could not be matched to a supported plugin-rule context. Open Plugins Manager in the Dashboard to manage URL rules.', 'wp-asset-clean-up-pro');
        }

        return $context;
    }

    /**
     * @return array
     */
    public static function tabs()
    {
        return array(
            'homepage'          => __('Homepage', 'wp-asset-clean-up-pro'),
            'posts'             => __('Posts', 'wp-asset-clean-up-pro'),
            'pages'             => __('Pages', 'wp-asset-clean-up-pro'),
            'custom_post_types' => __('Custom Post Types', 'wp-asset-clean-up-pro'),
            'media_attachment'  => __('Media', 'wp-asset-clean-up-pro'),
            'category'          => __('Category', 'wp-asset-clean-up-pro'),
            'tag'               => __('Tag', 'wp-asset-clean-up-pro'),
            'custom_taxonomies' => __('Custom Taxonomy', 'wp-asset-clean-up-pro'),
            'author'            => __('Author', 'wp-asset-clean-up-pro'),
            'search'            => __('Search', 'wp-asset-clean-up-pro'),
            'date'              => __('Date', 'wp-asset-clean-up-pro'),
            '404_not_found'     => __('404 Not Found', 'wp-asset-clean-up-pro')
        );
    }

    /**
     * @param array $request
     *
     * @return array
     */
    public static function selection($request)
    {
        $out = array(
            'wpacu_for'       => 'homepage',
            'wpacu_scope'     => 'specific',
            'wpacu_target_id' => '',
            'wpacu_post_type' => '',
            'wpacu_taxonomy'  => ''
        );

        foreach ($out as $key => $default) {
            if (isset($request[$key]) && is_scalar($request[$key])) {
                $out[$key] = sanitize_text_field(wp_unslash((string)$request[$key]));
            }
        }

        return $out;
    }

    /**
     * @param array $request
     * @param int   $editablePostId
     *
     * @return array
     */
    public static function resolve($request, $editablePostId = 0)
    {
        $s = self::selection($request);
        $c = array(
            'selection'         => $s,
            'valid'             => false,
            'needs_selection'   => false,
            'error'             => '',
            'label'             => '',
            'url'               => '',
            'search_type'       => '',
            'search_value'      => '',
            'values'            => null,
            'is_homepage'       => false,
            'post_type'         => '',
            'taxonomy'          => '',
            'term_name'         => '',
            'post_id'           => 0,
            'term_taxonomy_ids' => array(),
            'archive_type'      => '',
            'author_id'         => 0,
            'choices'           => array()
        );

        foreach (array_keys($s) as $key) {
            if ( isset($request[$key]) && ! is_scalar($request[$key]) ) {
                $c['error'] = __('Choose a valid page type and scope.', 'wp-asset-clean-up-pro');

                return $c;
            }
        }

        if ( ! isset(self::tabs()[$s['wpacu_for']]) || ! in_array($s['wpacu_scope'], array('specific', 'all', 'archive'), true) ) {
            $c['error'] = __('Choose a valid page type and scope.', 'wp-asset-clean-up-pro');

            return $c;
        }

        $tab = $s['wpacu_for'];

        if ($tab === '404_not_found') {
            // 404 is known only after plugins have loaded; never expose a false unload scope.
            $c['diagnostic_only'] = true;
            $c['label']           = __('404 Not Found', 'wp-asset-clean-up-pro');
            $c['url']             = \WpAssetCleanUp\Admin\AssetsManagerAdmin::get404TestUrl(false);

            return $c;
        }

        $id     = ctype_digit($s['wpacu_target_id']) ? (int)$s['wpacu_target_id'] : 0;
        $suffix = '';

        if ($tab === 'homepage') {
            $suffix           = 'home_page';
            $c['is_homepage'] = true;
            $c['label']       = __('Homepage', 'wp-asset-clean-up-pro');
            $c['url']         = home_url('/');

            if (get_option('show_on_front') === 'page') {
                $c['post_id'] = (int)get_option('page_on_front');
            }
        } elseif (in_array($tab, array('posts', 'pages', 'custom_post_types', 'media_attachment'), true)) {
            $type = $tab === 'posts'
                ? 'post'
                : ($tab === 'pages' ? 'page' : ($tab === 'media_attachment' ? 'attachment' : $s['wpacu_post_type']));

            if ($tab === 'custom_post_types') {
                if ($s['wpacu_scope'] === 'archive') {
                    foreach (\WpAssetCleanUp\Admin\AssetsManagerAdmin::getCustomPostTypeArchives() as $key => $archive) {
                        $c['choices'][$key] = $archive['label'];
                    }

                    if ( ! $c['choices'] ) {
                        $c['error'] = __('No public custom post type archive is available on this website.', 'wp-asset-clean-up-pro');

                        return $c;
                    }
                } else {
                    foreach (get_post_types(array('public' => true), 'objects') as $key => $object) {
                        if ( ! in_array($key, array('post', 'page', 'attachment'), true) ) {
                            $c['choices'][$key] = $object->labels->name;
                        }
                    }
                }

                $postTypeCounts = array();

                foreach ($c['choices'] as $key => $label) {
                    $counts               = wp_count_posts($key, 'readable');
                    $postTypeCounts[$key] = (isset($counts->publish) ? (int)$counts->publish : 0)
                        + (isset($counts->private) ? (int)$counts->private : 0);
                }

                $choiceLabels = $c['choices'];

                uksort($c['choices'], function ($first, $second) use ($postTypeCounts, $choiceLabels) {
                    $firstEmpty  = $postTypeCounts[$first] < 1;
                    $secondEmpty = $postTypeCounts[$second] < 1;

                    if ($firstEmpty !== $secondEmpty) {
                        return $firstEmpty ? 1 : -1;
                    }

                    $order = strcasecmp(wp_strip_all_tags($choiceLabels[$first]), wp_strip_all_tags($choiceLabels[$second]));

                    return $order !== 0 ? $order : strcmp($first, $second);
                });

                $c['post_type_counts'] = $postTypeCounts;

                if ($type === '' && $c['choices']) {
                    $keys = array_keys($c['choices']);
                    $type = $keys[0];
                }

                $c['selection']['wpacu_post_type'] = $type;
            }

            $object = get_post_type_object($type);

            if ( ! $object || ! $object->public || ($tab === 'custom_post_types' && ! isset($c['choices'][$type])) ) {
                $c['error'] = __('No matching public post type is available.', 'wp-asset-clean-up-pro');

                return $c;
            }

            if ($type === 'attachment' && MetaBoxes::isMediaWithPermalinkDeactivated()) {
                $c['error'] = __('Attachment pages are disabled on this website.', 'wp-asset-clean-up-pro');

                return $c;
            }

            $c['post_type']    = $type;
            $c['search_type']  = 'post_type';
            $c['search_value'] = $type;

            if ($s['wpacu_scope'] === 'archive') {
                $url = get_post_type_archive_link($type);

                if ( $tab !== 'custom_post_types' || ! $url ) {
                    $c['error'] = __('This post type has no public archive.', 'wp-asset-clean-up-pro');

                    return $c;
                }

                $suffix            = 'via_archive';
                $c['archive_type'] = 'custom_post_type_archive_' . $type;
                $c['values']       = array($c['archive_type']);
                $c['url']          = $url;
                $c['label']        = $object->labels->name . ' — ' . __('archive', 'wp-asset-clean-up-pro');
                $c['post_type']    = '';
            } elseif ($s['wpacu_scope'] === 'all') {
                $suffix      = 'via_post_type';
                $c['values'] = array($type);
                $c['label']  = sprintf(__('All %s', 'wp-asset-clean-up-pro'), $object->labels->name);
            } elseif ( ! $id ) {
                $c['needs_selection'] = true;

                return $c;
            } else {
                $post     = get_post($id);
                $editable = $editablePostId === $id && current_user_can('edit_post', $id)
                    && $post && ! in_array($post->post_status, array('trash'), true);

                if ( ! $post || $post->post_type !== $type
                    || (! $editable && ! in_array($post->post_status, array('publish', 'private', 'inherit'), true))
                    || ! current_user_can('read_post', $id) ) {
                    $c['error'] = __('The selected entry is unavailable or cannot be managed.', 'wp-asset-clean-up-pro');

                    return $c;
                }

                $suffix           = 'via_post';
                $c['post_id']     = $id;
                $c['label']       = get_the_title($id) ?: __('(no title)', 'wp-asset-clean-up-pro');
                $c['url']         = get_permalink($id);
                $c['values']      = self::postIds($id);
                $c['is_homepage'] = get_option('show_on_front') === 'page' && (int)get_option('page_on_front') === $id;
            }
        } elseif (in_array($tab, array('category', 'tag', 'custom_taxonomies'), true)) {
            $tax = $tab === 'category' ? 'category' : ($tab === 'tag' ? 'post_tag' : $s['wpacu_taxonomy']);

            if ($tab === 'custom_taxonomies') {
                $c['taxonomy_counts'] = array();

                foreach (\WpAssetCleanUp\Admin\AssetsManagerAdmin::getCustomTaxonomiesWithTerms(true) as $key => $taxonomyData) {
                    $c['choices'][$key]         = $taxonomyData['label'];
                    $c['taxonomy_counts'][$key] = $taxonomyData['count'];
                }

                if ($tax === '' && $c['choices']) {
                    $keys = array_keys($c['choices']);
                    $tax  = $keys[0];
                }

                $c['selection']['wpacu_taxonomy'] = $tax;
            }

            $object = get_taxonomy($tax);

            if ( ! $object || ! $object->public || ($tab === 'custom_taxonomies' && ! isset($c['choices'][$tax])) ) {
                $c['error'] = __('No matching public taxonomy is available.', 'wp-asset-clean-up-pro');

                return $c;
            }

            $c['taxonomy']     = $tax;
            $c['search_type']  = 'taxonomy';
            $c['search_value'] = $tax;

            if ($s['wpacu_scope'] === 'all') {
                $suffix      = 'via_tax';
                $c['values'] = array(PluginsManagerPageRules::taxonomyValue($tax));
                $c['label']  = sprintf(__('All %s archives', 'wp-asset-clean-up-pro'), $object->labels->name);
            } elseif ($s['wpacu_scope'] !== 'specific') {
                $c['error'] = __('Choose a valid taxonomy scope.', 'wp-asset-clean-up-pro');

                return $c;
            } elseif ( ! $id ) {
                $c['needs_selection'] = true;

                return $c;
            } else {
                $term = get_term($id, $tax);

                if ( ! $term || is_wp_error($term) ) {
                    $c['error'] = __('The selected term no longer exists.', 'wp-asset-clean-up-pro');

                    return $c;
                }

                $suffix         = 'via_tax_term';
                $c['values']    = self::termIds($term->term_taxonomy_id);
                $c['label']     = $term->name . ' — ' . $object->labels->singular_name;
                $c['url']       = get_term_link($term);
                $c['term_name'] = $term->name;
            }
        } elseif ($tab === 'author') {
            $c['search_type']  = 'user';
            $c['search_value'] = 'author';
            $c['archive_type'] = 'author';

            if ($s['wpacu_scope'] === 'all') {
                $suffix      = 'via_archive';
                $c['values'] = array('author');
                $c['label']  = __('All author archives', 'wp-asset-clean-up-pro');
            } elseif ($s['wpacu_scope'] !== 'specific') {
                $c['error'] = __('Choose a valid author scope.', 'wp-asset-clean-up-pro');

                return $c;
            } elseif ( ! $id ) {
                $c['needs_selection'] = true;

                return $c;
            } else {
                $user = get_user_by('id', $id);

                if ( ! $user ) {
                    $c['error'] = __('The selected author no longer exists.', 'wp-asset-clean-up-pro');

                    return $c;
                }

                $suffix           = 'via_author_archive';
                $c['values']      = array($id);
                $c['author_id']   = $id;
                $c['label']       = $user->display_name . ' — ' . __('author archive', 'wp-asset-clean-up-pro');
                $c['url']         = get_author_posts_url($id);
                $c['author_slug'] = $user->user_nicename;
            }
        } else {
            $suffix            = 'via_archive';
            $c['archive_type'] = $tab;
            $c['values']       = array($tab);
            $c['label']        = $tab === 'search'
                ? __('All search results pages', 'wp-asset-clean-up-pro')
                : __('All date archives', 'wp-asset-clean-up-pro');

            if ($tab === 'date') {
                $c['url'] = \WpAssetCleanUp\Admin\AssetsManagerAdmin::getLatestValidDateArchiveUrl() ?: '';
            }
        }

        if ($c['post_id']) {
            $c['post_type'] = get_post_type($c['post_id']);

            $terms = wp_get_object_terms(
                $c['post_id'], get_object_taxonomies($c['post_type']), array('fields' => 'tt_ids')
            );

            $c['term_taxonomy_ids'] = is_wp_error($terms) ? array() : array_map('intval', $terms);
        }

        if ( is_wp_error($c['url']) || ($suffix === 'via_post' && ! $c['url']) ) {
            $c['error'] = __('The selected page has no usable public URL.', 'wp-asset-clean-up-pro');

            return $c;
        }

        $c['unload_key'] = 'unload_' . $suffix;
        $c['load_key']   = 'load_' . $suffix;
        $c['valid']      = true;

        return $c;
    }

    /**
     * @param int $id
     *
     * @return array
     */
    public static function postIds($id)
    {
        $ids = apply_filters('wpacu_get_all_assoc_post_ids', $id);

        return array_values(array_unique(array_filter(array_map(
            'absint',
            array_merge(array($id), is_array($ids) ? $ids : array())
        ))));
    }

    /**
     * @param int $id
     *
     * @return array
     */
    public static function termIds($id)
    {
        return array_values(array_unique(array_filter(array_map(
            'absint',
            array_merge(
                array($id),
                (array)apply_filters('wpacu_plugins_manager_expand_term_taxonomy_ids', array($id))
            )
        ))));
    }
}
