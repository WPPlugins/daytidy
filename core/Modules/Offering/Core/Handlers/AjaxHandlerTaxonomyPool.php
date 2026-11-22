<?php
namespace DayTidy\Modules\Offering\Core\Handlers;

use DayTidy\AjaxHandler;
use DayTidy\AjaxResult;
use DayTidy\AjaxValidationResult;
use DayTidy\Capabilities;
use DayTidy\Forms\Fields\Taxonomy as TaxonomyField;
use DayTidy\Taxonomies\Offering\Host;
use DayTidy\Taxonomies\Offering\Location;
use DayTidy\Taxonomy;
use Webilia\WP\Helpers\Arr;
use DayTidy\Interfaces\AjaxHandler as AjaxHandlerInterface;

class AjaxHandlerTaxonomyPool extends AjaxHandler implements AjaxHandlerInterface
{
    /**
     * Constructor
     */
    public function __construct()
    {
        parent::__construct([
            'action' => 'daytidy-taxonomy-pool',
            'nonce_name' => '_daytidy_pool_nonce',
        ]);
    }

    /**
     * Perform the Ajax Handler
     * Security Checks are passed on this stage
     *
     * @see AjaxHandler::run()
     * @param mixed[] $data
     */
    public function perform(array $data): AjaxResult
    {
        // Taxonomy
        $taxonomy = Arr::ternary($data, 'daytidy_taxonomy', Host::TAX);

        // Get Taxonomy Object
        $tax = Taxonomy::instance($taxonomy);

        // Term Name
        $data['name'] = $data['daytidy_name'];

        // Create New Term
        $term_id = $tax->create($data);
        if (!$term_id) return AjaxResult::failure(esc_html__('Unable to create the term. Please try again.', 'daytidy'));

        // Message
        $singular_label = $tax->singular();
        $singular_label_lower = function_exists('mb_strtolower') ? mb_strtolower($singular_label, 'UTF-8') : strtolower($singular_label);
        // translators: %s is the lowercase singular taxonomy label, such as host or location.
        $message = sprintf(esc_html__('New %s created successfully.', 'daytidy'), $singular_label_lower);

        // Dropdown
        $dropdown = TaxonomyField::html([
            'for' => $tax->TAX.'-add-dropdown',
            'title' => $tax->plural(),
            'taxonomy' => $tax->TAX,
            'class' => 'wui-select daytidy-select',
            'value' => $term_id,
        ]);

        // Response
        $result = AjaxResult::success($message, ['dropdown' => $dropdown, 'term_id' => $term_id]);

        return AjaxResult::from(apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerTaxonomyPool__perform/results', $result, $data));
    }

    /**
     * @param mixed[] $data
     */
    public function validate(array $data): AjaxValidationResult
    {
        $status = true;
        $errors = [];

        if (!Capabilities::canCreateOffering())
        {
            $status = false;
            $errors[] = esc_html__("You're not authorized to create or edit offerings.", 'daytidy');
        }

        // Missed Data
        if (Arr::falsy($data, 'daytidy_name') or Arr::falsy($data, 'daytidy_taxonomy'))
        {
            $status = false;
            $errors[] = esc_html__('Some required data is missing.', 'daytidy');
        }

        // Not allowed taxonomy
        if (!in_array($data['daytidy_taxonomy'], $this->allowed()))
        {
            $status = false;
            $errors[] = esc_html__('Unsupported taxonomy.', 'daytidy');
        }

        // Invalid Email
        if (Arr::truthy($data, 'daytidy_email') and !is_email($data['daytidy_email']))
        {
            $status = false;
            $errors[] = esc_html__('Email address is not valid.', 'daytidy');
        }

        // Validation Results
        $results = AjaxValidationResult::fromState($status, $errors);

        // Validation By Modules and Third Parties
        return AjaxValidationResult::from(apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerTaxonomyPool__validate/results', $results->toArray(), $data));
    }

    /**
     * @return string[]
     */
    public function allowed(): array
    {
        return apply_filters('DayTidy/F__DayTidy/Modules/Offering/Core/Handlers/AjaxHandlerTaxonomyPool__allowed/taxonomies', [
            Host::TAX,
            Location::TAX,
        ]);
    }
}
