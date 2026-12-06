<?php

namespace DayTidy\AgentAccess;

use Throwable;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class A2aDiscovery
{
    private const WELL_KNOWN = '/.well-known/agent-card.json';
    private const CARD_CACHE = 'public, max-age=60, must-revalidate';

    public function init(): void
    {
        add_action('parse_request', [$this, 'wellKnown'], 1, 0);
        add_action('rest_api_init', [$this, 'register']);
        add_filter('rest_pre_serve_request', [$this, 'headers'], 10, 4);
        add_action('wp_head', [$this, 'siteMetadata']);
    }

    public static function ready(): bool
    {
        if (!is_ssl()) return false;
        try { return Site::a2aStatus(new Store()) === 'available'; }
        catch (Throwable $error) { return false; }
    }

    public function register(): void
    {
        if (!self::ready()) return;
        register_rest_route(Site::REST_NAMESPACE, '/agent-card', [
            'methods' => 'GET, HEAD', 'permission_callback' => '__return_true', 'callback' => [$this, 'restCard'],
            'show_in_index' => false,
        ]);
    }

    public function restCard(WP_REST_Request $request): WP_REST_Response
    {
        try
        {
            PublicRequest::query($request, []);
            if ((string) $request->get_header('x-http-method-override') !== '' || (string) $request->get_body() !== '')
                return new WP_REST_Response(null, 400, ['Cache-Control' => 'no-store']);
            $card = $this->card();
            if ($card === null) return new WP_REST_Response(null, 404, ['Cache-Control' => 'no-store']);
            $etag = self::etag($card);
            $unchanged = self::matchesValidator($etag, (string) $request->get_header('if-none-match'));
            return new WP_REST_Response($unchanged ? null : $card, $unchanged ? 304 : 200,
                ['Cache-Control' => self::CARD_CACHE, 'ETag' => $etag]);
        }
        catch (Throwable $error) { return new WP_REST_Response(null, 400, ['Cache-Control' => 'no-store']); }
    }

    /** @param mixed $response */
    public function headers(bool $served, $response, WP_REST_Request $request, WP_REST_Server $server): bool
    {
        if ($served || rtrim($request->get_route(), '/') !== '/' . Site::REST_NAMESPACE . '/agent-card') return $served;
        $status = $response instanceof WP_REST_Response ? $response->get_status() : 404;
        $server->send_header('Cache-Control', in_array($status, [200, 304], true) ? self::CARD_CACHE : 'no-store');
        return $status === 304 || $request->get_method() === 'HEAD';
    }

    public function wellKnown(): void
    {
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? '');
        if (!is_ssl() || ($_SERVER['REQUEST_URI'] ?? '') !== self::WELL_KNOWN || !in_array($method, ['GET', 'HEAD'], true))
            return;
        try
        {
            $alias = self::rootCardUrl();
            if ($alias === null) return;
            $authority = wp_parse_url($alias);
            $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
            $expected = strtolower($authority['host']) . (isset($authority['port']) ? ':' . $authority['port'] : '');
            if ($host !== $expected && (isset($authority['port']) || $host !== $expected . ':443')) return;
            $card = $this->card();
            if ($card === null) return;
        }
        catch (Throwable $error) { return; }

        $etag = self::etag($card);
        $unchanged = self::matchesValidator($etag, (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? ''));
        header('Cache-Control: ' . self::CARD_CACHE);
        header('ETag: ' . $etag);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        if ($unchanged || $method === 'HEAD')
        {
            status_header($unchanged ? 304 : 200);
            exit;
        }

        wp_send_json($card, 200);
    }

    public static function rootCardUrl(): ?string
    {
        $home = wp_parse_url(home_url('/', 'https'));
        if (!is_array($home) || empty($home['host']) || ($home['path'] ?? '/') !== '/'
            || isset($home['query']) || isset($home['fragment']) || isset($home['user']) || isset($home['pass'])) return null;

        $host = strtolower($home['host']);
        $port = $home['port'] ?? 443;
        $authority = $host . ($port !== 443 ? ':' . $port : '');
        $url = 'https://' . $authority . self::WELL_KNOWN;
        if (!is_multisite()) return $url;

        $sites = get_sites(['domain__in' => array_values(array_unique([$host, $authority])), 'number' => 2]);
        return count($sites) === 1 && (int) $sites[0]->blog_id === (int) get_current_blog_id() && $sites[0]->path === '/' ? $url : null;
    }

    public function siteMetadata(): void
    {
        if (!is_front_page()) return;
        $card = $this->card();
        if ($card === null) return;
        $metadata = [
            '@context' => 'https://schema.org', '@type' => 'DigitalDocument',
            'name' => $card['name'], 'url' => $card['capabilities']['extensions'][0]['params']['cardUrl'],
            'encodingFormat' => 'application/json',
            'about' => ['@id' => $card['provider']['url']],
        ];
        echo '<script type="application/ld+json">' . wp_json_encode($metadata, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        if (apply_filters('DayTidy/AgentAccess/a2a_card_link', true))
            echo '<link rel="describedby" type="application/json" href="' . esc_url($metadata['url']) . '">';
    }

    /** @return array<string, mixed>|null */
    private function card(): ?array
    {
        if (!is_ssl()) return null;
        try
        {
            $store = new Store();
            if (Site::a2aStatus($store) !== 'available') return null;
            $source = home_url('/', 'https');
            $name = sanitize_text_field((string) get_option('blogname')) ?: 'DayTidy';
            $card = [
                'name' => $name,
                'description' => 'Find published offerings, check availability, and start an enabled guest booking flow.',
                'version' => '1.0.0',
                'provider' => ['organization' => $name, 'url' => $source],
                'supportedInterfaces' => [[
                    'url' => Site::a2aResource(), 'protocolBinding' => 'JSONRPC', 'protocolVersion' => A2aWire::VERSION,
                ]],
                'capabilities' => [
                    'streaming' => false, 'pushNotifications' => false, 'extendedAgentCard' => false,
                    'extensions' => [[
                        'uri' => A2aWire::EXTENSION, 'required' => false, 'description' => 'DayTidy structured booking commands and site identity.',
                        'params' => ['siteId' => $store->site(), 'sourceUrl' => $source, 'cardUrl' => Site::endpoint('agent-card')],
                    ]],
                ],
                'defaultInputModes' => ['application/json'], 'defaultOutputModes' => ['application/json'],
                'skills' => [
                    self::skill('offerings', 'Offerings', 'List public offerings and retrieve options and booking requirements.',
                        ['offerings.list', 'offerings.get'], '{"operation":"offerings.list","input":{}}'),
                    self::skill('availability', 'Availability', 'Check slots or find the earliest availability within a local time window over up to 90 days.',
                        ['availability.get', 'availability.search'],
                        '{"operation":"availability.search","input":{"offering_id":123,"option_id":456,"from":"2026-11-15","time_window":{"start":"08:00","end":"09:00"}}}'),
                    self::skill('quote', 'Quote', 'Price a selection and return an expiring quote.', ['quote.create']),
                ],
            ];
            if (GuestSettings::enabled($store))
            {
                $card['skills'][] = self::skill('guest-booking', 'Guest booking',
                    'Quote and create a guest booking using a short-lived booking capability.',
                    ['guest.quote.create', GuestOperations::OPERATION, 'guest.booking.continue']);
                $card['capabilities']['extensions'][0]['params']['guestContractUrl'] = Site::endpoint('guest/openapi');
                $card['capabilities']['extensions'][0]['params']['guestCapabilityHeader'] = GuestOperations::HEADER;
                $payment = GuestPayments::capability($store);
                if ($payment)
                    $card['capabilities']['extensions'][0]['params']['guestPaymentProviders'] = [
                        array_diff_key($payment, ['amount_minor' => true]),
                    ];
            }

            if (GuestSettings::cancellationEnabled($store))
            {
                $card['skills'][] = self::skill('guest-cancellation', 'Guest booking cancellation',
                    'Cancel one public guest booking with a fresh email code and explicit customer approval.',
                    [GuestCancellation::REQUEST, GuestCancellation::OPERATION]);
                $card['capabilities']['extensions'][0]['params']['guestCancellationContractUrl'] = Site::endpoint('guest/openapi');
                $card['capabilities']['extensions'][0]['params']['guestCancellationCapabilityHeader'] = GuestCancellation::HEADER;
            }

            return $card;
        }
        catch (Throwable $error) { return null; }
    }

    /** @param list<string> $tags
     * @return array<string, mixed>
     */
    private static function skill(string $id, string $name, string $description, array $tags, string $example = ''): array
    {
        $skill = ['id' => 'daytidy.' . $id, 'name' => $name, 'description' => $description, 'tags' => $tags];
        if ($example !== '') $skill['examples'] = [$example];
        return $skill;
    }

    /** @param array<string, mixed> $card */
    private static function etag(array $card): string
    {
        return '"' . hash('sha256', (string) wp_json_encode($card)) . '"';
    }

    private static function matchesValidator(string $etag, string $header): bool
    {
        if (strlen($header) > 2048) return false;
        foreach (explode(',', $header) as $tag)
        {
            $tag = trim($tag);
            if ($tag === '*' || $tag === $etag || $tag === 'W/' . $etag) return true;
        }

        return false;
    }
}
