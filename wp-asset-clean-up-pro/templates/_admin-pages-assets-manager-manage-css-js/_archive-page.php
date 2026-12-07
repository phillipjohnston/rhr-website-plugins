<?php
/*
 * No direct access to this file
 */

use WpAssetCleanUp\Admin\AssetsManagerAdmin;

if (! isset($data)) {
    exit;
}

$archiveData = isset($data['archive_data']) ? $data['archive_data'] : AssetsManagerAdmin::getArchivePageDataFromRequest($data['for']);

if (empty($archiveData['is_valid'])) {
    return;
}

$displayUrl = $archiveData['url'];
$fetchUrl   = isset($archiveData['fetch_url']) && $archiveData['fetch_url']
    ? $archiveData['fetch_url']
    : $displayUrl;

$data['fetch_url'] = $fetchUrl;

$strAdminUrl = 'admin.php?page=' . WPACU_PLUGIN_ID . '_assets_manager&wpacu_for=' . $data['for'];

if ($archiveData['type'] === 'taxonomy') {
    $strAdminUrl .= '&wpacu_taxonomy=' . rawurlencode($archiveData['taxonomy']) . '&wpacu_term_id=' . (int)$archiveData['term_id'];
} elseif ($archiveData['type'] === 'author') {
    $strAdminUrl .= '&wpacu_author_id=' . (int)$archiveData['author_id'];
} elseif ($archiveData['type'] === 'search') {
    $strAdminUrl .= '&wpacu_search_query=' . rawurlencode($archiveData['search_query']);
} elseif ($archiveData['type'] === 'date') {
    $strAdminUrl .= '&wpacu_load_archive_assets=1';
} elseif ($archiveData['type'] === '404') {
    $strAdminUrl .= '&wpacu_load_archive_assets=1';
} elseif ($archiveData['type'] === 'custom_post_type_archive') {
    $strAdminUrl .= '&wpacu_post_type_view=archives&wpacu_post_type=' . rawurlencode($archiveData['post_type']);
}

$strAdminUrl .= '&wpacu_rand=' . uniqid(time(), true);

if (isset($_GET['wpacu_manage_dash']) || isset($_REQUEST['force_manage_dash'])) {
    $strAdminUrl .= '&wpacu_manage_dash';
}

$wpacuNoLoadInTargetPage = false;

$wpacuArchiveHeaderSection = 'notice';
require WPACU_PLUGIN_DIR . '/templates/_common/asset-manager/archive-context-header.php';
?>

<form id="wpacu_dash_assets_manager_form" method="post" action="<?php echo esc_url(admin_url($strAdminUrl)); ?>">
    <input type="hidden" id="wpacu_manage_archive_page_assets" name="wpacu_manage_archive_page_assets" value="1" />
    <input type="hidden" id="wpacu_archive_page_type" name="wpacu_archive_page_type" value="<?php echo esc_attr($archiveData['type']); ?>" />
    <input type="hidden" id="wpacu_ajax_fetch_assets_list_dashboard_view" name="wpacu_ajax_fetch_assets_list_dashboard_view" value="1" />

    <?php if ($archiveData['type'] === 'taxonomy') { ?>
        <input type="hidden" name="tag_ID" value="<?php echo (int)$archiveData['term_id']; ?>" />
        <input type="hidden" name="taxonomy" value="<?php echo esc_attr($archiveData['taxonomy']); ?>" />
        <input type="hidden" name="wpacu_archive_term_id" value="<?php echo (int)$archiveData['term_id']; ?>" />
        <input type="hidden" name="wpacu_archive_taxonomy" value="<?php echo esc_attr($archiveData['taxonomy']); ?>" />
    <?php } elseif ($archiveData['type'] === 'author') { ?>
        <input type="hidden" id="wpacu_archive_author_id" name="wpacu_archive_author_id" value="<?php echo (int)$archiveData['author_id']; ?>" />
    <?php } elseif ($archiveData['type'] === 'custom_post_type_archive') { ?>
        <input type="hidden" id="wpacu_archive_post_type" name="wpacu_archive_post_type" value="<?php echo esc_attr($archiveData['post_type']); ?>" />
    <?php } ?>

    <?php $wpacuArchiveHeaderSection = 'context'; require WPACU_PLUGIN_DIR . '/templates/_common/asset-manager/archive-context-header.php'; ?>

    <?php
    $wpacuNoLoadMatchesStatus = assetCleanUpHasNoLoadMatches($data['fetch_url'], true);

    if ($wpacuNoLoadInTargetPage = in_array($wpacuNoLoadMatchesStatus, array('is_set_in_settings', 'is_set_in_page'))) {
        ?>
        <?php require WPACU_PLUGIN_DIR . '/templates/_common/asset-manager/archive-no-load-warning.php'; ?>
        <?php
    } else {
        ?>
        <?php require WPACU_PLUGIN_DIR . '/templates/_common/asset-manager/archive-fetch-status.php'; ?>
        <?php
    }

    wp_nonce_field($data['nonce_action'], $data['nonce_name']);
    ?>
    <?php include __DIR__ . '/_save-dock.php'; ?>
</form>
