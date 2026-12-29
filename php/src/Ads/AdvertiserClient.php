<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Ads;

use Vismrit\Sdk\Http\HttpTransport;

class AdvertiserClient
{
    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://ads.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    /** @return array<string,mixed> */
    public function summary(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/advertiser/summary', [], null, null, [], 'api_key');
    }

    /** @return array<string,mixed> */
    public function listCampaigns(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/v1/advertiser/campaigns', [], null, null, [], 'api_key');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function createCampaign(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/advertiser/campaigns', [], $params, null, [], 'api_key');
    }

    /** @param int|string $campaignId
     *  @return array<string,mixed> */
    public function toggleCampaign($campaignId): array
    {
        $key = (is_string($campaignId) && ! ctype_digit($campaignId)) ? 'campaign_uid' : 'campaign_id';
        return $this->http->request('POST', $this->baseUrl, '/v1/advertiser/campaigns/toggle', [], [$key => $campaignId], null, [], 'api_key');
    }

    /** @param int|string $campaignId
     *  @return array<string,mixed> */
    public function fundCampaign($campaignId, float $amount): array
    {
        $key = (is_string($campaignId) && ! ctype_digit($campaignId)) ? 'campaign_uid' : 'campaign_id';
        return $this->http->request('POST', $this->baseUrl, '/v1/advertiser/campaigns/fund', [], [$key => $campaignId, 'amount' => $amount], null, [], 'api_key');
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function trackConversion(array $params): array
    {
        return $this->http->request('POST', $this->baseUrl, '/v1/advertiser/conversion', [], $params, null, [], 'api_key');
    }
}
