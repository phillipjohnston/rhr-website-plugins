<?php
namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;

use WpAssetCleanUpPro\MainPro;

/**
 * Class MatchMediaLoadPro
 * @package WpAssetCleanUp\OptimiseAssets
 */
class MatchMediaLoadPro
{
    /**
     * @param string $htmlSource
     * @param array $matchesSourcesFromTags
     * @param string $assetType
     *
     * @return string
     */
    public static function alterHtmlSourceForMediaQueriesLoad($htmlSource, $matchesSourcesFromTags, $assetType)
    {
        if ($assetType === 'styles') {
            $linkTagsToFallback = array();
            $conditionalStylePreloads = array();
        }

        if (! empty($matchesSourcesFromTags)) {
            foreach ($matchesSourcesFromTags as $matchedValues) {
                $matchedTag = $matchedValues[0];

                if ($assetType === 'scripts') {
                    $maybeSrcValue = Misc::getValueFromTag($matchedTag, 'src', 'dom_with_fallback');

                    if ( ! $maybeSrcValue) {
                        // The RegEx fetched the first part of the inline tag starting with <script
                        // Get the rest of the content including the closing </script>
                        $matchedTagResult = self::extractFullScriptTagFromOpenTag($htmlSource, $matchedTag);
                        $matchedTag       = $matchedTagResult['full_tag'];

                        }
                }

                $newTag = self::maybeAlterToMatchMediaTag($matchedTag, $assetType);

                if ($matchedTag !== $newTag) {
                    $htmlSource = str_replace($matchedTag, $newTag, $htmlSource);

                    if ($assetType === 'styles') {
                        $href = Misc::getValueFromTag($matchedTag, 'href');
                        $query = Misc::getValueFromTag($matchedTag, 'data-wpacu-apply-media-query');
                        if ($href && $query) {
                            $conditionalStylePreloads[$href][] = $query;
                        }
                        // Use the <NOSCRIPT> tags as a fallback for LINK tags in case JavaScript is disabled in the visitor's browser
                        // There's no point in adding any for the SCRIPT tags as they will not load at all anyway
                        $newFallbackTag = str_replace('data-wpacu-apply-media-query=', 'data-wpacu-applied-media-query=', $matchedTag);
                        $linkTagsToFallback[] = $newFallbackTag;
                    }
                }
            }
        }

        if ( ! empty($linkTagsToFallback) ) {
            ObjectCache::wpacu_cache_add('wpacu_link_tags_fallback', $linkTagsToFallback);
        }

        if (! empty($conditionalStylePreloads)) {
            $htmlSource = self::restrictExistingStylePreloads($htmlSource, $conditionalStylePreloads);
        }

        return $htmlSource;
    }

    /**
     * Keep existing CSS preloads from bypassing a successfully applied loading rule.
     * Ordinary preloads use native media gating, so eligible downloads still start
     * before the footer's stylesheet loader runs. Preserve independent media rules.
     */
    private static function restrictExistingStylePreloads($htmlSource, $rules)
    {
        $pattern = <<<'REGEX'
~<!--[\s\S]*?(?:-->|$)|<(script|style|noscript|textarea|title|xmp|iframe|noembed)\b(?:"[^"]*"|'[^']*'|[^'">])*\s*>[\s\S]*?(?:</\1\s*>|$)|<(?:"[^"]*"|'[^']*'|[^'">])*>~i
REGEX;
        if (! preg_match_all($pattern, $htmlSource, $tokens, PREG_OFFSET_CAPTURE)) {
            return $htmlSource;
        }

        $baseUrl = Misc::getCurrentPageUrl(false);
        $baseFound = false;
        $templateDepth = 0;
        $links = array();
        foreach ($tokens[0] as $token) {
            if (! preg_match('~^<(/?)([a-z][a-z0-9:-]*)\b~i', $token[0], $name)) {
                continue;
            }
            $tagName = strtolower($name[2]);
            if ($tagName === 'template') {
                $templateDepth = $name[1] === '/' ? max(0, $templateDepth - 1) : $templateDepth + 1;
                continue;
            }
            if ($templateDepth || $name[1] === '/' || ! in_array($tagName, array('base', 'link'), true)) {
                continue;
            }
            $attributes = self::getPreloadTagAttributes($token[0]);
            if ($tagName === 'base' && ! $baseFound && isset($attributes['href'])) {
                $baseUrl = \WP_Http::make_absolute_url($attributes['href']['value'], $baseUrl);
                $baseFound = true;
            } elseif ($tagName === 'link') {
                $links[] = array('tag' => $token[0], 'offset' => $token[1], 'attributes' => $attributes);
            }
        }

        $rulesByUrl = array();
        foreach ($rules as $href => $queries) {
            $url = self::normalizePreloadUrl($href, $baseUrl);
            foreach ($queries as $query) {
                $rulesByUrl[$url][] = html_entity_decode($query, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }

        // Reverse offsets keep repeated tags independent, including identical
        // text inside comments, templates and scripts, which must remain intact.
        foreach (array_reverse($links) as $link) {
            $attributes = $link['attributes'];
            if (! isset($attributes['rel'], $attributes['as'], $attributes['href']) ||
                strtolower(trim($attributes['rel']['value'])) !== 'preload' ||
                strtolower(trim($attributes['as']['value'])) !== 'style' || isset($attributes['data-wpacu-skip'])) {
                continue;
            }
            $url = self::normalizePreloadUrl($attributes['href']['raw_value'], $baseUrl);
            if (! isset($rulesByUrl[$url])) {
                continue;
            }
            // Several conditional handles can refer to the same URL. Any of
            // their queries may permit its download (a native comma-separated OR).
            $query = implode(', ', array_unique($rulesByUrl[$url]));
            $media = isset($attributes['media']) ? trim($attributes['media']['value']) : '';
            $tag = $link['tag'];

            if ($media === '' || strcasecmp($media, 'all') === 0 || $media === $query) {
                if (isset($attributes['media'])) {
                    $attr = $attributes['media'];
                    $tag = substr_replace($tag, ' media="'.esc_attr($query).'"', $attr['offset'], $attr['length']);
                } else {
                    $tag = substr_replace($tag, ' media="'.esc_attr($query).'"', 5, 0);
                }
            } else {
                // A media-query list is an OR; simply appending "and" would
                // weaken lists/negations. Let matchMedia evaluate both originals.
                // This inline guard runs at the preload's position (usually HEAD),
                // retaining its head start over DOMContentLoaded stylesheet loading.
                // Keep the relation inactive too: rel=preload without href emits
                // a browser warning. Replace names from right to left so either
                // original attribute order remains valid.
                $guardedAttributes = array('href' => $attributes['href'], 'rel' => $attributes['rel']);
                uasort($guardedAttributes, static function ($a, $b) {
                    return $b['name_offset'] - $a['name_offset'];
                });
                foreach ($guardedAttributes as $name => $attribute) {
                    $tag = substr_replace($tag, 'data-wpacu-preload-'.$name, $attribute['name_offset'], strlen($name));
                }
                $tag = substr_replace($tag, ' data-wpacu-preload-query="'.esc_attr($query).'"', 5, 0);
                $tag .= self::conditionalPreloadGuard();
            }
            $htmlSource = substr_replace($htmlSource, $tag, $link['offset'], strlen($link['tag']));
        }

        return $htmlSource;
    }

    private static function normalizePreloadUrl($href, $baseUrl)
    {
        $href = html_entity_decode(trim($href), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = \WP_Http::make_absolute_url($href, $baseUrl);
        return explode('#', $url, 2)[0];
    }

    private static function getPreloadTagAttributes($tag)
    {
        $pattern = <<<'REGEX'
~\s+([^\s=/>]+)(?:\s*=\s*(?:"([^"]*)"|'([^']*)'|([^\s"'=<>`]+)))?~
REGEX;
        preg_match_all($pattern, $tag, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $attributes = array();
        foreach ($matches as $match) {
            $name = strtolower($match[1][0]);
            if (isset($attributes[$name])) {
                continue;
            }
            $value = isset($match[4]) ? $match[4][0] : (isset($match[3]) ? $match[3][0] : (isset($match[2]) ? $match[2][0] : ''));
            $attributes[$name] = array(
                'value' => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'),
                'raw_value' => $value,
                'offset' => $match[0][1], 'length' => strlen($match[0][0]), 'name_offset' => $match[1][1]
            );
        }
        return $attributes;
    }

    private static function conditionalPreloadGuard()
    {
        return <<<'HTML'
<script data-wpacu-own-inline-script="true">
(function(){
    var script=document.currentScript,link=script&&script.previousElementSibling;
    if(!link||!window.matchMedia)return;
    var rule=window.matchMedia(link.getAttribute('data-wpacu-preload-query'));
    var original=window.matchMedia(link.getAttribute('media')||'all');
    function activate(){
        var href=link.getAttribute('data-wpacu-preload-href');
        if(href&&rule.matches&&original.matches){
            link.setAttribute('href',href);
            link.setAttribute('rel',link.getAttribute('data-wpacu-preload-rel')||'preload');
            link.removeAttribute('data-wpacu-preload-href');
            link.removeAttribute('data-wpacu-preload-rel');
        }
    }
    [rule,original].forEach(function(query){
        if(query.addEventListener)query.addEventListener('change',activate);
        else if(query.addListener)query.addListener(activate);
    });
    activate();
})();
</script>
HTML;
    }

    /**
     * @param $matchedTag
     * @param $assetType
     *
     * @return mixed|string|void
     */
    public static function maybeAlterToMatchMediaTag($matchedTag, $assetType)
    {
        // Check if the tag has any 'data-wpacu-skip' attribute; if it does, do not alter it
        if (Misc::hasExactDataAttr($matchedTag, 'data-wpacu-skip')) {
            return $matchedTag;
        }

        $tagHandle = $mediaQueryValue = '';

        if ($assetType === 'styles') {
            preg_match_all('#data-wpacu-style-handle=(["\'])' . '(.*)' . '(["\'])#Usmi', $matchedTag, $outputMatchesMedia);
            $tagHandle = isset($outputMatchesMedia[2][0]) ? trim($outputMatchesMedia[2][0], '"\'') : '';

            // [START] Check if Handle is Eligible For The Feature
            // The handle has to be a "child" or "independent", but not a "parent"
            $allCssDepsParentToChild = self::getAllParentToChildInRelationToMarkedHandles($assetType);
            // [END] Check if Handle is Eligible For The Feature

            if (isset($allCssDepsParentToChild[$tagHandle])) {
                // Has "children", this is not supported yet, and somehow it was added as a rule (or someone tries to hack it)
                return $matchedTag;
            }

            preg_match_all('#data-wpacu-apply-media-query=(["\'])' . '(.*)' . '(["\'])#Usmi', $matchedTag, $outputMatchesMedia);
            $mediaQueryValue = isset($outputMatchesMedia[2][0]) ? trim($outputMatchesMedia[2][0], '"\'') : '';

            }

        if ($assetType === 'scripts') {
            $scriptType = Misc::getValueFromTag($matchedTag, 'type', 'dom_with_fallback');

            // The conditional loader creates a new SCRIPT element and does not preserve these semantics.
            if ( ! Misc::isClassicScriptType($scriptType) ) {
                return $matchedTag;
            }

            foreach (array('nomodule', 'integrity', 'nonce', 'crossorigin', 'referrerpolicy', 'attributionsrc', 'blocking') as $attributeToPreserve) {
                if (Misc::hasAttributeInHtmlTag($matchedTag, $attributeToPreserve)) {
                    return $matchedTag;
                }
            }

            // [START] Check if Handle is Eligible For The Feature
            // The handle has to be a "child" or "independent", but not a "parent"
            $allJsDepsParentToChild = self::getAllParentToChildInRelationToMarkedHandles($assetType);
            // [END] Check if Handle is Eligible For The Feature

            preg_match_all('#data-wpacu-script-handle=(["\'])' . '(.*)' . '(["\'])#Usmi', $matchedTag, $outputMatchesMedia);
            $tagHandle = isset($outputMatchesMedia[2][0]) ? trim($outputMatchesMedia[2][0], '"\'') : '';

            if (isset($allJsDepsParentToChild[$tagHandle])) {
                // Has "children", this is not supported yet, and somehow it was added as a rule (or someone tries to hack it)
                return $matchedTag;
            }

            preg_match_all('#data-wpacu-apply-media-query=(["\'])' . '(.*)' . '(["\'])#Usmi', $matchedTag, $outputMatchesMedia);
            $mediaQueryValue = isset($outputMatchesMedia[2][0]) ? trim($outputMatchesMedia[2][0], '"\'') : '';
        }

        if ($tagHandle === '' || $mediaQueryValue === '') {
            return $matchedTag;
        }

        return self::applyChangesToMatchMediaTag($tagHandle, $matchedTag, $mediaQueryValue, $assetType);
    }

    /**
     * @param $tagHandle
     * @param $htmlTag
     * @param $mediaQueryValue
     * @param $assetType
     *
     * @return string
     */
    public static function applyChangesToMatchMediaTag($tagHandle, $htmlTag, $mediaQueryValue, $assetType)
    {
        if ( ( ! $tagHandle ) || ( ! $htmlTag ) || ( ! $mediaQueryValue ) ) {
            return $htmlTag;
        }

        // Extra check: make sure the targeted handle doesn't have any "children" (independent or has "parents")
        // as there's no support for such handles at this time

        // Check if there are any media queries set (e.g. mobile, desktop, custom ones) for this tag
        // To only load when the media query matches
        if ($assetType === 'styles') {
            $attrToSet = 'wpacu-' . str_replace(array(' '), '_', sanitize_title( $tagHandle ) . '-href');
            $htmlTag   = str_replace( ' href=', ' ' . $attrToSet . '=', $htmlTag );

            return str_replace('data-wpacu-apply-media-query=', 'data-wpacu-applied-media-query=', $htmlTag);
        }

        if ($assetType === 'scripts') {
            $maybeSrcValue = Misc::getValueFromTag($htmlTag, 'src', 'dom_with_fallback');

            if ($maybeSrcValue) {
                $attrToSet = 'wpacu-' . str_replace(array(' '), '_', sanitize_title($tagHandle) . '-src');
                $htmlTag   = str_replace(' src=', ' ' . $attrToSet . '=', $htmlTag);
            } else {
                // No "src"? It will be a script tag opener (inline) like: <script type="text/javascript" ... >
                $htmlTag = self::wrapInlineScriptContentForLaterCalling($htmlTag);

                }

            return str_replace('data-wpacu-apply-media-query=', 'data-wpacu-applied-media-query=', $htmlTag);
        }

        // Finally, return the tag if there were no changes applied
        return $htmlTag;
    }

    /**
     * @param $htmlTag
     *
     * @return string
     */
    public static function wrapInlineScriptContentForLaterCalling($htmlTag)
    {
        $htmlTag = trim($htmlTag);

        // Make sure it's a <script> tag
        if (stripos($htmlTag, '<script') !== 0) {
            return $htmlTag;
        }

        // Find the end of the opening tag
        $openTagEndPos = strpos($htmlTag, '>');
        if ($openTagEndPos === false) {
            return $htmlTag;
        }

        $openTag = substr($htmlTag, 0, $openTagEndPos + 1); // Includes ">"
        $remaining = substr($htmlTag, $openTagEndPos + 1);

        $len = strlen($remaining);
        $inSingle = false;
        $inDouble = false;
        $escaped = false;

        for ($i = 0; $i < $len - 8; $i++) {
            $char = $remaining[$i];

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if ( ! $inDouble && $char === "'" ) {
                $inSingle = !$inSingle;
                continue;
            }

            if ( ! $inSingle && $char === '"' ) {
                $inDouble = !$inDouble;
                continue;
            }

            // If we found the real closing </script>
            if ( ! $inSingle && ! $inDouble && stripos(substr($remaining, $i, 9), '</script>') === 0 ) {
                $scriptContent = substr($remaining, 0, $i);

                $uniqueId = Misc::getValueFromTag($htmlTag, 'id', 'dom_with_fallback');

                $uniqueVarName = 'wpacuInlineCode_' . preg_replace('/[^a-zA-Z0-9_$]/', '_', $uniqueId);

                $wrappedContent = 'var ' . $uniqueVarName . ' = ' . json_encode(trim($scriptContent)) . ';';

                return $openTag . $wrappedContent . '</script>';
            }
        }

        // If we never found the proper closing tag, return the original
        return $htmlTag;
    }

    /**
     * @param $htmlSource
     * @param $scriptOpenTag
     *
     * @return array|false
     */
    public static function extractFullScriptTagFromOpenTag($htmlSource, $scriptOpenTag)
    {
        $scriptOpenTag = trim($scriptOpenTag);
        $openPos = strpos($htmlSource, $scriptOpenTag);

        if ($openPos === false) {
            return false;
        }

        $innerStart = $openPos + strlen($scriptOpenTag);

        $len = strlen($htmlSource);

        $inSingle = false;
        $inDouble = false;
        $escaped = false;

        for ($i = $innerStart; $i < $len - 8; $i++) {
            $char = $htmlSource[$i];

            if ($escaped) {
                $escaped = false;
                continue;
            }

            if ($char === '\\') {
                $escaped = true;
                continue;
            }

            if (!$inDouble && $char === "'") {
                $inSingle = !$inSingle;
                continue;
            }

            if (!$inSingle && $char === '"') {
                $inDouble = !$inDouble;
                continue;
            }

            if ( ! $inSingle && ! $inDouble && stripos(substr($htmlSource, $i, 9), '</script>') === 0 ) {
                $scriptClosePos = $i;
                $fullTagLength  = $scriptClosePos + 9 - $openPos;
                $fullTag        = substr($htmlSource, $openPos, $fullTagLength);
                $scriptContent  = substr($htmlSource, $innerStart, $scriptClosePos - $innerStart);

                return array(
                    'full_tag'        => $fullTag,
                    'open_tag'        => $scriptOpenTag,
                    'script_content'  => $scriptContent,
                    'start_pos'       => $openPos,
                    'end_pos'         => $scriptClosePos + 9
                );
            }
        }

        return false;
    }

    /**
     * This is the JS script that will scan all LINK and SCRIPT tags that should load based on the media query
     */
    public static function setConditionalLoadingScripts()
    {
        if (defined('WPACU_NO_MEDIA_QUERIES_LOAD_RULES_SET_FOR_ASSETS')) {
            return;
        }

        add_action('wp_footer', static function () {
            if (OptimizeCommon::preventAnyFrontendOptimization() || Main::instance()->preventAssetRules()) {
                return;
            }

            $mediaQueriesLoadOnlyValid = MainPro::getMediaQueriesLoad('only_valid');

            if ( empty($mediaQueriesLoadOnlyValid['styles']) && empty($mediaQueriesLoadOnlyValid['scripts']) ) {
                return;
            }

            $hasCondStyles  = ! empty($mediaQueriesLoadOnlyValid['styles']);
            $hasCondScripts = ! empty($mediaQueriesLoadOnlyValid['scripts']);

            self::printConditionalLoadJsScript($hasCondStyles, $hasCondScripts);
        });
    }

    /**
     * @param $hasCondStyles
     * @param $hasCondScripts
     *
     * @return void
     */
    public static function printConditionalLoadJsScript($hasCondStyles, $hasCondScripts)
    {
        ?>
            <script <?php echo Misc::getScriptTypeAttribute(); ?> data-wpacu-own-inline-script="true">
                window.wpacuPlugin = window.wpacuPlugin || {};
                var wpacuMediaQueryAttr = 'data-wpacu-applied-media-query';
            <?php
            if ( $hasCondStyles ) {
                if ( (defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ) {
                ?>
                    wpacuPlugin.initConditionalStyles = function () {
                        var stylePlaceholders = document.querySelectorAll('link['+ wpacuMediaQueryAttr +']');

                        stylePlaceholders.forEach(function (el) {
                            var media = el.getAttribute(wpacuMediaQueryAttr);
                            if ( ! media ) return;

                            // Look for custom wpacu-*-href attribute holding the real href
                            var attrName = Array.from(el.attributes).find(function (attr) {
                                return /^wpacu-.*-href$/.test(attr.name);
                            });

                            if ( ! attrName) return;

                            var href = attrName.value;
                            if ( ! href ) return;

                            var alreadyLoaded = false;

                            function loadStyleIfMatch(e) {
                                if ((e && e.matches) || (typeof e === 'boolean' && e)) {
                                    if ( ! alreadyLoaded ) {
                                        alreadyLoaded = true;

                                        var link = document.createElement('link');

                                        link.rel   = 'stylesheet';
                                        link.href  = href;
                                        link.media = 'all'; // Let it apply immediately

                                        document.head.appendChild(link);
                                    }
                                }
                            }

                            try {
                                var mq = window.matchMedia(media);
                                loadStyleIfMatch(mq);

                                if (typeof mq.addEventListener === 'function') {
                                    mq.addEventListener('change', loadStyleIfMatch);
                                } else if (typeof mq.addListener === 'function') {
                                    mq.addListener(loadStyleIfMatch);
                                }
                            } catch (e) {
                                loadStyleIfMatch(true);
                            }
                        });
                    };

                    // Auto-run when DOM is ready
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', wpacuPlugin.initConditionalStyles);
                    } else {
                        wpacuPlugin.initConditionalStyles();
                    }
                <?php
                } else {
                ?>
                    wpacuPlugin.initConditionalStyles=function(){var stylePlaceholders=document.querySelectorAll('link['+wpacuMediaQueryAttr+']');stylePlaceholders.forEach(function(el){var media=el.getAttribute(wpacuMediaQueryAttr);if(!media)return;var attrName=Array.from(el.attributes).find(function(attr){return/^wpacu-.*-href$/.test(attr.name)});if(!attrName)return;var href=attrName.value;if(!href)return;var alreadyLoaded=!1;function loadStyleIfMatch(e){if((e&&e.matches)||(typeof e==='boolean'&&e)){if(!alreadyLoaded){alreadyLoaded=!0;var link=document.createElement('link');link.rel='stylesheet';link.href=href;link.media='all';document.head.appendChild(link)}}}
                        try{var mq=window.matchMedia(media);loadStyleIfMatch(mq);if(typeof mq.addEventListener==='function'){mq.addEventListener('change',loadStyleIfMatch)}else if(typeof mq.addListener==='function'){mq.addListener(loadStyleIfMatch)}}catch(e){loadStyleIfMatch(!0)}})};if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',wpacuPlugin.initConditionalStyles)}else{wpacuPlugin.initConditionalStyles()}
                <?php
                }
            }

            if ( $hasCondScripts ) {
                if ( (defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ) {
                ?>
                    /**
                     * Executes JS code with retries until no error
                     */
                    wpacuPlugin.tryUntilNoError = function (codeString, options) {
                        options = options || {};

                        var waited   = 0;
                        var interval = options.checkInterval || 50;
                        var timeout  = options.timeout || 5000;

                        function tryRun() {
                            try {
                                new Function(codeString)();
                            } catch (e) {
                                waited += interval;

                                if (waited < timeout) {
                                    setTimeout(tryRun, interval);
                                } else {
                                    console.warn('[Asset CleanUp] Script failed after ' + timeout + 'ms.', e);
                                }
                            }
                        }

                        if (document.readyState === 'loading') {
                            document.addEventListener('DOMContentLoaded', tryRun);
                        } else {
                            tryRun();
                        }
                    };

                    /**
                     * Loads deferred scripts and runs their inline "after" if the media query matches
                     */
                    wpacuPlugin.initConditionalScripts = function () {
                        // Hardcoded external scripts do not necessarily have an ID.
                        var scriptPlaceholders = document.querySelectorAll('script['+ wpacuMediaQueryAttr +']');

                        for (var i = 0; i < scriptPlaceholders.length; i++) {
                            (function () {
                                var scriptTag = scriptPlaceholders[i];
                                var media = scriptTag.getAttribute(wpacuMediaQueryAttr);
                                if ( ! media ) return;

                                var attrs   = scriptTag.attributes;
                                var srcAttr = null;

                                for (var j = 0; j < attrs.length; j++) {
                                    var attrName = attrs[j].name;
                                    if (attrName.indexOf('-src') !== -1 && attrName.indexOf('wpacu-') === 0) {
                                        srcAttr = attrName;
                                        break;
                                    }
                                }

                                if (srcAttr) {
                                    var realSrc = scriptTag.getAttribute(srcAttr);
                                    if ( ! realSrc ) return;

                                    var alreadyLoaded = false;

                                    function loadScriptIfMatch(e) {
                                        if ((e && e.matches) || (typeof e === 'boolean' && e)) {
                                            if ( ! alreadyLoaded ) {
                                                alreadyLoaded = true;

                                                var newScript   = document.createElement('script');
                                                // Dynamically inserted scripts are async by default.
                                                // Preserve ordered execution unless async was explicit.
                                                newScript.async = scriptTag.hasAttribute('async');
                                                newScript.src   = realSrc;
                                                newScript.defer = false;

                                                var afterScript = scriptTag.id ? document.getElementById(scriptTag.id + '-after') : null;
                                                if (afterScript) {
                                                    var inlineJs = afterScript.textContent || afterScript.innerText || '';
                                                    afterScript.parentNode.removeChild(afterScript);

                                                    // Attempt to extract the variable name if declared like "var uniqueVar = '...';"
                                                    var varNameMatch = inlineJs.match(/var\s+(wpacuInlineCode_[a-zA-Z0-9_$]+)\s*=\s*(["'`])/);
                                                    //console.log(varNameMatch);

                                                    newScript.onload = (function (code) {
                                                        return function () {
                                                            if (typeof wpacuPlugin !== 'undefined' && typeof wpacuPlugin.tryUntilNoError === 'function') {

                                                                if (varNameMatch && typeof window[varNameMatch[1]] !== 'undefined') {
                                                                    wpacuPlugin.tryUntilNoError(window[varNameMatch[1]]);
                                                                } else {
                                                                    wpacuPlugin.tryUntilNoError(code);
                                                                }
                                                            } else {
                                                                try { new Function(code)(); } catch (e) {}
                                                            }
                                                        };
                                                    })(inlineJs);
                                                }

                                                scriptTag.parentNode.replaceChild(newScript, scriptTag);
                                            }
                                        }
                                    }

                                    try {
                                        var mq = window.matchMedia(media);
                                        loadScriptIfMatch(mq);

                                        if (typeof mq.addEventListener === 'function') {
                                            mq.addEventListener('change', loadScriptIfMatch);
                                        } else if (typeof mq.addListener === 'function') {
                                            mq.addListener(loadScriptIfMatch);
                                        }
                                    } catch (e) {
                                        loadScriptIfMatch(true);
                                    }
                                }
                            })();
                        }
                    };

                    // Run once DOM is ready
                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', wpacuPlugin.initConditionalScripts);
                    } else {
                        wpacuPlugin.initConditionalScripts();
                    }
                <?php
                } else {
                ?>
                    wpacuPlugin.tryUntilNoError=function(codeString,options){options=options||{};var waited=0;var interval=options.checkInterval||50;var timeout=options.timeout||5000;function tryRun(){try{new Function(codeString)()}catch(e){waited+=interval;if(waited<timeout){setTimeout(tryRun,interval)}else{console.warn('[Asset CleanUp] Script failed after '+timeout+'ms.',e)}}}
                        if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',tryRun)}else{tryRun()}};wpacuPlugin.initConditionalScripts=function(){var scriptPlaceholders=document.querySelectorAll('script['+wpacuMediaQueryAttr+']');for(var i=0;i<scriptPlaceholders.length;i++){(function(){var scriptTag=scriptPlaceholders[i];var media=scriptTag.getAttribute(wpacuMediaQueryAttr);if(!media)return;var attrs=scriptTag.attributes;var srcAttr=null;for(var j=0;j<attrs.length;j++){var attrName=attrs[j].name;if(attrName.indexOf('-src')!==-1&&attrName.indexOf('wpacu-')===0){srcAttr=attrName;break}}
                        if(srcAttr){var realSrc=scriptTag.getAttribute(srcAttr);if(!realSrc)return;var alreadyLoaded=!1;function loadScriptIfMatch(e){if((e&&e.matches)||(typeof e==='boolean'&&e)){if(!alreadyLoaded){alreadyLoaded=!0;var newScript=document.createElement('script');newScript.async=scriptTag.hasAttribute("async");newScript.src=realSrc;newScript.defer=!1;var afterScript=scriptTag.id?document.getElementById(scriptTag.id+'-after'):null;if(afterScript){var inlineJs=afterScript.textContent||afterScript.innerText||'';afterScript.parentNode.removeChild(afterScript);var varNameMatch=inlineJs.match(/var\s+(wpacuInlineCode_[a-zA-Z0-9_$]+)\s*=\s*(["'`])/);newScript.onload=(function(code){return function(){if(typeof wpacuPlugin!=='undefined'&&typeof wpacuPlugin.tryUntilNoError==='function'){if(varNameMatch&&typeof window[varNameMatch[1]]!=='undefined'){wpacuPlugin.tryUntilNoError(window[varNameMatch[1]])}else{wpacuPlugin.tryUntilNoError(code)}}else{try{new Function(code)()}catch(e){}}}})(inlineJs)}
                            scriptTag.parentNode.replaceChild(newScript,scriptTag)}}}
                            try{var mq=window.matchMedia(media);loadScriptIfMatch(mq);if(typeof mq.addEventListener==='function'){mq.addEventListener('change',loadScriptIfMatch)}else if(typeof mq.addListener==='function'){mq.addListener(loadScriptIfMatch)}}catch(e){loadScriptIfMatch(!0)}}})()}};if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',wpacuPlugin.initConditionalScripts)}else{wpacuPlugin.initConditionalScripts()}
                <?php
                }
            }
            ?>
            </script>
        <?php
    }

	/**
	 * If any current handle marked for media query load has any "children", do not alter it
	 *
	 * @param $assetType
	 *
	 * @return array
	 */
	public static function getAllParentToChildInRelationToMarkedHandles($assetType)
	{
        if ($allCssDepsParentToChild = ObjectCache::wpacu_cache_get( 'wpacu_get_deps_parent_to_child_'.$assetType)) {
            return $allCssDepsParentToChild;
        }

		if ($assetType === 'styles') {
			$allCssDepsParentToChild = array();
			$allCssMediaQueriesLoadMarkedHandlesList = ObjectCache::wpacu_cache_get('wpacu_css_media_queries_load_current_page') ?: array();

			global $wp_styles;

			if ( ! empty($wp_styles->registered) ) {
				foreach ( $wp_styles->registered as $assetHandle => $assetObj ) {
					if ( ! empty( $assetObj->deps ) ) {
						foreach ( $assetObj->deps as $dep ) {
							if (isset($wp_styles->done) && in_array($assetHandle, $allCssMediaQueriesLoadMarkedHandlesList) && in_array($assetHandle, $wp_styles->done)) {
								$allCssDepsParentToChild[$dep][] = $assetHandle;
							}
						}
					}
				}
			}

            ObjectCache::wpacu_cache_set( 'wpacu_get_deps_parent_to_child_'.$assetType, $allCssDepsParentToChild );
			return $allCssDepsParentToChild;
		}

		if ($assetType === 'scripts') {
			$allJsDepsParentToChild = array();
			$allJsMediaQueriesLoadMarkedHandlesList = ObjectCache::wpacu_cache_get( 'wpacu_js_media_queries_load_current_page' ) ?: array();

			global $wp_scripts;

			if ( ! empty( $wp_scripts->registered ) ) {
				foreach ( $wp_scripts->registered as $assetHandle => $assetObj ) {
					if ( ! empty( $assetObj->deps ) ) {
						foreach ( $assetObj->deps as $dep ) {
							if ( isset( $wp_scripts->done ) && is_array($wp_scripts->done) && is_array($allJsMediaQueriesLoadMarkedHandlesList) &&
							     in_array($assetHandle, $allJsMediaQueriesLoadMarkedHandlesList) &&
							     in_array($assetHandle, $wp_scripts->done) ) {
								$allJsDepsParentToChild[ $dep ][] = $assetHandle;
							}
						}
					}
				}
			}

            ObjectCache::wpacu_cache_set( 'wpacu_get_deps_parent_to_child_'.$assetType, $allJsDepsParentToChild );
			return $allJsDepsParentToChild;
		}

		return array(); // should get here, unless the $assetType is not valid
	}
}
