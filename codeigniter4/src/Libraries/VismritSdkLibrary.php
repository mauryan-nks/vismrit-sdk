<?php

declare(strict_types=1);

namespace Vismrit\CodeIgniter4\Libraries;

use Vismrit\CodeIgniter4\Config\VismritSdk;
use Vismrit\Sdk\Ads\AdsClient;
use Vismrit\Sdk\Gateway\GatewayClient;
use Vismrit\Sdk\License\LicenseClient;
use Vismrit\Sdk\Meta\MetaClient;
use Vismrit\Sdk\Sso\SsoClient;
use Vismrit\Sdk\VismritClient;

/**
 * CodeIgniter 4 library wrapper around `Vismrit\Sdk\VismritClient`.
 */
class VismritSdkLibrary
{
    private VismritClient $sdk;
    public MetaClient $meta;
    public GatewayClient $gateway;
    public LicenseClient $license;
    public SsoClient $sso;
    public AdsClient $ads;

    /** @param VismritSdk|array<string,mixed>|null $config */
    public function __construct($config = null)
    {
        if ($config instanceof VismritSdk) {
            $arr = $config->toArray();
        } elseif (is_array($config)) {
            $arr = array_merge((new VismritSdk())->toArray(), $config);
        } else {
            $arr = (new VismritSdk())->toArray();
        }

        $this->sdk = new VismritClient($arr);
        $this->meta = $this->sdk->meta;
        $this->gateway = $this->sdk->gateway;
        $this->license = $this->sdk->license;
        $this->sso = $this->sdk->sso;
        $this->ads = $this->sdk->ads;
    }

    public function client(): VismritClient
    {
        return $this->sdk;
    }
}
