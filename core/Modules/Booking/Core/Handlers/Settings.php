<?php
namespace DayTidy\Modules\Booking\Core\Handlers;

use DayTidy\Html;
use DayTidy\AjaxValidationResult;
use DayTidy\Calendar\AdminLinks as CalendarFeedLinks;
use DayTidy\Calendar\TokenService as CalendarTokenService;
use DayTidy\Capabilities;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\BookingProgressStyles;
use DayTidy\Forms\Fields\Dropdown;
use DayTidy\Forms\Fields\Number;
use DayTidy\Forms\Fields\Pages;
use DayTidy\Forms\Fields\Separator;
use DayTidy\Forms\Fields\Switcher;
use DayTidy\Forms\Fields\Wrapper;
use DayTidy\Forms\Form;
use DayTidy\Forms\Generators\Simple as FormGenerator;
use DayTidy\Modules\Booking\CustomerPortal\PageSetup as CustomerPortalPageSetup;
use DayTidy\Modules\Booking\CustomerPortal\PortalSettings;
use DayTidy\Modules\Booking\CustomerPortal\UrlService as CustomerPortalUrlService;
use DayTidy\Modules\Booking\Offering\FormBuilder;
use Webilia\WP\Helpers\Arr;

class Settings extends Form
{
    public const SCHEDULE_PICKER_UNAVAILABLE_DATES = 'schedule_picker_unavailable_dates';
    /**
     * @var mixed[]
     */
    protected array $data;

    /**
     * Constructor
     * @param mixed[] $config
     */
    public function __construct(array $config)
    {
        parent::__construct();

        // Form Data
        $this->data = $config;

        // Form Generator
        $this->generator = new FormGenerator();
    }

    /**
     * Returns the form inputs
     *
     * @return mixed[]
     */
    public function inputs(): array
    {
        $registration = Arr::isset($this->data, 'registration') ? (int) $this->data['registration'] : 1;
        $methods = BookingMethods::get();
        $portal_page_id = absint($this->data[PortalSettings::PAGE_ID] ?? 0);
        $cancellation_enabled = (int) ($this->data[PortalSettings::CANCELLATION_ENABLED] ?? 0);
        $cancellation_cutoff = absint($this->data[PortalSettings::CANCELLATION_CUTOFF_HOURS] ?? PortalSettings::DEFAULT_CUTOFF_HOURS);
        $unavailable_dates = (string) ($this->data[self::SCHEDULE_PICKER_UNAVAILABLE_DATES] ?? 'disabled');

        return apply_filters('DayTidy/F__DayTidy/Modules/Booking/Core/Handlers/Settings__inputs/fields', [
            new Dropdown([
                'label' => esc_html__('Method', 'daytidy'),
                'description' => esc_html__('This is the general method for making bookings. However, it can be customized for individual offerings if necessary.', 'daytidy'),
                'options' => $methods,
                'id' => 'daytidy_booking_method',
                'name' => 'daytidy[modules][booking][method]',
                'value' => Arr::isset($this->data, 'method') ? $this->data['method'] : '',
            ]),
            new Dropdown([
                'label' => esc_html__('Progress Style', 'daytidy'),
                'description' => esc_html__('Choose the default layout for booking progress. Individual offerings and booking shortcodes can override this setting.', 'daytidy'),
                'options' => BookingProgressStyles::get(),
                'id' => 'daytidy_booking_progress_style',
                'name' => 'daytidy[modules][booking][progress_style]',
                'value' => BookingProgressStyles::normalize($this->data['progress_style'] ?? null) ?? BookingProgressStyles::HORIZONTAL_1,
            ]),
            new Dropdown([
                'label' => esc_html__('Auto Confirm Booking', 'daytidy'),
                'description' => esc_html__('This global setting defines whether bookings are automatically confirmed. You can override it for specific gateways or offerings if needed.', 'daytidy'),
                'options' => [
                    'off' => esc_html__('Disabled', 'daytidy'),
                    'paid' => esc_html__('Paid Bookings Only', 'daytidy'),
                    'free' => esc_html__('Free Bookings Only', 'daytidy'),
                    'all' => esc_html__('All Bookings', 'daytidy'),
                ],
                'id' => 'daytidy_booking_auto_confirm',
                'name' => 'daytidy[modules][booking][auto_confirm]',
                'value' => Arr::isset($this->data, 'auto_confirm') ? $this->data['auto_confirm'] : 'off',
            ]),
            new Separator([
                'html' => '<h3 class="daytidy-my-0 ' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">' . esc_html__('Schedule Picker', 'daytidy') . '</h3>',
            ]),
            new Dropdown([
                'label' => esc_html__('Unavailable Dates', 'daytidy'),
                'description' => esc_html__('Choose whether dates with no bookable sessions remain visible in the schedule picker.', 'daytidy'),
                'options' => [
                    'disabled' => esc_html__('Visibly Disabled Dates', 'daytidy'),
                    'hidden' => esc_html__('Hidden Dates', 'daytidy'),
                ],
                'id' => 'daytidy_schedule_picker_unavailable_dates',
                'name' => 'daytidy[modules][booking][' . self::SCHEDULE_PICKER_UNAVAILABLE_DATES . ']',
                'value' => in_array($unavailable_dates, ['disabled', 'hidden'], true) ? $unavailable_dates : 'disabled',
            ]),
            new Separator([
                'html' => $this->calendarFeed(),
                'field_col' => 6,
            ]),
            new Separator([
                'html' => '<h3 class="daytidy-my-0 ' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">'.esc_attr__('User Registration', 'daytidy').'</h3>',
            ]),
            new Switcher([
                'label' => esc_html__('Registration', 'daytidy'),
                'description' => esc_html__("Enabling this option will allow DayTidy to create a WordPress user account for the main participant. We recommend keeping this option enabled.", 'daytidy'),
                'id' => 'daytidy_booking_registration',
                'name' => 'daytidy[modules][booking][registration]',
                'value' => $registration,
                'toggle' => '#daytidy_booking_registration_wrapper',
            ]),
            new Wrapper([
                'id' => 'daytidy_booking_registration_wrapper',
                'class' => $registration ? '' : 'daytidy-is-hidden',
                'generator' => $this->generator,
                'fields' => [
                    new Dropdown([
                        'label' => esc_html__('Username & Password', 'daytidy'),
                        'description' => esc_html__('If set to the manual option, users will be prompted to create a username and password during booking. Otherwise, DayTidy will automatically register them using their email and an auto-generated password.', 'daytidy'),
                        'options' => [
                            'auto' => esc_html__('Auto', 'daytidy'),
                            'manual' => esc_html__('Manual', 'daytidy'),
                        ],
                        'id' => 'daytidy_booking_userpass',
                        'name' => 'daytidy[modules][booking][userpass]',
                        'value' => Arr::isset($this->data, 'userpass') ? $this->data['userpass'] : 'auto',
                    ])
                ],
            ]),
            new Separator([
                'html' => '<h3 class="daytidy-my-0 ' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">'.esc_html__('Customer Portal', 'daytidy').'</h3>',
            ]),
            new Pages([
                'label' => esc_html__('Customer Portal Page', 'daytidy'),
                'description' => esc_html__('Select the page that contains the Customer Portal block or the [daytidy-customer-portal] shortcode.', 'daytidy'),
                'id' => 'daytidy_customer_portal_page_id',
                'name' => 'daytidy[modules][booking][' . PortalSettings::PAGE_ID . ']',
                'value' => $portal_page_id,
            ]),
            new Separator([
                'html' => $this->portalPageAction($portal_page_id),
                'field_col' => 6,
            ]),
            new Switcher([
                'label' => esc_html__('Customer Cancellation', 'daytidy'),
                'description' => esc_html__('Allow verified customers to cancel eligible bookings from the customer portal.', 'daytidy'),
                'id' => 'daytidy_customer_portal_cancellation_enabled',
                'name' => 'daytidy[modules][booking][' . PortalSettings::CANCELLATION_ENABLED . ']',
                'value' => $cancellation_enabled,
                'toggle' => '#daytidy_customer_portal_cancellation_wrapper',
            ]),
            new Wrapper([
                'id' => 'daytidy_customer_portal_cancellation_wrapper',
                'class' => $cancellation_enabled ? '' : 'daytidy-is-hidden',
                'generator' => $this->generator,
                'fields' => [
                    new Number([
                        'label' => esc_html__('Cancellation Cutoff Hours', 'daytidy'),
                        'description' => esc_html__('Customers cannot cancel online when the first session starts within this many hours.', 'daytidy'),
                        'id' => 'daytidy_customer_portal_cancellation_cutoff_hours',
                        'name' => 'daytidy[modules][booking][' . PortalSettings::CANCELLATION_CUTOFF_HOURS . ']',
                        'value' => $cancellation_cutoff,
                        'min' => 1,
                    ]),
                ],
            ]),
        ]);
    }

    private function calendarFeed(): string
    {
        if (!current_user_can(Capabilities::MANAGE_BOOKINGS)) return '';

        $return_to = admin_url('admin.php?page=daytidy-settings&tab=' . FormBuilder::TAB);

        return '<h3 class="daytidy-my-0 ' . Html::get_daytidy_class('title--md', 'admin') . ' daytidy-leading-normal">' . esc_html__('Calendar Feeds', 'daytidy') . '</h3>'
            . (new CalendarFeedLinks())->control(
                CalendarTokenService::SCOPE_ALL,
                0,
                esc_html__('Subscribe to all DayTidy bookings from an external calendar app.', 'daytidy'),
                $return_to
            );
    }

    /**
     * Validate the request
     */
    public function validate(AjaxValidationResult $results): AjaxValidationResult
    {
        // Module Options
        $options = isset($this->data['modules'], $this->data['modules']['booking']) ? $this->data['modules']['booking'] : [];

        // Config
        $method = Arr::ternary($options, 'method', '');

        // Invalid Booking Method
        if (!in_array($method, array_keys(BookingMethods::get())))
        {
            $results->addError(esc_html__('Booking method is not valid.', 'daytidy'));
        }

        if (BookingProgressStyles::normalize($options['progress_style'] ?? BookingProgressStyles::HORIZONTAL_1) === null)
        {
            $results->addError(esc_html__('Booking progress style is not valid.', 'daytidy'));
        }

        $page_id = absint($options[PortalSettings::PAGE_ID] ?? 0);
        if ($page_id && !$this->isValidPortalPage($page_id))
        {
            $results->addError(esc_html__('Customer portal page should be a published WordPress page containing the Customer Portal block or the [daytidy-customer-portal] shortcode.', 'daytidy'));
        }

        $cutoff = absint($options[PortalSettings::CANCELLATION_CUTOFF_HOURS] ?? PortalSettings::DEFAULT_CUTOFF_HOURS);
        if ($cutoff < 1)
        {
            $results->addError(esc_html__('Cancellation cutoff should be at least 1 hour.', 'daytidy'));
        }

        $unavailable_dates = (string) ($options[self::SCHEDULE_PICKER_UNAVAILABLE_DATES] ?? 'disabled');
        if (!in_array($unavailable_dates, ['disabled', 'hidden'], true))
        {
            $results->addError(esc_html__('Unavailable dates setting is not valid.', 'daytidy'));
        }

        return $results;
    }

    private function isValidPortalPage(int $page_id): bool
    {
        return CustomerPortalPageSetup::isUsablePortalPage($page_id);
    }

    private function portalPageAction(int $page_id): string
    {
        $permalink = $page_id ? (string) get_permalink($page_id) : '';
        $fallback = (new CustomerPortalUrlService())->sampleFallbackTokenUrl($page_id);
        $fallback_class = $fallback === '' ? ' daytidy-is-hidden' : '';

        return sprintf(
            '<div class="daytidy-stack daytidy-stack-sm" data-daytidy-customer-portal-page-setup data-daytidy-customer-portal-page-select="#daytidy_customer_portal_page_id" data-daytidy-customer-portal-request-failed="%1$s"><div class="daytidy-cluster"><button type="button" class="wui-button daytidy-button wui-button--secondary daytidy-button--secondary" data-daytidy-customer-portal-create-page data-nonce="%2$s">%3$s</button><a class="wui-button daytidy-button wui-button--ghost daytidy-button--ghost%4$s" href="%5$s" target="_blank" rel="noopener noreferrer" data-daytidy-customer-portal-view-page>%6$s</a></div><div data-daytidy-customer-portal-page-message aria-live="polite"></div><p class="description">%7$s</p><p class="description%8$s" data-daytidy-customer-portal-fallback-row><code data-daytidy-customer-portal-fallback-url>%9$s</code></p></div>',
            esc_attr__('Request failed.', 'daytidy'),
            esc_attr(wp_create_nonce(CustomerPortalPageSetup::ACTION)),
            esc_html__('Create portal page', 'daytidy'),
            $permalink ? '' : ' daytidy-is-hidden',
            esc_url($permalink ?: '#'),
            esc_html__('View portal page', 'daytidy'),
            esc_html__('Pretty portal links use the selected page URL. If pretty permalinks are not available, DayTidy falls back to a token query parameter.', 'daytidy'),
            esc_attr($fallback_class),
            esc_html($fallback)
        );
    }
}
