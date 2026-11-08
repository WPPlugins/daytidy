<?php
namespace DayTidy\Licensing;

use Webilia\WP\Plugin\Licensing as WebiliaLicensing;

class ApiClient
{
    /**
     * @return mixed[]
     */
    public function activate(string $product_id, string $license_key): array
    {
        $response = $this->client($product_id)->activate($license_key);
        $result = $this->normalizeActivationResponse($product_id, $response);

        if (empty($result['success']))
        {
            return $result;
        }

        $validation = $this->client($product_id)->validate();

        if (!count($validation))
        {
            $fallback = $this->rawValidationDenial($product_id);

            if (count($fallback))
            {
                return $fallback;
            }

            return $result;
        }

        $validated = $this->normalizeResponse($validation);
        $validated['record'] = array_merge(
            isset($result['record']) && is_array($result['record']) ? $result['record'] : [],
            isset($validated['record']) && is_array($validated['record']) ? $validated['record'] : []
        );

        return $validated;
    }

    /**
     * @param mixed[] $record
     * @return mixed[]
     */
    public function deactivate(string $product_id, array $record): array
    {
        $this->syncOptions($product_id, $record);

        $success = $this->client($product_id)->deactivate((string) ($record['license_key'] ?? ''));

        return [
            'success' => $success,
            'status' => $success ? License::STATUS_INACTIVE : License::STATUS_UNAVAILABLE,
            'message' => $success
                ? __('License deactivated.', 'daytidy')
                : __('License could not be deactivated. Please try again.', 'daytidy'),
            'record' => [
                'status' => $success ? License::STATUS_INACTIVE : License::STATUS_UNAVAILABLE,
                'activation_id' => $success ? '' : (string) ($record['activation_id'] ?? ''),
                'site_id' => '',
                'last_response_status' => $success ? License::STATUS_INACTIVE : License::STATUS_UNAVAILABLE,
                'last_error' => $success ? '' : __('License could not be deactivated. Please try again.', 'daytidy'),
            ],
        ];
    }

    /**
     * @param mixed[] $record
     * @return mixed[]
     */
    public function validate(string $product_id, array $record): array
    {
        $this->syncOptions($product_id, $record);

        $response = $this->client($product_id)->validate();

        if (!count($response))
        {
            $fallback = $this->rawValidationDenial($product_id);

            if (count($fallback))
            {
                return $fallback;
            }

            return $this->failure(
                License::STATUS_UNAVAILABLE,
                __('License status could not be refreshed. DayTidy will keep using the last known status when possible.', 'daytidy')
            );
        }

        return $this->normalizeResponse($response);
    }

    public function clear(string $product_id): void
    {
        delete_option($this->licenseKeyOption($product_id));
        delete_option($this->activationIdOption($product_id));
    }

    private function client(string $product_id): WebiliaLicensing
    {
        $client = new WebiliaLicensing(
            $this->licenseKeyOption($product_id),
            $this->activationIdOption($product_id),
            $this->basename($product_id)
        );
        $client->setServer((string) apply_filters(
            'DayTidy/F__DayTidy/Licensing/ApiClient__endpoint/url',
            $client->getServer(),
            $product_id
        ));

        return $client;
    }

    /**
     * WebiliaLicensing::validate() intentionally returns [] for status=false.
     * Use the same client configuration to preserve hard denials without
     * classifying them as temporary outages.
     *
     * @return mixed[]
     */
    private function rawValidationDenial(string $product_id): array
    {
        $client = $this->client($product_id);
        $request = wp_remote_get($client->getServer(), [
            'body' => [
                'action' => 'validate',
                'basename' => $client->getBasename(),
                'code' => $client->getLicenseKey(),
                'url' => get_site_url(),
                'activation_id' => $client->getActivationId(),
            ],
        ]);

        if (is_wp_error($request) || wp_remote_retrieve_response_code($request) !== 200)
        {
            return [];
        }

        $response = json_decode(wp_remote_retrieve_body($request), true);

        if (!is_array($response) || !array_key_exists('status', $response) || $response['status'])
        {
            return [];
        }

        return $this->normalizeResponse($response);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    private function normalizeResponse(array $data): array
    {
        $payload = isset($data['data']) && is_array($data['data']) ? $data['data'] : $data;
        $raw_status = $payload['status'] ?? $data['status'] ?? '';
        $status = is_bool($raw_status) || is_int($raw_status)
            ? ((bool) $raw_status ? License::STATUS_ACTIVE : License::STATUS_INVALID)
            : License::normalizeStatus((string) $raw_status);

        if ($status === License::STATUS_MISSING)
        {
            $active = (bool) ($payload['active'] ?? $payload['valid'] ?? $data['success'] ?? false);
            $expired = (bool) ($payload['expired'] ?? false);
            $status = $expired ? License::STATUS_EXPIRED : ($active ? License::STATUS_ACTIVE : License::STATUS_INVALID);
        }

        $success = $status === License::STATUS_ACTIVE;
        $message = (string) ($payload['message'] ?? $data['message'] ?? '');

        $record = [
            'success' => $success,
            'status' => $status,
            'message' => $message,
            'record' => [
                'status' => $status,
                'last_response_status' => $status,
                'last_error' => $status === License::STATUS_ACTIVE ? '' : $message,
            ],
        ];

        $this->copyOptionalRecordValue($record['record'], $payload, 'activation_id', ['activation_id', 'activation']);
        $this->copyOptionalRecordValue($record['record'], $payload, 'site_id', ['site_id', 'site']);
        $this->copyOptionalRecordValue($record['record'], $payload, 'expires_at', ['expires_at', 'expires']);
        $this->copyOptionalRecordValue($record['record'], $payload, 'renews_at', ['renews_at', 'renewal_at']);
        $this->copyOptionalRecordValue($record['record'], $payload, 'plan', ['plan']);

        if (array_key_exists('entitlements', $payload) || array_key_exists('features', $payload))
        {
            $record['record']['entitlements'] = Entitlements::normalizeList($payload['entitlements'] ?? $payload['features'] ?? []);
        }

        if (array_key_exists('update_eligible', $payload) || array_key_exists('updates', $payload))
        {
            $record['record']['update_eligible'] = (bool) ($payload['update_eligible'] ?? $payload['updates']);
        }

        return $record;
    }

    /**
     * @param mixed[] $response
     * @return mixed[]
     */
    private function normalizeActivationResponse(string $product_id, array $response): array
    {
        $success = (bool) ($response[0] ?? false);
        $message = $this->messageFromActivationResponse($response[1] ?? '');

        if (!$success)
        {
            return $this->failure(
                $this->statusFromActivationResponse($response[1] ?? null),
                $message
            );
        }

        return [
            'success' => true,
            'status' => License::STATUS_ACTIVE,
            'message' => $message,
            'record' => [
                'status' => License::STATUS_ACTIVE,
                'activation_id' => sanitize_text_field((string) ($response[2] ?? '')),
                'site_id' => '',
                'entitlements' => [str_replace('-', '_', sanitize_key($product_id))],
                'update_eligible' => true,
                'last_response_status' => License::STATUS_ACTIVE,
                'last_error' => '',
            ],
        ];
    }

    /**
     * @param mixed $message
     */
    private function messageFromActivationResponse($message): string
    {
        if ($message === WebiliaLicensing::STATUS_VALID) return __('License activated.', 'daytidy');
        if ($message === WebiliaLicensing::STATUS_INVALID) return __('License is invalid.', 'daytidy');
        if (is_string($message) && sanitize_key($message) === License::STATUS_INVALID) return __('License is invalid.', 'daytidy');
        if ($message === WebiliaLicensing::ERROR_CONNECTION) return __('License server returned an unreadable response.', 'daytidy');
        if ($message === WebiliaLicensing::ERROR_UNKNOWN) return __('License server returned an unknown error.', 'daytidy');
        if (is_string($message) && $message !== '') return $message;

        return __('License request failed.', 'daytidy');
    }

    /**
     * @param mixed $message
     */
    private function statusFromActivationResponse($message): string
    {
        if ($message === WebiliaLicensing::STATUS_INVALID) return License::STATUS_INVALID;
        if (is_string($message) && sanitize_key($message) === License::STATUS_INVALID) return License::STATUS_INVALID;

        return License::STATUS_UNAVAILABLE;
    }

    /**
     * @param mixed[] $record
     * @param mixed[] $payload
     * @param string[] $payload_keys
     */
    private function copyOptionalRecordValue(array &$record, array $payload, string $record_key, array $payload_keys): void
    {
        foreach ($payload_keys as $payload_key)
        {
            if (!array_key_exists($payload_key, $payload)) continue;

            $record[$record_key] = (string) $payload[$payload_key];
            return;
        }
    }

    /**
     * @param mixed[] $record
     */
    private function syncOptions(string $product_id, array $record): void
    {
        update_option($this->licenseKeyOption($product_id), (string) ($record['license_key'] ?? ''), false);
        update_option($this->activationIdOption($product_id), (string) ($record['activation_id'] ?? ''), false);
    }

    private function licenseKeyOption(string $product_id): string
    {
        return 'daytidy_license_key_' . sanitize_key($product_id);
    }

    private function activationIdOption(string $product_id): string
    {
        return 'daytidy_activation_id_' . sanitize_key($product_id);
    }

    private function basename(string $product_id): string
    {
        $product = Products::get($product_id);
        $basename = (string) ($product['plugin'] ?? '');

        return $basename !== '' ? $basename : sanitize_key($product_id);
    }

    /**
     * @return mixed[]
     */
    private function failure(string $status, string $message): array
    {
        return [
            'success' => false,
            'status' => License::normalizeStatus($status),
            'message' => $message,
            'record' => [
                'status' => License::normalizeStatus($status),
                'last_response_status' => License::normalizeStatus($status),
                'last_error' => $message,
            ],
        ];
    }
}
