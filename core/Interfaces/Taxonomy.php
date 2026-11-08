<?php
namespace DayTidy\Interfaces;

use Webilia\WP\Interfaces\Initiable;

interface Taxonomy extends Initiable
{
    /**
     * Taxonomy Definition
     *
     * @return mixed[]
     */
    public function args(): array;

    /**
     * Taxonomy Fields
     *
     * @return mixed[]
     */
    public function fields(): array;

    /**
     * Taxonomy Columns
     *
     * @return mixed[]
     */
    public function cols(): array;

    /**
     * Create a term and return its id
     *
     * @param mixed[] $data
     * @return int
     */
    public function create(array $data): int;

    /**
     * Plural Name of Taxonomy
     *
     * @return string
     */
    public function plural(): string;

    /**
     * Singular Name of Taxonomy
     *
     * @return string
     */
    public function singular(): string;
}
