<?php
namespace DayTidy\Modules\Booking\Offering;

use DayTidy\Config;
use DayTidy\Entities\Offering as OfferingEntity;
use DayTidy\Booking\Initializer;
use DayTidy\Interfaces\Module as ModuleInterface;
use DayTidy\Modules\Base;
use DayTidy\Modules\Booking\Offering\Handlers\OfferingOptions as OfferingOptionsHandler;
use DayTidy\Modules\Booking\Offering\Handlers\Options as OptionsHandler;
use DayTidy\Modules\Booking\Offering\Metaboxes\Details as DetailsMetabox;
use DayTidy\Posts\Offering;
use Webilia\WP\Interfaces\Entity\Post;
use Webilia\WP\Interfaces\PostType;

class Module extends Base implements ModuleInterface
{
    const DASHBOARD_SECTION_MAIN = 'main';

    public string $key = 'booking/offering';

    public function name(): string
    {
        return esc_html__('Offering Booking', 'daytidy');
    }

    public function description(): string
    {
        return esc_html__('Sell offering bookings and registrations.', 'daytidy');
    }

    public function category(): array
    {
        return [
            'category' => 'booking',
            'name' => esc_html__('Booking', 'daytidy'),
        ];
    }

    /**
     * Calls when the Module is Enabled (Turned On)
     *
     * @return void
     */
    public function on(): void
    {
        // Offering Post Type
        $post_type = new Offering();

        // Booking Metabox
        (new DetailsMetabox($post_type))->init();

        // Store Offering Data
        add_action('DayTidy/A__DayTidy/Posts/Offering__store/data', [$this, 'store'], 10, 2);

        // Dashboard Booking Data
        add_filter('DayTidy/F__DayTidy/Modules/Features/Dashboard/Parts/Offering/Editor__sections/sections', [$this, 'dashboardSections']);
        add_action('DayTidy/A__DayTidy/Modules/Features/Dashboard/Handlers/AjaxHandlerOfferingSave__perform/data', [$this, 'storeDashboard'], 10, 2);

        // Booking Form Builder
        (new FormBuilder())->init();

        // Booking Module Initializer
        (new Initializer())->init();
    }

    /**
     * Save offering data
     *
     * @param Post $entity
     * @param mixed[] $data
     * @return void
     */
    public function store(Post $entity, array $data): void
    {
        // Store Options
        (new OfferingOptionsHandler())->save($entity, $data);

        // Store Booking Options
        (new OptionsHandler())->save($entity, $data);
    }

    /**
     * @param mixed[] $sections
     * @return mixed[]
     */
    public function dashboardSections(array $sections): array
    {
        if (!isset($sections[self::DASHBOARD_SECTION_MAIN]) || !is_array($sections[self::DASHBOARD_SECTION_MAIN])) return $sections;

        $sections[self::DASHBOARD_SECTION_MAIN]['booking'] = [$this, 'dashboardBooking'];

        return $sections;
    }

    /**
     * @param mixed $post
     */
    public function dashboardBooking(PostType $PT, $post): string
    {
        return (new DetailsMetabox($PT))->stackedOutput((int) $post->ID);
    }

    /**
     * @param mixed[] $data
     */
    public function storeDashboard(int $offering_id, array $data): void
    {
        $this->store(new OfferingEntity($offering_id, Config::general()), $data);
    }
}
