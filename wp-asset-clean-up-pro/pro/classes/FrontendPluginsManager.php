<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\FrontendManagerFrame;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\Settings;
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUpPro\Admin\PluginsManagerPageContext;
use WpAssetCleanUpPro\Admin\PluginsManagerPageView;

/**
 * Front-end presentation of the existing By page editor and save contract.
 */
class FrontendPluginsManager
{
    /**
     * @return void
     */
    public static function registerHooks()
    {
        FrontendPageComparison::registerHooks();

        add_filter('wpacu_internal_open_assets_on_request', static function ($open) {
            return $open || (isset($_GET['wpacu_manager']) && $_GET['wpacu_manager'] === 'assets');
        });

        add_filter('wpacu_internal_frontend_workspace_tabs', array(__CLASS__, 'availableTabs'));
        add_action('wpacu_internal_admin_bar_after_overview', array(__CLASS__, 'toolbar'), 20);
        add_filter('wpacu_internal_frontend_workspaces', array(__CLASS__, 'workspaces'));

        add_action('wp_footer', array(__CLASS__, 'render'), PHP_INT_MAX);
        add_action('template_redirect', static function () {
            if (FrontendManagerFrame::isEnabled()) {
                nocache_headers();
            }
        });

        add_filter('redirect_canonical', static function ($redirect) {
            if ($redirect && FrontendManagerFrame::activeManager() === 'plugins') {
                $context = PluginsManagerPageContext::fromCurrentRequest();
                // Keep the editor reachable when unloading a provider makes WP
                // redirect its former CPT/taxonomy URL elsewhere. Visitor behavior is unchanged.
                if ( ! empty($context['provider_unloaded']) ) {
                    return false;
                }
            }

            return $redirect;
        });

        add_filter('wpacu_internal_own_assets_clear_cache_via_ajax', static function ($clear) {
            return $clear || ( ! is_admin() && isset($_GET['wpacu_plugins_updated'])
                && Main::canShowFrontendManager()
                && get_transient(WPACU_PLUGIN_ID.'_plugins_frontend_updated_'.get_current_user_id()) );
        });
    }

    /**
     * @param $workspaces
     *
     * @return mixed
     */
    public static function workspaces($workspaces)
    {
        $requested = isset($_GET['wpacu_manager']) && $_GET['wpacu_manager'] === 'plugins';

        if (($requested || ! empty(Main::instance()->settings['plugins_manager_frontend_show'])) && Main::canShowFrontendManager()
            && PluginsManagerAdmin::currentUserCanViewManager()) {
            $workspaces['plugins'] = __('Plugins Manager', 'wp-asset-clean-up-pro');
        }

        return $workspaces;
    }

    /**
     * @param array $tabs
     *
     * @return array Authorized managers in their usual display order.
     */
    public static function availableTabs($tabs)
    {
        if ( ! Main::canShowFrontendManager() ) {
            return $tabs;
        }

        $available = array();

        if (\WpAssetCleanUp\AssetsManager::currentUserCanViewAssetsList()) {
            $available['assets'] = __('CSS/JS Manager', 'wp-asset-clean-up');
        }
        if (PluginsManagerAdmin::currentUserCanViewManager()) {
            $available['plugins'] = __('Plugins Manager', 'wp-asset-clean-up-pro');
        }

        return $available + $tabs;
    }

    /**
     * @param \WP_Admin_Bar $bar
     *
     * @return void
     */
    public static function toolbar($bar)
    {
        if ( ! $bar->get_node('assetcleanup-parent') || is_admin() || ! Main::canShowFrontendManager() ) {
            return;
        }

        $active = FrontendManagerFrame::activeManager();
        $tabs   = self::availableTabs(array());

        if ( ! $tabs ) {
            return;
        }

        if (FrontendManagerFrame::addToolbarShortcut($bar, key($tabs), $active !== '', esc_html__('Optimize page', 'wp-asset-clean-up-pro'))) {
            add_action('wp_footer', array(__CLASS__, 'navigationScript'), PHP_INT_MAX);
        }
    }

    /**
     * @return void
     */
    public static function navigationScript()
    {
        FrontendManagerFrame::navigationScript();
    }

    /**
     * @return void
     */
    public static function render()
    {
        if (FrontendManagerFrame::activeManager() !== 'plugins') {
            return;
        }

        static $rendered = false;

        if ($rendered) {
            return;
        }

        $rendered = true;

        require_once ABSPATH.'wp-admin/includes/plugin.php';

        $allRules = PluginsManagerAdmin::getAllRules(true);

        $data = array(
            'frontend_plugins_manager' => true,
            'page_context'             => PluginsManagerPageContext::fromCurrentRequest(),
            'frontend_return_url'      => Misc::getCurrentPageUrl(false),
            'active_plugins'           => PluginsManagerAdmin::getActivePlugins(true),
            'plugins_icons'            => MiscAdmin::getAllActivePluginsIcons(),
            'rules'                    => isset($allRules['plugins']) ? $allRules['plugins'] : array()
        );

        if (is_singular()) {
            $data['post_type'] = get_post_type();
            $data              = \WpAssetCleanUp\Admin\MainAdmin::instance()->setPageTemplate($data);
        }

        ob_start();
        echo '<div id="wpacu_wrap_assets">';
        include WPACU_PLUGIN_DIR.'/templates/_admin-page-plugins-manager/_front-by-page.php';
        echo '</div>';
        $html = ob_get_clean();

        $suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ? '' : '.min';
        $base   = '/assets/admin/plugins-manager/layouts/by-page' . $suffix;

        $extra = array(
            'styles'  => array(self::assetUrl($base . '.css')),
            'scripts' => array(),
            'inline'  => 'var wpacuPluginsByPage = ' . wp_json_encode(PluginsManagerPageView::scriptData(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';'
        );

        if (Settings::useEnhancedInputs(Main::instance()->settings)) {
            $extra['styles'][] = self::assetUrl('/assets/vendor/chosen/chosen'.$suffix.'.css');
            $extra['scripts'][WPACU_PLUGIN_ID.'-chosen-script'] = self::assetUrl('/assets/vendor/chosen/chosen.jquery'.$suffix.'.js');
        }

        $extra['scripts'][WPACU_PLUGIN_ID.'-plugins-manager-by-page'] = self::assetUrl($base . '.js');

        echo FrontendManagerFrame::render($html, 'plugins', $extra);
    }

    /**
     * @param $path
     *
     * @return string
     */
    private static function assetUrl($path)
    {
        return add_query_arg('wpacuversion', \WpAssetCleanUp\OwnAssets::assetVer($path), plugins_url($path, WPACU_PLUGIN_FILE));
    }
}
