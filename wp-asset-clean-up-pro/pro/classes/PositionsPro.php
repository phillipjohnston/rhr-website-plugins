<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\HardcodedAssets;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\CleanUp;
use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUp\OptimiseAssets\MinifyJs;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\OptimiseAssets\OptimizeCss;
use WpAssetCleanUpPro\Admin\MiscAdminPro;

/**
 * It handles the moving from HEAD to BODY (and vice-versa) of the Stylesheets
 * as well as converts stylesheet LINK tags from BODY into deferred loading CSS
 *
 * Class Positions
 * @package WpAssetCleanUpPro
 */
class PositionsPro
{
	/**
	 * Printed in BODY
	 */
	const DEL_ENQUEUED_STYLES_MOVED_FROM_HEAD_TO_BODY  = '<span style="display: none;" data-name=wpacu-generator data-content="ASSET CLEANUP ENQUEUED STYLES MOVED FROM HEAD TO BODY"></span>';
    const DEL_HARDCODED_STYLES_MOVED_FROM_HEAD_TO_BODY = '<span style="display: none;" data-name=wpacu-generator data-content="ASSET CLEANUP HARDCODED STYLES MOVED FROM HEAD TO BODY"></span>';
    const DEL_HARDCODED_SCRIPTS_MOVED_FROM_HEAD_TO_BODY = '<span style="display: none;" data-name=wpacu-generator data-content="ASSET CLEANUP HARDCODED SCRIPTS MOVED FROM HEAD TO BODY"></span>';

	/**
	 * Printed in HEAD
	 */
	const DEL_ENQUEUED_STYLES_MOVED_FROM_BODY_TO_HEAD  = '<meta name="wpacu-generator" content="ASSET CLEANUP ENQUEUED STYLES MOVED FROM BODY TO HEAD">';
    const DEL_HARDCODED_STYLES_MOVED_FROM_BODY_TO_HEAD = '<meta name="wpacu-generator" content="ASSET CLEANUP HARDCODED STYLES MOVED FROM BODY TO HEAD">';
    const DEL_HARDCODED_SCRIPTS_MOVED_FROM_BODY_TO_HEAD = '<meta name="wpacu-generator" content="ASSET CLEANUP HARDCODED SCRIPTS MOVED FROM BODY TO HEAD">';

	/**
	 * Printed in BODY (after opening tag)
	 */
	const DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY = '<span style="display: none;" data-name=wpacu-generator data-content="ASSET CLEANUP JQUERY NEW LOCATION"></span>';

    /**
	 * Signatures in case there are position changes for the styles and hardcoded styles & scripts
	 * If not, the HTML signatures will get removed
	 */
	public static function setSignatures()
	{
        if (MainPro::preventChangePosition() || defined('WPACU_NO_POSITIONS_CHANGED_FOR_ASSETS')) {
            return;
        }

		add_action('wp_head', static function() {
			if (MainPro::preventChangePosition() || OptimizeCommon::preventAnyFrontendOptimization() || Main::instance()->preventAssetsSettings() ) {
				return;
			}

			echo self::DEL_ENQUEUED_STYLES_MOVED_FROM_BODY_TO_HEAD   . "\n" .
                 self::DEL_HARDCODED_STYLES_MOVED_FROM_BODY_TO_HEAD  . "\n" .
                 self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_BODY_TO_HEAD . "\n";
		});

		add_action('wp_footer', static function() {
			if (MainPro::preventChangePosition() || OptimizeCommon::preventAnyFrontendOptimization() || Main::instance()->preventAssetsSettings() ) {
				return;
			}

			echo self::DEL_ENQUEUED_STYLES_MOVED_FROM_HEAD_TO_BODY   . "\n" .
                 self::DEL_HARDCODED_STYLES_MOVED_FROM_HEAD_TO_BODY  . "\n" .
                 self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_HEAD_TO_BODY . "\n";
		});
	}

	/**
	 * @param $htmlSource
	 *
	 * @return string
	 */
	public static function doChanges($htmlSource)
	{
        if (MainPro::preventChangePosition()) {
            return $htmlSource;
        }

		$htmlSource = apply_filters('wpacu_pro_append_enqueued_styles_moved_to_new_position', $htmlSource);

		/*
		 * Extra Measures to remove the CSS link tags from their original location
		 * in case they were already copied to their new one
		 */
		// Remove Styled from their original location as they were already copied to the new location
		// This is done in case replacing the tag didn't work as it could have been altered by caching plugins
		$cleanStylesIds = ObjectCache::wpacu_cache_get('wpacu_enqueued_styles_positions_handle_ids');

		if (! empty($cleanStylesIds)) {
			foreach ($cleanStylesIds as $cleanStyleId => $cleanStyleSrc) {
				$htmlSource = CleanUp::cleanLinkTagFromHtmlSource("id='".$cleanStyleId."'", $htmlSource);
				$htmlSource = CleanUp::cleanLinkTagFromHtmlSource('id="'.$cleanStyleId.'"', $htmlSource);
				$htmlSource = CleanUp::cleanLinkTagFromHtmlSource($cleanStyleSrc, $htmlSource);
			}
		}

		// Rename the changed tags to avoid the deletion above (these are the moved tags)
		return str_replace('<assetcleanuplink', '<link', $htmlSource);
	}

    /**
     * @param $htmlSource
     * @param $hardcodedUnloadedHandles
     * @param $anyHardCodedAssets
     *
     * @return mixed
     */
    public static function moveForHardcoded($htmlSource, $hardcodedUnloadedHandles, $anyHardCodedAssets)
    {
        if (MainPro::preventChangePosition()) {
            return $htmlSource;
        }

        $assetsPositions = MainPro::getAssetsPositions();

        foreach ( $assetsPositions as $assetType => $list ) {
            if ( ! empty($list) ) {
                foreach ( $list as $dbHandle => $position ) {
                    if ( strpos($dbHandle, 'wpacu_hardcoded_') === false ) {
                        unset($assetsPositions[$assetType][$dbHandle]);
                        continue; // skip it if it's not a hardcoded type
                    }

                    if (in_array($dbHandle, $hardcodedUnloadedHandles)) {
                        // skip it as the hardcoded asset was unloaded
                        unset($assetsPositions[$assetType][$dbHandle]);
                    }
                }

                if (empty($assetsPositions[$assetType])) {
                    unset($assetsPositions[$assetType]);
                }
            } else {
                unset($assetsPositions[$assetType]);
            }
        }

        if ( ! empty($assetsPositions) ) {
            $handlesInfo = Main::getHandlesInfo();

            $tagsToMove = array();

            foreach ($assetsPositions as $assetType => $list) {
                foreach ($list as $dbHandle => $position) {
                    if ($assetType === 'styles' && ! empty($anyHardCodedAssets['link_and_style_tags']) &&
                        (strncmp($dbHandle, 'wpacu_hardcoded_style_', 22) === 0 ||
                         strncmp($dbHandle, 'wpacu_hardcoded_link_', 21) === 0)) {
                        foreach ($anyHardCodedAssets['link_and_style_tags'] as $linkOrStyleTag) {
                            if (strncmp($linkOrStyleTag, '<link', 5) === 0) {
                                $hardCodedType = 'wpacu_hardcoded_links';
                                $prefixToAdd   = HardcodedAssets::$handleLinkPrefix;
                            } else {
                                $hardCodedType = 'wpacu_hardcoded_styles';
                                $prefixToAdd   = HardcodedAssets::$handleStylePrefix;
                            }

                            $generatedHandle = $prefixToAdd . HardcodedAssets::determineHardcodedAssetSha1($linkOrStyleTag);

                            if ($generatedHandle === $dbHandle) {
                                $condComm = HardcodedAssets::isWithinConditionalComment($linkOrStyleTag, $anyHardCodedAssets['within_conditional_comments']);

                                $stripHardcodedAsset = HardcodedAssetsPro::stripHardcodedAsset($htmlSource, $hardCodedType, $handlesInfo, $generatedHandle, $condComm);
                                $htmlSource          = $stripHardcodedAsset['html_source'];
                                $tagToMove           = $stripHardcodedAsset['hardcoded_stripped'];

                                if ( ! $tagToMove) {
                                    continue; // something's not right
                                }

                                if ($position === 'body') {
                                    $signature = self::DEL_HARDCODED_STYLES_MOVED_FROM_HEAD_TO_BODY;

                                    if ($hardCodedType === 'wpacu_hardcoded_links') {
                                        $tagToMove = MiscAdminPro::strReplaceOnce('<link ', '<link wpacu-moved-from-head-to-body ', $tagToMove);
                                    }
                                } elseif ($position === 'head') {
                                    $signature = self::DEL_HARDCODED_STYLES_MOVED_FROM_BODY_TO_HEAD;
                                } else {
                                    continue; // something's wrong in the database as the position is either "head" or "body"
                                }

                                if ($condComm && strpos($tagToMove, '<!--') === false) {
                                    $tagToMove = '<!--[if ' . $condComm . ']>' . $tagToMove . '<![endif]-->';
                                }

                                $tagsToMove[$signature][] = $tagToMove . "\n" . $signature . "\n";

                                }
                        }
                    }

                    if ($assetType === 'scripts' && ! empty($anyHardCodedAssets['script_src_or_inline_and_noscript_inline_tags']) &&
                        (strncmp($dbHandle, 'wpacu_hardcoded_script_src_', 27) === 0 ||
                         strncmp($dbHandle, 'wpacu_hardcoded_script_inline_', 30) === 0 ||
                         strncmp($dbHandle, 'wpacu_hardcoded_noscript_inline_', 32) === 0)) {
                        foreach ($anyHardCodedAssets['script_src_or_inline_and_noscript_inline_tags'] as $scriptOrNoScriptTag) {
                            if (strncmp($scriptOrNoScriptTag, '<script', 7) === 0) {
                                $sourceValue = Misc::getValueFromTag($scriptOrNoScriptTag, 'src', 'dom_with_fallback');

                                if ($sourceValue) {
                                    $hardCodedType = 'wpacu_hardcoded_scripts_src';
                                    $prefixToAdd   = HardcodedAssets::$handleScriptSrcPrefix;
                                } else {
                                    $hardCodedType = 'wpacu_hardcoded_scripts_noscripts_inline';
                                    $prefixToAdd   = HardcodedAssets::$handleScriptInlinePrefix;
                                }
                            } elseif (strncmp($scriptOrNoScriptTag, '<noscript', 9) === 0) {
                                $hardCodedType = 'wpacu_hardcoded_scripts_noscripts_inline';
                                $prefixToAdd   = HardcodedAssets::$handleNoScriptInlinePrefix;
                            } else {
                                continue; // something's not right, skip it
                            }

                            $generatedHandle = $prefixToAdd . HardcodedAssets::determineHardcodedAssetSha1($scriptOrNoScriptTag);

                            if ($generatedHandle === $dbHandle) {
                                $condComm = HardcodedAssets::isWithinConditionalComment($scriptOrNoScriptTag, $anyHardCodedAssets['within_conditional_comments']);

                                $stripHardcodedAsset = HardcodedAssetsPro::stripHardcodedAsset($htmlSource, $hardCodedType, $handlesInfo, $generatedHandle, $condComm, true);
                                $htmlSource          = $stripHardcodedAsset['html_source'];
                                // A content-based inline handle may match multiple distinct tags.
                                // Move each original occurrence, preserving attributes and order.
                                $tagToMove = isset($stripHardcodedAsset['hardcoded_stripped_tags'])
                                    ? implode("\n", $stripHardcodedAsset['hardcoded_stripped_tags'])
                                    : $stripHardcodedAsset['hardcoded_stripped'];

                                if ( ! $tagToMove) {
                                    continue; // something's not right
                                }

                                if ($position === 'body') {
                                    $signature = self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_HEAD_TO_BODY;
                                } elseif ($position === 'head') {
                                    $signature = self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_BODY_TO_HEAD;
                                } else {
                                    continue; // something's wrong in the database as the position is either "head" or "body"
                                }

                                if ($condComm && strpos($tagToMove, '<!--') === false) {
                                    $tagToMove = '<!--[if ' . $condComm . ']>' . $tagToMove . '<![endif]-->';
                                }

                                $tagsToMove[$signature][] = $tagToMove . "\n" . $signature . "\n";

                                }
                        }
                    }
                }
            }

            foreach ($tagsToMove as $toReplace => $replaceWithArray) {
                foreach ($replaceWithArray as $replaceWith) {
                    $htmlSource = strtr($htmlSource, array($toReplace => $replaceWith));
                }
            }
        }

        // Remove HTML signatures (for cleaning up the resulting HTML source code) if there is still any left
        return $htmlSource;
    }

    /**
     * @param $htmlSource
     *
     * @return array|string|string[]
     */
    public static function clearHardcodedSignatures($htmlSource)
    {
        return str_replace(array(
            self::DEL_HARDCODED_STYLES_MOVED_FROM_HEAD_TO_BODY,
            self::DEL_HARDCODED_STYLES_MOVED_FROM_BODY_TO_HEAD,

            self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_HEAD_TO_BODY,
            self::DEL_HARDCODED_SCRIPTS_MOVED_FROM_BODY_TO_HEAD
        ), '', $htmlSource);
    }

	/**
	 * @param $dataAssetObj
	 * @param string $for ('styles' or 'scripts')
	 *
	 * @return object
	 */
	public static function getAssetPositionNew($dataAssetObj, $for = 'styles')
	{
		// Get the assets' positions from the database (before any filtering)
		$assetsPositions = MainPro::getAssetsPositions(false);

		// Was the default position changed?
		if (isset($assetsPositions[$for][$dataAssetObj->handle]) && in_array($assetsPositions[$for][$dataAssetObj->handle], array('head', 'body'))) {
			$dataAssetObj->position_new = $assetsPositions[$for][$dataAssetObj->handle];
		}

		return $dataAssetObj;
	}

	/**
	 * @param array $unloadedList
     * @param array $assetsPositions
	 *
	 * @return void
	 */
	public static function markEnqueuedStylesToLoadInNewPosition($unloadedList, $assetsPositions)
	{
        global $wp_styles;

        $wpStylesRegistered = $wp_styles->registered;

		$cdnUrls = OptimizeCommon::getAnyCdnUrls();
		$cdnUrlForCss = isset($cdnUrls['css']) ? $cdnUrls['css'] : false;

		$stylesNewPositionsTags = $stylesNewPositionsHandleIds = array();

		// For debugging purposes - prevent a CSS file from being moved from one location to another
		$wpacuNoCssPositionForHandles = array();

		if (isset($_GET['wpacu_no_css_position_change_for'])) {
			$wpacuNoCssPositionForList = $_GET['wpacu_no_css_position_change_for'];
			if ( strpos( $wpacuNoCssPositionForList, ',' ) !== false ) {
				// With comma? Could be something like /?wpacu_no_css_position_change_for=handle-one,handle-two
				foreach ( explode( ',', $wpacuNoCssPositionForList ) as $wpacuNoCssPositionForHandle ) {
					if ( trim( $wpacuNoCssPositionForHandle ) ) {
						$wpacuNoCssPositionForHandles[] = $wpacuNoCssPositionForHandle;
					}
				}
			} else {
				$wpacuNoCssPositionForHandles[] = $wpacuNoCssPositionForList;
			}
		}

		foreach ($assetsPositions['styles'] as $styleHandle => $styleNewPosition) {
			if (in_array($styleHandle, $wpacuNoCssPositionForHandles)) {
				continue;
			}

			if (isset(Main::instance()->wpAllStyles['registered'][$styleHandle]->src)) {
				ob_start();
				$wp_styles->do_item($styleHandle);
				$htmlTag = trim(ob_get_clean());

				if (isset($wpStylesRegistered[$styleHandle])) {
					$optimizeValues = OptimizeCss::maybeOptimizeIt($wpStylesRegistered[$styleHandle]);
					ObjectCache::wpacu_cache_set('wpacu_maybe_optimize_it_css_'.$styleHandle, $optimizeValues);

					if ( isset($optimizeValues[1]) && is_file(rtrim(ABSPATH, '/') . $optimizeValues[1]) ) {
						// Make sure the source URL gets updated even if it starts with // (some plugins/theme strip the protocol when enqueuing CSS files)
						$siteUrlNoProtocol = str_replace(array('http://', 'https://'), '//', site_url());

						$sourceUrlList = array(
							site_url() . $optimizeValues[0], // with protocol
							$siteUrlNoProtocol . $optimizeValues[0] // without protocol
						); // array

						if ($cdnUrlForCss) {
							// Does it have a CDN?
							$sourceUrlList[] = OptimizeCommon::cdnToUrlFormat($cdnUrlForCss, 'rel') . $optimizeValues[0];
						}

						// Any rel hardcoded (not enqueued) tag? You never know
						// e.g. <link src="/wp-content/themes/my-theme/style.css"></script>
						if (strncmp($optimizeValues[2], '/', 1) === 0 && strncmp($optimizeValues[2], '//', 2) !== 0) {
							$sourceUrlList[] = $optimizeValues[2];
						}

						// If no CDN is set, it will return site_url() as a prefix
						$optimizeUrl = OptimizeCommon::cdnToUrlFormat($cdnUrlForCss, 'raw') . $optimizeValues[1]; // string

						$htmlTag = OptimizeCss::updateOriginalToOptimizedTag($htmlTag, $sourceUrlList, $optimizeUrl);
					}
				}

				$stylesNewPositionsTags[$styleNewPosition][] = $htmlTag;
				$stylesNewPositionsHandleIds[$styleHandle.'-css'] = Main::instance()->wpAllStyles['registered'][$styleHandle]->src;

				// We will dequeue it to avoid other plugins/scripts to consider it loaded (the initial way)
				// But keep it registered to use its information later on in order to add it to the BODY
				wp_dequeue_style($styleHandle);
			}
		}

		ObjectCache::wpacu_cache_set('wpacu_enqueued_styles_positions_tags', $stylesNewPositionsTags);
		ObjectCache::wpacu_cache_set('wpacu_enqueued_styles_positions_handle_ids', $stylesNewPositionsHandleIds);
	}

	/**
	 * @param $linkData
	 * @param $indexData
	 * @param $extractHref
	 * @param array|null $linkAttributes Raw HTML attribute values already parsed by the caller
	 *
	 * @return string
	 */
	public static function convertLinkTagToJsDeferCode($linkData, $indexData, $extractHref = true, $linkAttributes = null)
	{
		$vI = ($indexData + 1);

		if ($extractHref) {
			// Reuse the BODY parser's values, including unquoted final attributes.
			// Retain the legacy calling convention for callers supplying only a tag.
			if ($linkAttributes === null) {
				$linkAttributes = array();
				foreach (array('href', 'media', 'integrity', 'crossorigin', 'title') as $attribute) {
					$value = Misc::getValueFromTag($linkData, $attribute);
					if (is_string($value)) {
						$linkAttributes[$attribute] = $value;
					}
				}
			}
			// Stylesheet-set names must match the browser's attribute decoding,
			// including character references without a terminating semicolon.
			if (isset($linkAttributes['title']) && strpos($linkAttributes['title'], '&') !== false) {
				if (! is_callable(array('WP_HTML_Decoder', 'decode_attribute'))) {
					// Older WordPress: let the browser parse an encoded title unchanged.
					return $linkData;
				}
				$linkAttributes['title'] = \WP_HTML_Decoder::decode_attribute($linkAttributes['title']);
			}
			// Attribute entities are decoded once by the HTML parser, unlike script text.
			foreach (array('href', 'media', 'integrity', 'crossorigin') as $attribute) {
				if (isset($linkAttributes[$attribute])) {
					$linkAttributes[$attribute] = html_entity_decode($linkAttributes[$attribute], ENT_QUOTES | ENT_HTML5, 'UTF-8');
				}
			}
		} else {
			$linkAttributes = array('href' => $linkData, 'media' => 'all');
		}

		if (! isset($linkAttributes['href']) || trim($linkAttributes['href']) === '') {
			return $linkData;
		}

		$linkAttributes['media'] = isset($linkAttributes['media']) && $linkAttributes['media'] !== '' ? $linkAttributes['media'] : 'all';
		$linkAttributes['media'] = str_replace('wpacu-moved-from-head-to-body-', '', $linkAttributes['media']);
		$linkAssignments = '';
		// Set title before insertion: it participates in preferred stylesheet sets.
		foreach (array('href' => 'href', 'media' => 'media', 'integrity' => 'integrity', 'crossorigin' => 'crossOrigin', 'title' => 'title') as $attribute => $property) {
			if (! isset($linkAttributes[$attribute])) {
				continue;
			}
			$valueJs = json_encode($linkAttributes[$attribute], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
			if ($valueJs === false) {
				// Keep the original LINK if a value cannot be represented safely in JS.
				return $linkData;
			}
			$linkAssignments .= 'wpacuLinkTag' . $vI . '.' . $property . ' = ' . $valueJs . ";\n";
		}

		$scriptType = Misc::getScriptTypeAttribute();

		$outputJs = <<<JS
(function() {
// Capture this script while it executes: currentScript is null in the later callback.
var wpacuPlaceholder = document.currentScript;
if (!wpacuPlaceholder) {
	var wpacuScripts = document.getElementsByTagName('script');
	wpacuPlaceholder = wpacuScripts[wpacuScripts.length - 1];
}
document.addEventListener('DOMContentLoaded', function() {
	if (!wpacuPlaceholder || !wpacuPlaceholder.parentNode) {
		return;
	}
	var wpacuLinkTag{$vI} = document.createElement('link');
	wpacuLinkTag{$vI}.rel = 'stylesheet';
	wpacuLinkTag{$vI}.type = 'text/css';
	wpacuLinkTag{$vI}.property = 'stylesheet';
	{$linkAssignments}
	
	// Preserve cascade order relative to other links and inline style blocks.
	wpacuPlaceholder.parentNode.replaceChild(wpacuLinkTag{$vI}, wpacuPlaceholder);
});
})();
JS;
		$finalOutput  = '<script '.$scriptType.'>';
		$finalOutput .= Menu::userCanAccessPlugin() ? "\n" . $outputJs . "\n" : MinifyJs::applyMinification($outputJs);
		$finalOutput .= '</script>';

		return $finalOutput;
	}

	/**
	 * @param $htmlTagAlt
	 *
	 * @return array
	 */
	public static function extractFromGeneratedCssLinkTag($htmlTagAlt)
	{
		if (strpos($htmlTagAlt, '<style id=') !== false) {
			list ($linkTag, $inlineCode) = explode('<style id=', $htmlTagAlt);
			return array('link_tag' => trim($linkTag), 'inline' => "\n".'<style id='.$inlineCode);
		}

		// Most of the enqueued CSS doesn't have inline code associated with it
		return array('link_tag' => $htmlTagAlt, 'inline' => '');
	}

	/**
	 * @param $htmlSource
	 *
	 * @return mixed
     *
     * @noinspection PhpUndefinedVariableInspection
     */
	public static function appendEnqueuedStylesMovedToNewPosition($htmlSource)
	{
		$stylesPositionsTags = ObjectCache::wpacu_cache_get('wpacu_enqueued_styles_positions_tags');

		if (! empty($stylesPositionsTags)) {
			foreach ($stylesPositionsTags as $newPosition => $htmlTags) {
				$toReplace = $idPrefix = '';

				if ($newPosition === 'head') {
					$toReplace = self::DEL_ENQUEUED_STYLES_MOVED_FROM_BODY_TO_HEAD;
					$idPrefix = 'wpacu-moved-from-body-to-head-';
				} elseif ($newPosition === 'body') {
					$toReplace = self::DEL_ENQUEUED_STYLES_MOVED_FROM_HEAD_TO_BODY;
					$idPrefix = 'wpacu-moved-from-head-to-body-';
				}

				if ($toReplace) {
					if ($newPosition === 'head') {
						foreach ($htmlTags as $htmlTag) {
							$cssGeneratedCode = self::extractFromGeneratedCssLinkTag($htmlTag);

							$linkTag = $cssGeneratedCode['link_tag'];

							// If "Optimize CSS Delivery" is enabled in WP Rocket (if active), then a critical CSS will be generated,
							// and all CSS will be preloaded via async; make sure this moved one is preloaded too to avoid render-blocking resources
							if (OptimizeCss::isWpRocketOptimizeCssDeliveryEnabled() && ! Menu::userCanAccessPlugin()) {
								$linkTag = apply_filters('wpacu_preload_css_async_tag', $linkTag);
							}

							// Move the existing one to the new location
							$htmlTagAlt = str_replace('<link', '<assetcleanuplink', $linkTag);
							$htmlTagAlt = str_replace(array('id="', "id='"), array('id="' . $idPrefix, "id='" . $idPrefix), $htmlTagAlt);
							$htmlSource = str_replace($toReplace, $htmlTagAlt . $cssGeneratedCode['inline'] . $toReplace, $htmlSource);

							$htmlSource = str_replace($htmlTag, '', $htmlSource);
						}
					} else {
						foreach ($htmlTags as $htmlTag) {
							$cssGeneratedCode = self::extractFromGeneratedCssLinkTag($htmlTag);

							$linkTag = $cssGeneratedCode['link_tag'];

							// If "Optimize CSS Delivery" is enabled in WP Rocket (if active), then a critical CSS will be generated,
							// and all CSS will be preloaded via async; make sure this moved one is preloaded too to avoid render-blocking resources
							if (OptimizeCss::isWpRocketOptimizeCssDeliveryEnabled() && ! Menu::userCanAccessPlugin()) {
								$linkTag = apply_filters('wpacu_preload_css_async_tag', $linkTag);
							}

							// Move the existing one to the new location
							$htmlTagAlt = str_replace('<link', '<assetcleanuplink', $linkTag);
							$htmlTagAlt = str_replace(array('id="', "id='"), array('id="' . $idPrefix, "id='" . $idPrefix), $htmlTagAlt);

							$cssBodyTagReplaceWith = $htmlTagAlt . $cssGeneratedCode['inline'] . $toReplace."\n";

							$htmlSource = str_replace($toReplace, $cssBodyTagReplaceWith, $htmlSource);

							// Remove it from its initial location to avoid any duplicate block of code
							$htmlSource = str_replace($htmlTag, '', $htmlSource);
						}
					}
				}
			}
		}

		// Remove HTML signatures (for cleaning up the resulting HTML source code) if there is still any left
		return str_replace(array(self::DEL_ENQUEUED_STYLES_MOVED_FROM_BODY_TO_HEAD, self::DEL_ENQUEUED_STYLES_MOVED_FROM_HEAD_TO_BODY), '', $htmlSource);
	}

    /**
     * @param array $assetsPositions
     *
	 * Move SCRIPT tags to their new location
	 * Fortunately WordPress has its own way of doing it
	 *
	 * @return void
	 */
	public static function markEnqueuedScriptsToLoadInNewPosition($assetsPositions)
	{
        foreach ($assetsPositions['scripts'] as $scriptHandle => $scriptNewPosition) {
            $scriptNewPositionInt = ($scriptNewPosition === 'body') ? 1 : 0;
            wp_scripts()->add_data($scriptHandle, 'group', $scriptNewPositionInt);

            // jQuery Special Case Actions
            // 1) Make sure the library is moved to the BODY if requested (In case WordPress version >= 5.2, move jQuery right after the opening BODY tag for earlier triggering)
            // 2) Make sure 'admin-bar' loads after jQuery library because it contains jQuery code
            if ($scriptHandle === 'jquery-core') {
                // Attempt to move it right after <body> if it was moved to the footer
                if ($scriptNewPositionInt === 1) {
                    add_action('wp_body_open', static function() {
                        global $wp_scripts;

                        ob_start();
                        $wp_scripts->do_item('jquery-migrate');
                        $htmljQueryMigrateScriptTag = trim(ob_get_clean());

                        ob_start();
                        $wp_scripts->do_item('jquery-core');
                        echo $htmljQueryMigrateScriptTag; // includes jQuery Migrate, it will be striped if it is not meant to be loaded (e.g. chosen for unload)
                        $htmljQueryScriptTag = trim(ob_get_clean());

                        ObjectCache::wpacu_cache_add('wpacu_jquery_script_tag', $htmljQueryScriptTag);
                        ObjectCache::wpacu_cache_add('wpacu_jquery_migrate_script_tag', $htmljQueryMigrateScriptTag);

                        echo self::DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY;
                    }, 1);
                }

                // Set its position (HEAD or BODY)
                wp_scripts()->add_data('jquery', 'group', $scriptNewPositionInt);

                // If jQuery is moved, then jQuery Migrate will be moved as well as it needs to load right after jQuery
                wp_scripts()->add_data('jquery-migrate', 'group', $scriptNewPositionInt);

                // Load it after jQuery
                global $wp_scripts;
                $script = $wp_scripts->query('admin-bar');

                if ($script !== false) {
                    $script->deps[] = 'jquery';
                }
            }
        }
	}

	/**
	 * @param $htmlSource
	 *
	 * @return string
	 */
	public static function maybeMoveJQueryAfterBodyTag($htmlSource)
	{
		if ((strpos($htmlSource, self::DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY) !== false)
		    && ($jQueryScriptTag = ObjectCache::wpacu_cache_get('wpacu_jquery_script_tag'))) {

			// is jQuery Unloaded? Stop here as jQuery Migrate shouldn't be loaded either
			if (defined('WPACU_JQUERY_UNLOADED')) {
				return str_replace(self::DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY, '', $htmlSource);
			}

			$jqueryMigrateNotLoaded = false;

			if (defined('WPACU_JQUERY_MIGRATE_UNLOADED')) {
				$jqueryMigrateNotLoaded = true;
			}

			if (isset(Main::instance()->wpAllScripts['registered']['jquery']->deps)) {
				$jQueryDeps = isset(Main::instance()->wpAllScripts['registered']['jquery']->deps) ? Main::instance()->wpAllScripts['registered']['jquery']->deps : array();

				if (! in_array('jquery-migrate', $jQueryDeps)) {
					$jqueryMigrateNotLoaded = true;
				}
			}

			if ($jqueryMigrateNotLoaded) {
				$jQueryMigrateScriptTag = ObjectCache::wpacu_cache_get('wpacu_jquery_migrate_script_tag');
				$jQueryScriptTag = str_replace($jQueryMigrateScriptTag, '', $jQueryScriptTag);
			}

			$htmlSource = str_replace(
				array($jQueryScriptTag, self::DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY),
				array('', trim($jQueryScriptTag)."\n"),
				$htmlSource
			);
		} else {
			$htmlSource = str_replace(self::DEL_MAYBE_PLACE_JQUERY_RIGHT_AFTER_BODY, '', $htmlSource);
		}

		return $htmlSource;
	}

	/**
	 * @param $htmlSource
	 *
	 * @return mixed
	 */
	public static function deferFooterStyles($htmlSource)
	{
		$deferCssLoadedBodyOption = Main::instance()->settings['defer_css_loaded_body'];

		if ($deferCssLoadedBodyOption === 'no' || Misc::isWpRocketMinifyHtmlEnabled()) {
			// "No, leave the stylesheet LINK tags from the BODY as they are without any alteration" was chosen
			// OR, "Minify HTML" is enabled in WP Rocket
			return $htmlSource;
		}

        $deferFooterStylesMarker = 'wpacu-moved-from-head-to-body';

		if ($deferCssLoadedBodyOption === 'moved' && strpos($htmlSource, $deferFooterStylesMarker) === false) {
			// Defer only the "Moved" ones
			// However, there has to at least one moved, otherwise stop here and save resources
			return $htmlSource;
		}

        // Keep the original HTML intact outside eligible BODY links. In particular,
        // do not process link-like text in scripts, comments or noscript fallbacks.
        $tagPattern = <<<'REGEX'
~<!--[\s\S]*?(?:-->|$)|<(script|style|noscript|textarea|title|xmp|iframe|noembed)\b(?:"[^"]*"|'[^']*'|[^'">])*\s*>[\s\S]*?(?:</\1\s*>|$)|<(?:"[^"]*"|'[^']*'|[^'">])*>~i
REGEX;
        $inBody = false;
        $templateDepth = 0;
        $indexData = 1000;

        $result = preg_replace_callback($tagPattern, static function ($match) use ($deferCssLoadedBodyOption, $deferFooterStylesMarker, &$inBody, &$templateDepth, &$indexData) {
            $htmlTag = $match[0];

            if (! preg_match('~^<(/?)([a-z][a-z0-9:-]*)\b~i', $htmlTag, $tagName)) {
                return $htmlTag;
            }

            $name = strtolower($tagName[2]);
            $closing = $tagName[1] === '/';

            if ($name === 'template') {
                $templateDepth = $closing ? max(0, $templateDepth - 1) : $templateDepth + 1;
                return $htmlTag;
            }

            if ($templateDepth > 0) {
                return $htmlTag;
            }

            if ($name === 'body') {
                $inBody = ! $closing;
                return $htmlTag;
            }

            if (! $inBody || $closing || $name !== 'link') {
                return $htmlTag;
            }

            if ($deferCssLoadedBodyOption !== 'all' && strpos($htmlTag, $deferFooterStylesMarker) === false) {
                return $htmlTag;
            }

            // Parse complete attribute values so data-* values containing HTML
            // cannot be mistaken for rel, href or an opt-out attribute.
            $attributePattern = <<<'REGEX'
~\s+([^\s=/>]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>`]+)))?~
REGEX;
            preg_match_all($attributePattern, $htmlTag, $attributeMatches, PREG_SET_ORDER);
            $attributes = array();
            foreach ($attributeMatches as $attribute) {
                $key = strtolower($attribute[1]);
                if (! isset($attributes[$key])) {
                    $attributes[$key] = isset($attribute[4]) ? $attribute[4] : (isset($attribute[3]) ? $attribute[3] : (isset($attribute[2]) ? $attribute[2] : ''));
                }
            }

            if (! isset($attributes['rel'], $attributes['href']) || trim($attributes['href']) === '' ||
                strtolower(trim($attributes['rel'])) !== 'stylesheet' || isset($attributes['disabled']) ||
                isset($attributes['data-wpacu-apply-media-query']) || isset($attributes['data-wpacu-skip'])) {
                return $htmlTag;
            }

            $loaderTag = self::convertLinkTagToJsDeferCode($htmlTag, $indexData++, true, $attributes);
            if ($loaderTag === $htmlTag) {
                return $htmlTag;
            }

            // Preserve the original tag byte-for-byte in the no-JavaScript fallback.
            return $loaderTag .
                   '<noscript>' . $htmlTag . '</noscript>' . "\n";
        }, $htmlSource);

        return $result === null ? $htmlSource : $result;
	}

    }
