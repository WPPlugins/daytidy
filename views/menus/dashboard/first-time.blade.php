<?php
defined('ABSPATH') || exit;

/** @var array<string, bool> $capabilities */
?>

<div class="daytidy-dashboard-intro">
    <span class="daytidy-dashboard-eyebrow">{{ esc_html__('Welcome to DayTidy', 'daytidy') }}</span>
    <h1 class="{{ \DayTidy\Html::get_daytidy_class('title--xl') }}">{{ esc_html__('Dashboard', 'daytidy') }}</h1>
    <p class="{{ \DayTidy\Html::get_daytidy_class('description--md') }}">{{ esc_html__('A clear starting point for managing your bookings.', 'daytidy') }}</p>
</div>

<section class="wui-card daytidy-dashboard-get-started" aria-labelledby="daytidy-dashboard-get-started-title">
    <div class="daytidy-dashboard-get-started-copy">
        <div class="{{ \DayTidy\Html::get_daytidy_class('section') }}">
            <span class="daytidy-dashboard-eyebrow">{{ esc_html__('Get started', 'daytidy') }}</span>
            <h2 id="daytidy-dashboard-get-started-title" class="daytidy-heading-1 {{ \DayTidy\Html::get_daytidy_class('heading-1') }}">{{ esc_html__('Make your first booking experience effortless.', 'daytidy') }}</h2>
        </div>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--md-relaxed') }}">{{ esc_html__('Create an offering, choose how customers book, and publish a booking experience on your website. Your activity overview will grow as bookings arrive.', 'daytidy') }}</p>
        <div class="daytidy-dashboard-get-started-actions">
            <a class="wui-button daytidy-button" href="{{ esc_url(admin_url('admin.php?page=' . \DayTidy\Menu\Menus\Onboarding::PAGE)) }}">{{ esc_html__('Open Setup Wizard', 'daytidy') }}</a>
            <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary" href="{{ esc_url(admin_url('post-new.php?post_type=' . \DayTidy\Posts\Offering::PT)) }}">{{ esc_html__('New Offering', 'daytidy') }}</a>
        </div>
    </div>
    <img class="daytidy-dashboard-calendar-art" src="{{ esc_url(\DayTidy\Plugin\Profile::getInstance()->url() . '/assets/img/calendar-Illustration.svg') }}" alt="{{ esc_attr__('Calendar with a completed booking', 'daytidy') }}" width="340" height="312">
</section>

<section class="daytidy-dashboard-setup" aria-labelledby="daytidy-dashboard-setup-title">
    <h2 id="daytidy-dashboard-setup-title" class="{{ \DayTidy\Html::get_daytidy_class('title--lg') }} daytidy-font-bold daytidy-leading-22">{{ esc_html__('Three ways to get started', 'daytidy') }}</h2>
    <div class="daytidy-dashboard-setup-grid">
        <article class="wui-card daytidy-setup-action-card {{ \DayTidy\Html::get_daytidy_class('setup-action-card') }}">
            <span class="wui daytidy-icon-scope daytidy-setup-action-card__icon"><span class="wui-icon daytidy-admin-icon wui-icon--add-plus" aria-hidden="true"></span></span>
            <h3 class="daytidy-heading-4 daytidy-setup-action-card__title {{ \DayTidy\Html::get_daytidy_class(['heading-4', 'setup-action-card__title']) }}">{{ esc_html__('Create an offering', 'daytidy') }}</h3>
            <p class="daytidy-body-sm daytidy-setup-action-card__description {{ \DayTidy\Html::get_daytidy_class(['body-sm', 'setup-action-card__description']) }}">{{ esc_html__('Set up an event, appointment, or class using the existing offering editor.', 'daytidy') }}</p>
            <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary daytidy-setup-action-card__button" href="{{ esc_url(admin_url('post-new.php?post_type=' . \DayTidy\Posts\Offering::PT)) }}">{{ esc_html__('New Offering', 'daytidy') }}</a>
        </article>

        @if ($capabilities['manage_views'])
            <article class="wui-card daytidy-setup-action-card {{ \DayTidy\Html::get_daytidy_class('setup-action-card') }}">
                <span class="wui daytidy-icon-scope daytidy-setup-action-card__icon"><span class="wui-icon daytidy-admin-icon wui-icon--eye" aria-hidden="true"></span></span>
                <h3 class="daytidy-heading-4 daytidy-setup-action-card__title {{ \DayTidy\Html::get_daytidy_class(['heading-4', 'setup-action-card__title']) }}">{{ esc_html__('Create a booking view', 'daytidy') }}</h3>
                <p class="daytidy-body-sm daytidy-setup-action-card__description {{ \DayTidy\Html::get_daytidy_class(['body-sm', 'setup-action-card__description']) }}">{{ esc_html__('Choose how visitors discover and select available booking experiences.', 'daytidy') }}</p>
                <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary daytidy-setup-action-card__button" href="{{ esc_url(admin_url('post-new.php?post_type=' . \DayTidy\Posts\View::PT)) }}">{{ esc_html__('New View', 'daytidy') }}</a>
            </article>
        @endif

        @if ($capabilities['manage_settings'])
            <article class="wui-card daytidy-setup-action-card {{ \DayTidy\Html::get_daytidy_class('setup-action-card') }}">
                <span class="wui daytidy-icon-scope daytidy-setup-action-card__icon"><span class="wui-icon daytidy-admin-icon wui-icon--settings" aria-hidden="true"></span></span>
                <h3 class="daytidy-heading-4 daytidy-setup-action-card__title {{ \DayTidy\Html::get_daytidy_class(['heading-4', 'setup-action-card__title']) }}">{{ esc_html__('Configure booking options', 'daytidy') }}</h3>
                <p class="daytidy-body-sm daytidy-setup-action-card__description {{ \DayTidy\Html::get_daytidy_class(['body-sm', 'setup-action-card__description']) }}">{{ esc_html__('Review confirmation, registration, and existing booking preferences.', 'daytidy') }}</p>
                <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary daytidy-setup-action-card__button" href="{{ esc_url(admin_url('admin.php?page=daytidy-settings')) }}">{{ esc_html__('Open Settings', 'daytidy') }}</a>
            </article>
        @endif
    </div>
</section>

<aside class="wui-card daytidy-dashboard-help">
    <span class="daytidy-dashboard-help__icon" aria-hidden="true">i</span>
    <div>
        <strong class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-font-bold">{{ esc_html__('Help is close by', 'daytidy') }}</strong>
        <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-tight') }}">{{ esc_html__('Explore documentation and get support when you need it.', 'daytidy') }}</p>
    </div>
    <a class="wui-button wui-button--secondary daytidy-button daytidy-button--secondary" href="{{ esc_url(admin_url('admin.php?page=' . \DayTidy\Menu\Menus\HelpSupport::PAGE)) }}">{{ esc_html__('Read Documentation', 'daytidy') }}</a>
</aside>
