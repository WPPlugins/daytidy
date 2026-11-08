<?php
namespace DayTidy\Modules\Booking\Offering\Metaboxes;

use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\PostType;
use DayTidy\Data\OptionCapacityBehaviors;
use DayTidy\Data\OfferingTypes;
use DayTidy\Data\ResourceScopes;
use DayTidy\Data\ResourceSelectionModes;
use DayTidy\Metabox as BaseMetabox;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use DayTidy\Posts\Offering;
use DayTidy\Resources\Repository as ResourcesRepository;
use DayTidy\Resources\Resource;
use Webilia\WP\Metadata\Post as PostMeta;

class OfferingOptions extends BaseMetabox implements MetaboxInterface
{
    public function __construct(PostType $post_type)
    {
        parent::__construct([
            'id' => 'daytidy_metabox_offering_options_builder',
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);
    }

    public function title(): string
    {
        return esc_html__('Options', 'daytidy');
    }

    public function output(int $post_id): string
    {
        // Metabox
        $metabox = $this;

        // Meta Data
        $data = (new PostMeta($post_id))->all();

        // Options
        [$options, $new_option_id] = $this->getOptions($data);

        // Labels
        $labels = OfferingTypes::labels((string) Arr::ternary($data, 'daytidy_offering_type', OfferingTypes::DEFAULT));

        // Resources
        $resource_options = $this->resourceOptions($post_id);
        $resource_selection_modes = ResourceSelectionModes::get();
        $option_capacity_behaviors = OptionCapacityBehaviors::get();

        return $this->render('metaboxes.offering.offering-options', compact(
            'post_id',
            'metabox',
            'data',
            'options',
            'new_option_id',
            'labels',
            'resource_options',
            'resource_selection_modes',
            'option_capacity_behaviors'
        ));
    }

    /**
     * Get Options & New Option ID
     *
     * @param mixed[] $data
     * @return mixed[]
     */
    private function getOptions(array $data): array
    {
        // Options
        $options = Arr::ternary($data, 'daytidy_offering_options', []);

        // New Option ID
        $new_option_id = count($options) ? max(array_keys($options)) + 1 : 1;

        // Return Data
        return [$options, $new_option_id];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function resourceOptions(int $post_id): array
    {
        $repository = new ResourcesRepository();
        $resources = $repository->resources([
            'scope' => ResourceScopes::GLOBAL,
            'limit' => 0,
        ]);

        if (ResourceScopes::enabled(ResourceScopes::OFFERING))
        {
            $resources = array_merge($resources, $repository->resources([
                'scope' => ResourceScopes::OFFERING,
                'offering_id' => $post_id,
                'limit' => 0,
            ]));
        }

        return array_map(function(Resource $resource): array
        {
            $label = sprintf(
                '%s: %s',
                ResourceScopes::label($resource->scope()),
                $resource->name()
            );

            if (!$resource->active()) $label .= ' - ' . esc_html__('Inactive', 'daytidy');

            return [
                'id' => $resource->id(),
                'label' => $label,
                'scope' => $resource->scope(),
                'active' => $resource->active(),
            ];
        }, $resources);
    }
}
