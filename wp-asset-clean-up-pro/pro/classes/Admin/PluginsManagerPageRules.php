<?php
namespace WpAssetCleanUpPro\Admin;

/** Apply contextual edits to the latest plugin rules, without replacing unrelated scopes. */
class PluginsManagerPageRules
{
    /**
     * Stable taxonomy names, including saved scopes whose provider is currently unloaded.
     * Never enumerate terms or accept unavailable choices from the submitted form.
     *
     * @param string $postType
     * @param array $savedValues Server-stored values for this plugin and rule only.
     *
     * @return array
     */
    public static function taxonomyChoices($postType, $savedValues = array())
    {
        $choices = array();

        foreach (get_object_taxonomies($postType, 'objects') as $taxonomy) {
            if ( ! $taxonomy->public || ! $taxonomy->show_ui ) {
                continue;
            }

            $choices[$postType . ':' . $taxonomy->name] = $taxonomy->labels->name . ' (' . $taxonomy->name . ')';
        }

        foreach ($savedValues as $value) {
            if ( ! is_string($value) || isset($choices[$value]) ) {
                continue;
            }

            $parts = explode(':', $value);

            if (count($parts) === 2 && $parts[0] === $postType && $parts[1] !== '') {
                $choices[$value] = sprintf(__('%s (currently unavailable)', 'wp-asset-clean-up-pro'), $parts[1]);
            }
        }

        return $choices;
    }

    /**
     * By plugin has no editor for these scoped rules yet; its full-row POST must retain them.
     *
     * @param array $stored
     * @param array $submitted
     *
     * @return array
     */
    public static function retainPageTaxonomyRules($stored, $submitted)
    {
        foreach (array('unload_via_post_tax', 'load_via_post_tax') as $key) {
            unset($submitted[$key]);

            $statuses            = isset($submitted['status']) ? array_filter((array)$submitted['status'], 'is_string') : array();
            $submitted['status'] = array_values(array_diff($statuses, array($key)));

            if ( in_array($key, self::statuses($stored), true) && ! empty($stored[$key]['values']) ) {
                $submitted[$key]       = $stored[$key];
                $submitted['status'][] = $key;
            }
        }

        return $submitted;
    }

    /**
     * @param string $taxonomy
     *
     * @return string
     */
    public static function taxonomyValue($taxonomy)
    {
        $common = function_exists('wpacuGetCommonTaxonomies')
            ? wpacuGetCommonTaxonomies()
            : array('category', 'post_tag', 'product_cat', 'product_tag', 'download_category', 'download_tag');

        return in_array($taxonomy, $common, true) ? $taxonomy . '_all' : $taxonomy;
    }

    /**
     * Server-owned scopes: the browser never chooses the target IDs of a fixed control.
     *
     * @param array $context
     * @param array $rule Latest server-stored row for the plugin being edited.
     *
     * @return array
     */
    public static function controls($context, $rule = array())
    {
        $scopes = array(substr($context['unload_key'], 7) => $context['values'], 'site_wide' => null);

        if ( ! empty($context['post_type']) ) {
            $scopes['via_post_type'] = array($context['post_type']);
        }

        if ( ! empty($context['is_homepage']) ) {
            $scopes['home_page'] = null;
        }

        if ( ! empty($context['taxonomy']) ) {
            $scopes['via_tax'] = array(self::taxonomyValue($context['taxonomy']));
        }

        if ( ! empty($context['author_id']) ) {
            $scopes['via_archive'] = array('author');
        }

        $out = array();

        foreach (array('unload', 'load') as $action) {
            foreach ($scopes as $suffix => $values) {
                if ($action === 'load' && $suffix === 'site_wide') {
                    continue;
                }

                $out[$action . '_' . $suffix] = array('kind' => 'fixed', 'values' => $values);
            }

            if ( ! empty($context['post_type']) ) {
                $out[$action . '_via_post_tax_term'] = array('kind' => 'terms');

                $key         = $action . '_via_post_tax';
                $savedValues = in_array($key, self::statuses($rule), true) && isset($rule[$key]['values'])
                    ? (array)$rule[$key]['values'] : array();
                $choices     = self::taxonomyChoices($context['post_type'], $savedValues);

                if ($choices) {
                    $out[$action . '_via_post_tax'] = array(
                        'kind'      => 'taxonomies',
                        'choices'   => $choices,
                        'post_type' => $context['post_type']
                    );
                }
            }

            $out[$action . '_via_regex']          = array('kind' => 'text');
            $out[$action . '_logged_in']          = array('kind' => 'fixed', 'values' => null);
            $out[$action . '_logged_in_via_role'] = array('kind' => 'roles');
        }

        return $out;
    }

    /**
     * Merge explicit control deltas into the latest stored row, including multi-value rules.
     *
     * @param array $rule
     * @param array $changes
     * @param array $definitions
     *
     * @return array
     * @throws \InvalidArgumentException
     */
    private static function applyControls($rule, $changes, $definitions)
    {
        if ( ! is_array($changes) ) {
            throw new \InvalidArgumentException('Invalid rule controls.');
        }

        foreach ($changes as $key => $change) {
            if ( ! isset($definitions[$key]) || ! is_array($change) || ! isset($change['initial'])
                || ! in_array($change['initial'], array('0', '1'), true)
                || (isset($change['enabled']) && $change['enabled'] !== '1') ) {
                throw new \InvalidArgumentException('Invalid rule control. Reload the manager.');
            }

            $definition = $definitions[$key];
            $enabled    = isset($change['enabled']);
            $initial    = $change['initial'] === '1';
            $status     = self::statuses($rule);
            $active     = in_array($key, $status, true);

            if ($definition['kind'] === 'fixed') {
                if ($enabled === $initial) {
                    continue;
                }

                if ($definition['values'] !== null) {
                    $values  = $active && isset($rule[$key]['values']) ? (array)$rule[$key]['values'] : array();
                    $values  = $enabled ? array_merge($values, $definition['values']) : array_diff($values, $definition['values']);
                    $values  = array_values(array_unique($values));
                    $enabled = ! empty($values);

                    if ($enabled) {
                        $rule[$key]['values'] = $values;
                    }
                }
            } else {
                if ( ! isset($change['initial_value']) || ! is_string($change['initial_value']) ) {
                    throw new \InvalidArgumentException('Incomplete rule values.');
                }

                if ($definition['kind'] === 'text') {
                    if ( ! isset($change['value']) || ! is_string($change['value']) ) {
                        throw new \InvalidArgumentException('Invalid URL rules.');
                    }

                    // Native form submissions normalize line endings to CRLF.
                    $old   = str_replace(array("\r\n", "\r"), "\n", $change['initial_value']);
                    $value = str_replace(array("\r\n", "\r"), "\n", $change['value']);

                    if ($enabled === $initial && $old === $value) {
                        continue;
                    }

                    // A text area is one shared rule. Do not silently overwrite a concurrent edit.
                    $current = isset($rule[$key]['value']) ? str_replace(array("\r\n", "\r"), "\n", $rule[$key]['value']) : '';

                    if ($current !== $old) {
                        throw new \InvalidArgumentException('URL rules changed in another session. Reload the manager before saving.');
                    }

                    $enabled = $enabled && trim($value) !== '';

                    if ($enabled) {
                        $rule[$key]['value'] = $value;
                    }
                } else {
                    $old   = json_decode($change['initial_value'], true);
                    $value = isset($change['values']) ? $change['values'] : array();

                    foreach (array($old, $value) as $list) {
                        if ( ! is_array($list) ) {
                            throw new \InvalidArgumentException('Invalid selected values.');
                        }

                        foreach ($list as $item) {
                            if ( ! is_scalar($item) || ($definition['kind'] === 'terms' && (! ctype_digit((string)$item) || (int)$item < 1))
                                || ($definition['kind'] === 'roles' && ! preg_match('/^[a-zA-Z0-9_-]+$/D', (string)$item)) ) {
                                throw new \InvalidArgumentException('Invalid selected value.');
                            }
                        }
                    }

                    $old   = array_map('strval', $old);
                    $value = array_map('strval', $value);

                    if ($definition['kind'] === 'taxonomies') {
                        // The initial list is client input too: it must not remove another post type's rules.
                        foreach (array_merge($old, $value) as $item) {
                            if ( ! isset($definition['choices'][$item]) ) {
                                throw new \InvalidArgumentException('The selected taxonomy is not available for this post type. Reload the manager.');
                            }
                        }
                    }

                    sort($old);
                    sort($value);

                    if ($enabled === $initial && $old === $value) {
                        continue;
                    }

                    $current = $active && isset($rule[$key]['values']) ? (array)$rule[$key]['values'] : array();

                    // Apply set deltas: retain concurrent additions AND removals.
                    $remove  = $enabled ? array_diff($old, $value) : $old;
                    $add     = $enabled ? ($initial ? array_diff($value, $old) : $value) : array();
                    $values  = array_merge(array_diff($current, $remove), $add);
                    $values  = array_values(array_unique($values));
                    $enabled = ! empty($values);

                    if ($enabled) {
                        $rule[$key]['values'] = $values;
                    }
                }
            }

            if ($enabled) {
                $status[] = $key;
            } else {
                $status = array_diff($status, array($key));
                unset($rule[$key]);
            }

            $rule['status'] = array_values(array_unique($status));
        }

        return $rule;
    }

    /**
     * @param array $rule
     *
     * @return array
     */
    public static function statuses($rule)
    {
        $status = isset($rule['status']) ? array_values(array_filter((array)$rule['status'], 'is_string')) : array();

        foreach (array('load_via_regex', 'load_logged_in') as $legacyKey) {
            if ( ! empty($rule[$legacyKey]['enable']) ) {
                $status[] = $legacyKey;
            }
        }

        return array_values(array_unique($status));
    }

    /**
     * @param array      $rule
     * @param string     $key
     * @param array|null $values
     *
     * @return bool
     */
    public static function isSelected($rule, $key, $values)
    {
        if ( ! in_array($key, self::statuses($rule), true) ) {
            return false;
        }

        return $values === null || ! empty(array_intersect(
            (array)$values,
            isset($rule[$key]['values']) ? (array)$rule[$key]['values'] : array()
        ));
    }

    /**
     * Returns complete rows for changed plugins only; the caller retains all other rows.
     *
     * @param array $existing
     * @param array $changes
     * @param array $context
     * @param array $allowedPaths
     *
     * @return array
     * @throws \InvalidArgumentException
     */
    public static function apply($existing, $changes, $context, $allowedPaths)
    {
        $pairs  = array(
            'home_page', 'via_post', 'via_post_type', 'via_post_tax_term',
            'via_tax_term', 'via_tax', 'via_archive', 'via_author_archive'
        );
        $suffix = substr($context['unload_key'], 7);

        if ( ! in_array($suffix, $pairs, true) || $context['load_key'] !== 'load_' . $suffix
            || ($context['values'] !== null && (! is_array($context['values']) || ! $context['values'])) ) {
            throw new \InvalidArgumentException('Invalid rule context.');
        }

        if ( ! is_array($changes) ) {
            throw new \InvalidArgumentException('Invalid plugin changes.');
        }

        $updated = array();

        foreach ($changes as $path => $change) {
            if ( ! in_array($path, $allowedPaths, true) || ! is_array($change) ) {
                throw new \InvalidArgumentException('A selected plugin is no longer available. Reload this page.');
            }

            if (isset($change['controls'])) {
                $rule = isset($existing[$path]) && is_array($existing[$path]) ? $existing[$path] : array();
                $next = self::applyControls($rule, $change['controls'], self::controls($context, $rule));

                if ($next !== $rule) {
                    $updated[$path] = $next;
                }

                continue;
            }

            foreach (array('initial_unload', 'initial_load') as $field) {
                if ( ! isset($change[$field]) || ! in_array($change[$field], array('0', '1'), true) ) {
                    throw new \InvalidArgumentException('Incomplete plugin changes. Reload this page.');
                }
            }

            $rule    = isset($existing[$path]) && is_array($existing[$path]) ? $existing[$path] : array();
            $changed = false;

            foreach (array('unload', 'load') as $action) {
                if (isset($change[$action]) && $change[$action] !== '1') {
                    throw new \InvalidArgumentException('Invalid rule state.');
                }

                $enabled = isset($change[$action]);

                if ($enabled === ($change['initial_' . $action] === '1')) {
                    continue; // Do not overwrite edits made elsewhere since this page was opened.
                }

                $key    = $context[$action . '_key'];
                $status = self::statuses($rule);
                $active = in_array($key, $status, true);

                if ($context['values'] === null) {
                    if ($enabled) {
                        $status[] = $key;
                    } else {
                        $status = array_diff($status, array($key));
                        unset($rule[$key]);
                    }
                } else {
                    // An inactive payload must not reactivate rules for unrelated pages.
                    $values = $active && isset($rule[$key]['values']) ? (array)$rule[$key]['values'] : array();
                    $values = $enabled ? array_merge($values, $context['values']) : array_diff($values, $context['values']);
                    $values = array_values(array_unique($values));

                    if ($values) {
                        $rule[$key]['values'] = $values;
                        $status[]             = $key;
                    } else {
                        unset($rule[$key]);
                        $status = array_diff($status, array($key));
                    }
                }

                $rule['status'] = array_values(array_unique($status));
                $changed        = true;
            }

            if ($changed) {
                $updated[$path] = $rule;
            }
        }

        return $updated;
    }
}
