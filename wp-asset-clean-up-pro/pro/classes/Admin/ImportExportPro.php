<?php
namespace WpAssetCleanUpPro\Admin;

/** Compatibility entry points; persistent data transfer is shared with Lite. */
class ImportExportPro extends \WpAssetCleanUp\Admin\StoredProDataTransfer
{
    public static function validateAlternativeAssetsImport($error, $valuesArray)
    {
        return \WpAssetCleanUp\Admin\AlternativeAssetsTransfer::validateImport($error, $valuesArray);
    }
}
