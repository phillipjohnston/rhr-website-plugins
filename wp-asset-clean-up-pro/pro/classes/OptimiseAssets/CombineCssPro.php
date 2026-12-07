<?php

namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\Main;

/**
 * Class CombineCssPro
 * @package WpAssetCleanUpPro\OptimiseAssets
 */
class CombineCssPro
{
    /**
	 * Do not combine CSS files that are handled by the Pro media-query loading feature.
	 *
	 * @param bool  $skipLinkTag
	 * @param array $linkAttributes
	 *
	 * @return bool
	 */
	public static function filterSkipLinkTag($skipLinkTag, $linkAttributes)
	{
		if (isset($linkAttributes['data-wpacu-apply-media-query'])) {
			return true;
		}

		return $skipLinkTag;
	}

	/**
	 * Update: v1.1.5.0+ - Multiple Async preloaded CSS files are combined.
	 * The combined LINK will be kept preloaded with async.
	 *
	 * @param false|string $preloadMediaValue
	 * @param string       $mediaValue
	 * @param array        $linkAttributes
	 *
	 * @return false|string
	 */
	public static function filterPreloadMediaValue($preloadMediaValue, $mediaValue, $linkAttributes)
	{
		if (isset($linkAttributes['data-wpacu-preload-it-async'])) {
			return 'wpacu_preload_async_' . $mediaValue;
		}

		return $preloadMediaValue;
	}

	/**
	 * Keep the moved-to-body combined CSS files grouped separately.
	 *
	 * @param string $mediaValue
	 * @param array  $linkAttributes
	 *
	 * @return string
	 */
	public static function filterMediaValue($mediaValue, $linkAttributes)
	{
		if (isset($linkAttributes['id']) &&
		    (strpos($linkAttributes['id'], 'wpacu-moved-from-head-to-body-') !== false) &&
		    Main::instance()->settings['defer_css_loaded_body'] === 'moved') {
			return 'wpacu-moved-from-head-to-body-' . $mediaValue; // it will be renamed, needed for grouping
		}

		return $mediaValue;
	}

	/**
	 * Render the Pro async-preloaded combined CSS tag.
	 *
	 * @param array $finalCssTagData
	 * @param array $args
	 *
	 * @return array
	 */
	public static function filterFinalCssTagData($finalCssTagData, $args)
	{
		if (empty($args['media_value']) || strncmp($args['media_value'], 'wpacu_preload_async_', 20) !== 0) {
			return $finalCssTagData;
		}

		$mediaValueClean = str_replace('wpacu_preload_async_', '', $args['media_value']);
		$docLocationTag  = $args['doc_location'];
		$groupLocation   = $args['group_location'];
		$finalTagUrl     = $args['final_tag_url'];

		$finalCssTag = <<<HTML
<link rel='preload' as='style' onload="this.onload=null;this.rel='stylesheet'" data-wpacu-preload-it-async='1' id='wpacu-combined-css-{$docLocationTag}-{$groupLocation}-preload-it-async' href='{$finalTagUrl}' type='text/css' media='{$mediaValueClean}' />
HTML;

		$finalCssTagData['final_css_tag'] = $finalCssTag;
		$finalCssTagData['final_css_tag_attrs'] = array(
			'rel'   => 'preload',
			'media' => $mediaValueClean
		);
		$finalCssTagData['media_value'] = $args['media_value'];

		return $finalCssTagData;
	}
}
