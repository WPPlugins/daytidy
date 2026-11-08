<?php
namespace DayTidy\Connect;

use DayTidy\Vendor\Webilia\Connect\Contracts\HttpClient as HttpClientContract;
use DayTidy\Vendor\Webilia\Connect\Contracts\GetHttpClient;
use DayTidy\Vendor\Webilia\Connect\WordPress\WordPressHttpClient;

/** Capture only masked account presentation from an SDK-owned status request. */
final class HttpClient implements HttpClientContract, GetHttpClient
{
    private WordPressHttpClient $http;
    public function __construct() { $this->http = new WordPressHttpClient(); }
    /** @inheritDoc */
    public function post(string $url, array $payload = [], array $headers = []): array
    {
        $response = $this->http->post($url, $payload, $headers);
        $status = $response['data'] ?? [];
        if (wp_parse_url($url, PHP_URL_PATH) === '/v1/connect/status' && ($status['status'] ?? '') === 'active' && is_email((string) ($status['email'] ?? '')))
        {
            [$name, $domain] = explode('@', $status['email'], 2);
            set_transient('daytidy_connect_account', ['fingerprint' => Connection::fingerprint(), 'masked' => substr($name, 0, 1) . '***@' . $domain], DAY_IN_SECONDS);
        }

        return apply_filters('DayTidy/F__DayTidy/Connect/HttpClient__post/response', $response, $url);
    }
    /** @inheritDoc */
    public function get(string $url, array $query = [], array $headers = []): array { return $this->http->get($url, $query, $headers); }
}
