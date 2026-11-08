<?php
namespace DayTidy\SingleOffering\Styles;

use DayTidy\Modules;
use DayTidy\Plugin\Profile;
use DayTidy\SingleOffering\Context;
use DayTidy\SingleOffering\Registry;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Taxonomies\Offering\Label;
use DayTidy\Taxonomies\Offering\Tag;
use Webilia\WP\Traits\View;
use WP_Term;

class Style2 implements StyleInterface
{
    use View;

    public function __construct()
    {
        self::$profile = Profile::getInstance();
    }

    public function render(Context $context): string
    {
        $html = [];
        $elements = Registry::elements();
        $config = $context->config();
        $configured = isset($config['elements']) && is_array($config['elements'])
            ? $config['elements']
            : [];
        $content_heading = __('About this offering', 'daytidy');

        foreach ($configured as $key => $settings)
        {
            if (!is_array($settings)) $settings = [];
            if (empty($settings['enabled']) || !isset($elements[$key])) continue;
            if ($key === 'taxonomies') continue;

            if ($key === 'content' && !empty($settings['show_title']))
            {
                $content_heading = trim((string) ($settings['title'] ?? ''));
                if ($content_heading === '') $content_heading = $elements[$key]->label();
                $settings['show_title'] = false;
            }

            if ($key === 'offering_data' && trim((string) ($settings['title'] ?? '')) === '')
            {
                $settings['title'] = esc_html__('Offering information', 'daytidy');
            }

            if ($key === 'infolink' && trim((string) ($settings['title'] ?? '')) === '')
            {
                $settings['title'] = esc_html__('More information', 'daytidy');
            }

            $output = $elements[$key]->render($context, $settings);
            if (trim($output) === '') continue;

            $html[$key] = $output;
        }

        $has_booking = isset($html['booking']);
        $summary = $has_booking && empty($config['standalone'])
            ? trim((string) get_post_field('post_excerpt', $context->offeringId()))
            : '';
        $schedule_and_pricing = array_intersect_key($html, array_flip(['schedule', 'cost']));
        $pricing_options = !empty($configured['cost']['enabled']) && Modules::enabled('offering/cost')
            ? $context->pricingOptions()
            : [];
        $has_schedule = isset($schedule_and_pricing['schedule']);
        $has_pricing = isset($schedule_and_pricing['cost']) || !empty($pricing_options);
        $custom_schedule_heading = $has_schedule && !empty($configured['schedule']['show_title']);
        $custom_cost_heading = isset($schedule_and_pricing['cost']) && !empty($configured['cost']['show_title']);
        $offering_cost_title = $custom_cost_heading
            ? trim((string) ($configured['cost']['title'] ?? ''))
            : '';
        if ($offering_cost_title === '') $offering_cost_title = __('Offering cost', 'daytidy');
        $has_custom_heading = $custom_schedule_heading || $custom_cost_heading;
        $schedule_pricing_heading = '';

        if (!$has_custom_heading)
        {
            if ($has_schedule && $has_pricing) $schedule_pricing_heading = __('Schedule and pricing', 'daytidy');
            else if ($has_schedule) $schedule_pricing_heading = __('Schedule', 'daytidy');
            else if ($has_pricing) $schedule_pricing_heading = __('Pricing', 'daytidy');
        }

        $schedule_heading = $has_custom_heading && $has_schedule && !$custom_schedule_heading
            ? __('Schedule', 'daytidy')
            : '';
        $pricing_heading = $has_custom_heading && $has_pricing && !$custom_cost_heading
            ? __('Pricing', 'daytidy')
            : '';

        $taxonomy_terms = ['categories' => [], 'tags' => [], 'labels' => []];

        if (!empty($configured['taxonomies']['enabled']))
        {
            foreach (['categories' => Category::TAX, 'tags' => Tag::TAX, 'labels' => Label::TAX] as $type => $taxonomy)
            {
                if (!taxonomy_exists($taxonomy)) continue;

                $terms = get_the_terms($context->offeringId(), $taxonomy);
                if (!is_array($terms)) continue;

                foreach ($terms as $term)
                {
                    if ($term instanceof WP_Term) $taxonomy_terms[$type][] = $term->name;
                }
            }
        }

        $overview_cards = [];

        foreach (array_keys($configured) as $key)
        {
            if (in_array($key, ['title', 'taxonomies', 'featured_image', 'content', 'booking'], true)) continue;

            if ($key === 'schedule' || $key === 'cost')
            {
                if ((isset($schedule_and_pricing[$key]) || ($key === 'cost' && $pricing_options)) && !isset($overview_cards['schedule_and_pricing']))
                {
                    $overview_cards['schedule_and_pricing'] = true;
                }

                continue;
            }

            if (isset($html[$key])) $overview_cards[$key] = $html[$key];
        }

        return $this->view()->render('single-offering.style2', [
            'context' => $context,
            'sticky_sidebar' => !empty($config['sticky_sidebar']),
            'elements' => $html,
            'has_booking' => $has_booking,
            'summary' => $summary,
            'content_heading' => $content_heading,
            'schedule_and_pricing' => $schedule_and_pricing,
            'schedule_pricing_heading' => $schedule_pricing_heading,
            'schedule_heading' => $schedule_heading,
            'pricing_heading' => $pricing_heading,
            'custom_cost_heading' => $custom_cost_heading,
            'offering_cost_title' => $offering_cost_title,
            'pricing_options' => $pricing_options,
            'has_pricing' => $has_pricing,
            'taxonomy_terms' => $taxonomy_terms,
            'overview_cards' => $overview_cards,
            'has_overview' => !empty($html['featured_image']) || !empty($html['content']) || !empty($overview_cards),
        ]);
    }
}
