<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\AdminBarSavings;
use WpAssetCleanUp\FrontendManagerFrame;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\OwnAssets;

/**
 * Measurements of real front-end manager visits, shared by both workspaces.
 */
class FrontendPageComparison
{
    /**
     * @var float|null
     */
    private static $startCpu;

    /**
     * @return void
     */
    public static function registerHooks()
    {
        add_action('wp', array(__CLASS__, 'start'));

        add_filter('wpacu_internal_frontend_frame_extra', array(__CLASS__, 'panel'), 10, 2);
        add_filter('wpacu_internal_frontend_success_url', array(__CLASS__, 'saveReceipt'));
    }

    /**
     * @return void
     */
    public static function start()
    {
        if (is_user_logged_in() && FrontendManagerFrame::isEnabled()) {
            self::$startCpu = self::cpu();
        }
    }

    /**
     * @return float|null Process CPU time in milliseconds.
     */
    private static function cpu()
    {
        $usage = function_exists('getrusage') ? getrusage() : null;

        if ( ! isset($usage['ru_utime.tv_sec'], $usage['ru_utime.tv_usec'], $usage['ru_stime.tv_sec'], $usage['ru_stime.tv_usec']) ) {
            return null;
        }

        return ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']) * 1000
            + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
    }

    /**
     * Pair the next page load only with a save that reached its success redirect.
     * The receipt has no authority to read or change a rule.
     *
     * @param string $location
     *
     * @return string
     */
    public static function saveReceipt($location)
    {
        $location = Misc::removeManagerQueryArgs($location, array('wpacu_compare_save'));

        if (empty($_POST['wpacu_compare_save']) || ! is_string($_POST['wpacu_compare_save'])
            || ! preg_match('/^[a-f0-9]{32}$/D', $_POST['wpacu_compare_save'])) {
            return $location;
        }

        $parts = explode('#', $location, 2);

        return $parts[0] . (strpos($parts[0], '?') === false ? '?' : '&') . 'wpacu_compare_save=' . $_POST['wpacu_compare_save']
            . (isset($parts[1]) ? '#' . $parts[1] : '');
    }

    /**
     * @param array $extra
     * @param string $workspace
     *
     * @return array
     */
    public static function panel($extra, $workspace)
    {
        $cpu = self::cpu();
        $now = microtime(true);
        $uri = wpacuPluginManagerRequestUri(wp_unslash($_SERVER['REQUEST_URI']));
        $scope = wp_hash(get_current_blog_id() . '|' . wp_get_session_token() . '|' . $uri);

        $server = array(
            'time'    => round($now * 1000),
            'php'     => isset($_SERVER['REQUEST_TIME_FLOAT']) ? round(1000 * ($now - $_SERVER['REQUEST_TIME_FLOAT']), 1) : null,
            'cpu'     => $cpu !== null && self::$startCpu !== null ? round(max(0, $cpu - self::$startCpu), 1) : null,
            'memory'  => round(memory_get_peak_usage(true) / 1048576, 1),
            'queries' => get_num_queries(),
            'plugins' => isset($GLOBALS['wpacu_filtered_plugins']) ? count(array_unique((array)$GLOBALS['wpacu_filtered_plugins'])) : 0
        );

        $unloads = Main::instance()->allUnloadedAssets;
        $applied = AdminBarSavings::partitionUnloads(array(
            'styles'  => isset($unloads['styles']) ? (array)$unloads['styles'] : array(),
            'scripts' => isset($unloads['scripts']) ? (array)$unloads['scripts'] : array()
        ));

        $extra['tab_unload_counts'] = array(
            'assets'  => count($applied['active']['styles']) + count($applied['active']['scripts']),
            'plugins' => $server['plugins']
        );

        $tabs = FrontendPluginsManager::availableTabs(array());

        $suggestPlugins = $workspace === 'assets' && isset($tabs['plugins']) && ! $server['plugins'] && wpacuPluginsManagerIsEnabled()
            && ($applied['active']['styles'] || $applied['active']['scripts']);

        $labels = array(
            'css'        => __('CSS files', 'wp-asset-clean-up-pro'),
            'js'         => __('JavaScript files', 'wp-asset-clean-up-pro'),
            'assetBytes' => __('CSS & JS size', 'wp-asset-clean-up-pro'),
            'pageBytes'  => __('Measured page size', 'wp-asset-clean-up-pro'),
            'plugins'    => __('Plugins unloaded', 'wp-asset-clean-up-pro'),
            'php'        => __('PHP elapsed time', 'wp-asset-clean-up-pro'),
            'cpu'        => __('PHP CPU during rendering', 'wp-asset-clean-up-pro'),
            'memory'     => __('Peak PHP memory', 'wp-asset-clean-up-pro'),
            'queries'    => __('Database queries', 'wp-asset-clean-up-pro')
        );

        ob_start();
        include WPACU_PLUGIN_DIR . '/templates/frontend-page-comparison.php';
        $extra['panel'] = ob_get_clean();

        foreach (array('styles' => 'css', 'scripts' => 'js') as $group => $extension) {
            $path = '/assets/frontend-page-comparison.' . $extension;
            $extra[$group]['wpacu-front-comparison'] = add_query_arg('wpacuversion', OwnAssets::assetVer($path), plugins_url($path, WPACU_PLUGIN_FILE));
        }

        return $extra;
    }
}
