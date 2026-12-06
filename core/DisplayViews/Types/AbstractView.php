<?php
namespace DayTidy\DisplayViews\Types;

use DayTidy\Assets;

use DayTidy\Config as DayTidyConfig;
use DayTidy\DateRange;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Sessions\Session;
use DayTidy\Forms\CustomFields;
use DayTidy\Forms\Fields\Agreement;
use DayTidy\Forms\Fields\Checkboxes;
use DayTidy\Forms\Fields\Radio;
use DayTidy\Forms\Fields\Select;
use DayTidy\Modules;
use DayTidy\Plugin\Profile;
use DayTidy\Posts\Offering;
use DayTidy\DisplayViews\Config;
use DayTidy\DisplayViews\CardCtaLabel;
use DayTidy\DisplayViews\Query\OfferingSessionQuery;
use DayTidy\SingleOffering\Config as SingleOfferingConfig;
use DayTidy\SingleOffering\PageResolver;
use DateTime;
use DateTimeZone;
use Exception;
use Webilia\WP\View as ViewAdapter;

abstract class AbstractView
{
    protected int $view_id;
    protected bool $public_only = false;
    /**
     * @var mixed[]
     */
    protected array $config;

    /**
     * @param mixed[] $config
     */
    public function __construct(int $view_id, array $config)
    {
        $this->view_id = $view_id;
        $this->config = Config::normalize($config);
        Assets::enqueueFrontend([$this->config['type'] === 'full_calendar' ? 'calendar' : 'views']);
    }

    abstract public function render(): string;

    public function requirePublicOfferings(): void
    {
        $this->public_only = true;
    }

    /** @return array{action: string, nonce: string} */
    protected function requestArgs(string $action): array
    {
        return [
            'action' => $action . ($this->public_only ? '-public' : ''),
            'nonce' => wp_create_nonce($this->public_only ? 'daytidy-view-public' : 'daytidy-view'),
        ];
    }

    /**
     * @return mixed[]
     */
    public function page(string $cursor = ''): array
    {
        return (new OfferingSessionQuery($this->config, $this->public_only))->page($cursor);
    }

    /**
     * @param mixed[] $records
     * @return mixed[]
     */
    public function items(array $records): array
    {
        $items = [];

        foreach ($records as $record)
        {
            $item = $this->item($record);
            if ($item) $items[] = $item;
        }

        return $items;
    }

    /**
     * @param mixed[] $items
     */
    public function itemsHtml(array $items): string
    {
        return self::renderView('views.partials.items', [
            'items' => $items,
            'config' => $this->config,
        ]);
    }

    /**
     * @param mixed $record
     * @return mixed[]|null
     */
    public function item($record): ?array
    {
        $offering_id = (int) ($record->offering_id ?? 0);
        if ($offering_id <= 0 || get_post_type($offering_id) !== Offering::PT) return null;

        try
        {
            $offering = new OfferingEntity($offering_id, DayTidyConfig::general());
            $start = $this->recordDateTime($record, 'start', $offering->getTimeZone());
            $end = $this->recordDateTime($record, 'end', $offering->getTimeZone());
            $session = (new Session(clone $start, $offering))->setEnd(clone $end);
        }
        catch (Exception $e)
        {
            return null;
        }

        $settings = Config::dateSettings($this->config, DayTidyConfig::general());
        $range = new DateRange($settings);
        $target = ($this->config['link']['target'] ?? 'same') === 'new' ? '_blank' : '_self';
        $url = $this->itemUrl($offering_id, $session);

        return [
            'id' => (int) $record->id,
            'offering_id' => $offering_id,
            'title' => get_the_title($offering_id),
            'type_label' => $offering->getTypeLabel('main'),
            'url' => $url,
            'target' => $target,
            'datetime' => $range->generate(clone $start, clone $end),
            'start' => $start,
            'end' => $end,
            'image' => get_the_post_thumbnail_url($offering_id, 'medium_large'),
            'excerpt' => $this->excerpt($offering_id, (string) ($record->post_content ?? ''), (string) ($record->post_excerpt ?? '')),
            'taxonomies' => $this->taxonomies($offering_id),
            'offering_data' => $this->offeringData($offering_id),
            'action_label' => CardCtaLabel::forOffering($offering_id),
        ];
    }

    /**
     * @param mixed[] $args
     */
    protected static function renderView(string $view, array $args = []): string
    {
        return (new ViewAdapter(Profile::getInstance()))->render($view, $args);
    }

    private function itemUrl(int $offering_id, Session $session): string
    {
        if (!Modules::enabled(SingleOfferingConfig::MODULE)) return $session->url();

        return (new PageResolver())->viewUrl($offering_id, $session);
    }

    /**
     * @param mixed[] $page
     * @return mixed[]
     */
    protected function pageArgs(array $page): array
    {
        return [
            'view_id' => $this->view_id,
            'config' => $this->config,
            'items' => $this->items($page['items']),
            'next_cursor' => $page['next_cursor'],
            'has_more' => $page['has_more'],
        ] + $this->requestArgs('daytidy-view-items');
    }

    private function excerpt(int $offering_id, string $content, string $excerpt): string
    {
        $type = (string) ($this->config['type'] ?? 'list');
        $length = (int) ($this->config['display'][$type]['excerpt_length'] ?? 24);
        if ($length <= 0) return '';

        $text = $excerpt ?: wp_strip_all_tags(strip_shortcodes($content));

        return wp_trim_words($text, $length);
    }

    /**
     * @return mixed[]
     */
    private function taxonomies(int $offering_id): array
    {
        $items = [];

        foreach (\DayTidy\Data\Entity::taxonomies() as $taxonomy)
        {
            if (strpos($taxonomy, 'daytidy-offering-') !== 0) continue;

            $terms = get_the_terms($offering_id, $taxonomy);
            if (!is_array($terms) || !count($terms)) continue;

            $items[$taxonomy] = array_map(function ($term)
            {
                return $term->name;
            }, $terms);
        }

        return $items;
    }

    /**
     * @return mixed[]
     */
    private function offeringData(int $offering_id): array
    {
        $config = DayTidyConfig::module('offering/core');
        $fields = isset($config['fields']) && is_array($config['fields']) ? CustomFields::normalize($config['fields']) : [];
        $values = get_post_meta($offering_id, \DayTidy\Modules\Offering\Core\Module::OFFERING_FIELDS_META, true);
        if (!is_array($values)) $values = [];

        $items = [];
        foreach ($fields as $field_id => $field)
        {
            if (!array_key_exists($field_id, $values)) continue;

            $value = $values[$field_id];
            if (CustomFields::isEmpty($value, (string) ($field['type'] ?? ''))) continue;

            $items[] = [
                'label' => (string) ($field['label'] ?? $field_id),
                'value' => $this->offeringDataValue($field, $value),
            ];
        }

        return $items;
    }

    /**
     * @param mixed $record
     */
    private function recordDateTime($record, string $side, DateTimeZone $timezone): DateTime
    {
        $utc_field = $side === 'start' ? 'starts_at_utc' : 'ends_at_utc';
        $local_field = $side === 'start' ? 'starts_at' : 'ends_at';

        if (!empty($record->{$utc_field}))
        {
            $date = new DateTime((string) $record->{$utc_field}, new DateTimeZone('UTC'));
            $date->setTimezone($timezone);

            return $date;
        }

        return new DateTime((string) $record->{$local_field}, $timezone);
    }

    /**
     * @param mixed[] $field
     * @param mixed $value
     */
    private function offeringDataValue(array $field, $value): string
    {
        $type = (string) ($field['type'] ?? '');

        if ($type === Agreement::TYPE)
        {
            return $value ? esc_html__('Yes', 'daytidy') : esc_html__('No', 'daytidy');
        }

        if (in_array($type, [Checkboxes::TYPE, Radio::TYPE, Select::TYPE], true))
        {
            return $this->optionLabels($field, $value);
        }

        if (is_array($value))
        {
            return implode(', ', array_map('sanitize_text_field', $value));
        }

        return sanitize_text_field((string) $value);
    }

    /**
     * @param mixed[] $field
     * @param mixed $value
     */
    private function optionLabels(array $field, $value): string
    {
        $options = isset($field['options']) && is_array($field['options']) ? $field['options'] : [];
        $values = is_array($value) ? $value : [$value];
        $labels = [];

        foreach ($values as $item)
        {
            $key = (string) $item;

            if (array_key_exists($key, $options))
            {
                $labels[] = sanitize_text_field((string) $options[$key]);
                continue;
            }

            $labels[] = sanitize_text_field($key);
        }

        return implode(', ', array_filter($labels, static function (string $label): bool
        {
            return $label !== '';
        }));
    }
}
