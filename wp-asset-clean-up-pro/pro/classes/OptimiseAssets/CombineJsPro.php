<?php

namespace WpAssetCleanUpPro\OptimiseAssets;

/**
 * Class CombineJsPro
 * @package WpAssetCleanUpPro\OptimiseAssets
 */
class CombineJsPro
{
    /**
	 * Do not combine JavaScript files that are handled by the Pro media-query loading feature.
	 *
	 * @param bool  $skipScriptTag
	 * @param array $scriptAttributes
	 *
	 * @return bool
	 */
	public static function filterSkipScriptTag($skipScriptTag, $scriptAttributes)
	{
		if (isset($scriptAttributes['data-wpacu-apply-media-query'])) {
			return true;
		}

		return $skipScriptTag;
	}
}
