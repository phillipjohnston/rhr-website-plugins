<?php
if ( ! isset($data)) {
    exit;
}

$wpacuSaveTitle       = __('Ready to apply the rules?', 'wp-asset-clean-up-pro');
$wpacuSaveDescription = __('Save once after editing any of the plugin sections above.', 'wp-asset-clean-up-pro');
$wpacuSaveModifier    = 'compact-grid';

include dirname(__DIR__) . '/_shared/save-dock.php';
