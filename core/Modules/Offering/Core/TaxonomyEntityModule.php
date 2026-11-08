<?php
namespace DayTidy\Modules\Offering\Core;

use DayTidy\Entities\Offering;
use DayTidy\Entities\Term as TermEntity;

trait TaxonomyEntityModule
{
    /**
     * @param mixed[] $default
     * @return mixed[]
     */
    public function filterTaxonomyEntities(array $default, Offering $offering): array
    {
        $raw_entities = (array) $offering->meta_get($this->taxonomyEntityMetaKey(), $default);
        $entity_class = $this->taxonomyEntityClass();

        $entities = [];
        foreach ($raw_entities as $entity_id => $raw_entity)
        {
            $primary = is_array($raw_entity) && ! empty($raw_entity['primary']);
            $entities[] = new $entity_class((int) $entity_id, $primary);
        }

        return $entities;
    }

    abstract protected function taxonomyEntityMetaKey(): string;

    /**
     * @return class-string<TermEntity>
     */
    abstract protected function taxonomyEntityClass(): string;
}
