<?php defined('ABSPATH') || exit; ?>

<div class="daytidy-seg-sessions">
    <ul class="daytidy-ul">
        @foreach ($sessions as $session)
            @php($end_label = $session->startDate('Y-m-d') === $session->endDate('Y-m-d') ? $session->endTime('g:i a') : $session->endDate('F j, Y') . ' ' . $session->endTime('g:i a'))
            <li class="daytidy-single-offering-session-item">
                @if (!empty($preview))
                    <span class="daytidy-single-offering-session-link">{{ $session->startDate('F j, Y') }} · {{ $session->startTime('g:i a') }}–{{ $end_label }}</span>
                @elseif (\DayTidy\SingleOffering\Context::current())
                    <a class="{{ \DayTidy\Html::get_daytidy_class('body-md', 'fe') }}" href="{{ $session->url() }}"><span class="daytidy-single-offering-session-date">{{ $session->startDate('l, F j, Y') }}</span><span class="{{ \DayTidy\Html::get_daytidy_class('body-sm', 'fe') }} daytidy-text-content-muted daytidy-single-offering-session-time">{{ $session->startTime('g:i a') }}–{{ $end_label }} · {{ html_entity_decode(get_the_title($offering->id()), ENT_QUOTES | ENT_HTML5, 'UTF-8') }}</span></a>
                @else
                    <a class="daytidy-single-offering-session-link" href="{{ $session->url() }}">{{ $session->startDate('F j, Y') }} · {{ $session->startTime('g:i a') }}–{{ $end_label }}</a>
                @endif
            </li>
        @endforeach
    </ul>
</div>
