<?php
namespace DayTidy\Forms\Clients;

use DayTidy\Interfaces\Form as FormInterface;
use DayTidy\Forms\Form;
use Webilia\WP\Interfaces\Entity;

class TaxonomyPool extends Form implements FormInterface
{
    protected string $TAX;

    protected string $key;

    /**
     * @param array<mixed> $values
     */
    public function save(Entity $entity, array $values = []): bool
    {
        if (!array_key_exists($this->TAX, $values)) return true;

        // Terms
        [$terms, $primary] = $this->terms($values);
        $existing = $entity->meta_get($this->key, []);
        foreach ($terms as $id => $term)
            if (is_array($existing[$id] ?? null)) $terms[$id] = array_replace($existing[$id], $term);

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
        $submitted = $values[$this->TAX] ?? [];
        $terms = [];
        $primary = 0;
        foreach (is_array($submitted) ? $submitted : [] as $value)
        {
            if (!is_array($value)) continue;
            $id = absint($value['id'] ?? 0);
            $term = $id ? get_term($id, $this->TAX) : null;
            if (!$term || is_wp_error($term)) continue;
            $value['id'] = $id;
            if (!$primary && !empty($value['primary'])) $primary = $id;
            $terms[$id] = $value;
        }

        if (!$primary && $terms) $primary = (int) array_key_first($terms);
        foreach ($terms as $id => &$value) $value['primary'] = (int) ($id === $primary);
        unset($value);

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
