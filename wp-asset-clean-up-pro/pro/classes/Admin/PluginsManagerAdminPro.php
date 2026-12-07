<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\MiscAdmin;
use WpAssetCleanUp\Admin\PluginsManagerAdmin;
use WpAssetCleanUp\Admin\SettingsAdmin;
use WpAssetCleanUp\Main;
use WpAssetCleanUp\Menu;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\Settings;

/**
 *
 */
class PluginsManagerAdminPro
{
    /**
     * Maximum number of public singular entries rendered directly in a Chosen field.
     * Above this limit, the existing Select2 AJAX modal is used instead.
     */
    const SINGULAR_POSTS_AJAX_THRESHOLD = 10;

    /**
     * Number of singular entries returned per Select2 AJAX request.
     */
    const SINGULAR_POSTS_AJAX_RESULTS_LIMIT = 20;

    /**
     *
     */
    const TAXONOMY_TERMS_AJAX_THRESHOLD = 10;

    /**
     *
     */
    const TAXONOMY_TERMS_AJAX_RESULTS_LIMIT = 20;

    /**
     * Maximum number of users rendered directly in the author archive Chosen field.
     * Above this limit, the Select2 AJAX modal is used instead.
     */
    const AUTHOR_ARCHIVES_AJAX_THRESHOLD = 10;

    /**
     * Number of users returned per Select2 AJAX request.
     */
    const AUTHOR_ARCHIVES_AJAX_RESULTS_LIMIT = 20;

    /**
     * Preserve the full-scope labels used by Pro plugin rules.
     *
     * @param array $archiveTypes
     *
     * @return array
     */
    public static function filterArchivePageTypes($archiveTypes)
    {
        return array_merge($archiveTypes, array(
            'search' => 'All search results pages',
            'author' => 'All author archive pages',
            'date'   => 'All date archive pages'
        ));
    }

    /**
     * Count configured, enabled unload conditions for active plugins in both locations.
     * Load exceptions take priority per request and do not cancel a global rule count.
     *
     * @return int
     */
    public static function getEnabledUnloadRuleCount()
    {
        $total = 0;
        $rules = PluginsManagerAdmin::getAllRules(true);

        $frontRuleFields = array(
            'unload_site_wide'          => '',
            'unload_home_page'          => '',
            'unload_logged_in'          => '',
            'unload_via_post'           => 'values',
            'unload_via_post_type'      => 'values',
            'unload_via_post_tax'       => 'values',
            'unload_via_post_tax_term'  => 'values',
            'unload_via_tax_term'       => 'values',
            'unload_via_tax'            => 'values',
            'unload_via_archive'        => 'values',
            'unload_via_author_archive' => 'values',
            'unload_via_regex'          => 'value',
            'unload_logged_in_via_role' => 'values',
        );
        $dashRuleFields = array(
            'unload_site_wide'          => '',
            'unload_via_regex'          => 'value',
            'unload_logged_in_via_role' => 'values',
        );

        foreach (array('plugins' => $frontRuleFields, 'plugins_dash' => $dashRuleFields) as $location => $ruleFields) {
            if ( empty($rules[$location]) || ! is_array($rules[$location]) ) {
                continue;
            }

            foreach ($rules[$location] as $pluginPath => $pluginData) {
                if ( ! is_array($pluginData) || empty($pluginData['status']) || ! wpacuIsPluginActive($pluginPath) ) {
                    continue;
                }

                // Use stored status, not Overview's display-only status for inactive selections.
                $status = (array)$pluginData['status'];

                foreach ($ruleFields as $ruleKey => $field) {
                    if ( ! in_array($ruleKey, $status, true) ) {
                        continue;
                    }

                    if ($field === '') {
                        $total++;
                        continue;
                    }

                    $value = isset($pluginData[$ruleKey][$field]) ? $pluginData[$ruleKey][$field] : null;

                    if ($field === 'value') {
                        if (is_string($value) && trim($value) !== '') {
                            $total++;
                        }

                        continue;
                    }

                    if ( ! is_array($value) ) {
                        continue;
                    }

                    foreach ($value as $selection) {
                        if ( is_scalar($selection) && ! empty($selection) && trim((string)$selection) !== '' ) {
                            // Multiple selected pages, terms or roles still form one condition.
                            $total++;
                            break;
                        }
                    }
                }
            }
        }

        return $total;
    }

    /**
     * @param $type
     *
     * @return mixed
     */
    public static function isPluginsManagerDisabled($type = 'front')
    {
        $currentValue = (int)(new SettingsAdmin())->getOption('plugins_manager_' . $type . '_disable');

        return $currentValue === 1;
    }

    /**
     * @param $wpacuSubPage
     *
     * @return array|mixed
     */
    public static function getPluginsContractedList($wpacuSubPage)
    {
        $optionToFetch     = WPACU_PLUGIN_ID . '_global_data';
        $globalKey         = 'plugin_row_contracted'; // Contracted or Expanded (default)

        $existingListEmpty = array($globalKey => array('front' => array(), 'dash' => array()));
        $existingListJson  = get_option($optionToFetch);

        $existingListData  = Main::instance()->existingList($existingListJson, $existingListEmpty);
        $existingList      = $existingListData['list'];

        $wpacuPluginsArea = ($wpacuSubPage === 'manage_plugins_front') ? 'front' : 'dash';

        if (isset($existingList[$globalKey][$wpacuPluginsArea])) {
            return $existingList[$globalKey][$wpacuPluginsArea];
        }

        return array();
    }

    /**
     * @param $data
     *
     * @return mixed
     */
    public static function filterPageData($data)
    {
        $data['rules'] = PluginsManagerAdmin::getAllRules(); // get all rules from the database (for either the frontend or dash view)

        $data['plugins_contracted_list'] = self::getPluginsContractedList($data['wpacu_sub_page']);
        $data['dormant_plugin_rules']    = self::getDormantPluginRulesSummary(
            $data['rules'],
            $data['active_plugins']
        );

        $data['mu_file_missing']  = false; // default
        $data['mu_file_rel_path'] = '/' . str_replace(Misc::getWpRootDirPathBasedOnPath(WPMU_PLUGIN_DIR), '', WPMU_PLUGIN_DIR)
            . '/' . PluginPro::$muPluginFileName;

        if ( ! is_file(WPMU_PLUGIN_DIR . '/' . PluginPro::$muPluginFileName) ) {
            $data['mu_file_missing'] = true; // alert the user in the "Plugins Manager" area
        }

        $postTypes               = get_post_types( array( 'public' => true ) );
        $data['post_types_list'] = MiscAdmin::filterPostTypesList($postTypes);

        global $wp_roles;
        $data['all_users_roles'] = $wp_roles->roles;

        $settingsClass = new Settings();
        $data['plugin_settings'] = $settingsClass->getAll();
        $data['plugins_manager_front_layout'] = PluginsManagerFrontLayout::getActiveLayoutData();
        $data['plugins_manager_front_layout_selector'] = PluginsManagerFrontLayout::getLayoutSelectorData();

        return $data;
    }

    /**
     * Summarises saved rules that cannot be edited in the current Plugins Manager
     * list because their plugin is inactive or is no longer installed.
     *
     * Only configurations with a non-empty status are counted, matching the
     * rules that are treated as active in the Overview.
     *
     * @param array $rules
     * @param array $activePlugins
     *
     * @return array
     */
    private static function getDormantPluginRulesSummary($rules, $activePlugins)
    {
        $summary = array(
            'total'         => 0,
            'inactive'      => 0,
            'not_installed' => 0
        );

        if (empty($rules) || ! is_array($rules)) {
            return $summary;
        }

        $activePluginPaths = array();

        foreach ((array)$activePlugins as $activePluginData) {
            if ( ! empty($activePluginData['path'])) {
                $activePluginPaths[$activePluginData['path']] = true;
            }
        }

        if ( ! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $allInstalledPlugins = get_plugins();

        foreach ($rules as $pluginPath => $pluginData) {
            if ( ! is_array($pluginData)) {
                continue;
            }

            // Asset CleanUp itself is never managed through this area.
            if (strpos($pluginPath, 'wp-asset-clean-up') !== false) {
                continue;
            }

            // Values without a status are retained data, but not active rules.
            if (empty($pluginData['status']) || isset($activePluginPaths[$pluginPath])) {
                continue;
            }

            $summary['total']++;

            if (isset($allInstalledPlugins[$pluginPath])) {
                $summary['inactive']++;
            } else {
                $summary['not_installed']++;
            }
        }

        return $summary;
    }

    /**
     * @param $ddKeyName
     * @param $enabled
     * @param $postTypesList
     * @param $currentPostTypes
     * @param $pluginPath
     */
    public static function buildPostTypesListDd($ddKeyName, $enabled, $postTypesList, $currentPostTypes, $pluginPath)
    {
        $settingsAdminClass = new SettingsAdmin();
        $inputStyle = Settings::getInputStyle($settingsAdminClass->getOption('input_style'));
        $enableChosenDd = $enabled && ! empty($currentPostTypes) && $inputStyle === 'enhanced';

        $ddList = array();

        // "WooCommerce" (or any other plugins that generates custom post types) creates the "product" page
        // It doesn't make sense to unload "WooCommerce" when a "WooCommerce" product page is visited
        // as that page would not exist anyway without WooCommerce (thus, hide it from the drop-down list)
        if ($pluginPath === 'woocommerce/woocommerce.php' && array_key_exists('product', $postTypesList)) {
            unset($postTypesList['product']);
        }

        if ($pluginPath === 'easy-digital-downloads/easy-digital-downloads.php' && array_key_exists('product', $postTypesList)) {
            unset($postTypesList['download']);
        }

        foreach ($postTypesList as $postTypeKey => $postTypeValue) {
            if (in_array($postTypeKey, array('post', 'page', 'attachment'))) {
                $ddList['WordPress (default singular pages)'][$postTypeKey] = $postTypeValue;
            } else {
                $ddList['Custom Post Types (singular pages)'][$postTypeKey] = $postTypeValue;
            }
        }
        ?>
        <select multiple="multiple"
                style="width: 100%;"
                data-placeholder="<?php esc_attr_e('Choose the post types', 'wp-asset-clean-up-pro'); ?>..."
                class="<?php if ( $enableChosenDd ) { ?>wpacu_chosen_select<?php } if ($inputStyle === 'enhanced') { echo ' wpacu_chosen_can_be_later_enabled '; } ?> wpacu_plugin_manage_via_post_type_dd wpacu_plugin_manage_<?php echo $ddKeyName; ?>"
                name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo $ddKeyName; ?>][values][]">
            <?php
            foreach ($ddList as $groupLabel => $groupPostTypesList) {
                echo '<optgroup label="'.esc_attr($groupLabel).'">';

                foreach ($groupPostTypesList as $postTypeKey => $postTypeValue) {
                    ?>
                    <option <?php if (in_array($postTypeKey, $currentPostTypes)) { echo 'selected="selected"'; } ?> value="<?php echo esc_attr($postTypeKey); ?>"><?php echo esc_html($postTypeValue); ?></option>
                    <?php
                }

                echo '</optgroup>';
            }
            ?>
        </select>
        <?php
    }


    /**
     * Whether the current interface preference requests browser-native controls.
     *
     * Cache this for the request because the picker builders are called repeatedly,
     * once for every applicable rule from every active plugin.
     *
     * @return bool
     */
    private static function useNativeBrowserControls()
    {
        static $useNativeControls = null;

        if ($useNativeControls !== null) {
            return $useNativeControls;
        }

        $settings = (new Settings())->getAll();
        $useNativeControls = ! Settings::useEnhancedInputs($settings);

        return $useNativeControls;
    }

    /**
     * Render a keyboard-friendly, browser-native AJAX picker.
     *
     * The selected values are submitted through ordinary hidden inputs using the
     * same field name as the Enhanced Chosen/Select2 controls. The search field,
     * results list, action buttons and selected-values list are all native HTML
     * controls/elements and do not depend on a modal, Chosen or Select2.
     *
     * @param string $ddKeyName
     * @param array  $selectedOptions
     * @param string $pluginPath
     * @param array  $args
     *
     * @return void
     */
    private static function buildNativeAjaxPicker($ddKeyName, $selectedOptions, $pluginPath, $args)
    {
        $defaults = array(
            'type'                    => 'items',
            'ajax_action'             => '',
            'ajax_nonce_action'       => '',
            'minimum_input_length'    => 1,
            'search_label'            => __('Search', 'wp-asset-clean-up-pro'),
            'search_placeholder'      => __('Start typing to search', 'wp-asset-clean-up-pro'),
            'description'             => '',
            'additional_descriptions' => array(),
            'results_label'           => __('Search results', 'wp-asset-clean-up-pro'),
            'add_button_label'        => __('Add selected', 'wp-asset-clean-up-pro'),
            'load_more_label'         => __('Load more results', 'wp-asset-clean-up-pro'),
            'selected_label'          => __('Selected items', 'wp-asset-clean-up-pro'),
            'empty_selected_message'  => __('No items are selected.', 'wp-asset-clean-up-pro'),
            'remove_button_label'     => __('Remove', 'wp-asset-clean-up-pro'),
            'remove_aria_template'    => __('Remove {label}', 'wp-asset-clean-up-pro'),
            'minimum_message'         => __('Start typing to search.', 'wp-asset-clean-up-pro'),
            'searching_message'       => __('Searching…', 'wp-asset-clean-up-pro'),
            'no_results_message'      => __('No matching results were found.', 'wp-asset-clean-up-pro'),
            'request_failed_message'  => __('The search could not be completed. Please try again.', 'wp-asset-clean-up-pro'),
            'results_one_message'     => __('1 result is available.', 'wp-asset-clean-up-pro'),
            'results_many_message'    => __('{count} results are available.', 'wp-asset-clean-up-pro'),
            'added_one_message'       => __('1 item was added.', 'wp-asset-clean-up-pro'),
            'added_many_message'      => __('{count} items were added.', 'wp-asset-clean-up-pro'),
            'duplicate_message'       => __('That item is already selected.', 'wp-asset-clean-up-pro'),
            'removed_message'         => __('Removed {label}.', 'wp-asset-clean-up-pro'),
            'unsaved_message'         => __('Do not forget to save the applied changes, using the button from the bottom of the page.', 'wp-asset-clean-up-pro')
        );
        $args = wp_parse_args($args, $defaults);

        $selectedOptions = is_array($selectedOptions) ? $selectedOptions : array();
        $minimumInputLength = max(1, (int)$args['minimum_input_length']);
        $pickerHash = md5($pluginPath . '|' . $ddKeyName . '|' . $args['type']);
        $pickerId = 'wpacu-native-picker-' . sanitize_html_class($args['type']) . '-' . $pickerHash;
        $searchId = $pickerId . '-search';
        $resultsId = $pickerId . '-results';
        $resultsLabelId = $pickerId . '-results-label';
        $selectedListId = $pickerId . '-selected-list';
        $selectedLabelId = $pickerId . '-selected-label';
        $descriptionId = $pickerId . '-description';
        $statusId = $pickerId . '-status';
        $emptyId = $pickerId . '-empty';
        $inputName = sprintf(
            'wpacu_plugins[%s][%s][values][]',
            $pluginPath,
            $ddKeyName
        );
        $describedByIds = array($descriptionId, $statusId);
        $additionalDescriptions = is_array($args['additional_descriptions'])
            ? array_values(array_filter($args['additional_descriptions']))
            : array();
        $additionalDescriptionIds = array();

        foreach ($additionalDescriptions as $descriptionIndex => $descriptionText) {
            $additionalDescriptionIds[] = $pickerId . '-additional-description-' . ($descriptionIndex + 1);
        }

        $describedByIds = array_merge($describedByIds, $additionalDescriptionIds);
        ?>
        <div id="<?php echo esc_attr($pickerId); ?>"
             class="wpacu-native-ajax-picker"
             data-wpacu-native-ajax-picker
             data-wpacu-ajax-action="<?php echo esc_attr($args['ajax_action']); ?>"
             data-wpacu-ajax-nonce="<?php echo esc_attr(wp_create_nonce($args['ajax_nonce_action'])); ?>"
             data-wpacu-minimum-input-length="<?php echo (int)$minimumInputLength; ?>"
             data-wpacu-input-name="<?php echo esc_attr($inputName); ?>"
             data-wpacu-remove-button-label="<?php echo esc_attr($args['remove_button_label']); ?>"
             data-wpacu-remove-aria-template="<?php echo esc_attr($args['remove_aria_template']); ?>"
             data-wpacu-message-minimum="<?php echo esc_attr($args['minimum_message']); ?>"
             data-wpacu-message-searching="<?php echo esc_attr($args['searching_message']); ?>"
             data-wpacu-message-no-results="<?php echo esc_attr($args['no_results_message']); ?>"
             data-wpacu-message-request-failed="<?php echo esc_attr($args['request_failed_message']); ?>"
             data-wpacu-message-results-one="<?php echo esc_attr($args['results_one_message']); ?>"
             data-wpacu-message-results-many="<?php echo esc_attr($args['results_many_message']); ?>"
             data-wpacu-message-added-one="<?php echo esc_attr($args['added_one_message']); ?>"
             data-wpacu-message-added-many="<?php echo esc_attr($args['added_many_message']); ?>"
             data-wpacu-message-duplicate="<?php echo esc_attr($args['duplicate_message']); ?>"
             data-wpacu-message-removed="<?php echo esc_attr($args['removed_message']); ?>">
            <div class="wpacu-native-ajax-picker__search">
                <label for="<?php echo esc_attr($searchId); ?>">
                    <strong><?php echo esc_html($args['search_label']); ?>:</strong>
                </label>
                <input id="<?php echo esc_attr($searchId); ?>"
                       class="regular-text wpacu-native-ajax-picker__search-input"
                       type="search"
                       autocomplete="off"
                       spellcheck="false"
                       placeholder="<?php echo esc_attr($args['search_placeholder']); ?>"
                       aria-controls="<?php echo esc_attr($resultsId); ?>"
                       aria-describedby="<?php echo esc_attr(implode(' ', $describedByIds)); ?>" />
            </div>

            <p id="<?php echo esc_attr($descriptionId); ?>" class="description wpacu-native-ajax-picker__description">
                <?php echo esc_html($args['description']); ?>
            </p>

            <?php foreach ($additionalDescriptions as $descriptionIndex => $descriptionText) { ?>
                <p id="<?php echo esc_attr($additionalDescriptionIds[$descriptionIndex]); ?>" class="description wpacu-native-ajax-picker__description">
                    <?php echo esc_html($descriptionText); ?>
                </p>
            <?php } ?>

            <div class="wpacu-native-ajax-picker__results-area">
                <label id="<?php echo esc_attr($resultsLabelId); ?>" for="<?php echo esc_attr($resultsId); ?>">
                    <strong><?php echo esc_html($args['results_label']); ?>:</strong>
                </label>
                <select id="<?php echo esc_attr($resultsId); ?>"
                        class="wpacu-native-ajax-picker__results"
                        size="7"
                        aria-labelledby="<?php echo esc_attr($resultsLabelId); ?>"
                        aria-describedby="<?php echo esc_attr($statusId); ?>"
                        disabled="disabled"></select>
                <div class="wpacu-native-ajax-picker__actions">
                    <button type="button"
                            class="button button-secondary"
                            data-wpacu-native-picker-add
                            disabled="disabled">
                        <?php echo esc_html($args['add_button_label']); ?>
                    </button>
                    <button type="button"
                            class="button"
                            data-wpacu-native-picker-load-more
                            hidden="hidden">
                        <?php echo esc_html($args['load_more_label']); ?>
                    </button>
                </div>
            </div>

            <div class="wpacu-native-ajax-picker__selected-area">
                <p id="<?php echo esc_attr($selectedLabelId); ?>" class="wpacu-native-ajax-picker__selected-heading">
                    <strong><?php echo esc_html($args['selected_label']); ?></strong>
                    (<span data-wpacu-native-picker-selected-count><?php echo (int)count($selectedOptions); ?></span>)
                </p>
                <ul id="<?php echo esc_attr($selectedListId); ?>"
                    class="wpacu-native-ajax-picker__selected-list"
                    data-wpacu-native-picker-selected-list
                    aria-labelledby="<?php echo esc_attr($selectedLabelId); ?>">
                    <?php foreach ($selectedOptions as $selectedId => $optionData) { ?>
                        <?php
                        $selectedId = (int)$selectedId;
                        $optionLabel = isset($optionData['option_label']) ? $optionData['option_label'] : '';
                        $displayLabel = isset($optionData['display_label']) ? $optionData['display_label'] : $optionLabel;
                        ?>
                        <li data-wpacu-native-picker-selected-item data-wpacu-value="<?php echo esc_attr($selectedId); ?>" data-wpacu-taxonomy="<?php echo isset($optionData['taxonomy']) ? esc_attr($optionData['taxonomy']) : ''; ?>">
                            <span class="wpacu-native-ajax-picker__selected-text" title="<?php echo esc_attr($optionLabel); ?>">
                                <?php echo esc_html($displayLabel); ?>
                            </span>
                            <button type="button"
                                    class="button-link-delete wpacu-native-ajax-picker__remove"
                                    data-wpacu-native-picker-remove
                                    aria-label="<?php echo esc_attr(str_replace('{label}', $displayLabel, $args['remove_aria_template'])); ?>">
                                <?php echo esc_html($args['remove_button_label']); ?>
                            </button>
                            <input type="hidden"
                                   name="<?php echo esc_attr($inputName); ?>"
                                   value="<?php echo esc_attr($selectedId); ?>" />
                        </li>
                    <?php } ?>
                </ul>
                <p id="<?php echo esc_attr($emptyId); ?>"
                   class="description wpacu-native-ajax-picker__empty<?php if ( ! empty($selectedOptions)) { echo ' wpacu_hide'; } ?>"
                   data-wpacu-native-picker-empty>
                    <?php echo esc_html($args['empty_selected_message']); ?>
                </p>
            </div>

            <p id="<?php echo esc_attr($statusId); ?>"
               class="wpacu-native-ajax-picker__status"
               data-wpacu-native-picker-status
               role="status"
               aria-live="polite"
               aria-atomic="true">
                <?php echo esc_html($args['minimum_message']); ?>
            </p>

            <p class="wpacu-native-ajax-picker__unsaved wpacu-singular-posts-unsaved wpacu_hide"
               data-wpacu-native-picker-unsaved
               role="status">
                <span aria-hidden="true">●</span>
                <em><?php echo esc_html($args['unsaved_message']); ?></em>
            </p>
        </div>
        <?php
    }

    /**
     * Render the selector for exact singular entries.
     *
     * A direct Chosen field is used while the total number of eligible entries is within
     * the configured threshold. Larger sites keep the existing Select2 AJAX modal.
     */
    public static function buildSingularPostsListDd($ddKeyName, $currentPostIds, $pluginPath)
    {
        $currentPostIds = array_values(array_unique(array_filter(array_map('absint', (array)$currentPostIds))));

        if (self::useNativeBrowserControls()) {
            self::buildNativeAjaxPicker(
                $ddKeyName,
                self::getSelectedSingularPostOptions($currentPostIds),
                $pluginPath,
                array(
                    'type'                    => 'singular-posts',
                    'ajax_action'             => WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager',
                    'ajax_nonce_action'       => WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager',
                    'minimum_input_length'    => 2,
                    'search_label'            => __('Search singular pages', 'wp-asset-clean-up-pro'),
                    'search_placeholder'      => __('Search posts, pages and custom post type entries', 'wp-asset-clean-up-pro'),
                    'description'             => __('Type at least two characters. Results are loaded in batches; the full post list is never added to the page.', 'wp-asset-clean-up-pro'),
                    'additional_descriptions' => array(
                        __('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations, matching the CSS/JS Manager behaviour.', 'wp-asset-clean-up-pro')
                    ),
                    'results_label'           => __('Matching singular pages', 'wp-asset-clean-up-pro'),
                    'add_button_label'        => __('Add selected page', 'wp-asset-clean-up-pro'),
                    'selected_label'          => __('Selected singular pages', 'wp-asset-clean-up-pro'),
                    'empty_selected_message'  => __('No singular pages are selected.', 'wp-asset-clean-up-pro'),
                    'minimum_message'         => __('Type at least two characters to search for singular pages.', 'wp-asset-clean-up-pro'),
                    'searching_message'       => __('Searching singular pages…', 'wp-asset-clean-up-pro'),
                    'no_results_message'      => __('No matching singular pages were found.', 'wp-asset-clean-up-pro'),
                    'added_one_message'       => __('1 singular page was added.', 'wp-asset-clean-up-pro'),
                    'added_many_message'      => __('{count} singular pages were added.', 'wp-asset-clean-up-pro')
                )
            );
            return;
        }

        if ( ! self::shouldUseAjaxForSingularPosts()) {
            self::buildSingularPostsChosenListDd($ddKeyName, $currentPostIds, $pluginPath);
            return;
        }

        $selectedOptions = self::getSelectedSingularPostOptions($currentPostIds);
        $modalId = 'wpacu-singular-posts-modal-' . md5($pluginPath . '|' . $ddKeyName);
        ?>
        <div class="wpacu-singular-posts-summary" data-wpacu-singular-summary>
            <ul class="wpacu-singular-posts-summary-list">
                <?php
                $shown = 0;
                foreach ($selectedOptions as $postId => $optionData) {
                    if ($shown >= 3) {
                        break;
                    }
                    ?>
                    <li title="<?php echo esc_attr($optionData['option_label']); ?>"><?php echo esc_html($optionData['display_label']); ?></li>
                    <?php
                    $shown++;
                }
                ?>
            </ul>
            <?php $moreCount = max(0, count($selectedOptions) - 3); ?>
            <button type="button"
                    class="button-link wpacu-singular-posts-more <?php if ($moreCount < 1) { echo 'wpacu_hide'; } ?>"
                    data-wpacu-open-singular-modal="#<?php echo esc_attr($modalId); ?>"
                    aria-haspopup="dialog"
                    aria-controls="<?php echo esc_attr($modalId); ?>"
                    aria-expanded="false">
                + <span data-wpacu-more-count><?php echo (int)$moreCount; ?></span> <?php esc_html_e('more...', 'wp-asset-clean-up-pro'); ?>
            </button>
            <div>
                <button type="button"
                        class="button button-secondary wpacu-singular-posts-edit"
                        data-wpacu-open-singular-modal="#<?php echo esc_attr($modalId); ?>"
                        aria-haspopup="dialog"
                        aria-controls="<?php echo esc_attr($modalId); ?>"
                        aria-expanded="false">
                    <?php echo empty($selectedOptions) ? esc_html__('Choose singular pages', 'wp-asset-clean-up-pro') : esc_html__('Edit selected pages', 'wp-asset-clean-up-pro'); ?>
                </button>
                <span class="wpacu-singular-posts-unsaved wpacu_hide" data-wpacu-singular-unsaved>
                    <span aria-hidden="true">●</span>
                    <em><?php esc_html_e('Do not forget to save the applied changes, using the button from the bottom of the page.', 'wp-asset-clean-up-pro'); ?></em>
                </span>
            </div>
        </div>

        <div id="<?php echo esc_attr($modalId); ?>" class="wpacu-singular-posts-modal wpacu_hide" aria-hidden="true">
            <div class="wpacu-singular-posts-modal-backdrop" data-wpacu-cancel-singular-modal aria-hidden="true"></div>
            <div class="wpacu-singular-posts-modal-dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="<?php echo esc_attr($modalId); ?>-title"
                 aria-describedby="<?php echo esc_attr($modalId); ?>-description"
                 tabindex="-1">
                <div class="wpacu-singular-posts-modal-header">
                    <h2 id="<?php echo esc_attr($modalId); ?>-title"><?php esc_html_e('Select singular pages', 'wp-asset-clean-up-pro'); ?></h2>
                    <p id="<?php echo esc_attr($modalId); ?>-description"><?php esc_html_e('This applies to individual posts, pages, attachments, products and other public custom post type entries.', 'wp-asset-clean-up-pro'); ?></p>
                    <button type="button" class="button-link wpacu-singular-posts-modal-close" aria-label="<?php esc_attr_e('Close', 'wp-asset-clean-up-pro'); ?>" data-wpacu-cancel-singular-modal>&times;</button>
                </div>
                <div class="wpacu-singular-posts-modal-body">
                    <select multiple="multiple"
                            style="width: 100%;"
                            data-placeholder="<?php esc_attr_e('Search posts, pages and custom post type entries', 'wp-asset-clean-up-pro'); ?>..."
                            data-wpacu-ajax-action="<?php echo esc_attr(WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager'); ?>"
                            data-wpacu-ajax-nonce="<?php echo esc_attr(wp_create_nonce(WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager')); ?>"
                            data-wpacu-minimum-input-length="2"
                            class="wpacu_select2_ajax_singular_posts wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                            name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
                        <?php foreach ($selectedOptions as $postId => $optionData) { ?>
                            <option value="<?php echo esc_attr($postId); ?>" data-wpacu-selection-text="<?php echo esc_attr($optionData['display_label']); ?>" selected="selected"><?php echo esc_html($optionData['option_label']); ?></option>
                        <?php } ?>
                    </select>
                    <p class="description"><?php esc_html_e('Type at least two characters. Results are loaded in batches; the full post list is never added to the page.', 'wp-asset-clean-up-pro'); ?></p>
                    <p class="description"><?php esc_html_e('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations, matching the CSS/JS Manager behaviour.', 'wp-asset-clean-up-pro'); ?></p>
                </div>
                <div class="wpacu-singular-posts-modal-footer">
                    <button type="button" class="button" data-wpacu-cancel-singular-modal><?php esc_html_e('Cancel', 'wp-asset-clean-up-pro'); ?></button>
                    <button type="button" class="button button-primary" data-wpacu-apply-singular-modal><?php esc_html_e('Use Selected Pages', 'wp-asset-clean-up-pro'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Render all eligible singular entries directly in a Chosen multi-select.
     * This method is only used while the total number of entries is within the threshold.
     *
     * @param string $ddKeyName
     * @param array  $currentPostIds
     * @param string $pluginPath
     *
     * @return void
     */
    private static function buildSingularPostsChosenListDd($ddKeyName, $currentPostIds, $pluginPath)
    {
        $postGroups = self::generatePublicSingularPostsListForDd();
        ?>
        <select multiple="multiple"
                style="width: 100%;"
                data-placeholder="<?php esc_attr_e('Choose singular pages', 'wp-asset-clean-up-pro'); ?>..."
                class="wpacu_chosen_singular_posts wpacu_chosen_compact_selections wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
            <?php foreach ($postGroups as $postType => $postGroup) { ?>
                <optgroup label="<?php echo esc_attr($postGroup['label']); ?>" data-wpacu-post-type="<?php echo esc_attr($postType); ?>">
                    <?php foreach ($postGroup['posts'] as $postId => $postData) { ?>
                        <option value="<?php echo esc_attr($postId); ?>"
                                data-wpacu-selection-text="<?php echo esc_attr($postData['display_label']); ?>"
                            <?php selected(in_array((int)$postId, $currentPostIds, true)); ?>>
                            <?php echo esc_html($postData['option_label']); ?>
                        </option>
                    <?php } ?>
                </optgroup>
            <?php } ?>
        </select>
        <p class="description"><?php esc_html_e('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations, matching the CSS/JS Manager behaviour.', 'wp-asset-clean-up-pro'); ?></p>
        <?php
    }

    /**
     * Build the grouped singular-entry list used by the direct Chosen field.
     *
     * @return array
     */
    private static function generatePublicSingularPostsListForDd()
    {
        static $groups = null;

        if ($groups !== null) {
            return $groups;
        }

        if (self::shouldUseAjaxForSingularPosts()) {
            $groups = array();
            return $groups;
        }

        $groups = array();
        $postTypes = self::getPublicPostTypeObjectsForSingularRules();
        $postTypeKeys = array_keys($postTypes);

        if (empty($postTypeKeys)) {
            return $groups;
        }

        $posts = get_posts(array(
            'post_type'              => $postTypeKeys,
            'post_status'            => self::getSingularPostStatusesForRules(),
            'posts_per_page'         => -1,
            'orderby'                => 'title',
            'order'                  => 'ASC',
            'ignore_sticky_posts'    => true,
            'suppress_filters'       => false,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));

        foreach ($posts as $post) {
            if ( ! isset($postTypes[$post->post_type])) {
                continue;
            }

            $postTypeObject = $postTypes[$post->post_type];

            if ( ! isset($groups[$post->post_type])) {
                $groups[$post->post_type] = array(
                    'label' => self::getSingularPostTypeLabel($postTypeObject, false),
                    'posts' => array()
                );
            }

            $groups[$post->post_type]['posts'][(int)$post->ID] = self::prepareSingularPostOptionData(
                $post,
                $postTypeObject
            );
        }

        self::sortSingularPostTypeGroups($groups);

        return $groups;
    }

    /**
     * Determine whether singular entries should use the Select2 AJAX modal.
     *
     * The threshold query and the direct Chosen query intentionally use the same post types,
     * statuses and filter behaviour so the switch happens at the number of entries that would
     * actually be rendered in the field.
     *
     * @return bool
     */
    public static function shouldUseAjaxForSingularPosts()
    {
        static $useAjax = null;

        if ($useAjax !== null) {
            return $useAjax;
        }

        $postTypeKeys = array_keys(self::getPublicPostTypeObjectsForSingularRules());
        $threshold = max(1, (int)apply_filters(
            'wpacu_plugins_manager_singular_posts_ajax_threshold',
            self::SINGULAR_POSTS_AJAX_THRESHOLD
        ));

        if (empty($postTypeKeys)) {
            $useAjax = false;
            return $useAjax;
        }

        $postIds = get_posts(array(
            'post_type'              => $postTypeKeys,
            'post_status'            => self::getSingularPostStatusesForRules(),
            'posts_per_page'         => $threshold + 1,
            'fields'                 => 'ids',
            'orderby'                => 'none',
            'ignore_sticky_posts'    => true,
            'suppress_filters'       => false,
            'no_found_rows'          => true,
            'cache_results'          => false,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));

        // Prefer the scalable AJAX mode if another plugin unexpectedly interferes with the query.
        if ( ! is_array($postIds)) {
            $useAjax = true;
            return $useAjax;
        }

        $useAjax = count($postIds) > $threshold;

        return $useAjax;
    }

    /**
     * @return array
     */
    private static function getPublicPostTypeObjectsForSingularRules()
    {
        static $postTypes = null;

        if ($postTypes === null) {
            $postTypes = get_post_types(array('public' => true), 'objects');
        }

        return is_array($postTypes) ? $postTypes : array();
    }

    /**
     * @return array
     */
    private static function getSingularPostStatusesForRules()
    {
        return array('publish', 'private', 'inherit');
    }

    /**
     * @param object $postTypeObject
     * @param bool   $singular
     *
     * @return string
     */
    private static function getSingularPostTypeLabel($postTypeObject, $singular = true)
    {
        if ($singular && ! empty($postTypeObject->labels->singular_name)) {
            return $postTypeObject->labels->singular_name;
        }

        if ( ! $singular && ! empty($postTypeObject->labels->name)) {
            return $postTypeObject->labels->name;
        }

        if ( ! empty($postTypeObject->label)) {
            return $postTypeObject->label;
        }

        return ! empty($postTypeObject->name) ? $postTypeObject->name : '';
    }

    /**
     * @param object $post
     * @param object $postTypeObject
     * @param bool   $includePostTypeInOptionLabel
     *
     * @return array
     */
    private static function prepareSingularPostOptionData($post, $postTypeObject, $includePostTypeInOptionLabel = false)
    {
        $title = get_the_title($post);
        $title = $title !== '' ? $title : __('(no title)', 'wp-asset-clean-up-pro');
        $postTypeLabel = self::getSingularPostTypeLabel($postTypeObject);
        $optionLabel = $includePostTypeInOptionLabel
            ? sprintf('%s — %s — ID: %d', $title, $postTypeLabel, $post->ID)
            : sprintf('%s — ID: %d', $title, $post->ID);

        return array(
            'option_label'  => $optionLabel,
            'display_label' => sprintf('%s — %s', $title, $postTypeLabel)
        );
    }

    /**
     * @param array $groups
     *
     * @return void
     */
    private static function sortSingularPostTypeGroups(&$groups)
    {
        uksort($groups, static function ($postTypeA, $postTypeB) use ($groups) {
            $priority = array(
                'page'       => 0,
                'post'       => 1,
                'attachment' => 2
            );

            $priorityA = isset($priority[$postTypeA]) ? $priority[$postTypeA] : 10;
            $priorityB = isset($priority[$postTypeB]) ? $priority[$postTypeB] : 10;

            if ($priorityA !== $priorityB) {
                return ($priorityA < $priorityB) ? -1 : 1;
            }

            return strnatcasecmp($groups[$postTypeA]['label'], $groups[$postTypeB]['label']);
        });
    }

    public static function getSelectedSingularPostOptions($postIds)
    {
        if (empty($postIds)) {
            return array();
        }

        $postTypes = self::getPublicPostTypeObjectsForSingularRules();
        $publicPostTypes = array_keys($postTypes);

        if (empty($publicPostTypes)) {
            return array();
        }

        $posts = get_posts(array(
            'post__in'               => $postIds,
            'post_type'              => $publicPostTypes,
            'post_status'            => self::getSingularPostStatusesForRules(),
            'posts_per_page'         => count($postIds),
            'orderby'                => 'post__in',
            'suppress_filters'        => true,
            'no_found_rows'          => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false,
        ));
        $options = array();

        foreach ($posts as $post) {
            if ( ! isset($postTypes[$post->post_type])) {
                continue;
            }

            $options[(int)$post->ID] = self::prepareSingularPostOptionData(
                $post,
                $postTypes[$post->post_type],
                true
            );
        }

        return $options;
    }

    public static function ajaxSearchSingularPosts()
    {
        check_ajax_referer(WPACU_PLUGIN_ID . '_search_singular_posts_for_plugins_manager', 'wpacu_security');

        if ( ! PluginsManagerAdmin::currentUserCanViewManager() ) {
            wp_send_json_error(array('message' => __('You are not allowed to perform this action.', 'wp-asset-clean-up-pro')), 403);
        }

        global $wpdb;
        $keyword = isset($_GET['keyword']) ? sanitize_text_field(wp_unslash($_GET['keyword'])) : '';
        $page = isset($_GET['page_number']) ? max(1, absint($_GET['page_number'])) : 1;

        if ((function_exists('mb_strlen') ? mb_strlen($keyword) : strlen($keyword)) < 2) {
            wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
        }

        $postTypes = self::getPublicPostTypeObjectsForSingularRules();
        $postTypeKeys = array_keys($postTypes);

        if (empty($postTypeKeys)) {
            wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
        }

        $limit = max(1, (int)apply_filters(
            'wpacu_plugins_manager_singular_posts_ajax_results_limit',
            self::SINGULAR_POSTS_AJAX_RESULTS_LIMIT
        ));
        $offset = ($page - 1) * $limit;
        $typePlaceholders = implode(', ', array_fill(0, count($postTypeKeys), '%s'));
        $like = '%' . $wpdb->esc_like($keyword) . '%';
        $whereSearch = '(post_title LIKE %s OR post_name LIKE %s)';
        $args = array_merge($postTypeKeys, array($like, $like));

        if (ctype_digit($keyword)) {
            $whereSearch = '(ID = %d OR post_title LIKE %s OR post_name LIKE %s)';
            $args = array_merge($postTypeKeys, array((int)$keyword, $like, $like));
        }

        $args[] = $limit + 1;
        $args[] = $offset;
        $sql = "SELECT ID, post_title, post_type, post_status FROM {$wpdb->posts}
                WHERE post_type IN ({$typePlaceholders})
                  AND post_status IN ('publish', 'private', 'inherit')
                  AND {$whereSearch}
                ORDER BY post_type ASC, post_title ASC, ID DESC
                LIMIT %d OFFSET %d";
        $rows = $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);
        $hasMore = count($rows) > $limit;
        if ($hasMore) { array_pop($rows); }

        $groups = array();
        foreach ($rows as $row) {
            $postType = $row['post_type'];
            $groupLabel = isset($postTypes[$postType]->labels->name) ? $postTypes[$postType]->labels->name : $postType;
            if ( ! isset($groups[$postType])) {
                $groups[$postType] = array('text' => $groupLabel, 'children' => array());
            }
            $title = trim((string)$row['post_title']);
            $title = $title !== '' ? $title : __('(no title)', 'wp-asset-clean-up-pro');
            $label = sprintf('%s — ID: %d', $title, (int)$row['ID']);
            $groups[$postType]['children'][] = array(
                'id' => (string)$row['ID'],
                'text' => $label,
                'selection_text' => sprintf('%s — %s', $title, $groupLabel),
            );
        }

        wp_send_json(array('results' => array_values($groups), 'pagination' => array('more' => $hasMore)));
    }


    /**
     * Render the selector for individual author archive pages.
     *
     * A direct Chosen field is used for small user lists. Larger sites use a
     * Select2 AJAX modal so the full user list is not repeated for every plugin.
     *
     * @param string $ddKeyName
     * @param array  $currentUserIds
     * @param string $pluginPath
     *
     * @return void
     */
    public static function buildAuthorArchivesListDd($ddKeyName, $currentUserIds, $pluginPath)
    {
        $currentUserIds = array_values(array_unique(array_filter(array_map('absint', (array)$currentUserIds))));

        if (self::useNativeBrowserControls()) {
            self::buildNativeAjaxPicker(
                $ddKeyName,
                self::getSelectedAuthorArchiveOptions($currentUserIds),
                $pluginPath,
                array(
                    'type'                   => 'author-archives',
                    'ajax_action'            => WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager',
                    'ajax_nonce_action'      => WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager',
                    'minimum_input_length'   => 1,
                    'search_label'           => __('Search author archive pages', 'wp-asset-clean-up-pro'),
                    'search_placeholder'     => __('Search authors by name, username, email or user ID', 'wp-asset-clean-up-pro'),
                    'description'            => __('Type at least one character or a user ID. Results are loaded in batches; the full user list is never added to the page.', 'wp-asset-clean-up-pro'),
                    'results_label'          => __('Matching authors', 'wp-asset-clean-up-pro'),
                    'add_button_label'       => __('Add selected author', 'wp-asset-clean-up-pro'),
                    'selected_label'         => __('Selected author archives', 'wp-asset-clean-up-pro'),
                    'empty_selected_message' => __('No author archive pages are selected.', 'wp-asset-clean-up-pro'),
                    'minimum_message'        => __('Type at least one character or a user ID to search for authors.', 'wp-asset-clean-up-pro'),
                    'searching_message'      => __('Searching authors…', 'wp-asset-clean-up-pro'),
                    'no_results_message'     => __('No matching authors were found.', 'wp-asset-clean-up-pro'),
                    'added_one_message'      => __('1 author archive was added.', 'wp-asset-clean-up-pro'),
                    'added_many_message'     => __('{count} author archives were added.', 'wp-asset-clean-up-pro')
                )
            );
            return;
        }

        if ( ! self::shouldUseAjaxForAuthorArchives()) {
            $options = self::getAuthorArchiveOptionsForDd($currentUserIds);
            ?>
            <select multiple="multiple"
                    style="width: 100%;"
                    data-placeholder="<?php esc_attr_e('Choose author archive pages', 'wp-asset-clean-up-pro'); ?>..."
                    class="wpacu_chosen_author_archives wpacu_chosen_compact_selections wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                    name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
                <?php foreach ($options as $userId => $optionData) { ?>
                    <option value="<?php echo esc_attr($userId); ?>"
                            data-wpacu-selection-text="<?php echo esc_attr($optionData['display_label']); ?>"
                        <?php selected(in_array((int)$userId, $currentUserIds, true)); ?>>
                        <?php echo esc_html($optionData['option_label']); ?>
                    </option>
                <?php } ?>
            </select>
            <?php
            return;
        }

        $selectedOptions = self::getSelectedAuthorArchiveOptions($currentUserIds);
        $modalId = 'wpacu-author-archives-modal-' . md5($pluginPath . '|' . $ddKeyName);
        ?>
        <div class="wpacu-author-archives-summary" data-wpacu-author-archives-summary>
            <ul class="wpacu-singular-posts-summary-list wpacu-author-archives-summary-list">
                <?php
                $shown = 0;
                foreach ($selectedOptions as $userId => $optionData) {
                    if ($shown >= 3) {
                        break;
                    }
                    ?>
                    <li title="<?php echo esc_attr($optionData['option_label']); ?>"><?php echo esc_html($optionData['display_label']); ?></li>
                    <?php
                    $shown++;
                }
                ?>
            </ul>
            <?php $moreCount = max(0, count($selectedOptions) - 3); ?>
            <button type="button"
                    class="button-link wpacu-singular-posts-more wpacu-author-archives-more <?php if ($moreCount < 1) { echo 'wpacu_hide'; } ?>"
                    data-wpacu-open-author-archives-modal="#<?php echo esc_attr($modalId); ?>"
                    aria-haspopup="dialog"
                    aria-controls="<?php echo esc_attr($modalId); ?>"
                    aria-expanded="false">
                + <span data-wpacu-author-archives-more-count><?php echo (int)$moreCount; ?></span> <?php esc_html_e('more...', 'wp-asset-clean-up-pro'); ?>
            </button>
            <div>
                <button type="button"
                        class="button button-secondary wpacu-singular-posts-edit wpacu-author-archives-edit"
                        data-wpacu-open-author-archives-modal="#<?php echo esc_attr($modalId); ?>"
                        aria-haspopup="dialog"
                        aria-controls="<?php echo esc_attr($modalId); ?>"
                        aria-expanded="false">
                    <?php echo empty($selectedOptions) ? esc_html__('Choose authors', 'wp-asset-clean-up-pro') : esc_html__('Edit selected authors', 'wp-asset-clean-up-pro'); ?>
                </button>
                <span class="wpacu-singular-posts-unsaved wpacu-author-archives-unsaved wpacu_hide" data-wpacu-author-archives-unsaved>
                    <span aria-hidden="true">●</span>
                    <em><?php esc_html_e('Do not forget to save the applied changes, using the button from the bottom of the page.', 'wp-asset-clean-up-pro'); ?></em>
                </span>
            </div>
        </div>

        <div id="<?php echo esc_attr($modalId); ?>" class="wpacu-singular-posts-modal wpacu-author-archives-modal wpacu_hide" aria-hidden="true">
            <div class="wpacu-singular-posts-modal-backdrop" data-wpacu-cancel-author-archives-modal aria-hidden="true"></div>
            <div class="wpacu-singular-posts-modal-dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="<?php echo esc_attr($modalId); ?>-title"
                 aria-describedby="<?php echo esc_attr($modalId); ?>-description"
                 tabindex="-1">
                <div class="wpacu-singular-posts-modal-header">
                    <h2 id="<?php echo esc_attr($modalId); ?>-title"><?php esc_html_e('Select author archive pages', 'wp-asset-clean-up-pro'); ?></h2>
                    <p id="<?php echo esc_attr($modalId); ?>-description"><?php esc_html_e('Search and select the users whose individual author archive pages should match this rule.', 'wp-asset-clean-up-pro'); ?></p>
                    <button type="button" class="button-link wpacu-singular-posts-modal-close" aria-label="<?php esc_attr_e('Close', 'wp-asset-clean-up-pro'); ?>" data-wpacu-cancel-author-archives-modal>&times;</button>
                </div>
                <div class="wpacu-singular-posts-modal-body">
                    <select multiple="multiple"
                            style="width: 100%;"
                            data-placeholder="<?php esc_attr_e('Search authors by name, username, email or user ID', 'wp-asset-clean-up-pro'); ?>..."
                            data-wpacu-ajax-action="<?php echo esc_attr(WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager'); ?>"
                            data-wpacu-ajax-nonce="<?php echo esc_attr(wp_create_nonce(WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager')); ?>"
                            data-wpacu-minimum-input-length="1"
                            class="wpacu_author_archives_modal_select wpacu_select2_ajax_author_archives wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                            name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
                        <?php foreach ($selectedOptions as $userId => $optionData) { ?>
                            <option value="<?php echo esc_attr($userId); ?>" data-wpacu-selection-text="<?php echo esc_attr($optionData['display_label']); ?>" selected="selected"><?php echo esc_html($optionData['option_label']); ?></option>
                        <?php } ?>
                    </select>
                    <p class="description"><?php esc_html_e('Type at least one character or a user ID. Results are loaded in batches; the full user list is never added to the page.', 'wp-asset-clean-up-pro'); ?></p>
                </div>
                <div class="wpacu-singular-posts-modal-footer">
                    <button type="button" class="button" data-wpacu-cancel-author-archives-modal><?php esc_html_e('Cancel', 'wp-asset-clean-up-pro'); ?></button>
                    <button type="button" class="button button-primary" data-wpacu-apply-author-archives-modal><?php esc_html_e('Use Selected Authors', 'wp-asset-clean-up-pro'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Determine whether individual author archives should use AJAX search.
     *
     * @return bool
     */
    public static function shouldUseAjaxForAuthorArchives()
    {
        static $useAjax = null;

        if ($useAjax !== null) {
            return $useAjax;
        }

        $threshold = max(1, (int)apply_filters(
            'wpacu_plugins_manager_author_archives_ajax_threshold',
            self::AUTHOR_ARCHIVES_AJAX_THRESHOLD
        ));
        $usersCountData = count_users();

        if ( ! is_array($usersCountData) || ! isset($usersCountData['total_users'])) {
            $useAjax = true;
            return $useAjax;
        }

        $useAjax = (int)$usersCountData['total_users'] > $threshold;

        return $useAjax;
    }

    /**
     * Build the direct Chosen options and retain any stored IDs whose users were deleted.
     *
     * @param array $currentUserIds
     *
     * @return array
     */
    private static function getAuthorArchiveOptionsForDd($currentUserIds)
    {
        static $availableOptions = null;

        if ($availableOptions === null) {
            $availableOptions = array();
            $users = get_users(array(
                'orderby' => 'display_name',
                'order'   => 'ASC',
                'fields'  => array('ID', 'display_name', 'user_login')
            ));

            foreach ($users as $user) {
                $availableOptions[(int)$user->ID] = self::prepareAuthorArchiveOptionData($user);
            }
        }

        $options = $availableOptions;

        foreach ((array)$currentUserIds as $userId) {
            $userId = absint($userId);

            if ($userId > 0 && ! isset($options[$userId])) {
                $options[$userId] = self::getMissingAuthorArchiveOptionData($userId);
            }
        }

        return $options;
    }

    /**
     * Resolve stored author IDs for the AJAX modal summary and selected options.
     *
     * @param array $userIds
     *
     * @return array
     */
    public static function getSelectedAuthorArchiveOptions($userIds)
    {
        static $cachedOptions = array();

        $userIds = array_values(array_unique(array_filter(array_map('absint', (array)$userIds))));

        if (empty($userIds)) {
            return array();
        }

        $missingUserIds = array_values(array_diff($userIds, array_keys($cachedOptions)));

        if ( ! empty($missingUserIds)) {
            $users = get_users(array(
                'include' => $missingUserIds,
                'fields'  => array('ID', 'display_name', 'user_login')
            ));
            $foundUserIds = array();

            foreach ($users as $user) {
                $userId = (int)$user->ID;
                $foundUserIds[$userId] = true;
                $cachedOptions[$userId] = self::prepareAuthorArchiveOptionData($user);
            }

            foreach ($missingUserIds as $userId) {
                if ( ! isset($foundUserIds[$userId])) {
                    $cachedOptions[$userId] = self::getMissingAuthorArchiveOptionData($userId);
                }
            }
        }

        $selectedOptions = array();

        foreach ($userIds as $userId) {
            if (isset($cachedOptions[$userId])) {
                $selectedOptions[$userId] = $cachedOptions[$userId];
            }
        }

        return $selectedOptions;
    }

    /**
     * @param object $user
     *
     * @return array
     */
    private static function prepareAuthorArchiveOptionData($user)
    {
        $userId = isset($user->ID) ? (int)$user->ID : 0;
        $displayName = isset($user->display_name) ? trim((string)$user->display_name) : '';

        if ($displayName === '' && isset($user->user_login)) {
            $displayName = trim((string)$user->user_login);
        }

        if ($displayName === '') {
            $displayName = __('(no display name)', 'wp-asset-clean-up-pro');
        }

        $label = sprintf('%s — ID: %d', $displayName, $userId);

        return array(
            'option_label'  => $label,
            'display_label' => $label
        );
    }

    /**
     * @param int $userId
     *
     * @return array
     */
    private static function getMissingAuthorArchiveOptionData($userId)
    {
        $label = sprintf(
            __('Unknown or deleted author — ID: %d', 'wp-asset-clean-up-pro'),
            (int)$userId
        );

        return array(
            'option_label'  => $label,
            'display_label' => $label
        );
    }

    /**
     * Search users for the Select2 field used by the individual author archive rules.
     *
     * @return void
     */
    public static function ajaxSearchAuthorArchives()
    {
        check_ajax_referer(WPACU_PLUGIN_ID . '_search_author_archives_for_plugins_manager', 'wpacu_security');

        if ( ! PluginsManagerAdmin::currentUserCanViewManager()) {
            wp_send_json_error(array('message' => __('You are not allowed to perform this action.', 'wp-asset-clean-up-pro')), 403);
        }

        $keyword = isset($_GET['keyword']) ? sanitize_text_field(wp_unslash($_GET['keyword'])) : '';
        $page = isset($_GET['page_number']) ? max(1, absint($_GET['page_number'])) : 1;

        if ((function_exists('mb_strlen') ? mb_strlen($keyword) : strlen($keyword)) < 1) {
            wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
        }

        $limit = max(1, (int)apply_filters(
            'wpacu_plugins_manager_author_archives_ajax_results_limit',
            self::AUTHOR_ARCHIVES_AJAX_RESULTS_LIMIT
        ));
        $offset = ($page - 1) * $limit;
        $userQuery = new \WP_User_Query(array(
            'number'         => $limit + 1,
            'offset'         => $offset,
            'orderby'        => 'display_name',
            'order'          => 'ASC',
            'fields'         => array('ID', 'display_name', 'user_login'),
            'count_total'    => false,
            'search'         => '*' . $keyword . '*',
            'search_columns' => array('user_login', 'user_nicename', 'user_email', 'display_name')
        ));
        $users = $userQuery->get_results();
        $users = is_array($users) ? $users : array();
        $hasMore = count($users) > $limit;

        if ($hasMore) {
            array_pop($users);
        }

        // WP_User_Query does not search the numeric ID column through `search_columns`.
        // Add an exact ID match on the first page while keeping the normal keyword results.
        if ($page === 1 && ctype_digit($keyword)) {
            $exactUserId = absint($keyword);
            $exactUser = $exactUserId > 0 ? get_user_by('id', $exactUserId) : false;
            $isCurrentSiteUser = true;

            if ($exactUser && is_multisite() && function_exists('is_user_member_of_blog')) {
                $isCurrentSiteUser = is_user_member_of_blog($exactUserId);
            }

            if ($exactUser && $isCurrentSiteUser) {
                $alreadyIncluded = false;

                foreach ($users as $user) {
                    if ((int)$user->ID === $exactUserId) {
                        $alreadyIncluded = true;
                        break;
                    }
                }

                if ( ! $alreadyIncluded) {
                    // Keep the complete first batch after prepending the exact ID match.
                    // Trimming it here would skip one normal result because page two still
                    // uses the original query offset.
                    array_unshift($users, $exactUser);
                }
            }
        }

        $results = array();

        foreach ($users as $user) {
            $optionData = self::prepareAuthorArchiveOptionData($user);
            $results[] = array(
                'id'             => (string)$user->ID,
                'text'           => $optionData['option_label'],
                'selection_text' => $optionData['display_label']
            );
        }

        wp_send_json(array(
            'results'    => $results,
            'pagination' => array('more' => $hasMore)
        ));
    }

    /**
     * Build a grouped list of public taxonomy terms for the Plugins Manager.
     * The option value is term_taxonomy_id so the taxonomy and term are identified together.
     *
     * When the number of terms exceeds the configured threshold, an empty list is returned
     * because Select2 will fetch matching terms through AJAX instead of adding all terms to DOM.
     *
     * @return array
     */
    public static function generatePublicTaxonomyTermsListForDd()
    {
        static $groups = null;

        if ($groups !== null) {
            return $groups;
        }

        if (self::shouldUseAjaxForTaxonomyTerms()) {
            $groups = array();
            return $groups;
        }

        $groups = array();
        $taxonomies = self::getPublicTaxonomyObjectsForTermRules();

        foreach ($taxonomies as $taxonomy => $taxonomyObj) {
            $terms = get_terms(array(
                'taxonomy'   => $taxonomy,
                'hide_empty' => false
            ));

            if (is_wp_error($terms) || empty($terms)) {
                continue;
            }

            // Keep each taxonomy in its own group. Using the visible label as the array key
            // can merge unrelated taxonomies that happen to use the same label (e.g. the
            // built-in "category" taxonomy and WooCommerce's "product_cat" taxonomy).
            $groupLabel = ! empty($taxonomyObj->labels->name)
                ? $taxonomyObj->labels->name
                : $taxonomyObj->label;

            $groups[$taxonomy] = array(
                'label' => $groupLabel,
                'terms' => self::prepareTaxonomyTermsForDd($terms, ! empty($taxonomyObj->hierarchical))
            );
        }

        self::sortTaxonomyGroups($groups);

        return $groups;
    }

    /**
     * Determine whether taxonomy terms should be searched through AJAX.
     *
     * Use get_terms() instead of querying the term_taxonomy table directly. This keeps the
     * threshold check consistent with the terms that WordPress will actually render in the
     * Chosen drop-down, including any filtering performed by multilingual plugins such as WPML.
     * Only threshold + 1 lightweight term_taxonomy IDs are requested.
     *
     * @return bool
     */
    public static function shouldUseAjaxForTaxonomyTerms()
    {
        static $useAjax = null;

        if ($useAjax !== null) {
            return $useAjax;
        }

        $taxonomyKeys = array_keys(self::getPublicTaxonomyObjectsForTermRules());
        $threshold = max(1, (int)apply_filters(
            'wpacu_plugins_manager_taxonomy_terms_ajax_threshold',
            self::TAXONOMY_TERMS_AJAX_THRESHOLD
        ));

        if (empty($taxonomyKeys)) {
            $useAjax = false;
            return $useAjax;
        }

        $termTaxonomyIds = get_terms(array(
            'taxonomy'   => $taxonomyKeys,
            'hide_empty' => false,
            'fields'     => 'tt_ids',
            'number'     => $threshold + 1,
            'orderby'    => 'none'
        ));

        // This should not normally happen because the taxonomy keys come from get_taxonomies().
        // Prefer the AJAX mode if another plugin causes the term query to fail, avoiding a
        // potentially large direct list in the Plugins Manager page.
        if (is_wp_error($termTaxonomyIds)) {
            $useAjax = true;
            return $useAjax;
        }

        $useAjax = count($termTaxonomyIds) > $threshold;

        return $useAjax;
    }

    /**
     * @return array
     */
    private static function getPublicTaxonomyObjectsForTermRules()
    {
        static $taxonomies = null;

        if ($taxonomies === null) {
            $taxonomies = get_taxonomies(array('public' => true, 'show_ui' => true), 'objects');
        }

        return is_array($taxonomies) ? $taxonomies : array();
    }

    /**
     * @param array $groups
     *
     * @return void
     */
    public static function sortTaxonomyGroups(&$groups)
    {
        uksort($groups, static function ($taxonomyA, $taxonomyB) use ($groups) {
            $priority = array(
                'category' => 0,
                'post_tag' => 1
            );

            $priorityA = isset($priority[$taxonomyA]) ? $priority[$taxonomyA] : 10;
            $priorityB = isset($priority[$taxonomyB]) ? $priority[$taxonomyB] : 10;

            if ($priorityA !== $priorityB) {
                // PHP 5.6 compatible (the spaceship operator `<=>` requires PHP 7.0+)
                return ($priorityA < $priorityB) ? -1 : 1;
            }

            $labelA = isset($groups[$taxonomyA]['label']) ? $groups[$taxonomyA]['label'] : $groups[$taxonomyA]['text'];
            $labelB = isset($groups[$taxonomyB]['label']) ? $groups[$taxonomyB]['label'] : $groups[$taxonomyB]['text'];

            return strnatcasecmp($labelA, $labelB);
        });
    }

    /**
     * Prepare terms for the Chosen drop-down. Hierarchical taxonomies are rendered parent-first
     * with an indentation marker, while non-hierarchical terms are sorted alphabetically.
     *
     * @param array $terms
     * @param bool  $hierarchical
     *
     * @return array
     */
    public static function prepareTaxonomyTermsForDd($terms, $hierarchical)
    {
        $preparedTerms = array();

        if ( ! $hierarchical) {
            usort($terms, static function ($termA, $termB) {
                return strnatcasecmp($termA->name, $termB->name);
            });

            foreach ($terms as $term) {
                $preparedTerms[(string)$term->term_taxonomy_id] = array(
                    'name'  => $term->name,
                    'count' => (int)$term->count,
                    'id'    => (int)$term->term_id,
                    'depth' => 0,
                    'path'  => $term->name
                );
            }

            return $preparedTerms;
        }

        $termsByParent = array();
        $knownTermIds = array();

        foreach ($terms as $term) {
            $knownTermIds[(int)$term->term_id] = true;
        }

        foreach ($terms as $term) {
            $parentId = (int)$term->parent;

            // Treat terms whose parent is missing from the result as top-level terms.
            if ($parentId > 0 && ! isset($knownTermIds[$parentId])) {
                $parentId = 0;
            }

            $termsByParent[$parentId][] = $term;
        }

        foreach ($termsByParent as &$childTerms) {
            usort($childTerms, static function ($termA, $termB) {
                return strnatcasecmp($termA->name, $termB->name);
            });
        }
        unset($childTerms);

        $visitedTermIds = array();
        self::appendTaxonomyTermsForDd($termsByParent, 0, 0, $preparedTerms, $visitedTermIds);

        // Defensive fallback for malformed circular term relationships.
        foreach ($terms as $term) {
            if (isset($visitedTermIds[(int)$term->term_id])) {
                continue;
            }

            $preparedTerms[(string)$term->term_taxonomy_id] = array(
                'name'  => $term->name,
                'count' => (int)$term->count,
                'id'    => (int)$term->term_id,
                'depth' => 0,
                'path'  => $term->name
            );
        }

        return $preparedTerms;
    }

    /**
     * @param array $termsByParent
     * @param int   $parentId
     * @param int   $depth
     * @param array $preparedTerms
     * @param array $visitedTermIds
     *
     * @return void
     */
    private static function appendTaxonomyTermsForDd($termsByParent, $parentId, $depth, &$preparedTerms, &$visitedTermIds, $parentPath = array())
    {
        if (empty($termsByParent[$parentId])) {
            return;
        }

        foreach ($termsByParent[$parentId] as $term) {
            $termId = (int)$term->term_id;

            if (isset($visitedTermIds[$termId])) {
                continue;
            }

            $visitedTermIds[$termId] = true;
            $termPath = array_merge($parentPath, array($term->name));
            $preparedTerms[(string)$term->term_taxonomy_id] = array(
                'name'  => $term->name,
                'count' => (int)$term->count,
                'id'    => $termId,
                'depth' => $depth,
                'path'  => implode(' › ', $termPath)
            );

            self::appendTaxonomyTermsForDd(
                $termsByParent,
                $termId,
                $depth + 1,
                $preparedTerms,
                $visitedTermIds,
                $termPath
            );
        }
    }

    /**
     * @param string $ddKeyName
     * @param array  $currentValues
     * @param string $pluginPath
     *
     * @return void
     */
    public static function buildTaxonomyTermsListDd($ddKeyName, $currentValues, $pluginPath)
    {
        $currentValues = array_values(array_unique(array_filter(array_map('absint', (array)$currentValues))));

        if (self::useNativeBrowserControls()) {
            self::buildNativeAjaxPicker(
                $ddKeyName,
                self::getSelectedTaxonomyTermOptions($currentValues),
                $pluginPath,
                array(
                    'type'                    => 'taxonomy-terms',
                    'ajax_action'             => WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager',
                    'ajax_nonce_action'       => WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager',
                    'minimum_input_length'    => 1,
                    'search_label'            => __('Search taxonomy terms', 'wp-asset-clean-up-pro'),
                    'search_placeholder'      => __('Search categories, tags and other public taxonomy terms', 'wp-asset-clean-up-pro'),
                    'description'             => __('Type at least one character or a term ID. Results are loaded in batches; the full taxonomy term list is never added to the page.', 'wp-asset-clean-up-pro'),
                    'additional_descriptions' => array(
                        __('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations.', 'wp-asset-clean-up-pro')
                    ),
                    'results_label'           => __('Matching taxonomy terms', 'wp-asset-clean-up-pro'),
                    'add_button_label'        => __('Add selected term', 'wp-asset-clean-up-pro'),
                    'selected_label'          => __('Selected taxonomy terms', 'wp-asset-clean-up-pro'),
                    'empty_selected_message'  => __('No taxonomy terms are selected.', 'wp-asset-clean-up-pro'),
                    'minimum_message'         => __('Type at least one character or a term ID to search for taxonomy terms.', 'wp-asset-clean-up-pro'),
                    'searching_message'       => __('Searching taxonomy terms…', 'wp-asset-clean-up-pro'),
                    'no_results_message'      => __('No matching taxonomy terms were found.', 'wp-asset-clean-up-pro'),
                    'added_one_message'       => __('1 taxonomy term was added.', 'wp-asset-clean-up-pro'),
                    'added_many_message'      => __('{count} taxonomy terms were added.', 'wp-asset-clean-up-pro')
                )
            );
            return;
        }

        $useAjax = self::shouldUseAjaxForTaxonomyTerms();

        if ( ! $useAjax) {
            $termGroups = self::generatePublicTaxonomyTermsListForDd();
            ?>
            <select multiple="multiple"
                    style="width: 100%;"
                    data-placeholder="<?php esc_attr_e('Choose taxonomy terms', 'wp-asset-clean-up-pro'); ?>..."
                    class="wpacu_chosen_taxonomy_terms wpacu_chosen_compact_selections wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                    name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
                <?php foreach ($termGroups as $taxonomy => $termGroup) { ?>
                    <optgroup label="<?php echo esc_attr($termGroup['label']); ?>" data-wpacu-taxonomy="<?php echo esc_attr($taxonomy); ?>">
                        <?php foreach ($termGroup['terms'] as $termTaxonomyId => $termData) { ?>
                            <?php
                            $selectionLabel = sprintf(
                                '%s: %s',
                                $termGroup['label'],
                                isset($termData['path']) ? $termData['path'] : $termData['name']
                            );
                            ?>
                            <option value="<?php echo esc_attr($termTaxonomyId); ?>"
                                    data-wpacu-taxonomy="<?php echo esc_attr($taxonomy); ?>"
                                    data-wpacu-selection-text="<?php echo esc_attr($selectionLabel); ?>"
                                <?php selected(in_array((int)$termTaxonomyId, $currentValues, true)); ?>>
                                <?php echo esc_html(self::formatTaxonomyTermOptionLabel($termData)); ?>
                            </option>
                        <?php } ?>
                    </optgroup>
                <?php } ?>
            </select>
            <p class="description"><?php esc_html_e('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations.', 'wp-asset-clean-up-pro'); ?></p>
            <?php
            return;
        }

        $selectedOptions = self::getSelectedTaxonomyTermOptions($currentValues);
        $modalId = 'wpacu-taxonomy-terms-modal-' . md5($pluginPath . '|' . $ddKeyName);
        ?>
        <div class="wpacu-taxonomy-terms-summary" data-wpacu-taxonomy-summary>
            <ul class="wpacu-singular-posts-summary-list wpacu-taxonomy-terms-summary-list">
                <?php
                $shown = 0;
                foreach ($selectedOptions as $termTaxonomyId => $optionData) {
                    if ($shown >= 3) {
                        break;
                    }
                    ?>
                    <li data-wpacu-taxonomy="<?php echo esc_attr($optionData['taxonomy']); ?>" title="<?php echo esc_attr($optionData['option_label']); ?>"><?php echo esc_html($optionData['display_label']); ?></li>
                    <?php
                    $shown++;
                }
                ?>
            </ul>
            <?php $moreCount = max(0, count($selectedOptions) - 3); ?>
            <button type="button"
                    class="button-link wpacu-singular-posts-more wpacu-taxonomy-terms-more <?php if ($moreCount < 1) { echo 'wpacu_hide'; } ?>"
                    data-wpacu-open-taxonomy-modal="#<?php echo esc_attr($modalId); ?>"
                    aria-haspopup="dialog"
                    aria-controls="<?php echo esc_attr($modalId); ?>"
                    aria-expanded="false">
                + <span data-wpacu-taxonomy-more-count><?php echo (int)$moreCount; ?></span> <?php esc_html_e('more...', 'wp-asset-clean-up-pro'); ?>
            </button>
            <div>
                <button type="button"
                        class="button button-secondary wpacu-singular-posts-edit wpacu-taxonomy-terms-edit"
                        data-wpacu-open-taxonomy-modal="#<?php echo esc_attr($modalId); ?>"
                        aria-haspopup="dialog"
                        aria-controls="<?php echo esc_attr($modalId); ?>"
                        aria-expanded="false">
                    <?php echo empty($selectedOptions) ? esc_html__('Choose taxonomy terms', 'wp-asset-clean-up-pro') : esc_html__('Edit selected terms', 'wp-asset-clean-up-pro'); ?>
                </button>
                <span class="wpacu-singular-posts-unsaved wpacu-taxonomy-terms-unsaved wpacu_hide" data-wpacu-taxonomy-unsaved>
                    <span aria-hidden="true">●</span>
                    <em><?php esc_html_e('Do not forget to save the applied changes, using the button from the bottom of the page.', 'wp-asset-clean-up-pro'); ?></em>
                </span>
            </div>
        </div>

        <div id="<?php echo esc_attr($modalId); ?>" class="wpacu-singular-posts-modal wpacu-taxonomy-terms-modal wpacu_hide" aria-hidden="true">
            <div class="wpacu-singular-posts-modal-backdrop" data-wpacu-cancel-taxonomy-modal aria-hidden="true"></div>
            <div class="wpacu-singular-posts-modal-dialog"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="<?php echo esc_attr($modalId); ?>-title"
                 aria-describedby="<?php echo esc_attr($modalId); ?>-description"
                 tabindex="-1">
                <div class="wpacu-singular-posts-modal-header">
                    <h2 id="<?php echo esc_attr($modalId); ?>-title"><?php esc_html_e('Select taxonomy terms', 'wp-asset-clean-up-pro'); ?></h2>
                    <p id="<?php echo esc_attr($modalId); ?>-description"><?php esc_html_e('Search and select public taxonomy terms, such as categories, tags and product categories.', 'wp-asset-clean-up-pro'); ?></p>
                    <button type="button" class="button-link wpacu-singular-posts-modal-close" aria-label="<?php esc_attr_e('Close', 'wp-asset-clean-up-pro'); ?>" data-wpacu-cancel-taxonomy-modal>&times;</button>
                </div>
                <div class="wpacu-singular-posts-modal-body">
                    <select multiple="multiple"
                            style="width: 100%;"
                            data-placeholder="<?php esc_attr_e('Search taxonomy terms', 'wp-asset-clean-up-pro'); ?>..."
                            data-wpacu-ajax-action="<?php echo esc_attr(WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager'); ?>"
                            data-wpacu-ajax-nonce="<?php echo esc_attr(wp_create_nonce(WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager')); ?>"
                            data-wpacu-minimum-input-length="1"
                            class="wpacu_taxonomy_terms_modal_select wpacu_select2_ajax_taxonomy_terms wpacu_plugin_manage_<?php echo esc_attr($ddKeyName); ?>"
                            name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo esc_attr($ddKeyName); ?>][values][]">
                        <?php foreach ($selectedOptions as $termTaxonomyId => $optionData) { ?>
                            <option value="<?php echo esc_attr($termTaxonomyId); ?>" data-wpacu-taxonomy="<?php echo esc_attr($optionData['taxonomy']); ?>" data-wpacu-selection-text="<?php echo esc_attr($optionData['display_label']); ?>" selected="selected"><?php echo esc_html($optionData['option_label']); ?></option>
                        <?php } ?>
                    </select>
                    <p class="description"><?php esc_html_e('Type at least one character. Results are loaded in batches; the full taxonomy term list is never added to the page.', 'wp-asset-clean-up-pro'); ?></p>
                    <p class="description"><?php esc_html_e('When WPML synchronisation is enabled, selecting one translation saves the IDs of all associated translations.', 'wp-asset-clean-up-pro'); ?></p>
                </div>
                <div class="wpacu-singular-posts-modal-footer">
                    <button type="button" class="button" data-wpacu-cancel-taxonomy-modal><?php esc_html_e('Cancel', 'wp-asset-clean-up-pro'); ?></button>
                    <button type="button" class="button button-primary" data-wpacu-apply-taxonomy-modal><?php esc_html_e('Use Selected Terms', 'wp-asset-clean-up-pro'); ?></button>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * @param array $termData
     *
     * @return string
     */
    private static function formatTaxonomyTermOptionLabel($termData)
    {
        $indent = str_repeat(
            '— ',
            isset($termData['depth']) ? (int)$termData['depth'] : 0
        );

        $postsCount = isset($termData['count'])
            ? (int)$termData['count']
            : 0;

        $postsCountText = sprintf(
            _n(
                '%s post',
                '%s posts',
                $postsCount,
                'wp-asset-clean-up-pro'
            ),
            number_format_i18n($postsCount)
        );

        return sprintf(
            '%s%s (%s) — ID: %d',
            $indent,
            isset($termData['name']) ? $termData['name'] : '',
            $postsCountText,
            isset($termData['id']) ? (int)$termData['id'] : 0
        );
    }

    /**
     * @param array $termTaxonomyIds
     *
     * @return array
     */
    public static function getSelectedTaxonomyTermOptions($termTaxonomyIds)
    {
        static $cachedOptions = array();

        if (empty($termTaxonomyIds)) {
            return array();
        }

        $termTaxonomyIds = array_values(array_unique(array_map('absint', $termTaxonomyIds)));
        $missingTermTaxonomyIds = array_values(array_diff($termTaxonomyIds, array_keys($cachedOptions)));

        if ( ! empty($missingTermTaxonomyIds)) {
            global $wpdb;

            $placeholders = implode(', ', array_fill(0, count($missingTermTaxonomyIds), '%d'));
            $sql = "
                SELECT tt.term_taxonomy_id, tt.taxonomy, tt.parent, tt.count, t.term_id, t.name
                FROM {$wpdb->term_taxonomy} AS tt
                INNER JOIN {$wpdb->terms} AS t ON t.term_id = tt.term_id
                WHERE tt.term_taxonomy_id IN ({$placeholders})
            ";
            $rows = $wpdb->get_results($wpdb->prepare($sql, $missingTermTaxonomyIds), ARRAY_A);
            $taxonomies = self::getPublicTaxonomyObjectsForTermRules();

            foreach ($rows as $row) {
                $taxonomy = $row['taxonomy'];
                $taxonomyLabel = isset($taxonomies[$taxonomy]->labels->name)
                    ? $taxonomies[$taxonomy]->labels->name
                    : $taxonomy;
                $termPathLabel = self::formatTaxonomyTermPathLabel($row);

                $cachedOptions[(int)$row['term_taxonomy_id']] = array(
                    'taxonomy'      => $taxonomy,
                    'option_label'  => sprintf(
                        '%s: %s',
                        $taxonomyLabel,
                        self::formatAjaxTaxonomyTermLabel($row)
                    ),
                    'display_label' => sprintf(
                        '%s: %s',
                        $taxonomyLabel,
                        $termPathLabel
                    )
                );
            }
        }

        $selectedOptions = array();

        foreach ($termTaxonomyIds as $termTaxonomyId) {
            if (isset($cachedOptions[$termTaxonomyId])) {
                $selectedOptions[$termTaxonomyId] = $cachedOptions[$termTaxonomyId];
            }
        }

        return $selectedOptions;
    }

    /**
     * Search taxonomy terms for the Select2 field used by Plugins Manager.
     *
     * @return void
     */
    public static function ajaxSearchTaxonomyTerms()
    {
        check_ajax_referer(WPACU_PLUGIN_ID . '_search_taxonomy_terms_for_plugins_manager', 'wpacu_security');

        if ( ! PluginsManagerAdmin::currentUserCanViewManager() ) {
            wp_send_json_error(array('message' => __('You are not allowed to perform this action.', 'wp-asset-clean-up-pro')), 403);
        }

        global $wpdb;

        $keyword = isset($_GET['keyword']) ? sanitize_text_field(wp_unslash($_GET['keyword'])) : '';
        $page = isset($_GET['page_number']) ? max(1, absint($_GET['page_number'])) : 1;
        $minimumInputLength = 1;

        if (function_exists('mb_strlen')) {
            if (mb_strlen($keyword) < $minimumInputLength) {
                wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
            }
        } elseif (strlen($keyword) < $minimumInputLength) {
            wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
        }

        $taxonomies = self::getPublicTaxonomyObjectsForTermRules();
        // The contextual picker narrows new choices; the By plugin picker keeps its full list.
        if (isset($_GET['post_type'])) {
            if (!is_string($_GET['post_type'])) {
                wp_send_json_error(array('message' => __('Invalid post type.', 'wp-asset-clean-up-pro')), 400);
            }
            $postType = sanitize_key(wp_unslash($_GET['post_type']));
            if ($postType === '' || !post_type_exists($postType)) {
                wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
            }
            $taxonomies = array_intersect_key($taxonomies, array_flip(get_object_taxonomies($postType)));
        }
        $taxonomyKeys = array_keys($taxonomies);

        if (empty($taxonomyKeys)) {
            wp_send_json(array('results' => array(), 'pagination' => array('more' => false)));
        }

        $limit = max(1, (int)apply_filters(
            'wpacu_plugins_manager_taxonomy_terms_ajax_results_limit',
            self::TAXONOMY_TERMS_AJAX_RESULTS_LIMIT
        ));
        $offset = ($page - 1) * $limit;
        $taxonomyPlaceholders = implode(', ', array_fill(0, count($taxonomyKeys), '%s'));
        $likeKeyword = '%' . $wpdb->esc_like($keyword) . '%';

        $whereSearch = 't.name LIKE %s';
        $queryArgs = array_merge($taxonomyKeys, array($likeKeyword));

        if (ctype_digit($keyword)) {
            $whereSearch = '(t.name LIKE %s OR t.term_id = %d OR tt.term_taxonomy_id = %d)';
            $queryArgs[] = (int)$keyword;
            $queryArgs[] = (int)$keyword;
        }

        $queryArgs[] = $limit + 1;
        $queryArgs[] = $offset;

        $sql = "
            SELECT tt.term_taxonomy_id, tt.taxonomy, tt.parent, tt.count, t.term_id, t.name
            FROM {$wpdb->term_taxonomy} AS tt
            INNER JOIN {$wpdb->terms} AS t ON t.term_id = tt.term_id
            WHERE tt.taxonomy IN ({$taxonomyPlaceholders})
              AND {$whereSearch}
            ORDER BY tt.taxonomy ASC, t.name ASC
            LIMIT %d OFFSET %d
        ";

        $rows = $wpdb->get_results($wpdb->prepare($sql, $queryArgs), ARRAY_A);
        $hasMore = count($rows) > $limit;

        if ($hasMore) {
            array_pop($rows);
        }

        $groupedResults = array();

        foreach ($rows as $row) {
            $taxonomy = $row['taxonomy'];
            $taxonomyLabel = isset($taxonomies[$taxonomy]->labels->name)
                ? $taxonomies[$taxonomy]->labels->name
                : $taxonomy;

            if ( ! isset($groupedResults[$taxonomy])) {
                $groupedResults[$taxonomy] = array(
                    'text'     => $taxonomyLabel,
                    'chosen_label' => $taxonomyLabel.' ('.$taxonomy.')',
                    'children' => array()
                );
            }

            $termLabel = self::formatAjaxTaxonomyTermLabel($row);

            $groupedResults[$taxonomy]['children'][] = array(
                'taxonomy'       => $taxonomy,
                'id'             => (string)$row['term_taxonomy_id'],
                'text'           => $termLabel,
                'chosen_text'    => str_repeat("\xC2\xA0", 3 * count(get_ancestors((int)$row['term_id'], $taxonomy, 'taxonomy')))
                    .$row['name']."\xC2\xA0\xC2\xA0(".number_format_i18n((int)$row['count']).')',
                'selection_text' => sprintf(
                    '%s: %s',
                    $taxonomyLabel,
                    self::formatTaxonomyTermPathLabel($row)
                )
            );
        }

        self::sortTaxonomyGroups($groupedResults);

        wp_send_json(array(
            'results'    => array_values($groupedResults),
            'pagination' => array('more' => $hasMore)
        ));
    }

    /**
     * @param array $row
     *
     * @return string
     */
    private static function formatAjaxTaxonomyTermLabel($row)
    {
        $termId = (int)$row['term_id'];
        $postsCount = (int)$row['count'];
        $postsCountText = sprintf(
            _n('%s post', '%s posts', $postsCount, 'wp-asset-clean-up-pro'),
            number_format_i18n($postsCount)
        );

        return sprintf(
            '%s (%s) — ID: %d',
            self::formatTaxonomyTermPathLabel($row),
            $postsCountText,
            $termId
        );
    }

    /**
     * @param array $row
     *
     * @return string
     */
    private static function formatTaxonomyTermPathLabel($row)
    {
        $termPath = array();
        $taxonomy = (string)$row['taxonomy'];
        $termId = (int)$row['term_id'];

        if ((int)$row['parent'] > 0 && taxonomy_exists($taxonomy)) {
            $ancestorIds = array_reverse(get_ancestors($termId, $taxonomy, 'taxonomy'));

            foreach ($ancestorIds as $ancestorId) {
                $ancestor = get_term($ancestorId, $taxonomy);

                if ($ancestor && ! is_wp_error($ancestor)) {
                    $termPath[] = $ancestor->name;
                }
            }
        }

        $termPath[] = (string)$row['name'];

        return implode(' › ', $termPath);
    }

    /**
     * Load Select2 on Plugins Manager for the singular-page, taxonomy-term and author-archive modal selectors.
     *
     * @return void
     */
    public static function enqueueTaxonomyTermsSelect2()
    {
        $coverageAsset = '/assets/admin/plugins-manager/taxonomy-coverage';
        $coverageDebug = (defined('SCRIPT_DEBUG') && SCRIPT_DEBUG) || isset($_GET['wpacu_debug']);
        $coverageFile  = $coverageAsset . ($coverageDebug ? '' : '.min');

        wp_enqueue_script(
            WPACU_PLUGIN_ID . '-taxonomy-coverage',
            WPACU_PLUGIN_URL . $coverageFile . '.js',
            array('jquery'),
            filemtime(WPACU_PLUGIN_DIR . $coverageFile . '.js'),
            false
        );
        wp_enqueue_style(
            WPACU_PLUGIN_ID . '-taxonomy-coverage',
            WPACU_PLUGIN_URL . $coverageFile . '.css',
            array(),
            filemtime(WPACU_PLUGIN_DIR . $coverageFile . '.css')
        );

        if (self::useNativeBrowserControls()) {
            return;
        }

        wp_enqueue_style(
            WPACU_PLUGIN_ID . '-select2',
            WPACU_PLUGIN_URL . '/assets/vendor/select2/4.0.13/css/select2.min.css',
            array(),
            '4.0.13'
        );

$select2InlineCss = <<<CSS
.wpacu-singular-posts-modal-body .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
    color: #cc0000;
}

.wpacu-singular-posts-modal-body .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
    color: red;
}
CSS;
        wp_add_inline_style(WPACU_PLUGIN_ID . '-select2', $select2InlineCss);

        wp_enqueue_script(
            WPACU_PLUGIN_ID . '-select2',
            WPACU_PLUGIN_URL . '/assets/vendor/select2/4.0.13/js/select2.full.min.js',
            array('jquery'),
            '4.0.13',
            false
        );
    }

    /**
     * $pluginPath (the plugin from "Plugins Manager" for which the rules are shown)
     *
     * @return array
     */
    public static function generatePublicTaxonomyListForDd($pluginPath)
    {
        $taxGroupList = array(
            __('Default (built in)', 'wp-asset-clean-up') => array(
                'category_all' => __('Categories', 'wp-asset-clean-up'),
                'post_tag_all' => __('Tags', 'wp-asset-clean-up')
            )
        );

        $possibleTaxonomiesWithLink = get_taxonomies( array( 'public' => true, 'show_ui' => true, 'query_var' => true, 'rewrite' => true, 'show_in_menu' => true, '_builtin' => false ) );

        // "WooCommerce" (or any other plugins that generates custom taxonomies) creates the "product_cat" taxonomy page
        // It doesn't make sense to unload "WooCommerce" when a "WooCommerce" taxonomy page is visited
        // as that page would not exist anyway without WooCommerce (thus, hide it from the drop-down list)
        if ($pluginPath === 'woocommerce/woocommerce.php') {
            if (array_key_exists('product_cat', $possibleTaxonomiesWithLink)) {
                unset($possibleTaxonomiesWithLink['product_cat']);
            }

            if (array_key_exists('product_tag', $possibleTaxonomiesWithLink)) {
                unset($possibleTaxonomiesWithLink['product_tag']);
            }
        }

        if ($pluginPath === 'easy-digital-downloads/easy-digital-downloads.php') {
            if (array_key_exists('download_category', $possibleTaxonomiesWithLink)) {
                unset($possibleTaxonomiesWithLink['download_category']);
            }

            if (array_key_exists('download_tag', $possibleTaxonomiesWithLink)) {
                unset($possibleTaxonomiesWithLink['download_tag']);
            }
        }

        if ( array_key_exists('product_cat', $possibleTaxonomiesWithLink) &&
            array_key_exists('product_tag', $possibleTaxonomiesWithLink) &&
            wpacuIsPluginActive('woocommerce/woocommerce.php') ) {
            $taxGroupList[__('WooCommerce', 'wp-asset-clean-up')] = array(
                'product_cat_all' => __('Product categories', 'wp-asset-clean-up'),
                'product_tag_all' => __('Product tags', 'wp-asset-clean-up'),
            );
            unset( $possibleTaxonomiesWithLink['product_cat'], $possibleTaxonomiesWithLink['product_tag'] );
        }

        if ( array_key_exists('download_category', $possibleTaxonomiesWithLink) &&
            array_key_exists('download_tag', $possibleTaxonomiesWithLink) &&
            wpacuIsPluginActive('easy-digital-downloads/easy-digital-downloads.php') ) {
            $taxGroupList[__('Easy Digital Downloads', 'wp-asset-clean-up')] = array(
                'download_category_all' => __('Download Categories', 'wp-asset-clean-up'),
                'download_tag_all' => __('Download Tags', 'wp-asset-clean-up'),
            );
            unset( $possibleTaxonomiesWithLink['download_category'], $possibleTaxonomiesWithLink['download_tag'] );
        }

        if ( ! empty($possibleTaxonomiesWithLink) ) {
            $taxGroupList['Others'] = $possibleTaxonomiesWithLink;
        }

        return $taxGroupList;
    }

    /**
     * @param $ddKeyName
     * @param $enabled
     * @param $taxGroupList
     * @param $unloadViaTaxChosen
     * @param $pluginPath
     *
     * @return void
     */
    public static function buildTaxListDd($ddKeyName, $enabled, $taxGroupList, $unloadViaTaxChosen, $pluginPath)
    {
        $settingsAdminClass = new SettingsAdmin();
        $inputStyle = Settings::getInputStyle($settingsAdminClass->getOption('input_style'));
        $enableChosenDd = $enabled && ! empty($unloadViaTaxChosen) && $inputStyle === 'enhanced';
        ?>
        <select multiple="multiple"
                style="width: 100%;"
                data-placeholder="<?php esc_attr_e('Choose the taxonomies'); ?>..."
                class="<?php if ($enableChosenDd) { ?>wpacu_chosen_select<?php } if ($inputStyle === 'enhanced') { echo ' wpacu_chosen_can_be_later_enabled '; } ?> wpacu_plugin_manage_via_tax_dd wpacu_plugin_manage_<?php echo $ddKeyName; ?>"
                name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo $ddKeyName; ?>][values][]">
            <?php
            foreach ($taxGroupList as $taxGroupLabel => $taxList) {
                echo '<optgroup label="'.esc_attr($taxGroupLabel).'">';

                foreach ($taxList as $taxValue => $taxText) {
                    ?>
                    <option <?php if (in_array($taxValue, $unloadViaTaxChosen)) { echo 'selected="selected"'; } ?> value="<?php echo $taxValue; ?>"><?php echo $taxText; ?></option>
                    <?php
                }

                echo '</optgroup>';
            }
            ?>
        </select>
        <?php
    }

    /**
     * @param $ddKeyName
     * @param $enabled
     * @param $options
     * @param $ruleViaArchiveTypeChosen
     * @param $pluginPath
     *
     * @return void
     */
    public static function buildArchiveTypesListDd($ddKeyName, $enabled, $options, $ruleViaArchiveTypeChosen, $pluginPath)
    {
        $settingsAdminClass = new SettingsAdmin();
        $inputStyle = Settings::getInputStyle($settingsAdminClass->getOption('input_style'));
        $enableChosenDd = $enabled && ! empty($ruleViaArchiveTypeChosen) && $inputStyle === 'enhanced';
        ?>
        <select multiple="multiple"
                style="width: 100%;"
                data-placeholder="<?php esc_attr_e('Choose the archive types'); ?>..."
                class="<?php if ($enableChosenDd) { ?>wpacu_chosen_select<?php } if ($inputStyle === 'enhanced') { echo ' wpacu_chosen_can_be_later_enabled '; } ?> wpacu_plugin_manage_via_archive_dd wpacu_plugin_manage_<?php echo $ddKeyName; ?>"
                name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo $ddKeyName; ?>][values][]">
            <?php
            foreach ($options as $optionValue => $optionText) {
                if (is_array($optionText)) {
                    ?>
                    <optgroup label="<?php echo esc_attr($optionValue); ?>">
                        <?php foreach ($optionText as $groupOptionValue => $groupOptionText) { ?>
                            <option <?php if (in_array($groupOptionValue, $ruleViaArchiveTypeChosen, true)) { echo 'selected="selected"'; } ?>
                                    value="<?php echo esc_attr($groupOptionValue); ?>"><?php echo esc_html($groupOptionText); ?></option>
                        <?php } ?>
                    </optgroup>
                    <?php
                    continue;
                }
                ?>
                <option <?php if (in_array($optionValue, $ruleViaArchiveTypeChosen, true)) { echo 'selected="selected"'; } ?>
                        value="<?php echo esc_attr($optionValue); ?>"><?php echo esc_html($optionText); ?></option>
                <?php
            }
            ?>
        </select>
        <?php
    }

    /**
     * @param $ddKeyName
     * @param $enabled
     * @param $allRoles
     * @param $unloadViaLoggedInUserChosenRoles
     * @param $pluginPath
     *
     * @return void
     */
    public static function buildUserRolesDd($ddKeyName, $enabled, $allRoles, $unloadViaLoggedInUserChosenRoles, $pluginPath)
    {
        $settingsAdminClass = new SettingsAdmin();
        $inputStyle = Settings::getInputStyle($settingsAdminClass->getOption('input_style'));
        $enableChosenDd = $enabled && ! empty($unloadViaLoggedInUserChosenRoles) && $inputStyle === 'enhanced';
        ?>
        <select multiple="multiple"
                style="width: 100%;"
                data-placeholder="<?php esc_attr_e('Choose the user roles'); ?>..."
                class="<?php if ($enableChosenDd) { ?>wpacu_chosen_select<?php } if ($inputStyle === 'enhanced') { echo ' wpacu_chosen_can_be_later_enabled '; } ?> wpacu_plugin_manage_logged_in_via_role_dd wpacu_plugin_manage_<?php echo $ddKeyName; ?>"
                name="wpacu_plugins[<?php echo esc_attr($pluginPath); ?>][<?php echo $ddKeyName; ?>][values][]">
            <?php
            foreach ($allRoles as $roleKey => $roleValues) {
                ?>
                <option <?php if (in_array($roleKey, $unloadViaLoggedInUserChosenRoles)) { echo 'selected="selected"'; } ?> value="<?php echo $roleKey; ?>"><?php echo translate_user_role($roleValues['name']); ?> (<?php echo $roleKey; ?>)</option>
                <?php
            }
            ?>
        </select>
        <?php
    }

    /**
     *
     */
    public static function notices()
    {
        // After "Save changes" is clicked
        if (Misc::getVar('get', 'page') === WPACU_PLUGIN_ID.'_plugins_manager' &&
            Misc::getVar('get', 'wpacu_sub_page') &&
            get_transient(WPACU_PLUGIN_ID . '_plugins_manager_updated')) {
            delete_transient(WPACU_PLUGIN_ID . '_plugins_manager_updated');

            $appliedForText = '';
            if ( isset($_GET['wpacu_sub_page']) ) {
                if ( $_GET['wpacu_sub_page'] === 'manage_plugins_front' ) {
                    $appliedForText = 'the frontend view';
                } elseif ( $_GET['wpacu_sub_page'] === 'manage_plugins_dash' ) {
                    $appliedForText = 'the Dashboard view (/wp-admin/)';
                }
            }

            if ($appliedForText !== '') {
                ?>
                <div style="margin-bottom: 15px; margin-left: 0; width: 90%;" class="notice notice-success is-dismissible">
                    <p><span class="dashicons dashicons-yes"></span> <?php echo sprintf(__('The plugins\' rules were successfully applied within %s.', 'wp-asset-clean-up-pro'), $appliedForText); ?></p>
                </div>
                <?php
            }
        }
    }
}
