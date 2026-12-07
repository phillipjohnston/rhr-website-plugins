<?php
namespace WpAssetCleanUpPro;

use WpAssetCleanUp\LoadExceptions;
use WpAssetCleanUp\Misc;
use WpAssetCleanUp\MiscArray;

/**
 * Class MaintenancePro
 *
 * Pro-only maintenance logic.
 *
 * @package WpAssetCleanUpPro
 */
class MaintenancePro
{
    /**
     * Remove Pro-only load exceptions for an asset.
     *
     * @param string $assetHandle
     * @param string $assetType
     *
     * @return void
     */
    public static function removeAllProLoadExceptionsFor($assetHandle, $assetType)
    {
        // Any for taxonomies? (e.g. a site-wide rule is applied, and a load exception is set to load for any page of certain taxonomy, such as "category")
        // @since v1.2.5.3 Pro
        $wpacuTaxLoadExceptions = get_option(WPACU_PLUGIN_ID . '_tax_type_load_exceptions');

        if ($wpacuTaxLoadExceptions) {
            $wpacuTaxLoadExceptionsArray = @json_decode($wpacuTaxLoadExceptions, ARRAY_A);

            if ( ! empty($wpacuTaxLoadExceptionsArray) ) {
                foreach ($wpacuTaxLoadExceptionsArray as $dbTaxType => $dbList) {
                    foreach ($dbList as $dbAssetType => $dbValues) {
                        if ($assetType === $dbAssetType && array_key_exists($assetHandle, $dbValues)) {
                            unset($wpacuTaxLoadExceptionsArray[$dbTaxType][$dbAssetType][$assetHandle]);
                        }
                    }
                }
            }

            Misc::addUpdateOption(
                WPACU_PLUGIN_ID . '_tax_type_load_exceptions',
                wp_json_encode(MiscArray::filterList($wpacuTaxLoadExceptionsArray))
            );
        }

        // Load exception for all pages of [post] type having specific taxonomies set
        $wpacuPostTypeLoadExceptionsViaTax = LoadExceptions::getTaxonomyValuesAssocToPostTypeLoadExceptions();

        if ( ! empty($wpacuPostTypeLoadExceptionsViaTax) ) {
            foreach ($wpacuPostTypeLoadExceptionsViaTax as $postTypeDb => $assetsData) {
                if ( ! (isset($assetsData['styles']) || isset($assetsData['scripts'])) ) {
                    continue;
                }

                foreach ($assetsData as $assetTypeDb => $assetsValues) {
                    if ($assetTypeDb === $assetType && array_key_exists($assetHandle, $assetsValues)) {
                        unset($wpacuPostTypeLoadExceptionsViaTax[$postTypeDb][$assetTypeDb][$assetHandle]);
                    }
                }
            }

            Misc::addUpdateOption(
                WPACU_PLUGIN_ID . '_post_type_via_tax_load_exceptions',
                wp_json_encode(MiscArray::filterList($wpacuPostTypeLoadExceptionsViaTax))
            );
        }

        // Load exception for any author page
        // @since v1.2.5.3 Pro
        $wpacuAuthorTypeLoadExceptions = get_option(WPACU_PLUGIN_ID . '_author_type_load_exceptions');

        if ($wpacuAuthorTypeLoadExceptions) {
            $wpacuAuthorTypeLoadExceptionsArray = @json_decode($wpacuAuthorTypeLoadExceptions, ARRAY_A);

            $targetArray = isset($wpacuAuthorTypeLoadExceptionsArray[$assetType]) && is_array($wpacuAuthorTypeLoadExceptionsArray[$assetType])
                ? $wpacuAuthorTypeLoadExceptionsArray[$assetType]
                : array();

            if (in_array($assetHandle, $targetArray)) {
                $targetKey = array_search($assetHandle, $targetArray);
                unset($wpacuAuthorTypeLoadExceptionsArray[$assetType][$targetKey]); // clear the exception

                Misc::addUpdateOption(
                    WPACU_PLUGIN_ID . '_author_type_load_exceptions',
                    wp_json_encode(MiscArray::filterList($wpacuAuthorTypeLoadExceptionsArray))
                );
            }
        }
    }

    /**
     * Remove Pro-only bulk unload rules when all rules for an asset are removed.
     *
     * @param array  $wpacuBulkUnloadDataArray
     * @param string $assetHandle
     * @param string $assetType
     *
     * @return array
     */
    public static function filterBulkUnloadDataForRemoveAllRules($wpacuBulkUnloadDataArray, $assetHandle, $assetType)
    {
        if ( empty($wpacuBulkUnloadDataArray[$assetType]) ) {
            return $wpacuBulkUnloadDataArray;
        }

        foreach ($wpacuBulkUnloadDataArray[$assetType] as $unloadBulkType => $unloadBulkValues) {
            if (in_array($unloadBulkType, array('date', '404', 'search')) || (strpos($unloadBulkType, 'custom_post_type_archive_') !== false)) {
                if (in_array($assetHandle, $unloadBulkValues)) {
                    $targetKey = array_search($assetHandle, $unloadBulkValues);
                    unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType][$targetKey]);
                }
            } elseif ($unloadBulkType === 'taxonomy') {
                foreach ($unloadBulkValues as $taxonomyType => $assetHandles) {
                    if (in_array($assetHandle, $assetHandles)) {
                        $targetKey = array_search($assetHandle, $assetHandles);
                        unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType][$taxonomyType][$targetKey]);
                    }
                }
            } elseif ($unloadBulkType === 'author' && ! empty($unloadBulkValues['all'])) {
                if (in_array($assetHandle, $unloadBulkValues['all'])) {
                    $targetKey = array_search($assetHandle, $unloadBulkValues['all']);
                    unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType]['all'][$targetKey]);
                }
            }
        }

        return $wpacuBulkUnloadDataArray;
    }

    /**
     * Remove Pro-only redundant bulk unload rules while keeping site-wide rules.
     *
     * @param array  $wpacuBulkUnloadDataArray
     * @param string $assetHandle
     * @param string $assetType
     *
     * @return array
     */
    public static function filterBulkUnloadDataForRemoveAllRedundantUnloadRules($wpacuBulkUnloadDataArray, $assetHandle, $assetType)
    {
        if ( empty($wpacuBulkUnloadDataArray[$assetType]) ) {
            return $wpacuBulkUnloadDataArray;
        }

        foreach ($wpacuBulkUnloadDataArray[$assetType] as $unloadBulkType => $unloadBulkValues) {
            if ($unloadBulkType === 'post_type_via_tax') {
                foreach ($unloadBulkValues as $postType => $assetHandlesValues) {
                    if (isset($assetHandlesValues[$assetHandle]) && is_array($assetHandlesValues[$assetHandle])) {
                        unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType][$postType][$assetHandle]);
                    }
                }
            } elseif (in_array($unloadBulkType, array('date', '404', 'search')) || (strpos($unloadBulkType, 'custom_post_type_archive_') !== false)) {
                if (in_array($assetHandle, $unloadBulkValues)) {
                    $targetKey = array_search($assetHandle, $unloadBulkValues);
                    unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType][$targetKey]);
                }
            } elseif ($unloadBulkType === 'taxonomy') {
                foreach ($unloadBulkValues as $taxonomyType => $assetHandles) {
                    if (in_array($assetHandle, $assetHandles)) {
                        $targetKey = array_search($assetHandle, $assetHandles);
                        unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType][$taxonomyType][$targetKey]);
                    }
                }
            } elseif ($unloadBulkType === 'author' && ! empty($unloadBulkValues['all'])) {
                foreach ($unloadBulkValues['all'] as $assetHandles) {
                    if (in_array($assetHandle, $assetHandles)) {
                        $targetKey = array_search($assetHandle, $assetHandles);
                        unset($wpacuBulkUnloadDataArray[$assetType][$unloadBulkType]['all'][$targetKey]);
                    }
                }
            }
        }

        return $wpacuBulkUnloadDataArray;
    }
}
