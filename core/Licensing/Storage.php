<?php
namespace DayTidy\Licensing;

class Storage
{
    public const OPTION = 'daytidy_licenses';

    /**
     * @return array<string, mixed[]>
     */
    public function all(): array
    {
        $licenses = get_option(self::OPTION, []);

        return is_array($licenses) ? $licenses : [];
    }

    /**
     * @return mixed[]
     */
    public function get(string $product_id): array
    {
        $licenses = $this->all();
        $record = $licenses[$product_id] ?? [];

        if (!is_array($record)) $record = [];

        return array_merge($this->defaults($product_id), $record);
    }

    /**
     * @param mixed[] $record
     * @return mixed[]
     */
    public function save(string $product_id, array $record): array
    {
        $licenses = $this->all();
        $record = array_merge($this->get($product_id), $record);
        $record['product_id'] = $product_id;

        $licenses[$product_id] = $this->sanitize($record);
        update_option(self::OPTION, $licenses, false);

        return $licenses[$product_id];
    }

    /**
     * @return mixed[]
     */
    public function defaults(string $product_id): array
    {
        return [
            'license_key' => '',
            'product_id' => $product_id,
            'status' => License::STATUS_MISSING,
            'activation_id' => '',
            'site_id' => '',
            'expires_at' => '',
            'renews_at' => '',
            'plan' => '',
            'entitlements' => [],
            'update_eligible' => false,
            'last_validated_at' => 0,
            'last_valid_at' => 0,
            'last_response_status' => '',
            'last_error' => '',
        ];
    }

    /**
     * @param mixed[] $record
     * @return mixed[]
     */
    private function sanitize(array $record): array
    {
        $record['license_key'] = sanitize_text_field((string) ($record['license_key'] ?? ''));
        $record['product_id'] = sanitize_key((string) ($record['product_id'] ?? ''));
        $record['status'] = License::normalizeStatus((string) ($record['status'] ?? License::STATUS_MISSING));
        $record['activation_id'] = sanitize_text_field((string) ($record['activation_id'] ?? ''));
        $record['site_id'] = sanitize_text_field((string) ($record['site_id'] ?? ''));
        $record['expires_at'] = sanitize_text_field((string) ($record['expires_at'] ?? ''));
        $record['renews_at'] = sanitize_text_field((string) ($record['renews_at'] ?? ''));
        $record['plan'] = sanitize_text_field((string) ($record['plan'] ?? ''));
        $record['last_response_status'] = sanitize_text_field((string) ($record['last_response_status'] ?? ''));
        $record['last_error'] = sanitize_text_field((string) ($record['last_error'] ?? ''));
        $record['last_validated_at'] = absint($record['last_validated_at'] ?? 0);
        $record['last_valid_at'] = absint($record['last_valid_at'] ?? 0);
        $record['update_eligible'] = (bool) ($record['update_eligible'] ?? false);
        $record['entitlements'] = Entitlements::normalizeList($record['entitlements'] ?? []);

        return array_intersect_key($record, $this->defaults((string) $record['product_id']));
    }
}
