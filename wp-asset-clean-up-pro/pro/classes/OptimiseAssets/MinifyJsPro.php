<?php

namespace WpAssetCleanUpPro\OptimiseAssets;

/**
 * Class MinifyJsPro
 * @package WpAssetCleanUpPro\OptimiseAssets
 */
class MinifyJsPro
{
    /**
	 * Skip inline SCRIPT tags generated from the Pro cached inline JavaScript file.
	 *
	 * @param array $skipTagsContaining
	 *
	 * @return array
	 */
	public static function filterInlineScriptSkipTagsContaining($skipTagsContaining)
	{
		$skipTagsContaining[] = 'data-wpacu-inline-js-file';

		return $skipTagsContaining;
	}
}
