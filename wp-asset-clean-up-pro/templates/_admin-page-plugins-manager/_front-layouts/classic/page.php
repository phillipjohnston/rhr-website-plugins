<?php
// Classic Dense: preserves the original consecutive rule flow as a supported
// layout for users who prefer maximum information density.
if ( ! isset($data, $wpacuPluginsManagerLayout)) {
    exit;
}

$wpacuPluginRowTemplate = __DIR__ . '/plugin-row.php';
$wpacuSaveTemplate      = __DIR__ . '/save.php';

include dirname(__DIR__) . '/_shared/page.php';
