<?php
// Grouped Sections: keeps every rule category visible in full fieldsets. It is
// independently selectable and isolated in its own layout directory.
if ( ! isset($data, $wpacuPluginsManagerLayout)) {
    exit;
}

$wpacuPluginRowTemplate = __DIR__ . '/plugin-row.php';
$wpacuSaveTemplate      = __DIR__ . '/save.php';

include dirname(__DIR__) . '/_shared/page.php';
