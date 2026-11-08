<?php
namespace DayTidy\Modules\Offering\Currency;

use DayTidy\Kses;
use DayTidy\Modules\Base;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Modules\Offering\Currency\Handlers\Metabox;
use Webilia\WP\Helpers\Str;
use Webilia\WP\Interfaces\Entity\Post;

class Module extends Base implements ModuleInterface
{
    public string $parent = 'offering/core';
    public string $key = 'offering/currency';
    public bool $default = false;

    public function name(): string
    {
        return esc_html__('Currency per Offering', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Ability to change currency options per offering.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'offering',
            'name' => esc_html__('Offering', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Metabox Form
        add_action('DayTidy/A__views/metaboxes/offering/settings__default', [$this, 'metabox']);

        // Store Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 20, 2);

        // Enable Settings Tab
        add_filter('DayTidy/F__DayTidy/Modules/Offering/Core/Metaboxes/Settings__status/status', '__return_true');

        // Apply Offering Currency Options
        add_filter('DayTidy/F__DayTidy/Entities/Offering__get_currency/currency', [$this, 'currency'], 10, 2);
        add_filter('DayTidy/F__DayTidy/Entities/Offering__get_currency_position/currency_position', [$this, 'currencyPosition'], 10, 2);
    }

    /**
     * Display metabox
     *
     * @param mixed[] $data
     * @return void
     */
    public function metabox(array $data): void
    {
        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- DayTidy Kses sanitizes the generated metabox markup.
        echo Kses::form((new Metabox($data))->display());
    }

    /**
     * Save data
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        (new Metabox($data))->save($entity, $data);
    }

    /**
     * Apply Offering Currency
     *
     * @param string $currency
     * @param OfferingEntity $offering
     * @return string
     */
    public function currency(string $currency, OfferingEntity $offering): string
    {
        // Offering doesn't inherit global options
        if (!$offering->meta_get('daytidy_currency_inherit', 1))
        {
            // Offering Currency
            $offering_currency = $offering->meta_get('daytidy_currency', '');

            // Apply Offering Currency
            if (Str::trim($offering_currency)) $currency = $offering_currency;
        }

        return $currency;
    }

    /**
     * Apply Offering Currency Position
     *
     * @param string $currency_position
     * @param OfferingEntity $offering
     * @return string
     */
    public function currencyPosition(string $currency_position, OfferingEntity $offering): string
    {
        // Offering doesn't inherit global options
        if (!$offering->meta_get('daytidy_currency_inherit', 1))
        {
            // Offering Currency Position
            $offering_currency_position = $offering->meta_get('daytidy_currency_position', '');

            // Apply Offering Currency Position
            if (Str::trim($offering_currency_position)) $currency_position = $offering_currency_position;
        }

        return $currency_position;
    }
}
