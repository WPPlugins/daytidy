<?php defined('ABSPATH') || exit; ?>

@php
    $resource_id = $resource ? $resource->id() : 0;
    $resource_name = $resource ? $resource->name() : '';
    $resource_description = $resource ? $resource->description() : '';
    $resource_type = $resource ? $resource->type() : \DayTidy\Data\ResourceTypes::GENERIC;
    $resource_scope = $resource ? $resource->scope() : \DayTidy\Data\ResourceScopes::GLOBAL;
    $resource_offering_id = $resource && $resource->offeringId() ? $resource->offeringId() : '';
    $resource_owner_user_id = $resource && $resource->ownerUserId() ? $resource->ownerUserId() : '';
    $resource_wp_user_id = $resource && $resource->wpUserId() ? $resource->wpUserId() : '';
    $resource_image_id = $resource && $resource->imageId() ? $resource->imageId() : '';
    $resource_timezone = $resource && $resource->timezone() ? $resource->timezone() : '';
    $resource_capacity = $resource ? $resource->capacity() : 1;
    $resource_active = $resource ? $resource->active() : true;
    $delete_url = $resource
        ? wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'daytidy_resource_delete',
                    'id' => $resource_id,
                ],
                admin_url('admin-post.php')
            ),
            \DayTidy\Menu\Menus\Resources::NONCE_ACTION
        )
        : '';
@endphp

<hr class="wp-header-end">
<div class="wrap wui daytidy-ui daytidy-wrap daytidy-resources-wrap daytidy-resource-edit-wrap">

    <div class="{{ \DayTidy\Html::get_daytidy_class('main') }}">
        @if (!empty($message))
            <div class="daytidy-resources-notice-area">
                {!! $message !!}
            </div>
        @endif

        <form action="{!! esc_url(admin_url('admin-post.php')) !!}" method="post" id="post" class="daytidy-resource-edit-form">
        <input type="hidden" name="action" value="daytidy_resource_save">
        <input type="hidden" name="id" value="{!! esc_attr($resource_id) !!}">
        @if ($resource_id)
            <input type="hidden" name="daytidy_configuration_revision" value="{!! esc_attr($configuration_revision) !!}">
        @endif
        @if (!$show_scopes)
            <input type="hidden" name="daytidy_resource[scope]" value="{!! esc_attr(\DayTidy\Data\ResourceScopes::GLOBAL) !!}">
        @endif
        {!! wp_nonce_field(\DayTidy\Menu\Menus\Resources::NONCE_ACTION, '_wpnonce', true, false) !!}

        <div id="poststuff">
            <div id="post-body" class="metabox-holder columns-2">
                <div id="post-body-content">
                    <div id="titlediv">
                        <div id="titlewrap" class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="title">{{ esc_html__('Resource name', 'daytidy') }}</label>
                            <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="text" id="title" name="daytidy_resource[name]" value="{!! esc_attr($resource_name) !!}" placeholder="{!! esc_attr__('Add resource name', 'daytidy') !!}" required>
                        </div>
                    </div>
                </div>
                <div id="postbox-container-1" class="postbox-container">
                    <div id="submitdiv" class="postbox">
                        <div class="postbox-header">
                            <h2 class="hndle ui-sortable-handle">{{ esc_html__('Save', 'daytidy') }}</h2>
                            <div class="handle-actions hide-if-no-js">
                                <button type="button" class="handlediv" aria-expanded="true">
                                    <span class="screen-reader-text">{{ esc_html__('Toggle panel: Save', 'daytidy') }}</span>
                                    <span class="toggle-indicator" aria-hidden="true"></span>
                                </button>
                            </div>
                        </div>
                        <div class="inside">
                            <div id="minor-publishing">
                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                    <input type="hidden" name="daytidy_resource[active]" value="0">
                                    <label class="daytidy-resource-check-label">
                                        <span class="{{ \DayTidy\Html::get_daytidy_class('switch') }}">
                                            <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} daytidy-checkbox" name="daytidy_resource[active]" value="1" {{ checked($resource_active, true, false) }}>
                                            <span class="{{ \DayTidy\Html::get_daytidy_class('slider') }}" aria-hidden="true"></span>
                                        </span>
                                        <span class="daytidy-resource-active-label">{{ esc_html__('Active', 'daytidy') }}</span>
                                    </label>
                                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Turn this off to keep the resource saved without making it available for new bookings.', 'daytidy') }}</p>
                                </div>
                            </div>
                            <div id="major-publishing-actions">
                                <div id="publishing-action">
                                    <button type="submit" class="wui-button daytidy-button button-large">{{ $resource ? esc_html__('Update', 'daytidy') : esc_html__('Add', 'daytidy') }}</button>
                                </div>
                                @if ($resource)
                                    <div id="delete-action">
                                        <a href="{!! esc_url($delete_url) !!}" class="submitdelete deletion" onclick="return confirm('{{ esc_js(__('Delete this resource?', 'daytidy')) }}');">{{ esc_html__('Delete', 'daytidy') }}</a>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div id="postbox-container-2" class="postbox-container">
                    <div id="normal-sortables" class="meta-box-sortables">
                        <div class="postbox">
                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle {{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Resource Data', 'daytidy') }}</h2>
                                <div class="handle-actions hide-if-no-js">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="screen-reader-text">{{ esc_html__('Toggle panel: Resource Data', 'daytidy') }}</span>
                                        <span class="toggle-indicator" aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="inside daytidy-resource-postbox-inside">
                                <div class="daytidy-row daytidy-form-double-space">
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-type" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Type', 'daytidy') }}</label>
                                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="daytidy-resource-type" name="daytidy_resource[type]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat">
                                            @foreach ($types as $type => $label)
                                                <option value="{!! esc_attr($type) !!}" {{ selected($resource_type, $type, false) }}>{!! esc_html($label) !!}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-capacity" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Capacity', 'daytidy') }}</label>
                                        <input type="number" id="daytidy-resource-capacity" name="daytidy_resource[capacity]" value="{!! esc_attr($resource_capacity) !!}" min="1" step="1" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input widefat">
                                    </div>
                                    <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-timezone" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Timezone', 'daytidy') }}</label>
                                        <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="daytidy-resource-timezone" name="daytidy_resource[timezone]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat">
                                            <option value="">{!! esc_html(sprintf(__('Site default (%s)', 'daytidy'), $site_timezone)) !!}</option>
                                            @foreach ($timezones as $timezone)
                                                <option value="{!! esc_attr($timezone) !!}" {{ selected($resource_timezone, $timezone, false) }}>{!! esc_html($timezone) !!}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @if ($show_scopes)
                                        <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                            <label for="daytidy-resource-scope" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Scope', 'daytidy') }}</label>
                                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="daytidy-resource-scope" name="daytidy_resource[scope]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat" aria-describedby="daytidy-resource-scope-help">
                                                @foreach ($scopes as $scope => $label)
                                                    <option value="{!! esc_attr($scope) !!}" {{ selected($resource_scope, $scope, false) }}>{!! esc_html($label) !!}</option>
                                                @endforeach
                                            </select>
                                            <p id="daytidy-resource-scope-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Choose Global when this resource can be used by multiple offerings. Choose Offering when it belongs to one offering only.', 'daytidy') }}</p>
                                        </div>
                                        <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                            <label for="daytidy-resource-offering-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Offering', 'daytidy') }}</label>
                                            <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="daytidy-resource-offering-id" name="daytidy_resource[offering_id]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select widefat" aria-describedby="daytidy-resource-offering-help">
                                                <option value="">{!! esc_html__('Any offering', 'daytidy') !!}</option>
                                                @foreach ($offerings as $offering_id => $offering_title)
                                                    <option value="{!! esc_attr($offering_id) !!}" {{ selected((int) $resource_offering_id, (int) $offering_id, false) }}>{!! esc_html($offering_title) !!}</option>
                                                @endforeach
                                            </select>
                                            <p id="daytidy-resource-offering-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Select the offering that owns this resource.', 'daytidy') }}</p>
                                        </div>
                                        <div class="daytidy-col-4 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                            <label for="daytidy-resource-owner-user-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Owner User ID', 'daytidy') }}</label>
                                            {!! \DayTidy\Form::autosuggest([
                                                'source' => 'users',
                                                'name' => 'daytidy_resource[owner_user_id]',
                                                'id' => 'daytidy-resource-owner-user-id',
                                                'limit' => 1,
                                                'values' => $resource_owner_user_id ? [(int) $resource_owner_user_id] : [],
                                                'placeholder' => esc_html__('Select user', 'daytidy'),
                                                'input_attributes' => ['aria-describedby' => 'daytidy-resource-owner-help'],
                                            ]) !!}
                                            <p id="daytidy-resource-owner-help" class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Optional. Use this to connect the resource to the user who manages it.', 'daytidy') }}</p>
                                        </div>
                                    @endif
                                    <div class="daytidy-col-12 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-description" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Description', 'daytidy') }}</label>
                                        <textarea id="daytidy-resource-description" name="daytidy_resource[description]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-textarea daytidy-textarea widefat" rows="1" placeholder="{!! esc_attr__('Resource description', 'daytidy') !!}">{!! esc_textarea($resource_description) !!}</textarea>
                                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }} daytidy-resource-section-help">{{ esc_html__('Set the basic details for this resource. Capacity is how many bookings it can handle at the same time.', 'daytidy') }}</p>
                                    </div>
                                    <div class="daytidy-col-6 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-wp-user-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('WordPress User', 'daytidy') }}</label>
                                        {!! \DayTidy\Form::autosuggest([
                                            'source' => 'users',
                                            'name' => 'daytidy_resource[wp_user_id]',
                                            'id' => 'daytidy-resource-wp-user-id',
                                            'limit' => 1,
                                            'values' => $resource_wp_user_id ? [(int) $resource_wp_user_id] : [],
                                            'placeholder' => esc_html__('Search users', 'daytidy'),
                                        ]) !!}
                                    </div>
                                    <div class="daytidy-col-6 daytidy-resource-field {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                        <label for="daytidy-resource-image-id" class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}">{{ esc_html__('Image', 'daytidy') }}</label>
                                        {!! \DayTidy\Form::imagepicker([
                                            'name' => 'daytidy_resource[image_id]',
                                            'id' => 'daytidy-resource-image-id',
                                            'value' => $resource_image_id,
                                        ]) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        @if (!empty($calendar_feed))
                            <div class="postbox">
                                <div class="postbox-header">
                                    <h2 class="hndle ui-sortable-handle {{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Calendar Feed', 'daytidy') }}</h2>
                                    <div class="handle-actions hide-if-no-js">
                                        <button type="button" class="handlediv" aria-expanded="true">
                                            <span class="screen-reader-text">{{ esc_html__('Toggle panel: Calendar Feed', 'daytidy') }}</span>
                                            <span class="toggle-indicator" aria-hidden="true"></span>
                                        </button>
                                    </div>
                                </div>
                                <div class="inside daytidy-resource-postbox-inside">
                                    {!! $calendar_feed !!}
                                </div>
                            </div>
                        @endif

                        <div class="postbox">
                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle {{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Weekly Availability', 'daytidy') }}</h2>
                                <div class="handle-actions hide-if-no-js">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="screen-reader-text">{{ esc_html__('Toggle panel: Weekly Availability', 'daytidy') }}</span>
                                        <span class="toggle-indicator" aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="inside daytidy-resource-postbox-inside">
                                <p class="description {{ \DayTidy\Html::get_daytidy_class('description') }} daytidy-resource-section-help daytidy-resource-schedule-help">{{ esc_html__('Set the regular weekly hours when this resource can be booked. Leave both time fields empty for days off. Use 00:00 for midnight, or choose an end time earlier than the start time for overnight availability. Use the row capacity only when that day should use a different capacity than the resource default.', 'daytidy') }}</p>

                                <div class="daytidy-resource-availability-scroll daytidy-scrollable-content daytidy-scrollable-content-horizontal {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-horizontal']) }}">
                                <table class="{{ \DayTidy\Html::get_daytidy_class('table') }} daytidy-resource-schedule-table daytidy-resource-availability-table">
                                    <thead>
                                    <tr>
                                        <th scope="col">{{ esc_html__('Day', 'daytidy') }}</th>
                                        <th scope="col">{{ esc_html__('Start', 'daytidy') }}</th>
                                        <th scope="col">{{ esc_html__('End', 'daytidy') }}</th>
                                        <th scope="col">{{ esc_html__('Capacity', 'daytidy') }}</th>
                                        <th scope="col">{{ esc_html__('Active', 'daytidy') }}</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @foreach ($availability_rows as $index => $row)
                                        <tr>
                                            <td>
                                                <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug daytidy-resource-fixed-day">{{ $weekdays[$row['weekday']] ?? $row['weekday'] }}</strong>
                                                <input type="hidden" name="daytidy_resource_availability[{{ $index }}][weekday]" value="{!! esc_attr($row['weekday']) !!}">
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-availability-{{ $index }}-start">{{ esc_html__('Start', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-availability-{{ $index }}-start" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="time" name="daytidy_resource_availability[{{ $index }}][starts_at]" value="{!! esc_attr($row['starts_at']) !!}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-availability-{{ $index }}-end">{{ esc_html__('End', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-availability-{{ $index }}-end" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="time" name="daytidy_resource_availability[{{ $index }}][ends_at]" value="{!! esc_attr($row['ends_at']) !!}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-availability-{{ $index }}-capacity">{{ esc_html__('Capacity', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-availability-{{ $index }}-capacity" type="number" name="daytidy_resource_availability[{{ $index }}][capacity]" value="{!! esc_attr($row['capacity'] ?? '') !!}" min="1" step="1" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-resource-number-input">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <input type="hidden" name="daytidy_resource_availability[{{ $index }}][active]" value="0">
                                                                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('switch') }}">
                                                                                                            <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} daytidy-checkbox" name="daytidy_resource_availability[{{ $index }}][active]" value="1" {{ checked((bool) ($row['active'] ?? true), true, false) }} aria-label="{!! esc_attr__('Availability row active', 'daytidy') !!}">
                                                                                                            <span class="{{ \DayTidy\Html::get_daytidy_class('slider') }}" aria-hidden="true"></span>
                                                                                                        </label>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>

                        <div class="postbox">
                            <div class="postbox-header">
                                <h2 class="hndle ui-sortable-handle {{ \DayTidy\Html::get_daytidy_class('title--md') }}">{{ esc_html__('Exceptions', 'daytidy') }}</h2>
                                <div class="handle-actions hide-if-no-js">
                                    <button type="button" class="handlediv" aria-expanded="true">
                                        <span class="screen-reader-text">{{ esc_html__('Toggle panel: Exceptions', 'daytidy') }}</span>
                                        <span class="toggle-indicator" aria-hidden="true"></span>
                                    </button>
                                </div>
                            </div>
                            <div class="inside daytidy-resource-postbox-inside">
                                <p class="description {{ \DayTidy\Html::get_daytidy_class('description') }} daytidy-resource-section-help daytidy-resource-schedule-help">{{ esc_html__('Add one-time changes such as holidays, time off, special hours, or temporary capacity changes. Leave unused rows blank.', 'daytidy') }}</p>

                                <div class="daytidy-resource-exceptions-scroll daytidy-scrollable-content daytidy-scrollable-content-horizontal {{ \DayTidy\Html::get_daytidy_class(['scrollable-content', 'scrollable-content-horizontal']) }}">
                                <table class="{{ \DayTidy\Html::get_daytidy_class('table') }} daytidy-resource-schedule-table daytidy-resource-exceptions-table">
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
                                    @foreach ($exception_rows as $index => $row)
                                        <tr>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-start">{{ esc_html__('Starts', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-exception-{{ $index }}-start" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="datetime-local" name="daytidy_resource_exceptions[{{ $index }}][starts_at]" value="{!! esc_attr($row['starts_at']) !!}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-end">{{ esc_html__('Ends', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-exception-{{ $index }}-end" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="datetime-local" name="daytidy_resource_exceptions[{{ $index }}][ends_at]" value="{!! esc_attr($row['ends_at']) !!}">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-type">{{ esc_html__('Type', 'daytidy') }}</label>
                                                    <select @unless (\DayTidy\Html::is_admin_context()) data-enhanced="0" @endunless id="daytidy-resource-exception-{{ $index }}-type" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" name="daytidy_resource_exceptions[{{ $index }}][type]">
                                                                                                            @foreach ($exception_types as $type => $label)
                                                                                                                <option value="{!! esc_attr($type) !!}" {{ selected($row['type'], $type, false) }}>{!! esc_html($label) !!}</option>
                                                                                                            @endforeach
                                                                                                        </select>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-reason">{{ esc_html__('Reason', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-exception-{{ $index }}-reason" type="text" name="daytidy_resource_exceptions[{{ $index }}][reason]" value="{!! esc_attr($row['reason'] ?? '') !!}" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input widefat">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-capacity">{{ esc_html__('Capacity', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-exception-{{ $index }}-capacity" type="number" name="daytidy_resource_exceptions[{{ $index }}][capacity]" value="{!! esc_attr($row['capacity'] ?? '') !!}" min="1" step="1" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input daytidy-resource-number-input">
                                                </div>
                                            </td>
                                            <td>
                                                <div class="{{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                                                    <input type="hidden" name="daytidy_resource_exceptions[{{ $index }}][active]" value="0">
                                                                                                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} screen-reader-text" for="daytidy-resource-exception-{{ $index }}-active">{{ esc_html__('Active', 'daytidy') }}</label>
                                                    <input id="daytidy-resource-exception-{{ $index }}-active" type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} daytidy-checkbox" name="daytidy_resource_exceptions[{{ $index }}][active]" value="1" {{ checked((bool) ($row['active'] ?? true), true, false) }}>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                    </tbody>
                                </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <br class="clear">
        </div>
        </form>
    </div>
</div>
