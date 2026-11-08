<?php defined('ABSPATH') || exit; ?>

<div class="wui-card daytidy-module {{ \DayTidy\Html::get_daytidy_class('fields-gap') }} {{ $module->featured ? 'daytidy-module-featured' : '' }}">
    <div class="daytidy-module-row daytidy-module-row-top {{ \DayTidy\Html::get_daytidy_class('fields-gap') }}">
        <div class="daytidy-module-summary">
            <span class="daytidy-module-category">{{ $module->cat() }}</span>
            @if ($module->key === 'offering/core')
                <span class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ $module->name() }}</span>
            @else
                <label for="daytidy_modules_{{ $module->key }}" class="{{ \DayTidy\Html::get_daytidy_class('fields-label', 'admin') }}">{{ $module->name() }}</label>
            @endif
        </div>
        @if ($module->key === 'offering/core')
            <input type="hidden" name="daytidy[{{ $module->key }}]" id="daytidy_modules_{{ $module->key }}" value="1">
        @else
            <div class="daytidy-module-actions">
                {!! \DayTidy\Form::switcher([
                    'name' => 'daytidy['.$module->key.']',
                    'id' => 'daytidy_modules_'.$module->key,
                    'value' => $module->enabled($config),
                ]) !!}
            </div>
        @endif
    </div>

    @if ($module->description())
    <div class="daytidy-module-row daytidy-module-row-bottom">
        <div class="daytidy-module-description-wrapper">
            <p class="{{ \DayTidy\Html::get_daytidy_class('description--sm-relaxed') }}">{{ $module->description() }}</p>
        </div>
        @if ($option_form && $module->enabled($config))
        <div class="daytidy-module-actions daytidy-module-option-form-icon-wrapper">
            <button type="button"
                    class="wui-button--tertiary wui-button wui-button--icon"
                    data-wui-modal-open="#daytidy_modules_{{ str_replace('/', '_', $module->key) }}_option_form"
                    aria-controls="daytidy_modules_{{ str_replace('/', '_', $module->key) }}_option_form"
                    aria-haspopup="dialog"
                    aria-expanded="false"
                    aria-label="{{ esc_attr(sprintf(__('Open %s settings', 'daytidy'), $module->name())) }}"
                    title="{{ esc_attr(sprintf(__('Open %s settings', 'daytidy'), $module->name())) }}">
                <span class="wui daytidy-icon-scope"><span class="wui-icon {{ \DayTidy\Html::get_daytidy_class('icon') }} wui-icon--settings" aria-hidden="true"></span></span>
            </button>
        </div>
        @endif
    </div>
    @endif
</div>
