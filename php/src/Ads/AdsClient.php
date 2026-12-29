<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Ads;

use Vismrit\Sdk\Http\HttpTransport;

class AdsClient
{
    public PublisherClient $publisher;
    public AdvertiserClient $advertiser;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://ads.vismrit.tech')
    {
        $this->publisher = new PublisherClient($http, $baseUrl);
        $this->advertiser = new AdvertiserClient($http, $baseUrl);
    }
}
