{{-- Koszyk (Http\Controllers\Storefront\CartController::show; demo2: pages/koszyk): pozycje z miniaturą, ceną, zmianą
ilości i usunięciem, kod rabatowy (z powodem, gdy kod teraz nie działa), podsumowanie kwot i przejście do zamówienia.
Rezerwacja trzyma sztuki przez `shop.inventory.reservation_minutes` od ostatniej zmiany lub wizyty. $summary
(Cart\CartSummary), $changed (ilości poprawione przy tej wizycie). --}}
@extends('shop::layouts.storefront')

@php($money = \Simplysmart\Shop\Support\Money::class)
@php($cart = \Simplysmart\Shop\Http\Controllers\Storefront\CartController::class)

@section('title', text('shop::cart.title'))

@section('content')
    <div class="sh-wrap flex flex-col gap-6 py-10">
        <h1 class="m-0 text-[34px] font-extrabold tracking-tight">{{ text('shop::cart.title') }}</h1>
        <x-shop::messages :fields="['code']" />
        @if ($changed)
            <p class="m-0 flex items-center gap-2 rounded-xl bg-danger-100 px-4 py-3 text-sm font-semibold text-danger-600" role="alert"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Info" class="sh-icon text-lg" />{{ text('shop::cart.changed') }}</p>
        @endif

        @if ($summary->isEmpty())
            <div class="flex flex-col items-start gap-4 rounded-2xl bg-surface-2 p-8">
                <p class="m-0 text-[15px] text-ink-500">{{ text('shop::cart.empty') }}</p>
                <x-shop::button variant="secondary" :href="route(\Simplysmart\Shop\Http\Controllers\Storefront\PageController::HOME)">{{ text('shop::cart.continue') }}</x-shop::button>
            </div>
        @else
            <div class="grid items-start gap-8 lg:grid-cols-[1fr_360px]">
                <ul class="m-0 flex list-none flex-col divide-y divide-line-100 rounded-2xl border border-line-200 p-0 px-5">
                    @foreach ($summary->lines as $line)
                        <li class="flex flex-wrap items-center gap-4 py-5">
                            <a class="block h-20 w-16 shrink-0 overflow-hidden rounded-xl bg-surface-2" href="{{ $line->url }}" tabindex="-1" aria-hidden="true">
                                @if ($line->image !== null)
                                    <img class="h-full w-full object-cover" src="{{ $line->image }}" alt="" loading="lazy">
                                @endif
                            </a>
                            <div class="min-w-0 flex-1">
                                <a class="font-bold text-ink-900 hover:text-brand-600" href="{{ $line->url }}">{{ $line->productName }}</a>
                                @if ($line->variantName !== null)
                                    <p class="m-0 text-sm text-ink-500">{{ $line->variantName }}</p>
                                @endif
                                <p class="m-0 font-mono text-xs text-ink-400">{{ $line->variant->sku }} · {{ $money::display($line->unitPrice) }}</p>
                            </div>
                            <form class="flex items-end gap-2" method="POST" action="{{ route($cart::UPDATE, ['variant' => $line->variant->token]) }}">
                                @csrf
                                @method('PUT')
                                <div class="w-20">
                                    <x-shop::field :id="'quantity-' . $line->variant->token" name="quantity" type="number" :label="text('shop::cart.quantity')" :value="$line->quantity" :errors="new \Illuminate\Support\ViewErrorBag()" min="0" max="{{ \Simplysmart\Shop\Models\CartItem::MAX_QUANTITY }}" inputmode="numeric" required />
                                </div>
                                <x-shop::button variant="secondary" size="sm">{{ text('shop::cart.update') }}<span class="sr-only">: {{ $line->productName }}</span></x-shop::button>
                            </form>
                            <p class="m-0 w-24 text-right font-mono font-bold">{{ $money::display($line->total()) }}</p>
                            <form method="POST" action="{{ route($cart::REMOVE, ['variant' => $line->variant->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="flex cursor-pointer items-center gap-1 text-sm font-bold text-danger-600" type="submit"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Delete" />{{ text('shop::cart.remove') }}<span class="sr-only">: {{ $line->productName }}</span></button>
                            </form>
                        </li>
                    @endforeach
                </ul>

                <aside class="flex flex-col gap-5 rounded-2xl border border-line-200 p-6" aria-labelledby="cart-summary">
                    <h2 class="m-0 text-lg font-extrabold" id="cart-summary">{{ text('shop::cart.summary') }}</h2>
                    @if ($summary->discount === null)
                        <form class="flex items-end gap-2" method="POST" action="{{ route($cart::CODE) }}">
                            @csrf
                            <div class="flex-1">
                                <x-shop::field id="cart-code" name="code" :label="text('shop::cart.code')" :value="old('code')" maxlength="{{ \Simplysmart\Shop\Models\DiscountCode::CODE_MAX_LENGTH }}" autocomplete="off" />
                            </div>
                            <x-shop::button variant="secondary" size="sm">{{ text('shop::cart.code_apply') }}</x-shop::button>
                        </form>
                    @else
                        <div class="flex flex-col gap-1.5 rounded-xl bg-brand-50 px-4 py-3">
                            <div class="flex items-center justify-between gap-3">
                                <span class="flex items-center gap-1.5 text-sm font-bold text-brand-700"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Discount" />{{ $summary->discount->code->code }}</span>
                                <form method="POST" action="{{ route($cart::CODE_REMOVE) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="cursor-pointer text-sm font-bold text-ink-500 hover:text-danger-600" type="submit">{{ text('shop::cart.code_remove') }}</button>
                                </form>
                            </div>
                            @if (! $summary->discount->works())
                                <p class="m-0 text-[13px] font-semibold text-danger-600">{{ $summary->discount->problemMessage() }}</p>
                            @elseif ($summary->discount->freeShipping)
                                <p class="m-0 text-[13px] text-ink-500">{{ text('shop::cart.free_shipping') }}</p>
                            @endif
                        </div>
                    @endif
                    @include('shop::storefront.totals', ['subtotal' => $summary->subtotal(), 'discount' => $summary->discountTotal(), 'total' => $summary->total()])
                    <x-shop::button size="lg" :block="true" :href="route(\Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController::SHOW)" :iconRight="\Simplysmart\Shop\Enums\Icon::ArrowRight">{{ text('shop::cart.checkout') }}</x-shop::button>
                    <p class="m-0 text-[13px] text-ink-400">{{ text('shop::cart.reservation', ['minutes' => app(\Simplysmart\Shop\Inventory\InventorySettings::class)->reservationMinutes()]) }}</p>
                </aside>
            </div>
        @endif
    </div>
@endsection
