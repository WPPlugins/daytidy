<?php defined('ABSPATH') || exit; ?>

@extends('payment.layouts.config', ['status' => 1])

@section('notice')
{!! \Webilia\UI\Notice::render(['tone' => 'info', 'message_html' => wp_kses_post('<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('The Free Gateway allows customers to complete their bookings without any payment required.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('This option is ideal for no-cost offerings, such as free options, workshops, or community events.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('Customers can reserve their bookings online without needing to go through a payment process, ensuring a quick and hassle-free reservation experience.', 'daytidy') . '</p>')]) !!}
@endsection
