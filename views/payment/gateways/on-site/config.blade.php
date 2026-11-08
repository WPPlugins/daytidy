<?php defined('ABSPATH') || exit; ?>

@extends('payment.layouts.config')

@section('notice')
{!! \Webilia\UI\Notice::render(['tone' => 'info', 'message_html' => wp_kses_post('<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('The On-Site Payment gateway allows customers to complete their payments in person at your physical location.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('This option is ideal for offerings that require face-to-face transactions, such as paid options, in-person classes, tours, or scheduled appointments.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('Customers can reserve their orders online and pay when they arrive, ensuring a seamless and secure transaction process.', 'daytidy') . '</p>')]) !!}
@endsection
