<?php
/** @noinspection MultipleReturnStatementsInspection */

namespace WpAssetCleanUpPro\OptimiseAssets;

use WpAssetCleanUp\HardcodedAssets;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\OptimiseAssets\OptimizeCommon;
use WpAssetCleanUp\ObjectCache;
use WpAssetCleanUpPro\HardcodedAssetsPro;
use WpAssetCleanUpPro\MainPro;
use WpAssetCleanUpPro\PositionsPro;

/**
 * Class OptimizeCommonPro
 * @package WpAssetCleanUpPro\OptimiseAssets
 */
class OptimizeCommonPro
{
    /**
     * @var OptimizeCommonPro|null
     */
    private static $instance;

    /**
     * @return OptimizeCommonPro
     */
    public static function instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * @param bool $triggerDifferentHtmlAlterationForFrontendView
     *
     * @return bool
     */
    public static function filterTriggerDifferentHtmlAlterationForFrontendView($triggerDifferentHtmlAlterationForFrontendView)
    {
        return MainPro::triggerDifferentHtmlAlterationForFrontendView();
    }

    /**
     * @return void
     */
    public static function maybeInitDifferentHtmlAlterationForFrontendView()
    {
        if ( ! MainPro::triggerDifferentHtmlAlterationForFrontendView() ) {
            return;
        }

        add_filter(
            'wordpress_prepare_output',
            array(OptimizeCommon::class, 'alterHtmlSource')
        );

        self::initDifferentAlterationForGuestView();
    }

    /**
     * @return void
     */
    public static function initDifferentAlterationForGuestView()
    {
        }

    /**
     * @param string $htmlSource
     *
     * @return string
     */
    public static function filterAlterHtmlSourceForHardcodedAssets($htmlSource)
    {
        /* [wpacu_timing] */ Misc::scriptExecTimer( 'fetch_strip_hardcoded_assets' ); /* [/wpacu_timing] */
            /* [wpacu_timing] */ $wpacuTimingName = 'fetch_rules_hardcoded_assets'; Misc::scriptExecTimer($wpacuTimingName); /* [/wpacu_timing] */

            // Get the list of hardcoded assets from the generated HTML source
            // If there's at least one with a rule; otherwise, save resources
            $anyHardCodedRules = MainPro::getHardcodedRules();

            /* [wpacu_timing] */ Misc::scriptExecTimer($wpacuTimingName, 'end'); /* [/wpacu_timing] */

            // Any targeted non-enqueued assets to be unloaded?

            /* [wpacu_timing] */ $wpacuTimingName = 'strip_marked_hardcoded_assets'; Misc::scriptExecTimer( $wpacuTimingName ); /* [/wpacu_timing] */
            if ( ! empty($anyHardCodedRules['_has_hardcoded_rule']) && ! empty($anyHardCodedRules['unload']) ) {
                // There are unload rules set; the output of any tag marked for unloading is already stored in the database, so there's no point in fetching all the assets from the current page
                $htmlSource = HardcodedAssetsPro::maybeUnloadHardcodedAssets($htmlSource, $anyHardCodedRules);
            }
            /* [wpacu_timing] */ Misc::scriptExecTimer( $wpacuTimingName, 'end' ); /* [/wpacu_timing] */

            /* [wpacu_timing] */ Misc::scriptExecTimer( 'move_alter_hardcoded_assets' ); /* [/wpacu_timing] */
                // Only fetch the current hardcoded assets if there are any changes to be applied to them, such as moving them to a new location (HEAD/BODY) or altering the tag (e.g. applying "defer")
                if ( ! ( empty($anyHardCodedRules['script_attrs']) &&

                         empty($anyHardCodedRules['media_queries_load']['styles']) &&
                         empty($anyHardCodedRules['media_queries_load']['scripts']) &&

                         empty($anyHardCodedRules['preloads']['styles']) &&
                         empty($anyHardCodedRules['preloads']['scripts']) &&

                         empty($anyHardCodedRules['positions']['styles']) &&
                         empty($anyHardCodedRules['positions']['scripts']) ) ) {
                    /* [wpacu_timing] */ $wpacuTimingName = 'fetch_all_hardcoded_assets'; Misc::scriptExecTimer($wpacuTimingName); /* [/wpacu_timing] */
                    $anyHardCodedAssetsLoadedOnThisPage = HardcodedAssets::getAll($htmlSource, false, 'alter', array(), $anyHardCodedRules);

                    /* [wpacu_timing] */ Misc::scriptExecTimer($wpacuTimingName, 'end'); /* [/wpacu_timing] */

                    if ( ! empty($anyHardCodedAssetsLoadedOnThisPage) ) {
                        $anyHardcodedAssetsAlreadyUnloaded = array();

                        if ( ! empty($anyHardCodedRules['unload']) ) {
                            $anyHardcodedAssetsAlreadyUnloaded = ObjectCache::wpacu_cache_get('wpacu_hardcoded_unloaded_handles') ?: array();
                        }

                        $htmlSource = HardcodedAssetsPro::maybeMoveAlterHardcodedAssets($htmlSource, $anyHardCodedAssetsLoadedOnThisPage, $anyHardcodedAssetsAlreadyUnloaded, $anyHardCodedRules);
                    }
                }

                /* [wpacu_timing] */ $wpacuTimingName = 'clear_positions_pro_html_signatures_hardcoded_assets'; Misc::scriptExecTimer($wpacuTimingName); /* [/wpacu_timing] */
                if ( ! wpacuIsDefinedConstant('WPACU_NO_POSITIONS_CHANGED_FOR_ASSETS') ) {
                    $htmlSource = PositionsPro::clearHardcodedSignatures($htmlSource);
                }
                /* [wpacu_timing] */ Misc::scriptExecTimer($wpacuTimingName, 'end'); /* [/wpacu_timing] */
            /* [wpacu_timing] */ Misc::scriptExecTimer( 'move_alter_hardcoded_assets', 'end' ); /* [/wpacu_timing] */

            /* [wpacu_timing] */ Misc::scriptExecTimer( 'fetch_strip_hardcoded_assets', 'end' ); /* [/wpacu_timing] */

        return $htmlSource;
    }

    }
