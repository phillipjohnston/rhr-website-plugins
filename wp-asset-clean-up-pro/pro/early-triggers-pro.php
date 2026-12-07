<?php
// Exit if accessed directly
if (! defined('ABSPATH')) {
	exit;
}

// The manager also renders on the request that first creates its MU plugin.
if ( ! function_exists('wpacuPluginsManagerIsEnabled') ) {
    /**
     * @param $for ('front', 'dash')
     *
     * @return bool
     */
    function wpacuPluginsManagerIsEnabled($for = 'front')
    {
        $wpacuSettingsJson   = get_option('wpassetcleanup_settings');
        $wpacuSettingsDbList = @json_decode($wpacuSettingsJson, true);

        $settingKey = 'plugins_manager_front_disable'; // front-end view, default

        if ($for === 'dash') {
            $settingKey = 'plugins_manager_dash_disable';
        }

        if (isset($wpacuSettingsDbList[$settingKey]) && (int)$wpacuSettingsDbList[$settingKey] === 1) {
            return false;
        }

        return true; // default
    }
}

if (!function_exists('wpacuPluginManagerRequestUri')) {
    /** Workspace navigation is not part of a visitor-facing URL rule. */
    function wpacuPluginManagerRequestUri($uri)
    {
        $parts = explode('?', $uri, 2);
        if (count($parts) !== 2) { return $uri; }
        $internal = array('wpacu_manager', 'wpacu_plugins_updated', 'wpacu_compare_save');
        if (preg_match('/(?:^|&)wpacu_updated=true(?:&|$)/', $parts[1])) {
            $internal = array_merge($internal, array('wpacu_updated', 'wpacu_time', 'nocache', 'wpacu_ignore_no_load_option'));
        }
        $query = array();
        foreach (explode('&', $parts[1]) as $argument) {
            $pair = explode('=', $argument, 2);
            if (!in_array(urldecode($pair[0]), $internal, true)) {
                $query[] = $argument;
            }
        }
        // Do not parse/re-encode visitor parameters: %20, duplicate arguments
        // and dotted names can be significant in existing exact/RegEx rules.
        return $parts[0].($query ? '?'.implode('&', $query) : '');
    }
}

// Shared by the early runtime readers and the admin-side writer.
// Increment whenever the persisted request-context structure changes.
if ( ! defined('WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION') ) {
    define('WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION', 7);
}

if ( ! function_exists('wpacuPregMatchInput') ) {
    /**
     * @param $patterns
     * @param $subject
     *
     * @return bool
     */
    function wpacuPregMatchInput($patterns, $subject, $returnPattern = false)
    {
        $patterns = trim((string)$patterns);
        $subject  = trim((string)$subject);

        if ($patterns === '' || $subject === '') {
            return false;
        }

        if ( ! class_exists('\WpAssetCleanUp\Regex') ) {
            wpacuLoadRegexClassForMu();
        }

        foreach (\WpAssetCleanUp\Regex::splitRules($patterns) as $pattern) {
            if (\WpAssetCleanUp\Regex::matchesRule($pattern, $subject, true)) {
                return ($returnPattern ? $pattern : true); // return true or the actual pattern (they are both counted as two)
            }
        }

        return false;
    }
}

if ( ! function_exists( 'wpacuGetAllPossiblePostTypes') ) {
	/**
	 * @return array
	 */
	function wpacuGetAllPossiblePostTypes()
	{
		global $wpdb;

		$sqlQuery = <<<SQL
SELECT DISTINCT(post_type) AS post_type FROM `{$wpdb->posts}`
SQL;

		return $wpdb->get_col($sqlQuery);
	}
}

if ( ! function_exists( 'wpacuGetCommonTaxonomies') ) {
	/**
	 * @return string[]
	 */
	function wpacuGetCommonTaxonomies()
	{
		return array( 'category', 'post_tag', 'product_cat', 'product_tag', 'download_category', 'download_tag' );
	}
}

if ( ! function_exists( 'wpacuIsTaxonomyRecord') ) {
	/**
	 * @param $maybeTaxonomy
	 * @param $maybeSlug
	 *
	 * @return bool
	 */
	function wpacuIsTaxonomyRecord($maybeTaxonomy, $maybeSlug)
	{
		//
		// e.g. if this is a product category / tag page (taxonomy: product_cat / product_tag), thus get the targeted category
		// e.g. if it's a sub-category, make sure to fetch its slug, not the parent category that also has the slug within the URI
		//
		$taxLongSlug = trim($maybeSlug, '/');

		if (strpos($taxLongSlug, '/') !== false) {
			$taxSlug = substr($taxLongSlug, strrpos($taxLongSlug, '/') + 1);
		} else {
			$taxSlug = $taxLongSlug;
		}

		$taxNameForDbCall = $taxSlug;
		$prepareQuery = true;

		if ($taxSlug !== rawurlencode($taxSlug)) {
			// The URI contains special characters (e.g. from Greek, Romanian, Spanish, etc.)
			$taxNameForDbCall = rawurlencode($taxSlug);
			$prepareQuery = false;
		}

		global $wpdb;

		$sqlQuery = <<<SQL
SELECT t.term_id FROM `{$wpdb->prefix}terms` t 
LEFT JOIN `{$wpdb->prefix}term_taxonomy` tt ON (t.term_id = tt.term_id) 
WHERE t.slug='%s' AND tt.taxonomy='{$maybeTaxonomy}'
SQL;
		if ($prepareQuery) {
			$sqlQueryFinal = $wpdb->prepare( $sqlQuery, array( $taxNameForDbCall ) );
		} else {
			$sqlQueryFinal = str_replace('%s', $taxNameForDbCall, $sqlQuery);
		}

		return $wpdb->get_var($sqlQueryFinal);
	}
}

if ( ! function_exists( 'wpacuIsAuthorPage') ) {
	/**
	 * @param string $maybeAuthor
	 *
	 * @return string|null
	 */
	function wpacuIsAuthorPage($maybeAuthor)
	{
		if ( ! is_string($maybeAuthor) || $maybeAuthor === '') {
			return null;
		}

		global $wpdb;

		// URI-derived author names must remain SQL values, including after URL decoding.
		$sqlQuery = $wpdb->prepare(
			"SELECT `ID` FROM `{$wpdb->users}` WHERE `user_nicename` = %s LIMIT 1",
			$maybeAuthor
		);
		return $wpdb->get_var($sqlQuery);
	}
}

if ( ! function_exists( 'wpacuGetRewriteRules') ) {
	/**
	 * @return mixed
	 */
	function wpacuGetRewriteRules()
	{
		global $wp_rewrite;

		if ( ! isset( $wp_rewrite ) ) {
			require_once ABSPATH . WPINC . '/rewrite.php';
			$wp_rewrite = new WP_Rewrite();
		}

		$GLOBALS['wpacu_wp_rewrite_rules'] = get_option( 'rewrite_rules' );

		if ( empty( $GLOBALS['wpacu_wp_rewrite_rules'] ) ) {
			$GLOBALS['wpacu_wp_rewrite_rules'] = $wp_rewrite->rewrite_rules();
		}

		return $GLOBALS['wpacu_wp_rewrite_rules'];
	}
}

if ( ! function_exists('wpacuPostHasAnyTermTaxonomyId') ) {
    /**
     * Early-safe term relationship check used by the MU Plugins Manager filter.
     *
     * @param int   $postId
     * @param array $termTaxonomyIds
     *
     * @return int|false Matched term_taxonomy_id or false.
     */
    function wpacuPostHasAnyTermTaxonomyId($postId, $termTaxonomyIds)
    {
        $postId = absint($postId);
        $termTaxonomyIds = array_values(array_unique(array_filter(array_map('absint', (array)$termTaxonomyIds))));

        if ($postId < 1 || empty($termTaxonomyIds)) {
            return false;
        }

        $postTermTaxonomyIds = function_exists('wpacuGetPostTermTaxonomyIdsEarly')
            ? wpacuGetPostTermTaxonomyIdsEarly($postId)
            : array();

        $matches = array_intersect($postTermTaxonomyIds, $termTaxonomyIds);

        return empty($matches) ? false : (int)reset($matches);
    }
}

if ( ! function_exists('wpacuGetTaxonomyTermDataByTermTaxonomyId') ) {
    /**
     * @param int $termTaxonomyId
     *
     * @return array|null
     */
    function wpacuGetTaxonomyTermDataByTermTaxonomyId($termTaxonomyId)
    {
        static $cachedData = array();

        $termTaxonomyId = (int)$termTaxonomyId;

        if ($termTaxonomyId < 1) {
            return null;
        }

        if (array_key_exists($termTaxonomyId, $cachedData)) {
            return $cachedData[$termTaxonomyId];
        }

        global $wpdb;

        $row = $wpdb->get_row(
            $wpdb->prepare(
                "
                SELECT t.term_id, t.name AS term_name, tt.taxonomy
                FROM {$wpdb->term_taxonomy} AS tt
                INNER JOIN {$wpdb->terms} AS t
                    ON t.term_id = tt.term_id
                WHERE tt.term_taxonomy_id = %d
                LIMIT 1
                ",
                $termTaxonomyId
            ),
            ARRAY_A
        );

        if (empty($row)) {
            $cachedData[$termTaxonomyId] = null;

            return null;
        }

        $taxonomyLabel = $row['taxonomy'];

        if (taxonomy_exists($row['taxonomy'])) {
            $taxonomyObject = get_taxonomy($row['taxonomy']);

            if (! empty($taxonomyObject->labels->name)) {
                $taxonomyLabel = $taxonomyObject->labels->name;
            }
        }

        $cachedData[$termTaxonomyId] = array(
            'term_id'        => (int)$row['term_id'],
            'term_name'      => $row['term_name'],
            'taxonomy'       => $row['taxonomy'],
            'taxonomy_label' => $taxonomyLabel
        );

        return $cachedData[$termTaxonomyId];
    }
}

if ( ! function_exists('wpacuGetUnloadViaPostTaxTermRuleLabel') ) {
    /**
     * Returns the unload rule label for a matched taxonomy term.
     *
     * This can run very early, before all custom post types are registered,
     * so known post types have explicit labels and unknown ones use a safe fallback.
     *
     * @param string $postType
     *
     * @return string
     */
    function wpacuGetUnloadViaPostTaxTermRuleLabel($postType)
    {
        $postType = sanitize_key($postType);

        $knownPostTypeLabels = array(
            'post'       => wpacuMuTranslate('Unload if the post has this taxonomy term'),
            'page'       => wpacuMuTranslate('Unload if the page has this taxonomy term'),
            'product'    => wpacuMuTranslate('Unload if this product has this taxonomy term'),
            'attachment' => wpacuMuTranslate('Unload if the attachment has this taxonomy term'),
            'shop_order' => wpacuMuTranslate('Unload if this order has this taxonomy term'),
            'event'      => wpacuMuTranslate('Unload if this event has this taxonomy term'),
            'portfolio'  => wpacuMuTranslate('Unload if this portfolio item has this taxonomy term')
        );

        if (isset($knownPostTypeLabels[$postType])) {
            return $knownPostTypeLabels[$postType];
        }

        /*
         * This might work for native or already registered post types,
         * but it cannot be relied upon during the early MU-plugin execution.
         */
        if (function_exists('get_post_type_object')) {
            $postTypeObject = get_post_type_object($postType);

            if ($postTypeObject && ! empty($postTypeObject->labels->singular_name)) {
                return sprintf(
                    'Unload if this %s page has this taxonomy term',
                    strtolower($postTypeObject->labels->singular_name)
                );
            }
        }

        if ($postType !== '') {
            $postTypeReadable = str_replace(array('_', '-'), ' ', $postType);

            return sprintf(
                'Unload if this %s page has this taxonomy term',
                $postTypeReadable
            );
        }

        return 'Unload if the current page has this taxonomy term';
    }
}

if ( ! function_exists( 'wpacuMuTranslate') ) {
    /**
     * @param $text
     *
     * @return mixed|string|null
     */
    function wpacuMuTranslate($text)
    {
        return function_exists('__') ? __($text, 'wp-asset-clean-up') : $text;
    }
}

if ( ! function_exists('wpacuNormaliseEarlyIds') ) {
    /**
     * @param mixed $ids
     *
     * @return array
     */
    function wpacuNormaliseEarlyIds($ids)
    {
        $ids = array_values(array_unique(array_filter(array_map('absint', (array)$ids))));
        sort($ids, SORT_NUMERIC);

        return $ids;
    }
}

if ( ! function_exists('wpacuNormalizeUrlForPluginRulesContextMap') ) {
    /**
     * Normalize a full permalink into a compact key that can also be generated
     * safely by the MU plugin before regular plugins and WPML are loaded.
     *
     * The scheme and unrelated query parameters are intentionally ignored.
     * The host is retained for WPML's "different domain per language" mode,
     * while the `lang` query argument is retained for its query-string mode.
     *
     * @param string $url
     *
     * @return string
     */
    function wpacuNormalizeUrlForPluginRulesContextMap($url)
    {
        $url = trim((string)$url);

        if ($url === '') {
            return '';
        }

        $url = html_entity_decode($url, ENT_QUOTES, 'UTF-8');
        $parts = @parse_url($url);

        if ($parts === false || ! is_array($parts)) {
            return '';
        }

        $host = isset($parts['host']) ? strtolower(rtrim((string)$parts['host'], '.')) : '';
        $port = isset($parts['port']) ? (int)$parts['port'] : 0;

        if ($port === 80 || $port === 443) {
            $port = 0;
        }

        if ($host !== '' && $port > 0) {
            $host .= ':' . $port;
        }

        $path = isset($parts['path']) ? (string)$parts['path'] : '/';
        $path = rawurldecode($path);
        $path = preg_replace('#/+#', '/', str_replace('\\', '/', $path));

        if ( ! is_string($path) || $path === '') {
            $path = '/';
        }

        if (strpos($path, '/') !== 0) {
            $path = '/' . $path;
        }

        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $key = $host . $path;

        if ( ! empty($parts['query'])) {
            $queryArgs = array();
            parse_str((string)$parts['query'], $queryArgs);

            // Preserve only values that identify a singular, taxonomy-term or
            // archive request. This keeps plain-permalink installs distinct while ignoring
            // tracking and cache parameters that do not identify the WordPress route.
            $queryKeysToKeep = array(
                'attachment_id',
                'author',
                'author_name',
                'cat',
                'category_name',
                'day',
                'lang',
                'm',
                'monthnum',
                'name',
                'p',
                'page_id',
                'pagename',
                'post_type',
                's',
                'tag',
                'tag_id',
                'taxonomy',
                'term',
                'w',
                'year'
            );
            $queryArgsToKeep = array();

            foreach ($queryKeysToKeep as $queryKey) {
                if ( ! isset($queryArgs[$queryKey]) || is_array($queryArgs[$queryKey])) {
                    continue;
                }

                $queryValue = trim((string)$queryArgs[$queryKey]);

                if ($queryValue === '') {
                    continue;
                }

                if ($queryKey === 'lang' || $queryKey === 'post_type') {
                    $queryValue = strtolower($queryValue);
                }

                $queryArgsToKeep[$queryKey] = $queryValue;
            }

            if ( ! empty($queryArgsToKeep)) {
                ksort($queryArgsToKeep, SORT_STRING);
                $key .= '?' . http_build_query($queryArgsToKeep, '', '&', PHP_QUERY_RFC3986);
            }
        }

        return $key;
    }
}

if ( ! function_exists('wpacuGetCurrentUrlKeyForPluginRulesContextMap') ) {
    /**
     * @return string
     */
    function wpacuGetCurrentUrlKeyForPluginRulesContextMap()
    {
        $globalCacheKey = 'wpacu_current_plugin_rules_context_map_url_key';

        if (isset($GLOBALS[$globalCacheKey])) {
            return $GLOBALS[$globalCacheKey];
        }

        $host = isset($_SERVER['HTTP_HOST'])
            ? trim((string)$_SERVER['HTTP_HOST'])
            : '';

        if ($host === '' && isset($_SERVER['SERVER_NAME'])) {
            $host = trim((string)$_SERVER['SERVER_NAME']);
        }

        $requestUri = isset($_SERVER['REQUEST_URI'])
            ? (string)$_SERVER['REQUEST_URI']
            : '/';

        if ($host === '') {
            $GLOBALS[$globalCacheKey] =
                wpacuNormalizeUrlForPluginRulesContextMap($requestUri);

            return $GLOBALS[$globalCacheKey];
        }

        // The scheme is irrelevant to the normalized key. Supplying one lets
        // parse_url() reliably separate HTTP_HOST, including an optional port.
        $GLOBALS[$globalCacheKey] =
            wpacuNormalizeUrlForPluginRulesContextMap(
                'http://' . $host . $requestUri
            );

        return $GLOBALS[$globalCacheKey];
    }
}

if ( ! function_exists('wpacuGetComparableArchiveUrlKeysEarly') ) {
    /**
     * Return the exact current URL key together with a canonical archive key
     * for pagination and feed endpoints. Query-string pagination is
     * canonical already because unrelated query arguments are ignored by the
     * URL normalizer.
     *
     * @param string $requestUri
     *
     * @return array
     */
    function wpacuGetComparableArchiveUrlKeysEarly($requestUri = '')
    {
        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? trim((string)$_SERVER['HTTP_HOST']) : '';
        $url = $host !== '' && parse_url($requestUri, PHP_URL_HOST) === null
            ? 'http://' . $host . $requestUri
            : $requestUri;
        $keys = array();
        $exactKey = wpacuNormalizeUrlForPluginRulesContextMap($url);

        if ($exactKey !== '') {
            $keys[] = $exactKey;
        }

        $parts = @parse_url($url);

        if ($parts === false || ! is_array($parts)) {
            return array_values(array_unique($keys));
        }

        $path = isset($parts['path']) ? (string)$parts['path'] : '/';
        $path = preg_replace('#/+#', '/', str_replace('\\', '/', $path));
        $path = is_string($path) && $path !== '' ? $path : '/';
        $canonicalPath = preg_replace(
            '#/(?:page/\d+|feed(?:/(?:feed|rdf|rss|rss2|atom))?)/?$#i',
            '',
            rtrim($path, '/')
        );

        if ( ! is_string($canonicalPath) || $canonicalPath === '') {
            $canonicalPath = '/';
        }

        if ($canonicalPath !== $path) {
            $canonicalUrl = '';

            if ( ! empty($parts['scheme'])) {
                $canonicalUrl .= (string)$parts['scheme'] . '://';
            } elseif ($host !== '') {
                $canonicalUrl .= 'http://';
            }

            if ( ! empty($parts['host'])) {
                $canonicalUrl .= (string)$parts['host'];

                if ( ! empty($parts['port'])) {
                    $canonicalUrl .= ':' . (int)$parts['port'];
                }
            } elseif ($host !== '') {
                $canonicalUrl .= $host;
            }

            $canonicalUrl .= $canonicalPath;

            if ( ! empty($parts['query'])) {
                $canonicalUrl .= '?' . (string)$parts['query'];
            }

            $canonicalKey = wpacuNormalizeUrlForPluginRulesContextMap($canonicalUrl);

            if ($canonicalKey !== '') {
                $keys[] = $canonicalKey;
            }
        }

        return array_values(array_unique($keys));
    }
}

if ( ! function_exists('wpacuGetCurrentTaxonomyTermContextForPluginRules') ) {
    /**
     * Resolve selected taxonomy term archives through the URL map generated
     * while WordPress and WPML permalink filters were fully loaded.
     *
     * @param array  $globalRulesDbList
     * @param string $requestUri
     *
     * @return array
     */
    function wpacuGetCurrentTaxonomyTermContextForPluginRules($globalRulesDbList, $requestUri = '')
    {
        if ( ! is_array($globalRulesDbList)) {
            return array();
        }

        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $cacheKey = md5($host . '|' . $requestUri);

        if (isset($GLOBALS['wpacu_current_taxonomy_term_context'])
            && is_array($GLOBALS['wpacu_current_taxonomy_term_context'])
            && array_key_exists($cacheKey, $GLOBALS['wpacu_current_taxonomy_term_context'])) {
            return $GLOBALS['wpacu_current_taxonomy_term_context'][$cacheKey];
        }

        $mapKey = 'plugins_request_context_map';
        $map = isset($globalRulesDbList[$mapKey]) && is_array($globalRulesDbList[$mapKey])
            ? $globalRulesDbList[$mapKey]
            : array();

        if (empty($map['taxonomy_term_urls'])
            || ! is_array($map['taxonomy_term_urls'])
            || empty($map['version'])
            || (int)$map['version'] !== WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION) {
            $GLOBALS['wpacu_current_taxonomy_term_context'][$cacheKey] = array();
            return array();
        }

        foreach (wpacuGetComparableArchiveUrlKeysEarly($requestUri) as $urlKey) {
            if ( ! array_key_exists($urlKey, $map['taxonomy_term_urls'])) {
                continue;
            }

            $context = $map['taxonomy_term_urls'][$urlKey];

            if ( ! is_array($context) || ! empty($context['ambiguous'])) {
                $GLOBALS['wpacu_current_taxonomy_term_context'][$cacheKey] = array();
                return array();
            }

            $GLOBALS['wpacu_current_taxonomy_term_context'][$cacheKey] = $context;
            return $context;
        }

        $GLOBALS['wpacu_current_taxonomy_term_context'][$cacheKey] = array();
        return array();
    }
}

if ( ! function_exists('wpacuGetCurrentPostTypeArchiveContextForPluginRules') ) {
    /**
     * Resolve selected custom post type archives through the URL map generated
     * while WordPress and WPML permalink filters were fully loaded.
     *
     * @param array  $globalRulesDbList
     * @param string $requestUri
     *
     * @return array
     */
    function wpacuGetCurrentPostTypeArchiveContextForPluginRules($globalRulesDbList, $requestUri = '')
    {
        if ( ! is_array($globalRulesDbList)) {
            return array();
        }

        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $cacheKey = md5($host . '|' . $requestUri);

        if (isset($GLOBALS['wpacu_current_post_type_archive_context'])
            && is_array($GLOBALS['wpacu_current_post_type_archive_context'])
            && array_key_exists($cacheKey, $GLOBALS['wpacu_current_post_type_archive_context'])) {
            return $GLOBALS['wpacu_current_post_type_archive_context'][$cacheKey];
        }

        $mapKey = 'plugins_request_context_map';
        $map = isset($globalRulesDbList[$mapKey]) && is_array($globalRulesDbList[$mapKey])
            ? $globalRulesDbList[$mapKey]
            : array();

        $canUseStoredUrlMap = ! empty($map['post_type_archive_urls'])
            && is_array($map['post_type_archive_urls'])
            && ! empty($map['version'])
            && (int)$map['version'] === WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION;

        if ($canUseStoredUrlMap) {
            foreach (wpacuGetComparableArchiveUrlKeysEarly($requestUri) as $urlKey) {
                if ( ! array_key_exists($urlKey, $map['post_type_archive_urls'])) {
                    continue;
                }

                $context = $map['post_type_archive_urls'][$urlKey];

                if ( ! is_array($context) || ! empty($context['ambiguous'])) {
                    $GLOBALS['wpacu_current_post_type_archive_context'][$cacheKey] = array();
                    return array();
                }

                $GLOBALS['wpacu_current_post_type_archive_context'][$cacheKey] = $context;
                return $context;
            }
        }

        /*
         * WPML's archive permalink conversion is not reliable on every setup,
         * especially when full resolution is requested for a CPT archive. As a
         * runtime fallback for directory-based language URLs, retry WordPress'
         * early resolver after removing only a recognised WPML language segment:
         * `/es/books/` becomes `/books/`.
         *
         * This is deliberately limited to routes that WordPress itself resolves
         * as a custom post type archive. Singular pages, taxonomy archives and
         * unknown/404 URLs are not accepted here.
         */
        $uriCandidates = function_exists('wpacuGetWpmlAwareRequestUriCandidatesForPluginRules')
            ? wpacuGetWpmlAwareRequestUriCandidatesForPluginRules($requestUri)
            : array($requestUri);

        foreach ($uriCandidates as $uriCandidate) {
            $uriToPageType = wpacuUrlToPageType($uriCandidate);
            $pageType = isset($uriToPageType['page_type'])
                ? (string)$uriToPageType['page_type']
                : '';

            if (empty($uriToPageType['is_archive_type'])
                || strpos($pageType, 'custom_post_type_archive_') !== 0) {
                continue;
            }

            $postType = isset($uriToPageType['post_type'])
                ? sanitize_key((string)$uriToPageType['post_type'])
                : sanitize_key(substr($pageType, strlen('custom_post_type_archive_')));

            if ($postType === '') {
                continue;
            }

            $context = array(
                'page_type'       => 'custom_post_type_archive_' . $postType,
                'post_type'       => $postType,
                'is_archive_type' => true,
                'source'          => ((string)$uriCandidate === (string)$requestUri)
                    ? 'wordpress_rewrite'
                    : 'wpml_aware_wordpress_rewrite'
            );

            $GLOBALS['wpacu_current_post_type_archive_context'][$cacheKey] = $context;
            return $context;
        }

        $GLOBALS['wpacu_current_post_type_archive_context'][$cacheKey] = array();
        return array();
    }
}

if ( ! function_exists('wpacuGetPostTermTaxonomyIdsEarly') ) {
    /**
     * @param int $postId
     *
     * @return array
     */
    function wpacuGetPostTermTaxonomyIdsEarly($postId)
    {
        $postId = absint($postId);

        if ($postId < 1) {
            return array();
        }

        if (isset($GLOBALS['wpacu_post_term_taxonomy_ids'][$postId])) {
            return wpacuNormaliseEarlyIds($GLOBALS['wpacu_post_term_taxonomy_ids'][$postId]);
        }

        global $wpdb;

        if ( ! isset($wpdb->term_relationships)) {
            $GLOBALS['wpacu_post_term_taxonomy_ids'][$postId] = array();
            return array();
        }

        $GLOBALS['wpacu_post_term_taxonomy_ids'][$postId] = wpacuNormaliseEarlyIds(
            $wpdb->get_col(
                $wpdb->prepare(
                    "SELECT term_taxonomy_id
                     FROM {$wpdb->term_relationships}
                     WHERE object_id = %d",
                    $postId
                )
            )
        );

        return $GLOBALS['wpacu_post_term_taxonomy_ids'][$postId];
    }
}

if (!function_exists('wpacuGetPostTaxonomyScopeValuesEarly')) {
    /** Read current assignments before regular plugins register their taxonomies. Cache once per request. */
    function wpacuGetPostTaxonomyScopeValuesEarly($postId, $postType)
    {
        if ((int)$postId < 1 || $postType === '') { return array(); }
        $cacheKey = (int)$postId.':'.$postType;
        if (isset($GLOBALS['wpacu_post_taxonomy_scope_values'][$cacheKey])) {
            return $GLOBALS['wpacu_post_taxonomy_scope_values'][$cacheKey];
        }
        global $wpdb;
        $values = array();
        $taxonomies = $wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT tt.taxonomy FROM {$wpdb->term_relationships} AS tr
             INNER JOIN {$wpdb->term_taxonomy} AS tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
             WHERE tr.object_id = %d", (int)$postId
        ));
        foreach ((array)$taxonomies as $taxonomy) { $values[] = $postType.':'.$taxonomy; }
        $GLOBALS['wpacu_post_taxonomy_scope_values'][$cacheKey] = $values;
        return $values;
    }
}

if ( ! function_exists('wpacuHydrateSingularRequestContextEarly') ) {
    /**
     * Fill missing post type and taxonomy relationships through direct core-table
     * queries that remain available during the MU plugin filtering stage.
     *
     * @param array $context
     * @param bool  $includeTermTaxonomyIds
     *
     * @return array
     */
    function wpacuHydrateSingularRequestContextEarly($context, $includeTermTaxonomyIds = true)
    {
        if ( ! is_array($context)) {
            return array();
        }

        $postId = isset($context['post_id']) ? absint($context['post_id']) : 0;
        $postIds = isset($context['post_ids'])
            ? wpacuNormaliseEarlyIds($context['post_ids'])
            : array();

        if ($postId < 1 && ! empty($postIds)) {
            $postId = (int)reset($postIds);
        }

        if ($postId < 1) {
            return array();
        }

        if ( ! in_array($postId, $postIds, true)) {
            array_unshift($postIds, $postId);
            $postIds = array_values(array_unique($postIds));
        }

        $postType = isset($context['post_type']) ? trim((string)$context['post_type']) : '';

        if ($postType === '') {
            global $wpdb;

            if (isset($wpdb->posts)) {
                $postTypeFromDb = $wpdb->get_var(
                    $wpdb->prepare(
                        "SELECT post_type
                         FROM {$wpdb->posts}
                         WHERE ID = %d
                         LIMIT 1",
                        $postId
                    )
                );

                if (is_string($postTypeFromDb)) {
                    $postType = $postTypeFromDb;
                }
            }
        }

        if (isset($context['term_taxonomy_ids'])) {
            $termTaxonomyIds = wpacuNormaliseEarlyIds($context['term_taxonomy_ids']);
        } elseif ($includeTermTaxonomyIds) {
            $termTaxonomyIds = wpacuGetPostTermTaxonomyIdsEarly($postId);
        } else {
            $termTaxonomyIds = array();
        }

        $context['post_id'] = $postId;
        $context['post_ids'] = $postIds;
        $context['post_type'] = $postType;
        $context['term_taxonomy_ids'] = $termTaxonomyIds;

        return $context;
    }
}

if ( ! function_exists('wpacuGetSingularRequestContextForPluginRules') ) {
    /**
     * Resolve the current request through the exact URL context generated while
     * WordPress and multilingual permalink APIs were fully loaded.
     *
     * @param array $globalRulesDbList
     * @param bool  $includeTermTaxonomyIds
     *
     * @return array
     */
    function wpacuGetSingularRequestContextForPluginRules($globalRulesDbList, $includeTermTaxonomyIds = true)
    {
        $currentUrlKey = wpacuGetCurrentUrlKeyForPluginRulesContextMap();

        if ($currentUrlKey === '' || ! is_array($globalRulesDbList)) {
            return array();
        }

        $mapKey = 'plugins_request_context_map';

        if ( ! empty($globalRulesDbList[$mapKey]['singular_urls'])
            && is_array($globalRulesDbList[$mapKey]['singular_urls'])
            && isset($globalRulesDbList[$mapKey]['version'])
            && (int)$globalRulesDbList[$mapKey]['version'] === WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION
            && array_key_exists($currentUrlKey, $globalRulesDbList[$mapKey]['singular_urls'])) {
            $context = $globalRulesDbList[$mapKey]['singular_urls'][$currentUrlKey];

            if ( ! is_array($context) || ! empty($context['ambiguous'])) {
                return array();
            }

            $context['source'] = 'singular_request_context_map';

            return wpacuHydrateSingularRequestContextEarly($context, $includeTermTaxonomyIds);
        }

        return array();
    }
}

if ( ! function_exists('wpacuGetSingularRequestRuleMetadataEarly') ) {
    /**
     * @param array $globalRulesDbList
     *
     * @return array
     */
    function wpacuGetSingularRequestRuleMetadataEarly($globalRulesDbList)
    {
        if (isset($GLOBALS['wpacu_singular_request_rule_metadata']) && is_array($GLOBALS['wpacu_singular_request_rule_metadata'])) {
            return $GLOBALS['wpacu_singular_request_rule_metadata'];
        }

        $metadata = array(
            'post_ids'          => array(),
            'post_types'        => array(),
            'term_taxonomy_ids' => array()
        );
        $mapKey = 'plugins_request_context_map';

        if ( ! empty($globalRulesDbList[$mapKey]) && is_array($globalRulesDbList[$mapKey])) {
            if ( ! empty($globalRulesDbList[$mapKey]['exact_post_ids'])) {
                $metadata['post_ids'] = wpacuNormaliseEarlyIds(
                    $globalRulesDbList[$mapKey]['exact_post_ids']
                );
            }

            if ( ! empty($globalRulesDbList[$mapKey]['post_types']) && is_array($globalRulesDbList[$mapKey]['post_types']) ) {
                foreach ($globalRulesDbList[$mapKey]['post_types'] as $postType) {
                    $postType = trim((string)$postType);

                    if ($postType !== '') {
                        $metadata['post_types'][] = $postType;
                    }
                }
            }

            if ( ! empty($globalRulesDbList[$mapKey]['term_taxonomy_ids'])) {
                $metadata['term_taxonomy_ids'] = wpacuNormaliseEarlyIds(
                    $globalRulesDbList[$mapKey]['term_taxonomy_ids']
                );
            }
        }

        // Rules can be written by imports or custom code before the map is rebuilt.
        if ( ! empty($globalRulesDbList['plugins']) && is_array($globalRulesDbList['plugins'])) {
            foreach ($globalRulesDbList['plugins'] as $pluginRule) {
                if ( ! is_array($pluginRule)) {
                    continue;
                }

                $statuses = isset($pluginRule['status']) ? (array)$pluginRule['status'] : array();

                foreach (array('unload_via_post', 'load_via_post') as $ruleKey) {
                    if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                        $metadata['post_ids'] = array_merge(
                            $metadata['post_ids'],
                            (array)$pluginRule[$ruleKey]['values']
                        );
                    }
                }

                foreach (array('unload_via_post_type', 'load_via_post_type') as $ruleKey) {
                    if ( ! in_array($ruleKey, $statuses, true) || empty($pluginRule[$ruleKey]['values'])) {
                        continue;
                    }

                    foreach ((array)$pluginRule[$ruleKey]['values'] as $postType) {
                        $postType = trim((string)$postType);

                        if ($postType !== '') {
                            $metadata['post_types'][] = $postType;
                        }
                    }
                }

                foreach (array('unload_via_post_tax_term', 'load_via_post_tax_term') as $ruleKey) {
                    if (in_array($ruleKey, $statuses, true) && ! empty($pluginRule[$ruleKey]['values'])) {
                        $metadata['term_taxonomy_ids'] = array_merge(
                            $metadata['term_taxonomy_ids'],
                            (array)$pluginRule[$ruleKey]['values']
                        );
                    }
                }
                foreach (array('unload_via_post_tax', 'load_via_post_tax') as $ruleKey) {
                    if (!in_array($ruleKey, $statuses, true)) { continue; }
                    foreach (isset($pluginRule[$ruleKey]['values']) ? (array)$pluginRule[$ruleKey]['values'] : array() as $scope) {
                        if (is_string($scope) && preg_match('/^([a-zA-Z0-9_-]+):[a-zA-Z0-9_-]+$/D', $scope, $parts)) {
                            $metadata['post_types'][] = $parts[1];
                        }
                    }
                }
            }
        }

        if (!empty($globalRulesDbList['plugins_keep_loaded_pages']['posts'])) {
            $metadata['post_ids'] = array_merge($metadata['post_ids'], array_keys($globalRulesDbList['plugins_keep_loaded_pages']['posts']));
        }
        $metadata['post_ids'] = wpacuNormaliseEarlyIds($metadata['post_ids']);
        $metadata['post_types'] = array_values(array_unique($metadata['post_types']));
        sort($metadata['post_types'], SORT_STRING);
        $metadata['term_taxonomy_ids'] = wpacuNormaliseEarlyIds($metadata['term_taxonomy_ids']);

        $GLOBALS['wpacu_singular_request_rule_metadata'] = $metadata;

        return $metadata;
    }
}

if ( ! function_exists('wpacuExpandTermTaxonomyIdsForPluginRules') ) {
    /**
     * Expand Plugins Manager term_taxonomy_id values through the translation
     * groups persisted in the Plugins Manager request context map.
     *
     * @param mixed $termTaxonomyIds
     * @param array $globalRulesDbList
     *
     * @return array
     */
    function wpacuExpandTermTaxonomyIdsForPluginRules($termTaxonomyIds, $globalRulesDbList)
    {
        $termTaxonomyIds = wpacuNormaliseEarlyIds($termTaxonomyIds);

        if (empty($termTaxonomyIds)) {
            return array();
        }

        $expandedIds = $termTaxonomyIds;
        $mapKey = 'plugins_request_context_map';
        $groups = ! empty($globalRulesDbList[$mapKey]['term_taxonomy_groups'])
            && is_array($globalRulesDbList[$mapKey]['term_taxonomy_groups'])
            ? $globalRulesDbList[$mapKey]['term_taxonomy_groups']
            : array();

        foreach ($termTaxonomyIds as $termTaxonomyId) {
            if (isset($groups[(string)$termTaxonomyId])) {
                $expandedIds = array_merge(
                    $expandedIds,
                    (array)$groups[(string)$termTaxonomyId]
                );
            }
        }

        $expandedIds = wpacuNormaliseEarlyIds($expandedIds);

        if ( ! empty($groups)) {
            return $expandedIds;
        }

        // Direct-write fallback: WPML stores taxonomy elements by
        // term_taxonomy_id, so the association can be read before WPML itself loads.
        if ( ! function_exists('wpacuGetAllActivePluginsFromDbOptionsTable')
            || ! in_array('sitepress-multilingual-cms/sitepress.php', wpacuGetAllActivePluginsFromDbOptionsTable(), true)) {
            return $expandedIds;
        }

        global $wpdb;

        if ( ! isset($wpdb->prefix) || ! isset($wpdb->term_taxonomy)) {
            return $expandedIds;
        }

        $placeholders = implode(', ', array_fill(0, count($termTaxonomyIds), '%d'));
        $tableName = $wpdb->prefix . 'icl_translations';
        $queryArgs = $termTaxonomyIds;
        $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;
        $translatedIds = $wpdb->get_col(
            $wpdb->prepare(
                "SELECT DISTINCT trans2.element_id
                 FROM `{$tableName}` AS trans1
                 INNER JOIN `{$tableName}` AS trans2
                   ON trans2.trid = trans1.trid
                  AND trans2.element_type = trans1.element_type
                 WHERE trans1.element_id IN ({$placeholders})
                   AND SUBSTR(trans1.element_type, 1, 4) = 'tax_'",
                $queryArgs
            )
        );

        if (method_exists($wpdb, 'suppress_errors')) {
            $wpdb->suppress_errors($suppressErrors);
        }

        return wpacuNormaliseEarlyIds(array_merge($expandedIds, (array)$translatedIds));
    }
}

if ( ! function_exists('wpacuGetWpmlLanguageNegotiationTypeEarly') ) {
    /**
     * WPML stores 1 for language directories, 2 for separate domains and 3
     * for a query-string language parameter. Zero means unavailable/unknown.
     *
     * @return int
     */
    function wpacuGetWpmlLanguageNegotiationTypeEarly()
    {
        $wpmlSettings = get_option('icl_sitepress_settings');

        return is_array($wpmlSettings) && isset($wpmlSettings['language_negotiation_type'])
            ? (int)$wpmlSettings['language_negotiation_type']
            : 0;
    }
}

if ( ! function_exists('wpacuWpmlCanUseLanguageDirectoryPrefixEarly') ) {
    /**
     * Avoid interpreting a real first path segment such as `/de/...` as a
     * language when WPML is explicitly configured for domains or query args.
     * Unknown legacy configurations retain the directory fallback.
     *
     * @return bool
     */
    function wpacuWpmlCanUseLanguageDirectoryPrefixEarly()
    {
        $negotiationType = wpacuGetWpmlLanguageNegotiationTypeEarly();
        $canUsePrefix = ($negotiationType === 0 || $negotiationType === 1);

        return (bool)apply_filters(
            'wpacu_plugins_manager_wpml_can_use_language_directory_prefix_early',
            $canUsePrefix,
            $negotiationType
        );
    }
}

if ( ! function_exists('wpacuWpmlCanUseLanguageDirectorySuffixEarly') ) {
    /**
     * A language suffix is not a standard WPML URL mode, but some sites add
     * custom rewrites for it. Keep the requested compatibility as a guarded,
     * filterable fallback; the original unmodified URI is always tried first.
     *
     * @return bool
     */
    function wpacuWpmlCanUseLanguageDirectorySuffixEarly()
    {
        $negotiationType = wpacuGetWpmlLanguageNegotiationTypeEarly();
        $canUseSuffix = ($negotiationType === 0 || $negotiationType === 1);

        return (bool)apply_filters(
            'wpacu_plugins_manager_wpml_can_use_language_directory_suffix_early',
            $canUseSuffix,
            $negotiationType
        );
    }
}

if ( ! function_exists('wpacuGetWpmlAwareRequestUriCandidatesForPluginRules') ) {
    /**
     * Generate early-safe URI variants for WPML directory modes. The original
     * URI is always tried first; a language segment is removed only as fallback.
     * This also covers custom setups that place the language code at the end.
     *
     * @param string $requestUri
     *
     * @return array
     */
    function wpacuGetWpmlAwareRequestUriCandidatesForPluginRules($requestUri)
    {
        $requestUri = (string)$requestUri;
        $candidates = array($requestUri !== '' ? $requestUri : '/');
        $parts = @parse_url($requestUri);

        if ($parts === false || ! is_array($parts)) {
            return array_values(array_unique($candidates));
        }

        $path = isset($parts['path']) ? (string)$parts['path'] : '/';
        $query = isset($parts['query']) && $parts['query'] !== ''
            ? '?' . (string)$parts['query']
            : '';
        $path = preg_replace('#/+#', '/', str_replace('\\', '/', $path));

        if ( ! is_string($path) || $path === '') {
            $path = '/';
        }

        if (strpos($path, '/') !== 0) {
            $path = '/' . $path;
        }

        $activeLanguageTags = function_exists('wpacuWpmlGetAllActiveLangTags')
            ? (array)wpacuWpmlGetAllActiveLangTags()
            : array();
        $normalisedLanguageTags = array();

        foreach ($activeLanguageTags as $languageTag) {
            $languageTag = strtolower(trim((string)$languageTag, '/'));

            if ($languageTag !== '') {
                $normalisedLanguageTags[$languageTag] = true;
            }
        }

        if (empty($normalisedLanguageTags)) {
            return array_values(array_unique($candidates));
        }

        $homeUrl = function_exists('get_home_url') ? get_home_url() : get_option('home');
        $homePath = parse_url((string)$homeUrl, PHP_URL_PATH);
        $homePath = is_string($homePath) ? '/' . trim($homePath, '/') : '/';

        if ($homePath === '//') {
            $homePath = '/';
        }

        $homePathWithoutTrailingSlash = $homePath === '/' ? '' : rtrim($homePath, '/');
        $relativePath = $path;

        if ($homePathWithoutTrailingSlash !== ''
            && ($path === $homePathWithoutTrailingSlash
                || strpos($path, $homePathWithoutTrailingSlash . '/') === 0)) {
            $relativePath = substr($path, strlen($homePathWithoutTrailingSlash));
        }

        $segments = array_values(array_filter(explode('/', trim($relativePath, '/')), 'strlen'));
        $segmentVariants = array($segments);

        if ( ! empty($segments)) {
            $firstSegment = strtolower(rawurldecode((string)reset($segments)));
            $lastSegment = strtolower(rawurldecode((string)end($segments)));

            if (wpacuWpmlCanUseLanguageDirectoryPrefixEarly()
                && isset($normalisedLanguageTags[$firstSegment])) {
                $withoutPrefix = $segments;
                array_shift($withoutPrefix);
                $segmentVariants[] = $withoutPrefix;

                if ( ! empty($withoutPrefix)) {
                    $prefixVariantLast = strtolower(rawurldecode((string)end($withoutPrefix)));

                    if (wpacuWpmlCanUseLanguageDirectorySuffixEarly()
                        && isset($normalisedLanguageTags[$prefixVariantLast])) {
                        array_pop($withoutPrefix);
                        $segmentVariants[] = $withoutPrefix;
                    }
                }
            }

            if (wpacuWpmlCanUseLanguageDirectorySuffixEarly()
                && count($segments) > 1
                && isset($normalisedLanguageTags[$lastSegment])) {
                $withoutSuffix = $segments;
                array_pop($withoutSuffix);
                $segmentVariants[] = $withoutSuffix;
            }
        }

        foreach ($segmentVariants as $variantSegments) {
            $variantPath = $homePathWithoutTrailingSlash;

            if ( ! empty($variantSegments)) {
                $variantPath .= '/' . implode('/', $variantSegments);
            }

            if ($variantPath === '') {
                $variantPath = '/';
            }

            $candidates[] = $variantPath . $query;
        }

        return array_values(array_unique(array_filter($candidates, 'strlen')));
    }
}

if ( ! function_exists('wpacuNormaliseWpmlLanguageCodeEarly') ) {
    /**
     * @param mixed $languageCode
     * @param array $activeLanguageCodes
     *
     * @return string
     */
    function wpacuNormaliseWpmlLanguageCodeEarly($languageCode, $activeLanguageCodes = array())
    {
        $languageCode = strtolower(trim((string)$languageCode));

        if ($languageCode === '') {
            return '';
        }

        if (empty($activeLanguageCodes)) {
            return $languageCode;
        }

        return in_array($languageCode, $activeLanguageCodes, true)
            ? $languageCode
            : '';
    }
}

if ( ! function_exists('wpacuGetWpmlRequestLanguageCodeForPluginRules') ) {
    /**
     * Detect the WPML language with data available before regular plugins load.
     * Query-string, directory/suffix and separate-domain modes are supported.
     *
     * @param string $requestUri
     *
     * @return string
     */
    function wpacuGetWpmlRequestLanguageCodeForPluginRules($requestUri = '')
    {
        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $cacheKey = md5($host . '|' . $requestUri);

        if (isset($GLOBALS['wpacu_wpml_request_language_code'][$cacheKey])) {
            return $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey];
        }

        $activeLanguageCodes = function_exists('wpacuWpmlGetAllActiveLangTags')
            ? (array)wpacuWpmlGetAllActiveLangTags()
            : array();
        $activeLanguageCodes = array_values(array_unique(array_filter(array_map(
            static function ($languageCode) {
                return strtolower(trim((string)$languageCode));
            },
            $activeLanguageCodes
        ))));

        if (empty($activeLanguageCodes)) {
            $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = '';
            $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = '';
            return '';
        }

        $parts = @parse_url($requestUri);
        $queryArgs = array();

        if (is_array($parts) && ! empty($parts['query'])) {
            parse_str((string)$parts['query'], $queryArgs);
        }

        if (isset($queryArgs['lang']) && ! is_array($queryArgs['lang'])) {
            $languageCode = wpacuNormaliseWpmlLanguageCodeEarly(
                $queryArgs['lang'],
                $activeLanguageCodes
            );

            if ($languageCode !== '') {
                $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = $languageCode;
                $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = 'query';
                return $languageCode;
            }
        }

        $wpmlSettings = get_option('icl_sitepress_settings');
        $wpmlSettings = is_array($wpmlSettings) ? $wpmlSettings : array();
        $hostWithoutPort = preg_replace('/:\\d+$/', '', $host);
        $hostWithoutPort = is_string($hostWithoutPort) ? rtrim($hostWithoutPort, '.') : '';

        if ($hostWithoutPort !== '' && ! empty($wpmlSettings['language_domains'])
            && is_array($wpmlSettings['language_domains'])) {
            foreach ($wpmlSettings['language_domains'] as $languageCode => $languageDomain) {
                $languageCode = wpacuNormaliseWpmlLanguageCodeEarly(
                    $languageCode,
                    $activeLanguageCodes
                );

                if ($languageCode === '' || ! is_scalar($languageDomain)) {
                    continue;
                }

                $languageDomain = trim((string)$languageDomain);

                if ($languageDomain === '') {
                    continue;
                }

                $domainParts = @parse_url(
                    strpos($languageDomain, '://') === false
                        ? 'http://' . ltrim($languageDomain, '/')
                        : $languageDomain
                );
                $domainHost = is_array($domainParts) && ! empty($domainParts['host'])
                    ? strtolower(rtrim((string)$domainParts['host'], '.'))
                    : '';

                if ($domainHost !== ''
                    && ($domainHost === $hostWithoutPort
                        || preg_replace('/^www\\./', '', $domainHost) === preg_replace('/^www\\./', '', $hostWithoutPort))) {
                    $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = $languageCode;
                    $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = 'domain';
                    return $languageCode;
                }
            }
        }

        $path = is_array($parts) && isset($parts['path'])
            ? rawurldecode((string)$parts['path'])
            : rawurldecode($requestUri);
        $path = preg_replace('#/+#', '/', str_replace('\\', '/', $path));
        $path = is_string($path) ? $path : '/';
        $homeUrl = function_exists('get_home_url') ? get_home_url() : get_option('home');
        $homePath = parse_url((string)$homeUrl, PHP_URL_PATH);
        $homePath = is_string($homePath) ? '/' . trim(rawurldecode($homePath), '/') : '/';
        $homePath = $homePath === '//' ? '/' : $homePath;
        $homePathWithoutTrailingSlash = $homePath === '/' ? '' : rtrim($homePath, '/');

        if ($homePathWithoutTrailingSlash !== ''
            && ($path === $homePathWithoutTrailingSlash
                || strpos($path, $homePathWithoutTrailingSlash . '/') === 0)) {
            $path = substr($path, strlen($homePathWithoutTrailingSlash));
        }

        $segments = array_values(array_filter(explode('/', trim($path, '/')), 'strlen'));

        if ( ! empty($segments)) {
            $firstLanguageCode = wpacuNormaliseWpmlLanguageCodeEarly(
                rawurldecode((string)reset($segments)),
                $activeLanguageCodes
            );

            if (wpacuWpmlCanUseLanguageDirectoryPrefixEarly()
                && $firstLanguageCode !== '') {
                $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = $firstLanguageCode;
                $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = 'directory_prefix';
                return $firstLanguageCode;
            }

            $lastLanguageCode = wpacuWpmlCanUseLanguageDirectorySuffixEarly()
                && count($segments) > 1
                ? wpacuNormaliseWpmlLanguageCodeEarly(
                    rawurldecode((string)end($segments)),
                    $activeLanguageCodes
                )
                : '';

            if ($lastLanguageCode !== '') {
                $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = $lastLanguageCode;
                $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = 'directory_suffix';
                return $lastLanguageCode;
            }
        }

        $defaultLanguageCode = isset($wpmlSettings['default_language'])
            ? wpacuNormaliseWpmlLanguageCodeEarly(
                $wpmlSettings['default_language'],
                $activeLanguageCodes
            )
            : '';

        $GLOBALS['wpacu_wpml_request_language_code'][$cacheKey] = $defaultLanguageCode;
        $GLOBALS['wpacu_wpml_request_language_source'][$cacheKey] = $defaultLanguageCode !== ''
            ? 'default'
            : '';

        return $defaultLanguageCode;
    }
}

if ( ! function_exists('wpacuGetWpmlRequestLanguageSourceForPluginRules') ) {
    /**
     * @param string $requestUri
     *
     * @return string
     */
    function wpacuGetWpmlRequestLanguageSourceForPluginRules($requestUri = '')
    {
        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $cacheKey = md5($host . '|' . $requestUri);

        wpacuGetWpmlRequestLanguageCodeForPluginRules($requestUri);

        return isset($GLOBALS['wpacu_wpml_request_language_source'][$cacheKey])
            ? (string)$GLOBALS['wpacu_wpml_request_language_source'][$cacheKey]
            : '';
    }
}

if ( ! function_exists('wpacuGetPostLanguageCodeEarly') ) {
    /**
     * @param int    $postId
     * @param string $postType
     *
     * @return string
     */
    function wpacuGetPostLanguageCodeEarly($postId, $postType = '')
    {
        $postId = absint($postId);
        $postType = trim((string)$postType);
        $cacheKey = $postId . '|' . $postType;

        if ($postId < 1) {
            return '';
        }

        if (isset($GLOBALS['wpacu_early_post_language_code'][$cacheKey])) {
            return $GLOBALS['wpacu_early_post_language_code'][$cacheKey];
        }

        if ( ! function_exists('wpacuGetAllActivePluginsFromDbOptionsTable')
            || ! in_array('sitepress-multilingual-cms/sitepress.php', wpacuGetAllActivePluginsFromDbOptionsTable(), true)) {
            $GLOBALS['wpacu_early_post_language_code'][$cacheKey] = '';
            return '';
        }

        global $wpdb;

        if ( ! isset($wpdb->prefix)) {
            $GLOBALS['wpacu_early_post_language_code'][$cacheKey] = '';
            return '';
        }

        $tableName = $wpdb->prefix . 'icl_translations';
        $suppressErrors = method_exists($wpdb, 'suppress_errors') ? $wpdb->suppress_errors() : null;

        if ($postType !== '') {
            $languageCode = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT language_code
                     FROM `{$tableName}`
                     WHERE element_id = %d
                       AND element_type = %s
                     LIMIT 1",
                    $postId,
                    'post_' . $postType
                )
            );
        } else {
            $languageCode = $wpdb->get_var(
                $wpdb->prepare(
                    "SELECT language_code
                     FROM `{$tableName}`
                     WHERE element_id = %d
                       AND element_type LIKE %s
                     LIMIT 1",
                    $postId,
                    'post\\_%'
                )
            );
        }

        if (method_exists($wpdb, 'suppress_errors')) {
            $wpdb->suppress_errors($suppressErrors);
        }

        $languageCode = is_string($languageCode) ? strtolower(trim($languageCode)) : '';
        $GLOBALS['wpacu_early_post_language_code'][$cacheKey] = $languageCode;

        return $languageCode;
    }
}

if ( ! function_exists('wpacuGetRelativePathForEarlyPostLookup') ) {
    /**
     * @param string $uri
     *
     * @return string
     */
    function wpacuGetRelativePathForEarlyPostLookup($uri)
    {
        $path = parse_url((string)$uri, PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '';
        $path = preg_replace('#/+#', '/', str_replace('\\', '/', $path));

        if ( ! is_string($path)) {
            return '';
        }

        $homeUrl = function_exists('get_home_url') ? get_home_url() : get_option('home');
        $homePath = parse_url((string)$homeUrl, PHP_URL_PATH);
        $homePath = is_string($homePath) ? '/' . trim(rawurldecode($homePath), '/') : '/';
        $homePath = $homePath === '//' ? '/' : $homePath;
        $homePathWithoutTrailingSlash = $homePath === '/' ? '' : rtrim($homePath, '/');

        if ($homePathWithoutTrailingSlash !== ''
            && ($path === $homePathWithoutTrailingSlash
                || strpos($path, $homePathWithoutTrailingSlash . '/') === 0)) {
            $path = substr($path, strlen($homePathWithoutTrailingSlash));
        }

        return trim((string)$path, '/');
    }
}

if ( ! function_exists('wpacuGetPostSlugPathEarly') ) {
    /**
     * @param int $postId
     *
     * @return string
     */
    function wpacuGetPostSlugPathEarly($postId)
    {
        static $cache = array();

        $postId = absint($postId);

        if ($postId < 1) {
            return '';
        }

        if (array_key_exists($postId, $cache)) {
            return $cache[$postId];
        }

        global $wpdb;

        if ( ! isset($wpdb->posts)) {
            $cache[$postId] = '';
            return '';
        }

        $slugs = array();
        $visited = array();
        $currentPostId = $postId;

        for ($depth = 0; $depth < 30 && $currentPostId > 0; $depth++) {
            if (isset($visited[$currentPostId])) {
                break;
            }

            $visited[$currentPostId] = true;
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT post_parent, post_name
                     FROM {$wpdb->posts}
                     WHERE ID = %d
                     LIMIT 1",
                    $currentPostId
                ),
                ARRAY_A
            );

            if ( ! is_array($row)) {
                break;
            }

            $postName = isset($row['post_name']) ? rawurldecode((string)$row['post_name']) : '';

            if ($postName !== '') {
                array_unshift($slugs, trim($postName, '/'));
            }

            $currentPostId = isset($row['post_parent']) ? absint($row['post_parent']) : 0;
        }

        $cache[$postId] = implode('/', $slugs);

        return $cache[$postId];
    }
}

if ( ! function_exists('wpacuFindSingularRequestContextBySlugEarly') ) {
    /**
     * Language-aware resolver used when the early rewrite resolver either chose
     * another WPML translation sharing the same slug or could not resolve the
     * singular request at all. It refuses equally plausible candidates.
     *
     * When the rewrite engine did not prove that the request is singular, a
     * strong post slug-path match is required. This prevents an unrelated 404 or
     * archive URL that merely ends in a known slug from being treated as a post.
     *
     * @param array $uriCandidates
     * @param array $globalRulesDbList
     * @param bool  $requireStrongPathMatch
     *
     * @return array
     */
    function wpacuFindSingularRequestContextBySlugEarly($uriCandidates, $globalRulesDbList, $requireStrongPathMatch = false)
    {
        global $wpdb;

        if ( ! isset($wpdb->posts)) {
            return array();
        }

        $metadata = wpacuGetSingularRequestRuleMetadataEarly($globalRulesDbList);
        $selectedPostIds = $metadata['post_ids'];
        $selectedPostTypes = $metadata['post_types'];
        $selectedTermTaxonomyIds = wpacuExpandTermTaxonomyIdsForPluginRules(
            $metadata['term_taxonomy_ids'],
            $globalRulesDbList
        );

        $requestLanguageCode = wpacuGetWpmlRequestLanguageCodeForPluginRules(
            isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : ''
        );

        foreach ((array)$uriCandidates as $uriCandidate) {
            $relativePath = wpacuGetRelativePathForEarlyPostLookup($uriCandidate);

            if ($relativePath === '') {
                continue;
            }

            $pathSegments = array_values(array_filter(explode('/', $relativePath), 'strlen'));

            if (empty($pathSegments)) {
                continue;
            }

            $lastSegment = rawurldecode((string)end($pathSegments));

            if ($lastSegment === '') {
                continue;
            }

            $slugCandidates = array($lastSegment);
            $encodedLastSegment = rawurlencode($lastSegment);

            if ($encodedLastSegment !== $lastSegment) {
                $slugCandidates[] = $encodedLastSegment;
            }

            $slugCandidates = array_values(array_unique($slugCandidates));
            $slugPlaceholders = implode(', ', array_fill(0, count($slugCandidates), '%s'));
            $sql = "SELECT ID, post_type, post_parent, post_name, post_status
                    FROM {$wpdb->posts}
                    WHERE post_name IN ({$slugPlaceholders})
                      AND post_type <> 'revision'
                      AND post_status NOT IN ('trash', 'auto-draft')";
            $queryArgs = $slugCandidates;

            // Constrain the fallback whenever the stored rule shape allows it.
            // Taxonomy-term rules can target terms attached to several post types,
            // so those requests retain the wider lookup.
            if ( ! empty($selectedPostIds)
                && empty($selectedPostTypes)
                && empty($selectedTermTaxonomyIds)) {
                $postIdPlaceholders = implode(', ', array_fill(0, count($selectedPostIds), '%d'));
                $sql .= " AND ID IN ({$postIdPlaceholders})";
                $queryArgs = array_merge($queryArgs, $selectedPostIds);
            } elseif ( ! empty($selectedPostTypes) && empty($selectedTermTaxonomyIds)) {
                $postTypePlaceholders = implode(', ', array_fill(0, count($selectedPostTypes), '%s'));
                $sql .= " AND post_type IN ({$postTypePlaceholders})";
                $queryArgs = array_merge($queryArgs, $selectedPostTypes);
            }

            $sql .= ' LIMIT 50';
            $rows = $wpdb->get_results($wpdb->prepare($sql, $queryArgs), ARRAY_A);

            if (empty($rows) || ! is_array($rows)) {
                continue;
            }

            $scoredRows = array();

            foreach ($rows as $row) {
                $postId = isset($row['ID']) ? absint($row['ID']) : 0;

                if ($postId < 1) {
                    continue;
                }

                $postType = isset($row['post_type']) ? (string)$row['post_type'] : '';
                $postLanguageCode = $requestLanguageCode !== ''
                    ? wpacuGetPostLanguageCodeEarly($postId, $postType)
                    : '';

                if ($requestLanguageCode !== ''
                    && $postLanguageCode !== ''
                    && $postLanguageCode !== $requestLanguageCode) {
                    continue;
                }

                $score = 1;

                if ($requestLanguageCode !== '' && $postLanguageCode === $requestLanguageCode) {
                    $score += 1000;
                }

                if (in_array($postId, $selectedPostIds, true)) {
                    $score += 200;
                }

                $postSlugPath = wpacuGetPostSlugPathEarly($postId);
                $hasStrongPathMatch = $postSlugPath !== ''
                    && $relativePath === $postSlugPath;

                if ($requireStrongPathMatch && ! $hasStrongPathMatch) {
                    continue;
                }

                if ($hasStrongPathMatch) {
                    $score += 100;
                }

                if ($postType !== '' && in_array($postType, $selectedPostTypes, true)) {
                    $score += 25;
                }

                $termTaxonomyIds = ! empty($selectedTermTaxonomyIds)
                    ? wpacuGetPostTermTaxonomyIdsEarly($postId)
                    : array();

                if ( ! empty($selectedTermTaxonomyIds)
                    && array_intersect($termTaxonomyIds, $selectedTermTaxonomyIds)) {
                    $score += 40;
                }

                $scoredRows[$postId] = array(
                    'score' => $score,
                    'context' => array(
                        'post_id'           => $postId,
                        'post_ids'          => array($postId),
                        'post_type'         => $postType,
                        'term_taxonomy_ids' => $termTaxonomyIds,
                        'source'            => 'post_slug_database_fallback'
                    )
                );
            }

            if (empty($scoredRows)) {
                continue;
            }

            uasort($scoredRows, static function ($rowA, $rowB) {
                $scoreA = isset($rowA['score']) ? (int)$rowA['score'] : 0;
                $scoreB = isset($rowB['score']) ? (int)$rowB['score'] : 0;

                if ($scoreA === $scoreB) {
                    return 0;
                }

                return ($scoreA > $scoreB) ? -1 : 1;
            });

            $rankedRows = array_values($scoredRows);
            $bestScore = isset($rankedRows[0]['score']) ? (int)$rankedRows[0]['score'] : 0;
            $secondScore = isset($rankedRows[1]['score']) ? (int)$rankedRows[1]['score'] : -1;

            if (count($rankedRows) === 1 || $bestScore > $secondScore) {
                return $rankedRows[0]['context'];
            }
        }

        return array();
    }
}

if ( ! function_exists('wpacuGetCurrentSingularRequestContextForPluginRules') ) {
    /**
     * Resolve the current singular request once and share its post ID, post type and
     * taxonomy relationships between all Plugins Manager rules.
     *
     * @param array  $globalRulesDbList
     * @param string $requestUriAsItIs
     *
     * @return array
     */
    function wpacuGetCurrentSingularRequestContextForPluginRules($globalRulesDbList, $requestUriAsItIs = '')
    {
        if ($requestUriAsItIs === '') {
            $requestUriAsItIs = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/';
        }

        $cacheKey = md5((string)$requestUriAsItIs);

        if (isset($GLOBALS['wpacu_current_singular_request_context'][$cacheKey])) {
            return $GLOBALS['wpacu_current_singular_request_context'][$cacheKey];
        }

        $metadata = wpacuGetSingularRequestRuleMetadataEarly($globalRulesDbList);

        if (empty($metadata['post_ids'])
            && empty($metadata['post_types'])
            && empty($metadata['term_taxonomy_ids'])) {
            $GLOBALS['wpacu_current_singular_request_context'][$cacheKey] = array();
            return array();
        }

        $needsTermTaxonomyContext = ! empty($metadata['term_taxonomy_ids']);
        $mappedContext = wpacuGetSingularRequestContextForPluginRules(
            $globalRulesDbList,
            $needsTermTaxonomyContext
        );

        if ( ! empty($mappedContext['post_id'])) {
            $GLOBALS['wpacu_current_singular_request_context'][$cacheKey] = $mappedContext;
            return $mappedContext;
        }

        $uriCandidates = wpacuGetWpmlAwareRequestUriCandidatesForPluginRules($requestUriAsItIs);
        $requestLanguageCode = wpacuGetWpmlRequestLanguageCodeForPluginRules($requestUriAsItIs);
        $requestLanguageSource = wpacuGetWpmlRequestLanguageSourceForPluginRules($requestUriAsItIs);
        $singularRewriteMatchedAnotherLanguage = false;
        $rewriteResolvedNonSingular = false;

        foreach ($uriCandidates as $uriCandidate) {
            $uriToPageType = wpacuUrlToPageType($uriCandidate);

            if ( ! empty($uriToPageType['is_taxonomy'])
                || ! empty($uriToPageType['is_archive_type'])) {
                $rewriteResolvedNonSingular = true;
                continue;
            }

            if (empty($uriToPageType['ID'])) {
                continue;
            }

            $resolvedPostType = isset($uriToPageType['post_type'])
                ? (string)$uriToPageType['post_type']
                : '';
            $resolvedLanguageCode = $requestLanguageCode !== ''
                ? wpacuGetPostLanguageCodeEarly((int)$uriToPageType['ID'], $resolvedPostType)
                : '';

            $isOriginalUriCandidate = (string)$uriCandidate === (string)$requestUriAsItIs;
            $enforceDetectedLanguage = ! ($requestLanguageSource === 'directory_suffix'
                && $isOriginalUriCandidate);

            if ($enforceDetectedLanguage
                && $requestLanguageCode !== ''
                && $resolvedLanguageCode !== ''
                && $resolvedLanguageCode !== $requestLanguageCode) {
                // The rewrite itself proved that this is a singular route, but
                // an early post_name lookup selected another WPML translation
                // sharing the same slug. A constrained language-aware lookup is
                // safe in this one situation.
                $singularRewriteMatchedAnotherLanguage = true;
                continue;
            }

            $context = wpacuHydrateSingularRequestContextEarly(array(
                'post_id'   => (int)$uriToPageType['ID'],
                'post_ids'  => array((int)$uriToPageType['ID']),
                'post_type' => $resolvedPostType,
                'source'    => ($uriCandidate === $requestUriAsItIs)
                    ? 'wordpress_rewrite'
                    : 'wpml_aware_wordpress_rewrite'
            ), $needsTermTaxonomyContext);

            if ( ! empty($context['post_id'])) {
                $GLOBALS['wpacu_current_singular_request_context'][$cacheKey] = $context;
                return $context;
            }
        }

        if ($rewriteResolvedNonSingular) {
            $GLOBALS['wpacu_current_singular_request_context'][$cacheKey] = array();
            return array();
        }

        /*
         * A URL context is intentionally not prebuilt for broad post-type and
         * taxonomy-term rules. On WPML/custom-permalink sites the early rewrite
         * set can therefore fail to resolve an otherwise valid singular URL.
         * Use the database slug fallback in both cases. If no rewrite matched at
         * all, require a strong slug-path match before accepting the candidate.
         */
        $context = wpacuFindSingularRequestContextBySlugEarly(
            $uriCandidates,
            $globalRulesDbList,
            ! $singularRewriteMatchedAnotherLanguage
        );
        $GLOBALS['wpacu_current_singular_request_context'][$cacheKey] = $context;

        return $context;
    }
}


if ( ! function_exists('wpacuGetCurrentAuthorArchiveUserIdForPluginRules') ) {
    /**
     * Resolve a selected author archive before regular plugins load.
     *
     * Final WPML author URLs are generated and stored while WordPress and WPML
     * are fully loaded. The early runtime performs an exact URL lookup first,
     * then falls back only to WordPress rewrite rules. It deliberately does not
     * guess a translated author base from an arbitrary two-segment path.
     *
     * @param array  $globalRulesDbList
     * @param string $requestUri
     *
     * @return int
     */
    function wpacuGetCurrentAuthorArchiveUserIdForPluginRules($globalRulesDbList, $requestUri = '')
    {
        if ( ! is_array($globalRulesDbList)) {
            return 0;
        }

        $requestUri = $requestUri !== ''
            ? (string)$requestUri
            : (isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '/');
        $host = isset($_SERVER['HTTP_HOST']) ? strtolower(trim((string)$_SERVER['HTTP_HOST'])) : '';
        $cacheKey = md5($host . '|' . $requestUri);

        if (isset($GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey])) {
            return (int)$GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey];
        }

        $mapKey = 'plugins_request_context_map';
        $map = isset($globalRulesDbList[$mapKey]) && is_array($globalRulesDbList[$mapKey])
            ? $globalRulesDbList[$mapKey]
            : array();

        if ( ! empty($map['author_archive_urls'])
            && is_array($map['author_archive_urls'])
            && isset($map['version'])
            && (int)$map['version'] === WPACU_PLUGINS_MANAGER_REQUEST_CONTEXT_MAP_VERSION) {
            foreach (wpacuGetComparableArchiveUrlKeysEarly($requestUri) as $urlKey) {
                if ( ! array_key_exists($urlKey, $map['author_archive_urls'])) {
                    continue;
                }

                $context = $map['author_archive_urls'][$urlKey];

                if ( ! is_array($context) || ! empty($context['ambiguous'])) {
                    $GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey] = 0;
                    return 0;
                }

                $authorUserId = ! empty($context['user_id']) ? (int)$context['user_id'] : 0;
                $GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey] = $authorUserId;

                return $authorUserId;
            }
        }

        $uriCandidates = function_exists('wpacuGetWpmlAwareRequestUriCandidatesForPluginRules')
            ? wpacuGetWpmlAwareRequestUriCandidatesForPluginRules($requestUri)
            : array($requestUri);

        foreach ($uriCandidates as $uriCandidate) {
            $uriToPageType = wpacuUrlToPageType($uriCandidate);
            $authorUserId = (
                isset($uriToPageType['page_type'], $uriToPageType['ID'])
                && $uriToPageType['page_type'] === 'author'
            ) ? (int)$uriToPageType['ID'] : 0;

            if ($authorUserId > 0) {
                $GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey] = $authorUserId;
                return $authorUserId;
            }
        }

        $GLOBALS['wpacu_current_author_archive_user_id'][$cacheKey] = 0;
        return 0;
    }
}

if ( ! function_exists('wpacuGetPlainPermalinkPositiveIntForPluginRules') ) {
    /**
     * Accept a plain-permalink object ID only when the complete scalar value is
     * a positive decimal integer. PHP casts such as (int) "12foo" or "12,34"
     * must never select another archive's Plugins Manager context.
     *
     * @param mixed $value
     *
     * @return int
     */
    function wpacuGetPlainPermalinkPositiveIntForPluginRules($value)
    {
        if ( ! is_scalar($value) || is_bool($value)) {
            return 0;
        }

        $value = trim((string)$value);

        if ($value === '' || ! preg_match('/^\d+$/D', $value)) {
            return 0;
        }

        $positiveInt = (int)$value;

        return $positiveInt > 0 ? $positiveInt : 0;
    }
}

if ( ! function_exists('wpacuGetPlainPermalinkTaxonomyContextForPluginRules') ) {
    /**
     * Resolve the built-in and explicit taxonomy query forms without relying
     * on rewrite rules, which can be empty when plain permalinks are enabled.
     *
     * @param array $queryArgs
     *
     * @return array
     */
    function wpacuGetPlainPermalinkTaxonomyContextForPluginRules($queryArgs)
    {
        if ( ! is_array($queryArgs)) {
            return array();
        }

        $taxonomy = '';
        $termId   = 0;
        $termSlug = '';

        if (isset($queryArgs['cat']) && ! is_array($queryArgs['cat'])) {
            $taxonomy = 'category';
            $termId   = wpacuGetPlainPermalinkPositiveIntForPluginRules($queryArgs['cat']);
        } elseif (isset($queryArgs['category_name']) && ! is_array($queryArgs['category_name'])) {
            $taxonomy = 'category';
            $termSlug = (string)$queryArgs['category_name'];
        } elseif (isset($queryArgs['tag_id']) && ! is_array($queryArgs['tag_id'])) {
            $taxonomy = 'post_tag';
            $termId   = wpacuGetPlainPermalinkPositiveIntForPluginRules($queryArgs['tag_id']);
        } elseif (isset($queryArgs['tag']) && ! is_array($queryArgs['tag'])) {
            $taxonomy = 'post_tag';
            $termSlug = (string)$queryArgs['tag'];
        } elseif (isset($queryArgs['taxonomy'], $queryArgs['term'])
            && ! is_array($queryArgs['taxonomy'])
            && ! is_array($queryArgs['term'])) {
            $taxonomy = sanitize_key($queryArgs['taxonomy']);
            $termSlug = (string)$queryArgs['term'];
        }

        if ($taxonomy === '' || ($termId < 1 && $termSlug === '')) {
            return array();
        }

        global $wpdb;

        if ($termId > 0) {
            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT t.term_id, tt.term_taxonomy_id
                     FROM {$wpdb->terms} AS t
                     INNER JOIN {$wpdb->term_taxonomy} AS tt ON tt.term_id = t.term_id
                     WHERE t.term_id = %d AND tt.taxonomy = %s
                     LIMIT 1",
                    $termId,
                    $taxonomy
                ),
                ARRAY_A
            );
        } else {
            $termSlug = rawurldecode(trim($termSlug, '/'));

            // A hierarchical path cannot be resolved safely by selecting only
            // its last segment; fail closed instead of applying another term's rules.
            if (strpos($termSlug, '/') !== false) {
                return array();
            }

            $row = $wpdb->get_row(
                $wpdb->prepare(
                    "SELECT t.term_id, tt.term_taxonomy_id
                     FROM {$wpdb->terms} AS t
                     INNER JOIN {$wpdb->term_taxonomy} AS tt ON tt.term_id = t.term_id
                     WHERE t.slug = %s AND tt.taxonomy = %s
                     LIMIT 1",
                    $termSlug,
                    $taxonomy
                ),
                ARRAY_A
            );
        }

        if ( ! is_array($row) || empty($row['term_id'])) {
            return array();
        }

        return array(
            'ID'               => (int)$row['term_id'],
            'term_taxonomy_id' => ! empty($row['term_taxonomy_id']) ? (int)$row['term_taxonomy_id'] : 0,
            'page_type'        => $taxonomy,
            'is_taxonomy'      => true,
            'context_key'      => 'taxonomy:' . $taxonomy . ':' . (int)$row['term_id']
        );
    }
}

if ( ! function_exists('wpacuPlainPermalinkAuthorExistsForPluginRules') ) {
    /**
     * Confirm a numeric plain-permalink author before broad author rules are
     * allowed to consume the early request context.
     *
     * @param int $authorUserId
     *
     * @return bool
     */
    function wpacuPlainPermalinkAuthorExistsForPluginRules($authorUserId)
    {
        $authorUserId = (int)$authorUserId;

        if ($authorUserId < 1) {
            return false;
        }

        global $wpdb;

        if ( ! isset($wpdb->users) || ! method_exists($wpdb, 'prepare') || ! method_exists($wpdb, 'get_var')) {
            return false;
        }

        return (int)$wpdb->get_var(
            $wpdb->prepare("SELECT ID FROM {$wpdb->users} WHERE ID = %d LIMIT 1", $authorUserId)
        ) === $authorUserId;
    }
}

if ( ! function_exists('wpacuGetValidPlainPermalinkDatePartsForPluginRules') ) {
    /**
     * Validate date archive query variables before exposing an early archive
     * context. An empty array means either no date route or an invalid date.
     *
     * @param array $queryArgs
     *
     * @return array
     */
    function wpacuGetValidPlainPermalinkDatePartsForPluginRules($queryArgs)
    {
        if ( ! is_array($queryArgs)) {
            return array();
        }

        if (array_key_exists('m', $queryArgs)) {
            if (is_array($queryArgs['m'])
                || ! preg_match('/^\d{4}(?:\d{2}(?:\d{2})?)?$/', (string)$queryArgs['m'])) {
                return array();
            }

            $compactDate = (string)$queryArgs['m'];
            $year = (int)substr($compactDate, 0, 4);

            if ($year < 1) {
                return array();
            }

            if (strlen($compactDate) >= 6) {
                $month = (int)substr($compactDate, 4, 2);

                if ($month < 1 || $month > 12) {
                    return array();
                }

                if (strlen($compactDate) === 8) {
                    $day = (int)substr($compactDate, 6, 2);

                    if ( ! checkdate($month, $day, $year)) {
                        return array();
                    }
                }
            }

            return array('m' => $compactDate);
        }

        $dateParts = array();

        foreach (array('year', 'monthnum', 'day', 'w') as $dateQueryVar) {
            if ( ! array_key_exists($dateQueryVar, $queryArgs)) {
                continue;
            }

            if (is_array($queryArgs[$dateQueryVar])
                || ! preg_match('/^\d+$/', (string)$queryArgs[$dateQueryVar])) {
                return array();
            }

            $dateParts[$dateQueryVar] = (int)$queryArgs[$dateQueryVar];
        }

        if (empty($dateParts)) {
            return array();
        }

        if (isset($dateParts['year']) && ($dateParts['year'] < 1 || $dateParts['year'] > 9999)) {
            return array();
        }

        if (isset($dateParts['monthnum']) && ($dateParts['monthnum'] < 1 || $dateParts['monthnum'] > 12)) {
            return array();
        }

        if (isset($dateParts['day']) && ($dateParts['day'] < 1 || $dateParts['day'] > 31)) {
            return array();
        }

        if (isset($dateParts['w']) && ($dateParts['w'] < 1 || $dateParts['w'] > 53)) {
            return array();
        }

        if (isset($dateParts['monthnum'], $dateParts['day'])) {
            $validationYear = isset($dateParts['year']) ? $dateParts['year'] : 2000;

            if ( ! checkdate($dateParts['monthnum'], $dateParts['day'], $validationYear)) {
                return array();
            }
        }

        return $dateParts;
    }
}

if ( ! function_exists( 'wpacuUrlToPageType') ) {
    /**
     * Checks whether the supplied URI represents the homepage in the context
     * of the current request.
     *
     * @param string $url Usually the current request URI.
     *
     * @return array
     */
	function wpacuUrlToPageType( $url )
	{
        $cacheKeyName = 'wpacu_url_to_page_type';
        $cacheKey     = md5((string)$url);

        if ( ! isset($GLOBALS[$cacheKeyName]) || ! is_array($GLOBALS[$cacheKeyName]) ) {
            $GLOBALS[$cacheKeyName] = array();
        }

        if (array_key_exists($cacheKey, $GLOBALS[$cacheKeyName])) {
            return $GLOBALS[$cacheKeyName][$cacheKey];
        }

		if ( wpacuIsHomePageUrl($url) ) {
            $GLOBALS[$cacheKeyName][$cacheKey] = array();
			return array(); // it was already detected as the home page, so stop here
		}

		global $wp_rewrite;

		if ( ! isset( $wp_rewrite ) ) {
			require_once ABSPATH . WPINC . '/rewrite.php';
			$wp_rewrite = new WP_Rewrite();
		}

		$host_from_url_parameter = parse_url( $url, PHP_URL_HOST );
		$site_home_url_host      = parse_url( home_url(), PHP_URL_HOST );

		// If it's not a URI, but a URL (passed as a parameter)
		// compare it with the home_url() to make sure it belongs to the same host
		// $site_home_url_host should never be null, but you never know how it's altered by a 3rd party code
		if ($host_from_url_parameter !== null && $site_home_url_host !== null) {
			$host_from_url_parameter = str_replace( 'www.', '', $host_from_url_parameter );
			$site_home_url_host      = str_replace( 'www.', '', $site_home_url_host );

			// Bail early if the URL does not belong to this site.
			if ( $host_from_url_parameter && $host_from_url_parameter !== $site_home_url_host ) {
				$GLOBALS[$cacheKeyName][$cacheKey] = array();
				return array();
			}
		}

		// First, check to see if there is a 'p=N' or 'page_id=N' to match against.
		if ( preg_match( '#[?&](p|page_id|attachment_id)=(\d+)#', $url, $values ) ) {
			$id = absint( $values[2] );
			if ( $id ) {
				global $wpdb;
				$sql = <<<SQL
SELECT ID, post_type FROM `{$wpdb->posts}` WHERE ID='{$id}'
SQL;
				$post_result = $wpdb->get_row( $sql, ARRAY_A );

				$to_return = (! empty($post_result)) ? $post_result : array();

				$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
				return $to_return;
			}
		}

		// Search page: /?s=keyword was used instead of /search/keyword
        $queryString = parse_url($url, PHP_URL_QUERY);
        $queryArgs   = array();

        if (is_string($queryString)) {
            parse_str($queryString, $queryArgs);
        }

        if (array_key_exists('s', $queryArgs)) {
			$to_return = array(
				'page_type'       => 'search',
				'is_archive_type' => true,
                'context_key'     => 'search'
			);

			$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
			return $to_return;
		}

        // Author archives using plain query-string permalinks.
        if (isset($queryArgs['author']) && ! is_array($queryArgs['author'])) {
            $authorUserId = wpacuGetPlainPermalinkPositiveIntForPluginRules($queryArgs['author']);

            if (wpacuPlainPermalinkAuthorExistsForPluginRules($authorUserId)) {
                $to_return = array(
                    'ID'              => $authorUserId,
                    'page_type'       => 'author',
                    'is_archive_type' => true,
                    'context_key'     => 'author:' . $authorUserId
                );

                $GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
                return $to_return;
            }
        }

        if (isset($queryArgs['author_name']) && ! is_array($queryArgs['author_name'])) {
            $authorName   = sanitize_title((string)$queryArgs['author_name']);
            $authorUserId = $authorName !== '' ? (int)wpacuIsAuthorPage($authorName) : 0;

            if ($authorUserId > 0) {
                $to_return = array(
                    'ID'              => $authorUserId,
                    'page_type'       => 'author',
                    'is_archive_type' => true,
                    'context_key'     => 'author:' . $authorUserId
                );

                $GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
                return $to_return;
            }
        }

        // Date archives using `m=YYYYMMDD` or the expanded date query vars.
        $dateParts = wpacuGetValidPlainPermalinkDatePartsForPluginRules($queryArgs);

        if ( ! empty($dateParts)) {
            $to_return = array(
                'page_type'       => 'date',
                'is_archive_type' => true,
                'date_parts'      => $dateParts,
                'context_key'     => 'date:' . http_build_query($dateParts, '', '&', PHP_QUERY_RFC3986)
            );

            $GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
            return $to_return;
        }

        $plainTaxonomyContext = wpacuGetPlainPermalinkTaxonomyContextForPluginRules($queryArgs);

        if ( ! empty($plainTaxonomyContext)) {
            $GLOBALS[$cacheKeyName][$cacheKey] = $plainTaxonomyContext;
            return $plainTaxonomyContext;
        }

		// Custom Post Type archive using plain query-string permalinks, e.g. /?post_type=book
		if (isset($queryArgs['post_type']) && ! is_array($queryArgs['post_type'])) {
			$archivePostType = sanitize_key($queryArgs['post_type']);
			$otherRoutingQueryVars = array(
				'p', 'page_id', 'attachment_id', 'name', 'pagename',
				'author', 'author_name', 'year', 'monthnum', 'day', 'm',
				'cat', 'category_name', 'tag', 'tag_id', 'taxonomy', 'term'
			);
			$isAnotherRoute = false;

			foreach ($otherRoutingQueryVars as $routingQueryVar) {
				if (array_key_exists($routingQueryVar, $queryArgs)) {
					$isAnotherRoute = true;
					break;
				}
			}

			if ($archivePostType !== ''
				&& ! $isAnotherRoute
				&& ! array_key_exists($archivePostType, $queryArgs)) {
				$to_return = array(
					'page_type'       => 'custom_post_type_archive_' . $archivePostType,
					'post_type'       => $archivePostType,
					'is_archive_type' => true
				);

				$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
				return $to_return;
			}
		}

		// Get rid of the #anchor.
		$url_split = explode( '#', $url );
		$url       = $url_split[0];

		// Get rid of URL ?query=string.
		$url_split = explode( '?', $url );
		$url       = $url_split[0];

		// Set the correct URL scheme.
		$scheme = parse_url( home_url(), PHP_URL_SCHEME );
		$url    = set_url_scheme( $url, $scheme );

		// Add 'www.' if it is absent and should be there.
		if ( false !== strpos( home_url(), '://www.' ) && false === strpos( $url, '://www.' ) ) {
			$url = str_replace( '://', '://www.', $url );
		}

		// Strip 'www.' if it is present and shouldn't be.
		if ( false === strpos( home_url(), '://www.' ) ) {
			$url = str_replace( '://www.', '://', $url );
		}

        if ( trim( $url, '/' ) === home_url() && 'page' === get_option( 'show_on_front' ) ) {
            $page_on_front = get_option( 'page_on_front' );
            $getPost       = $page_on_front ? get_post( $page_on_front ) : null;

            if ( $getPost instanceof WP_Post && $getPost->post_type ) {
                $to_return = array(
                    'ID'        => (int) $page_on_front,
                    'post_type' => $getPost->post_type,
                );

                $GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
                return $to_return;
            }
        }

		// Compatibility with other plugins
		// If the request URI is just a forward slash, then do not do any extra checks as it's not a WooCommerce product page
		if ( ! ($url === '' || $url === '/') ) {
			global $wpdb;

			if ( ! isset($GLOBALS['wpacu_active_plugins_from_db']) ) {
				$sqlQuery          = <<<SQL
SELECT option_value FROM `{$wpdb->prefix}options` WHERE option_name='active_plugins'
SQL;
				$activePluginsJson = $wpdb->get_var( $sqlQuery );
				$activePlugins = maybe_unserialize($activePluginsJson) ?: array();

				$GLOBALS['wpacu_active_plugins_from_db'] = $activePlugins;
			} else {
				$activePlugins = $GLOBALS['wpacu_active_plugins_from_db'];
			}
			$isPremmercePermalinkManager = in_array( 'woo-permalink-manager/premmerce-url-manager.php', $activePlugins)
                                        || in_array( 'woo-permalink-manager-premium/premmerce-url-manager.php', $activePlugins );

			if ( $isPremmercePermalinkManager && in_array( 'woocommerce/woocommerce.php', $activePlugins ) ) {
                // Match "product" post type pages if their URL structure is changed
                include_once 'mu-plugins/_compatible/_premmerce-woocommerce-product-filter.php';

				$premmerceResult = wpacuIsPremmerceWooCommerceProductPage( $url );

				if ( ! empty( $premmerceResult ) ) {
					$GLOBALS[$cacheKeyName][$cacheKey] = $premmerceResult;

					return $premmerceResult;
				}
			}
		}

		// Check to see if we are using rewrite rules.
		$rewrite = wpacuGetRewriteRules();

		// Not using rewrite rules, and 'p=N' and 'page_id=N' methods failed, so we're out of options.
		if ( empty( $rewrite ) ) {
			$GLOBALS[$cacheKeyName][$cacheKey] = array();
			return array();
		}

		// Strip 'index.php/' if we're not using path info permalinks.
		if ( ! $wp_rewrite->using_index_permalinks() ) {
			$url = str_replace( $wp_rewrite->index . '/', '', $url );
		}

		if ( false !== strpos( trailingslashit( $url ), home_url( '/' ) ) ) {
			// Chop off http://domain.com/[path].
			$url = str_replace( home_url(), '', $url );
		} else {
			// Chop off /path/to/blog.
			$home_path = parse_url( home_url( '/' ) );
			$home_path = isset( $home_path['path'] ) ? $home_path['path'] : '';
			$url       = preg_replace( sprintf( '#^%s#', preg_quote( $home_path ) ), '', trailingslashit( $url ) );
		}

		// Trim leading and lagging slashes.
		$url = trim( $url, '/' );

		$request = $url;

		$possible_post_types = array();

		// Look for matches.
		$request_match = $request;

		foreach ( (array) $rewrite as $queryKey => $query ) {
			if ( strpos( $query, '?post_type=' ) !== false ) {
				list( , $post_type_to_append ) = explode( '?post_type=', $query );

				if ( strpos( $post_type_to_append, '&' ) === false ) {
					$possible_post_types[] = $post_type_to_append;
					}
			}

			// Special cases
			if ( strpos( $queryKey, 'template/') !== false && strpos($query, '?bricks_template=') !== false ) {
				$possible_post_types[] = 'bricks_template';
			}
		}

		// This is to avoid going through most of the array if a category page is visited
        // As the match will take place quicker, and extra time and resources are saved

        if (strpos($request_match, 'category/') === 0) {
            $rewrite = array_merge(array('category/(.+?)/?$' => 'index.php?category_name=$matches[1]'), $rewrite);
        }

		$postTypeQueryVars = array();

        foreach ( get_post_types(array(), 'objects') as $postType => $postTypeObj ) {
        	if ( ! empty($postTypeObj->query_var) ) {
        		$postTypeQueryVars[$postTypeObj->query_var] = $postType;
        	}
        }

        $allPossiblePostTypes = wpacuGetAllPossiblePostTypes();

		foreach ( (array) $rewrite as $match => $query ) {
			// If the requesting file is the anchor of the match,
			// prepend it to the path info.
			if ( ! empty( $url ) && ( $url != $request ) && ( strpos( $match, $url ) === 0 ) ) {
				$request_match = $url . '/' . $request;
			}

            if ( preg_match( "#^$match#", $request_match, $matches ) ) {
				// Got a match.
				// Trim the query of everything up to the '?'.
				$query = preg_replace( '!^.+\?!', '', $query );

				// Substitute the substring matches into the query.
				$query = addslashes( WP_MatchesMapRegex::apply( $query, $matches ) );

				// Filter out non-public query vars.
				parse_str( $query, $query_vars );

				$query = array();

				foreach ( $query_vars as $key => $value ) {
					if ( $key === 'pagename' ) { // Page, including hierarchical pages
						$query['pagename'] = $value;

					} elseif ( $key === 'name' ) { // Post, Attachment
						$query['name'] = $value;
					} elseif ($key === 'post_type' && ! is_array($value)) {
						$postTypeFromRewrite = sanitize_key($value);

						if ($postTypeFromRewrite !== '') {
							/*
							 * Archive rewrite examples:
							 * index.php?post_type=book
							 * index.php?post_type=book&paged=$matches[1]
							 *
							 * Some singular rewrites also use post_type together with
							 * name. The final archive check therefore runs only when no
							 * singular or taxonomy route was detected.
							 */
							$query['post_type']         = $postTypeFromRewrite;
							$query['post_type_archive'] = $postTypeFromRewrite;
						}
					}

					// [Taxonomy]
					elseif ($key === 'category_name') {
						$query['taxonomy'] = array('name' => 'category', 'value' => $value);
					} elseif ($key === 'tag') {
						$query['taxonomy'] = array('name' => 'post_tag', 'value' => $value);
					} elseif ($value && ($termId = wpacuIsTaxonomyRecord($key, $value))) {
						$query['taxonomy'] = array('name' => $key, 'value' => $value, 'term_id' => $termId);
					}
					// [/Taxonomy]

					// [Archive Page Types]
						// [Search Page: List of posts based on the standard WordPress search]
						elseif ($key === 's') {
							$query['search'] = array('name' => $key, 'value' => $value);
						}
						// [/Search Page: List of posts based on the standard WordPress search]

						// [Author Page: List of posts belonging to a specific author]
						elseif ($key === 'author_name' && ($userId = wpacuIsAuthorPage($value))) {
							$query['author'] = array('name' => $key, 'value' => $value, 'user_id' => $userId);
						}
						// [/Author Page: List of posts belonging to a specific author]

						// [Date Archive]
						elseif ($key === 'year' && isset($query_vars['monthnum'])) {
							$query['date'] = array('name' => 'date');
						}
						// [/Date Archive]
					// [/Archive Page Types]

					// [Custom Post Types]
                    elseif ($value && isset($postTypeQueryVars[$key])) {
                    	$query['name']      = $value;
                    	$query['post_type'] = $postTypeQueryVars[$key];

                    }

					elseif ( $value && (in_array($key, $possible_post_types, true) || in_array($key, $allPossiblePostTypes, true)) ) {
                        $query['name']      = $value;
                        $query['post_type'] = $key;
					}
					// [/Custom Post Types]

                    if ( ! empty($query['name']) || ! empty($query['pagename']) ) { // Already found? Stop here!
                    	break;
                    }

					}

                if ( ! empty($query['pagename']) ) {
                	$pagePath = rawurldecode(trim($query['pagename'], '/'));

                	$pageByPath = get_page_by_path(
                		$pagePath,
                		OBJECT,
                		'page'
                	);

                	if ($pageByPath instanceof WP_Post) {
                		$to_return = array(
                			'ID'          => (int) $pageByPath->ID,
                			'post_type'   => $pageByPath->post_type,
                			'post_status' => $pageByPath->post_status
                		);

                		$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;

                		return $to_return;
                	}
                }

				global $wpdb;

				if ( isset( $query['name'] ) && $query['name'] &&
				     (strpos($query['name'], '/') === false) &&
				     (strpos($query['name'], "'") === false) &&
				     (strpos($query['name'], '?') === false) ) {
                    $postNameForDbCall = $query['name'];

                    if ($query['name'] !== rawurlencode($query['name'])) {
                    	// The URI contains special characters (e.g. Greek, Romanian, Spanish, etc.)
                    	$postNameForDbCall = rawurlencode($query['name']);
                    }

                    /*
                     * This is a post ('post', 'page', 'attachment' or a custom post type)
                     */
                    $sqlQuery = "
                    	SELECT ID, post_type, post_status
                    	FROM `{$wpdb->posts}`
                    	WHERE post_name = %s
                    ";

                    $sqlQueryArgs = array($postNameForDbCall);

                    if ( ! empty($query['post_type']) ) {
                    	$sqlQuery .= ' AND post_type = %s';
                    	$sqlQueryArgs[] = $query['post_type'];
                    }

                    $sqlQuery .= ' LIMIT 1';

                    $sqlQueryFinal = $wpdb->prepare($sqlQuery, $sqlQueryArgs);

					$postResult = $wpdb->get_row( $sqlQueryFinal, ARRAY_A );

					if ( ! empty( $postResult ) ) {
						$to_return = $postResult;

						$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
						return $to_return;
					}
				} elseif (isset($query['taxonomy']['name'], $query['taxonomy']['value']) && in_array($query['taxonomy']['name'], array('category', 'post_tag'), true)) {
					//
					// This is a category page (taxonomy: category), thus get the targeted category
					// e.g. if it's a sub-category, make sure to fetch its slug, not the parent category that also has the slug within the URI
					//
					$taxLongSlug = trim($query['taxonomy']['value'], '/');

					if (strpos($taxLongSlug, '/') !== false) {
						$taxSlug = substr($taxLongSlug, strrpos($taxLongSlug, '/') + 1);
					} else {
						$taxSlug = $taxLongSlug;
					}

					$tax = get_term_by( 'slug', $taxSlug, $query['taxonomy']['name'] );

					if (isset($tax->term_id) && $tax->term_id) {
						$to_return = array(
							'ID'               => (int)$tax->term_id,
		                    'term_taxonomy_id' => isset($tax->term_taxonomy_id) ? (int)$tax->term_taxonomy_id : 0,
		                    'tax_data'         => $tax,
		                    'page_type'        => $query['taxonomy']['name'],
							'is_taxonomy'      => true
						);

						$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
						return $to_return;
					}
				} elseif (isset($query['taxonomy']['name'], $query['taxonomy']['value'], $query['taxonomy']['term_id'])) {
                    $tax = get_term((int)$query['taxonomy']['term_id'], $query['taxonomy']['name']);

					$to_return = array(
						'ID'               => (int)$query['taxonomy']['term_id'],
                        'term_taxonomy_id' => ($tax instanceof WP_Term) ? (int)$tax->term_taxonomy_id : 0,
                        'tax_data'         => ($tax instanceof WP_Term) ? $tax : null,
	                    'page_type'        => $query['taxonomy']['name'],
	                    'is_taxonomy'      => true
					);

					$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
					return $to_return;
				} elseif (isset($query['search']['name'], $query['search']['value'])) {
					$to_return = array(
						'page_type'       => 'search',
						'is_archive_type' => true
					);

					$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
					return $to_return;
				} elseif (isset($query['author']['name'], $query['author']['value'], $query['author']['user_id'])) {
					$to_return = array(
						'ID'              => $query['author']['user_id'],
						'page_type'       => 'author',
						'is_archive_type' => true
					);

					$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
					return $to_return;
				} elseif (isset($query['date']['name'])) {
					$to_return = array(
						'page_type'       => 'date',
						'is_archive_type' => true
					);

					$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
					return $to_return;
				} elseif ( ! empty($query['post_type_archive'])
					&& empty($query['name'])
					&& empty($query['pagename'])
					&& empty($query['taxonomy'])
					&& empty($query['search'])
					&& empty($query['author'])
					&& empty($query['date'])) {
					$archivePostType = sanitize_key($query['post_type_archive']);

					$to_return = array(
						'page_type'       => 'custom_post_type_archive_' . $archivePostType,
						'post_type'       => $archivePostType,
						'is_archive_type' => true
					);

					$GLOBALS[$cacheKeyName][$cacheKey] = $to_return;
					return $to_return;
				}

				}
		}

		$GLOBALS[$cacheKeyName][$cacheKey] = array();
		return array();
	}
}

// REST Request
// If "WPACU_LOAD_ON_REST_CALLS" constant is set to "true" on wp-config.php
// Then DO NOT disable Asset CleanUp on REST calls as some experienced users might want to unload useless plugins on those REST calls
// The following code should be placed BEFORE the inclusion of "wp-settings.php" - e.g. require_once(ABSPATH . 'wp-settings.php');
// define('WPACU_LOAD_ON_REST_CALLS', true);
if (assetCleanUpIsRestCall()) {
	// Situation 1: If the user did not use "WPACU_LOAD_ON_REST_CALLS", then Asset CleanUp Pro would not load
	if ( ! wpacuIsDefinedConstant('WPACU_LOAD_ON_REST_CALLS') ) {
		add_filter( 'wpacu_plugin_no_load', '__return_true' );
	}

	// Situation 2: The user has chosen to load the plugin when REST calls are made
	// Only allow unloading rules as everything else (e.g. minify CSS/JS) is irrelevant in this case
	elseif ( ! defined('WPACU_ALLOW_ONLY_UNLOAD_RULES') ) {
		define( 'WPACU_ALLOW_ONLY_UNLOAD_RULES', true );
	}
}
