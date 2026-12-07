<?php
// The contextual editor owns this rule; keep it visible in every By plugin layout.
if (!isset($data['plugin_path'], $wpacuTaxonomyRuleAction)) { return; }
$wpacuTaxonomyRuleKey = $wpacuTaxonomyRuleAction.'_via_post_tax';
$wpacuTaxonomyStored = isset($data['rules'][$data['plugin_path']]) ? $data['rules'][$data['plugin_path']] : array();
if (!in_array($wpacuTaxonomyRuleKey, \WpAssetCleanUpPro\Admin\PluginsManagerPageRules::statuses($wpacuTaxonomyStored), true)
    || empty($wpacuTaxonomyStored[$wpacuTaxonomyRuleKey]['values'])) { return; }
?>
<li class="wpacu_plugin_rule_item">
    <label>
        <input type="checkbox" checked disabled
               class="wpacu_plugin_<?php echo esc_attr($wpacuTaxonomyRuleAction); ?>_rule_input"
               value="<?php echo esc_attr($wpacuTaxonomyRuleKey); ?>">
        <span><?php esc_html_e('On entries assigned to any term in these taxonomies', 'wp-asset-clean-up-pro'); ?>:</span>
    </label>
    <ul>
        <?php foreach ((array)$wpacuTaxonomyStored[$wpacuTaxonomyRuleKey]['values'] as $wpacuTaxonomyScope) {
            if (!is_string($wpacuTaxonomyScope) || strpos($wpacuTaxonomyScope, ':') === false) { continue; }
            list($wpacuTaxonomyPostType, $wpacuTaxonomyName) = explode(':', $wpacuTaxonomyScope, 2);
            $wpacuTaxonomyObject = get_taxonomy($wpacuTaxonomyName);
            $wpacuTaxonomyTab = in_array($wpacuTaxonomyPostType, array('post', 'page'), true)
                ? ($wpacuTaxonomyPostType === 'post' ? 'posts' : 'pages') : 'custom_post_types';
            $wpacuTaxonomyEditUrl = \WpAssetCleanUpPro\Admin\PluginsManagerPageView::url(array(
                'wpacu_for' => $wpacuTaxonomyTab,
                'wpacu_scope' => 'all',
                'wpacu_post_type' => $wpacuTaxonomyPostType,
                'wpacu_edit_plugin' => $data['plugin_path']
            )) . '#wpacu-page-rule-' . md5($data['plugin_path'] . '|' . $wpacuTaxonomyRuleKey);
            ?>
            <li><?php echo esc_html($wpacuTaxonomyPostType.' — '.($wpacuTaxonomyObject ? $wpacuTaxonomyObject->labels->name : $wpacuTaxonomyName)); ?>
                <a href="<?php echo esc_url($wpacuTaxonomyEditUrl); ?>"><?php esc_html_e('Edit in By page', 'wp-asset-clean-up-pro'); ?></a>
            </li>
        <?php } ?>
    </ul>
</li>
