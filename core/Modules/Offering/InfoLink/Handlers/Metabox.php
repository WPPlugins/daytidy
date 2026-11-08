<?php
namespace DayTidy\Modules\Offering\InfoLink\Handlers;

use DayTidy\Forms\Fields\Dropdown;
use DayTidy\Forms\Fields\Heading;
use DayTidy\Forms\Fields\Text;
use DayTidy\Forms\Fields\Url;
use DayTidy\Forms\Form;
use DayTidy\Forms\Generators\Simple as FormGenerator;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class Metabox extends Form
{
    /**
     * @var mixed[]
     */
    protected array $data;

    /**
     * Constructor
     * @param mixed[] $data
     */
    public function __construct(array $data)
    {
        parent::__construct();

        // Form Data
        $this->data = $data;

        // Form Generator
        $this->generator = new FormGenerator();

        // Fields
        $this->fields($this->inputs());
    }

    /**
     * @return mixed[]
     */
    public function inputs(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/InfoLink/Handlers/Metabox__inputs/fields', [
            new Heading([
                'subject' => esc_html__('Information Link', 'daytidy'),
                'sub-heading' => esc_html__('An optional link or button to provide more information to visitors.', 'daytidy'),
            ]),
            new Url([
                'label' => esc_html__('Link', 'daytidy'),
                'placeholder' => esc_html__('An optional link for more information.', 'daytidy'),
                'name' => 'daytidy[info][link]',
                'id' => 'daytidy_info_link',
                'value' => Arr::isset($this->data, 'daytidy_info_link') ? $this->data['daytidy_info_link'] : null,
            ]),
            new Text([
                'label' => esc_html__('Button Title', 'daytidy'),
                'placeholder' => esc_html__('More Information', 'daytidy'),
                'name' => 'daytidy[info][title]',
                'id' => 'daytidy_info_title',
                'value' => Arr::isset($this->data, 'daytidy_info_title') ? $this->data['daytidy_info_title'] : null,
            ]),
            new Dropdown([
                'label' => esc_html__('Open in', 'daytidy'),
                'name' => 'daytidy[info][target]',
                'id' => 'daytidy_info_target',
                'options' => [
                    '_self' => esc_html__('Current Window', 'daytidy'),
                    '_blank' => esc_html__('New Window', 'daytidy'),
                ],
                'value' => Arr::isset($this->data, 'daytidy_info_target') ? $this->data['daytidy_info_target'] : '_self',
            ])
        ]);
    }

    /**
     * @param Entity $entity
     * @param mixed[] $values
     * @return bool
     */
    public function save(Entity $entity, array $values = []): bool
    {
        // Info Link Data
        $info = Arr::isset_and_array($values, 'info') ? $values['info'] : [];

        // Submitted Data
        $link = Arr::isset($info, 'link') ? esc_url($info['link']) : null;
        $title = Arr::isset($info, 'title') ? sanitize_text_field($info['title']) : null;
        $target = (
            Arr::isset($info, 'target') and in_array($info['target'], ['_self', '_blank'])
        ) ? sanitize_text_field($info['target']) : '_self';

        // Meta Handler
        $entity->meta_store([
            'daytidy_info_link' => $link,
            'daytidy_info_title' => $title,
            'daytidy_info_target' => $target,
        ]);

        return true;
    }
}
