<?php

declare(strict_types=1);

namespace Vismrit\CodeIgniter4\Config;

use CodeIgniter\Config\BaseConfig;

/**
 * CodeIgniter 4 configuration for the Vismrit Tech SDK.
 * Reads defaults from `.env` (`VISMRIT_API_KEY`, `VISMRIT_PROPERTY_API_KEY`, etc.).
 */
class VismritSdk extends BaseConfig
{
    public string $apiKey = '';
    public string $propertyApiKey = '';
    public string $accessToken = '';
    public string $apiBaseUrl = 'https://api-v3.vismrit.tech';
    public string $licenseBaseUrl = 'https://licenses.vismrit.tech';
    public string $ssoBaseUrl = 'https://sso.vismrit.tech';
    public string $adsBaseUrl = 'https://ads.vismrit.tech';
    public int $timeout = 30;

    public function __construct()
    {
        if (method_exists(BaseConfig::class, '__construct')) {
            parent::__construct();
        }
        $env = static function (string $key, string $default): string {
            if (function_exists('env')) {
                $val = env($key);
                if ($val !== null && $val !== '') {
                    return (string) $val;
                }
            }
            $raw = getenv($key);
            return ($raw !== false && $raw !== '') ? (string) $raw : $default;
        };

        $this->apiKey = $env('VISMRIT_API_KEY', $this->apiKey);
        $this->propertyApiKey = $env('VISMRIT_PROPERTY_API_KEY', $this->propertyApiKey);
        $this->accessToken = $env('VISMRIT_ACCESS_TOKEN', $this->accessToken);
        $this->apiBaseUrl = $env('VISMRIT_API_BASE_URL', $this->apiBaseUrl);
        $this->licenseBaseUrl = $env('VISMRIT_LICENSE_BASE_URL', $this->licenseBaseUrl);
        $this->ssoBaseUrl = $env('VISMRIT_SSO_BASE_URL', $this->ssoBaseUrl);
        $this->adsBaseUrl = $env('VISMRIT_ADS_BASE_URL', $this->adsBaseUrl);
        $this->timeout = (int) $env('VISMRIT_TIMEOUT', (string) $this->timeout);
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'api_key'          => $this->apiKey,
            'property_api_key' => $this->propertyApiKey,
            'access_token'     => $this->accessToken,
            'api_base_url'     => $this->apiBaseUrl,
            'license_base_url' => $this->licenseBaseUrl,
            'sso_base_url'     => $this->ssoBaseUrl,
            'ads_base_url'     => $this->adsBaseUrl,
            'timeout'          => $this->timeout,
        ];
    }
}
