<?php

namespace DayTidy\AgentAccess;

use DayTidy\Application\ServiceError;
use stdClass;
use Throwable;
use WP;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

final class A2aEndpoint
{
    private const PUBLIC_OPERATIONS = [
        'offerings.list' => ['listOfferings', [], ['query', 'limit', 'cursor', 'locale']],
        'offerings.get' => ['getOffering', ['offering_id'], ['locale']],
        'availability.get' => ['getAvailability', ['offering_id', 'option_id', 'from', 'until', 'timezone'],
            ['quantity', 'resource_id', 'limit', 'cursor', 'locale']],
    ];
    private const NOTIFICATION_METHODS = [
        'CreateTaskPushNotificationConfig', 'GetTaskPushNotificationConfig', 'ListTaskPushNotificationConfigs',
        'DeleteTaskPushNotificationConfig',
    ];

    public function init(): void
    {
        add_action('parse_request', [$this, 'isolate'], 5);
        add_action('rest_api_init', [$this, 'register']);
        add_filter('rest_pre_dispatch', [$this, 'serve'], 10, 3);
        add_filter('rest_pre_serve_request', [$this, 'headers'], 10, 4);
    }

    private static function matches(string $route): bool
    {
        return rtrim($route, '/') === '/' . Site::REST_NAMESPACE . '/a2a';
    }

    public function isolate(WP $wp): void
    {
        $route = $wp->query_vars['rest_route'] ?? null;
        if (!is_string($route) || !self::matches($route)) return;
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
        if (!is_ssl()) return;
        register_rest_route(Site::REST_NAMESPACE, '/a2a', [
            'methods' => 'POST', 'permission_callback' => '__return_true', 'callback' => [$this, 'dispatch'],
            'show_in_index' => false,
        ]);
    }

    /**
     * Handle the raw envelope before WordPress parses or rewrites the JSON body.
     * @param mixed $response
     * @return mixed
     */
    public function serve($response, WP_REST_Server $server, WP_REST_Request $request)
    {
        return $response === null && self::matches($request->get_route()) ? $this->dispatch($request) : $response;
    }

    /** @param mixed $response */
    public function headers(bool $served, $response, WP_REST_Request $request, WP_REST_Server $server): bool
    {
        if (!self::matches($request->get_route())) return $served;
        remove_filter('rest_pre_serve_request', 'rest_send_cors_headers');
        $server->send_header('Cache-Control', 'no-store');
        $server->send_header('X-Content-Type-Options', 'nosniff');
        return $served;
    }

    public function dispatch(WP_REST_Request $request): WP_REST_Response
    {
        $trace = Store::id();
        $id = null;
        $store = null;
        $activity = null;
        $previousUser = get_current_user_id();
        try
        {
            if ($previousUser) wp_set_current_user(0);
            $store = new Store();
            $guestToken = (string) $request->get_header(GuestOperations::HEADER);
            $cancelToken = (string) $request->get_header(GuestCancellation::HEADER);
            $guestCredential = is_ssl()
                && (($guestToken !== '') !== ($cancelToken !== ''));
            $enabled = Site::a2aStatus($store) === 'available';
            if (!$enabled && !$guestCredential) throw A2aError::domain('feature_unavailable');
            $activity = new Activity($store, $trace);
            $actual = defined('REST_REQUEST') && REST_REQUEST ? ($_SERVER['REQUEST_METHOD'] ?? '') : $request->get_method();
            if ($actual !== 'POST' || $request->get_method() !== 'POST')
                throw new A2aError(-32600, [], 405);
            if ((string) $request->get_header('x-http-method-override') !== '') throw new A2aError(-32600);
            $query = PublicRequest::query($request, ['A2A-Version']);
            $body = (string) $request->get_body();
            if (strlen($body) > PublicRequest::MAX_JSON_BYTES) throw new A2aError(-32600, [], 413);
            $type = strtolower(trim(explode(';', (string) $request->get_header('content-type'), 2)[0]));
            if ($type !== 'application/json') throw new A2aError(-32005, [], 415);
            $version = trim((string) $request->get_header('a2a-version'));
            if (isset($query['A2A-Version']) && $version !== '' && $version !== $query['A2A-Version']) throw new A2aError(-32600);
            $envelope = self::envelope($body);
            $id = $envelope->id;
            if (($version !== '' ? $version : ($query['A2A-Version'] ?? '')) !== A2aWire::VERSION) throw new A2aError(-32009);
            $cancellationReplay = $guestCredential && $cancelToken !== '' && $envelope->method === 'SendMessage'
                && ($envelope->params->message->parts[0]->data->operation ?? null) === GuestCancellation::OPERATION;
            // The cancellation service gates uncommitted confirmations again under the writer lock.
            if (!$enabled && $envelope->method !== 'GetTask' && !$cancellationReplay)
                throw A2aError::domain('feature_unavailable');
            $headers = [];
            $result = $this->call($store, $activity, $envelope, $guestToken, $cancelToken, $headers);
            $pending = $result['task']['status']['message']['parts'][0]['data']->retry_after
                ?? $result['status']['message']['parts'][0]['data']->retry_after ?? 0;
            return self::response(['jsonrpc' => '2.0', 'id' => $id, 'result' => $result], 200, $trace,
                $headers + ($pending > 0 ? ['Retry-After' => (string) $pending] : []));
        }
        catch (Throwable $failure)
        {
            if ($failure instanceof A2aError) $error = $failure;
            else if ($failure instanceof RateLimited) $error = A2aError::domain('rate_limited', $failure->delay());
            else if ($failure instanceof ServiceError) $error = A2aError::domain($failure->reason());
            else $error = A2aError::domain('temporarily_unavailable');

            $headers = $error->retry() > 0 ? ['Retry-After' => (string) $error->retry()] : [];
            if ($error->status() === 405) $headers['Allow'] = 'POST';
            // Failures before command dispatch also consume an anonymous request budget.
            if ($activity && in_array($error->getCode(), [-32700, -32600, -32601, -32009], true))
            {
                try { $activity->limit('public'); }
                catch (RateLimited $limited)
                {
                    $error = A2aError::domain('rate_limited', $limited->delay());
                    $headers = ['Retry-After' => (string) $limited->delay()];
                }
                catch (Throwable $unavailable) { $error = A2aError::domain('temporarily_unavailable'); }
            }

            return self::response(['jsonrpc' => '2.0', 'id' => $id, 'error' => $error->wire($trace)], $error->status(), $trace, $headers);
        }
        finally { if ($previousUser) wp_set_current_user($previousUser); }
    }

    private static function envelope(string $body): stdClass
    {
        json_decode($body, false, 64);
        if (json_last_error() !== JSON_ERROR_NONE) throw new A2aError(-32700);
        try { $value = Canonical::parse($body, true, true); }
        catch (ServiceError $error) { throw new A2aError(-32600); }

        if (($value->jsonrpc ?? '') !== '2.0' || !property_exists($value, 'id')
            || !($value->id === null || is_int($value->id) || is_string($value->id) && strlen($value->id) <= 256)
            || !is_string($value->method ?? null) || array_diff(array_keys(get_object_vars($value)), ['jsonrpc', 'id', 'method', 'params']))
            throw new A2aError(-32600);
        return $value;
    }

    /**
     * @return array<string, mixed>
     * @param array<mixed> $headers
     */
    private function call(Store $store, Activity $activity, stdClass $envelope,
        string $guestToken, string $cancelToken, array &$headers): array
    {
        $method = $envelope->method;
        if (in_array($method, self::NOTIFICATION_METHODS, true)) throw new A2aError(-32003);
        if (in_array($method, ['SendStreamingMessage', 'SubscribeToTask', 'GetExtendedAgentCard'], true)) throw new A2aError(-32004);
        if (!in_array($method, ['SendMessage', 'GetTask'], true)) throw new A2aError(-32601);

        $params = $envelope->params ?? new stdClass();
        if (!$params instanceof stdClass || (isset($params->tenant) && $params->tenant !== '')) throw new A2aError(-32602);
        A2aWire::metadata($params);
        $tasks = new A2aProjection($store);
        if ($method === 'SendMessage')
        {
            // Authenticate booking and task continuations before touching their command payload.
            $part = $params->message->parts[0] ?? null;
            $operation = $part->data->operation ?? null;
            if (in_array($operation, [GuestCancellation::REQUEST, GuestCancellation::OPERATION], true))
                return $this->guestCancellation($store, $activity, $params, $cancelToken, $headers);
            if (in_array($operation, ['guest.quote.create', GuestOperations::OPERATION, 'guest.booking.continue'], true))
                return $this->guestMessage($store, $activity, $params, $guestToken);

            if (isset($params->message->taskId)) throw new A2aError(-32004);
            $activity->limit($operation === 'quote.create' ? 'quote' : 'public');
            [$message, $command] = A2aWire::message($params);
            return ['message' => $this->publicOperation($store, $activity, $tasks, $message, $command)];
        }

        if ($guestToken !== '' || $cancelToken !== '')
        {
            $activity->limit('public');
            A2aWire::shape($params, ['id'], ['tenant', 'historyLength']);
            if (isset($params->historyLength)) A2aWire::count($params->historyLength, 0, 2147483647);
            if ($guestToken !== '' && $cancelToken !== '') throw new A2aError(-32602);
            $id = A2aWire::key($params->id);
            if ($cancelToken !== '')
                return $tasks->guest((new GuestCancellation($store))->status($id, $cancelToken, $activity));
            return $tasks->guest((new GuestOperations($store))->status($id, $guestToken));
        }

        $activity->limit('public');
        throw A2aError::domain('unauthenticated');
    }

    /** @return array<mixed> */
    private function guestMessage(Store $store, Activity $activity, stdClass $params, string $token): array
    {
        $activity->limit(($params->message->parts[0]->data->operation ?? '') === 'guest.quote.create' ? 'guest_prequote' : 'public');
        [$message, $command] = A2aWire::message($params);
        $operations = new GuestOperations($store);
        $tasks = new A2aProjection($store);
        if ($command->operation === 'guest.quote.create')
        {
            if (isset($message->taskId) || property_exists($command, 'idempotency_key')) throw new A2aError(-32602);
            $quote = $operations->quote(PublicRequest::selectionFromObject($command->input), $activity);
            return ['message' => A2aWire::responseMessage(Store::id(), $tasks->publicContext($message->contextId ?? null), $quote)];
        }

        if ($command->operation === GuestOperations::OPERATION)
        {
            if (isset($message->taskId) || !is_string($command->idempotency_key ?? null)) throw new A2aError(-32602);
            $result = $operations->create($command->input, $token, $command->idempotency_key, $activity);
        }
        else
        {
            if (!isset($message->taskId, $message->contextId) || $message->taskId !== $message->contextId
                || property_exists($command, 'idempotency_key')) throw new A2aError(-32602);
            $result = $operations->resume($message->taskId, $token, $command->input, $activity);
        }

        return ['task' => $tasks->guest($result)];
    }

    /**
     * @param array<mixed> $headers
     * @return array<mixed>
     */
    private function guestCancellation(Store $store, Activity $activity, stdClass $params, string $token, array &$headers): array
    {
        $activity->limit('public');
        [$message, $command] = A2aWire::message($params);
        $operations = new GuestCancellation($store);
        if ($command->operation === GuestCancellation::REQUEST)
        {
            if (isset($message->taskId) || isset($message->contextId)
                || property_exists($command, 'idempotency_key')) throw new A2aError(-32602);
            [$result, $issuedToken] = $operations->request($command->input, $activity, true);
            $headers[GuestCancellation::HEADER] = $issuedToken;
        }
        else
        {
            if (!isset($message->taskId, $message->contextId) || $message->taskId !== $message->contextId
                || !is_string($command->idempotency_key ?? null)) throw new A2aError(-32602);
            $result = $operations->confirm($message->taskId, $token, $command->input, $command->idempotency_key, $activity, true);
        }

        return ['task' => (new A2aProjection($store))->guest($result)];
    }

    /** @return array<string, mixed> */
    private function publicOperation(Store $store, Activity $activity, A2aProjection $tasks, stdClass $message, stdClass $command): array
    {
        if (property_exists($command, 'idempotency_key')) throw new A2aError(-32602);
        $context = $tasks->publicContext($message->contextId ?? null);
        $operations = new PublicOperations($store);
        if ($command->operation === 'quote.create')
        {
            $data = $operations->quote(PublicRequest::selectionFromObject($command->input), $activity);
            return A2aWire::responseMessage(Store::id(), $context, $data);
        }

        if ($command->operation === 'availability.search')
        {
            $input = PublicRequest::searchFromObject($command->input);
            [$data] = $operations->query('findAvailableSlots', $input, $input['offering_id']);
            return A2aWire::responseMessage(Store::id(), $context, $data);
        }

        $profile = self::PUBLIC_OPERATIONS[$command->operation] ?? null;
        if (!$profile) throw new A2aError(-32004);
        [$operation, $required, $optional] = $profile;
        A2aWire::shape($command->input, $required, $optional);
        $input = [];
        foreach (get_object_vars($command->input) as $key => $value)
        {
            $numeric = in_array($key, ['offering_id', 'option_id', 'resource_id', 'quantity', 'limit'], true);
            if ($numeric ? (!is_int($value) || $value < 1) : (!is_string($value) || strpos($value, "\0") !== false))
                throw new A2aError(-32602);
            if ($key === 'cursor' && strlen($value) > 512) throw new A2aError(-32602);
            $input[$key] = (string) $value;
        }

        [$data] = $operations->query($operation, $input, $input['offering_id'] ?? '');
        return A2aWire::responseMessage(Store::id(), $context, $data);
    }

    /** @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    private static function response(array $body, int $status, string $trace, array $headers): WP_REST_Response
    {
        return new WP_REST_Response($body, $status, $headers + [
            'Cache-Control' => 'no-store', 'X-Request-ID' => $trace, 'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }
}
