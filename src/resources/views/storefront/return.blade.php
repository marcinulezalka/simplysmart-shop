{{-- Zwrot dla gościa (Http\Controllers\Storefront\ReturnController::create, podpisany adres z e-maila): formularz
zwrotu zamówienia. $order, $returnable, $reasons, $deadline, $action. --}}
@extends('shop::layouts.storefront')

@section('title', text('shop::returns.title', ['number' => $order->number]))

@section('content')
    <div class="sh-wrap flex max-w-3xl flex-col gap-6 py-10">
        <h1 class="m-0 text-[34px] font-extrabold tracking-tight">{{ text('shop::returns.title', ['number' => $order->number]) }}</h1>
        <p class="m-0 text-[15px] text-ink-500">{{ text('shop::returns.lead') }}</p>
        @include('shop::returns.form')
    </div>
@endsection
