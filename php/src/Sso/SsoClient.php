<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Sso;

use Vismrit\Sdk\Http\HttpTransport;

class SsoClient
{
    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://sso.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /** @return array{code_verifier:string,code_challenge:string} */
    public static function generatePkcePair(int $bytes = 48): array
    {
        $verifier = rtrim(strtr(base64_encode(random_bytes(max(32, min(64, $bytes)))), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return [
            'code_verifier'  => $verifier,
            'code_challenge' => $challenge,
        ];
    }

    /** @return array<string,mixed> */
    public function openidConfiguration(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/.well-known/openid-configuration', [], null, null, [], 'none');
    }

    /** @param list<string> $scopes */
    public function authorizationUrl(
        string $clientId,
        string $redirectUri,
        ?string $state = null,
        array $scopes = ['openid', 'profile', 'email'],
        ?string $codeChallenge = null,
        string $codeChallengeMethod = 'S256'
    ): string {
        $params = [
            'response_type' => 'code',
            'client_id'     => $clientId,
            'redirect_uri'  => $redirectUri,
            'scope'         => implode(' ', $scopes),
            'state'         => $state ?? bin2hex(random_bytes(16)),
        ];
        if ($codeChallenge !== null && $codeChallenge !== '') {
            $params['code_challenge'] = $codeChallenge;
            $params['code_challenge_method'] = $codeChallengeMethod;
        }
        return $this->baseUrl . '/authorize?' . http_build_query($params);
    }

    /** @return array<string,mixed> */
    public function exchangeCode(
        string $clientId,
        string $code,
        string $redirectUri,
        ?string $clientSecret = null,
        ?string $codeVerifier = null
    ): array {
        $form = [
            'grant_type'   => 'authorization_code',
            'client_id'    => $clientId,
            'code'         => $code,
            'redirect_uri' => $redirectUri,
        ];
        if ($clientSecret !== null && $clientSecret !== '') {
            $form['client_secret'] = $clientSecret;
        }
        if ($codeVerifier !== null && $codeVerifier !== '') {
            $form['code_verifier'] = $codeVerifier;
        }
        return $this->http->request('POST', $this->baseUrl, '/token', [], null, $form, [], 'none');
    }

    /** @return array<string,mixed> */
    public function userinfo(?string $accessToken = null): array
    {
        $headers = ($accessToken !== null && $accessToken !== '') ? ['Authorization' => 'Bearer ' . $accessToken] : [];
        return $this->http->request('GET', $this->baseUrl, '/userinfo', [], null, null, $headers, $headers !== [] ? 'none' : 'bearer');
    }

    /** @return array<string,mixed> */
    public function revoke(string $token): array
    {
        return $this->http->request('POST', $this->baseUrl, '/revoke', [], null, ['token' => $token], [], 'none');
    }
}
