<?php
// Contextual controls use the same unload-then-exceptions flow as the CSS/JS Manager.
if (!isset($definition, $key, $rule, $context, $path)) { exit; }
$kind = $definition['kind'];
$selected = $kind === 'fixed'
    ? \WpAssetCleanUpPro\Admin\PluginsManagerPageRules::isSelected($rule, $key, $definition['values'])
    : in_array($key, \WpAssetCleanUpPro\Admin\PluginsManagerPageRules::statuses($rule), true);
$name = 'wpacu_plugins_page['.$path.'][controls]['.$key.']';
$id = 'wpacu-page-rule-'.md5($path.'|'.$key);
$value = $kind === 'text' ? (isset($rule[$key]['value']) ? $rule[$key]['value'] : '')
    : (isset($rule[$key]['values']) ? (array)$rule[$key]['values'] : array());
if ($kind === 'taxonomies') {
    // Other post types share storage, but do not belong in this page's controls or submitted initial values.
    $value = array_values(array_intersect($value, array_keys($definition['choices'])));
    $selected = $selected && !empty($value);
}
$isUnload = strpos($key, 'unload_') === 0;
$loadMatch = 'fixed';
$matchValues = array();
$initialMatch = true;
if (!$isUnload) {
    if ($kind === 'taxonomies') {
        // Match MU's conservative load exception while mixed update files lack the helper.
        if (function_exists('wpacuGetPostTaxonomyScopeValuesEarly')) {
            $loadMatch   = 'values';
            $matchValues = wpacuGetPostTaxonomyScopeValuesEarly($context['post_id'], $context['post_type']);
        }
    } elseif ($kind === 'terms' || $kind === 'roles') {
        $loadMatch = 'values';
        $matchValues = $kind === 'terms' ? $context['term_taxonomy_ids'] : wp_get_current_user()->roles;
    } elseif ($kind === 'text') {
        // PHP/PCRE remains the authority; do not reinterpret these expressions in JavaScript.
        $loadMatch = 'saved-text';
        $uri = $context['url'] ? wp_parse_url($context['url'], PHP_URL_PATH) : '';
        $query = $context['url'] ? wp_parse_url($context['url'], PHP_URL_QUERY) : '';
        if ($query) { $uri .= '?'.$query; }
        if (function_exists('wpacuPluginManagerRequestUri')) { $uri = wpacuPluginManagerRequestUri($uri); }
        $initialMatch = $uri && function_exists('wpacuPregMatchInput') && wpacuPregMatchInput($value, $uri);
    } elseif ($key === 'load_logged_in') {
        $initialMatch = is_user_logged_in();
    }
}
?>
<div class="wpacu-pm-page-rule<?php echo $kind !== 'fixed' ? ' wpacu-pm-page-rule--expanded' : ''; ?>" data-rule-key="<?php echo esc_attr($key); ?>">
    <input type="hidden" name="<?php echo esc_attr($name); ?>[initial]" value="<?php echo $selected ? '1' : '0'; ?>">
    <label for="<?php echo esc_attr($id); ?>">
        <input id="<?php echo esc_attr($id); ?>" type="checkbox"
               name="<?php echo esc_attr($name); ?>[enabled]" value="1"
               data-rule-action="<?php echo $isUnload ? 'unload' : 'load'; ?>"
               <?php if (!$isUnload) { ?>data-load-match="<?php echo esc_attr($loadMatch); ?>" data-initial-match="<?php echo $initialMatch ? '1' : '0'; ?>" data-match-values="<?php echo esc_attr(wp_json_encode(array_map('strval', (array)$matchValues))); ?>"<?php } ?>
               data-initial="<?php echo $selected ? '1' : '0'; ?>" <?php checked($selected); ?>
               <?php if ($kind !== 'fixed') { ?>aria-controls="<?php echo esc_attr($id); ?>-fields" aria-expanded="<?php echo $selected ? 'true' : 'false'; ?>"<?php } ?>>
        <span><?php echo esc_html(\WpAssetCleanUpPro\Admin\PluginsManagerPageView::controlLabel($key, $context)) . ($kind !== 'fixed' ? ':' : ''); ?></span>
        <?php if ($kind === 'fixed' && $key !== 'unload_via_post_type' && $definition['values'] !== null && $key !== $context[$isUnload ? 'unload_key' : 'load_key']) { ?>
            <small>* <?php echo $isUnload ? esc_html__('bulk unload', 'wp-asset-clean-up-pro') : esc_html__('bulk rule', 'wp-asset-clean-up-pro'); ?></small>
        <?php } ?>
    </label>
    <?php if ($kind !== 'fixed') { ?>
        <input type="hidden" name="<?php echo esc_attr($name); ?>[initial_value]" value="<?php echo esc_attr($kind === 'text' ? $value : wp_json_encode(array_values($value))); ?>">
        <div class="wpacu-pm-page-rule-fields" id="<?php echo esc_attr($id); ?>-fields"<?php if (!$selected) { ?> hidden<?php } ?>>
        <?php if ($kind === 'text') { ?>
            <textarea name="<?php echo esc_attr($name); ?>[value]" rows="3"
                      aria-label="<?php esc_attr_e('Request URI rules', 'wp-asset-clean-up-pro'); ?>"
                      data-initial="<?php echo esc_attr($value); ?>"><?php echo esc_textarea($value); ?></textarea>
            <p class="description"><?php esc_html_e('One rule per line. Plain URI strings and RegEx patterns are supported. Applies across the website.', 'wp-asset-clean-up-pro'); ?></p>
        <?php } else {
            $choices = $kind === 'terms' ? \WpAssetCleanUpPro\Admin\PluginsManagerPageView::termOptions($value, $context['post_type']) : wp_roles()->get_names();
            if ($kind === 'taxonomies') { $choices = $definition['choices']; }
            // Keep removed roles visible so editing another selection cannot silently delete them.
            if ($kind !== 'terms') {
                foreach ($value as $saved) { if (!isset($choices[$saved])) { $choices[$saved] = $saved; } }
            }
            ?>
            <select multiple name="<?php echo esc_attr($name); ?>[values][]"
                    data-rule-select="<?php echo esc_attr($kind); ?>"
                    data-initial="<?php echo esc_attr(wp_json_encode(array_map('strval', array_values($value)))); ?>"
                    <?php if ($kind === 'terms') { ?>data-post-type="<?php echo esc_attr($context['post_type']); ?>"<?php } ?>
                    data-placeholder="<?php echo esc_attr($kind === 'taxonomies' ? __('Choose taxonomies…', 'wp-asset-clean-up-pro') : ($kind === 'terms' ? __('Choose taxonomy terms…', 'wp-asset-clean-up-pro') : __('Choose user roles…', 'wp-asset-clean-up-pro'))); ?>"
                    aria-label="<?php echo esc_attr($kind === 'taxonomies' ? __('Taxonomies', 'wp-asset-clean-up-pro') : ($kind === 'terms' ? __('Taxonomy terms', 'wp-asset-clean-up-pro') : __('User roles', 'wp-asset-clean-up-pro'))); ?>">
                <?php if ($kind === 'terms') { foreach ($choices as $group) { ?>
                    <optgroup label="<?php echo esc_attr($group['label']); ?>">
                        <?php foreach ($group['terms'] as $choice => $term) { ?>
                            <option value="<?php echo esc_attr($choice); ?>" <?php selected(in_array((string)$choice, array_map('strval', $value), true)); ?>><?php
                                echo str_repeat('&nbsp;', 3 * $term['depth']).esc_html($term['name']);
                                if ($term['count'] !== null) { echo '&nbsp;&nbsp;('.esc_html(number_format_i18n($term['count'])).')'; }
                            ?></option>
                        <?php } ?>
                    </optgroup>
                <?php } } else { foreach ($choices as $choice => $label) { ?>
                    <option value="<?php echo esc_attr($choice); ?>" <?php selected(in_array((string)$choice, array_map('strval', $value), true)); ?>><?php echo esc_html($label); ?></option>
                <?php } } ?>
            </select>
            <?php if ($kind === 'taxonomies') { ?>
                <p class="description"><?php esc_html_e('Matches entries assigned to at least one term in any selected taxonomy, including terms added later. Applies only to this post type, not to taxonomy archive pages.', 'wp-asset-clean-up-pro'); ?></p>
            <?php } ?>
            <?php if ($kind === 'terms') { ?>
                <div class="wpacu-pm-page-term-search" hidden>
                    <label><?php echo esc_html(sprintf(__('Search taxonomy terms for "%s"', 'wp-asset-clean-up-pro'), $context['post_type'])); ?>:
                        <input type="search" autocomplete="off">
                    </label>
                    <p role="status" aria-live="polite"></p>
                    <ul></ul>
                </div>
                <p class="description"><?php echo esc_html(sprintf(__('The picker lists taxonomies registered to "%s". Previously saved terms are retained. Shared taxonomy terms can also match other post types, as in By plugin.', 'wp-asset-clean-up-pro'), $context['post_type'])); ?></p>
            <?php } ?>
        <?php } ?>
        </div>
    <?php } ?>
</div>
