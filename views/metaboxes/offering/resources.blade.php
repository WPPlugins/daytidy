<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-metabox-offering-resources" data-offering-id="{{ esc_attr($post_id) }}" data-daytidy-resource-modal-id="daytidy-new-resource-{{ esc_attr($post_id) }}" data-daytidy-resource-next-index="{{ esc_attr(count($resource_rows) - 1) }}" data-daytidy-resource-required-error="{{ esc_attr__('Please complete the required resource fields.', 'daytidy') }}" data-daytidy-resource-duplicate-error="{{ esc_attr__('A resource with this name already exists in this offering.', 'daytidy') }}" data-daytidy-resource-hours-error="{{ esc_attr__('Enter both Starts and Ends for any availability or exception row with settings.', 'daytidy') }}" data-daytidy-resource-edit-title="{{ esc_attr__('Edit Resource', 'daytidy') }}" data-daytidy-resource-update-label="{{ esc_attr__('Update resource', 'daytidy') }}">
    <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro') }}">
        <h3 class="{{ $form_id ? 'daytidy-fe-heading-2' : \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ $form_id ? esc_html__('Resources for this offering', 'daytidy') : esc_html__('Resources', 'daytidy') }}</h3>
        <p class="{{ $form_id ? 'daytidy-fe-body-md daytidy-text-muted' : \DayTidy\Html::get_daytidy_class('description--sm') }}">
            {{ esc_html__('Manage the staff, rooms, equipment, and other assets available for this offering.', 'daytidy') }}
        </p>
        @if (count(array_filter($resource_rows, static function ($row) { return empty($row['id']); })))
            <button type="button" class="wui-button daytidy-fe-dashboard-add-resource" data-wui-modal-open="daytidy-new-resource-{{ esc_attr($post_id) }}">
                {{ esc_html__('Add Resource', 'daytidy') }}
                <span class="wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon daytidy-fe-icon wui-icon--add-plus-circle"></i></span>
            </button>
        @endif
    </div>

    <div class="daytidy-offering-resource-list">
        @foreach ($resource_rows as $resource_index => $resource_row)
            @php
                $resource_id = absint($resource_row['id'] ?? 0);
                $resource_name = trim((string) ($resource_row['name'] ?? ''));
                $resource_type = (string) ($resource_row['type'] ?? \DayTidy\Data\ResourceTypes::GENERIC);
                $resource_capacity = absint($resource_row['capacity'] ?? 1);
                $resource_active = (bool) ($resource_row['active'] ?? true);
                $resource_owner_user_id = $resource_row['owner_user_id'] ?? '';
                $resource_wp_user_id = $resource_row['wp_user_id'] ?? '';
                $resource_image_id = $resource_row['image_id'] ?? '';
                $resource_timezone = (string) ($resource_row['timezone'] ?? '');
                $resource_availability = $resource_row['availability'] ?? [];
                $resource_exceptions = $resource_row['exceptions'] ?? [];
                $resource_title = $resource_name !== ''
                    ? $resource_name
                    : esc_html__('New Resource', 'daytidy');
                $has_saved_exceptions = false;

                foreach ($resource_exceptions as $exception_row)
                {
                    $exception_start = trim((string) ($exception_row['starts_at'] ?? ''));
                    $exception_end = trim((string) ($exception_row['ends_at'] ?? ''));

                    if ($exception_start !== '' || $exception_end !== '')
                    {
                        $has_saved_exceptions = true;
                        break;
                    }
                }
            @endphp
            @if ($resource_id === 0)
                <?php ob_start(); ?>
            @endif
            @if ($resource_id > 0)
                <div class="daytidy-offering-resource-row {{ $form_id ? 'daytidy-fe-resource-row' : 'daytidy-admin-resource-row' }}">
            @endif
            @php($resource_is_accordion = $resource_id > 0)
            <details class="daytidy-offering-resource-panel {{ $resource_is_accordion ? \DayTidy\Html::get_daytidy_class('accordion') : '' }}" {{ (!$form_id && $loop->first) || $resource_id === 0 ? 'open' : '' }}>
                <summary class="daytidy-offering-resource-summary {{ $resource_is_accordion ? \DayTidy\Html::get_daytidy_class('accordion-header') : '' }}">
                    @if ($resource_is_accordion)
                        <span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }} wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--down-arrow-s"></i></span>
                    @endif
                    <span class="daytidy-offering-resource-title {{ $form_id ? 'daytidy-fe-heading-4' : '' }}">{{ $resource_title }}</span>
                </summary>

                <div class="daytidy-offering-resource-body daytidy-stack-sm {{ $resource_is_accordion ? \DayTidy\Html::get_daytidy_class('accordion-body') : '' }}">
                    <input
                        type="hidden"
                        name="daytidy[resource_groups][resources][{{ $resource_index }}][id]"
                        value="{!! esc_attr($resource_id) !!}"
                    >
                    <input
                        type="hidden"
                        name="daytidy[resource_groups][resources][{{ $resource_index }}][owner_user_id]"
                        value="{!! esc_attr($resource_owner_user_id) !!}"
                    >

                    <div class="daytidy-resource-validation" role="alert" aria-live="assertive"></div>
                    <div class="daytidy-offering-resource-workflow">
                        <details class="daytidy-offering-resource-step {{ \DayTidy\Html::get_daytidy_class('accordion') }}" open>
                            <summary class="daytidy-offering-resource-step-summary {{ \DayTidy\Html::get_daytidy_class('accordion-header') }}">
                                <span class="daytidy-offering-resource-step-label">
                                    <span class="daytidy-offering-resource-step-index">1</span>
                                    <span class="daytidy-offering-resource-step-title">{{ esc_html__('Resource', 'daytidy') }}</span>
                                </span>
                                <span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class("icon") }} wui-icon--down-arrow-s"></span></span></span>
                            </summary>
                            <div class="daytidy-offering-resource-step-body">
                                <div class="daytidy-row daytidy-form-double-space">
                                    <div class="daytidy-col-6 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-name" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Name', 'daytidy') }} <span class="daytidy-resource-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            type="text"
                                            id="daytidy-offering-resource-{{ $resource_index }}-name"
                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][name]"
                                            value="{!! esc_attr($resource_name) !!}"
                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input widefat"
                                            aria-required="true"
                                        >
                                    </div>
                                    <div class="daytidy-col-3 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-type" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Type', 'daytidy') }} <span class="daytidy-resource-required" aria-hidden="true">*</span>
                                        </label>
                                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                                            id="daytidy-offering-resource-{{ $resource_index }}-type"
                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][type]"
                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat"
                                            aria-required="true"
                                        >
                                            @foreach ($types as $type => $label)
                                                <option value="{!! esc_attr($type) !!}" {{ selected($resource_type, $type, false) }}>
                                                    {!! esc_html($label) !!}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="daytidy-col-3 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-capacity" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Capacity', 'daytidy') }} <span class="daytidy-resource-required" aria-hidden="true">*</span>
                                        </label>
                                        <input
                                            type="number"
                                            id="daytidy-offering-resource-{{ $resource_index }}-capacity"
                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][capacity]"
                                            value="{!! esc_attr($resource_capacity ?: 1) !!}"
                                            min="1"
                                            step="1"
                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input widefat"
                                            aria-required="true"
                                        >
                                    </div>
                                    <div class="daytidy-col-12 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-description" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Description', 'daytidy') }}
                                        </label>
                                        <textarea
                                            id="daytidy-offering-resource-{{ $resource_index }}-description"
                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][description]"
                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea widefat"
                                            rows="3"
                                        >{!! esc_textarea($resource_row['description'] ?? '') !!}</textarea>
                                    </div>
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-wp-user-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('WordPress User', 'daytidy') }}
                                        </label>
                                        {!! \DayTidy\Form::autosuggest([
                                            'source' => 'users',
                                            'name' => 'daytidy[resource_groups][resources][' . $resource_index . '][wp_user_id]',
                                            'id' => 'daytidy-offering-resource-' . $resource_index . '-wp-user-id',
                                            'limit' => 1,
                                            'values' => $resource_wp_user_id ? [(int) $resource_wp_user_id] : [],
                                            'placeholder' => esc_html__('Search users by name or email', 'daytidy'),
                                        ]) !!}
                                    </div>
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-image-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Image', 'daytidy') }}
                                        </label>
                                        {!! \DayTidy\Form::imagepicker([
                                            'name' => 'daytidy[resource_groups][resources][' . $resource_index . '][image_id]',
                                            'id' => 'daytidy-offering-resource-' . $resource_index . '-image-id',
                                            'value' => $resource_image_id,
                                        ]) !!}
                                    </div>
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-offering-resource-{{ $resource_index }}-timezone" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">
                                            {{ esc_html__('Timezone', 'daytidy') }}
                                        </label>
                                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless
                                            id="daytidy-offering-resource-{{ $resource_index }}-timezone"
                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][timezone]"
                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat"
                                        >
                                            <option value="">
                                                {!! esc_html(sprintf(esc_html__('Site default (%s)', 'daytidy'), esc_html($site_timezone))) !!}
                                            </option>
                                            @foreach ($timezones as $timezone)
                                                <option value="{!! esc_attr($timezone) !!}" {{ selected($resource_timezone, $timezone, false) }}>
                                                    {!! esc_html($timezone) !!}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if ($resource_id === 0)
                                        <div class="daytidy-col-12 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                            <span class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Active', 'daytidy') }}</span>
                                            <input type="hidden" name="daytidy[resource_groups][resources][{{ $resource_index }}][active]" value="0">
                                            <label class="daytidy-switch {{ \DayTidy\Html::get_daytidy_class('switch') }}">
                                                <input type="checkbox" name="daytidy[resource_groups][resources][{{ $resource_index }}][active]" value="1" {{ checked($resource_active, true, false) }} aria-label="{!! esc_attr__('Active resource', 'daytidy') !!}">
                                                <span class="daytidy-slider {{ \DayTidy\Html::get_daytidy_class('slider') }}"></span>
                                            </label>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </details>

                        <details class="daytidy-offering-resource-step {{ \DayTidy\Html::get_daytidy_class('accordion') }}" {{ $form_id && $resource_id === 0 ? '' : ($resource_id > 0 || $loop->first ? 'open' : '') }}>
                            <summary class="daytidy-offering-resource-step-summary {{ \DayTidy\Html::get_daytidy_class('accordion-header') }}">
                                <span class="daytidy-offering-resource-step-label">
                                    <span class="daytidy-offering-resource-step-index">2</span>
                                    <span class="daytidy-offering-resource-step-title">{{ esc_html__('Weekly Availability', 'daytidy') }}</span>
                                </span>
                                <span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class("icon") }} wui-icon--down-arrow-s"></span></span></span>
                            </summary>
                            <div class="daytidy-offering-resource-step-body">
                                <p class="description {{ \DayTidy\Html::get_daytidy_class('description--md') }} daytidy-resource-section-help">
                                    {{ esc_html__('Set the regular weekly hours when this resource can be booked. Leave both time fields empty for days off. Use 00:00 for midnight, or choose an end time earlier than the start time for overnight availability.', 'daytidy') }}
                                </p>
                                <div class="daytidy-scrollable-content daytidy-scrollable-content-horizontal {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-horizontal']) }}">
                                    <table class="{{ \DayTidy\Html::get_daytidy_class('table') }} daytidy-resource-schedule-table">
                                        <thead>
                                        <tr>
                                            <th scope="col">{{ esc_html__('Day', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Starts', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Ends', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Capacity', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Active', 'daytidy') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($resource_availability as $availability_index => $row)
                                            <tr>
                                                <td>
                                                    <strong class="daytidy-resource-fixed-day">
                                                        {{ $weekdays[$row['weekday']] ?? $row['weekday'] }}
                                                    </strong>
                                                    <input
                                                        type="hidden"
                                                        name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][weekday]"
                                                        value="{!! esc_attr($row['weekday']) !!}"
                                                    >
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-start">{{ esc_html__('Starts', 'daytidy') }}</label>
                                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                                                            type="time"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-start"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][starts_at]"
                                                            value="{!! esc_attr($row['starts_at']) !!}"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-end">{{ esc_html__('Ends', 'daytidy') }}</label>
                                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                                                            type="time"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-end"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][ends_at]"
                                                            value="{!! esc_attr($row['ends_at']) !!}"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-capacity">{{ esc_html__('Capacity', 'daytidy') }}</label>
                                                        <input
                                                            type="number"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-capacity"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][capacity]"
                                                            value="{!! esc_attr($row['capacity'] ?? '') !!}"
                                                            min="1"
                                                            step="1"
                                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-resource-number-input"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-active">{{ esc_html__('Active', 'daytidy') }}</label>
                                                        <input
                                                            type="hidden"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][active]"
                                                            value="0"
                                                        >
                                                        <input
                                                            type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} daytidy-checkbox"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-availability-{{ $availability_index }}-active"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][availability][{{ $availability_index }}][active]"
                                                            value="1"
                                                            {{ checked((bool) ($row['active'] ?? true), true, false) }}
                                                            aria-label="{!! esc_attr__('Availability row active', 'daytidy') !!}"
                                                        >
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </details>

                        <details class="daytidy-offering-resource-step {{ \DayTidy\Html::get_daytidy_class('accordion') }}" {{ $has_saved_exceptions ? 'open' : '' }}>
                            <summary class="daytidy-offering-resource-step-summary {{ \DayTidy\Html::get_daytidy_class('accordion-header') }}">
                                <span class="daytidy-offering-resource-step-label">
                                    <span class="daytidy-offering-resource-step-index">3</span>
                                    <span class="daytidy-offering-resource-step-title">{{ esc_html__('Exceptions', 'daytidy') }}</span>
                                </span>
                                <span class="{{ \DayTidy\Html::get_daytidy_class('accordion-indicator') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class("icon") }} wui-icon--down-arrow-s"></span></span></span>
                            </summary>
                            <div class="daytidy-offering-resource-step-body">
                                <div class="daytidy-scrollable-content daytidy-scrollable-content-horizontal {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-horizontal']) }}">
                                    <table class="{{ \DayTidy\Html::get_daytidy_class('table') }} daytidy-resource-schedule-table daytidy-resource-exceptions-table" data-daytidy-resource-default-type="{{ esc_attr(\DayTidy\Data\ResourceExceptionTypes::UNAVAILABLE) }}">
                                        <thead>
                                        <tr>
                                            <th scope="col">{{ esc_html__('Starts', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Ends', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Type', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Reason', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Capacity', 'daytidy') }}</th>
                                            <th scope="col">{{ esc_html__('Active', 'daytidy') }}</th>
                                        </tr>
                                        </thead>
                                        <tbody>
                                        @foreach ($resource_exceptions as $exception_index => $row)
                                            <tr>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-start">{{ esc_html__('Starts', 'daytidy') }}</label>
                                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                                                            type="datetime-local"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-start"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][starts_at]"
                                                            value="{!! esc_attr($row['starts_at']) !!}"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-end">{{ esc_html__('Ends', 'daytidy') }}</label>
                                                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input"
                                                            type="datetime-local"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-end"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][ends_at]"
                                                            value="{!! esc_attr($row['ends_at']) !!}"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-type">{{ esc_html__('Type', 'daytidy') }}</label>
                                                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-type"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][type]"
                                                        >
                                                            @foreach ($exception_types as $type => $label)
                                                                <option value="{!! esc_attr($type) !!}" {{ selected($row['type'], $type, false) }}>
                                                                    {!! esc_html($label) !!}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-reason">{{ esc_html__('Reason', 'daytidy') }}</label>
                                                        <input
                                                            type="text"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-reason"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][reason]"
                                                            value="{!! esc_attr($row['reason'] ?? '') !!}"
                                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input widefat"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-capacity">{{ esc_html__('Capacity', 'daytidy') }}</label>
                                                        <input
                                                            type="number"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-capacity"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][capacity]"
                                                            value="{!! esc_attr($row['capacity'] ?? '') !!}"
                                                            min="1"
                                                            step="1"
                                                            class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-resource-number-input"
                                                        >
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-active">{{ esc_html__('Active', 'daytidy') }}</label>
                                                        <input
                                                            type="hidden"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][active]"
                                                            value="0"
                                                        >
                                                        <input
                                                            type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} daytidy-checkbox"
                                                            id="daytidy-offering-resource-{{ $resource_index }}-exception-{{ $exception_index }}-active"
                                                            name="daytidy[resource_groups][resources][{{ $resource_index }}][exceptions][{{ $exception_index }}][active]"
                                                            value="1"
                                                            {{ checked((bool) ($row['active'] ?? true), true, false) }}
                                                            aria-label="{!! esc_attr__('Exception row active', 'daytidy') !!}"
                                                        >
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </details>
                    </div>
                </div>
            </details>
            @if ($resource_id > 0)
                <div class="daytidy-offering-resource-actions {{ $form_id ? 'daytidy-fe-resource-actions' : 'daytidy-admin-resource-actions' }}">
                    @if ($resource_id > 0)
                        <label class="daytidy-offering-resource-delete-control {{ $form_id ? 'daytidy-fe-resource-delete-control' : 'daytidy-admin-resource-delete-control' }}" title="{{ esc_attr__('Delete resource', 'daytidy') }}" data-daytidy-delete-tooltip="{{ esc_attr__('Delete resource', 'daytidy') }}" data-daytidy-pending-delete-tooltip="{{ esc_attr__('Marked for deletion. Save the offering to delete this resource, or click again to undo.', 'daytidy') }}" data-daytidy-undo-delete-label="{{ esc_attr__('Undo resource deletion', 'daytidy') }}">
                            <input type="checkbox" name="daytidy[resource_groups][resources][{{ $resource_index }}][_delete]" value="1" title="{!! esc_attr__('Delete resource', 'daytidy') !!}" aria-label="{!! esc_attr__('Delete resource', 'daytidy') !!}">
                            <span class="wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete"></i></span>
                        </label>
                    @endif
                    <input type="hidden" name="daytidy[resource_groups][resources][{{ $resource_index }}][active]" value="0">
                    <label class="daytidy-switch {{ \DayTidy\Html::get_daytidy_class('switch') }}" title="{{ esc_attr__('Active', 'daytidy') }}">
                        <input type="checkbox" name="daytidy[resource_groups][resources][{{ $resource_index }}][active]" value="1" {{ checked($resource_active, true, false) }} aria-label="{!! esc_attr__('Active resource', 'daytidy') !!}">
                        <span class="daytidy-slider {{ \DayTidy\Html::get_daytidy_class('slider') }}"></span>
                    </label>
                </div>
                </div>
            @endif
            @if ($resource_id === 0)
                <?php
                    $resource_modal_body = ob_get_clean();
                    $resource_modal_id = 'daytidy-new-resource-' . $post_id;
                    $resource_modal_action = '<button type="button" class="wui-button" data-daytidy-stage-resource>' . esc_html__('Add resource', 'daytidy') . '</button>';
                ?>
                {!! \Webilia\UI\Modal::render([
                    'id' => $resource_modal_id,
                    'title' => esc_html__('Add New Resource', 'daytidy'),
                    'size' => 'large',
                    'class' => 'daytidy-ui daytidy-offering-resource-modal' . ($form_id ? ' daytidy-fe-dashboard-resource-modal' : ''),
                    'body_html' => $resource_modal_body,
                    'footer_html' => '<button type="button" class="wui-button wui-button--secondary" data-wui-modal-close>' . esc_html__('Cancel', 'daytidy') . '</button>' . $resource_modal_action,
                    'form_id' => $form_id ?: 'post',
                    'mount_to_body' => true,
                    'close_label' => esc_html__('Close dialog', 'daytidy'),
                ]) !!}
                    <div class="daytidy-offering-resource-row {{ $form_id ? 'daytidy-fe-resource-row' : 'daytidy-admin-resource-row' }} daytidy-resource-draft daytidy-is-hidden" data-daytidy-resource-draft-template aria-hidden="true">
                        <div class="daytidy-offering-resource-panel">
                            <div class="daytidy-offering-resource-summary">
                                <span class="daytidy-offering-resource-title {{ $form_id ? 'daytidy-fe-heading-4' : '' }}" data-daytidy-resource-draft-name></span>
                                <span class="daytidy-text-muted {{\DayTidy\Html::get_daytidy_class('description--sm-relaxed')}}">{{ esc_html__('Save the offering to keep this resource.', 'daytidy') }}</span>
                            </div>
                        </div>
                        <div class="daytidy-offering-resource-actions {{ $form_id ? 'daytidy-fe-resource-actions' : 'daytidy-admin-resource-actions' }}">
                            <button type="button" class="wui-button wui-button--tertiary wui-button--icon daytidy-offering-resource-edit-control" data-wui-modal-open="{{ esc_attr($resource_modal_id) }}" aria-label="{{ esc_attr__('Edit resource', 'daytidy') }}">
                                <span class="wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--pencil-edit"></i></span>
                            </button>
                            <button type="button" class="wui-button wui-button--tertiary wui-button--icon daytidy-offering-resource-remove-draft" data-daytidy-remove-resource-draft aria-label="{{ esc_attr__('Remove resource', 'daytidy') }}">
                                <span class="wui daytidy-icon-scope" aria-hidden="true"><i class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--delete"></i></span>
                            </button>
                        </div>
                    </div>
            @endif
        @endforeach
    </div>
</div>
