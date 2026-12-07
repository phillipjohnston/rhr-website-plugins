<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Misc;
use WpAssetCleanUp\Preloads;

/**
 * Class PreloadsPro
 * @package WpAssetCleanUpPro
 */
class PreloadsPro
{
    /**
     * In case "Minify CSS" is enabled in WP Fastest Cache,
     * make sure the deferred Asset CleanUp Pro's CSS links (from BODY)
     * are also updated with the minified version
     *
	 * @param string $buffer
	 *
	 * @return mixed
	 */
	public static function wpfcUpdateDeferredCssLinks($buffer)
    {
    	if (Preloads::preventPreload()) {
    		return $buffer;
	    }

	    preg_match_all('#<link[^>]*preload[^>]*' . 'data-href-before=([\'"])(.*)([\'"])'.'*'. 'href=([\'"])(.*)([\'"])' . '.*(>)#Usmi', $buffer, $matchesSourcesFromLinkTags, PREG_SET_ORDER);

	    if (! empty($matchesSourcesFromLinkTags)) {
		    $toLaterClear = array();

		    foreach ($matchesSourcesFromLinkTags as $linkTagArray) {
			    $linkHrefBefore = isset($linkTagArray[2]) ? trim($linkTagArray[2], '"\' ') : false;
			    $linkHref = isset($linkTagArray[5]) ? trim($linkTagArray[5]) : false;

                if ( ! $linkHrefBefore || ! $linkHref ) {
                    continue;
                }

			    // Do the replacement for the deferred CSS
			    $buffer = str_replace("'".$linkHrefBefore."';", "'".$linkHref."';", $buffer);

			    $toLaterClear[] = "data-href-before='".$linkHrefBefore."'";
		    }

		    $buffer = str_replace($toLaterClear, '', $buffer);
	    }

	    return $buffer;
    }

    /**
     * Preloading will not be applied if a "match query load" rule is already applied.
     *
     * @param bool   $skip
     * @param string $htmlTag
     * @param string $handle
     *
     * @return bool
     */
    public static function skipCssTagIfMediaQueryLoadIsApplied($skip, $htmlTag, $handle)
    {
        if ($skip) {
            return true;
        }

        return strpos($htmlTag, 'data-wpacu-apply-media-query') !== false;
    }

    /**
     * Preloading will not be applied if a "match query load" rule is already applied.
     *
     * @param bool   $skip
     * @param string $htmlTag
     * @param string $handle
     *
     * @return bool
     */
    public static function skipJsTagIfMediaQueryLoadIsApplied($skip, $htmlTag, $handle)
    {
        if ($skip) {
            return true;
        }

        return strpos($htmlTag, 'data-wpacu-apply-media-query') !== false;
    }

    /**
     * @param string $htmlTag
     * @param string $handle
     *
     * @return string
     */
    public static function maybeAddHardcodedCssIdAttr($htmlTag, $handle)
    {
        if (strncmp($handle, 'wpacu_hardcoded_', 16) !== 0) {
            return $htmlTag;
        }

        if (strpos($htmlTag, ' id=') !== false || strpos($htmlTag, '<link id=') !== false) {
            return $htmlTag;
        }

        return str_replace('<link ', '<link id=\''.$handle.'-css\' ', $htmlTag);
    }

    /**
     * @param string $htmlTag
     * @param string $handle
     *
     * @return string
     */
    public static function maybeAddHardcodedJsIdAttr($htmlTag, $handle)
    {
        if (strncmp($handle, 'wpacu_hardcoded_', 16) !== 0) {
            return $htmlTag;
        }

        if (strpos($htmlTag, ' id=') !== false || strpos($htmlTag, '<script id=') !== false) {
            return $htmlTag;
        }

        return str_replace('<script ', '<script id=\''.$handle.'-js\' ', $htmlTag);
    }

    /**
     * @param string $conditional
     * @param string $linkTag
     * @param string $linkHandle
     *
     * @return string
     */
    public static function maybeGetHardcodedStyleConditionalComment($conditional, $linkTag, $linkHandle)
    {
        if ($conditional || strncmp($linkHandle, 'wpacu_hardcoded_', 16) !== 0) {
            return $conditional;
        }

        return Misc::getValueFromTag($linkTag, 'data-wpacu-cond-comm');
    }

    /**
     * @param string $conditional
     * @param string $scriptTag
     * @param string $scriptHandle
     *
     * @return string
     */
    public static function maybeGetHardcodedScriptConditionalComment($conditional, $scriptTag, $scriptHandle)
    {
        if ($conditional || strncmp($scriptHandle, 'wpacu_hardcoded_', 16) !== 0) {
            return $conditional;
        }

        return Misc::getValueFromTag($scriptTag, 'data-wpacu-cond-comm');
    }
}
