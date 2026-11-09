<?php defined('ABSPATH') || exit; ?>

@extends('payment.layouts.checkout')

@section('form')
    <input type="hidden" name="daytidy[gateway]" value="{!! esc_attr($gateway->key()) !!}">
    <button type="submit" class="wui-button {{ \DayTidy\Html::get_daytidy_class('button', 'fe') }}">{{ $gateway->checkoutButtonLabel() }}</button>
@endsection
