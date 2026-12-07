<?php
use WpAssetCleanUpPro\Admin\PluginsManagerPageContext;
use WpAssetCleanUpPro\Admin\PluginsManagerPageRules;
use WpAssetCleanUpPro\Admin\PluginsManagerPageView;
if (!isset($data)) { exit; }
$frontend = !empty($data['frontend_plugins_manager']);
$editor   = !empty($data['editor_plugins_manager']);
$embedded = $frontend || $editor;
$context  = $embedded ? $data['page_context'] : PluginsManagerPageContext::resolve($_GET);
// Archive links still use their entry picker. Post-type bulk links must open
// their editor directly, including when there are no entries to select.
if (!$embedded && $context['selection']['wpacu_scope'] === 'all'
    && in_array($context['search_type'], array('taxonomy', 'user'), true)) {
    $context = PluginsManagerPageContext::resolve(array_merge($context['selection'], array('wpacu_scope' => 'specific')));
}
$selection          = $context['selection'];
$tab                = $selection['wpacu_for'];
$pageExclusion      = $embedded ? false : PluginsManagerPageView::pageExclusion($context);
$hasLoadingOption   = $context['is_homepage'] || $context['post_id'] > 0;
$localLoadingOption = $hasLoadingOption && ! $editor;
$recoverPage        = $localLoadingOption && $pageExclusion === 'is_set_in_page';
$showPluginRows     = ! $pageExclusion && ! empty($data['active_plugins']);
$hasPicker        = $context['search_type'] !== '';
$isTaxonomyPicker = $context['search_type'] === 'taxonomy';
$isArchivePicker  = $isTaxonomyPicker || $context['search_type'] === 'user';
$isMediaPicker    = $tab === 'media_attachment' && $hasPicker;
$isPagesPicker    = $tab === 'pages' && $hasPicker;
$isSingularPicker = $hasPicker && $context['search_type'] === 'post_type' && $selection['wpacu_scope'] === 'specific';
$isSimplePicker   = $isArchivePicker || $isSingularPicker;
$showScopePicker  = !$isSimplePicker && $tab !== 'custom_post_types';

$isPostTypeBulkScope = $context['valid'] && $context['search_type'] === 'post_type' && $selection['wpacu_scope'] === 'all';
$focusedPlugin      = !$embedded && isset($_GET['wpacu_edit_plugin']) && is_string($_GET['wpacu_edit_plugin'])
    ? wp_unslash($_GET['wpacu_edit_plugin']) : '';
?>
<section class="wpacu-pm-page<?php if (!$frontend) { echo ' wpacu-pm-page--dashboard'; } ?>" aria-label="<?php esc_attr_e('Plugins by page', 'wp-asset-clean-up-pro'); ?>">
    <noscript>
        <style>
            /* Keep native form controls accessible when expansion controls cannot run. */
            .wpacu-pm-page .wpacu-pm-page-plugin > .wpacu-pm-page-plugin-body[hidden] { display: block !important; }
            .wpacu-pm-page .wpacu-pm-page-rule-fields[hidden] { display: block !important; }
        </style>
    </noscript>
    <?php if (!$embedded) { ?>
    <nav class="wpacu-pm-page-tabs wpacu-nav-tab-wrapper wpacu-nav-assets-manager" aria-label="<?php esc_attr_e('Page types', 'wp-asset-clean-up-pro'); ?>">
        <?php foreach (PluginsManagerPageContext::tabs() as $key=>$label) { ?>
            <a href="<?php echo esc_url(PluginsManagerPageView::url(array('wpacu_for'=>$key))); ?>" class="wpacu-nav-tab<?php echo $key===$tab?' wpacu-nav-tab-active':''; ?>"<?php echo $key===$tab?' aria-current="page"':''; ?>><?php echo esc_html($label); ?></a>
        <?php } ?>
    </nav>
    <?php if ($hasPicker || $context['choices'] || $context['error'] || $context['needs_selection']) { ?>
    <div class="wpacu-pm-page-panel">
        <?php if ($isPostTypeBulkScope) { ?>
            <p class="wpacu-pm-page-context"><strong><?php echo esc_html($context['label']); ?></strong></p>
            <p><?php esc_html_e('Manage rules for this post type without selecting an individual entry.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } elseif ($isTaxonomyPicker && $tab === 'category') { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e('Default Taxonomy (they are found in "Posts" » "Categories", accessing a category link reveals all the posts from that category)', 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/posts-categories-screen/"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($isTaxonomyPicker && $tab === 'tag') { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e('Default Taxonomy (they are found in "Posts" » "Tags", accessing a tag link reveals all the posts associated with the tag)', 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/posts-tags-screen/"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($isMediaPicker) { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e("Post Type: 'attachment' (e.g. files from", 'wp-asset-clean-up-pro'); ?> <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/media-library-screen/">"Media" » "Library"</a><?php esc_html_e(', the page loaded usually prints the image or other media type)', 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/edit-media/"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($isPagesPicker) { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e("Post Type: 'page' (e.g. pages such as About, Contact etc.)", 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/pages-screen/"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($tab === 'posts' && $isSingularPicker) { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e("Post Type: 'post' (e.g. blog entries)", 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/writing-posts/"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($tab === 'custom_post_types') { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e("Popular examples: 'product' created by WooCommerce, 'download' created by Easy Digital Downloads etc.", 'wp-asset-clean-up-pro'); ?> → <a target="_blank" rel="noopener noreferrer" href="https://wordpress.org/support/article/post-types/#custom-post-types"><?php esc_html_e('read more', 'wp-asset-clean-up-pro'); ?></a></p>
        <?php } elseif ($context['post_type']) { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e('Post Type:', 'wp-asset-clean-up-pro'); ?> <strong><?php echo esc_html($context['post_type']); ?></strong></p>
        <?php } elseif ($context['taxonomy'] && $tab !== 'custom_taxonomies') { ?>
            <p class="wpacu-pm-page-context"><?php esc_html_e('Taxonomy:', 'wp-asset-clean-up-pro'); ?> <strong><?php echo esc_html($context['taxonomy']); ?></strong></p>
        <?php } ?>
        <?php if ($tab === 'custom_post_types') {
            $archiveChoice = get_post_type_archive_link($selection['wpacu_post_type']) ? $selection['wpacu_post_type'] : '';
            ?>
            <nav class="wpacu-pm-page-post-type-tabs wpacu-nav-tab-wrapper" aria-label="<?php esc_attr_e('Custom post type view', 'wp-asset-clean-up-pro'); ?>">
                <a data-wpacu-manager-tab href="<?php echo esc_url(PluginsManagerPageView::url(array_merge($selection, array('wpacu_scope'=>'specific', 'wpacu_target_id'=>'')))); ?>"
                   class="wpacu-nav-tab<?php echo $selection['wpacu_scope'] !== 'archive' ? ' wpacu-nav-tab-active' : ''; ?>"<?php if ($selection['wpacu_scope'] !== 'archive') { ?> aria-current="page"<?php } ?>><?php esc_html_e('Individual Pages', 'wp-asset-clean-up-pro'); ?></a>
                <a data-wpacu-manager-tab href="<?php echo esc_url(PluginsManagerPageView::url(array_merge($selection, array('wpacu_scope'=>'archive', 'wpacu_post_type'=>$archiveChoice, 'wpacu_target_id'=>'')))); ?>"
                   class="wpacu-nav-tab<?php echo $selection['wpacu_scope'] === 'archive' ? ' wpacu-nav-tab-active' : ''; ?>"<?php if ($selection['wpacu_scope'] === 'archive') { ?> aria-current="page"<?php } ?>><?php esc_html_e('Archive Pages', 'wp-asset-clean-up-pro'); ?></a>
            </nav>
        <?php } ?>
        <?php if ($tab === 'custom_post_types' && $selection['wpacu_scope'] === 'archive' && count($context['choices']) === 1 && $context['valid']) { ?>
            <div style="margin: 0 0 20px;">
                <p><strong><?php esc_html_e('Custom Post Type Archive', 'wp-asset-clean-up-pro'); ?>:</strong> <?php echo esc_html($context['choices'][$selection['wpacu_post_type']] . ' (' . $selection['wpacu_post_type'] . ')'); ?></p>
                <p class="description"><?php esc_html_e('This is the only public custom post type archive available on this website.', 'wp-asset-clean-up-pro'); ?></p>
            </div>
        <?php } elseif ($hasPicker || $context['choices']) { ?>
        <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>" class="wpacu-pm-page-picker">
            <input type="hidden" name="page" value="wpassetcleanup_plugins_manager">
            <input type="hidden" name="wpacu_sub_page" value="manage_plugins_front">
            <input type="hidden" name="wpacu_pm_view" value="page">
            <input type="hidden" name="wpacu_for" value="<?php echo esc_attr($tab); ?>">
            <?php if ($tab === 'custom_post_types' && $selection['wpacu_scope'] === 'archive') { ?><input type="hidden" name="wpacu_scope" value="archive"><?php } ?>
            <?php if ($isPostTypeBulkScope && !$showScopePicker) { ?><input type="hidden" name="wpacu_scope" value="all"><?php } ?>
            <?php foreach (array('wpacu_debug', 'wpacu_no_dash_plugin_unload', 'lang') as $extra) {
                if (isset($_GET[$extra]) && is_scalar($_GET[$extra])) { ?>
                    <input type="hidden" name="<?php echo esc_attr($extra); ?>" value="<?php echo esc_attr(sanitize_text_field(wp_unslash($_GET[$extra]))); ?>">
                <?php }
            } ?>
            <?php if (!$isSimplePicker || $context['choices']) { ?>
            <div class="wpacu-pm-page-controls<?php if ($isTaxonomyPicker && $tab === 'custom_taxonomies') { echo ' wpacu-pm-page-taxonomy-choice'; } elseif ($tab === 'custom_post_types') { echo ' wpacu-pm-page-post-type-choice'; } ?>">
            <?php if ($context['choices']) {
                $choiceKey = $tab==='custom_post_types'?'wpacu_post_type':'wpacu_taxonomy'; ?>
                <label><?php echo esc_html($tab === 'custom_post_types'
                    ? ($selection['wpacu_scope'] === 'archive' ? __('Custom Post Type Archive', 'wp-asset-clean-up-pro') : ($isPostTypeBulkScope ? __('Post type', 'wp-asset-clean-up-pro') : __('Choose the custom post type first, then search within its entries', 'wp-asset-clean-up-pro')))
                    : __('Choose the custom taxonomy first, then search within its terms', 'wp-asset-clean-up-pro')); ?>:
                    <select name="<?php echo esc_attr($choiceKey); ?>" data-wpacu-page-context<?php if ($isTaxonomyPicker || $tab === 'custom_post_types') { ?> data-wpacu-taxonomy-picker<?php } ?>>
                        <?php foreach ($context['choices'] as $value=>$label) {
                            $choiceLabel   = $label;
                            $choiceIsEmpty = false;
                            if ($isTaxonomyPicker) {
                                $choiceTermsCount = isset($context['taxonomy_counts'][$value]) ? $context['taxonomy_counts'][$value] : wp_count_terms($value, array('hide_empty' => false));
                                $choiceLabel      = $label.' ('.$value;
                                if (!is_wp_error($choiceTermsCount)) {
                                    $choiceIsEmpty = (int)$choiceTermsCount < 1;
                                    $choiceLabel .= ', '.sprintf(_n('%s term', '%s terms', (int)$choiceTermsCount, 'wp-asset-clean-up-pro'), number_format_i18n($choiceTermsCount));
                                }
                                $choiceLabel .= ')';
                            } elseif ($tab === 'custom_post_types') {
                                $choiceLabel   = $label.' ('.$value;
                                $choiceCount   = $context['post_type_counts'][$value];
                                $choiceIsEmpty = $choiceCount < 1;
                                if ($selection['wpacu_scope'] !== 'archive') {
                                    $choiceLabel .= ', '.sprintf(_n('%s post', '%s posts', $choiceCount, 'wp-asset-clean-up-pro'), number_format_i18n($choiceCount));
                                }
                                $choiceLabel .= ')';
                            }
                            ?>
                            <option value="<?php echo esc_attr($value); ?>" <?php selected($selection[$choiceKey], $value); ?><?php if ($choiceIsEmpty) { ?> data-empty="1" style="color: #8c8f94; opacity: .6;"<?php } ?>><?php echo esc_html($choiceLabel); ?></option>
                        <?php } ?>
                    </select>
                </label>
            <?php } ?>
            <?php if ($showScopePicker) { ?>
            <label><?php esc_html_e('Rule scope', 'wp-asset-clean-up-pro'); ?>:
                <select name="wpacu_scope" data-wpacu-page-context>
                    <?php if ($isPostTypeBulkScope) { ?>
                        <option value="all" selected><?php esc_html_e('All entries of this post type', 'wp-asset-clean-up-pro'); ?></option>
                    <?php } ?>
                    <option value="specific" <?php selected($selection['wpacu_scope'], 'specific'); ?>><?php esc_html_e('One selected entry', 'wp-asset-clean-up-pro'); ?></option>
                    <?php if ($tab==='custom_post_types' && get_post_type_archive_link($selection['wpacu_post_type'])) { ?>
                        <option value="archive" <?php selected($selection['wpacu_scope'], 'archive'); ?>><?php esc_html_e('Post type archive', 'wp-asset-clean-up-pro'); ?></option>
                    <?php } ?>
                </select>
            </label>
            <?php } ?>
            <?php if ($isTaxonomyPicker) { ?>
                <noscript><button type="submit" class="button"><?php esc_html_e('View taxonomy', 'wp-asset-clean-up-pro'); ?></button></noscript>
            <?php } elseif ($tab === 'custom_post_types') { ?>
                <noscript><button type="submit" class="button"><?php esc_html_e('Load Plugins Manager', 'wp-asset-clean-up-pro'); ?></button></noscript>
            <?php } else { ?>
                <button type="submit" class="button"><?php esc_html_e('View scope', 'wp-asset-clean-up-pro'); ?></button>
            <?php } ?>
            </div>
            <?php } ?>
            <?php if ($isTaxonomyPicker) { ?>
                <input type="hidden" name="wpacu_scope" value="specific">
                <?php
                $taxonomy     = $context['taxonomy'];
                $termsCount   = wp_count_terms($taxonomy, array('hide_empty' => false));
                $showAllLimit = 5;
                $showAll      = !is_wp_error($termsCount) && (int)$termsCount > 0 && (int)$termsCount <= $showAllLimit;
                $placeholder  = __('Type a keyword or the term ID to search the taxonomy term', 'wp-asset-clean-up-pro');
                $placeholders = array(
                    'category'    => __('Type a keyword or the category ID to search for the term', 'wp-asset-clean-up-pro'),
                    'post_tag'    => __('Type a keyword or the tag ID to search for the term', 'wp-asset-clean-up-pro'),
                    'product_cat' => __('Type a keyword or the WooCommerce product category ID to search for the term', 'wp-asset-clean-up-pro'),
                    'product_tag' => __('Type a keyword or the WooCommerce product tag ID to search for the term', 'wp-asset-clean-up-pro')
                );
                if (isset($placeholders[$taxonomy])) { $placeholder = $placeholders[$taxonomy]; }
                ?>
                <input type="hidden" name="wpacu_target_id" value="<?php echo esc_attr($selection['wpacu_target_id']); ?>">
                <?php if (!is_wp_error($termsCount) && (int)$termsCount < 1) { ?>
                    <p class="wpacu-pm-page-empty"><?php esc_html_e('There are no terms available in this taxonomy. The search bar will be available after at least one term is added.', 'wp-asset-clean-up-pro'); ?></p>
                <?php } else { ?>
                    <div class="wpacu-pm-page-search wpacu-pm-page-taxonomy-search" data-search-type="taxonomy" data-search-value="<?php echo esc_attr($taxonomy); ?>">
                        <label for="wpacu-pm-page-keyword"><?php esc_html_e('Load plugins manager for', 'wp-asset-clean-up-pro'); ?>:</label>
                        <span class="wpacu-pm-page-search-input-wrap">
                        <input id="wpacu-pm-page-keyword" type="text" class="search-field" autocomplete="off"
                               data-wpacu-show-all-on-focus="<?php echo $showAll ? '1' : '0'; ?>"
                               data-wpacu-show-all-limit="<?php echo (int)$showAllLimit; ?>"
                               aria-describedby="wpacu-pm-page-search-note" placeholder="<?php echo esc_attr($placeholder); ?>">
                            <img class="wpacu-pm-page-context-loader" src="<?php echo esc_url(WPACU_PLUGIN_URL . '/assets/icons/loader-horizontal.svg'); ?>" width="90" height="20" alt="" aria-hidden="true" />
                        </span>
                        <small id="wpacu-pm-page-search-note"><?php esc_html_e('Select a term to manage plugins on its archive page.', 'wp-asset-clean-up-pro'); ?></small>
                        <p class="wpacu-pm-page-search-status" role="status" aria-live="polite"></p>
                        <ul id="wpacu-pm-page-results" class="wpacu-pm-page-results"></ul>
                    </div>
                <?php } ?>
            <?php } elseif ($context['search_type'] === 'user') { ?>
                <input type="hidden" name="wpacu_scope" value="specific">
                <input type="hidden" name="wpacu_target_id" value="<?php echo esc_attr($selection['wpacu_target_id']); ?>">
                <div class="wpacu-pm-page-search wpacu-pm-page-author-search" data-search-type="user" data-search-value="author">
                    <label for="wpacu-pm-page-keyword"><?php esc_html_e('Load plugins manager for', 'wp-asset-clean-up-pro'); ?>:</label>
                    <span class="wpacu-pm-page-search-input-wrap">
                    <input id="wpacu-pm-page-keyword" type="text" class="search-field" autocomplete="off"
                           aria-describedby="wpacu-pm-page-search-note" placeholder="<?php esc_attr_e('Type a keyword or the user ID to search the author archive', 'wp-asset-clean-up-pro'); ?>">
                    </span>
                    <small id="wpacu-pm-page-search-note"><?php esc_html_e('Select an author to manage plugins on their archive page.', 'wp-asset-clean-up-pro'); ?></small>
                    <p class="wpacu-pm-page-search-status" role="status" aria-live="polite"></p>
                    <ul id="wpacu-pm-page-results" class="wpacu-pm-page-results"></ul>
                </div>
            <?php } elseif ($isSingularPicker) {
                $entryCounts  = wp_count_posts($context['post_type'], 'readable');
                $totalEntries = 0;
                foreach ((array)$entryCounts as $entryStatus => $entryCount) {
                    if ($isMediaPicker ? !in_array($entryStatus, array('trash', 'auto-draft'), true) : in_array($entryStatus, array('publish', 'private'), true)) {
                        $totalEntries += (int)$entryCount;
                    }
                }
                $showAllLimit   = \WpAssetCleanUp\Admin\AjaxSearchPagesAutocomplete::$showAllResultsIfCountIsUpToArray[$isMediaPicker ? 'media' : $tab];
                $showAll        = $totalEntries > 0 && $totalEntries <= $showAllLimit;
                $postTypeObject = get_post_type_object($context['post_type']);
                $postTypeLabel  = $postTypeObject && isset($postTypeObject->labels->singular_name) ? $postTypeObject->labels->singular_name : $context['post_type'];
                $placeholder    = sprintf(__('You can type a keyword or the ID to search the %s for which you want to manage its plugins (e.g. unloading)', 'wp-asset-clean-up-pro'), $postTypeLabel);
                ?>
                <?php if (!$showScopePicker) { ?><input type="hidden" name="wpacu_scope" value="specific"><?php } ?>
                <input type="hidden" name="wpacu_target_id" value="<?php echo esc_attr($selection['wpacu_target_id']); ?>">
                <?php if ($totalEntries < 1) { ?>
                    <p class="wpacu-pm-page-empty"><?php echo esc_html($isMediaPicker
                        ? __('There are no media files available. The search bar will be available after at least one media file is added.', 'wp-asset-clean-up-pro')
                        : __('There are no published or private entries available. The search bar will be available after at least one entry is published.', 'wp-asset-clean-up-pro')); ?></p>
                <?php } else { ?>
                    <div class="wpacu-pm-page-search wpacu-pm-page-singular-search" data-search-type="post_type" data-search-value="<?php echo esc_attr($context['post_type']); ?>">
                        <label for="wpacu-pm-page-keyword"><?php esc_html_e('Load plugins manager for', 'wp-asset-clean-up-pro'); ?>:</label>
                        <span class="wpacu-pm-page-search-input-wrap">
                        <input id="wpacu-pm-page-keyword" type="text" class="search-field" autocomplete="off"
                               data-wpacu-show-all-on-focus="<?php echo $showAll ? '1' : '0'; ?>"
                               data-wpacu-show-all-limit="<?php echo (int)$showAllLimit; ?>"
                               aria-describedby="wpacu-pm-page-search-note" placeholder="<?php echo esc_attr($placeholder); ?>">
                            <img class="wpacu-pm-page-context-loader" src="<?php echo esc_url(WPACU_PLUGIN_URL . '/assets/icons/loader-horizontal.svg'); ?>" width="90" height="20" alt="" aria-hidden="true" />
                        </span>
                        <small id="wpacu-pm-page-search-note"><?php esc_html_e('Select an entry to manage its plugins.', 'wp-asset-clean-up-pro'); ?></small>
                        <p class="wpacu-pm-page-search-status" role="status" aria-live="polite"></p>
                        <ul id="wpacu-pm-page-results" class="wpacu-pm-page-results"></ul>
                    </div>
                <?php } ?>
            <?php } elseif ($hasPicker && $selection['wpacu_scope']==='specific') { ?>
                <div class="wpacu-pm-page-search" data-search-type="<?php echo esc_attr($context['search_type']); ?>" data-search-value="<?php echo esc_attr($context['search_value']); ?>">
                    <div class="wpacu-pm-page-search-line">
                        <label for="wpacu-pm-page-keyword"><?php esc_html_e('Load plugins manager for', 'wp-asset-clean-up-pro'); ?>:</label>
                        <input id="wpacu-pm-page-keyword" type="search" autocomplete="off" aria-controls="wpacu-pm-page-results" placeholder="<?php esc_attr_e('Type a title or ID to find the entry whose plugins you want to manage…', 'wp-asset-clean-up-pro'); ?>">
                        <button class="button" type="button" data-wpacu-page-browse><?php esc_html_e('Browse entries', 'wp-asset-clean-up-pro'); ?></button>
                        <small><?php esc_html_e('Select an entry to manage its plugin rules.', 'wp-asset-clean-up-pro'); ?></small>
                    </div>
                    <p class="wpacu-pm-page-search-status" role="status" aria-live="polite"></p>
                    <ul id="wpacu-pm-page-results" class="wpacu-pm-page-results"></ul>
                </div>
                <details class="wpacu-pm-page-direct-id">
                <summary><?php esc_html_e('Enter an ID directly', 'wp-asset-clean-up-pro'); ?></summary>
                <div class="wpacu-pm-page-id">
                    <label for="wpacu-pm-target-id"><?php esc_html_e('Or enter an ID', 'wp-asset-clean-up-pro'); ?>:</label>
                    <input id="wpacu-pm-target-id" name="wpacu_target_id" type="number" min="1" step="1" value="<?php echo esc_attr($selection['wpacu_target_id']); ?>">
                    <button type="submit" class="button"><?php esc_html_e('Manage plugins', 'wp-asset-clean-up-pro'); ?></button>
                </div>
                </details>
            <?php } ?>
        </form>
        <div class="wpacu-pm-page-selection-loading" data-wpacu-page-selection-loading hidden role="status" aria-live="polite">
            <img src="<?php echo esc_url(WPACU_PLUGIN_URL.'/assets/icons/loader-horizontal.svg'); ?>" width="120"
                 alt="<?php esc_attr_e('Loading Plugins Manager…', 'wp-asset-clean-up-pro'); ?>">
        </div>
        <?php } ?>
        <?php if ($context['error']) { ?>
            <p class="wpacu-pm-page-error" role="alert"><?php echo esc_html($context['error']); ?></p>
        <?php } elseif ($context['needs_selection'] && !$isSimplePicker) { ?>
            <p class="wpacu-pm-page-empty"><?php esc_html_e('Select an entry above to see its plugin rules.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } ?>
    </div>
    <?php } ?>
    <?php } elseif (!$context['valid']) { ?>
        <div class="wpacu-pm-page-error wpacu-pm-page-context-notice" role="note">
            <span class="dashicons dashicons-warning" aria-hidden="true"></span>
            <div>
                <?php if ($frontend && is_404()) { ?>
                    <p><strong><?php esc_html_e('This address displays a "Page not found" (404) page.', 'wp-asset-clean-up-pro'); ?></strong></p>
                    <p><?php esc_html_e('Some pages depend on a plugin to exist. For example, a product URL may work only while WooCommerce is loaded. If the plugin that provides a page is inactive or unloaded by a rule, an otherwise valid URL may return a 404.', 'wp-asset-clean-up-pro'); ?></p>
                    <p><?php esc_html_e('WordPress identifies 404 pages only after plugins have already loaded. Plugins Manager therefore cannot offer an "Unload on all 404 pages" rule or create a page-specific plugin rule here.', 'wp-asset-clean-up-pro'); ?></p>
                <?php } else { ?>
                    <p><?php echo esc_html($context['error']); ?></p>
                <?php } ?>
            </div>
        </div>
        <?php if ($frontend && is_404()) { ?>
            <p><?php esc_html_e('If this address should display content, check that the plugin it depends on is active and is not being unloaded for this URL.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } ?>
        <p><?php esc_html_e('You can still control which plugins load for a specific URL or URL pattern. Open Plugins Manager in the Dashboard, use the "By plugin" layout, expand the plugin you want to manage, and choose "If the request URI matches any of these rules".', 'wp-asset-clean-up-pro'); ?></p>
        <?php if ($frontend && is_404()) { ?>
            <p><?php esc_html_e('A URL rule applies whenever the address matches, even if that address later becomes a working page. It does not automatically apply to every 404 page.', 'wp-asset-clean-up-pro'); ?></p>
            <p><?php esc_html_e('If you only want to unload CSS or JavaScript on 404 pages, use the CSS/JS Manager tab above.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } ?>
        <p><a href="<?php echo esc_url(PluginsManagerPageView::url(array('wpacu_pm_view' => 'plugin'))); ?>"><?php esc_html_e('Open Plugins Manager in the Dashboard — By plugin', 'wp-asset-clean-up-pro'); ?></a></p>
    <?php } ?>
    <?php if ($context['valid'] || !empty($context['diagnostic_only'])) { ?>
    <?php if ($frontend && !empty($context['provider_unloaded'])) { ?>
        <div class="notice notice-warning"><p><?php esc_html_e('The post type or taxonomy for this URL is currently unavailable. You can still edit its saved plugin rules below to restore the plugin that provides it.', 'wp-asset-clean-up-pro'); ?></p></div>
    <?php } ?>
    <?php if ($embedded && isset($_GET['wpacu_plugins_updated'])) { ?>
        <div class="notice notice-success"><p><?php esc_html_e('Plugin rules updated. This page has been reloaded with the saved rules.', 'wp-asset-clean-up-pro'); ?></p></div>
    <?php } ?>
    <?php if ($embedded && !wpacuPluginsManagerIsEnabled()) { ?>
        <div class="notice notice-warning inline"><p><?php esc_html_e('Plugins Manager rules are paused in Settings. Changes are saved, but unload rules will apply only after you enable them again.', 'wp-asset-clean-up-pro'); ?></p></div>
    <?php } ?>
    <?php if (!$embedded && $tab === 'date') { ?>
        <p class="wpacu-pm-page-context"><?php echo esc_html($context['url']
            ? __('The URL below is the latest valid date archive found on this website. The plugin rules set here apply to all date archive pages.', 'wp-asset-clean-up-pro')
            : __('No valid date archive could be found because there are no published posts available. The plugin rules set here apply to all date archive pages.', 'wp-asset-clean-up-pro')); ?></p>
    <?php } ?>
    <?php if (!$embedded && $tab === '404_not_found') { ?>
        <p class="wpacu-pm-page-context"><?php esc_html_e("This page is reached when a request is not valid. The URL below is the same non-existing test URL used by the CSS/JS Manager for the theme's 404 template.", 'wp-asset-clean-up-pro'); ?></p>
    <?php } ?>
    <?php if (!$embedded && $tab === 'date' && $context['url']) {
        $archiveData               = array('label' => __('Date Archives', 'wp-asset-clean-up-pro'));
        $displayUrl                = $context['url'];
        $wpacuArchiveHeaderSection = 'context';
        include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/archive-context-header.php';
    } else {
    if ($frontend) {
        include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/plugins-author-context.php';
        include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/plugins-search-context.php';
        include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/plugins-taxonomy-context.php';
    }
    // Clean only the displayed link; preserve the request context used to edit rules.
    $summaryUrl = $frontend ? \WpAssetCleanUp\Misc::removeManagerQueryArgs($context['url']) : $context['url'];

    $wpacuPageSummary = array(
        'frontend' => $frontend,
        'is_homepage' => !empty($context['is_homepage']),
        'is_blog_page' => $frontend && is_home() && !is_front_page(),
        'compact' => true,
        'url' => $summaryUrl,
        'post_id' => $context['post_id'],
        'title' => $context['post_id'] ? get_the_title($context['post_id']) : $context['label'],
        'post_type' => $context['post_id'] ? ($context['post_type'] ?: get_post_type($context['post_id'])) : ''
    );
    include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/page-summary.php';
    }
    if ($frontend) {
        include WPACU_PLUGIN_DIR.'/templates/_common/asset-manager/page-template.php';
    }
    ?>
    <?php if (!$embedded && $context['url'] && !$pageExclusion) { ?>
        <div class="wpacu-pm-page-url-check" data-wpacu-page-url-check data-context="<?php echo esc_attr(json_encode($selection)); ?>" hidden role="status" aria-live="polite">
            <div data-redirect-warning hidden>
                <p><strong><?php esc_html_e('The selected page redirects to a different URL.', 'wp-asset-clean-up-pro'); ?></strong></p>
                <p><?php esc_html_e('Requested URL:', 'wp-asset-clean-up-pro'); ?><br><code data-redirect-requested></code></p>
                <p><?php esc_html_e('Redirected to:', 'wp-asset-clean-up-pro'); ?><br><code data-redirect-target></code></p>
                <p><?php if (!empty($context['diagnostic_only'])) {
                    esc_html_e('The test URL redirects instead of displaying the 404 template. The redirect destination is not treated as a 404 page.', 'wp-asset-clean-up-pro');
                } else {
                    esc_html_e('This check uses a public request without login cookies. Plugin rules remain tied to the selected context and their stated scopes; they are not moved to the redirect destination. Rules can also affect the plugin that performs the redirect.', 'wp-asset-clean-up-pro');
                } ?></p>
            </div>
            <p data-redirect-unverified hidden><?php esc_html_e('The selected URL could not be checked for redirects. This does not change the selected rule context.', 'wp-asset-clean-up-pro'); ?></p>
        </div>
    <?php } ?>
    <?php if ($pageExclusion) { ?>
        <div class="notice notice-warning inline" role="note">
            <p><strong><?php esc_html_e('Asset CleanUp Pro is disabled on this page.', 'wp-asset-clean-up-pro'); ?></strong></p>
            <?php if ($pageExclusion === 'is_set_in_page') { ?>
                <p><?php esc_html_e('To turn Asset CleanUp Pro back on for this page, uncheck “Do not load Asset CleanUp Pro on this page” and click “Save Changes”.', 'wp-asset-clean-up-pro'); ?></p>
            <?php } else { ?>
                <p><?php esc_html_e('A URL pattern in Settings disables Asset CleanUp Pro at this address. To use your plugin rules here, edit the matching pattern.', 'wp-asset-clean-up-pro'); ?></p>
                <p><a data-wpacu-page-exclusion="settings" href="<?php echo esc_url(admin_url('admin.php?page=' . WPACU_PLUGIN_ID . '_settings&wpacu_selected_tab_area=wpacu-setting-plugin-usage-settings&wpacu_selected_sub_tab_area=wpacu-plugin-usage-settings-no-load-on-specific-pages#wpacu-page-exclusions-level-1')); ?>"><?php esc_html_e('Review URL patterns', 'wp-asset-clean-up-pro'); ?></a></p>
            <?php } ?>
        </div>
    <?php } ?>
    <?php if (!empty($context['diagnostic_only'])) { ?>
        <div class="wpacu-pm-page-url-check">
            <p><?php esc_html_e('WordPress determines whether a request is a 404 only after plugins have loaded. Plugins Manager therefore cannot reliably unload plugins on all 404 pages. This tab checks the test URL; it does not create a 404 plugin rule.', 'wp-asset-clean-up-pro'); ?></p>
            <p><a href="<?php echo esc_url(admin_url('admin.php?page='.WPACU_PLUGIN_ID.'_assets_manager&wpacu_for=404_not_found')); ?>"><?php esc_html_e('Manage CSS/JS on 404 pages', 'wp-asset-clean-up-pro'); ?></a></p>
        </div>
    <?php } elseif (!$pageExclusion || $recoverPage) { ?>
    <?php
    $keepPluginsEnabled = $hasLoadingOption && \WpAssetCleanUpPro\Admin\PagePluginLoading::isEnabled((int)$context['post_id']);
    if ( ! $recoverPage && ($localLoadingOption || $keepPluginsEnabled) ) {
        $optionUrl = $localLoadingOption ? '#wpacu-disable-plugin-unloading' : PluginsManagerPageView::url($selection) . '#wpacu-pm-page-options';
        ?>
        <div class="wpacu-pm-page-loading-notice" role="status" <?php if ( ! $keepPluginsEnabled ) { echo 'hidden'; } ?>>
            <svg aria-hidden="true" focusable="false" width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M10.3 4.1 2.2 18.2A2 2 0 0 0 3.9 21h16.2a2 2 0 0 0 1.7-2.8L13.7 4.1a2 2 0 0 0-3.4 0Z M12 9v4"/>
                <circle cx="12" cy="17" r=".9" fill="currentColor" stroke="none"/>
            </svg>
            <div>
                <strong data-saved-heading><?php esc_html_e('Plugin unloading is disabled on this page.', 'wp-asset-clean-up-pro'); ?></strong>
                <strong data-pending-heading hidden><?php esc_html_e('Plugin unloading will be disabled on this page when you save.', 'wp-asset-clean-up-pro'); ?></strong>
                <p><?php
                    /* translators: %s is a link to Page Options. */
                    printf(esc_html__('You can still edit and save your rules. To apply them here, uncheck “Disable plugin unloading on this page” in %s and save.', 'wp-asset-clean-up-pro'),
                        '<a href="' . esc_url($optionUrl) . '">'
                        . '<svg aria-hidden="true" focusable="false" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="5" r="2"/><path d="M12 7v14M5 12H2a10 10 0 0 0 20 0h-3M2 12l3 3m17-3-3 3"/></svg> '
                        . esc_html__('Page Options', 'wp-asset-clean-up-pro') . '</a>');
                ?></p>
            </div>
        </div>
    <?php } ?>
    <?php if ( ! $recoverPage ) { ?>
    <p class="wpacu-pm-page-help"><?php esc_html_e('Select the plugins that are not needed. Choose page, bulk or conditional unload rules below; load exceptions take priority over any unload rule.', 'wp-asset-clean-up-pro'); ?>
        <?php if ($localLoadingOption) { ?><a href="#wpacu-pm-page-options"><?php esc_html_e('Page Options', 'wp-asset-clean-up-pro'); ?></a><?php } ?>
    </p>
    <?php if ($frontend) { ?>
        <div class="wpacu-pm-frontend-guidance">
            <p><?php esc_html_e('Not sure what to unload? Use Test Mode to try the rules with an administrator or Asset CleanUp manager account before applying them to visitors.', 'wp-asset-clean-up-pro'); ?></p>
            <p class="wpacu-pm-plugin-caution"><?php esc_html_e('Unloading a plugin stops all of its functionality on matching requests, including its CSS and JavaScript. Keep it loaded wherever its features or another plugin depend on it.', 'wp-asset-clean-up-pro'); ?></p>
            <p class="wpacu-pm-save-hint"><?php esc_html_e('* Changes take effect after saving.', 'wp-asset-clean-up-pro'); ?></p>
        </div>
    <?php } ?>
    <?php if (!$data['active_plugins']) { ?>
        <p class="wpacu-pm-page-empty"><?php esc_html_e('There are no active plugins available to manage.', 'wp-asset-clean-up-pro'); ?></p>
    <?php } } ?>
    <?php if ($showPluginRows) { ?>
    <div class="wpacu-pm-page-list-toolbar">
        <?php $wpacuPageListSettings = (new \WpAssetCleanUp\Settings())->getAll();
        $wpacuPageListLayout = isset($wpacuPageListSettings['plugins_manager_page_list_layout']) && $wpacuPageListSettings['plugins_manager_page_list_layout'] === 'by-unload-rules' ? 'by-unload-rules' : 'all'; ?>
        <label class="wpacu-pm-page-list-layout"><?php esc_html_e("Plugins’ List Layout", 'wp-asset-clean-up-pro'); ?>:
            <select data-wpacu-page-list-layout>
                <option value="all" <?php selected($wpacuPageListLayout, 'all'); ?>><?php esc_html_e('All plugins in one list', 'wp-asset-clean-up-pro'); ?></option>
                <option value="by-unload-rules" <?php selected($wpacuPageListLayout, 'by-unload-rules'); ?>><?php esc_html_e('Grouped by having at least one unload rule & no unload rules', 'wp-asset-clean-up-pro'); ?></option>
            </select>
            <small data-wpacu-page-list-status role="status" aria-live="polite"></small>
        </label>
        <label class="wpacu-pm-page-filter"><?php esc_html_e('Filter plugins', 'wp-asset-clean-up-pro'); ?>:<input type="search" data-wpacu-page-plugin-filter placeholder="<?php esc_attr_e('Plugin name or path…', 'wp-asset-clean-up-pro'); ?>"></label>
        <div class="wpacu-pm-page-expansion-actions" data-wpacu-page-expansion-actions hidden>
            <button type="button" class="wpacu_wp_button wpacu_wp_button_secondary" data-wpacu-page-expand-all>
                <img class="wpacu_ajax_loader" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" hidden>
                <span class="dashicons dashicons-editor-expand" aria-hidden="true"></span>
                <span><?php esc_html_e('Expand All', 'wp-asset-clean-up-pro'); ?></span>
            </button>
            <button type="button" class="wpacu_wp_button wpacu_wp_button_secondary" data-wpacu-page-contract-all>
                <img class="wpacu_ajax_loader" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" hidden>
                <span class="dashicons dashicons-editor-contract" aria-hidden="true"></span>
                <span><?php esc_html_e('Contract All', 'wp-asset-clean-up-pro'); ?></span>
            </button>
        </div>
        <p class="wpacu-pm-page-expansion-status" data-wpacu-page-expansion-status role="status" aria-live="polite"></p>
    </div>
    <?php } ?>
    <?php if ($showPluginRows || $localLoadingOption) { ?>
    <?php if ($editor) { ?>
    <div class="wpacu-pm-page-rules" data-native-editor="1">
    <?php } else { ?>
    <form method="post" action="<?php echo esc_url($embedded ? admin_url('admin-post.php') : PluginsManagerPageView::url($selection)); ?>" class="wpacu-pm-page-rules"<?php if ($frontend) { echo ' target="_top" id="wpacu-plugins-frontend-form"'; } ?>>
    <?php } ?>
        <?php wp_nonce_field('wpacu_plugin_manager_update', 'wpacu_plugin_manager_nonce', !$editor); ?>
        <?php if ($frontend) { ?>
            <input type="hidden" name="action" value="wpacu_plugins_frontend_update">
            <?php wp_nonce_field('wpacu_frontend_open_plugins', 'wpacu_frontend_open_nonce', false); ?>
            <input type="hidden" name="wpacu_plugins_frontend_return" value="<?php echo esc_url($data['frontend_return_url']); ?>">
        <?php } ?>
        <?php if ($editor) { ?>
            <input type="hidden" name="wpacu_plugins_native_editor" value="1">
            <input type="hidden" name="wpacu_editor_post_id" value="<?php echo (int)$data['editor_post_id']; ?>">
            <?php wp_nonce_field('wpacu_plugins_editor_'.(int)$data['editor_post_id'], 'wpacu_editor_nonce', false); ?>
        <?php } ?>
        <input type="hidden" name="wpacu_plugins_manager_submit" value="1">
        <input type="hidden" name="wpacu_plugins_manager_by_page" value="1">
        <?php foreach ($selection as $key=>$value) { ?>
            <input type="hidden" name="wpacu_page_context[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($value); ?>">
        <?php } ?>
        <?php if ($recoverPage) { ?><input type="hidden" name="wpacu_pm_recover_page" value="1"><?php } ?>
        <?php if ($showPluginRows) { ?>
        <div class="wpacu-pm-page-list">
        <?php foreach (array('with'=>__('Plugins with at least one unload rule', 'wp-asset-clean-up-pro'), 'without'=>__('Plugins without unload rules', 'wp-asset-clean-up-pro')) as $group=>$label) { ?>
            <details class="wpacu-pm-page-rule-group" data-wpacu-rule-group="<?php echo esc_attr($group); ?>" open hidden>
                <summary><?php echo esc_html($label); ?> <span data-wpacu-group-count></span></summary>
                <div data-wpacu-group-plugins></div>
            </details>
            <div class="wpacu-pm-page-empty-group" data-wpacu-group-empty hidden><span class="dashicons dashicons-info" aria-hidden="true"></span><span><?php echo $group === 'with'
                ? esc_html__('No plugins have unload rules for this page. All listed plugins are in the group without unload rules.', 'wp-asset-clean-up-pro')
                : esc_html__('No plugins are in the group without unload rules. All listed plugins have unload rules for this page.', 'wp-asset-clean-up-pro'); ?></span></div>
        <?php } ?>
        <?php
        $contractedPlugins = isset($data['plugins_contracted_list']) && is_array($data['plugins_contracted_list'])
            ? $data['plugins_contracted_list']
            : \WpAssetCleanUpPro\Admin\PluginsManagerAdminPro::getPluginsContractedList('manage_plugins_front');
        $rowNumber = 0;
        foreach ($data['active_plugins'] as $index=>$plugin) {
            $path=$plugin['path'];
            $contracted = $path !== $focusedPlugin && array_key_exists($path, $contractedPlugins);
            $rowClasses = ($rowNumber % 2 ? ' is-even' : '') . ($rowNumber === 0 ? ' is-first-row' : '') . ($contracted ? ' is-contracted' : '');
            $rowNumber++;
            $rule=isset($data['rules'][$path])?$data['rules'][$path]:array();
            $otherRules=PluginsManagerPageView::otherRules($rule,$context);
            $definitions=PluginsManagerPageRules::controls($context, $rule);
            // Only describe applicable rules that have no control in this card.
            $additionalRuleDetails=array_diff_key($otherRules, $definitions);
            $pluginDir=explode('/', $path)[0];
            $pluginRulesId='wpacu-pm-page-plugin-rules-'.md5($path);
            $hasOtherUnload=$hasOtherLoad=false;
            // Only a matching rule can affect this page's state. Rules for
            // other pages or unrelated archives must not reveal exceptions.
            foreach (array_keys($otherRules) as $status) {
                if (strpos($status, 'unload_') === 0 && !isset($definitions[$status])) { $hasOtherUnload=true; }
                if (strpos($status, 'load_') === 0 && !isset($definitions[$status])) { $hasOtherLoad=true; }
            }
            $otherRuleCounts = array('unload' => 0, 'load' => 0);
            foreach (array_keys($additionalRuleDetails) as $status) {
                $action = strpos($status, 'unload_') === 0 ? 'unload' : 'load';
                $otherRuleCounts[$action]++;
            }
            $pageRuleCounts = $otherRuleCounts;
            foreach ($definitions as $countKey => $countDefinition) {
                $selected = $countDefinition['kind'] === 'fixed'
                    ? PluginsManagerPageRules::isSelected($rule, $countKey, $countDefinition['values'])
                    : in_array($countKey, PluginsManagerPageRules::statuses($rule), true);
                if ($countDefinition['kind'] === 'taxonomies') {
                    $selected = $selected && !empty(array_intersect(
                        isset($rule[$countKey]['values']) ? (array)$rule[$countKey]['values'] : array(),
                        array_keys($countDefinition['choices'])
                    ));
                }
                if ($selected) { $pageRuleCounts[strpos($countKey, 'unload_') === 0 ? 'unload' : 'load']++; }
            }
            ?>
            <article class="wpacu-pm-page-plugin<?php echo esc_attr($rowClasses); ?>" data-other-unload-count="<?php echo (int)$otherRuleCounts['unload']; ?>" data-other-load-count="<?php echo (int)$otherRuleCounts['load']; ?>" data-has-unload-rules="<?php echo $pageRuleCounts['unload'] > 0 ? '1' : '0'; ?>" data-plugin-path="<?php echo esc_attr($path); ?>" data-other-unload="<?php echo $hasOtherUnload ? '1' : '0'; ?>" data-other-load="<?php echo $hasOtherLoad ? '1' : '0'; ?>" data-plugin-search="<?php echo esc_attr(strtolower(wp_strip_all_tags($plugin['title']).' '.$path)); ?>">
                <div class="wpacu-pm-page-plugin-title">
                    <span class="wpacu-pm-page-plugin-icon" aria-hidden="true">
                        <span class="dashicons dashicons-admin-plugins"></span>
                        <?php if (!empty($data['plugins_icons'][$pluginDir])) { ?>
                            <img width="44" height="44" alt="" src="<?php echo esc_url($data['plugins_icons'][$pluginDir]); ?>">
                        <?php } ?>
                    </span>
                    <div><div class="wpacu-pm-page-plugin-title-line"><h3><span class="wpacu-pm-page-plugin-name"><?php echo esc_html($plugin['title']); ?></span><?php if (!empty($plugin['version'])) { ?> <span class="wpacu-pm-plugin-version">v<?php echo esc_html($plugin['version']); ?></span><?php } ?></h3>
                        <?php $alwaysLoaded = $pageRuleCounts['unload'] === 0 && $pageRuleCounts['load'] === 0; ?>
                        <span class="wpacu-pm-page-always-loaded" data-wpacu-page-always-loaded<?php if (!$alwaysLoaded) { echo ' hidden'; } ?>><span class="wpacu-pm-page-loaded-dot" aria-hidden="true"></span><?php esc_html_e('Loaded', 'wp-asset-clean-up-pro'); ?></span>
                        <span class="wpacu-pm-page-count wpacu-pm-page-count--unload" data-wpacu-page-count="unload" data-count="<?php echo (int)$pageRuleCounts['unload']; ?>"
                              <?php if ($alwaysLoaded) { echo 'hidden'; } ?>
                              data-count-singular="<?php esc_attr_e('%d unload rule', 'wp-asset-clean-up-pro'); ?>" data-count-plural="<?php esc_attr_e('%d unload rules', 'wp-asset-clean-up-pro'); ?>"><?php echo esc_html(sprintf(_n('%d unload rule', '%d unload rules', $pageRuleCounts['unload'], 'wp-asset-clean-up-pro'), $pageRuleCounts['unload'])); ?></span>
                        <span class="wpacu-pm-page-count wpacu-pm-page-count--load" data-wpacu-page-count="load" data-count="<?php echo (int)$pageRuleCounts['load']; ?>"
                              <?php if ((int)$pageRuleCounts['load'] === 0) { echo 'hidden'; } ?>
                              data-count-singular="<?php esc_attr_e('%d exception', 'wp-asset-clean-up-pro'); ?>" data-count-plural="<?php esc_attr_e('%d exceptions', 'wp-asset-clean-up-pro'); ?>"><?php echo esc_html(sprintf(_n('%d exception', '%d exceptions', $pageRuleCounts['load'], 'wp-asset-clean-up-pro'), $pageRuleCounts['load'])); ?></span>
                        </div><code><?php echo esc_html($path); ?></code>
                        <?php if ($plugin['network_activated']) { ?><small><?php esc_html_e('Network activated', 'wp-asset-clean-up-pro'); ?></small><?php } ?>
                    </div>
                    <button type="button" class="wpacu_wp_button wpacu_wp_button_secondary wpacu-pm-page-plugin-toggle"
                            data-wpacu-page-plugin-toggle aria-expanded="<?php echo $contracted ? 'false' : 'true'; ?>" aria-controls="<?php echo esc_attr($pluginRulesId); ?>"
                            aria-label="<?php echo esc_attr(sprintf(__('Expand or contract rules for %s', 'wp-asset-clean-up-pro'), wp_strip_all_tags($plugin['title']))); ?>" hidden>
                        <img class="wpacu_ajax_loader" src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" alt="" hidden>
                        <span class="dashicons <?php echo $contracted ? 'dashicons-plus-alt2' : 'dashicons-minus'; ?>" aria-hidden="true"></span>
                    </button>
                </div>
                <div id="<?php echo esc_attr($pluginRulesId); ?>" class="wpacu-pm-page-plugin-body"<?php if ($contracted) { echo ' hidden'; } ?>>
                <fieldset class="wpacu-pm-page-rule-options" data-unload-options>
                    <legend class="screen-reader-text"><?php echo esc_html(sprintf(__('Rules for %s', 'wp-asset-clean-up-pro'), wp_strip_all_tags($plugin['title']))); ?></legend>
                    <?php foreach ($definitions as $key=>$definition) {
                        if (strpos($key, 'unload_') !== 0) { continue; }
                        include __DIR__.'/_by-page-rule.php';
                    } ?>
                </fieldset>
                <div class="wpacu-pm-page-exceptions-wrap">
                <details class="wpacu-pm-page-exceptions"<?php if ($pageRuleCounts['load'] > 0) { echo ' open'; } ?>>
                    <summary class="wpacu-pm-page-exceptions-toggle">
                        <span class="wpacu-pm-page-exceptions-copy">
                            <span class="wpacu-pm-page-exceptions-title-row">
                                <strong><?php esc_html_e('Load Exceptions', 'wp-asset-clean-up-pro'); ?></strong>
                                <span class="wpacu-pm-page-count wpacu-pm-page-count--load" data-wpacu-page-count="load"
                                      data-count-singular="<?php esc_attr_e('%d active exception', 'wp-asset-clean-up-pro'); ?>" data-count-plural="<?php esc_attr_e('%d active exceptions', 'wp-asset-clean-up-pro'); ?>"><?php echo esc_html(sprintf(_n('%d active exception', '%d active exceptions', $pageRuleCounts['load'], 'wp-asset-clean-up-pro'), $pageRuleCounts['load'])); ?></span>
                            </span>
                            <span class="wpacu-pm-page-exceptions-description"><?php esc_html_e('Optional overrides. A matching exception always loads the plugin when an unload rule also matches.', 'wp-asset-clean-up-pro'); ?></span>
                        </span>
                        <span class="dashicons dashicons-arrow-right-alt2" aria-hidden="true"></span>
                    </summary>
                    <div class="wpacu-pm-page-exceptions-content">
                    <fieldset class="wpacu-pm-page-rule-options">
                    <legend class="screen-reader-text"><?php esc_html_e('Load exception rules', 'wp-asset-clean-up-pro'); ?></legend>
                    <?php foreach ($definitions as $key=>$definition) {
                        if (strpos($key, 'load_') !== 0) { continue; }
                        include __DIR__.'/_by-page-rule.php';
                    } ?>
                    </fieldset>
                    </div>
                </details>
                </div>
                <?php if ($additionalRuleDetails) { ?>
                <div class="wpacu-pm-page-plugin-details">
                    <ul><?php foreach ($additionalRuleDetails as $explanation) { ?><li><?php echo esc_html($explanation); ?></li><?php } ?></ul>
                </div>
                <?php } ?>
                </div>
            </article>
        <?php } ?>
        </div>
        <p class="wpacu-pm-page-no-plugins" hidden><?php esc_html_e('No plugins match this filter.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } ?>
        <?php if ($localLoadingOption) { include __DIR__ . '/_page-options.php'; } ?>
        <?php if (!$editor) { ?>
        <div class="wpacu-pm-page-save"<?php if ($frontend) { echo ' id="wpacu-update-front-settings-area"'; } ?>>
            <div class="wpacu-save-actions">
                <button type="submit" class="button button-primary"><?php
                    if ($frontend) {
                        esc_html_e('Save Plugin Rules', 'wp-asset-clean-up-pro');
                    } else {
                        esc_html_e('Save Changes', 'wp-asset-clean-up-pro');
                    }
                ?></button>
                <span class="wpacu-frontend-save-spinner" data-wpacu-save-spinner hidden aria-hidden="true">
                    <img src="<?php echo esc_url(admin_url('images/spinner.gif')); ?>" width="20" height="20" alt="" />
                </span>
            </div>
            <div class="wpacu-save-summary" role="status" aria-live="polite">
                <span class="wpacu-save-dot" aria-hidden="true"></span>
                <span data-wpacu-page-save-status>(0) <?php esc_html_e('No unsaved changes', 'wp-asset-clean-up-pro'); ?></span>
            </div>
            <div class="wpacu-save-copy">
                <strong><?php esc_html_e("Don't forget to save changes", 'wp-asset-clean-up-pro'); ?></strong>
                <span><?php esc_html_e('Plugin unload and load rules are applied only after saving.', 'wp-asset-clean-up-pro'); ?></span>
            </div>
        </div>
        <?php } ?>
        <input type="hidden" name="wpacu_plugins_page_complete" value="1">
    <?php if ($editor) { ?></div><?php } else { ?></form><?php } ?>
    <?php } } } ?>
</section>
