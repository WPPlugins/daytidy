<?php
namespace DayTidy\Widgets;

use DayTidy\Data\ResourceTypes;
use DayTidy\Entities\Offering;
use DayTidy\Render\Price;
use DayTidy\Posts\Offering as OfferingPost;
use DayTidy\Resources\AvailabilityEngine;
use DayTidy\SingleOffering\PageResolver;
use DayTidy\Taxonomies\Offering\Category;
use DayTidy\Taxonomies\Offering\Label;
use DayTidy\Taxonomies\Offering\Tag;
use WP_Taxonomy;
use WP_Term;

final class Presentation
{
    /** @var array<int, bool> */
    private static array $descriptions = [];

    public static function renderingDescription(): bool
    {
        return self::$descriptions !== [];
    }

    /** @param array<string, mixed> $attributes */
    public static function title(RenderContext $context, array $attributes): string
    {
        $title = self::titleText($context->offering->id());
        if (!$context->native) return $title;

        $level = (int) ($attributes['level'] ?? 1);
        return $title !== '' ? '<h' . $level . ' class="daytidy-widget-title">' . $title . '</h' . $level . '>' : '';
    }

    public static function titleText(int $id): string
    {
        return esc_html(trim((string) get_the_title($id)));
    }

    /** @param array<string, mixed> $attributes */
    public static function image(RenderContext $context, array $attributes): string
    {
        return self::imageMarkup($context->offering->id(), 'daytidy-widget-image');
    }

    public static function imageMarkup(int $id, string $class): string
    {
        return (string) get_the_post_thumbnail($id, 'large', ['class' => $class]);
    }

    /** @param array<string, mixed> $attributes */
    public static function description(RenderContext $context, array $attributes): string
    {
        $id = $context->offering->id();
        $content = $context->content ?? (string) get_post_field('post_content', $id, 'raw');
        if ($context->preview) return esc_html(wp_trim_words(wp_strip_all_tags(strip_shortcodes($content)), 80));

        return self::descriptionMarkup($id, $content, $context);
    }

    public static function descriptionMarkup(int $id, string $content, ?RenderContext $context = null): string
    {
        if (isset(self::$descriptions[$id])) return '';
        self::$descriptions[$id] = true;
        try
        {
            if (!$context) return (string) apply_filters('the_content', $content);
            return $context->withPost(static function () use ($content): string
            {
                return (string) apply_filters('the_content', $content);
            });
        }
        finally { unset(self::$descriptions[$id]); }
    }

    /** @param array<string, mixed> $attributes */
    public static function taxonomies(RenderContext $context, array $attributes): string
    {
        $groups = ['categories' => Category::TAX, 'tags' => Tag::TAX, 'labels' => Label::TAX];
        $selected = $attributes['taxonomy'] ?? '';
        $allowed = $selected === '' ? $groups : [$selected => $groups[$selected] ?? ''];
        return self::taxonomyMarkup($context->offering->id(), $allowed);
    }

    /** @param array<string, string>|null $allowed */
    public static function taxonomyMarkup(int $id, ?array $allowed = null): string
    {
        $items = [];
        foreach (get_object_taxonomies(OfferingPost::PT, 'objects') as $taxonomy)
        {
            if (!$taxonomy instanceof WP_Taxonomy) continue;
            if ($allowed !== null && !in_array($taxonomy->name, $allowed, true)) continue;
            // The native block explicitly supports offering labels, which have no public taxonomy archive.
            if (!$taxonomy->public && !($allowed !== null && $taxonomy->name === Label::TAX)) continue;
            $terms = get_the_terms($id, $taxonomy->name);
            if (!is_array($terms)) continue;

            $names = [];
            foreach ($terms as $term)
                if ($term instanceof WP_Term) $names[] = $term->name;
            if (!$names) continue;

            $items[] = sprintf(
                '<li class="daytidy-single-offering-taxonomy"><span class="daytidy-single-offering-taxonomy-label">%s:</span><span class="daytidy-single-offering-taxonomy-name">%s</span></li>',
                esc_html($taxonomy->labels->singular_name),
                esc_html(implode(', ', $names))
            );
        }

        return $items ? '<ul class="daytidy-single-offering-taxonomies">' . implode('', $items) . '</ul>' : '';
    }

    /** @return list<array{title: string, price: string}> */
    public static function pricingOptions(Offering $offering): array
    {
        $options = [];
        foreach ($offering->getOptions()->all() as $option)
        {
            $options[] = [
                'title' => $option->title(),
                'price' => (new Price($option->price()))->byOffering($offering)->render(),
            ];
        }

        return $options;
    }

    /** @param array<string, mixed> $attributes */
    public static function pricing(RenderContext $context, array $attributes): string
    {
        $items = [];
        foreach (self::pricingOptions($context->offering) as $option)
            $items[] = esc_html($option['title']) . ' <span>' . wp_kses_post($option['price']) . '</span>';

        return self::list($items);
    }

    /** @param array<string, mixed> $attributes */
    public static function duration(RenderContext $context, array $attributes): string
    {
        $items = [];
        foreach ($context->offering->getOptions()->all() as $option)
        {
            $minutes = $option->durationMinutes();
            if ($minutes <= 0) continue;
            // translators: %s is the number of minutes.
            $duration = sprintf(_n('%s minute', '%s minutes', $minutes, 'daytidy'), number_format_i18n($minutes));
            $items[] = esc_html($option->title()) . ' <span>' . esc_html($duration) . '</span>';
        }

        return self::list($items);
    }

    /** @param array<string, mixed> $attributes */
    public static function resources(RenderContext $context, array $attributes): string
    {
        $engine = new AvailabilityEngine();
        $groups = [];
        foreach ($context->offering->getOptions()->all() as $option)
        {
            $resources = $option->requiresResource() ? $engine->resourcesForOption($context->offering, $option) : [];
            $resources = array_merge($resources, $engine->requiredResourcesForOption($context->offering, $option));
            foreach ($resources as $resource)
            {
                if (!$resource->active() || isset($groups[$resource->type()][$resource->id()])) continue;

                $image = $resource->imageId() ? wp_get_attachment_image($resource->imageId(), 'thumbnail', false, ['alt' => '']) : '';
                $groups[$resource->type()][$resource->id()] = $image . esc_html($resource->name());
            }
        }

        $output = '';
        foreach (ResourceTypes::get() as $type => $label)
        {
            if (empty($groups[$type])) continue;
            $output .= '<div class="daytidy-widget-resource-group">';
            if ($type !== ResourceTypes::GENERIC) $output .= '<p class="daytidy-widget-resource-type">' . esc_html($label) . '</p>';
            $output .= self::list($groups[$type]) . '</div>';
        }

        return $output;
    }

    /** @param array<string, mixed> $attributes */
    public static function bookingButton(RenderContext $context, array $attributes): string
    {
        $label = $attributes['label'] ?: __('Book now', 'daytidy');
        if ($context->preview) return '<span class="wp-element-button">' . esc_html($label) . '</span>';
        if (empty($context->offering->isBookable()['available'])) return '';

        $anchor = self::anchor($attributes['formAnchor'] ?? '');
        $url = $anchor !== '' ? '#' . rawurlencode($anchor) : (new PageResolver())->resolvedUrl($context->offering->id(), $context->session());
        return $url !== '' ? '<a class="wp-element-button" href="' . esc_url($url) . '">' . esc_html($label) . '</a>' : '';
    }

    public static function anchor(string $value): string
    {
        return preg_match('/^[^\s"\'<>#]+$/uD', $value) ? $value : '';
    }

    public static function placeholder(string $label): string
    {
        return '<p class="daytidy-widget-placeholder">' . esc_html($label) . '</p>';
    }

    /** @param array<int, string> $items */
    private static function list(array $items): string
    {
        return $items ? '<ul><li>' . implode('</li><li>', $items) . '</li></ul>' : '';
    }
}
