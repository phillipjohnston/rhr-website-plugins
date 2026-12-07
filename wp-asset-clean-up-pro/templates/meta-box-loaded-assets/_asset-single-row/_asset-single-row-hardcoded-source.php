<?php
if (! defined('ABSPATH')) {
    exit;
}

require WPACU_PLUGIN_DIR . '/templates/_common/asset-manager/asset-row-hardcoded-source.php';

// [wpacu_pro]
if ($assetTypeS === 'style' && ! empty($data['row']['obj']->srcHref)) {
    \WpAssetCleanUpPro\ThemeStylesheet::badge($data['row']['obj']->srcHref);
}
// [/wpacu_pro]

