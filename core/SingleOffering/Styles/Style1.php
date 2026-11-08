<?php
namespace DayTidy\SingleOffering\Styles;

use DayTidy\Modules;
use DayTidy\Plugin\Profile;
use DayTidy\SingleOffering\Context;
use DayTidy\SingleOffering\Registry;
use Webilia\WP\Traits\View;

class Style1 implements StyleInterface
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
        $pricing_options = [];
        $content_heading = __('About this offering', 'daytidy');
        $section_headings = [];
        $offering_cost_title = __('Offering cost', 'daytidy');

        foreach (['schedule' => __('Schedule', 'daytidy'), 'cost' => __('Pricing', 'daytidy')] as $key => $default_heading)
        {
            $settings = isset($configured[$key]) && is_array($configured[$key]) ? $configured[$key] : [];
            $section_headings[$key] = !empty($settings['show_title']) && trim((string) ($settings['title'] ?? '')) !== ''
                ? trim((string) $settings['title'])
                : $default_heading;
            if ($key === 'cost' && !empty($settings['show_title']) && trim((string) ($settings['title'] ?? '')) !== '')
            {
                $offering_cost_title = trim((string) $settings['title']);
            }
        }

        foreach ($configured as $key => $settings)
        {
            if (!isset($elements[$key])) continue;
            if (!is_array($settings)) $settings = [];
            if (empty($settings['enabled'])) continue;

            if ($key === 'offering_data' && trim((string) ($settings['title'] ?? '')) === '')
            {
                $settings['title'] = esc_html__('Offering information', 'daytidy');
            }

            if ($key === 'infolink' && trim((string) ($settings['title'] ?? '')) === '')
            {
                $settings['title'] = esc_html__('More information', 'daytidy');
            }

            if ($key === 'content')
            {
                if (!empty($settings['show_title']))
                {
                    $content_heading = trim((string) ($settings['title'] ?? ''));
                    if ($content_heading === '') $content_heading = $elements[$key]->label();
                }

                $settings['show_title'] = false;
            }

            if ($key === 'schedule' || $key === 'cost') $settings['show_title'] = false;

            $output = trim($elements[$key]->render($context, $settings));

            if ($key === 'cost' && Modules::enabled('offering/cost'))
            {
                $pricing_options = $context->pricingOptions();
            }

            if ($key === 'cost' && $pricing_options)
            {
                $html[$key] = $output;
                continue;
            }

            if ($output !== '') $html[$key] = $output;
        }

        return $this->view()->render('single-offering.style1', [
            'context' => $context,
            'elements' => $html,
            'pricing_options' => $pricing_options,
            'content_heading' => $content_heading,
            'section_headings' => $section_headings,
            'offering_cost_title' => $offering_cost_title,
            'summary' => isset($html['booking']) && empty($config['standalone'])
                ? trim((string) get_post_field('post_excerpt', $context->offeringId()))
                : '',
        ]);
    }
}
