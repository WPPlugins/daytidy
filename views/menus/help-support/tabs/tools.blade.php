<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-help-tools">
    <div class="daytidy-help-tool-list">
        <section class="daytidy-help-section daytidy-help-tool daytidy-help-tool--summary">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{!! esc_html__('Copy Site Summary', 'daytidy') !!}</h2>
            {!! \DayTidy\Form::copyableTextarea([
                'value' => $site_summary,
                'class' => 'daytidy-debug-info-copy',
                'copy_label' => esc_html__('Copy site summary', 'daytidy'),
                'rows' => 6,
            ]) !!}
        </section>
        <section class="daytidy-help-section daytidy-help-tool daytidy-help-tool--diagnostics">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{!! esc_html__('Copy Debug Info', 'daytidy') !!}</h2>
            {!! \DayTidy\Form::copyableTextarea([
                'value' => $debug_info,
                'class' => 'daytidy-debug-info-copy',
                'copy_label' => esc_html__('Copy debug info', 'daytidy'),
                'rows' => 12,
            ]) !!}
        </section>
        <section class="daytidy-help-section daytidy-help-tool">
            <h2 class="{{ \DayTidy\Html::get_daytidy_class('title--sm') }} daytidy-leading-snug">{!! esc_html__('Open Support Resources', 'daytidy') !!}</h2>
            <div class="wui-inline daytidy-cluster-sm">
                <a class="wui-button daytidy-button wui-button--neutral daytidy-button--neutral" href="{!! esc_url($links['documentation']) !!}" target="_blank" rel="noopener noreferrer"><span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-admin-icon wui-icon--link-square"></span></span>{!! esc_html__('Documentation', 'daytidy') !!}</a>
                <a class="wui-button daytidy-button wui-button--neutral daytidy-button--neutral" href="{!! esc_url($links['support']) !!}" target="_blank" rel="noopener noreferrer"><span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-admin-icon wui-icon--link-square"></span></span>{!! esc_html__('Support', 'daytidy') !!}</a>
                <a class="wui-button daytidy-button wui-button--neutral daytidy-button--neutral" href="{!! esc_url(admin_url('admin.php?page=daytidy-help-support&tab=system-status')) !!}"><span class="wui daytidy-icon-scope" aria-hidden="true"><span class="wui-icon daytidy-admin-icon wui-icon--link-square"></span></span>{!! esc_html__('System Status', 'daytidy') !!}</a>
            </div>
        </section>
    </div>
</div>
