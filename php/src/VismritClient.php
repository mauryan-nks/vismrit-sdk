<?php

declare(strict_types=1);

namespace Vismrit\Sdk;

use Vismrit\Sdk\Ads\AdsClient;
use Vismrit\Sdk\Gateway\GatewayClient;
use Vismrit\Sdk\Http\HttpTransport;
use Vismrit\Sdk\License\LicenseClient;
use Vismrit\Sdk\Meta\MetaClient;
use Vismrit\Sdk\Sso\SsoClient;

class VismritClient
{
    public HttpTransport $transport;
    public MetaClient $meta;
    public GatewayClient $gateway;
    public LicenseClient $license;
    public SsoClient $sso;
    public AdsClient $ads;

    /** @param array<string,mixed> $config */
    public function __construct(array $config = [])
    {
        $this->transport = new HttpTransport(
            (string) ($config['api_key'] ?? ''),
            (string) ($config['property_api_key'] ?? ''),
            (string) ($config['access_token'] ?? ''),
            (int) ($config['timeout'] ?? 30),
            (string) ($config['user_agent'] ?? 'vismrit-sdk-php/1.0.0')
        );

        $apiBase = (string) ($config['api_base_url'] ?? 'https://api-v3.vismrit.tech');
        $licBase = (string) ($config['license_base_url'] ?? 'https://licenses.vismrit.tech');
        $ssoBase = (string) ($config['sso_base_url'] ?? 'https://sso.vismrit.tech');
        $adsBase = (string) ($config['ads_base_url'] ?? 'https://ads.vismrit.tech');

        $this->meta = new MetaClient($this->transport, $apiBase);
        $this->gateway = new GatewayClient($this->transport, $apiBase);
        $this->license = new LicenseClient($this->transport, $licBase);
        $this->sso = new SsoClient($this->transport, $ssoBase);
        $this->ads = new AdsClient($this->transport, $adsBase);
    }
}
