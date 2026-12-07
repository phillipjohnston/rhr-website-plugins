<?php
if (! defined('ABSPATH')) {
    exit;
}

$wpacuOptimizeJsIsPro = true;
require WPACU_PLUGIN_DIR . '/templates/_common/settings/optimize-js.php';
unset($wpacuOptimizeJsIsPro);
