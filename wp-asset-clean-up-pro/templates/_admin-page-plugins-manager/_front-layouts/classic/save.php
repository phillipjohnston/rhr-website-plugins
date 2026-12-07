<?php
if ( ! isset($data)) {
    exit;
}

$wpacuSaveTitle       = __('Apply the rule changes', 'wp-asset-clean-up-pro');
$wpacuSaveDescription = __('Save the consecutive unload and exception rules shown above.', 'wp-asset-clean-up-pro');
$wpacuSaveModifier    = 'classic';

include dirname(__DIR__) . '/_shared/save-dock.php';
