<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\ObjectCache;

/**
 *
 */
class ObjectCachePro
{
    /**
     * @param string $key
     * @param mixed  $data
     *
     * @return void
     */
    public static function cacheAddToArray($key, $data)
    {
        if ($allData = ObjectCache::wpacu_cache_get($key)) {
            $allData[] = $data; // append the value to the list
        } else {
            $allData = array($data); // first time when a value is added to the list
        }

        $allData = array_unique($allData);

        ObjectCache::wpacu_cache_delete($key);
        ObjectCache::wpacu_cache_add($key, $allData);
    }
}
