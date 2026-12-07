<?php
namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\FileSystem;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\OptimiseAssets\OptimizeJs;
use WpAssetCleanUp\Regex;
use WpAssetCleanUpPro\MainPro;

/**
 * Class OptimizeJsPro
 * @package WpAssetCleanUpPro
 */
class OptimizeJsPro
{
    /**
     * @param $htmlSource
     *
     * @return string
     */
    public static function mediaQueryLoadJs($htmlSource)
    {
        $matchesSourcesFromTags = MainPro::anyMediaQueryLoadAssetsFor($htmlSource, 'scripts');

        if ( ! empty($matchesSourcesFromTags) ) {
            $htmlSource = MatchMediaLoadPro::alterHtmlSourceForMediaQueriesLoad($htmlSource, $matchesSourcesFromTags, 'scripts');
        }

        return $htmlSource;
    }

    /**
     * @param $htmlSource
     *
     * @return mixed
     */
    public static function inlineJs($htmlSource)
    {
        if (self::isInlineJsEnabled()) {
            $htmlSource = self::doInline($htmlSource);
        }

        return $htmlSource;
    }

    /**
     * @param $htmlSource
     *
     * @return mixed
     */
    public static function moveScriptsToBody($htmlSource)
    {
        return self::moveScriptsFromHeadToBody($htmlSource);
    }

    /**
     * @return array
     */
    public static function getAllInlineChosenPatterns()
    {
        $inlineJsFilesPatterns = trim(Main::instance()->settings['inline_js_files_list']);

        if ($inlineJsFilesPatterns === '') {
            return array();
        }

        return Regex::splitRules($inlineJsFilesPatterns);
    }

	/**
	 * @return bool
	 */
	public static function isInlineJsEnabled()
	{
		$isEnabledInSettingsWithListOrAuto = (Main::instance()->settings['inline_js_files'] &&
		                                      (trim(Main::instance()->settings['inline_js_files_list']) !== '' || self::isAutoInlineEnabled()));

		if (! $isEnabledInSettingsWithListOrAuto) {
			return false;
		}

		// Deactivate it for debugging purposes via query string /?wpacu_no_inline_js
		if ( isset($_GET['wpacu_no_inline_js']) ) {
			return false;
		}

		// Finally, return true
		return true;
	}

	/**
	 * @param $htmlSource
	 *
	 * @return mixed
	 */
	public static function doInline($htmlSource)
	{
        $skipTagsContaining = array(
            // Do not inline the admin bar SCRIPT file, saving resources as it's shown for the logged-in user only
            '/wp-includes/js/admin-bar',

            // They were preloaded for a reason, leave them
            'data-wpacu-to-be-preloaded-basic='
        );

        // Skip any SCRIPT tags within conditional comments (e.g. Internet Explorer ones)
        // Note: "\ssrc" is clearly mentioned to avoid matching anything like "wpacu-handle-name-here-src" in case a media query rule was applied (it has priority)
        preg_match_all('#<script[^>]*(type|\ssrc)(|\s+)=(|\s+)[^>]*(>)(.*)</script>#Usmi', OptimizeCommon::cleanerHtmlSource($htmlSource), $matchesSourcesFromTags, PREG_SET_ORDER);

        $allPatterns = self::getAllInlineChosenPatterns();

		// In case automatic inlining is used
		$belowSizeInput = (int)Main::instance()->settings['inline_js_files_below_size_input'];

		if ($belowSizeInput === 0) {
			$belowSizeInput = 1; // needs to have a minimum value
		}

		if (! empty($matchesSourcesFromTags)) {
			$cdnUrls = OptimizeCommon::getAnyCdnUrls();
			$cdnUrlForJs = isset($cdnUrls['js']) ? trim($cdnUrls['js']) : false;

			foreach ($matchesSourcesFromTags as $matchList) {
				$matchedTag = $matchList[0];

                if (strncasecmp($matchedTag, '<script', 7) !== 0 ) {
                    continue;
                }

                foreach ($skipTagsContaining as $skipTagContaining) {
                    if (strpos($matchedTag, $skipTagContaining) !== false) {
                        continue 2;
                    }
                }

				if (strip_tags($matchedTag) !== '') {
					continue; // something is funny, don't mess with the HTML alteration, leave it as it was
				}

                    $scriptType = Misc::getValueFromTag($matchedTag, 'type', 'dom_with_fallback');

                    // Inlining changes the base URL for relative module imports and currently drops attributes.
                    if ( ! Misc::isClassicScriptType($scriptType)
                         || Misc::hasAttributeInHtmlTag($matchedTag, 'nomodule')
                         || Misc::hasAttributeInHtmlTag($matchedTag, 'integrity')
                         || Misc::hasAttributeInHtmlTag($matchedTag, 'nonce') ) {
                        continue;
                    }

				$chosenInlineJsMatches = false;

				// Condition #1: Only chosen (via textarea) CSS get inlined
				// Even if the JS was optimized and moved to the caching dir, the original location will be within "data-wpacu-script-rel-src-before" attribute
				// Condition #1: Only chosen (via textarea) CSS get inlined
				if ( false !== strpos( $matchedTag, ' wpacu-to-be-inlined' ) ) {
					$chosenInlineJsMatches = true;
				} elseif ( ! empty( $allPatterns ) ) {
					// Fallback, in case "wpacu-to-be-inlined" was not already added to the tag
                    foreach ($allPatterns as $patternToCheck) {
                        if (Regex::matchesRule($patternToCheck, $matchedTag)) {
                            $chosenInlineJsMatches = true;
                            break;
                        }
                    }
				}

				// Is auto inline disabled and the chosen JS does not match? Continue to the next SCRIPT tag
				if (! $chosenInlineJsMatches && ! self::isAutoInlineEnabled()) {
					continue;
				}

				$scriptSrcOriginal = Misc::getValueFromTag($matchedTag);
				$localAssetPath = OptimizeCommon::getLocalAssetPath($scriptSrcOriginal, 'js');

				if (! $localAssetPath) {
					continue; // Not on the same domain
				}

				// Condition #2: Auto inline is enabled, and there's no match for any entry in the textarea
				if (! $chosenInlineJsMatches && self::isAutoInlineEnabled()) {
					$fileSizeKb = number_format(filesize($localAssetPath) / 1024, 2);

					// If it's not smaller than the value from the input, do not continue with the inlining
					if ($fileSizeKb >= $belowSizeInput) {
						continue;
					}
				}

				$appendBeforeAnyRelPath = $cdnUrlForJs ? OptimizeCommon::cdnToUrlFormat($cdnUrlForJs, 'raw') : '';

				$jsContent = OptimizeJs::maybeDoJsFixes(
					FileSystem::fileGetContents($localAssetPath), // JS content
					$appendBeforeAnyRelPath . OptimizeCommon::getPathToAssetDir($scriptSrcOriginal) . '/'
				);

				if (preg_match('/(\s+)defer((\/s+|)=(\/s+|)|>|\s+)/i', str_replace($scriptSrcOriginal, '', $matchedTag))) { // has "defer" attribute
					$jsContent = 'document.addEventListener(\'DOMContentLoaded\', function() {'."\n".$jsContent."\n".'});';
				}

				// The JS file is read from its original plugin/theme/cache location
				// If minify was enabled, then it's minified, no point in re-minify it to save resources
				$jsContentArray = OptimizeJs::maybeAlterContentForJsFile($jsContent);
				$jsContent = trim($jsContentArray['content']);

				if ($jsContent && $jsContent !== '/**/') {
					$htmlSource = str_replace(
						$matchedTag,
						'<script '.Misc::getScriptTypeAttribute().' data-wpacu-inline-js-file="1">' . "\n" . $jsContent . "\n" . '</script>',
						$htmlSource
					);
				} else {
					// After JS alteration (e.g. minify), there's no content left, most likely the JS file contained only comments, and empty spaces
					// Strip the tag completely as there's no reason to print an empty SCRIPT tag to further add to the total DOM elements
					$htmlSource = str_replace($matchedTag, '', $htmlSource);
				}
			}
		}

		return $htmlSource;
	}

	/**
	 * @return bool
	 */
	public static function isAutoInlineEnabled()
	{
		return Main::instance()->settings['inline_js_files'] &&
		       Main::instance()->settings['inline_js_files_below_size'] &&
		       (int)Main::instance()->settings['inline_js_files_below_size_input'] > 0;
	}

	/**
	 * @param $htmlSource
	 *
	 * @return mixed
	 */
	public static function moveScriptsFromHeadToBody($htmlSource)
	{
		preg_match_all('#<head[^>]*>(.*?)</head>(.*?)<body#is', OptimizeCommon::cleanerHtmlSource($htmlSource), $matches);

		if (isset($matches[0][0]) && $matches[0][0]) {
			preg_match_all('#<script[^>]*>(.*?)</script>#si', $matches[0][0], $matchesTwo);

			$headScripts = array();

			if ( ! empty($matchesTwo[0]) ) {
				foreach ($matchesTwo[0] as $scriptTag) {

					// Only the SCRIPT tags with no "type" or the ones with "text/javascript" are considered
					$scriptType = Misc::getValueFromTag($scriptTag, 'type') ?: 'text/javascript'; // default if none is set

					if ($scriptType !== 'text/javascript') {
						continue;
					}

					// Replace the first match only in rare cases there are multiple SCRIPT tags with the same code
					if ($scriptTag && ($pos = strpos($htmlSource, $scriptTag)) !== false && ! self::skipMovingToBody($scriptTag)) {
						$headScripts[] = $scriptTag;
						$htmlSource = substr_replace($htmlSource, '', $pos, strlen($scriptTag));
					}
				}
			}
		}

		if (! empty($headScripts)) {
			preg_match_all('#</head>(.*?)<body[^>]*>#si', $htmlSource, $matches);

			if (isset($matches[0][0]) && $matches[0][0]) {
				$htmlSource = str_replace($matches[0][0], $matches[0][0] . "\n". implode("\n", $headScripts), $htmlSource);
			}

			}

		return $htmlSource;
	}

	/**
	 * @param $scriptTag
	 *
	 * @return bool
	 */
    public static function skipMovingToBody($scriptTag)
    {
        $scriptTag = trim((string)$scriptTag);

        if ($scriptTag === '') {
            return false;
        }

        if (Main::instance()->settings['move_scripts_to_body_exceptions'] === '') {
            return false;
        }

        $moveScriptsToBodyExceptions = Regex::splitRules(Main::instance()->settings['move_scripts_to_body_exceptions']);

        if (empty($moveScriptsToBodyExceptions)) {
            return false;
        }

        foreach ($moveScriptsToBodyExceptions as $moveScriptsToBodyException) {
            if (Regex::matchesRule($moveScriptsToBodyException, $scriptTag)) {
                return true;
            }
        }

        return false;
    }
}
