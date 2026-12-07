<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Main;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\MetaBoxes;
use WpAssetCleanUp\Settings;
use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Admin\PluginsManagerAdmin;

/** Embedded By page editor. Rule persistence remains owned by UpdatePro. */
class PluginsManagerMetaBox
{
    /**
     * @return void
     */
    public static function registerHooks()
    {
        add_action('add_meta_boxes', array(__CLASS__, 'addMetaBox'), 12, 2);
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueueHost'));
        add_action('wp_ajax_wpacu_plugins_editor', array(__CLASS__, 'loadPanel'));
        add_action('save_post', array(__CLASS__, 'savePost'), 20, 2);
    }

    /**
     * @param $post
     *
     * @return bool
     */
    public static function available($post)
    {
        $settings = Main::instance()->settings;
        if (!$post instanceof \WP_Post || empty($settings['plugins_manager_show_meta_box'])
            || !Menu::userCanAccessPlugin() || !PluginsManagerAdmin::currentUserCanViewManager()
            || !current_user_can('edit_post', $post->ID) || $post->post_status === 'trash') { return false; }
        $type = get_post_type_object($post->post_type);
        $hidden = isset($settings['plugins_manager_hide_meta_box_post_types']) ? (array)$settings['plugins_manager_hide_meta_box_post_types'] : array();
        return $type && $type->public && !in_array($post->post_type, array_merge(MetaBoxes::$noMetaBoxesForPostTypes, $hidden), true)
            && !MetaBoxes::isMediaWithPermalinkDeactivated($post);
    }

    /**
     * @param $postType
     * @param $post
     *
     * @return void
     */
    public static function addMetaBox($postType, $post)
    {
        if ( ! self::available($post)) {
            return;
        }

        // The CSS/JS box is registered at priority 11, after its own location,
        // post-type and visibility checks. Reuse it only when it really exists.
        global $wp_meta_boxes;

        $assetBoxId = WPACU_PLUGIN_ID . '_asset_list';

        foreach (isset($wp_meta_boxes[$postType]) ? $wp_meta_boxes[$postType] : array() as $context => $priorities) {
            foreach ($priorities as $priority => $boxes) {
                if (empty($boxes[$assetBoxId]) || ! is_callable($boxes[$assetBoxId]['callback'])) {
                    continue;
                }

                add_meta_box(
                    $assetBoxId,
                    WPACU_PLUGIN_TITLE . ': ' . __('CSS, JavaScript &amp; Whole Plugins Manager / Page Options', 'wp-asset-clean-up-pro'),
                    array(__CLASS__, 'renderCombinedHost'), $postType, $context, $priority,
                    array('__block_editor_compatible_meta_box' => true, 'wpacu_cssjs_box' => $boxes[$assetBoxId])
                );

                return;
            }
        }

        add_meta_box(
            'wpacu_plugins_manager_editor',
            __('Asset CleanUp Pro: Whole Plugins Manager', 'wp-asset-clean-up-pro'),
            array(__CLASS__, 'renderHost'), $postType, 'normal', 'default',
            array('__block_editor_compatible_meta_box' => true)
        );
    }

    /**
     * @param $post
     * @param $box
     *
     * @return void
     */
    public static function renderCombinedHost($post, $box)
    {
        $cssJsBox = $box['args']['wpacu_cssjs_box'];
        ?>
        <div class="wpacu-editor-managers">
            <div class="wpacu-editor-manager-tabs" role="tablist" aria-label="<?php esc_attr_e('Page managers', 'wp-asset-clean-up-pro'); ?>">
                <button type="button" id="wpacu-editor-cssjs-tab" role="tab" aria-controls="wpacu-editor-cssjs-panel" aria-selected="true"><?php esc_html_e('CSS & JavaScript', 'wp-asset-clean-up-pro'); ?></button>
                <button type="button" id="wpacu-editor-plugins-tab" role="tab" aria-controls="wpacu-editor-plugins-panel" aria-selected="false" tabindex="-1"><?php esc_html_e('Whole Plugins', 'wp-asset-clean-up-pro'); ?></button>
            </div>
            <div id="wpacu-editor-cssjs-panel" role="tabpanel" aria-labelledby="wpacu-editor-cssjs-tab">
                <?php call_user_func($cssJsBox['callback'], $post, $cssJsBox); ?>
            </div>
            <div id="wpacu-editor-plugins-panel" role="tabpanel" aria-labelledby="wpacu-editor-plugins-tab" hidden>
                <?php self::renderHost($post); ?>
            </div>
        </div>
        <?php
    }

    /**
     * @param $name
     *
     * @return string
     */
    public static function assetUrl($name)
    {
        $suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ? '' : '.min';

        $path   = '/assets/admin/plugins-manager/editor.' . $name;

        if ($name === 'js') {
            $path = '/assets/admin/plugins-manager/editor' . $suffix . '.js';
        }

        return add_query_arg('ver', filemtime(WPACU_PLUGIN_DIR . $path), WPACU_PLUGIN_URL . $path);
    }

    /**
     * @return void
     */
    public static function enqueueHost()
    {
        global $post;

        $screen = get_current_screen();

        if ( ! $screen || $screen->base !== 'post' || ! self::available($post) ) {
            return;
        }

        $suffix = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']) ? '' : '.min';
        $base   = '/assets/admin/plugins-manager/layouts/by-page' . $suffix;

        wp_enqueue_style(WPACU_PLUGIN_ID.'-style', WPACU_PLUGIN_URL.'/assets/style.min.css');
        wp_enqueue_style('wpacu-editor-rules', WPACU_PLUGIN_URL . $base . '.css', array(WPACU_PLUGIN_ID . '-style'), filemtime(WPACU_PLUGIN_DIR . $base . '.css'));

        $deps = array('jquery');

        if (Settings::useEnhancedInputs(Main::instance()->settings)) {
            wp_enqueue_style(WPACU_PLUGIN_ID.'-chosen-style', WPACU_PLUGIN_URL . '/assets/vendor/chosen/chosen.min.css');
            wp_enqueue_script(WPACU_PLUGIN_ID.'-chosen-script', WPACU_PLUGIN_URL . '/assets/vendor/chosen/chosen.jquery.min.js', array('jquery'), null, true);

            $deps[] = WPACU_PLUGIN_ID.'-chosen-script';
        }

        wp_enqueue_script('wpacu-editor-rules', WPACU_PLUGIN_URL . $base . '.js', $deps, filemtime(WPACU_PLUGIN_DIR . $base . '.js'), true);
        wp_localize_script('wpacu-editor-rules', 'wpacuPluginsByPage', PluginsManagerPageView::scriptData());

        $hostDeps = array('wpacu-editor-rules');

        if (wp_script_is('wp-api-fetch', 'registered')) {
            $hostDeps[] = 'wp-api-fetch';
        }

        wp_enqueue_script('wpacu-plugins-editor-host', self::assetUrl('js'), $hostDeps, null, true);

        wp_enqueue_style('wpacu-plugins-editor', self::assetUrl('css'), array(), null);
    }

    /**
     * @param $id
     * @param $updated
     *
     * @return string|null
     */
    public static function url($id, $updated = false)
    {
        return get_edit_post_link($id, 'raw');
    }

    /**
     * @param $post
     *
     * @return void
     */
    public static function renderHost($post)
    {
        if (!self::available($post)) { return; }
        $manual = Main::instance()->settings['plugins_manager_meta_box_load'] === 'manual';
        ?>
        <div class="wpacu-pm-editor-host" data-load-url="<?php echo esc_url(add_query_arg(array('action'=>'wpacu_plugins_editor',
            'wpacu_editor_post_id'=>$post->ID, 'wpacu_editor_nonce'=>wp_create_nonce('wpacu_plugins_editor_'.$post->ID)), admin_url('admin-ajax.php'))); ?>">
            <p><?php esc_html_e('Manage entire plugins on this content’s public page. To manage individual stylesheets and scripts, use the CSS/JS Manager. These are the same rules as in Plugins Manager → By page.', 'wp-asset-clean-up-pro'); ?></p>
            <?php if ($manual) { ?>
                <button type="button" class="button" data-wpacu-editor-load><?php esc_html_e('Load Plugins Manager', 'wp-asset-clean-up-pro'); ?></button>
                <p role="status" data-wpacu-editor-status hidden data-error="<?php esc_attr_e('The manager could not be loaded. Please try again.', 'wp-asset-clean-up-pro'); ?>"><?php esc_html_e('Loading Plugins Manager…', 'wp-asset-clean-up-pro'); ?></p>
            <?php } ?>
            <div data-wpacu-editor-content><?php if (!$manual) { self::renderPanel($post); } ?></div>
        </div>
        <?php
    }

    /**
     * @param $request
     *
     * @return array
     */
    public static function authorizedContext($request)
    {
        $id = isset($request['wpacu_editor_post_id']) && is_scalar($request['wpacu_editor_post_id'])
            && ctype_digit((string)$request['wpacu_editor_post_id']) ? (int)$request['wpacu_editor_post_id'] : 0;
        $nonce = isset($request['wpacu_editor_nonce']) && is_string($request['wpacu_editor_nonce']) ? $request['wpacu_editor_nonce'] : '';
        $post = get_post($id);
        if (!$id || !wp_verify_nonce($nonce, 'wpacu_plugins_editor_'.$id) || !self::available($post)) {
            wp_die(esc_html__('This plugin editor is unavailable or your session has expired. Reload the edit screen.', 'wp-asset-clean-up-pro'), '', array('response'=>403));
        }
        $type = $post->post_type;
        $tab = $type === 'post' ? 'posts' : ($type === 'page' ? 'pages' : ($type === 'attachment' ? 'media_attachment' : 'custom_post_types'));
        $context = PluginsManagerPageContext::resolve(array('wpacu_for'=>$tab, 'wpacu_target_id'=>(string)$id, 'wpacu_post_type'=>$type), $id);
        if (!$context['valid']) {
            wp_die(esc_html($context['error']), '', array('response'=>400));
        }
        return $context;
    }

    /**
     * @return void
     */
    public static function loadPanel()
    {
        $context = self::authorizedContext($_GET);
        ob_start();
        self::renderPanel(get_post($context['post_id']));
        wp_send_json_success(array('html'=>ob_get_clean()));
    }

    /**
     * @param $post
     *
     * @return void
     */
    public static function renderPanel($post)
    {
        $context = self::authorizedContext(array('wpacu_editor_post_id'=>(string)$post->ID,
            'wpacu_editor_nonce'=>wp_create_nonce('wpacu_plugins_editor_'.$post->ID)));
        $rules = PluginsManagerAdmin::getAllRules(true);
        $data = array('editor_plugins_manager'=>true, 'page_context'=>$context,
            'editor_post_id'=>$context['post_id'], 'active_plugins'=>PluginsManagerAdmin::getActivePlugins(true),
            'rules'=>isset($rules['plugins']) ? $rules['plugins'] : array(), 'plugins_icons'=>MiscAdmin::getAllActivePluginsIcons());
        include WPACU_PLUGIN_DIR.'/templates/_admin-page-plugins-manager/_front-by-page.php';
    }

    /**
     * @param $id
     * @param $post
     *
     * @return void
     */
    public static function savePost($id, $post)
    {
        if (!isset($_POST['wpacu_plugins_editor_payload']) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
            || wp_is_post_revision($id) || wp_is_post_autosave($id)) { return; }
        // save_post can also fire for related content during the same request.
        if (!isset($_POST['post_ID']) || !is_scalar($_POST['post_ID']) || (int)$_POST['post_ID'] !== (int)$id) { return; }
        $json = $_POST['wpacu_plugins_editor_payload'];
        if (!is_string($json) || strlen($json) > 2 * 1024 * 1024) {
            wp_die(esc_html__('The plugin rules payload is invalid or too large.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
        }
        $payload = json_decode(wp_unslash($json), true, 64);
        $keys = array('wpacu_plugins_native_editor', 'wpacu_editor_post_id', 'wpacu_editor_nonce',
            'wpacu_plugin_manager_nonce', 'wpacu_plugins_manager_submit', 'wpacu_plugins_manager_by_page',
            'wpacu_plugins_page_complete', 'wpacu_page_context', 'wpacu_plugins_page');
        if (!is_array($payload) || array_diff($keys, array_keys($payload))
            || array_diff(array_keys($payload), $keys)
            || $payload['wpacu_plugins_native_editor'] !== '1' || $payload['wpacu_plugins_manager_submit'] !== '1'
            || !is_array($payload['wpacu_plugins_page'])) {
            wp_die(esc_html__('The plugin rules payload is incomplete. Reload the editor.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
        }
        $context = self::authorizedContext($payload);
        if ((int)$context['post_id'] !== (int)$id) {
            wp_die(esc_html__('The plugin rules do not belong to this post.', 'wp-asset-clean-up-pro'), '', array('response'=>400));
        }
        // Adapt transport only: the existing By page validation and rule writer remain authoritative.
        $originalPost = $_POST;
        try {
            $_POST = array_merge($_POST, wp_slash($payload));
            (new \WpAssetCleanUpPro\UpdatePro())->updatePluginRules((int)$id);
        } finally {
            $_POST = $originalPost;
        }
    }
}
