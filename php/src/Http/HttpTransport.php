<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Http;

use Vismrit\Sdk\Exception\VismritException;

class HttpTransport
{
    public string $apiKey;
    public string $propertyApiKey;
    public string $accessToken;
    public int $timeoutSeconds;
    public string $userAgent;

    public function __construct(
        string $apiKey = '',
        string $propertyApiKey = '',
        string $accessToken = '',
        int $timeoutSeconds = 30,
        string $userAgent = 'vismrit-sdk-php/1.0.0'
    ) {
        $this->apiKey = trim($apiKey);
        $this->propertyApiKey = trim($propertyApiKey);
        $this->accessToken = trim($accessToken);
        $this->timeoutSeconds = max(1, $timeoutSeconds);
        $this->userAgent = $userAgent;
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed>|null $jsonBody
     * @param array<string,mixed>|null $formBody
     * @param array<string,string> $headers
     * @return array<string,mixed>
     */
    public function request(
        string $method,
        string $baseUrl,
        string $path,
        array $query = [],
        ?array $jsonBody = null,
        ?array $formBody = null,
        array $headers = [],
        string $authMode = 'api_key'
    ): array {
        $url = rtrim($baseUrl, '/') . ($path !== '' ? '/' . ltrim($path, '/') : '');
        $filteredQuery = array_filter($query, static fn ($v): bool => $v !== null && $v !== '');
        if ($filteredQuery !== []) {
            $url .= '?' . http_build_query($filteredQuery);
        }

        $hdrMap = [
            'Accept'     => 'application/json',
            'User-Agent' => $this->userAgent,
        ];

        if ($authMode === 'api_key' && $this->apiKey !== '') {
            $hdrMap['X-API-Key'] = $this->apiKey;
        } elseif ($authMode === 'ads') {
            $k = $this->apiKey !== '' ? $this->apiKey : $this->propertyApiKey;
            if ($k !== '') {
                $hdrMap['X-API-Key'] = $k;
                $hdrMap['X-VTS-Api-Key'] = $k;
            }
        } elseif ($authMode === 'bearer' && $this->accessToken !== '') {
            $hdrMap['Authorization'] = 'Bearer ' . $this->accessToken;
        }

        $rawBody = null;
        if ($jsonBody !== null) {
            $rawBody = json_encode($jsonBody, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            $hdrMap['Content-Type'] = 'application/json';
        } elseif ($formBody !== null) {
            $rawBody = http_build_query(array_filter($formBody, static fn ($v): bool => $v !== null));
            $hdrMap['Content-Type'] = 'application/x-www-form-urlencoded';
        }

        foreach ($headers as $k => $v) {
            $hdrMap[(string) $k] = (string) $v;
        }

        $headerLines = [];
        foreach ($hdrMap as $k => $v) {
            $headerLines[] = $k . ': ' . $v;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new VismritException('Failed to initialize HTTP client for ' . $url);
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
            CURLOPT_HTTPHEADER     => $headerLines,
            CURLOPT_TIMEOUT        => $this->timeoutSeconds,
        ]);
        if ($rawBody !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        $raw = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($raw === false) {
            throw new VismritException('HTTP request failed calling ' . $url . ': ' . $curlErr, 0);
        }

        $trimmed = trim((string) $raw);
        if ($trimmed === '') {
            if ($status >= 400) {
                throw new VismritException('HTTP ' . $status . ' calling ' . $path, $status);
            }
            return ['ok' => true, 'status_code' => $status];
        }

        $decoded = json_decode($trimmed, true);
        if (! is_array($decoded)) {
            $decoded = ['raw' => $trimmed];
        }

        if ($status >= 400) {
            $msg = 'HTTP ' . $status . ' calling ' . $path;
            foreach (['message', 'error_description', 'error'] as $k) {
                if (isset($decoded[$k]) && is_string($decoded[$k]) && trim($decoded[$k]) !== '') {
                    $msg = trim($decoded[$k]);
                    break;
                }
            }
            $errCode = $decoded['error'] ?? $decoded['code'] ?? $decoded['result_code'] ?? null;
            throw new VismritException($msg, $status, is_string($errCode) ? $errCode : null, $decoded);
        }

        return $decoded;
    }
}
