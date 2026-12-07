<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\AdminBar;
use WpAssetCleanUp\MainFront;
use WpAssetCleanUp\Misc;

/**
 * Class AdminBarPro
 * @package WpAssetCleanUpPro
 */
class AdminBarPro
{
    /**
     * @var string
     */
    public static $pluginUnloadGlobalKeyInfo = 'wpacu_filtered_plugins_reasons';

    /**
     * @param bool $anyUnloadedItems
     *
     * @return bool
     */
    public static function filterAnyUnloadedItems($anyUnloadedItems)
    {
        $wpacuFilteredPlugins = self::getFilteredPlugins();

        if ( ! empty($wpacuFilteredPlugins) ) {
            $anyUnloadedItems = true; // there are rules applied
        }

        return $anyUnloadedItems;
    }

    /**
     * @return void
     */
    public static function addExtraInlineCss()
    {
        ?>
        <style <?php echo Misc::getStyleTypeAttribute(); ?> data-wpacu-own-inline-style="true">
        /* ===========================================================
           WPACU Pro — Admin bar: plugin unload rules notice
           =========================================================== */

        #wp-admin-bar-assetcleanup-plugin-unload-rules-notice-default .ab-item {
            min-width: 250px !important;
        }

        #wpadminbar #wp-admin-bar-assetcleanup-plugin-unload-rules-notice > .ab-sub-wrapper {
            max-height: calc(100vh - 80px);
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }

        #wpadminbar #wp-admin-bar-assetcleanup-plugin-unload-rules-notice-default {
            overflow: visible !important;
        }

        #wpadminbar #wp-admin-bar-assetcleanup-plugin-unload-rules-notice-default > li {
            position: relative;
        }

        #wp-admin-bar-assetcleanup-plugin-unload-rules-notice .ab-item > .dashicons-admin-plugins {
            width: 20px;
            height: 20px;
            font-size: 20px;
            line-height: normal;
            vertical-align: middle;
            margin-top: -2px;
        }
        </style>
        <?php
    }

    /**
     * @param string $topTitle
     *
     * @return string
     */
    public static function filterTestModeTopTitle($topTitle)
    {
        if ( ! \wpacuIsDefinedConstant('WPACU_ALLOW_DASH_PLUGIN_FILTER') ) {
            // point out the fact that "Test Mode" is only relevant in this situation within the front-end view
            // as plugin filtering (unloading) is not enabled within the Dashboard view
            $topTitle .= ' (front-end view)';
        }

        return $topTitle;
    }

    /**
     * @param array $manageAssetsData
     *
     * @return array
     */
    public static function filterFrontendManageAssetsData($manageAssetsData)
    {
        if ( ! MainFront::isAnyTaxPage() ) {
            return $manageAssetsData;
        }

        global $wp_query;

        $taxData = $wp_query->get_queried_object();

        $manageAssetsData['title'] = sprintf(esc_html__('Manage Current `%s` Page Assets', 'wp-asset-clean-up'), sanitize_text_field($taxData->name));

        if ( empty($manageAssetsData['href']) ) {
            $manageAssetsData['href'] = esc_url(admin_url('term.php?taxonomy=' . $taxData->taxonomy . '&tag_ID=' . $taxData->term_id . '#edittag'));
        }

        return $manageAssetsData;
    }

    /**
     * @param $wp_admin_bar
     *
     * @return void
     */
    public static function addSupportTicketMenu($wp_admin_bar)
    {
        $wp_admin_bar->add_menu(array(
            'parent' => 'assetcleanup-parent',
            'id'     => 'assetcleanup-support-ticket',
            'title'  => esc_html__('Support Ticket', 'wp-asset-clean-up-pro'),
            'href'   => 'https://www.gabelivan.com/contact/',
            'meta'   => array('target' => '_blank')
        ));
    }

    /**
     * @param $wp_admin_bar
     *
     * @return void
     */
    public static function addMenuForAnyUnloadedPluginsFromGlobal($wp_admin_bar)
    {
        $wpacuFilteredPlugins = self::getFilteredPlugins();

        if ( ! empty($wpacuFilteredPlugins) ) {
            self::addMenuForAnyUnloadedPlugins($wpacuFilteredPlugins, $wp_admin_bar);
        }
    }

    /**
     * @return array
     */
    private static function getFilteredPlugins()
    {
        return ! empty($GLOBALS['wpacu_filtered_plugins']) ? $GLOBALS['wpacu_filtered_plugins'] : array();
    }

	/**
	 * @param $wpacuFilteredPlugins
     * @param null|object $wp_admin_bar
	 *
	 * @return void
	 */
	public static function addMenuForAnyUnloadedPlugins($wpacuFilteredPlugins, $wp_admin_bar = null)
	{
		if ( empty($wpacuFilteredPlugins) || !\WpAssetCleanUp\Admin\PluginsManagerAdmin::currentUserCanViewManager() ) {
			return;
		}

        if ( ! $wp_admin_bar ) {
		    global $wp_admin_bar;
        }

		$allPlugins = function_exists('get_plugins') ? \get_plugins() : Misc::getActivePlugins();

		$pluginsIcons = MiscAdmin::getAllActivePluginsIcons();

		if (is_admin()) { // Dashboard view
			$titleUnloadText = sprintf( _n( '%d unloaded plugin on this admin page',
				'%d unload plugin rules took effect on this admin page', count( $wpacuFilteredPlugins ), 'wp-asset-clean-up-pro' ),
				count( $wpacuFilteredPlugins ) );
		} else { // Frontend view
			$titleUnloadText = sprintf( _n( '%d unloaded plugin on this frontend page',
				'%d unload plugin rules took effect on this frontend page', count( $wpacuFilteredPlugins ), 'wp-asset-clean-up-pro' ),
				count( $wpacuFilteredPlugins ) );
		}

		$wp_admin_bar->add_menu( array(
			'parent' => 'assetcleanup-parent',
			'id'     => 'assetcleanup-plugin-unload-rules-notice',
			'title'  => '<span style="margin: -10px 0 0;" class="wpacu-alert-sign-top-admin-bar dashicons dashicons-filter"></span> &nbsp; '.$titleUnloadText,
			'href'   => '#'
		) );

		$wpacuFilteredPluginsToPrint = array();

		foreach ($wpacuFilteredPlugins as $pluginPath) {
			if ( isset( $allPlugins[ $pluginPath ]['Name'] ) && $allPlugins[ $pluginPath ]['Name'] ) {
				$pluginTitle = $allPlugins[ $pluginPath ]['Name'];
			} else {
				$pluginTitle = $pluginPath;
			}

			$wpacuFilteredPluginsToPrint[] = array('title' => $pluginTitle, 'path' => $pluginPath);
		}

		uasort($wpacuFilteredPluginsToPrint, function($a, $b) {
			return strcmp($a['title'], $b['title']);
		});

		foreach ($wpacuFilteredPluginsToPrint as $pluginData) {
			$pluginTitle = $pluginData['title'];
			$pluginPath = $pluginData['path'];

			list($pluginDir) = explode('/', $pluginPath);

			if (isset($pluginsIcons[$pluginDir])) {
				$pluginIcon = '<img style="width: 20px; height: 20px; vertical-align: middle; display: inline-block;" width="20" height="20" alt="" src="'.$pluginsIcons[$pluginDir].'" />';
			} else {
				$pluginIcon = '<span class="dashicons dashicons-admin-plugins"></span>';
			}

			if (is_admin()) {
				$wpacuHref = esc_url(admin_url('admin.php?page=wpassetcleanup_plugins_manager&wpacu_sub_page=manage_plugins_dash#wpacu-dash-manage-'.$pluginPath));
			} else {
				$wpacuHref = esc_url(admin_url('admin.php?page=wpassetcleanup_plugins_manager&wpacu_sub_page=manage_plugins_front#wpacu-front-manage-'.$pluginPath));
			}

            $classToAdd = ' wpacu-admin-bar-rule-item wpacu-admin-bar-plugin-item '; // initial

            $pluginUnloadsWithMultipleLineValues = self::getPluginUnloadsWithMultipleLineValues();

            if (in_array($pluginPath, $pluginUnloadsWithMultipleLineValues)) {
                $classToAdd .= ' wpacu-rule-has-multiple-line-values wpacu-plugin-has-multiple-line-values ';
            }

            $wp_admin_bar->add_menu(array(
				'parent' => 'assetcleanup-plugin-unload-rules-notice',
				'id'     => 'assetcleanup-plugin-unload-rules-list-'.$pluginPath,
				'title'  => $pluginIcon . ' &nbsp;' . $pluginTitle . self::generateTooltipWithPluginUnloadInfo($pluginPath),
				'href'   => $wpacuHref,
                'meta'   => array(
                    'class' => $classToAdd
                )
			));

		}

		}

    /**
     * @return array
     */
    public static function getPluginUnloadsWithMultipleLineValues()
    {
        if ( empty($GLOBALS[self::$pluginUnloadGlobalKeyInfo]) ) {
            return array();
        }

        $pluginUnloadsWithMultipleLineValues = array();

        foreach ($GLOBALS[self::$pluginUnloadGlobalKeyInfo] as $pluginPath => $ruleInfo) {
            if ( isset($ruleInfo['matched_value']) && $ruleInfo['matched_value'] ) {
                $matchedValue = trim((string)$ruleInfo['matched_value']);

                if (strpos($matchedValue, "\n") === false && strpos($matchedValue, "\r") === false) {
                    continue;
                }

                $pluginUnloadsWithMultipleLineValues[] = $pluginPath;
            }
        }

        return $pluginUnloadsWithMultipleLineValues;
    }

    /**
     * @param $pluginPath
     *
     * @return string
     */
    public static function generateTooltipWithPluginUnloadInfo($pluginPath)
    {
        $globalsKey = self::$pluginUnloadGlobalKeyInfo;

        // Now, add the information of the rule set for the unload to make effect
        $ruleContentArray = array();
        $ruleContent      = '';

        $ruleInfo = isset($GLOBALS[$globalsKey][$pluginPath]) ? $GLOBALS[$globalsKey][$pluginPath] : array();

        if ( isset($ruleInfo['rule_label']) && $ruleInfo['rule_label'] ) {
            $ruleContentArray[] = '<li data-wpacu-plugin-rule-label="true">' .
                                      '<strong>Rule:</strong> ' . esc_html($ruleInfo['rule_label']) .
                                  '</li>';
        }

        if ( isset($ruleInfo['matched_value']) && $ruleInfo['matched_value'] ) {
            $matchedPattern = ''; // default

            // e.g. multiple RegEx(es) per line; Highlight the matched one for the current page (request URI)
            if (isset($ruleInfo['matched_pattern']) && $ruleInfo['matched_pattern']) {
                $matchedPattern = $ruleInfo['matched_pattern'];
            }

            if (isset($ruleInfo['rule_key']) && $ruleInfo['rule_key'] === 'unload_via_post') {
                $postId   = absint($ruleInfo['matched_value']);
                $postData = $postId > 0 ? get_post($postId) : null;

                if (isset($postData->post_title, $postData->post_type)) {
                    $postTitle = $postData->post_title !== ''
                        ? $postData->post_title
                        : __('(no title)', 'wp-asset-clean-up');

                    $matchedValue = '<strong>Title:</strong> ' . esc_html($postTitle)
                        . ' / <strong>Post Type:</strong> ' . esc_html($postData->post_type)
                        . ' / <strong>ID:</strong> ' . esc_html($postId);
                } else {
                    $matchedValue = '<strong>ID:</strong> ' . esc_html($postId)
                        . ' <em>' . esc_html__('(post no longer exists)', 'wp-asset-clean-up') . '</em>';
                }
            } elseif (isset($ruleInfo['rule_key']) && $ruleInfo['rule_key'] === 'unload_via_author_archive') {
                $userId   = absint($ruleInfo['matched_value']);
                $userData = $userId > 0 ? get_userdata($userId) : false;

                if ($userData) {
                    $displayName = trim((string)$userData->display_name);

                    if ($displayName === '') {
                        $displayName = (string)$userData->user_login;
                    }

                    $matchedValue = esc_html($displayName . ' — ID: ' . $userId);
                } else {
                    $matchedValue = esc_html(sprintf(
                        __('Unknown or deleted author — ID: %d', 'wp-asset-clean-up-pro'),
                        $userId
                    ));
                }
            } elseif (isset($ruleInfo['rule_key'])
                && $ruleInfo['rule_key'] === 'unload_via_archive'
                && strpos((string)$ruleInfo['matched_value'], 'custom_post_type_archive_') === 0) {
                $archiveRuleValuePrefix = 'custom_post_type_archive_';
                $postType = sanitize_key(substr(
                    (string)$ruleInfo['matched_value'],
                    strlen($archiveRuleValuePrefix)
                ));
                $postTypeObject = $postType !== '' ? get_post_type_object($postType) : null;
                $postTypeLabel = ($postTypeObject && ! empty($postTypeObject->labels->name))
                    ? $postTypeObject->labels->name
                    : $postType;

                $matchedValue = esc_html($postTypeLabel . ' (' . $postType . ')');
            } else {
                $matchedValue = AdminBar::formatMatchedValueForTooltip($ruleInfo['matched_value'], $matchedPattern);
            }

            foreach (array('category_all', 'post_tag_all') as $maybeMatchedValue) {
                if ($matchedValue === $maybeMatchedValue) {
                    $keyStr = '_all';
                    $part1  = str_replace($keyStr, '', $maybeMatchedValue);

                    $matchedValue = '<strong style="text-decoration: none;">'.$part1.'</strong>'.'<span style="font-weight: 200;">'.$keyStr.'</span>';
                }
            }

            $ruleContentArray[] = '<li data-wpacu-plugin-rule-matched-value="true">'.
                                      '<strong>Matched Value:</strong> ' .  $matchedValue .
                                  '</li>';
        }

        if ( ! empty($ruleContentArray) ) {
            $ruleContent = implode("\n", $ruleContentArray);
        }

        if ($ruleContent === '') {
            return '';
        }

        // Return the rule information
        return <<<HTML
&nbsp;&nbsp;
<span class="wpacu-admin-bar-arrow-to-tooltip" aria-hidden="true"></span>
<span class="wpacu-rule-tooltip wpacu-plugin-tooltip">
    <ul>
        {$ruleContent}
    </ul>
</span>
HTML;
    }
}
