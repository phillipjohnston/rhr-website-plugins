<?php
namespace WpAssetCleanUpPro\Admin;

use WpAssetCleanUp\Admin\ProDataCleanup;
use WpAssetCleanUp\Admin\SiteOptionLock;

/** Serialize local license writes and bind remote responses and forms to the same activation. */
class LicenseStatePro
{
    /**
     * An opaque site-local identity, including while no license key is stored.
     */
    const GENERATION_OPTION = ProDataCleanup::LICENSE_GENERATION_OPTION;

    private static $displayStates = array();

    private $lock;

    /**
     * @return string
     */
    private static function lockName()
    {
        return SiteOptionLock::licenseName();
    }

    /**
     * Read both rows in one primary-database snapshot, bypassing the request's option cache.
     *
     * @return array|false
     */
    private static function snapshot()
    {
        global $wpdb;

        if (is_callable(array($wpdb, 'send_reads_to_primaries'))) {
            $wpdb->send_reads_to_primaries();
        } elseif (is_callable(array($wpdb, 'send_reads_to_masters'))) {
            $wpdb->send_reads_to_masters();
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT option_name, option_id, option_value FROM {$wpdb->options} WHERE option_name IN (%s, %s)",
            WPACU_PLUGIN_ID . '_pro_license_key', self::GENERATION_OPTION
        ), ARRAY_A);
        if ( $wpdb->last_error !== '' || ! is_array($rows) ) {
            return false;
        }

        $state = array('option_id' => '', 'option_value' => '', 'generation' => '');
        foreach ($rows as $row) {
            if ($row['option_name'] === self::GENERATION_OPTION) {
                $state['generation'] = $row['option_value'];
            } else {
                $state['option_id']    = (string)$row['option_id'];
                $state['option_value'] = $row['option_value'];
            }
        }
        return $state;
    }

    /**
     * Observe an identity before making a request. Initialize it once on a legacy site
     * or after removal. A stale response or form must never initialize it again.
     *
     * @param bool $initialize Whether this is a fresh observation.
     *
     * @return array|false
     */
    public static function readKey($initialize = true)
    {
        $state = self::snapshot();
        if ( ! $state || $state['generation'] !== '' || ! $initialize ) {
            return $state;
        }

        $lock = SiteOptionLock::acquire(self::lockName());
        if ( ! $lock ) {
            return false;
        }

        $state = self::snapshot();
        if ( ! $state || $state['generation'] !== '' ) {
            return $state;
        }

        global $wpdb;

        $state['generation'] = wp_generate_uuid4();
        $inserted            = $wpdb->insert($wpdb->options, array(
            'option_name' => self::GENERATION_OPTION, 'option_value' => $state['generation'], 'autoload' => 'no'
        ));
        wp_cache_delete('notoptions', 'options');
        return $inserted === 1 ? $state : false;
    }

    /**
     * Use the same identity for the masked key and every form in one page render.
     *
     * @return array|false
     */
    public static function displayState()
    {
        $name = self::lockName();
        if ( ! array_key_exists($name, self::$displayStates) ) {
            self::$displayStates[$name] = self::readKey();
        }
        return self::$displayStates[$name];
    }

    /**
     * @param string $operation Form operation.
     * @param array|false $state Observed license identity.
     *
     * @return string
     */
    public static function nonceAction($operation, $state)
    {
        return 'wpacu_license_' . $operation . '_' . wp_hash(self::lockName() . '|' . serialize($state));
    }

    /**
     * Keep the returned guard alive until all state and cache changes have completed.
     *
     * @param array|false $expectedKey Identity observed before the request.
     *
     * @return self|false
     */
    public static function acquire($expectedKey)
    {
        if ( ! $expectedKey || $expectedKey['generation'] === '' ) {
            return false;
        }

        $lock = SiteOptionLock::acquire(self::lockName());
        if ( ! $lock || self::snapshot() !== $expectedKey ) {
            return false;
        }

        foreach (array('key', 'status', 'info', 'renewal_link', 'response') as $suffix) {
            wp_cache_delete(WPACU_PLUGIN_ID . '_pro_license_' . $suffix, 'options');
        }
        wp_cache_delete('alloptions', 'options');
        wp_cache_delete('notoptions', 'options');

        $guard       = new self();
        $guard->lock = $lock;
        return $guard;
    }

    /**
     * Clear the old generation before an identity change under the held lock. Fresh
     * observers create a new generation once this writer releases the lock, even if
     * the site ends up with the same key or with an empty license slot again.
     *
     * @return bool
     */
    public function invalidate()
    {
        global $wpdb;

        if ( ! $this->lock->isOwned() ) {
            return false;
        }

        $deleted = $wpdb->delete($wpdb->options, array('option_name' => self::GENERATION_OPTION));
        wp_cache_delete(self::GENERATION_OPTION, 'options');
        return $deleted === 1;
    }
}
