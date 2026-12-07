<?php
// Default layout: compact site scope, responsive rule cards and collapsible
// Load Exceptions. It reuses the shared plugin-list renderer while owning its
// row, rule and save templates.
if ( ! isset($data, $wpacuPluginsManagerLayout)) {
    exit;
}

$wpacuPluginRowTemplate = __DIR__ . '/plugin-row.php';
$wpacuSaveTemplate      = __DIR__ . '/save.php';

include dirname(__DIR__) . '/_shared/page.php';
