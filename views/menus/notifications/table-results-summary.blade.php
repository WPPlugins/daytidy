<?php
defined('ABSPATH') || exit;

/** @var \WP_List_Table $table */
?>
@php
    $total = (int) $table->get_pagination_arg('total_items');
    $per_page = max(1, (int) $table->get_pagination_arg('per_page'));
    $page = (int) $table->get_pagenum();
    $visible = count((array) $table->items);
    $first = $visible > 0 ? ($page - 1) * $per_page + 1 : 0;
    $last = $visible > 0 ? min($total, $first + $visible - 1) : 0;
@endphp
<span class="{{ \DayTidy\Html::get_daytidy_class('description--xs') }} daytidy-text-neutral-600 daytidy-notification-results-summary">
    {{ sprintf(
        _n('Showing %1$s to %2$s of %3$s entry', 'Showing %1$s to %2$s of %3$s entries', $total, 'daytidy'),
        number_format_i18n($first),
        number_format_i18n($last),
        number_format_i18n($total)
    ) }}
</span>
