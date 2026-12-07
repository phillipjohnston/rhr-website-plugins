<?php
if ( ! isset($data)) {
    exit;
}

$wpacuSaveTitle       = __('Apply the rule changes', 'wp-asset-clean-up-pro');
$wpacuSaveDescription = __('Review the expanded rule groups above, then save them together.', 'wp-asset-clean-up-pro');
$wpacuSaveModifier    = 'grouped';

include dirname(__DIR__) . '/_shared/save-dock.php';
