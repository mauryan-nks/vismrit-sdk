<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Gateway;

use Vismrit\Sdk\Http\HttpTransport;

class GatewayClient
{
    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://api-v3.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /**
     * @param array<string,mixed> $payload
     * @param array<string,mixed> $query
     * @return array<string,mixed>
     */
    public function call(string $slug, array $payload = [], ?string $action = null, string $method = 'POST', array $query = []): array
    {
        $cleanSlug = trim($slug, '/');
        $path = $action !== null && trim($action) !== ''
            ? '/' . $cleanSlug . '/' . trim($action, '/')
            : '/' . $cleanSlug;

        if (strtoupper($method) === 'GET') {
            return $this->http->request('GET', $this->baseUrl, $path, array_merge($query, $payload));
        }

        return $this->http->request($method, $this->baseUrl, $path, $query, $payload);
    }

    /** @return array<string,mixed> */
    public function pan(string $pan, array $extra = []): array { return $this->call('pan', array_merge(['pan' => $pan], $extra)); }
    /** @return array<string,mixed> */
    public function gst(string $gstin, array $extra = []): array { return $this->call('gst', array_merge(['gstin' => $gstin], $extra)); }
    /** @return array<string,mixed> */
    public function aadhaar(string $aadhaar, array $extra = []): array { return $this->call('aadhaar', array_merge(['aadhaar' => $aadhaar], $extra)); }
    /** @return array<string,mixed> */
    public function pincode(string $pincode): array { return $this->call('pincode', ['pincode' => $pincode]); }
    /** @return array<string,mixed> */
    public function ipLookup(string $ip): array { return $this->call('ip', ['ip' => $ip]); }
    /** @return array<string,mixed> */
    public function emailVerify(string $email): array { return $this->call('email', ['email' => $email]); }
    /** @return array<string,mixed> */
    public function seoAudit(string $url, array $extra = []): array { return $this->call('seo', array_merge(['url' => $url], $extra)); }
    /** @return array<string,mixed> */
    public function udyam(string $udyamNumber, array $extra = []): array { return $this->call('udyam', array_merge(['udyam_number' => $udyamNumber], $extra)); }
    /** @return array<string,mixed> */
    public function mobileSearch(string $query): array { return $this->http->request('GET', $this->baseUrl, '/mobile/search', ['q' => $query]); }
}
