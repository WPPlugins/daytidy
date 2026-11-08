<?php
namespace DayTidy\Forms\Clients;

use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Forms\Form;
use Webilia\WP\Helpers\Arr;
use Webilia\WP\Interfaces\Entity;

class TaxonomyPool extends Form implements FormInterface
{
    protected string $TAX;

    protected string $key;

    public function save(Entity $entity, array $values = []): bool
    {
        // Terms
        [$terms, $primary] = $this->terms($values);

        // Meta Handler
        $entity->meta_store([
            $this->key => $terms,
            'daytidy_'.$this->TAX => $primary
        ]);

        // Post Terms
        $this->attach($entity, $terms);

        return true;
    }

    /**
     * Normalize and return the terms
     *
     * @param mixed[] $values
     * @return mixed[]
     */
    public function terms(array $values): array
    {
        $terms = Arr::ternary($values, $this->TAX, []);

        $primary = 0;
        foreach ($terms as $term)
        {
            if (Arr::truthy($term, 'primary'))
            {
                $primary = $term['id'];
                break;
            }
        }

        // Set first term as primary
        if (!$primary and count($terms))
        {
            $first = array_key_first($terms);
            $terms[$first]['primary'] = 1;

            $primary = $terms[$first]['id'];
        }

        return [$terms, $primary];
    }

    /**
     * @param Entity $entity
     * @param mixed[] $terms
     * @return void
     */
    public function attach(Entity $entity, array $terms): void
    {
        // Location IDs
        $ids = array_keys($terms);

        // Replace Post Terms
        wp_set_post_terms($entity->id(), $ids, $this->TAX, false);
    }
}
