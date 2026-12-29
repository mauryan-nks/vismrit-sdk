<?php

declare(strict_types=1);

namespace Vismrit\Sdk\License;

use Vismrit\Sdk\Exception\VismritException;
use Vismrit\Sdk\Http\HttpTransport;

class LicenseClient
{
    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://licenses.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public static function base64UrlDecode(string $value): string
    {
        $trimmed = trim($value);
        $padded = strtr($trimmed, '-_', '+/') . str_repeat('=', (4 - strlen($trimmed) % 4) % 4);
        $decoded = base64_decode($padded, true);
        if ($decoded === false) {
            throw new VismritException('Invalid Base64Url encoding in license envelope.', 422, 'INVALID_BASE64URL');
        }
        return $decoded;
    }

    /** @return array<string,mixed> */
    public function publicKey(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/license/v1/public-key', [], null, null, [], 'none');
    }

    /** @param array<string,mixed> $params
     *  @param array<string,string> $trustedPublicKeys
     *  @return array<string,mixed> */
    public function verify(array $params, array $trustedPublicKeys = [], bool $verifySignature = false): array
    {
        $envelope = $this->http->request('POST', $this->baseUrl, '/license/v1/verify', [], $params, null, [], 'none');
        if (! $verifySignature) {
            return $envelope;
        }
        if ($trustedPublicKeys === []) {
            $pk = $this->publicKey();
            if (! empty($pk['key_id']) && ! empty($pk['public_key'])) {
                $trustedPublicKeys[(string) $pk['key_id']] = (string) $pk['public_key'];
            }
        }
        $payload = self::verifySignedEnvelope($envelope, $trustedPublicKeys);
        return array_merge($payload, ['envelope' => $envelope, 'payload' => $payload]);
    }

    /** @param array<string,mixed> $params
     *  @param array<string,string> $trustedPublicKeys
     *  @return array<string,mixed> */
    public function verifyEvspanel(array $params, array $trustedPublicKeys = [], bool $verifySignature = false): array
    {
        $envelope = $this->http->request('POST', $this->baseUrl, '/license/v1/verify/evspanel', [], $params, null, [], 'none');
        if (! $verifySignature) {
            return $envelope;
        }
        if ($trustedPublicKeys === []) {
            $pk = $this->publicKey();
            if (! empty($pk['key_id']) && ! empty($pk['public_key'])) {
                $trustedPublicKeys[(string) $pk['key_id']] = (string) $pk['public_key'];
            }
        }
        $payload = self::verifySignedEnvelope($envelope, $trustedPublicKeys);
        return array_merge($payload, ['envelope' => $envelope, 'payload' => $payload]);
    }

    /** @param array<string,mixed> $envelope
     *  @param array<string,string> $trustedPublicKeys
     *  @return array<string,mixed> */
    public static function verifySignedEnvelope(array $envelope, array $trustedPublicKeys): array
    {
        foreach (['payload', 'signature', 'signature_algorithm', 'key_id'] as $field) {
            if (! isset($envelope[$field]) || ! is_string($envelope[$field]) || $envelope[$field] === '') {
                throw new VismritException("Signed envelope is missing '{$field}'.", 422, 'INCOMPLETE_ENVELOPE');
            }
        }
        if (! hash_equals('Ed25519', (string) $envelope['signature_algorithm'])) {
            throw new VismritException('Unsupported signature algorithm.', 422, 'UNSUPPORTED_ALG');
        }
        $keyId = (string) $envelope['key_id'];
        if (! array_key_exists($keyId, $trustedPublicKeys)) {
            throw new VismritException("Signing key '{$keyId}' is not trusted.", 403, 'UNTRUSTED_KEY');
        }

        $publicKey = self::base64UrlDecode($trustedPublicKeys[$keyId]);
        if (strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new VismritException('Trusted Ed25519 public key has invalid length.', 422, 'INVALID_PUBLIC_KEY');
        }
        $json = self::base64UrlDecode((string) $envelope['payload']);
        $signature = self::base64UrlDecode((string) $envelope['signature']);
        if (strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES || ! sodium_crypto_sign_verify_detached($signature, $json, $publicKey)) {
            throw new VismritException('License response signature is invalid.', 403, 'INVALID_SIGNATURE');
        }

        $decoded = json_decode($json, true);
        if (! is_array($decoded)) {
            throw new VismritException('Verified payload must be a JSON object.', 422, 'INVALID_PAYLOAD');
        }
        return $decoded;
    }
}
