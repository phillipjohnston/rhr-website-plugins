<?php
namespace WpAssetCleanUpPro\Admin;

// The Dashboard handoff also loads this before the plugin autoloader is available.
require_once dirname(dirname(dirname(__DIR__))) . '/classes/Admin/SiteOptionLock.php';

class_alias('WpAssetCleanUp\\Admin\\SiteOptionLock', __NAMESPACE__ . '\\SiteOptionLock');
