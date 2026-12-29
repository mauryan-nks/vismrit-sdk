<?php

declare(strict_types=1);

namespace Vismrit\CodeIgniter4\Config;

use CodeIgniter\Config\BaseService;
use Vismrit\CodeIgniter4\Libraries\VismritSdkLibrary;

/**
 * CodeIgniter 4 service factory (`\Config\Services::vismrit()` or `Vismrit\CodeIgniter4\Config\Services::vismrit()`).
 */
class Services extends BaseService
{
    public static function vismrit(?VismritSdk $config = null, bool $getShared = true): VismritSdkLibrary
    {
        if ($getShared) {
            return static::getSharedInstance('vismrit', $config);
        }

        $resolved = $config ?? (function_exists('config') ? config(VismritSdk::class) : null) ?? new VismritSdk();
        return new VismritSdkLibrary($resolved);
    }
}
