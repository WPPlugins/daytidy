<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use DayTidy\Config;
use DayTidy\Forms\CustomFields;
use DayTidy\Metabox as BaseMetabox;
use DayTidy\Modules\Offering\Core\Module as OfferingModule;
use DayTidy\Posts\Offering;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;

class OfferingData extends BaseMetabox implements MetaboxInterface
{
    /**
     * Constructor
     * @param PostType $post_type
     */
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_data',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Offering Data', 'daytidy');
    }

    public function output(int $post_id): string
    {
        $fields = $this->fields();
        if (!count($fields)) return '';

        $values = get_post_meta($post_id, OfferingModule::OFFERING_FIELDS_META, true);
        if (!is_array($values)) $values = [];

        $id = 'daytidy-offering-data-' . $post_id;
        $name = 'daytidy[offering_fields]';
        $errors = [];

        return self::render('metaboxes.offering.offering-data', compact('post_id', 'fields', 'values', 'id', 'name', 'errors'));
    }

    /**
     * @return mixed[]
     */
    private function fields(): array
    {
        $config = Config::module('offering/core');
        $fields = isset($config['fields']) && is_array($config['fields']) ? $config['fields'] : [];

        return CustomFields::normalize($fields);
    }
}
