{{-- Podziękowanie po złożeniu zamówienia (Http\Controllers\Storefront\CheckoutController::thanks): numer, e-mail
z potwierdzeniem, szczegóły zamówienia i odnośnik do zamówień w koncie (klient zalogowany) albo do założenia konta
(gość), stan płatności z przyciskiem płatności (etap 7). $order (Models\Order z `items`), $customer
(?Models\ShopAccount), $payUrl (?string), $invoiceUrl (?string — podpisany PDF faktury, etap 9). --}}
@extends('shop::layouts.storefront')

@section('title', text('shop::checkout.thanks_title'))

@section('content')
    <div class="sh-wrap flex flex-col gap-6 py-10">
        <x-shop::messages />
        <div class="flex flex-col gap-2 rounded-2xl bg-brand-50 p-8">
            <h1 class="m-0 flex items-center gap-2 text-[30px] font-extrabold tracking-tight"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Success" class="sh-icon text-brand-600" />{{ text('shop::checkout.thanks_title') }}</h1>
            <p class="m-0 text-[15px] text-ink-700">{{ text('shop::checkout.thanks_lead', ['number' => $order->number, 'email' => $order->email]) }}</p>
            @include('shop::storefront.order-payment', ['order' => $order, 'payUrl' => $payUrl])
            <div class="mt-2 flex flex-wrap gap-3">
                @if ($customer !== null)
                    <x-shop::button :href="route(\Simplysmart\Shop\Http\Controllers\Account\OrderController::SHOW, ['order' => $order->token])">{{ text('shop::orders.open') }}</x-shop::button>
                @else
                    <x-shop::button :href="route('shop.register')">{{ text('shop::checkout.create_account') }}</x-shop::button>
                @endif
                @if ($invoiceUrl !== null)
                    <x-shop::button variant="secondary" :href="$invoiceUrl">{{ text('shop::orders.invoice') }}</x-shop::button>
                @endif
                <x-shop::button variant="secondary" :href="route(\Simplysmart\Shop\Http\Controllers\Storefront\PageController::HOME)">{{ text('shop::cart.continue') }}</x-shop::button>
            </div>
        </div>
        @include('shop::storefront.order-details', ['order' => $order])
    </div>
@endsection
