<?php
namespace DayTidy\Modules\Offering\Core\Metaboxes;

use DayTidy\Metabox as BaseMetabox;
use DayTidy\Posts\Offering;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Metabox as MetaboxInterface;
use Webilia\WP\Interfaces\PostType;
use Webilia\WP\Metadata\Post as PostMeta;

abstract class TaxonomyPool extends BaseMetabox implements MetaboxInterface
{
    private string $title;

    private string $view;

    private string $metaKey;

    private string $valueKey;

    /**
     * @param array{id: string, title: string, view: string, meta_key: string, value_key: string} $args
     */
    public function __construct(PostType $post_type, array $args)
    {
        parent::__construct([
            'id' => $args['id'],
            'PT' => Offering::PT,
            'post_type' => $post_type,
        ]);

        $this->title = $args['title'];
        $this->view = $args['view'];
        $this->metaKey = $args['meta_key'];
        $this->valueKey = $args['value_key'];
    }

    public function title(): string
    {
        return $this->title;
    }

    public function output(int $post_id): string
    {
        $metabox = $this;
        $data = (new PostMeta($post_id))->all();
        $values = $this->values($data);

        return $this->render($this->view, [
            'post_id' => $post_id,
            'metabox' => $metabox,
            $this->valueKey => $values,
            'data' => $data,
        ]);
    }

    /**
     * @param mixed[] $data
     * @return mixed[]
     */
    protected function values(array $data): array
    {
        return Arr::ternary($data, $this->metaKey, []);
    }
}
