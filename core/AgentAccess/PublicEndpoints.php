<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use Throwable;
use WP;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class PublicEndpoints
{
    private const ROUTES = [
        'listOfferings' => ['GET', '/offerings'],
        'getOffering' => ['GET', '/offerings/(?P<offering_id>[^/]+)'],
        'getAvailability' => ['GET', '/offerings/(?P<offering_id>[^/]+)/availability'],
        'findAvailableSlots' => ['GET', '/offerings/(?P<offering_id>[^/]+)/availability/search'],
        'createQuote' => ['POST', '/quotes'],
    ];

    public function init(): void
    {
        add_action('parse_request', [$this, 'prepareHttp'], 5);
        add_action('rest_api_init', [$this, 'register']);
        add_filter('rest_pre_dispatch', [$this, 'limitBody'], 10, 3);
        add_filter('rest_request_after_callbacks', [$this, 'invalidJson'], 10, 3);
        add_filter('rest_post_dispatch', [$this, 'finishHttp'], 10, 3);
        add_filter('rest_pre_serve_request', [$this, 'sendCacheHeader'], 10, 4);
    }

    public function register(): void
    {
        foreach (self::ROUTES as $operation => [$method, $route])
        {
            register_rest_route(Site::REST_NAMESPACE, $route, [
                'methods' => $method,
                'permission_callback' => '__return_true',
                'show_in_index' => false,
                'callback' => fn(WP_REST_Request $request): WP_REST_Response => $this->dispatch($operation, $request),
            ]);
        }
    }

    private static function operation(string $path): ?string
    {
        foreach (self::ROUTES as $operation => [, $route])
            if (preg_match('#^/' . Site::REST_NAMESPACE . $route . '/?$#iD', $path)) return $operation;
        return null;
    }

    public function prepareHttp(WP $wp): void
    {
        $route = $wp->query_vars['rest_route'] ?? null;
        if (!is_string($route) || self::operation($route) === null) return;

        // Reject these as unknown inputs from QUERY_STRING, before core can rewrite the response.
        unset($_GET['_jsonp'], $_GET['_envelope'], $_GET['_embed'], $_GET['_method']);
        add_filter('rest_send_nocache_headers', '__return_false', PHP_INT_MAX);
        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        add_action('rest_api_init', static function (): void
        {
            remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        }, 100);
    }

    /**
     * @param mixed $response
     * @return mixed
     */
    public function limitBody($response, WP_REST_Server $server, WP_REST_Request $request)
    {
        if ($response !== null || strlen((string) $request->get_body()) <= PublicRequest::MAX_JSON_BYTES) return $response;
        $operation = self::operation($request->get_route());
        return $operation === null ? $response : $this->dispatch($operation, $request, true);
    }

    /**
     * WordPress may reject JSON before calling our route. Keep validation failures in the
     * business envelope and charge them to the same rate bucket as other invalid requests.
     * @param mixed $response
     * @param array<mixed> $handler
     * @return mixed
     */
    public function invalidJson($response, array $handler, WP_REST_Request $request)
    {
        if (!($response instanceof WP_Error) || $response->get_error_code() !== 'rest_invalid_json') return $response;
        $operation = self::operation($request->get_route());
        return $operation === null ? $response : $this->dispatch($operation, $request, true);
    }

    /**
     * @param mixed $response
     * @return mixed
     */
    public function finishHttp($response, WP_REST_Server $server, WP_REST_Request $request)
    {
        if (self::operation($request->get_route()) === null) return $response;
        $response = rest_ensure_response($response);
        if (!($response instanceof WP_REST_Response)) return $response;
        $headers = array_change_key_case($response->get_headers(), CASE_LOWER);
        if (isset($headers['x-request-id'])) return $response;

        // Core authentication or method errors can occur before the route callback.
        $reasons = [400 => ServiceError::INVALID_ARGUMENT, 401 => ServiceError::FORBIDDEN,
            403 => ServiceError::FORBIDDEN, 404 => ServiceError::NOT_FOUND];
        return self::failure($reasons[$response->get_status()] ?? ServiceError::TEMPORARILY_UNAVAILABLE, Store::id());
    }

    /** @param mixed $response */
    public function sendCacheHeader(bool $served, $response, WP_REST_Request $request, WP_REST_Server $server): bool
    {
        // Core can apply its own cache header after rest_post_dispatch.
        if (self::operation($request->get_route()) !== null) $server->send_header('Cache-Control', 'no-store');
        return $served;
    }

    private function dispatch(string $operation, WP_REST_Request $request, bool $invalidBody = false): WP_REST_Response
    {
        $trace = Store::id();
        $activity = null;
        $user = get_current_user_id();
        $quote = $operation === 'createQuote';
        try
        {
            if ($user) wp_set_current_user(0);
            $store = new Store();
            $activity = new Activity($store, $trace);
            if (!Site::available($store)) throw new ServiceError(ServiceError::FEATURE_UNAVAILABLE);
            $activity->limit($quote ? 'quote' : 'public');
            $operations = new PublicOperations($store);

            $actual = defined('REST_REQUEST') && REST_REQUEST ? ($_SERVER['REQUEST_METHOD'] ?? '') : $request->get_method();
            if ($invalidBody || (string) $request->get_header('x-http-method-override') !== '' || $actual !== $request->get_method()
                || (!$quote && (string) $request->get_body() !== ''))
                throw new ServiceError(ServiceError::INVALID_ARGUMENT);

            $input = PublicRequest::query($request, $this->queryKeys($operation));
            if ($quote)
            {
                $result = $operations->quote(PublicRequest::selection($request), $activity);
                return self::respond($result, 201, $trace);
            }

            $offering = $request->get_url_params()['offering_id'] ?? '';
            [$data, $language] = $operations->query($operation, $input, $offering);
            return self::respond($data, 200, $trace, ['Content-Language' => $language]);
        }
        catch (RateLimited $error)
        {
            return $this->denied($quote ? $activity : null, 'rate_limited', $trace, $error->delay());
        }
        catch (Throwable $error)
        {
            $reason = $error instanceof ServiceError ? $error->reason() : ServiceError::TEMPORARILY_UNAVAILABLE;
            return $this->denied($quote ? $activity : null, $reason, $trace);
        }
        finally
        {
            if ($user) wp_set_current_user($user);
        }
    }

    /** @return list<string> */
    private function queryKeys(string $operation): array
    {
        if ($operation === 'listOfferings') return ['query', 'locale', 'limit', 'cursor'];
        if ($operation === 'getOffering') return ['locale'];
        if ($operation === 'findAvailableSlots') return PublicRequest::SEARCH_QUERY;
        if ($operation === 'getAvailability') return ['option_id', 'resource_id', 'quantity', 'from', 'until', 'timezone', 'locale', 'limit', 'cursor'];
        return [];
    }

    private function denied(?Activity $activity, string $reason, string $trace, int $retry = 0): WP_REST_Response
    {
        $response = self::failure($reason, $trace, $retry);
        if ($activity)
        {
            try { $activity->audit('quote_create', 'denied', [], $response->get_data()['error']['code']); }
            catch (Throwable $ignored) { /* The error response remains safe when storage is unavailable. */ }
        }

        return $response;
    }

    private static function failure(string $reason, string $trace, int $retry = 0): WP_REST_Response
    {
        $errors = [
            ServiceError::INVALID_ARGUMENT => [400, __('Invalid request.', 'daytidy')],
            ServiceError::RESOURCE_NOT_ELIGIBLE => [400, __('The resource is not eligible for customer selection.', 'daytidy')],
            ServiceError::NOT_FOUND => [404, __('Offering not found.', 'daytidy')],
            ServiceError::FORBIDDEN => [403, __('The request is forbidden.', 'daytidy')],
            ServiceError::FEATURE_UNAVAILABLE => [403, __('This feature is unavailable.', 'daytidy')],
            ServiceError::INVENTORY_UNAVAILABLE => [409, __('The selection is unavailable.', 'daytidy')],
            'rate_limited' => [429, __('Too many requests. Try again later.', 'daytidy')],
            ServiceError::TEMPORARILY_UNAVAILABLE => [503, __('Service temporarily unavailable.', 'daytidy')],
        ];
        $reason = isset($errors[$reason]) ? $reason : ServiceError::TEMPORARILY_UNAVAILABLE;
        [$status, $message] = $errors[$reason];

        return self::respond(['error' => [
            'code' => $reason, 'message' => $message, 'request_id' => $trace, 'retryable' => $status === 429 || $status === 503,
        ]], $status, $trace, $retry > 0 ? ['Retry-After' => (string) $retry] : []);
    }

    /**
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     */
    private static function respond(array $data, int $status, string $trace, array $headers = []): WP_REST_Response
    {
        return new WP_REST_Response($data, $status, $headers + [
            'Cache-Control' => 'no-store', 'X-Request-ID' => $trace,
        ]);
    }
}
