<?php
namespace WpAssetCleanUpPro\Admin;

/**
 * Keeps a small, key-bound snapshot for local license-plan announcement targeting.
 */
class LicenseInfoPro
{
    /**
     * Stored independently from the existing license key and activation status.
     */
    const OPTION_KEY = WPACU_PLUGIN_ID . '_pro_license_info';

    /**
     * Invalidate snapshots when the key changes and expose local targeting flags.
     *
     * @return void
     */
    public static function registerHooks()
    {
        add_action('updated_option', array(__CLASS__, 'optionUpdated'), 10, 3);
        add_action('added_option', array(__CLASS__, 'optionAdded'), 10, 2);
        add_action('deleted_option', array(__CLASS__, 'optionDeleted'));
        add_filter('wpacu_internal_plugin_usage_data', array(__CLASS__, 'announcementUsageData'), 10, 2);
    }

    /**
     * Clear information belonging to a replaced key.
     *
     * @param string $option Option name.
     * @param mixed $oldValue Previous value.
     * @param mixed $newValue Current value.
     *
     * @return void
     */
    public static function optionUpdated($option, $oldValue, $newValue)
    {
        if ($option === WPACU_PLUGIN_ID . '_pro_license_key' && $oldValue !== $newValue) {
            self::optionDeleted($option);
        }
    }

    /**
     * A newly stored key has no verified snapshot yet.
     *
     * @param string $option Option name.
     * @param mixed $value Added value.
     *
     * @return void
     */
    public static function optionAdded($option, $value)
    {
        self::optionDeleted($option);
    }

    /**
     * The plan, renewal URL and cached status response all belong to one key.
     *
     * @param string $option Deleted option name.
     *
     * @return void
     */
    public static function optionDeleted($option)
    {
        if ($option === WPACU_PLUGIN_ID . '_pro_license_key') {
            delete_option(self::OPTION_KEY);
            delete_option(WPACU_PLUGIN_ID . '_pro_license_renewal_link');
            delete_option(WPACU_PLUGIN_ID . '_pro_license_response');
        }
    }

    /**
     * Accept a successful HTTP response only for the currently stored license key.
     * Missing or malformed response data leaves the last known snapshot intact.
     *
     * @param string $licenseKey Key used in the request.
     * @param mixed $data Decoded license-server response.
     *
     * @return void
     */
    public static function remember($licenseKey, $data)
    {
        $currentKey = get_option(WPACU_PLUGIN_ID . '_pro_license_key', '');

        if ( ! is_string($licenseKey) || trim($licenseKey) === '' || ! is_string($currentKey)
            || trim($currentKey) !== trim($licenseKey) || ! is_object($data)
            || ! isset($data->license) || ! is_string($data->license) ) {
            return;
        }

        if (isset($data->item_id) && self::nonNegativeInteger($data->item_id) !== (int)WPACU_PRO_PLUGIN_STORE_ITEM_ID) {
            return;
        }

        if (in_array($data->license, array('invalid', 'disabled', 'revoked', 'deactivated', 'missing'), true)) {
            delete_option(self::OPTION_KEY);
            return;
        }

        if ( ! in_array($data->license, array('valid', 'active', 'expired', 'inactive', 'site_inactive'), true) ) {
            return;
        }

        $priceId = isset($data->price_id) ? self::nonNegativeInteger($data->price_id) : null;

        if ($priceId === null) {
            return;
        }

        // Confirmed store variation IDs: annual 1/2/3 and legacy biennial 4/5/6.
        // Never infer a named plan from a site limit or from the license status.
        $plans = array(1 => 'single', 2 => 'plus', 3 => 'unlimited', 4 => 'single', 5 => 'plus', 6 => 'unlimited');
        $limit = isset($data->license_limit) ? self::nonNegativeInteger($data->license_limit) : null;
        $info  = array(
            'plan'         => isset($plans[$priceId]) ? $plans[$priceId] : '',
            'price_id'     => $priceId,
            'license_limit' => $limit,
            'checked_at'   => time(),
            'key_hash'     => hash('sha256', trim($licenseKey)),
        );

        if (isset($data->expires) && is_string($data->expires)
            && ($data->expires === 'lifetime' || preg_match('/^\d{4}-\d{2}-\d{2}(?: \d{2}:\d{2}:\d{2})?$/D', $data->expires))) {
            $info['expires'] = $data->expires;
        }

        update_option(self::OPTION_KEY, $info, false);
    }

    /**
     * Read only the snapshot bound to the current key; never contact the server.
     *
     * @return array Empty when the key is missing, replaced or not yet checked.
     */
    public static function getInfo()
    {
        $key  = get_option(WPACU_PLUGIN_ID . '_pro_license_key', '');
        $info = get_option(self::OPTION_KEY, array());

        if ( ! is_string($key) || trim($key) === '' || ! is_array($info)
            || ! isset($info['key_hash']) || ! is_string($info['key_hash'])
            || ! hash_equals(hash('sha256', trim($key)), $info['key_hash']) ) {
            return array();
        }

        return $info;
    }

    /**
     * Supply boolean plan conditions understood by the existing numeric rule engine.
     *
     * @param array $usageData Existing local usage measurements.
     * @param array $conditions Announcement conditions.
     *
     * @return array Usage data including requested plan flags.
     */
    public static function announcementUsageData($usageData, $conditions)
    {
        $info = self::getInfo();
        $plan = isset($info['plan']) && is_string($info['plan']) ? $info['plan'] : '';

        foreach (array('single', 'plus', 'unlimited') as $candidate) {
            $rule = 'license_plan_is_' . $candidate;

            if (isset($conditions['rules'][$rule])) {
                $usageData[$rule] = $plan === $candidate ? 1 : 0;
            }
        }

        return $usageData;
    }

    /**
     * Parse server integers without treating false, decimals or malformed text as zero.
     *
     * @param mixed $value Server field.
     *
     * @return int|null
     */
    private static function nonNegativeInteger($value)
    {
        if (is_int($value) && $value >= 0) {
            return $value;
        }

        if (is_string($value) && preg_match('/^(0|[1-9][0-9]*)$/D', $value) && (string)(int)$value === $value) {
            return (int)$value;
        }

        return null;
    }
}
