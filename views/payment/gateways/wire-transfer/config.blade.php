<?php defined('ABSPATH') || exit; ?>

@extends('payment.layouts.config')

@section('notice')
{!! \Webilia\UI\Notice::render(['tone' => 'info', 'message_html' => wp_kses_post('<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('The Wire Transfer gateway allows customers to make payments directly from their bank account to yours via bank transfer.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('This option is ideal for large transactions or for customers who prefer not to use credit cards or online payment methods.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('You can use the comment field or email notifications to provide users with detailed instructions on how to complete the transfer.', 'daytidy') . '</p>' . '<p class="' . \DayTidy\Html::get_daytidy_class('description--sm-relaxed') . '">' . esc_html__('Once the payment is received, you can manually process and complete the order.', 'daytidy') . '</p>')]) !!}
@endsection
