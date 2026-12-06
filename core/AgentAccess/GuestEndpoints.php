<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use Throwable;
use WP;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class GuestEndpoints
{
    private const ROUTES = [
        'guest/openapi' => ['GET', 'describeGuestBooking'],
        'guest/quotes' => ['POST', 'createGuestQuote'],
        'guest/bookings' => ['POST', 'createGuestBooking'],
        'guest/operations/(?P<id>[a-f0-9]{64})' => ['GET', 'getGuestOperation'],
        'guest/operations/(?P<id>[a-f0-9]{64})/continue' => ['POST', 'continueGuestBooking'],
    ];

    private const CANCELLATION_ROUTES = [
        'guest/cancellations' => ['POST', 'requestGuestCancellation'],
        'guest/cancellations/(?P<id>[a-f0-9]{64})/confirm' => ['POST', 'confirmGuestCancellation'],
        'guest/cancellations/(?P<id>[a-f0-9]{64})' => ['GET', 'getGuestCancellation'],
    ];

    public function init(): void
    {
        add_action('parse_request', [$this, 'isolate'], 5);
        add_action('rest_api_init', [$this, 'register']);
        add_filter('rest_pre_dispatch', [$this, 'dispatch'], 10, 3);
        add_filter('rest_pre_serve_request', [$this, 'headers'], 10, 4);
        add_action('wp_head', [$this, 'discovery']);
    }

    /** @return array<mixed>|null */
    private static function route(string $path): ?array
    {
        foreach (self::ROUTES + self::CANCELLATION_ROUTES as $route => $profile)
        {
            if (preg_match('#^/' . Site::REST_NAMESPACE . '/' . $route . '/?$#D', $path, $matches))
                return [$profile[0], $profile[1], $matches['id'] ?? ''];
        }

        return null;
    }

    public function isolate(WP $wp): void
    {
        $route = $wp->query_vars['rest_route'] ?? null;
        if (!is_string($route) || !self::route($route)) return;
        remove_filter('determine_current_user', 'wp_validate_application_password', 20);
        remove_filter('rest_authentication_errors', 'rest_application_password_check_errors', 90);
        remove_filter('rest_authentication_errors', 'rest_cookie_check_errors', 100);
        unset($_GET['_jsonp'], $_GET['_envelope'], $_GET['_embed'], $_GET['_method']);
        add_action('rest_api_init', static function (): void
        {
            remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        }, 100);
    }

    public function register(): void
    {
        foreach (self::ROUTES + self::CANCELLATION_ROUTES as $route => [$method])
        {
            register_rest_route(Site::REST_NAMESPACE, '/' . $route, [
                'methods' => $method, 'permission_callback' => '__return_true', 'show_in_index' => false,
                'callback' => fn(WP_REST_Request $request): WP_REST_Response => $this->handle($request, self::route($request->get_route())),
            ]);
        }
    }

    /**
     * @param mixed $response
     * @return mixed
     */
    public function dispatch($response, WP_REST_Server $server, WP_REST_Request $request)
    {
        if ($response !== null) return $response;
        $route = self::route($request->get_route());
        return $route ? $this->handle($request, $route) : $response;
    }

    /** @param mixed $response */
    public function headers(bool $served, $response, WP_REST_Request $request, WP_REST_Server $server): bool
    {
        if (!self::route($request->get_route())) return $served;
        $server->send_header('Cache-Control', 'no-store');
        $server->send_header('X-Content-Type-Options', 'nosniff');
        $server->send_header('Referrer-Policy', 'no-referrer');
        return $served;
    }

    public function discovery(): void
    {
        if (!is_front_page() || !is_ssl()) return;
        try
        {
            $store = new Store();
            if (!GuestSettings::enabled($store) && !GuestSettings::cancellationEnabled($store)) return;
            $url = Site::endpoint('guest/openapi');
        }
        catch (Throwable $error) { return; }

        echo '<link rel="service-desc" type="application/json" href="' . esc_url($url) . '">';
    }

    /** @param array<mixed> $route */
    private function handle(WP_REST_Request $request, array $route): WP_REST_Response
    {
        [$method, $operation, $id] = $route;
        $trace = Store::id();
        $headers = ['Cache-Control' => 'no-store', 'X-Request-Id' => $trace, 'Referrer-Policy' => 'no-referrer'];
        $previous = get_current_user_id();
        $status = 200;
        try
        {
            if ($previous) wp_set_current_user(0);
            if (!is_ssl()) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
            $actual = defined('REST_REQUEST') && REST_REQUEST ? ($_SERVER['REQUEST_METHOD'] ?? '') : $request->get_method();
            if ($actual !== $method || $request->get_method() !== $method)
                return new WP_REST_Response(self::error('method_not_allowed', $trace), 405, $headers + ['Allow' => $method]);
            if ((string) $request->get_header('x-http-method-override') !== '') throw new ServiceError(ServiceError::INVALID_ARGUMENT);

            $store = new Store();
            $activity = new Activity($store, $trace);
            $activity->limit($operation === 'createGuestQuote' ? 'guest_prequote' : 'public');
            PublicRequest::query($request, []);
            $operations = new GuestOperations($store);
            $cancellations = new GuestCancellation($store);
            $token = (string) $request->get_header(GuestOperations::HEADER);
            if ($method === 'POST')
            {
                if (strlen($request->get_body()) > PublicRequest::MAX_JSON_BYTES)
                    return new WP_REST_Response(self::error('request_too_large', $trace), 413, $headers);
                if (strtolower(trim(explode(';', (string) $request->get_header('content-type'), 2)[0])) !== 'application/json')
                    return new WP_REST_Response(self::error('unsupported_media_type', $trace), 415, $headers);
                $input = Canonical::parse($request->get_body(), true);
                if ($operation === 'createGuestQuote') $data = $operations->quote(PublicRequest::selectionFromObject($input), $activity);
                else if ($operation === 'createGuestBooking')
                    $data = $operations->create($input, $token, (string) $request->get_header('idempotency-key'), $activity);
                else if ($operation === 'requestGuestCancellation')
                {
                    [$data, $issuedToken] = $cancellations->request($input, $activity);
                    $headers[GuestCancellation::HEADER] = $issuedToken;
                }
                else if ($operation === 'confirmGuestCancellation')
                    $data = $cancellations->confirm($id, (string) $request->get_header(GuestCancellation::HEADER),
                        $input, (string) $request->get_header('idempotency-key'), $activity);
                else
                {
                    $authorization = (string) $request->get_header('authorization');
                    $payment = stripos($authorization, 'Payment ') === 0;
                    if ($payment)
                    {
                        if ((array) $input) throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                        $input->payment_credential = $operations->paymentCredential($id, $token, $authorization);
                    }

                    $data = $operations->resume($id, $token, $input, $activity);
                    if (!(array) $input && isset($data['payment_request']))
                        $headers['WWW-Authenticate'] = GuestPaymentChallenge::header($data['payment_request'], $id);
                    if ($payment && ($data['payment_status'] ?? '') === 'paid')
                    {
                        $receipt = $operations->paymentReceipt($id, $token);
                        if ($receipt !== '') $headers['Payment-Receipt'] = $receipt;
                    }
                }

                if (isset($data['state']) && in_array($data['state'], ['ready', 'pending_verification', 'processing', 'recovery_required'], true))
                    $status = 202;
                if (isset($headers['WWW-Authenticate'])) $status = 402;
            }
            else
            {
                if ((string) $request->get_body() !== '') throw new ServiceError(ServiceError::INVALID_ARGUMENT);
                if ($operation === 'describeGuestBooking') $data = self::description($store);
                else if ($operation === 'getGuestCancellation')
                    $data = $cancellations->status($id, (string) $request->get_header(GuestCancellation::HEADER), $activity);
                else $data = $operations->status($id, $token);
            }

            if (isset($data['retry_after'])) $headers['Retry-After'] = (string) $data['retry_after'];
        }
        catch (RateLimited $error)
        {
            $status = 429;
            $headers['Retry-After'] = (string) $error->delay();
            $data = self::error('rate_limited', $trace);
        }
        catch (Throwable $error)
        {
            $reason = $error instanceof ServiceError ? $error->reason() : ServiceError::TEMPORARILY_UNAVAILABLE;
            $status = [
                ServiceError::INVALID_ARGUMENT => 400, ServiceError::FEATURE_UNAVAILABLE => 403,
                ServiceError::NOT_FOUND => 404, ServiceError::QUOTE_EXPIRED => 410, 'idempotency_expired' => 410,
                ServiceError::QUOTE_STALE => 409, ServiceError::INVENTORY_UNAVAILABLE => 409, 'idempotency_conflict' => 409,
                ServiceError::TEMPORARILY_UNAVAILABLE => 503, 'verification_failed' => 422,
                'form_unsupported' => 422, 'registration_required' => 422, 'payment_method_unsupported' => 422,
                'payment_method_required' => 402, 'payment_authorization_invalid' => 422,
            ][$reason] ?? 403;
            $data = self::error($reason, $trace);
        }
        finally { if ($previous) wp_set_current_user($previous); }

        return new WP_REST_Response($data, $status, $headers);
    }

    /** @return array<mixed> */
    private static function error(string $reason, string $trace): array
    {
        return ['error' => ['code' => $reason, 'request_id' => $trace]];
    }

    /** @return array<mixed> */
    private static function description(Store $store): array
    {
        $booking = GuestSettings::enabled($store);
        $cancellation = GuestSettings::cancellationEnabled($store);
        if (!$booking && !$cancellation) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
        // Preserve empty schema objects while exposing the containers pruned below as arrays.
        $document = (array) json_decode((string) file_get_contents(__DIR__ . '/guest-openapi.json'), false, 64, JSON_THROW_ON_ERROR);
        $document['paths'] = (array) $document['paths'];
        $document['components'] = (array) $document['components'];
        foreach (['securitySchemes', 'schemas', 'responses'] as $section)
            $document['components'][$section] = (array) $document['components'][$section];
        $document['x-daytidy-a2a'] = (array) $document['x-daytidy-a2a'];
        $document['x-daytidy-a2a']['commands'] = (array) $document['x-daytidy-a2a']['commands'];
        $base = Site::resource();
        if (wp_parse_url($base, PHP_URL_QUERY) === null) $document['servers'] = [['url' => untrailingslashit($base)]];
        $urls = [
            'listOfferings' => Site::endpoint('offerings'),
            'getOffering' => Site::endpoint('offerings/OFFERING_ID'),
            'getAvailability' => Site::endpoint('offerings/OFFERING_ID/availability'),
            'findAvailableSlots' => Site::endpoint('offerings/OFFERING_ID/availability/search'),
        ];
        $marker = str_repeat('0', 64);
        $routes = $booking ? self::ROUTES : ['guest/openapi' => self::ROUTES['guest/openapi']];
        if ($cancellation) $routes += self::CANCELLATION_ROUTES;
        foreach ($routes as $route => [, $operation])
        {
            $url = Site::endpoint(str_replace('(?P<id>[a-f0-9]{64})', $marker, $route));
            $urls[$operation] = str_replace($marker, '{operation_id}', $url);
        }

        foreach ($document['paths'] as $path => $methods)
        {
            $methods = (array) $methods;
            $definition = reset($methods);
            if (!isset($urls[$definition->operationId])) unset($document['paths'][$path]);
        }

        $document['x-daytidy-a2a']['commands'] = array_filter($document['x-daytidy-a2a']['commands'],
            static fn(string $operation): bool => isset($urls[$operation]));
        if (!$booking)
        {
            unset($document['components']['securitySchemes']['GuestCapability']);
            foreach (['GuestQuote', 'Operation', 'CreateGuestBooking', 'ContinueGuestBooking',
                'StripePaymentCapability', 'StripePaymentRequest'] as $schema)
                unset($document['components']['schemas'][$schema]);
        }

        if (!$cancellation)
        {
            unset($document['x-daytidy-a2a']['cancellationStatus'], $document['components']['securitySchemes']['CancellationCapability'],
                $document['components']['responses']['GuestCancellationError']);
            if (!$document['components']['responses']) unset($document['components']['responses']);
            foreach (['GuestCancellationRequest', 'GuestCancellationConfirmation', 'GuestCancellationResult'] as $schema)
                unset($document['components']['schemas'][$schema]);
        }

        $document['x-daytidy-site'] = [
            'site_id' => $store->site(), 'website' => home_url('/', 'https'),
            'routes' => str_replace('OFFERING_ID', '{offering_id}', $urls),
        ];
        $payment = GuestPayments::capability($store);
        if ($payment)
            $document['x-daytidy-site']['payment_providers'] = [array_diff_key($payment, ['amount_minor' => true])];
        return $document;
    }
}
