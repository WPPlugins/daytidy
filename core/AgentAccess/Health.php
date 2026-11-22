<?php
namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;

final class Health
{
    /** @return list<array{check:string,url:string,passed:bool}> */
    public static function a2a(Store $store): array
    {
        if (!A2aDiscovery::ready()) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        $resource = Site::a2aResource();
        $cardUrl = Site::endpoint('agent-card');
        $catalogUrl = add_query_arg('limit', 1, Site::endpoint('offerings'));
        $card = self::request($cardUrl);
        $catalog = self::request($catalogUrl);
        $id = Store::id();
        $response = self::request($resource, [
            'jsonrpc' => '2.0', 'id' => $id, 'method' => 'SendMessage',
            'params' => ['message' => [
                'messageId' => $id, 'role' => 'ROLE_USER',
                'parts' => [['data' => ['operation' => 'offerings.list', 'input' => ['limit' => 1]]]],
            ]],
        ]);

        $boundCard = false;
        foreach ((array) ($card['capabilities']['extensions'] ?? []) as $extension)
        {
            if (($extension['uri'] ?? null) === A2aWire::EXTENSION
                && ($extension['params']['siteId'] ?? null) === $store->site()
                && ($extension['params']['cardUrl'] ?? null) === $cardUrl)
                $boundCard = true;
        }

        $matchingInterface = false;
        foreach ((array) ($card['supportedInterfaces'] ?? []) as $interface)
        {
            if (($interface['url'] ?? null) === $resource && ($interface['protocolBinding'] ?? null) === 'JSONRPC'
                && ($interface['protocolVersion'] ?? null) === A2aWire::VERSION) $matchingInterface = true;
        }

        $cardValid = $boundCard && $matchingInterface && is_string($card['name'] ?? null) && $card['name'] !== '';

        $results = [
            ['check' => 'card', 'url' => $cardUrl, 'passed' => $cardValid],
            ['check' => 'catalog', 'url' => $catalogUrl, 'passed' => is_array($catalog['items'] ?? null)],
            ['check' => 'a2a', 'url' => $resource, 'passed' => ($response['jsonrpc'] ?? null) === '2.0'
                && ($response['id'] ?? null) === $id && !isset($response['error'])
                && ($response['result']['message']['role'] ?? null) === 'ROLE_AGENT'
                && is_array($response['result']['message']['parts'][0]['data']['items'] ?? null)],
        ];

        $alias = A2aDiscovery::rootCardUrl();
        if ($alias !== null)
            $results[] = ['check' => 'alias', 'url' => $alias, 'passed' => self::request($alias) === $card && $cardValid];
        return $results;
    }

    /**
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private static function request(string $url, array $body = []): array
    {
        $args = ['timeout' => 3, 'redirection' => 0, 'limit_response_size' => 65536,
            'headers' => ['Accept' => 'application/json', 'Cache-Control' => 'no-cache']];
        if ($body)
        {
            $args['headers']['Content-Type'] = 'application/json';
            $args['headers']['A2A-Version'] = A2aWire::VERSION;
            $args['body'] = wp_json_encode($body);
        }

        $response = $body ? wp_safe_remote_post($url, $args) : wp_safe_remote_get($url, $args);
        if ((int) wp_remote_retrieve_response_code($response) !== 200) return [];
        $data = json_decode(wp_remote_retrieve_body($response), true);
        return is_array($data) ? $data : [];
    }
}
