<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-onboarding-layout">
<form id="daytidy-offering-wizard-form" novalidate class="daytidy-onboarding-wizard" data-daytidy-onboarding-wizard data-action="daytidy-onboarding-complete" data-nonce="{{ esc_attr($nonce) }}">
    <div class="daytidy-onboarding-message" data-daytidy-onboarding-message role="status" aria-live="polite"></div>

    <div class="daytidy-onboarding-progress-row">
        <ol class="daytidy-onboarding-progress daytidy-stepper {{ \DayTidy\Html::get_daytidy_class('stepper') }}" aria-label="{{ esc_attr__('Offering Wizard progress', 'daytidy') }}">
            <li class="daytidy-is-active" data-daytidy-onboarding-progress="1" aria-current="step"><span class="daytidy-stepper-complete-icon {{ \DayTidy\Html::get_daytidy_class('stepper-complete-icon') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle"></span></span></span>{{ esc_html__('Use case', 'daytidy') }}</li>
            <li data-daytidy-onboarding-progress="2"><span class="daytidy-stepper-complete-icon {{ \DayTidy\Html::get_daytidy_class('stepper-complete-icon') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle"></span></span></span>{{ esc_html__('Offering', 'daytidy') }}</li>
            <li data-daytidy-onboarding-progress="3"><span class="daytidy-stepper-complete-icon {{ \DayTidy\Html::get_daytidy_class('stepper-complete-icon') }}" aria-hidden="true"><span class="wui daytidy-icon-scope"><span class="wui-icon daytidy-admin-icon wui-icon--checkmark-circle"></span></span></span>{{ esc_html__('Publish', 'daytidy') }}</li>
        </ol>
    </div>

    <div class="daytidy-onboarding-card wui-card">
    <section class="daytidy-onboarding-step" data-daytidy-onboarding-step="1">
        <div class="daytidy-onboarding-step-header wui-stack daytidy-stack-sm">
            <h2 tabindex="-1" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Choose a booking use case', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Select the preset that best matches your business. You can adjust all settings after creating the offering.', 'daytidy') }}</p>
        </div>

        <div class="daytidy-onboarding-use-cases">
            @foreach ($cards as $type => $preset)
                @php($labels = is_array($preset['labels'] ?? null) ? $preset['labels'] : [])
                @php($resources = is_array($preset['resources'] ?? null) ? $preset['resources'] : [])
                <label class="{{ \DayTidy\Html::get_daytidy_class(['fields-label', 'choice-card']) }} daytidy-onboarding-use-case daytidy-choice-card">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}"
                        type="radio"
                        name="daytidy[use_case]"
                        value="{!! esc_attr($type) !!}"
                        data-daytidy-onboarding-use-case
                        {{ $loop->first ? 'autofocus' : '' }}
                        data-title="{!! esc_attr($preset['label'] ?? $type) !!}"
                        data-option="{!! esc_attr($labels['option'] ?? esc_html__('Standard', 'daytidy')) !!}"
                        data-option-label="{!! esc_attr(in_array($type, [\DayTidy\Data\OfferingTypes::EVENT, \DayTidy\Data\OfferingTypes::TOUR], true) ? __('First ticket option', 'daytidy') : __('First option', 'daytidy')) !!}"
                        data-resource="{!! esc_attr($resources['label'] ?? esc_html__('Provider', 'daytidy')) !!}"
                        data-resource-enabled="{{ !empty($resources['enabled']) ? '1' : '0' }}"
                        data-resource-managed="{{ !empty($preset['resource_managed']) ? '1' : '0' }}"
                        data-duration-minutes="{!! esc_attr((string) ($preset['duration_minutes'] ?? 60)) !!}"
                        data-default-start-days="{!! esc_attr((string) ($preset['default_start_days'] ?? 7)) !!}"
                        {{ $loop->first ? 'checked' : '' }}
                    >
                    <span class="daytidy-onboarding-use-case-body daytidy-choice-card-body {{ \DayTidy\Html::get_daytidy_class('choice-card-body') }}">
                        <span class="daytidy-onboarding-use-case-title daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('choice-card-title') }}">{{ esc_html($preset['label'] ?? $type) }}</span>
                        <span class="daytidy-onboarding-use-case-description daytidy-choice-card-description {{ \DayTidy\Html::get_daytidy_class('choice-card-description') }}">{{ esc_html($preset['description'] ?? '') }}</span>
                    </span>
                </label>
            @endforeach
        </div>
    </section>

    <section class="daytidy-onboarding-step daytidy-is-hidden" data-daytidy-onboarding-step="2">
        <div class="daytidy-onboarding-step-header wui-stack daytidy-stack-sm">
            <h2 tabindex="-1" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Configure your offering', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set the basic details. You can refine everything in the offering editor afterwards.', 'daytidy') }}</p>
        </div>

        <div class="daytidy-onboarding-form-grid">
            <div class="daytidy-field-row daytidy-onboarding-field-wide {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-offering-title">{{ esc_html__('Offering title', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input type="text" id="daytidy-onboarding-offering-title" name="daytidy[offering_title]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" placeholder="{!! esc_attr__('My Event', 'daytidy') !!}" required data-daytidy-onboarding-title>
                </div>
            </div>
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-option-title" data-daytidy-onboarding-option-label>{{ esc_html__('First ticket option', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input type="text" id="daytidy-onboarding-option-title" name="daytidy[option_title]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" placeholder="{!! esc_attr__('Ticket', 'daytidy') !!}" required data-daytidy-onboarding-option>
                </div>
            </div>
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-duration">{{ esc_html__('Duration (minutes)', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="number" id="daytidy-onboarding-duration" name="daytidy[duration_minutes]" value="60" min="15" step="15" required>
                </div>
            </div>
            <fieldset class="daytidy-field-row daytidy-onboarding-field-wide daytidy-onboarding-weekdays-field">
                <legend class="daytidy-field-label">{{ esc_html__('Available days', 'daytidy') }}</legend>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <div class="daytidy-onboarding-weekdays">
                        @foreach (['MO' => __('Mon', 'daytidy'), 'TU' => __('Tue', 'daytidy'), 'WE' => __('Wed', 'daytidy'), 'TH' => __('Thu', 'daytidy'), 'FR' => __('Fri', 'daytidy'), 'SA' => __('Sat', 'daytidy'), 'SU' => __('Sun', 'daytidy')] as $weekday => $label)
                            <label class="{{ \DayTidy\Html::get_daytidy_class(['fields-label', 'day-pill']) }} daytidy-day-pill">
                                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" type="checkbox" name="daytidy[weekdays][]" value="{!! esc_attr($weekday) !!}" {{ in_array($weekday, ['MO', 'TU', 'WE', 'TH', 'FR'], true) ? 'checked' : '' }}>
                                <span class="daytidy-onboarding-option-label">{{ esc_html($label) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </fieldset>
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-payment">{{ esc_html__('Payment', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <select id="daytidy-onboarding-payment" name="daytidy[payment_mode]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" data-daytidy-onboarding-payment>
                        <option value="none">{!! esc_html__('No payment', 'daytidy') !!}</option>
                        <option value="offline">{!! esc_html__('Offline/manual payment', 'daytidy') !!}</option>
                    </select>
                </div>
            </div>
            <div class="daytidy-field-row daytidy-onboarding-price {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} daytidy-is-hidden" data-daytidy-onboarding-price-row>
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-price">{{ esc_html__('Option price', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input type="number" id="daytidy-onboarding-price" name="daytidy[price]" value="25" min="0" step="0.01" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" data-daytidy-onboarding-price>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('This is the price for the first option. Existing manual gateway settings are preserved.', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-onboarding-form-section-title daytidy-onboarding-field-wide">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Schedule details', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Set when this offering first becomes available.', 'daytidy') }}</p>
            </div>
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-start-date">{{ esc_html__('Start date', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="date" dir="ltr" id="daytidy-onboarding-start-date" name="daytidy[start_date]" required>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('For recurring presets, this is the first date availability starts.', 'daytidy') }}</p>
                </div>
            </div>
            <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-start-time">{{ esc_html__('Start time', 'daytidy') }}</label>
                <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="time" dir="ltr" id="daytidy-onboarding-start-time" name="daytidy[start_time]" value="10:00" required>
                    <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('The default time for the first session or available day.', 'daytidy') }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="daytidy-onboarding-step daytidy-is-hidden" data-daytidy-onboarding-step="3">
        <div class="daytidy-onboarding-step-header wui-stack daytidy-stack-sm">
            <h2 tabindex="-1" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}">{{ esc_html__('Publish your booking page', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Choose how DayTidy creates the public booking page for this offering.', 'daytidy') }}</p>
        </div>

        <div class="daytidy-onboarding-page-options">
            <label class="{{ \DayTidy\Html::get_daytidy_class(['fields-label', 'choice-card']) }} daytidy-onboarding-page-choice daytidy-choice-card">
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" type="radio" name="daytidy[page_mode]" value="create" checked data-daytidy-onboarding-page-mode>
                <span class="daytidy-choice-card-body {{ \DayTidy\Html::get_daytidy_class('choice-card-body') }}">
                    <span class="daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('choice-card-title') }}">{{ esc_html__('Create a new WordPress page', 'daytidy') }}</span>
                    <span class="daytidy-choice-card-description {{ \DayTidy\Html::get_daytidy_class('choice-card-description') }}">{{ esc_html__('DayTidy creates and publishes a page automatically.', 'daytidy') }}</span>
                </span>
            </label>
            <div class="daytidy-onboarding-existing-page">
                <label class="{{ \DayTidy\Html::get_daytidy_class(['fields-label', 'choice-card']) }} daytidy-onboarding-page-choice daytidy-choice-card">
                    <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" type="radio" name="daytidy[page_mode]" value="existing" data-daytidy-onboarding-page-mode>
                    <span class="daytidy-choice-card-body {{ \DayTidy\Html::get_daytidy_class('choice-card-body') }}">
                        <span class="daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('choice-card-title') }}">{{ esc_html__('Use an existing page', 'daytidy') }}</span>
                        <span class="daytidy-choice-card-description {{ \DayTidy\Html::get_daytidy_class('choice-card-description') }}">{{ esc_html__('Add the DayTidy shortcode to a page you already have.', 'daytidy') }}</span>
                    </span>
                </label>
                <div class="daytidy-onboarding-page-picker {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} daytidy-is-hidden" data-daytidy-onboarding-page-row>
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-page-id">{{ esc_html__('Existing page', 'daytidy') }}</label>
                    <select class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-select daytidy-select" id="daytidy-onboarding-page-id" name="daytidy[page_id]" data-daytidy-onboarding-page-select>
                        <option value="">{!! esc_html__('Select a page', 'daytidy') !!}</option>
                        @foreach ($pages as $page)
                            <option value="{!! esc_attr($page->ID) !!}">{!! esc_html($page->post_title ?: sprintf(__('Page #%d', 'daytidy'), $page->ID)) !!}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <label class="{{ \DayTidy\Html::get_daytidy_class(['fields-label', 'choice-card']) }} daytidy-onboarding-page-choice daytidy-choice-card">
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" type="radio" name="daytidy[page_mode]" value="later" data-daytidy-onboarding-page-mode>
                <span class="daytidy-choice-card-body {{ \DayTidy\Html::get_daytidy_class('choice-card-body') }}">
                    <span class="daytidy-choice-card-title {{ \DayTidy\Html::get_daytidy_class('choice-card-title') }}">{{ esc_html__('I will set up the page later', 'daytidy') }}</span>
                    <span class="daytidy-choice-card-description {{ \DayTidy\Html::get_daytidy_class('choice-card-description') }}">{{ esc_html__('Skip this step and configure the page manually.', 'daytidy') }}</span>
                </span>
            </label>
        </div>
        <div class="daytidy-onboarding-resource daytidy-is-hidden" data-daytidy-onboarding-resource-row>
            <div class="daytidy-onboarding-form-section-title">
                <h3 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }}">{{ esc_html__('Resource or staff', 'daytidy') }}</h3>
                <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}">{{ esc_html__('Add the person or resource customers will book.', 'daytidy') }}</p>
            </div>
            <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }} wui-choice daytidy-onboarding-choice">
                <input type="hidden" name="daytidy[create_resource]" value="0">
                <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }}" type="checkbox" name="daytidy[create_resource]" value="1" data-daytidy-onboarding-resource-toggle>
                <span class="daytidy-onboarding-resource-label">{{ esc_html__('Create a bookable resource for this offering', 'daytidy') }}</span>
            </label>
            <div class="daytidy-onboarding-form-grid" data-daytidy-onboarding-resource-dependent>
                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-resource-name">{{ esc_html__('Resource name', 'daytidy') }}</label>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <input type="text" id="daytidy-onboarding-resource-name" name="daytidy[resource_name]" class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" placeholder="{!! esc_attr__('Example: Main provider', 'daytidy') !!}" data-daytidy-onboarding-resource>
                        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ esc_html__('Use this for a staff member, room, table, equipment item, or any limited bookable capacity.', 'daytidy') }}</p>
                    </div>
                </div>
                <div class="daytidy-field-row {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                    <label class="{{ \DayTidy\Html::get_daytidy_class('fields-label') }}" for="daytidy-onboarding-end-time">{{ esc_html__('Available until', 'daytidy') }}</label>
                    <div class="daytidy-field-control {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
                        <input class="{{ \DayTidy\Html::get_daytidy_class('fields') }} wui-input daytidy-input" type="time" dir="ltr" id="daytidy-onboarding-end-time" name="daytidy[end_time]" value="17:00">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="daytidy-onboarding-actions">
        <div class="daytidy-onboarding-actions-start">
            <button type="button" class="wui-button wui-button--neutral daytidy-is-hidden" data-daytidy-onboarding-prev>
                <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-admin-icon wui-icon--move-left daytidy-dir-flip"></span></span>
                {{ esc_html__('Back', 'daytidy') }}
            </button>
            <button type="button" class="wui-button wui-button--tertiary" data-wui-modal-close>{{ esc_html__('Cancel', 'daytidy') }}</button>
        </div>
        <div class="daytidy-onboarding-actions-end">
            <button type="button" class="wui-button" data-daytidy-onboarding-next data-next-offering-label="{{ esc_attr__('Next: Offering', 'daytidy') }}" data-next-publish-label="{{ esc_attr__('Next: Publish', 'daytidy') }}" data-next-label="{{ esc_attr__('Next', 'daytidy') }}">
                <span class="daytidy-onboarding-next-label" data-daytidy-onboarding-next-label>{{ esc_html__('Next: Offering', 'daytidy') }}</span>
                <span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-admin-icon wui-icon--right-arrow daytidy-dir-flip"></span></span>
            </button>
            <button type="submit" class="wui-button daytidy-is-hidden" data-daytidy-onboarding-submit>{{ esc_html__('Create offering', 'daytidy') }}</button>
        </div>
    </div>
    </div>
</form>

<section class="daytidy-onboarding-result daytidy-is-hidden" data-daytidy-onboarding-result data-later-title="{{ esc_attr__('Your offering is ready', 'daytidy') }}" data-later-description="{{ esc_attr__('Add a booking page when you are ready to publish the flow.', 'daytidy') }}">
    <div class="daytidy-onboarding-result-content wui-stack daytidy-stack-lg">
        <div class="screen-reader-text" data-daytidy-onboarding-result-message role="status" aria-live="polite"></div>
        <div class="wui-stack daytidy-stack-sm">
            <h2 tabindex="-1" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }}" data-daytidy-onboarding-result-title>{{ esc_html__('Your booking flow is ready', 'daytidy') }}</h2>
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm') }}" data-daytidy-onboarding-result-description>{{ esc_html__('Make a test booking and confirm the notification/email experience.', 'daytidy') }}</p>
        </div>
        <div class="daytidy-onboarding-result-actions">
            <a class="wui-button" href="#" data-daytidy-onboarding-result-page target="_blank" rel="noopener noreferrer">{{ esc_html__('View the booking page', 'daytidy') }}</a>
            <a class="wui-button wui-button--secondary" href="#" data-daytidy-onboarding-result-offering>{{ esc_html__('Edit the offering', 'daytidy') }}</a>
        </div>
        <a class="wui-button--tertiary wui-button" href="#" data-daytidy-onboarding-result-payments>{{ esc_html__('Review payment settings', 'daytidy') }}</a>
        <div data-daytidy-onboarding-result-warning></div>
    </div>
</section>
</div>
