<?php
namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUpPro\MainPro;
use WpAssetCleanUpPro\PositionsPro;

/**
 * Class OptimizeCssPro
 * @package WpAssetCleanUpPro
 */
class OptimizeCssPro
{
    /**
	 * @param $htmlSource
	 *
	 * @return string
	 */
	public static function changeCssPosition($htmlSource)
	{
		return PositionsPro::doChanges($htmlSource);
	}

    /**
     * @param $htmlSource
     *
     * @return string
     */
    public static function mediaQueryLoadCss($htmlSource)
    {
        $matchesSourcesFromTags = MainPro::anyMediaQueryLoadAssetsFor($htmlSource, 'styles');

        if ( ! empty($matchesSourcesFromTags) ) {
            $htmlSource = MatchMediaLoadPro::alterHtmlSourceForMediaQueriesLoad($htmlSource, $matchesSourcesFromTags, 'styles');
        }

        return $htmlSource;
    }

    /**
     * @param $skipTagsContaining
     *
     * @return array
     */
    public static function skipInlineTagsContaining($skipTagsContaining)
    {
        // If a media query rule was applied, the file is meant to load in specific situations (e.g. only on mobile), thus do not inline it and load everything in any situation
        $skipTagsContaining[] = 'data-wpacu-applied-media-query';

        return $skipTagsContaining;
    }

    /**
     * @param $noScripts
     *
     * @return string
     */
    public static function appendNoScriptCssLinkTags($noScripts)
    {
        $linkTagsMediaQueryFallback = ObjectCache::wpacu_cache_get('wpacu_link_tags_fallback');

        if ( ! empty($linkTagsMediaQueryFallback) ) {
            foreach ($linkTagsMediaQueryFallback as $linkTagFallback) {
                $noScripts .= '<noscript>'.$linkTagFallback.'</noscript>'."\n";
            }
        }

        return $noScripts;
    }
}
