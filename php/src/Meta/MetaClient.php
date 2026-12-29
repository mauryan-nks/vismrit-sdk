<?php

declare(strict_types=1);

namespace Vismrit\Sdk\Meta;

use Vismrit\Sdk\Http\HttpTransport;

class MetaClient
{
    private const CHANNEL_MAP = [
        'wa_qr'             => 'whatsapp-qr',
        'qr'                => 'whatsapp-qr',
        'whatsapp_qr'       => 'whatsapp-qr',
        'whatsapp-qr'       => 'whatsapp-qr',
        'wa_official'       => 'whatsapp-official',
        'official'          => 'whatsapp-official',
        'whatsapp_official' => 'whatsapp-official',
        'whatsapp-official' => 'whatsapp-official',
        'instagram'         => 'instagram',
        'ig'                => 'instagram',
        'facebook'          => 'facebook',
        'fb'                => 'facebook',
    ];

    private HttpTransport $http;
    private string $baseUrl;

    public function __construct(HttpTransport $http, string $baseUrl = 'https://api-v3.vismrit.tech')
    {
        $this->http = $http;
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public static function normalizeChannel(?string $channel): string
    {
        if ($channel === null || trim($channel) === '') {
            return '';
        }
        $key = strtolower(trim($channel));
        return self::CHANNEL_MAP[$key] ?? $key;
    }

    /** @return array<string,mixed> */
    public function discover(): array
    {
        return $this->http->request('GET', $this->baseUrl, '/meta');
    }

    /** @return array<string,mixed> */
    public function connections(?string $channel = null): array
    {
        $slug = self::normalizeChannel($channel);
        $path = $slug !== '' ? "/meta/{$slug}/connections" : '/meta/connections';
        return $this->http->request('GET', $this->baseUrl, $path);
    }

    /** @return array<string,mixed> */
    public function templates(?string $channel = null): array
    {
        $slug = self::normalizeChannel($channel);
        $path = $slug !== '' ? "/meta/{$slug}/templates" : '/meta/templates';
        return $this->http->request('GET', $this->baseUrl, $path);
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function send(array $params): array
    {
        $slug = self::normalizeChannel(isset($params['channel']) ? (string) $params['channel'] : null);
        unset($params['channel']);
        $path = $slug !== '' ? "/meta/{$slug}" : '/meta/send';
        return $this->http->request('POST', $this->baseUrl, $path, [], $params);
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function sendTemplate(array $params): array
    {
        $slug = self::normalizeChannel(isset($params['channel']) ? (string) $params['channel'] : null);
        unset($params['channel']);
        $params['template_mode'] = 'template';
        $path = $slug !== '' ? "/meta/{$slug}/send-template" : '/meta/send-template';
        return $this->http->request('POST', $this->baseUrl, $path, [], $params);
    }

    /** @param array<string,mixed> $params
     *  @return array<string,mixed> */
    public function sendNoTemplate(array $params): array
    {
        $slug = self::normalizeChannel(isset($params['channel']) ? (string) $params['channel'] : null);
        unset($params['channel']);
        $params['template_mode'] = 'no_template';
        $path = $slug !== '' ? "/meta/{$slug}/no-template" : '/meta/send';
        return $this->http->request('POST', $this->baseUrl, $path, [], $params);
    }
}
