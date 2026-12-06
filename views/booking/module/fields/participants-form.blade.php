<?php defined('ABSPATH') || exit; ?>

@if (count($fields))
<div class="daytidy-booking-field-participants-form daytidy-form-stack">
    @foreach ($booking->getRawParticipants() as $participant_id => $participant)
        @php($option = \DayTidy\OfferingOptions\OfferingOption::getById($booking->getOffering(), $participant['option_id']))
        <div class="daytidy-booking-participant-option-info daytidy-flex">
            <h4 class="{{\DayTidy\Html::get_daytidy_class('title--lg', 'fe')}}">{{ sprintf(__('Participant #%s - %s', 'daytidy'), $loop->iteration, $option->title()) }}</h4>
            <span class="{{\DayTidy\Html::get_daytidy_class('title--md', 'fe')}}">{{ $price->setAmount($option->price())->render() }}</span>
        </div>
        <input type="hidden" name="daytidy[participants][{{ $participant_id }}][option_id]" value="{!! esc_attr($participant['option_id']) !!}">

        {!! (new \DayTidy\Forms\Builder())->build([
            'context' => 'fe',
            'name' => 'daytidy[participants]['.$participant_id.']',
            'id' => 'daytidy-booking-participants-' . $booking->getId() . '-' . $participant_id,
            'fields' => $fields,
            'errors' => $errors && is_array($errors) && isset($errors[$participant_id]) ? $errors[$participant_id] : [],
            'values' => $request && isset($request->participants[$participant_id])
                ? $request->participants[$participant_id]
                : []
        ]) !!}
    @endforeach
</div>
@endif
