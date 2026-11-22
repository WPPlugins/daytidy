<?php
namespace DayTidy\Modules\DisplayViews\Metaboxes;

use DayTidy\Config as DayTidyConfig;
use DayTidy\Data\Entity;
use DayTidy\Forms\CustomFields;
use DayTidy\Metabox;
use DayTidy\Posts\Offering;
use DayTidy\Posts\View;
use DayTidy\DisplayViews\Config;
use DayTidy\DisplayViews\Registry;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;

class Builder extends Metabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_view_builder',
            'PT' => View::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('View Builder', 'daytidy');
    }

    public function output(int $post_id): string
    {
        $config = Config::get($post_id);
        $types = Registry::types();
        $styles = [];
        foreach (array_keys($types) as $type)
        {
            $styles[$type] = Registry::styles($type);
        }

        $editor_sections = Registry::editorSections($types);
        $statuses = Registry::statuses();
        $session_modes = Registry::sessionModes();
        $date_range_modes = Registry::dateRangeModes();
        $date_range_directions = Registry::dateRangeDirections();
        $date_range_units = Registry::dateRangeUnits();
        $pagination_methods = Registry::paginationMethods();
        $link_methods = Registry::linkMethods();
        $repeat_types = Registry::repeatTypes();
        $calendar_views = Registry::calendarViews();
        $taxonomies = $this->taxonomies();
        $custom_fields = $this->customFields();

        return self::render('metaboxes.view.builder', compact(
            'post_id',
            'config',
            'types',
            'styles',
            'editor_sections',
            'statuses',
            'session_modes',
            'date_range_modes',
            'date_range_directions',
            'date_range_units',
            'pagination_methods',
            'link_methods',
            'repeat_types',
            'calendar_views',
            'taxonomies',
            'custom_fields'
        ));
    }

    /**
     * @return array<string, string>
     */
    private function taxonomies(): array
    {
        $taxonomies = [];

        foreach (Entity::taxonomies() as $taxonomy)
        {
            $object = get_taxonomy($taxonomy);
            if (!$object) continue;
            if (!in_array(Offering::PT, (array) $object->object_type, true) && strpos($taxonomy, 'daytidy-offering-') !== 0) continue;

            $taxonomies[$taxonomy] = $object->labels->name ?? $taxonomy;
        }

        return $taxonomies;
    }

    /**
     * @return mixed[]
     */
    private function customFields(): array
    {
        $config = DayTidyConfig::module('offering/core');
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : [];
        $fields = CustomFields::normalize($fields);
        $supported = [];

        foreach ($fields as $field_id => $field)
        {
            $type = (string) ($field['type'] ?? '');
            if (in_array($type, ['separator', 'file'], true)) continue;

            $supported[$field_id] = $field;
        }

        return $supported;
    }
}
