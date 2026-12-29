<?php

declare(strict_types=1);

use Vismrit\CodeIgniter4\Config\Services;
use Vismrit\CodeIgniter4\Config\VismritSdk;
use Vismrit\CodeIgniter4\Libraries\VismritSdkLibrary;

if (! function_exists('vismrit_sdk')) {
    /**
     * Retrieve the shared or configured Vismrit SDK library inside any CodeIgniter 4 controller/model.
     *
     * @param array<string,mixed>|null $overrides
     */
    function vismrit_sdk(?array $overrides = null): VismritSdkLibrary
    {
        if ($overrides !== null) {
            return new VismritSdkLibrary($overrides);
        }
        return Services::vismrit();
    }
}

if (! function_exists('vismrit_sso_url')) {
    /** @param list<string> $scopes */
    function vismrit_sso_url(
        string $clientId,
        string $redirectUri,
        ?string $state = null,
        array $scopes = ['openid', 'profile', 'email'],
        ?string $codeChallenge = null
    ): string {
        return vismrit_sdk()->sso->authorizationUrl($clientId, $redirectUri, $state, $scopes, $codeChallenge);
    }
}

if (! function_exists('vismrit_license_verify')) {
    /** @return array<string,mixed> */
    function vismrit_license_verify(
        string $productCode,
        string $licenseKey,
        ?string $domain = null,
        bool $verifySignature = true
    ): array {
        $params = ['product_code' => $productCode, 'license_key' => $licenseKey];
        if ($domain !== null && $domain !== '') {
            $params['domain'] = $domain;
        }
        return vismrit_sdk()->license->verify($params, [], $verifySignature);
    }
}

if (! function_exists('vismrit_config')) {
    function vismrit_config(): VismritSdk
    {
        return new VismritSdk();
    }
}
