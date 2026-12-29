<?php

declare(strict_types=1);

spl_autoload_register(static function (string $class): void {
    $prefix = 'Vismrit\\Sdk\\';
    if (! str_starts_with($class, $prefix)) {
        return;
    }
    $rel = substr($class, strlen($prefix));
    $path = __DIR__ . '/../src/' . str_replace('\\', '/', $rel) . '.php';
    if (is_file($path)) {
        require_once $path;
    }
});

use Vismrit\Sdk\Exception\VismritException;
use Vismrit\Sdk\License\LicenseClient;
use Vismrit\Sdk\Sso\SsoClient;
use Vismrit\Sdk\VismritClient;

$b64url = static fn (string $b): string => rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
$assert = static function (bool $cond, string $msg): void {
    if (! $cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
};

$routerFile = sys_get_temp_dir() . '/vismrit_php_sdk_mock_' . bin2hex(random_bytes(4)) . '.php';
file_put_contents($routerFile, <<<'PHP'
<?php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$hdrKey = $_SERVER['HTTP_X_API_KEY'] ?? '';
header('Content-Type: application/json');
if ($uri === '/meta') {
    echo json_encode(['status' => 'success', 'key' => $hdrKey]);
} elseif ($uri === '/meta/whatsapp-official/send-template') {
    echo json_encode(['status' => 'success', 'external_id' => 'wa_1']);
} elseif ($uri === '/gst') {
    echo json_encode(['status' => 'success', 'gstin' => '27AAAAA0000A1Z5']);
} elseif ($uri === '/token') {
    echo json_encode(['access_token' => 'php_tok_1', 'token_type' => 'Bearer']);
} elseif ($uri === '/userinfo') {
    echo json_encode(['sub' => 'usr_9', 'auth' => $_SERVER['HTTP_AUTHORIZATION'] ?? '']);
} elseif ($uri === '/v1/publisher/properties') {
    echo json_encode(['ok' => true, 'property' => ['property_uid' => 'VTS-WEB-PHP']]);
} elseif ($uri === '/v1/advertiser/conversion') {
    echo json_encode(['ok' => true, 'conversion' => ['conversion_uid' => 'VTS-CNV-PHP']]);
} else {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Unknown route']);
}
PHP);

$port = random_int(19100, 19800);
$proc = proc_open("php -S 127.0.0.1:{$port} " . escapeshellarg($routerFile), [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
usleep(400000);

try {
    $base = "http://127.0.0.1:{$port}";
    $client = new VismritClient([
        'api_key'          => 'vts_php_key',
        'api_base_url'     => $base,
        'license_base_url' => $base,
        'sso_base_url'     => $base,
        'ads_base_url'     => $base,
    ]);

    $d = $client->meta->discover();
    $assert(($d['key'] ?? '') === 'vts_php_key', 'Meta discover key mismatch');

    $s = $client->meta->sendTemplate(['channel' => 'wa_official', 'to' => '+919999999999', 'template_id' => 'tpl_1']);
    $assert(($s['external_id'] ?? '') === 'wa_1', 'Meta sendTemplate mismatch');

    $gst = $client->gateway->gst('27AAAAA0000A1Z5');
    $assert(($gst['gstin'] ?? '') === '27AAAAA0000A1Z5', 'Gateway GST mismatch');

    $pkce = SsoClient::generatePkcePair();
    $authUrl = $client->sso->authorizationUrl('cid_1', 'https://app.test/cb', 'st_1', ['openid'], $pkce['code_challenge']);
    $assert(str_contains($authUrl, 'code_challenge_method=S256'), 'SSO authUrl missing S256');
    $tok = $client->sso->exchangeCode('cid_1', 'code_1', 'https://app.test/cb', 'sec_1', $pkce['code_verifier']);
    $assert(($tok['access_token'] ?? '') === 'php_tok_1', 'SSO token mismatch');
    $info = $client->sso->userinfo($tok['access_token']);
    $assert(($info['auth'] ?? '') === 'Bearer php_tok_1', 'SSO userinfo auth mismatch');

    $prop = $client->ads->publisher->createProperty(['property_type' => 'website', 'name' => 'Site', 'domain_or_bundle' => 'site.test']);
    $assert(($prop['property']['property_uid'] ?? '') === 'VTS-WEB-PHP', 'Ads publisher mismatch');
    $cnv = $client->ads->advertiser->trackConversion(['campaign_uid' => 'VTS-CMP-1', 'event_name' => 'sale', 'value' => 10]);
    $assert(($cnv['conversion']['conversion_uid'] ?? '') === 'VTS-CNV-PHP', 'Ads advertiser mismatch');

    // Offline Ed25519 verification
    $kp = sodium_crypto_sign_keypair();
    $sk = sodium_crypto_sign_secretkey($kp);
    $pk = sodium_crypto_sign_publickey($kp);
    $payloadJson = json_encode(['valid' => true, 'result_code' => 'LICENSE_VALID'], JSON_THROW_ON_ERROR);
    $sig = sodium_crypto_sign_detached($payloadJson, $sk);
    $verified = LicenseClient::verifySignedEnvelope([
        'payload'             => $b64url($payloadJson),
        'signature'           => $b64url($sig),
        'signature_algorithm' => 'Ed25519',
        'key_id'              => 'k1',
    ], ['k1' => $b64url($pk)]);
    $assert(($verified['valid'] ?? false) === true, 'Ed25519 envelope verify failed');

    $caughtSig = false;
    try {
        LicenseClient::verifySignedEnvelope([
            'payload'             => $b64url('{"valid":false}'),
            'signature'           => $b64url($sig),
            'signature_algorithm' => 'Ed25519',
            'key_id'              => 'k1',
        ], ['k1' => $b64url($pk)]);
    } catch (VismritException $e) {
        $caughtSig = $e->errorCode === 'INVALID_SIGNATURE';
    }
    $assert($caughtSig, 'Tampered Ed25519 envelope should fail');

    echo "PHP SDK ALL TESTS PASSED\n";
} finally {
    proc_terminate($proc);
    proc_close($proc);
    @unlink($routerFile);
}
