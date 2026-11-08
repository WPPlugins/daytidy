<?php
namespace DayTidy\Modules\Offering\Core\Handlers;

use DayTidy\Forms\Clients\TaxonomyPool as TaxonomyPoolForm;
use DayTidy\Interfaces\Form as FormInterface;

class TaxonomyPoolMetabox extends TaxonomyPoolForm implements FormInterface
{
    public function __construct(string $taxonomy, string $key)
    {
        parent::__construct();

        $this->TAX = $taxonomy;
        $this->key = $key;
    }
}
