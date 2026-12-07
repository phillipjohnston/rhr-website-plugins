<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\HardcodedAssets;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUp\OptimiseAssets\MinifyCss;
use WpAssetCleanUp\OptimiseAssets\MinifyJs;
use WpAssetCleanUp\Preloads;
use WpAssetCleanUpPro\Admin\MiscAdminPro;

/**
 * Class HardcodedAssetsPro
 * @package WpAssetCleanUpPro
 */
class HardcodedAssetsPro
{
    /**
     * Narrow down the hardcoded tag groups that have to be collected when Pro alters already-detected hardcoded assets.
     *
     * @param array  $collectionConfig
     * @param array  $anyHardCodedRules
     * @param string $purpose
     *
     * @return array
     */
    public static function filterCollectionConfig($collectionConfig, $anyHardCodedRules, $purpose)
    {
        if ($purpose === 'fetch') {
            return $collectionConfig;
        }

        // Clean it up as only the alter rules are needed
        if ( ! empty($anyHardCodedRules) ) {
            if (isset($anyHardCodedRules['unload'])) {
                unset($anyHardCodedRules['unload']);
            }

            if (isset($anyHardCodedRules['_has_hardcoded_rule'])) {
                unset($anyHardCodedRules['_has_hardcoded_rule']);
            }
        }

        $toFetch = array();

        if ( ! empty($anyHardCodedRules['media_queries_load']['styles']) ||
             ! empty($anyHardCodedRules['preloads']['styles']) ||
             ( ! empty($anyHardCodedRules['positions']['styles']) &&
               ( strpos(maybe_serialize($anyHardCodedRules['positions']['styles']), 'wpacu_hardcoded_link_') !== false ) ) ) {
            $toFetch[] = 'wpacu_hardcoded_links';
        }

        if ( ! empty($anyHardCodedRules['positions']['styles']) &&
             strpos(maybe_serialize($anyHardCodedRules['positions']['styles']), 'wpacu_hardcoded_style_') !== false ) {
            $toFetch[] = 'wpacu_hardcoded_styles';
        }

        if ( ! empty($anyHardCodedRules['script_attrs']) ||
             ! empty($anyHardCodedRules['media_queries_load']['scripts']) ||
             ! empty($anyHardCodedRules['preloads']['scripts']) ||
             ( ! empty($anyHardCodedRules['positions']['scripts']) &&
               ( strpos(maybe_serialize($anyHardCodedRules['positions']['scripts']), 'wpacu_hardcoded_script_src_') !== false ) ) ) {
            $toFetch[] = 'wpacu_hardcoded_scripts_src';
        }

        if ( ! empty($anyHardCodedRules['positions']['scripts']) &&
             ( strpos(maybe_serialize($anyHardCodedRules['positions']['scripts']), 'wpacu_hardcoded_script_inline_')   !== false ||
               strpos(maybe_serialize($anyHardCodedRules['positions']['scripts']), 'wpacu_hardcoded_noscript_inline_') !== false ) ) {
            $toFetch[] = 'wpacu_hardcoded_scripts_noscripts_inline';
        }

        $collectionConfig['to_fetch']            = $toFetch;
        $collectionConfig['collect_link_styles'] = in_array('wpacu_hardcoded_links', $toFetch) || in_array('wpacu_hardcoded_styles', $toFetch);
        $collectionConfig['collect_scripts']     = in_array('wpacu_hardcoded_scripts_src', $toFetch) || in_array('wpacu_hardcoded_scripts_noscripts_inline', $toFetch);

        return $collectionConfig;
    }

    /**
     * @param $htmlSource
     * @param $anyHardCodedRules
     *
     * @return mixed
     */
    public static function maybeUnloadHardcodedAssets($htmlSource, $anyHardCodedRules)
    {
        if (! Main::instance()->areAssetRulesEnabled()) {
            return $htmlSource;
        }
        $handlesInfo = Main::getHandlesInfo();

        $hardcodedMarkedForUnloadList = ! empty($anyHardCodedRules['unload']) ? $anyHardCodedRules['unload'] : MainPro::getHardcodedUnloadList();

        $hardcodedUnloadedHandles = array();
        $hardcodedInactiveHandles = array('styles' => array(), 'scripts' => array());

        // Go through the unloaded CSS/JS and strip them from the HTML code
        if ( ! empty($hardcodedMarkedForUnloadList) ) {
            foreach ($hardcodedMarkedForUnloadList as $hardCodedType => $hardcodedHandles) {
                $hardcodedHandles = array_values(array_unique($hardcodedHandles));

                // Consecutive inline rules share one tokenization/reconstruction.
                // A legacy NOSCRIPT mutation is a barrier: later comparisons
                // must use the HTML produced by that rule, not stale offsets.
                $inlineSavedOutputs = array();
                $inlineBatchResult = null;

                foreach ($hardcodedHandles as $handleIndex => $hardcodedHandle) {
                    // This has to be turned off; sometimes it's used for loading the scripts marked for unload for debugging purposes
                    $preventHardCodedCssUnloading = isset($_GET['wpacu_no_hd_css_unload']);

                    if (in_array($hardCodedType, array('wpacu_hardcoded_links', 'wpacu_hardcoded_styles'), true)
                        && ! $preventHardCodedCssUnloading
                        && (empty($handlesInfo['styles'][$hardcodedHandle]['output'])
                            || ! is_string($handlesInfo['styles'][$hardcodedHandle]['output']))) {
                        $hardcodedInactiveHandles['styles'][] = $hardcodedHandle;
                    }

                    // STYLEs and LINKs ("stylesheet")
                    if ( (! $preventHardCodedCssUnloading) &&
                         (isset($handlesInfo['styles'][$hardcodedHandle]['output']) && $handlesInfo['styles'][$hardcodedHandle]['output']) &&
                         in_array($hardCodedType, array('wpacu_hardcoded_links', 'wpacu_hardcoded_styles')) )
                    {
                        $stripHardcodedAsset = self::stripHardcodedAsset($htmlSource, $hardCodedType, $handlesInfo, $hardcodedHandle);
                        $htmlSource = $stripHardcodedAsset['html_source'];

                        if ($stripHardcodedAsset['hardcoded_stripped']) {
                            $hardcodedUnloadedHandles[] = $hardcodedHandle;
                        } else {
                            $hardcodedInactiveHandles['styles'][] = $hardcodedHandle;
                        }
                    }

                    // This has to be turned off; sometimes it's used for loading the scripts marked for unloading for debugging purposes
                    $preventHardCodedJsUnloading = isset($_GET['wpacu_no_hd_js_unload']);

                    if (in_array($hardCodedType, array('wpacu_hardcoded_scripts_src', 'wpacu_hardcoded_scripts_noscripts_inline'), true)
                        && ! $preventHardCodedJsUnloading
                        && (empty($handlesInfo['scripts'][$hardcodedHandle]['output'])
                            || ! is_string($handlesInfo['scripts'][$hardcodedHandle]['output']))) {
                        $hardcodedInactiveHandles['scripts'][] = $hardcodedHandle;
                    }

                    // SCRIPTs ("src" and inline) and NOSCRIPTs
                    if ( (! $preventHardCodedJsUnloading) &&
                         (isset($handlesInfo['scripts'][$hardcodedHandle]['output']) && $handlesInfo['scripts'][$hardcodedHandle]['output']) &&
                         in_array($hardCodedType, array('wpacu_hardcoded_scripts_src', 'wpacu_hardcoded_scripts_noscripts_inline')) )
                    {
                        if ($hardCodedType === 'wpacu_hardcoded_scripts_noscripts_inline' &&
                            strpos($hardcodedHandle, 'wpacu_hardcoded_script_inline_') === 0 &&
                            is_string($handlesInfo['scripts'][$hardcodedHandle]['output']) &&
                            ! isset($inlineSavedOutputs[$hardcodedHandle])) {
                            $inlineSavedOutputs = array();
                            for ($i = $handleIndex, $count = count($hardcodedHandles); $i < $count; ++$i) {
                                $handle = $hardcodedHandles[$i];
                                if (empty($handlesInfo['scripts'][$handle]['output'])) {
                                    continue; // Missing handles cannot mutate HTML.
                                }
                                if (strpos($handle, 'wpacu_hardcoded_script_inline_') !== 0 ||
                                    ! is_string($handlesInfo['scripts'][$handle]['output'])) {
                                    break;
                                }
                                $inlineSavedOutputs[$handle] = $handlesInfo['scripts'][$handle]['output'];
                            }
                            $inlineBatchResult = self::stripInlineScriptHandles($htmlSource, $inlineSavedOutputs);
                            $htmlSource = $inlineBatchResult['html_source'];
                        }
                        if (isset($inlineSavedOutputs[$hardcodedHandle])) {
                            $stripHardcodedAsset = array('hardcoded_stripped' => isset($inlineBatchResult['stripped'][$hardcodedHandle]) ? $inlineBatchResult['stripped'][$hardcodedHandle] : '');
                        } else {
                            $inlineSavedOutputs = array();
                            $stripHardcodedAsset = self::stripHardcodedAsset($htmlSource, $hardCodedType, $handlesInfo, $hardcodedHandle);
                            $htmlSource = $stripHardcodedAsset['html_source'];
                        }

                        if ($stripHardcodedAsset['hardcoded_stripped']) {
                            $hardcodedUnloadedHandles[] = $hardcodedHandle;
                        } else {
                            $hardcodedInactiveHandles['scripts'][] = $hardcodedHandle;
                        }
                    }
                }
            }
        }

        ObjectCache::wpacu_cache_set('wpacu_hardcoded_unloaded_handles', $hardcodedUnloadedHandles);
        ObjectCache::wpacu_cache_set('wpacu_hardcoded_inactive_handles', array(
            'styles' => array_values(array_unique($hardcodedInactiveHandles['styles'])),
            'scripts' => array_values(array_unique($hardcodedInactiveHandles['scripts']))
        ));

        return $htmlSource;
    }

	/**
     * This method makes changes to the hardcoded assets loaded in the page such as:
     * - The assets will be moved from HEAD to BODY (or vice-versa) if they were marked for changing their positions
     * - Preloaded (for the hardcoded assets with "src" and "href") via "basic" or "async" method
     * - Have attributes added to the SCRIPT tag such as "defer" and "async"
     * - The assets will load based on the media query set (e.g. only for mobile view)
     *
	 * @param string $htmlSource
	 * @param array $anyHardCodedAssetsLoadedOnThisPage
	 * @param array $anyHardcodedAssetsAlreadyUnloaded
     * @param array $anyHardCodedRules
	 *
	 * @return string|string[]
	 */
	public static function maybeMoveAlterHardcodedAssets($htmlSource, $anyHardCodedAssetsLoadedOnThisPage = array(), $anyHardcodedAssetsAlreadyUnloaded = array(), $anyHardCodedRules = array())
	{
        if (! Main::instance()->areAssetRulesEnabled()) {
            return $htmlSource;
        }
        // Now that some hardcoded assets were unloaded (if any were marked for unloading), check the remaining loaded ones
        // in case there are loading rules set such as "defer" and "async" attributes for SCRIPT tags with "src"
        // or any loading based on the screen size for both LINK and SCRIPT tags

        /* [wpacu_timing] */ $wpacuTimingName = 'change_positions_hardcoded_assets'; Misc::scriptExecTimer( $wpacuTimingName ); /* [/wpacu_timing] */
        if ( ! empty($anyHardCodedRules['positions']) && ! wpacuIsDefinedConstant('WPACU_NO_POSITIONS_CHANGED_FOR_ASSETS') ) {
            $htmlSource = PositionsPro::moveForHardcoded($htmlSource, $anyHardcodedAssetsAlreadyUnloaded, $anyHardCodedAssetsLoadedOnThisPage);
        }
        /* [wpacu_timing] */ Misc::scriptExecTimer($wpacuTimingName, 'end'); /* [/wpacu_timing] */

        /* [wpacu_timing] */ $wpacuTimingName = 'preload_and_tag_changes_hardcoded_assets'; Misc::scriptExecTimer( $wpacuTimingName ); /* [/wpacu_timing] */
        if ( ! empty($anyHardCodedRules['script_attrs'])                  ||
             ! empty($anyHardCodedRules['media_queries_load']['styles'])  ||
             ! empty($anyHardCodedRules['media_queries_load']['scripts']) ||
             ! empty($anyHardCodedRules['preloads']['styles'])            ||
             ! empty($anyHardCodedRules['preloads']['scripts']) ) {
            $wpacuMainProClass = new MainPro();
            $wpacuPreloadClass = new Preloads();

            foreach ($anyHardCodedAssetsLoadedOnThisPage as $hardcodedGroupType => $hardCodedAssetsArray) {
                if ( $hardcodedGroupType === 'script_src_or_inline_and_noscript_inline_tags' &&
                    ! empty($hardCodedAssetsArray) &&
                    ( ! empty($anyHardCodedRules['script_attrs']) || ! empty($anyHardCodedRules['media_queries_load']['scripts']) || ! empty($anyHardCodedRules['preloads']['scripts']) ) ) {
                    foreach ($hardCodedAssetsArray as $tagOutput) {
                        if (strpos($tagOutput, '<script ') !== false && Misc::getValueFromTag($tagOutput, 'src', 'dom_with_fallback')) {
                            $contentUniqueStr = HardcodedAssets::determineHardcodedAssetSha1ForAssetsWithSource($tagOutput);
                            $generatedHandle  = HardcodedAssets::$handleScriptSrcPrefix . $contentUniqueStr;

                            if (in_array($generatedHandle, $anyHardcodedAssetsAlreadyUnloaded)) {
                                continue; // skip it as the hardcoded asset was unloaded
                            }

                            $tagOutputMaybeChanged = $tagOutput;

                            if ( ! empty($anyHardCodedRules['script_attrs']) || ! empty($anyHardCodedRules['media_queries_load']['scripts']) ) {
                                $tagOutputMaybeChanged = $wpacuMainProClass->scriptLoaderTag($tagOutput, $generatedHandle);

                                if ($tagOutputMaybeChanged !== $tagOutput) {
                                    $htmlSource = str_replace($tagOutput, $tagOutputMaybeChanged, $htmlSource);
                                }
                            }

                            // If the "media query load" was applied, preloading would be irrelevant and skipped
                            if ( ! empty($anyHardCodedRules['preloads']['scripts']) && strpos($tagOutputMaybeChanged, 'data-wpacu-applied-media-query=') === false ) {
                                $tagOutputMaybeChangedTwo = $wpacuPreloadClass->preloadJs($tagOutputMaybeChanged, $generatedHandle);
                                if ($tagOutputMaybeChangedTwo !== $tagOutputMaybeChanged) {
                                    if ($condComm = HardcodedAssets::isWithinConditionalComment($tagOutput, $anyHardCodedAssetsLoadedOnThisPage['within_conditional_comments'])) {
                                        $tagOutputMaybeChangedTwo = str_replace('<script ', '<script data-wpacu-cond-comm="' . $condComm . '" ', $tagOutputMaybeChangedTwo);
                                    }

                                    $htmlSource = str_replace($tagOutputMaybeChanged, $tagOutputMaybeChangedTwo, $htmlSource);
                                }
                            }
                        }
                    }
                } elseif ( $hardcodedGroupType === 'link_and_style_tags' &&
                           ! empty($hardCodedAssetsArray) &&
                           ( ! empty($anyHardCodedRules['media_queries_load']['styles']) || ! empty($anyHardCodedRules['preloads']['styles']) ) ) {
                    foreach ($hardCodedAssetsArray as $tagOutput) {
                        if (strpos($tagOutput, '<link ') !== false && Misc::getValueFromTag($tagOutput, 'href', 'dom_with_fallback')) {
                            $contentUniqueStr = HardcodedAssets::determineHardcodedAssetSha1ForAssetsWithSource($tagOutput);
                            $generatedHandle  = HardcodedAssets::$handleLinkPrefix . $contentUniqueStr;

                            if (in_array($generatedHandle, $anyHardcodedAssetsAlreadyUnloaded)) {
                                continue; // skip it as the hardcoded asset was unloaded
                            }

                            $tagOutputMaybeChanged = $tagOutput;

                            if ( ! empty($anyHardCodedRules['media_queries_load']['styles']) ) {
                                $tagOutputMaybeChanged = $wpacuMainProClass->styleLoaderTag($tagOutputMaybeChanged, $generatedHandle);

                                if ($tagOutputMaybeChanged !== $tagOutput) {
                                    $htmlSource = str_replace($tagOutput, $tagOutputMaybeChanged, $htmlSource);
                                }
                            }

                            // If the "media query load" was applied, preloading would be irrelevant and skipped
                            if ( ! empty($anyHardCodedRules['preloads']['styles']) && strpos($tagOutputMaybeChanged, 'data-wpacu-applied-media-query=') === false ) {
                                $tagOutputMaybeChanged = $wpacuPreloadClass->preloadCss($tagOutput, $generatedHandle);

                                if ($tagOutputMaybeChanged !== $tagOutput) {
                                    if ($condComm = HardcodedAssets::isWithinConditionalComment($tagOutput, $anyHardCodedAssetsLoadedOnThisPage['within_conditional_comments'])) {
                                        $tagOutputMaybeChanged = str_replace('<link ', '<link data-wpacu-cond-comm="' . $condComm . '" ', $tagOutputMaybeChanged);
                                    }

                                    $htmlSource = str_replace($tagOutput, $tagOutputMaybeChanged, $htmlSource);
                                }
                            }
                        }
                    }
                }
            }
        }
        /* [wpacu_timing] */ Misc::scriptExecTimer($wpacuTimingName, 'end'); /* [/wpacu_timing] */

		return $htmlSource;
	}

    /**
     * @param $tagOutput
     * @param $htmlSource
     *
     * @return array
     */
    public static function extractExactConditionalsAroundTag($tagOutput, $htmlSource)
    {
        $posUntilTagStarts  = strpos($htmlSource, $tagOutput);
        $htmlSourceUntilPos = substr($htmlSource, 0, $posUntilTagStarts);
        $htmlSourceFromPos  = substr($htmlSource, $posUntilTagStarts + strlen($tagOutput));

        $startCond = strrchr($htmlSourceUntilPos, '<!--');
        $endCond = strstr($htmlSourceFromPos, '-->', true) . '-->';

        return array('start' => $startCond, 'output' => $tagOutput, 'end' => $endCond);
    }

    /**
     * Read one tag at a known offset. Quotes delimit a value only immediately
     * after '=' (and optional whitespace); quotes inside an unquoted value are
     * literal characters, as in title=Don't. Never scan past an unfinished value.
     *
     * @param string $htmlSource
     * @param int $start
     * @return array|null
     */
    private static function readHtmlTagAt($htmlSource, $start)
    {
        $length = strlen($htmlSource);
        $cursor = $start + 1;
        $closing = isset($htmlSource[$cursor]) && $htmlSource[$cursor] === '/';
        if ($closing) {
            ++$cursor;
        }
        if ($cursor >= $length || ! preg_match('/[a-z]/i', $htmlSource[$cursor])) {
            return null;
        }
        $nameStart = $cursor;
        $whitespace = " \t\n\f\r";
        $cursor += strcspn($htmlSource, $whitespace . '/>', $cursor);
        $name = strtolower(substr($htmlSource, $nameStart, $cursor - $nameStart));
        $attributes = array();
        $selfClosing = false;
        while ($cursor < $length) {
            $cursor += strspn($htmlSource, $whitespace, $cursor);
            if ($cursor >= $length) {
                break;
            }
            if ($htmlSource[$cursor] === '>') {
                return array('name' => $name, 'closing' => $closing, 'self_closing' => $selfClosing,
                    'attributes' => $attributes, 'end' => $cursor + 1);
            }
            if ($htmlSource[$cursor] === '/') {
                ++$cursor;
                $selfClosing = isset($htmlSource[$cursor]) && $htmlSource[$cursor] === '>';
                continue;
            }
            $attributeStart = $cursor;
            // An unexpected '=' at the start belongs to the attribute name.
            if ($htmlSource[$cursor] === '=') {
                ++$cursor;
            }
            $cursor += strcspn($htmlSource, $whitespace . '/=>', $cursor);
            $attributeName = strtolower(substr($htmlSource, $attributeStart, $cursor - $attributeStart));
            $cursor += strspn($htmlSource, $whitespace, $cursor);
            $value = '';
            if ($cursor < $length && $htmlSource[$cursor] === '=') {
                ++$cursor;
                $cursor += strspn($htmlSource, $whitespace, $cursor);
                if ($cursor >= $length) {
                    break;
                }
                if ($htmlSource[$cursor] === '"' || $htmlSource[$cursor] === "'") {
                    $end = strpos($htmlSource, $htmlSource[$cursor], $cursor + 1);
                    if ($end === false) {
                        return null;
                    }
                    $value = substr($htmlSource, $cursor + 1, $end - $cursor - 1);
                    $cursor = $end + 1;
                } else {
                    $valueLength = strcspn($htmlSource, $whitespace . '>', $cursor);
                    $value = substr($htmlSource, $cursor, $valueLength);
                    $cursor += $valueLength;
                }
            }
            if (! isset($attributes[$attributeName])) {
                $attributes[$attributeName] = $value;
            }
        }
        return null;
    }

    /**
     * Locate complete, active inline SCRIPT tags without reserializing the page.
     * Raw-text rules apply to HTML elements, not SVG/MathML elements with the
     * same name. A self-closing slash is likewise significant only in foreign
     * content. Keep offsets so identical text in inert markup is never replaced.
     *
     * @param string $htmlSource
     * @return array|null Null on a tokenizer error; leave the source intact.
     */
    private static function getInlineScriptTagOffsets($htmlSource)
    {
        $stack = $scripts = array();
        $offset = $templateDepth = 0;
        $length = strlen($htmlSource);
        $rawTextNames = array('script', 'style', 'noscript', 'textarea', 'title', 'xmp', 'iframe', 'noembed', 'noframes');
        $voidNames = array('area', 'base', 'br', 'col', 'embed', 'hr', 'img', 'input', 'link', 'meta', 'param', 'source', 'track', 'wbr');
        $foreignBreakoutNames = array('b', 'big', 'blockquote', 'body', 'br', 'center', 'code', 'dd', 'div', 'dl', 'dt', 'em', 'embed', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'head', 'hr', 'i', 'img', 'li', 'listing', 'menu', 'meta', 'nobr', 'ol', 'p', 'pre', 'ruby', 's', 'small', 'span', 'strong', 'strike', 'sub', 'sup', 'table', 'tt', 'u', 'ul', 'var');

        while ($offset < $length) {
            $start = strpos($htmlSource, '<', $offset);
            if ($start === false) {
                break;
            }
            $offset = $start + 1;
            $parent = $stack ? $stack[count($stack) - 1] : array('name' => '', 'ns' => 'html', 'html_children' => true);
            if (substr($htmlSource, $start, 4) === '<!--') {
                if (substr($htmlSource, $start + 4, 1) === '>' || substr($htmlSource, $start + 4, 2) === '->') {
                    $offset = strpos($htmlSource, '>', $start + 4) + 1;
                    continue;
                }
                if (! preg_match('~--!?>~', $htmlSource, $end, PREG_OFFSET_CAPTURE, $start + 4)) {
                    break;
                }
                $offset = $end[0][1] + strlen($end[0][0]);
                continue;
            }
            if (substr($htmlSource, $start, 9) === '<![CDATA[') {
                $endMarker = $parent['ns'] === 'html' ? '>' : ']]>';
                $end = strpos($htmlSource, $endMarker, $start + 9);
                $offset = $end === false ? $length : $end + strlen($endMarker);
                continue;
            }
            if (isset($htmlSource[$offset]) && ($htmlSource[$offset] === '!' || $htmlSource[$offset] === '?')) {
                $end = strpos($htmlSource, '>', $offset + 1);
                $offset = $end === false ? $length : $end + 1;
                continue;
            }
            if (! preg_match('~\G</?[a-z]~i', $htmlSource, $unused, 0, $start)) {
                continue;
            }
            $token = self::readHtmlTagAt($htmlSource, $start);
            if ($token === null) {
                break; // The browser also keeps an unfinished tag/value inert.
            }
            $offset = $token['end'];
            $tag = substr($htmlSource, $start, $offset - $start);
            $name = $token['name'];
            if ($token['closing']) {
                // HTML recovery for </p> and </br> also leaves foreign content.
                // Otherwise a following HTML STYLE is mistaken for SVG markup,
                // and script-like text inside its CSS can be extracted and run.
                if ($parent['ns'] !== 'html' && ($name === 'p' || $name === 'br')) {
                    while ($stack && ! $stack[count($stack) - 1]['html_children']) {
                        array_pop($stack);
                    }
                }
                for ($i = count($stack) - 1; $i >= 0; --$i) {
                    if ($stack[$i]['name'] === $name) {
                        if ($name === 'template' && $stack[$i]['ns'] === 'html') {
                            --$templateDepth;
                        }
                        $stack = array_slice($stack, 0, $i);
                        break;
                    }
                    // An outer end tag cannot close an inert HTML template.
                    if ($stack[$i]['name'] === 'template' && $stack[$i]['ns'] === 'html') {
                        break;
                    }
                }
                continue;
            }

            $htmlChildren = $parent['html_children'];
            $attributes = $token['attributes'];
            if ($parent['ns'] === 'math' && in_array($parent['name'], array('mi', 'mo', 'mn', 'ms', 'mtext'), true) &&
                in_array($name, array('mglyph', 'malignmark'), true)) {
                $htmlChildren = false;
            }
            if (! $htmlChildren && (in_array($name, $foreignBreakoutNames, true) ||
                ($name === 'font' && (isset($attributes['color']) || isset($attributes['face']) || isset($attributes['size']))))) {
                // These HTML start tags leave foreign content, even without </svg>.
                while ($stack && ! $stack[count($stack) - 1]['html_children']) {
                    array_pop($stack);
                }
                $htmlChildren = true;
            }
            $namespace = $htmlChildren ? 'html' : $parent['ns'];
            if ($namespace === 'html' && ($name === 'svg' || $name === 'math')) {
                $namespace = $name;
            } elseif ($parent['ns'] === 'math' && $parent['name'] === 'annotation-xml' && $name === 'svg') {
                $namespace = 'svg';
            }
            // A slash at the end of an unquoted value belongs to that value.
            if ($namespace !== 'html' && $token['self_closing']) {
                continue;
            }
            if ($namespace === 'html' && $name === 'plaintext') {
                break;
            }
            if (($namespace === 'html' && in_array($name, $rawTextNames, true)) || ($namespace === 'svg' && $name === 'script')) {
                $closed = null;
                while (($end = stripos($htmlSource, '</' . $name, $offset)) !== false) {
                    $offset = $end + strlen($name) + 2;
                    if ($offset >= $length || strpos(" \t\n\f\r/>", $htmlSource[$offset]) === false) {
                        continue;
                    }
                    $closed = self::readHtmlTagAt($htmlSource, $end);
                    break;
                }
                if (! $closed) {
                    break;
                }
                $offset = $closed['end'];
                if ($name === 'script' && $templateDepth === 0) {
                    $scripts[] = array(substr($htmlSource, $start, $offset - $start), $start, $tag);
                }
                continue;
            }
            if ($namespace === 'html' && in_array($name, $voidNames, true)) {
                continue;
            }
            if ($namespace === 'html' && $name === 'template') {
                ++$templateDepth;
            }
            $htmlChildren = $namespace === 'html' || ($namespace === 'svg' && in_array($name, array('foreignobject', 'desc', 'title'), true)) ||
                ($namespace === 'math' && in_array($name, array('mi', 'mo', 'mn', 'ms', 'mtext'), true));
            if ($namespace === 'math' && $name === 'annotation-xml') {
                $htmlChildren = isset($attributes['encoding']) && in_array(strtolower(html_entity_decode($attributes['encoding'], ENT_QUOTES | ENT_HTML5, 'UTF-8')), array('text/html', 'application/xhtml+xml'), true);
            }
            $stack[] = array('name' => $name, 'ns' => $namespace, 'html_children' => $htmlChildren);
        }
        return $scripts;
    }

    /**
     * Remove matching inline scripts in one pass, retaining per-handle results.
     * The first matching rule owns a tag, just as with sequential removal.
     *
     * @param string $htmlSource
     * @param array $savedOutputs Handle => saved tag, in rule order
     * @param bool $collectStrippedTags Used by relocation of a single handle
     * @return array
     */
    private static function stripInlineScriptHandles($htmlSource, $savedOutputs, $collectStrippedTags = false)
    {
        $result = array('html_source' => $htmlSource, 'stripped' => array(), 'tags' => array());
        if (! $savedOutputs) {
            return $result;
        }
        $scriptTags = self::getInlineScriptTagOffsets($htmlSource);
        if ($scriptTags === null) {
            return $result;
        }
        $updatedHtmlSource = '';
        $copiedThrough = 0;
        foreach ($scriptTags as $scriptTag) {
            list($tag, $offset, $openingTag) = $scriptTag;
            if (Misc::hasAttributeInHtmlTag($openingTag, 'src') ||
                HardcodedAssets::skipTagIfNotRelevant($tag, 'whole_tag', 'js')) {
                continue;
            }
            foreach ($savedOutputs as $handle => $savedOutput) {
                // Empty/whitespace-only scripts use the whole tag as their handle.
                if ($savedOutput !== $tag && ! self::canBeConsideredTheSameTag($savedOutput, $tag, 'script', $handle)) {
                    continue;
                }
                $updatedHtmlSource .= substr($htmlSource, $copiedThrough, $offset - $copiedThrough);
                $copiedThrough = $offset + strlen($tag);
                $result['stripped'][$handle] = $tag;
                if ($collectStrippedTags) {
                    $result['tags'][] = $tag;
                }
                break;
            }
        }
        if ($copiedThrough > 0) {
            $result['html_source'] = $updatedHtmlSource . substr($htmlSource, $copiedThrough);
        }
        return $result;
    }

    /**
     * @param $htmlSource
     * @param $hardCodedType
     * @param $handlesInfo
     * @param $hardcodedHandle
     * @param $condComm
     * @param bool $collectStrippedTags Collect complete tags in document order for relocation
     *
     * @return array
     */
    public static function stripHardcodedAsset($htmlSource, $hardCodedType, $handlesInfo, $hardcodedHandle, $condComm = '', $collectStrippedTags = false)
    {
        $assetType = '';

        if (in_array($hardCodedType, array('wpacu_hardcoded_links', 'wpacu_hardcoded_styles'))) {
            $assetType = 'styles';
        } elseif (in_array($hardCodedType, array('wpacu_hardcoded_scripts_src', 'wpacu_hardcoded_scripts_noscripts_inline'))) {
            $assetType = 'scripts';
        }

        if ( $assetType === '' || ! isset($handlesInfo[$assetType][$hardcodedHandle]['output']) ) {
            return array('html_source' => $htmlSource, 'hardcoded_stripped' => '');
        }

        $hardcodedStripped = ''; // default
        $htmlSourceBefore  = $htmlSource;

        if ( ! $condComm && $hardCodedType === 'wpacu_hardcoded_scripts_noscripts_inline' &&
             strpos($hardcodedHandle, 'wpacu_hardcoded_script_inline_') === 0 ) {
            // One content-based handle can represent several tags with different IDs/attributes.
            // Use the same JS comparison as the manager and remove every matching occurrence.
            $batch = self::stripInlineScriptHandles($htmlSource, array($hardcodedHandle => $handlesInfo[$assetType][$hardcodedHandle]['output']), $collectStrippedTags);
            $result = array('html_source' => $batch['html_source'], 'hardcoded_stripped' => isset($batch['stripped'][$hardcodedHandle]) ? $batch['stripped'][$hardcodedHandle] : '');
            if ($collectStrippedTags) {
                $result['hardcoded_stripped_tags'] = $batch['tags'];
            }
            return $result;
        }

        if ($condComm) {
            $extractOutput = self::extractExactConditionalsAroundTag($handlesInfo[$assetType][$hardcodedHandle]['output'], $htmlSource);
            $tagToReplace = $extractOutput['start'] . $extractOutput['output'] . $extractOutput['end'];

            $htmlSource = str_replace($tagToReplace, '', $htmlSource);

            if ($htmlSource !== $htmlSourceBefore) {
                $hardcodedStripped = $tagToReplace;
                return array('html_source' => $htmlSource, 'hardcoded_stripped' => $hardcodedStripped);
            }
        }

        $htmlSource = strtr($htmlSource, array($handlesInfo[$assetType][$hardcodedHandle]['output'] => ''));

        if ($htmlSource !== $htmlSourceBefore) {
            return array('html_source' => $htmlSource, 'hardcoded_stripped' => $handlesInfo[$assetType][$hardcodedHandle]['output']);
        }

        // No change? Perhaps it was altered (e.g. minified or had white space stripped)
        foreach (self::alternativeValuesIfMinified($handlesInfo[$assetType][$hardcodedHandle]['output']) as $altTag) {
            $htmlSource = str_replace($altTag, '', $htmlSource);

            if ($htmlSource !== $htmlSourceBefore) {
                return array('html_source' => $htmlSource, 'hardcoded_stripped' => $handlesInfo[$assetType][$hardcodedHandle]['output']);
            }
        }

        if (isset($handlesInfo[$assetType][$hardcodedHandle]['output_min']) && $handlesInfo[$assetType][$hardcodedHandle]['output_min']) {
            $htmlSource = str_replace($handlesInfo[$assetType][$hardcodedHandle]['output_min'], '', $htmlSource);

            if ($htmlSource !== $htmlSourceBefore) {
                return array('html_source' => $htmlSource, 'hardcoded_stripped' => $handlesInfo[$assetType][$hardcodedHandle]['output_min']);
            }
        }

        // Still no change? The tag output might be changed, but the relative source file could be the same
        // Or the tag has new attribute, but the inline code is the same
        // Go through the HTML source one last time and attempt to strip the tag if it matches the criteria
        $possibleHardcodedOutputs = self::possibleHardcodedOutputs($handlesInfo[$assetType][$hardcodedHandle]['output'], $hardCodedType, $htmlSource);

        if (count($possibleHardcodedOutputs) > 1) {
            foreach ( $possibleHardcodedOutputs as $outputToReplace ) {
                $htmlSource = str_replace($outputToReplace, '', $htmlSource);

                if ($htmlSource !== $htmlSourceBefore) {
                    $hardcodedStripped = $outputToReplace;
                    return array('html_source' => $htmlSource, 'hardcoded_stripped' => $hardcodedStripped);
                }
            }
        }

        return array('html_source' => $htmlSource, 'hardcoded_stripped' => $hardcodedStripped);
    }

	/**
	 * Sometimes, libraries such as Minify_HTML (source: https://github.com/mrclay/minify/blob/master/lib/Minify.php) are used
	 * which alter the content of the hardcoded asset, so even though it's the same, Asset CleanUp (Pro) might not detect it
	 * Let's make sure they are still found in case Minify_HTML is triggered by a different optimization plugin (e.g. WP Rocket, Autoptimize)
	 *
	 * @param $hardcodedAsset
	 * @return array
	 */
	public static function alternativeValuesIfMinified($hardcodedAsset)
	{
		return array(
			MinifyHtmlPro::minify($hardcodedAsset)
		);
	}

	/**
	 * @param $savedHardcodedOutput
	 * @param $hardCodedType
	 * @param $htmlSource
	 *
	 * @return array
     *
     * @noinspection PhpUndefinedVariableInspection
     */
	public static function possibleHardcodedOutputs($savedHardcodedOutput, $hardCodedType, $htmlSource)
	{
		$possibleHardcodedOutputs = array($savedHardcodedOutput);

		// Is the hardcoded content the same for the targeted tag? Stop here
		if (strpos($htmlSource, $savedHardcodedOutput) !== false) {
			return $possibleHardcodedOutputs;
		}

		// Step 1: Determine the type of the hardcoded asset (STYLE, LINK with "href", SCRIPT, SCRIPT with "src")
		if (in_array($hardCodedType, array('wpacu_hardcoded_links', 'wpacu_hardcoded_scripts_src'))) {
			$relSource = HardcodedAssets::getRelSourceFromTagOutputForReference($savedHardcodedOutput);

			if (! $relSource) {
				return $possibleHardcodedOutputs;
			}

			if ($hardCodedType === 'wpacu_hardcoded_links') {
				preg_match_all( '#<link[^>]*' . preg_quote( $relSource, '/' ) . '.*(>)#Usmi', $htmlSource, $matchedTags );
			} else {
				preg_match_all( '#<script[^>]*' . preg_quote( $relSource, '/' ) . '.*(>)(|\s+)</script>#Usmi', $htmlSource, $matchedTags );

				}

			if ( ! isset($matchedTags[0][0]) ) {
				return $possibleHardcodedOutputs;
			}

			foreach ($matchedTags[0] as $matchedAliasTag) {
				$toMatchWithinString = ($hardCodedType === 'wpacu_hardcoded_links')
					? '#rel(\s+|)=(\s+|)(["\'])stylesheet(["\'])|src(\s+|)=(\s+|)stylesheet(\s+)#Usmi'
					: '#src(\s+|)=(\s+|)(["\'])(.*)(["\'])|src(\s+|)=(\s+|)(.*)(\s+)#Usmi';

				if (! preg_match($toMatchWithinString, $matchedAliasTag)) {
					continue;
				}

				$possibleHardcodedOutputs[] = $matchedAliasTag;
				$possibleHardcodedOutputs[] = MinifyHtmlPro::minify($matchedAliasTag); // perhaps it was manually minified (e.g. by a developer)
			}
		} elseif (in_array($hardCodedType, array('wpacu_hardcoded_styles', 'wpacu_hardcoded_scripts_noscripts_inline'))) {
            $forTagType = '';

			if ($hardCodedType === 'wpacu_hardcoded_styles') {
				$forTagType = 'style';
			} elseif ($hardCodedType === 'wpacu_hardcoded_scripts_noscripts_inline') {
				if (strncmp($savedHardcodedOutput, '<script', 7) === 0) {
					$forTagType = 'script';
				} elseif (strncmp($savedHardcodedOutput, '<noscript', 9) === 0) {
					$forTagType = 'noscript';
				}
			}

            if ( $forTagType === '' ) {
                return $possibleHardcodedOutputs; // something's funny there
            }

			$tagContent = self::getTagContent($savedHardcodedOutput, $forTagType);

			if ($tagContent) {
				preg_match_all('@(<'.$forTagType.'[^>]*?>)(.*?)</'.$forTagType.'>@si', $htmlSource, $matchedFromHtmlSource);

				if ( ! empty($matchedFromHtmlSource[0]) && ! empty($matchedFromHtmlSource[2]) ) {
					foreach ($matchedFromHtmlSource[2] as $tagIndex => $tagContentFromList) {
						if ($forTagType === 'script' || $forTagType === 'noscript') {
							$tagOutputFromMatch = $matchedFromHtmlSource[0][$tagIndex];

							if ($forTagType === 'script' && stripos($tagOutputFromMatch, ' src') !== false) {
								continue; // Only SCRIPT with inline JS is allowed (no "src" attribute)
							}
						}

						if (trim($tagContentFromList) === '') {
							continue; // it needs to have a content to compare against
						}

						if ( trim($tagContentFromList) === $tagContent || self::compareMinifiedCss($tagContentFromList, $tagContent) ) {
							$possibleHardcodedOutputs[] = $matchedFromHtmlSource[0][$tagIndex];
						}
					}
				}
			}
		}

		return $possibleHardcodedOutputs;
	}

	/**
	 * @param $minifyOne
	 * @param $minifyTwo
	 *
	 * @return bool
	 */
	public static function compareMinifiedCss($minifyOne, $minifyTwo)
	{
		$minifyOneResult = MinifyCss::applyMinification($minifyOne, true);
		$minifyTwoResult = MinifyCss::applyMinification($minifyTwo, true);

		$reps = array(
			':0px}' => ':0}'
		);

		$minifyOneResult = str_replace(array_keys($reps), array_values($reps), $minifyOneResult);
		$minifyTwoResult = str_replace(array_keys($reps), array_values($reps), $minifyTwoResult);

		return $minifyOneResult === $minifyTwoResult;
	}

	/**
	 * @param $tagOutput
	 * @param $forTagType
	 *
	 * @return false|string
	 */
	public static function getTagContent($tagOutput, $forTagType)
	{
		preg_match_all('@(<'.$forTagType.'[^>]*?>)(.*?)</'.$forTagType.'>@si', $tagOutput, $matches);

		if (isset($matches[0][0], $matches[2][0]) && strlen($tagOutput) === strlen($matches[0][0])) {
			return trim($matches[2][0]);
		}

		return false;
	}

    /**
	 * @param $tagOutputFromRow
	 * @param $handlePrefix
	 * @param $generatedHandle
	 * @param $handlesInfo
	 *
	 * @return void
	 */
	public static function maybeUpdateOldGeneratedHandleNameWithTheNewOne($tagOutputFromRow, $handlePrefix, $generatedHandle, $handlesInfo)
	{
		// If the newly generated handle name is different from the old one from the database, removing the rule form the CSS/JS manager won't work
		// Update the old handle name from the database with the new one (fetch the database entries and update them accordingly)
		if ( $handlePrefix === 'wpacu_hardcoded_style_' || $handlePrefix === 'wpacu_hardcoded_link_' ) {
			$forTagType = 'style';
			$assetType  = 'styles';
		} else {
			$forTagType = 'script';
			$assetType  = 'scripts';
		}

		if (empty($handlesInfo[$assetType]) || ! empty($handlesInfo[$assetType][$generatedHandle]['output'])) {
			return; // stop here as the newly generated handle already exists in the database or there are no assets saved yet (so nothing to update)
		}

		foreach ($handlesInfo[$assetType] as $assetHandleFromDb => $assetValuesFromDb) {
			if (strpos($assetHandleFromDb, 'wpacu_hardcoded_') === false) {
				continue; // not a hardcoded tag
			}

			$tagOutputFromDb = (isset($assetValuesFromDb['output']) && $assetValuesFromDb['output']) ? $assetValuesFromDb['output'] : false;

			if (! $tagOutputFromDb) {
				continue; // no output to compare against
			}

			if (self::canBeConsideredTheSameTag($tagOutputFromRow, $tagOutputFromDb, $forTagType, $generatedHandle)) {
				// A match was found. The handle from the database is outdated, and $assetHandleFromDb will get updated to $generatedHandle

				self::updateHandle($assetHandleFromDb, $generatedHandle);
			}
		}
	}

	/**
	 * Look for all the places where a handle could be located and change its name
	 *
	 * @param $currentHandle
	 * @param $newHandle
	 * @param $triggerQueries
	 *
	 * @return void
	 */
	public static function updateHandle($currentHandle, $newHandle, $triggerQueries = true)
	{
		global $wpdb;

		if ( ! $triggerQueries ) {
			echo 'Queries are not triggered for debugging purposes' . "\n";
		}

		// Prepare just in case
		$preparedCurrentHandle = sanitize_title($currentHandle);
		$preparedNewHandle     = sanitize_title($newHandle);
		$preparedPluginPrefix  = sanitize_title(WPACU_PLUGIN_ID.'_');

		// "options" table
		$sqlUpdateQuery = <<<SQL
UPDATE `{$wpdb->prefix}options`
SET `option_value` = REPLACE(`option_value`, '{$preparedCurrentHandle}', '{$preparedNewHandle}')
WHERE `option_name` LIKE '%{$preparedPluginPrefix}%' AND `option_value` LIKE '%{$preparedCurrentHandle}%'
SQL;
		if ($triggerQueries) {
			$wpdb->query( $sqlUpdateQuery );
		}

		// Make sure all other tables from the database where there might be plugin rules are also updated
		// `postmeta`, `usermeta`, `termmeta` tables
		// `usermeta` and `termmeta` might have traces from the Pro version (if ever used)
		foreach (array('postmeta', 'usermeta', 'termmeta') as $tableBaseName) {
			$sqlUpdateQuery = <<<SQL
UPDATE `{$wpdb->prefix}{$tableBaseName}`
SET `meta_value` = REPLACE(`meta_value`, '{$preparedCurrentHandle}', '{$preparedNewHandle}')
WHERE `meta_key` LIKE '%{$preparedPluginPrefix}%' AND `meta_value` LIKE '%{$preparedCurrentHandle}%'
SQL;
			if ($triggerQueries) {
				$wpdb->query( $sqlUpdateQuery );
			}
		}
	}

    /**
     * @param $data
     *
     * @return array
     */
    public static function generateAssetDataForRules($data)
    {
        $assetType  = $data['row']['asset_type'];
        $dataRowObj = $data['row']['obj'];

        $tagOutputFromRow = $data['row']['obj']->tag_output;

        $possibleHardcodedHandles = array_merge(
            array($data['row']['obj']->handle),
            $data['row']['obj']->handles_maybe
        );

        $activePageLevel = isset($data['current_unloaded_page_level'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['current_unloaded_page_level'][$assetType], $tagOutputFromRow);

        if ($activePageLevel) {
            $data['row']['class']   = 'wpacu_not_load';
            $data['row']['checked'] = 'checked="checked"';
        }

        /*
         * $dataHH['row']['is_group_unloaded'] is only used to apply a red background in the asset's area to point out that the asset is unloaded
         * is set to `true` if either the asset is unloaded everywhere or it's unloaded on a group of pages (such as all pages belonging to 'page' post type)
        */
        $data['row']['global_unloaded'] = $data['row']['is_post_type_unloaded'] = $data['row']['is_group_unloaded'] = false;

        // Mark it as unloaded - Everywhere
        if (isset($data['global_unload'][$assetType]) &&
            is_array($data['global_unload'][$assetType]) &&
            HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles,
                $data['global_unload'][$assetType], $tagOutputFromRow)) {
            $data['row']['global_unloaded']       = $data['row']['is_group_unloaded'] = true;
            $data['row']['at_least_one_rule_set'] = true;
        }

        // Mark it as unloaded - for the Current Post Type
        if (isset($data['bulk_unloaded_type'], $data['bulk_unloaded'][$data['bulk_unloaded_type']][$assetType])
            && is_array($data['bulk_unloaded'][$data['bulk_unloaded_type']][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles,
                $data['bulk_unloaded'][$data['bulk_unloaded_type']][$assetType], $tagOutputFromRow)) {
            $data['row']['is_group_unloaded']     = true;
            $data['row']['at_least_one_rule_set'] = true;

            if ($data['bulk_unloaded_type'] === 'post_type') {
                $data['row']['is_post_type_unloaded'] = true;
                $data['row']['at_least_one_rule_set'] = true;
            }
        }

        $isUnloadRegExMatch = isset($data['unloads_regex_matches'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['unloads_regex_matches'][$assetType], $tagOutputFromRow);

        $isLoadExceptionPerPage = isset($data['load_exceptions_per_page'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_per_page'][$assetType], $tagOutputFromRow);

        $isLoadExceptionForCurrentPostType = isset($data['load_exceptions_post_type'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_post_type'][$assetType], $tagOutputFromRow);

        $isLoadExceptionRegExMatch = isset($data['load_exceptions_regex_matches'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_regex_matches'][$assetType], $tagOutputFromRow);

        $isLoadExceptionForCurrentPostViaTax = isset($data['load_exceptions_post_type_via_tax_matches'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_post_type_via_tax_matches'][$assetType], $tagOutputFromRow);

        $isLoadExceptionForCurrentTaxType = isset($data['load_exceptions_via_tax_type_matches'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_via_tax_type_matches'][$assetType], $tagOutputFromRow);

        $isLoadExceptionAuthorType = isset($data['load_exceptions_via_author_type_matches'][$assetType])
            && HardcodedAssetsPro::ruleMatchesForHardcodedList($possibleHardcodedHandles, $data['load_exceptions_via_author_type_matches'][$assetType], $tagOutputFromRow);

        $data['row']['is_load_exception_per_page']        = $isLoadExceptionPerPage;
        $data['row']['is_load_exception_post_type']       = $isLoadExceptionForCurrentPostType;
        $data['row']['is_load_exception_via_tax_type']    = $isLoadExceptionForCurrentTaxType;
        $data['row']['is_load_exception_via_author_type'] = $isLoadExceptionAuthorType;

        $isLoadException = $isLoadExceptionPerPage ||
                           $isLoadExceptionForCurrentPostType ||
                           $isLoadExceptionRegExMatch ||
                           $isLoadExceptionForCurrentPostViaTax ||
                           $isLoadExceptionForCurrentTaxType ||
                           $isLoadExceptionAuthorType;

        $data['row']['is_load_exception'] = $isLoadException;

        // No load exception to any kind and a bulk unload rule is applied? Append the CSS class for unloading
        if ( ! $isLoadException && ($data['row']['is_group_unloaded'] || $isUnloadRegExMatch)) {
            $data['row']['at_least_one_rule_set'] = true;
            $data['row']['class']                 .= ' wpacu_not_load';
        }

        if (isset($dataRowObj->position_new) && $dataRowObj->position_new !== $dataRowObj->position) {
            $data['row']['class']                 .= ' wpacu_location_changed';
            $data['row']['at_least_one_rule_set'] = true;
        }

        $isAssetPreload = (isset($data['preloads'][$assetType][$dataRowObj->handle]) && $data['preloads'][$assetType][$dataRowObj->handle])
            ? $data['preloads'][$assetType][$dataRowObj->handle]
            : false;

        if ($isAssetPreload) {
            $data['is_preload']                   = $isAssetPreload;
            $data['row']['at_least_one_rule_set'] = true;
        }

        return $data;
    }

    /**
	 * @param $allPossibleHardcodedHandles
	 * @param $ruleList
	 * @param $tagOutputFromRow
	 *
	 * @return bool
	 */
	public static function ruleMatchesForHardcodedList($allPossibleHardcodedHandles, $ruleList, $tagOutputFromRow)
	{
		// Take the current hardcoded asset that is marked for unload
		// This is like a fallback for an older outputs saved
		// If the tag content or its minified content is the same as any of the found tags in the HTML source
		// grab its handle name and append it to the $allPossibleHardcodedHandles list

		// Any match already?
		if (MiscAdminPro::inArrayIfAnyExists($allPossibleHardcodedHandles, $ruleList)) {
			return true;
		}

		// Last check, compare the outputs of the saved tag marked for unload and the ones found in the HTML source
		if ( ! empty($ruleList) ) {
			$handlesInfo = Main::getHandlesInfo();

			foreach ($ruleList as $ruleHardcodedHandle) {
				if (strpos($ruleHardcodedHandle, 'wpacu_hardcoded_') === false) {
					continue; // skip non-hardcoded assets as they are irrelevant in this case
				}

				if ( strpos( $ruleHardcodedHandle, 'wpacu_hardcoded_style_' ) !== false || strpos( $ruleHardcodedHandle, 'wpacu_hardcoded_link_' ) !== false ) {
					$assetType  = 'styles';
					$forTagType = 'style';
				} else {
					$assetType  = 'scripts';
					$forTagType = 'script';
				}

				// Get the output of the tag from $handlesInfo and compare it with the current targeted tag: $tagOutputFromRow
				$tagOutputFromHandlesInfo = isset( $handlesInfo[ $assetType ][ $ruleHardcodedHandle ]['output'] ) ? $handlesInfo[ $assetType ][ $ruleHardcodedHandle ]['output'] : false;

				if ( ! $tagOutputFromHandlesInfo ) {
					continue; // nothing to compare against
				}

				if (self::canBeConsideredTheSameTag($tagOutputFromHandlesInfo, $tagOutputFromRow, $forTagType, $ruleHardcodedHandle)) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * @param $tagOne
	 * @param $tagTwo
	 * @param $forTagType
	 * @param $hardcodedHandle
	 *
	 * @return bool
	 */
	public static function canBeConsideredTheSameTag($tagOne, $tagTwo, $forTagType, $hardcodedHandle)
	{
		$hardcodedLinkOrScriptWithSource = ( strpos($hardcodedHandle, 'wpacu_hardcoded_link_') !== false)
		                                   || ( strpos($hardcodedHandle, 'wpacu_hardcoded_script_src_') !== false);

		if ($hardcodedLinkOrScriptWithSource) {
			// In case old LINK[rel="stylesheet"][src] and SCRIPT[src] tags are in the database, make sure to compare the source code with the ones from the HTML source
			$finalCleanSourceFromOne = HardcodedAssets::getRelSourceFromTagOutputForReference($tagOne);
			$finalCleanSourceFromTwo = HardcodedAssets::getRelSourceFromTagOutputForReference($tagTwo);

			if (($finalCleanSourceFromOne && $finalCleanSourceFromTwo) && $finalCleanSourceFromOne === $finalCleanSourceFromTwo) {
				return true;
			}
		}

		$hardcodedInlineStyleOrInlineScript = ( strpos($hardcodedHandle, 'wpacu_hardcoded_style_') !== false) || ( strpos($hardcodedHandle, 'wpacu_hardcoded_script_inline_') !== false);

		if ($hardcodedInlineStyleOrInlineScript) {
			$tagContentFromOne = self::getTagContent( $tagOne, $forTagType );
			$tagContentFromTwo = self::getTagContent( $tagTwo, $forTagType );

			if ( ($tagOne && $tagTwo) &&
                 $tagContentFromOne !== '' && $tagContentFromTwo !== '' &&
                 $tagContentFromOne === $tagContentFromTwo ) { // If the tag content the same?
				return true;
			}

			// Last try, compare the minified content for both tag outputs
			if ( $forTagType === 'style' &&
                 $tagContentFromOne !== '' && $tagContentFromTwo !== '' &&
                 self::compareMinifiedCss( $tagContentFromOne, $tagContentFromTwo ) ) {
				return true;
			}

			if ( $forTagType === 'script' &&
                 $tagContentFromOne !== '' && $tagContentFromTwo !== '' &&
                 self::minifyInlineJsForComparison( $tagContentFromOne ) === self::minifyInlineJsForComparison( $tagContentFromTwo ) ) {
				return true;
			}
		}

		return false;
	}

    private static function minifyInlineJsForComparison($content)
    {
        // Several rules compare the same saved/candidate bodies. Minify each
        // distinct body once per request, without changing the comparison or
        // bypassing the HTML context checks used when removing/moving tags.
        static $cache = array();
        $key = sha1($content);
        if (! array_key_exists($key, $cache)) {
            $cache[$key] = MinifyJs::applyMinification($content);
        }
        return $cache[$key];
    }

    /**
     * @param $tagOutput
     * @param $prefix
     *
     * @return string[]
     */
    public static function getPossibleOlderHandlesForHardcodedTag($tagOutput, $prefix)
    {
        $possibleHandles = array($prefix . sha1($tagOutput)); // the original tag

        if (strpos($prefix, '_style') !== false) {
            $tagContentMinified = MinifyCss::applyMinification(HardcodedAssetsPro::getTagContent($tagOutput, 'style'));

            if ($tagContentMinified) {
                $possibleHandles[] = $prefix . sha1($tagContentMinified);

                $reps         = array(':0px}' => ':0}');
                $minifyCssAlt = str_replace(array_keys($reps), array_values($reps), $tagContentMinified);

                $possibleHandles[] = $prefix . sha1($minifyCssAlt);
            }
        } elseif (strpos($prefix, '_script_inline') !== false) {
            $tagContentMinified = MinifyJs::applyMinification(HardcodedAssetsPro::getTagContent($tagOutput, 'script'));

            if ($tagContentMinified) {
                $possibleHandles[] = $prefix . sha1($tagContentMinified);
            }
        }

        return $possibleHandles;
    }
}
