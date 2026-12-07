<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\OwnAssets;

/** Identify theme CSS while rendering the CSS/JS Manager. */
class ThemeStylesheet
{
    const SCRIPT = '/assets/theme-stylesheet-confirm.js';

    /**
     * @param string $url Asset source as displayed by the manager.
     *
     * @return array|false Relative filename, label and reason for the warning.
     */
    public static function detect($url)
    {
        if ( ! is_string($url) || strlen($url) > 4096 ) {
            return false;
        }

        if (substr($url, 0, 1) === '/' && substr($url, 0, 2) !== '//') {
            $home = parse_url(home_url());
            $url  = '//' . $home['host'] . (isset($home['port']) ? ':' . $home['port'] : '') . $url;
        }

        $src = parse_url($url);
        if (empty($src['host']) || empty($src['path']) || (isset($src['scheme']) && ! in_array($src['scheme'], array('http', 'https'), true))) {
            return false;
        }

        $path = rawurldecode($src['path']);
        if (substr($path, -4) !== '.css' || preg_match('~(?:^|/)\.\.?(?:/|$)|[[:cntrl:]]~', $path) || strpos($path, '\\') !== false) {
            return false;
        }

        $themes = array(
            get_stylesheet_directory_uri() => get_stylesheet_directory(),
            get_template_directory_uri()   => get_template_directory()
        );
        foreach ($themes as $uri => $directory) {
            $base   = parse_url($uri);
            $prefix = isset($base['path']) ? rtrim(rawurldecode($base['path']), '/') . '/' : '/';
            if (empty($base['host']) || strcasecmp($base['host'], $src['host']) !== 0
                || (isset($base['port']) ? $base['port'] : null) !== (isset($src['port']) ? $src['port'] : null)
                || strpos($path, $prefix) !== 0) {
                continue;
            }

            $file = substr($path, strlen($prefix));
            if ($file === 'style.css') {
                return array(basename($directory) . '/' . $file, __('Theme stylesheet', 'wp-asset-clean-up-pro'), __('This is the style.css file at the root of your active theme or its parent.', 'wp-asset-clean-up-pro'));
            }

            $reason = self::likelyReason($directory, $file);
            if ($reason) {
                return array(basename($directory) . '/' . $file, __('Likely main theme stylesheet', 'wp-asset-clean-up-pro'), $reason);
            }
        }
        return false;
    }

    /**
     * @param string $directory Local theme directory.
     * @param string $file Relative stylesheet path.
     *
     * @return string
     */
    private static function likelyReason($directory, $file)
    {
        if (preg_match('~^(?:(?:assets|dist|build)/)?(?:css/)?(?:main|theme|style|' . preg_quote(basename($directory), '~') . ')(?:\.min)?\.css$~iD', $file)) {
            return __('Its name and location are commonly used for the main theme styles.', 'wp-asset-clean-up-pro');
        }

        static $headers = array();
        $root = realpath($directory);
        $path = realpath($directory . '/' . $file);
        if ($root === false || $path === false || strpos($path, $root . DIRECTORY_SEPARATOR) !== 0 || ! is_file($path) || ! is_readable($path)) {
            return '';
        }
        if ( ! isset($headers[$path]) ) {
            $header = file_get_contents($path, false, null, 0, 8192);
            // Only standalone descriptions in the leading comment(s), before the first CSS rule.
            preg_match('~^\s*(?:@charset\s+[^;]+;\s*)?((?:/\*.*?\*/\s*)+)~is', (string)$header, $comments);
            $headers[$path] = isset($comments[1]) && preg_match('~(?:/\*[!*\s]*|\n[\s*]*|description:\s*)(?:the\s+)?(?:main|primary)\s+(?:theme\s+)?style\s*sheet\b~i', $comments[1]);
        }
        return $headers[$path] ? __('The file header describes it as a main stylesheet.', 'wp-asset-clean-up-pro') : '';
    }

    /**
     * @param string $url Stylesheet source.
     *
     * @return void
     */
    public static function badge($url)
    {
        $match = self::detect($url);
        if ( ! $match ) {
            return;
        }
        ?>
        <small data-wpacu-theme-sheet="<?php echo esc_attr($match[0]); ?>" title="<?php echo esc_attr($match[2]); ?>"
               data-confirm="<?php esc_attr_e('Unloading theme CSS can change the layout, fonts and colors on the affected pages. Save these unload rules?', 'wp-asset-clean-up-pro'); ?>">
            <strong><?php echo esc_html($match[1]); ?></strong>
        </small>
        <?php
    }

    /** @return void */
    public static function enqueue()
    {
        if (wp_script_is(OwnAssets::$ownAssets['scripts']['script_core']['handle'], 'enqueued') || wp_script_is(OwnAssets::$ownAssets['scripts']['script_core']['handle'], 'done')) {
            wp_enqueue_script('wpacu-theme-stylesheet-confirm', plugins_url(self::SCRIPT, WPACU_PLUGIN_FILE), array(), OwnAssets::assetVer(self::SCRIPT), true);
        }
    }

    /**
     * @param array $extra
     * @param string $workspace
     *
     * @return array
     */
    public static function frameScript($extra, $workspace)
    {
        if ($workspace === 'assets') {
            $extra['scripts']['wpacu-theme-stylesheet-confirm'] = add_query_arg('ver', OwnAssets::assetVer(self::SCRIPT), plugins_url(self::SCRIPT, WPACU_PLUGIN_FILE));
        }
        return $extra;
    }
}
