<?php
namespace DayTidy\Booking\Form;

use DayTidy\Assets;

use DayTidy\Booking\Draft as DraftBooking;
use DayTidy\Config;
use DayTidy\Data\BookingMethods;
use DayTidy\Data\BookingProgressStyles;
use DayTidy\Data\GeneralSettings;
use DayTidy\EmptyState;
use DayTidy\Entities\Offering;
use DayTidy\Plugin\Profile;
use DayTidy\SingleOffering\Context as SingleOfferingContext;
use DayTidy\SingleOffering\Config as SingleOfferingConfig;
use DayTidy\SingleOffering\Registry as SingleOfferingRegistry;
use Webilia\WP\Traits\View;

/**
 * Booking Module Generator
 */
class Generator
{
    use View;

    public Offering $offering;

    public DraftBooking $booking;

    /**
     * @var mixed[]
     */
    public array $args;

    public GeneralSettings $settings;

    /**
     * @param DraftBooking $booking
     * @param mixed[] $args
     */
    public function __construct(DraftBooking $booking, array $args = [])
    {
        $this->booking = $booking;
        $this->args = $args;
        $this->offering = $this->booking->getOffering();

        // Settings
        $this->settings = Config::general();

        // Plugin Profile
        self::$profile = Profile::getInstance();
    }

    /**
     * Display the Booking Module
     *
     * @return string
     */
    public function display(): string
    {
        Assets::enqueueFrontend(['booking']);
        $form_only = ($this->args['layout'] ?? 'default') === 'form';
        ['available' => $bookable, 'reason' => $reason] = $this->offering->isBookable();

        // Is not Bookable
        if (!$bookable)
        {
            $output = '<div class="wui daytidy-ui daytidy-booking-module wui-stack ' . ($form_only ? 'daytidy-booking-module--form' : 'wui-card') . '">'
                . EmptyState::info(esc_html__('Booking is currently unavailable for this offering.', 'daytidy'))
                . '</div>';

            return (string) apply_filters('DayTidy/F__DayTidy/Booking/Generator__display/not_bookable', $output, $reason);
        }

        // Steps Handler
        $steps = $this->getSteps();

        $progress = $this->args['progress'] ?? '';
        if ($progress === 'horizontal') $progress = BookingProgressStyles::HORIZONTAL_1;
        else if ($progress === 'vertical') $progress = BookingProgressStyles::VERTICAL_1;

        $progress = BookingProgressStyles::normalize($progress) ?? $this->offering->getBookingProgressStyle();
        $progress_class = '';
        if ($progress === BookingProgressStyles::HORIZONTAL_2) $progress_class = 'daytidy-booking-module--progress-horizontal-2';
        else if ($progress === BookingProgressStyles::VERTICAL_1) $progress_class = 'daytidy-booking-module--progress-vertical';

        $output = self::view()->render($this->getPath(), [
            'booking' => $this->booking,
            'offering' => $this->offering,
            'steps' => $steps,
            'args' => $this->args,
            'form_only' => $form_only,
            'show_intro' => (string) ($this->args['intro'] ?? '1') !== '0',
            'progress_class' => $progress_class,
        ]);

        if (!$form_only && !SingleOfferingContext::current())
        {
            Assets::enqueueFrontend(['single-offering']);
            $offering_id = $this->offering->id();
            $config = SingleOfferingConfig::forOffering($offering_id);
            $context = new SingleOfferingContext($offering_id, $config + ['standalone' => true], '');
            $available_elements = SingleOfferingRegistry::elements();
            $elements = [];

            foreach (['title', 'featured_image'] as $key)
            {
                $element = $available_elements[$key] ?? null;
                if ($element)
                {
                    $settings = $key === 'title' ? ($config['elements']['title'] ?? []) : [];
                    $markup = trim((string) $element->render($context, $settings));
                    if ($markup !== '') $elements[$key] = $markup;
                }
            }

            $description = trim(wp_strip_all_tags(strip_shortcodes((string) get_post_field('post_content', $offering_id))));
            if ($description === '') $description = trim((string) get_post_field('post_excerpt', $offering_id));
            if ($description !== '') $elements['content'] = '<p class="daytidy-booking-form-description">' . esc_html(wp_trim_words($description, 60)) . '</p>';
            $elements['booking'] = $output;

            if ($config['style'] === SingleOfferingRegistry::DEFAULT_STYLE)
            {
                $output = self::view()->render('single-offering.style1', [
                    'context' => $context,
                    'elements' => $elements,
                    'pricing_options' => [],
                    'section_headings' => ['content' => __('About this offering', 'daytidy')],
                    'summary' => '',
                ]);
            }
            else $output = self::view()->render('single-offering.style2', [
                'context' => $context,
                'sticky_sidebar' => !empty($config['sticky_sidebar']),
                'elements' => $elements,
                'has_booking' => true,
                'summary' => '',
                'content_heading' => __('About this offering', 'daytidy'),
                'schedule_and_pricing' => [],
                'pricing_heading' => '',
                'pricing_options' => [],
                'has_pricing' => false,
                'taxonomy_terms' => ['categories' => [], 'tags' => [], 'labels' => []],
                'overview_cards' => [],
                'has_overview' => isset($elements['featured_image']) || isset($elements['content']),
            ]);
            $output = '<div class="daytidy-booking-standalone-layout">' . $output . '</div>';
        }

        return '<div class="wui daytidy-ui">' . (string) apply_filters('DayTidy/F__DayTidy/Booking/Generator__display/output', $output, $this) . '</div>';
    }

    public function thankyou(string $message): string
    {
        // Steps Handler
        $steps = $this->getSteps();

        return $steps->thankyou($message);
    }

    public function getSteps(): Steps
    {
        return new Steps($this->booking, $this->settings);
    }

    /**
     * Get Booking Method Path
     *
     * @return string
     */
    private function getPath(): string
    {
        if ($this->booking->getBookingMethod() === BookingMethods::DATE_TIME_OPTION) return 'booking.module.methods.date-time-option';
        if ($this->booking->getBookingMethod() === BookingMethods::OPTION_SESSION) return 'booking.module.methods.option-session';

        return 'booking.module.methods.session-option';
    }
}
