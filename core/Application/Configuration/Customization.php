<?php

namespace DayTidy\Application\Configuration;

use DayTidy\Application\ConfigurationProjection;
use DayTidy\Application\ServiceError;
use DayTidy\Data\GeneralSettings;
use DayTidy\Options\General;

final class Customization
{
    /** @return array<string, array<mixed>> */
    private static function registry(): array
    {
        return [
            'primary_color' => [
                'label' => __('Primary Color', 'daytidy'),
                'schema' => ['anyOf' => [
                    ['type' => 'string', 'pattern' => '^#(?:[a-fA-F0-9]{3}|[a-fA-F0-9]{6})$'],
                    ['type' => 'null'],
                ]],
                'default' => GeneralSettings::DEFAULT_PRIMARY_COLOR,
                'reset' => '',
                'validate' => static fn($value): bool => is_string($value) && GeneralSettings::isValidPrimaryColor($value),
                'configured' => static fn(GeneralSettings $settings): ?string => $settings->primaryColorOverride() ?: null,
                'effective' => static fn(GeneralSettings $settings): string => $settings->primaryColor(),
                'tokens' => static fn(GeneralSettings $settings): array => $settings->primaryColorTokens(),
            ],
        ];
    }

    /** @return array<mixed> */
    public static function inputSchema(): array
    {
        return ['type' => 'object', 'additionalProperties' => false, 'minProperties' => 1,
            'properties' => array_map(static fn(array $field): array => $field['schema'], self::registry())];
    }

    /** @return array<mixed> */
    public function read(): array
    {
        return $this->project($this->stored(new General()));
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function inspect(array $values, ?string $revision = null): array
    {
        $patch = $this->normalize($values);
        $option = new General();
        $raw = $this->stored($option);
        $before = $this->project($raw);
        if ($revision !== null && !hash_equals($before['revision'], $revision)) throw new ServiceError('stale_revision');
        $after = $this->project(array_replace($raw, $patch));
        $tokens = array_diff_assoc($after['tokens'], $before['tokens']);
        $effects = ['reload_required' => (bool) $tokens, 'frontend_styles' => 'inline_on_next_request',
            'asset_regeneration' => 'not_required', 'affected_tokens' => (object) $tokens];
        return compact('before', 'after', 'option', 'patch', 'effects') + ['revision' => $before['revision']];
    }

    /**
     * @param array<mixed> $values
     * @return array<mixed>
     */
    public function normalize(array $values): array
    {
        $fields = self::registry();
        Input::object($values, array_keys($fields), 'values');
        if (!$values) Input::invalid('values');

        foreach ($values as $key => $value)
        {
            $field = $fields[$key];
            if ($value === null) $values[$key] = $field['reset'];
            else if (!($field['validate'])($value)) Input::invalid("values.$key");
        }

        return $values;
    }

    /**
     * Shared by the settings screen and native owner transaction.
     * @param array<mixed> $plan
     * @return array<mixed>
     */
    public function write(array $plan): array
    {
        $option = $plan['option'];
        $raw = $this->stored($option);
        if (!hash_equals($this->revision($raw), $plan['revision'])) throw new ServiceError('stale_revision');
        $expected = array_replace($raw, $plan['patch']);
        if ($raw !== $expected) $option->merge($plan['patch']);
        $saved = $this->stored($option);
        if ($saved !== $expected || $this->project($saved) !== $plan['after'])
            throw new ServiceError('configuration_conflict');
        return $plan['after'] + ['effects' => $plan['effects']];
    }

    /** @return array<mixed> */
    private function stored(General $option): array
    {
        $raw = $option->get();
        if (!is_array($raw)) throw new ServiceError('invalid_state');
        return $raw;
    }

    /** @param array<mixed> $raw */
    private function revision(array $raw): string
    {
        return ConfigurationProjection::revision([Input::siteReference(0)['site_id'], array_intersect_key($raw, self::registry())]);
    }

    /**
     * @param array<mixed> $raw
     * @return array<mixed>
     */
    private function project(array $raw): array
    {
        $settings = new GeneralSettings($raw);
        $fields = [];
        $tokens = [];
        $warnings = [];
        foreach (self::registry() as $key => $field)
        {
            $derived = ($field['tokens'])($settings);
            $configured = ($field['configured'])($settings);
            if ($configured === null && isset($raw[$key]) && $raw[$key] !== $field['reset'])
                $warnings[] = 'invalid_saved_' . $key;
            $tokens += $derived;
            $fields[$key] = ['key' => $key, 'label' => $field['label'], 'schema' => $field['schema'],
                'configured' => $configured, 'effective' => ($field['effective'])($settings), 'default' => $field['default'],
                'resettable' => true, 'affected_tokens' => array_keys($derived)];
        }

        return compact('fields', 'tokens', 'warnings') + ['revision' => $this->revision($raw)];
    }
}
