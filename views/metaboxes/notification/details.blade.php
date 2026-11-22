<?php defined('ABSPATH') || exit; ?>

<div class="wui daytidy-ui daytidy-notification-editor" data-post-id="{{ $post_id }}">
    {!! $metabox->nonce() !!}

    <div class="daytidy-notification-editor-top">
        <div class="daytidy-row daytidy-notification-editor-primary-controls">
            <div class="daytidy-col-5 daytidy-notification-editor-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label for="daytidy-notification-trigger" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Trigger', 'daytidy') }}</label>
                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" name="daytidy[trigger]" id="daytidy-notification-trigger" {{ $required_recipient !== null ? 'disabled' : '' }}>
                    @foreach (\DayTidy\Modules\Notifications\Registry::triggerOptions() as $key => $label)
                        <option value="{!! esc_attr($key) !!}" {{ selected($trigger, $key, false) }}>{!! esc_html($label) !!}</option>
                    @endforeach
                </select>
            </div>
            <div class="daytidy-col-5 daytidy-notification-editor-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label for="daytidy-notification-type" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ esc_html__('Type', 'daytidy') }}</label>
                <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" name="daytidy[type]" id="daytidy-notification-type" {{ $required_recipient !== null ? 'disabled' : '' }}>
                    @foreach (\DayTidy\Modules\Notifications\Registry::types() as $key => $details)
                        <option value="{!! esc_attr($key) !!}" {{ selected($type, $key, false) }}>{!! esc_html($details['label']) !!}</option>
                    @endforeach
                </select>
            </div>
            <div class="daytidy-notification-editor-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                <label for="daytidy-notification-enabled" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ $required_recipient !== null ? esc_html__('Required', 'daytidy') : esc_html__('Enabled', 'daytidy') }}</label>
                <div class="daytidy-notification-editor-enabled-row">
                    {!! \DayTidy\Form::switcher([
                        'id' => 'daytidy-notification-enabled',
                        'name' => 'daytidy[enabled]',
                        'value' => $enabled ? 1 : 0,
                        'disabled' => $required_recipient !== null,
                    ]) !!}
                </div>
            </div>
        </div>
        @if ($trigger === \DayTidy\Modules\Notifications\Registry::TRIGGER_BOOKING_REMINDER_BEFORE_START)
            <section class="daytidy-notification-timing daytidy-notification-enabled-options {{ $enabled ? '' : 'daytidy-is-hidden' }}" aria-labelledby="daytidy-notification-timing-title">
                <h3 id="daytidy-notification-timing-title" class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }} daytidy-font-bold daytidy-leading-tight">{{ esc_html__('Notification Timing', 'daytidy') }}</h3>
                <div class="daytidy-notification-editor-control {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy-notification-reminder-value">{{ esc_html__('Reminder Time', 'daytidy') }}</label>
                    <div class="daytidy-notification-timing-controls {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input" type="number"
                               id="daytidy-notification-reminder-value"
                               name="daytidy[reminder_schedule][value]"
                               min="1"
                               step="1"
                               value="{!! esc_attr((string) $reminder_schedule['value']) !!}">
                        <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-notification-reminder-unit">{{ esc_html__('Reminder unit', 'daytidy') }}</label>
                        <select class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select" id="daytidy-notification-reminder-unit" name="daytidy[reminder_schedule][unit]">
                            <option value="minutes" {{ selected($reminder_schedule['unit'], 'minutes', false) }}>{!! esc_html__('Minutes before first session', 'daytidy') !!}</option>
                            <option value="hours" {{ selected($reminder_schedule['unit'], 'hours', false) }}>{!! esc_html__('Hours before first session', 'daytidy') !!}</option>
                            <option value="days" {{ selected($reminder_schedule['unit'], 'days', false) }}>{!! esc_html__('Days before first session', 'daytidy') !!}</option>
                        </select>
                    </div>
                </div>
            </section>
        @endif
    </div>

    @if ($required_recipient !== null)
        {!! \Webilia\UI\Notice::render([
            'tone' => 'info',
            'message' => __('This template and its required recipient stay enabled so customers can receive verification codes.', 'daytidy'),
        ]) !!}
    @else
        {!! \Webilia\UI\Notice::render([
            'tone' => 'info',
            'class' => 'daytidy-notification-disabled-notice ' . ($enabled ? 'daytidy-is-hidden' : ''),
            'message' => __('DayTidy won’t send emails from this template while it’s turned off.', 'daytidy'),
            'detail' => \DayTidy\Modules\Notifications\Registry::requiredRecipient($trigger) !== null
                ? __('Customers can still receive verification codes by email.', 'daytidy')
                : '',
        ]) !!}
    @endif

    @php($show_recipient_tabs = count($contexts) !== 1)
    <div class="daytidy-notification-enabled-options {{ $enabled ? '' : 'daytidy-is-hidden' }}">
        <div class="daytidy-notification-recipient-tabs {{ $show_recipient_tabs ? 'daytidy-metabox-stuck' : 'daytidy-px-0' }}">
            @if ($show_recipient_tabs)
                <ul class="daytidy-vertical-tabs {{ \DayTidy\Html::get_daytidy_class('vertical-tabs', 'admin') }}" role="tablist" aria-orientation="vertical" aria-label="{{ esc_attr__('Notification recipients', 'daytidy') }}">
                    @foreach ($contexts as $context => $details)
                        <li>
                            <a href="#daytidy-notification-context-{{ esc_attr($context) }}"
                               id="daytidy-notification-tab-{{ esc_attr($context) }}"
                               class="daytidy-vertical-tab {{ $loop->first ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab', 'admin') }}"
                               role="tab"
                               aria-controls="daytidy-notification-context-{{ esc_attr($context) }}"
                               aria-selected="{{ $loop->first ? 'true' : 'false' }}"
                               tabindex="{{ $loop->first ? '0' : '-1' }}">
                                @include('partials.tab-icon', ['key' => $context])
                                <span class="daytidy-notification-tab-label">{{ esc_html($details['label']) }}</span>
                                <span class="wui daytidy-icon-scope daytidy-notification-tab-enabled {{ empty($templates[$context]['active']) ? 'daytidy-is-hidden' : '' }}"
                                      aria-hidden="{{ empty($templates[$context]['active']) ? 'true' : 'false' }}">
                                    <span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle-fill" aria-hidden="true"></span>
                                    <span class="screen-reader-text">{{ esc_html__('Enabled', 'daytidy') }}</span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif

            <div class="daytidy-vertical-tab-contents-wrapper {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents-wrapper', 'admin') }}">
                @foreach ($contexts as $context => $details)
                    @php($template = $templates[$context])
                    <div id="daytidy-notification-context-{{ esc_attr($context) }}"
                         class="daytidy-vertical-tab-contents {{ $loop->first ? 'daytidy-is-active' : '' }} {{ \DayTidy\Html::get_daytidy_class('vertical-tab-contents', 'admin') }}"
                         @if ($show_recipient_tabs)
                             role="tabpanel"
                             aria-labelledby="daytidy-notification-tab-{{ esc_attr($context) }}"
                             aria-hidden="{{ $loop->first ? 'false' : 'true' }}"
                         @endif>

                        <div class="daytidy-notification-context-header">
                            <div class="daytidy-vertical-tab-intro {{ \DayTidy\Html::get_daytidy_class('vertical-tab-intro', 'admin') }}">
                                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--lg', 'admin') }}">{{ esc_html($details['label']) }}</h3>
                                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm', 'admin') }}">{{ esc_html($details['description']) }}</p>
                            </div>
                            <label class="daytidy-notification-active"
                                   for="daytidy-notification-active-{{ esc_attr(sanitize_key($context)) }}">
                                <span class="{{ \DayTidy\Html::get_daytidy_class('switch', 'admin') }}">
                                    <input type="checkbox"
                                           class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox"
                                           id="daytidy-notification-active-{!! esc_attr(sanitize_key($context)) !!}"
                                           name="daytidy[templates][{!! esc_attr($context) !!}][active]"
                                           value="1"
                                           {{ !empty($template['active']) ? 'checked' : '' }}
                                           {{ $context === $required_recipient ? 'disabled' : '' }}>
                                    <span class="{{ \DayTidy\Html::get_daytidy_class('slider', 'admin') }}" aria-hidden="true"></span>
                                </span>
                                <span class="daytidy-notification-active-label">{{ $context === $required_recipient ? esc_html__('Required', 'daytidy') : esc_html__('Active', 'daytidy') }}</span>
                            </label>
                        </div>

                        {!! \Webilia\UI\Notice::render([
                            'tone' => 'info',
                            'class' => 'daytidy-notification-active-alert ' . (!empty($template['active']) ? 'daytidy-is-hidden' : ''),
                            'message' => __('Activate this recipient to edit its message fields.', 'daytidy'),
                        ]) !!}

                        <div class="daytidy-notification-active-options {{ empty($template['active']) ? 'daytidy-is-hidden' : '' }}">
                        @if ($context === \DayTidy\Modules\Notifications\Registry::CONTEXT_CUSTOM)
                            <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                {!! $metabox->picker('daytidy[templates][' . esc_attr($context) . '][to]', $template['to'], true) !!}
                            </div>
                        @endif

                        <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label for="daytidy-notification-{{ esc_attr($context) }}-subject" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">
                                {{ esc_html__('Subject', 'daytidy') }}
                            </label>
                            <input type="text"
                                   id="daytidy-notification-{!! esc_attr($context) !!}-subject"
                                   name="daytidy[templates][{!! esc_attr($context) !!}][subject]"
                                   class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input widefat"
                                   value="{!! esc_attr($template['subject']) !!}">
                        </div>

                        <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}" for="daytidy_notification_{{ esc_attr($context) }}_content">{{ esc_html__('Content', 'daytidy') }}</label>
                            @if (\DayTidy\Modules\Notifications\Registry::isGuestVerification($trigger))
                                <p class="description">{{ esc_html__('Use {guest_verification_code} to place the one-time code in the email content.', 'daytidy') }}</p>
                            @endif
                            @if ($trigger === \DayTidy\Modules\Notifications\Registry::TRIGGER_GUEST_BOOKING_VERIFICATION_CODE)
                                <p class="description">{{ esc_html__('This email is sent before the booking is created. Use site and recipient placeholders.', 'daytidy') }}</p>
                            @endif
                            <?php
                                wp_editor($template['content'], 'daytidy_notification_' . $context . '_content', [
                                    'textarea_name' => 'daytidy[templates][' . $context . '][content]',
                                    'textarea_rows' => 12,
                                    'editor_height' => 260,
                                    'default_editor' => 'tinymce',
                                ]);
                            ?>
                        </div>

                        <div class="daytidy-notification-collection-fields">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug screen-reader-text">{{ esc_html__('Collection Item Templates', 'daytidy') }}</h4>
                            @foreach ($metabox->collectionLabels() as $collection => $label)
                                <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                    <label for="daytidy-notification-{{ esc_attr($context) }}-{{ esc_attr($collection) }}" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">
                                        {{ esc_html($label) }}
                                    </label>
                                    <textarea id="daytidy-notification-{!! esc_attr($context) !!}-{!! esc_attr($collection) !!}"
                                              name="daytidy[templates][{!! esc_attr($context) !!}][collections][{!! esc_attr($collection) !!}]"
                                              class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-textarea daytidy-textarea widefat"
                                              rows="1">{!! esc_textarea($metabox->collectionTemplateValue($template, $collection)) !!}</textarea>
                                </div>
                            @endforeach
                        </div>

                        @if ($allow_extra_recipients)
                        <div class="daytidy-notification-recipient-options">
                            <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                {!! $metabox->recipientModal(esc_html__('CC', 'daytidy'), 'daytidy[templates][' . esc_attr($context) . '][cc]', $template['cc'], 'daytidy[templates][' . esc_attr($context) . '][cc_enabled]', !empty($template['cc_enabled'])) !!}
                            </div>

                            <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                {!! $metabox->recipientModal(esc_html__('BCC', 'daytidy'), 'daytidy[templates][' . esc_attr($context) . '][bcc]', $template['bcc'], 'daytidy[templates][' . esc_attr($context) . '][bcc_enabled]', !empty($template['bcc_enabled'])) !!}
                            </div>
                        </div>
                        @endif

                        <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} wui-choice daytidy-notification-checkbox">
                                <input type="hidden" name="daytidy[templates][{!! esc_attr($context) !!}][attach_ical]" value="0">
                                <input type="checkbox" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} daytidy-checkbox"
                                       name="daytidy[templates][{!! esc_attr($context) !!}][attach_ical]"
                                       value="1"
                                       {{ !empty($template['attach_ical']) ? 'checked' : '' }}>
                                <span class="daytidy-notification-ical-label">{{ esc_html__('Attach iCal', 'daytidy') }}</span>
                            </label>
                        </div>

                        <div class="daytidy-notification-field {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug screen-reader-text">{{ esc_html__('Attachments', 'daytidy') }}</h4>
                            {!! $metabox->attachments('daytidy[templates][' . esc_attr($context) . '][attachments]', $template['attachments']) !!}
                        </div>

                        <div class="daytidy-notification-test-send"
                             data-action="daytidy-test-notification"
                             data-nonce="{{ esc_attr(wp_create_nonce('daytidy-test-notification')) }}"
                             data-context="{{ esc_attr($context) }}">
                            <h4 class="{{ \DayTidy\Html::get_daytidy_class('title--sm', 'admin') }} daytidy-leading-snug">{{ esc_html__('Test Send', 'daytidy') }}</h4>
                            <div class="daytidy-notification-test-grid {{ \DayTidy\Html::get_daytidy_class('fields-gap', 'admin') }}">
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-notification-test-booking">{{ esc_html__('Booking', 'daytidy') }}</label>
                                <select id="daytidy-notification-test-booking" class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-select daytidy-select daytidy-notification-test-booking">
                                    @if (\DayTidy\Modules\Notifications\Registry::isGuestVerification($trigger))
                                        <option value="0">{{ esc_html__('Sample verification email', 'daytidy') }}</option>
                                    @endif
                                    @foreach ($bookings as $booking_id => $booking_title)
                                        <option value="{!! esc_attr($booking_id) !!}">{!! esc_html($booking_title) !!}</option>
                                    @endforeach
                                </select>
                                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }} screen-reader-text" for="daytidy-notification-test-email">{{ esc_html__('Test email address', 'daytidy') }}</label>
                                <input type="email"
                                       id="daytidy-notification-test-email"
                                       class="{{ \DayTidy\Html::get_daytidy_class('fields', 'admin') }} wui-input daytidy-input daytidy-notification-test-email"
                                       placeholder="{!! esc_attr__('name@example.com', 'daytidy') !!}">
                                <button type="button" class="wui-button daytidy-button daytidy-notification-test-button">
                                    {{ esc_html__('Send Test', 'daytidy') }}
                                </button>
                            </div>
                            <div class="daytidy-notification-test-message"></div>
                        </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
