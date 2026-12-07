<?php
if (
    ! isset($wpacuPluginsManagerLayoutSelector)
    || ! is_array($wpacuPluginsManagerLayoutSelector)
    || empty($wpacuPluginsManagerLayoutSelector['layouts'])
) {
    return;
}

$wpacuActiveLayoutSlug = isset($wpacuPluginsManagerLayoutSelector['active_slug'])
    ? $wpacuPluginsManagerLayoutSelector['active_slug']
    : '';
$wpacuActiveLayout = isset($wpacuPluginsManagerLayoutSelector['active_layout'])
    && is_array($wpacuPluginsManagerLayoutSelector['active_layout'])
        ? $wpacuPluginsManagerLayoutSelector['active_layout']
        : array();
?>
<div id="wpacu-plugins-manager-layout-picker"
     class="wpacu-pm-layout-picker"
     data-wpacu-layout-picker
     data-wpacu-active-layout="<?php echo esc_attr($wpacuActiveLayoutSlug); ?>">
    <div class="wpacu-pm-layout-picker-copy">
        <div class="wpacu-pm-layout-picker-heading">
            <span class="dashicons dashicons-layout" aria-hidden="true"></span>
            <strong><?php esc_html_e('Rules layout', 'wp-asset-clean-up-pro'); ?></strong>
        </div>
        <p id="wpacu-plugins-manager-layout-description"
           class="wpacu-pm-layout-picker-description"
           aria-live="polite">
            <?php
            echo isset($wpacuActiveLayout['description'])
                ? esc_html($wpacuActiveLayout['description'])
                : '';
            ?>
        </p>
    </div>

    <form id="wpacu-plugins-manager-layout-form"
          class="wpacu-pm-layout-picker-form"
          method="get"
          action="<?php echo esc_url(admin_url('admin.php')); ?>"
          data-wpacu-layout-picker-form>
        <input type="hidden"
               name="page"
               value="<?php echo esc_attr(WPACU_PLUGIN_ID . '_plugins_manager'); ?>" />
        <input type="hidden"
               name="wpacu_sub_page"
               value="manage_plugins_front" />
        <?php if (isset($_GET['wpacu_debug']) && ! is_array($_GET['wpacu_debug'])) { ?>
            <input type="hidden" name="wpacu_debug" value="1" />
        <?php } ?>
        <?php if (isset($_GET['lang']) && ! is_array($_GET['lang'])) { ?>
            <input type="hidden"
                   name="lang"
                   value="<?php echo esc_attr(wp_unslash($_GET['lang'])); ?>" />
        <?php } ?>

        <div class="wpacu-pm-layout-picker-controls">
            <label for="wpacu-plugins-manager-layout-select">
                <?php esc_html_e('Choose layout', 'wp-asset-clean-up-pro'); ?>:
            </label>

            <select id="wpacu-plugins-manager-layout-select"
                    name="<?php echo esc_attr($wpacuPluginsManagerLayoutSelector['query_arg']); ?>"
                    aria-describedby="wpacu-plugins-manager-layout-description wpacu-plugins-manager-layout-storage-note"
                    data-wpacu-layout-picker-select>
                <?php foreach ($wpacuPluginsManagerLayoutSelector['layouts'] as $layoutSlug => $layoutData) { ?>
                    <option value="<?php echo esc_attr($layoutSlug); ?>"
                            data-wpacu-layout-url="<?php echo esc_url($layoutData['switch_url']); ?>"
                            data-wpacu-layout-description="<?php echo esc_attr($layoutData['description']); ?>"
                        <?php selected($wpacuActiveLayoutSlug, $layoutSlug); ?>><?php
                        echo esc_html($layoutData['label']);
                        ?></option>
                <?php } ?>
            </select>

            <noscript>
                <button type="submit"
                        class="button button-secondary wpacu-pm-layout-picker-submit">
                    <?php esc_html_e('Switch layout', 'wp-asset-clean-up-pro'); ?>
                </button>
            </noscript>
        </div>

        <small id="wpacu-plugins-manager-layout-storage-note"
               class="wpacu-pm-layout-picker-storage-note">
            <span class="dashicons dashicons-saved" aria-hidden="true"></span>
            <?php esc_html_e('Saved in the plugin settings. Your plugin rules are shared by all layouts.', 'wp-asset-clean-up-pro'); ?>
        </small>
    </form>
</div>
