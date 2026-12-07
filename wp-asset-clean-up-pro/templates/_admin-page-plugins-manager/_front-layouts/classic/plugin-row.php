<?php
// Included by the shared front-end Plugins Manager page renderer.
if ( ! isset($wpacuPluginView)) {
    exit;
}

$data                     = $wpacuPluginView['data'];
$pluginData               = $wpacuPluginView['plugin_data'];
$pluginDir                = $wpacuPluginView['plugin_dir'];
$pluginAreaState          = $wpacuPluginView['plugin_area_state'];
$wpacuPluginHeaderVariant = 'classic';
?>
<tr class="wpacu-pm-plugin-row wpacu-pm-classic-plugin-row"
    data-wpacu-layout-plugin-row
    data-wpacu-plugin-path="<?php echo esc_attr($pluginData['path']); ?>">
    <td class="wpacu_plugin_icon" width="46">
        <?php if (isset($data['plugins_icons'][$pluginDir])) { ?>
            <img width="44"
                 height="44"
                 alt=""
                 src="<?php echo esc_url($data['plugins_icons'][$pluginDir]); ?>" />
        <?php } else { ?>
            <div><span class="dashicons dashicons-admin-plugins"></span></div>
        <?php } ?>
    </td>
    <td class="wpacu_plugin_details"
        data-wpacu-plugin-path="<?php echo esc_attr($pluginData['path']); ?>"
        data-wpacu-status-area="<?php echo esc_attr($pluginAreaState); ?>"
        id="wpacu-front-manage-<?php echo esc_attr($pluginData['path']); ?>">
        <?php include dirname(__DIR__) . '/_shared/plugin-header.php'; ?>

        <div class="wpacu-pm-plugin-editor"
             data-wpacu-plugin-path="<?php echo esc_attr($pluginData['path']); ?>">
            <!-- [Start] Unload Rules -->
            <?php include __DIR__ . '/rules/unload.php'; ?>
            <!-- [End] Unload Rules -->

            <!-- [Start] Make exceptions: Load Rules -->
            <?php include __DIR__ . '/rules/load-exceptions.php'; ?>
            <!-- [End] Make exceptions: Load Rules -->
        </div>
    </td>
</tr>
