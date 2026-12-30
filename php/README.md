# Vismrit Tech PHP SDK (`vismrit-tech/sdk`)

Requires PHP 8.1+ with `ext-curl`, `ext-json`, and `ext-sodium`.

```bash
composer require vismrit-tech/sdk
```

```php
use Vismrit\Sdk\VismritClient;

$vismrit = new VismritClient([
    'api_key' => $_ENV['VISMRIT_API_KEY'],
]);

// Meta Suite
$vismrit->meta->send(['channel' => 'whatsapp-qr', 'to' => '+919876543210', 'message' => 'Order confirmed!']);

// API Gateway
$gst = $vismrit->gateway->gst('27AAAAA0000A1Z5');

// License Verify + Offline Ed25519 Signature Check
$lic = $vismrit->license->verify([
    'product_code' => 'EVSPANEL',
    'license_key'  => 'EVS-XXXX',
    'domain'       => 'example.com',
], [], true);

// OAuth2 SSO
$pkce = \Vismrit\Sdk\Sso\SsoClient::generatePkcePair();
$loginUrl = $vismrit->sso->authorizationUrl('client_1', 'https://example.com/cb', null, ['openid', 'profile'], $pkce['code_challenge']);

// Ads Publisher & Advertiser
$served = $vismrit->ads->publisher->serve(['property_id' => 'VTS-WEB-XXXX']);
$vismrit->ads->advertiser->trackConversion(['campaign_uid' => 'VTS-CMP-XXXX', 'event_name' => 'purchase', 'value' => 499]);
```
