<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Ads;

use Vismrit\Sdk\Http\HttpTransport;

class PublisherClient
{
    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://ads.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function verifyProperty(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/verify', [], $params, null, [], 'ads');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function serve(array $params): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/serve', $params, null, null, [], 'ads');
    }

    /** @return array<string,mixed> */
    public function trackImpression(string $token): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/impression', [], ['token' => $token], null, [], 'none');
    }

    /** @return array<string,mixed> */
    public function trackClick(string $token): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/click', [], ['token' => $token], null, [], 'none');
    }

    /** @return array<string,mixed> */
    public function summary(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/publisher/summary', [], null, null, [], 'ads');
    }

    /** @return array<string,mixed> */
    public function listProperties(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/publisher/properties', [], null, null, [], 'ads');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function createProperty(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/publisher/properties', [], $params, null, [], 'ads');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function createUnit(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/publisher/units', [], $params, null, [], 'ads');
    }

    /** @return array<string,mixed> */
    public function depositEarnings(): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/publisher/deposit', [], [], null, [], 'ads');
    }

    /** @return array<string,mixed> */
    public function payouts(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/publisher/payouts', [], null, null, [], 'api_key');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function requestPayout(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/publisher/payouts', [], $params, null, [], 'api_key');
    }
}
