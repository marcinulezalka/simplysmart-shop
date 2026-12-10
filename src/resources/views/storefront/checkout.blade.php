{{-- Zamówienie (Http\Controllers\Storefront\CheckoutController::show; demo2: pages/zamowienie): kontakt (gość — e-mail;
zalogowany klient zamawia na e-mail konta), adres dostawy, dane do faktury (domyślnie te same), uwagi, zgoda na
regulamin i podsumowanie koszyka. Płatność online — etap 7, dostawa — etap 8. $summary (Cart\CartSummary), $customer
(?Models\ShopAccount), $shipping, $billing (?Models\CustomerAddress — domyślne z książki adresów), $countries,
$defaultCountry, $termsUrl, $privacyUrl, $onlinePayment (po złożeniu — płatność u operatora, etap 7), $hasShipping,
$shippingOptions (list<Shipping\ShippingQuote> dla $shippingCountry), $geowidgetToken, $geowidgetSandbox (etap 8). --}}
@extends('shop::layouts.storefront')

@php($addressFields = ['name', 'phone', 'company_name', 'tax_id', 'street', 'postal_code', 'city', 'country'])
@php($inlineFields = ['email', 'phone', 'notes', 'terms', 'shipping_method', 'shipping_point', ...array_map(fn (string $field) => 'shipping.' . $field, $addressFields), ...array_map(fn (string $field) => 'billing.' . $field, $addressFields)])

@section('title', text('shop::checkout.title'))

@php($needsPoint = collect($shippingOptions)->contains(fn ($option) => $option->method->requires_point))
@php($codMethods = collect($shippingOptions)->filter(fn ($option) => $option->method->cod_allowed))
@php($geowidgetHost = $geowidgetSandbox ? 'https://sandbox-easy-geowidget-sdk.easypack24.net' : 'https://geowidget.inpost.pl')

@push('head')
    @if ($needsPoint && $geowidgetToken !== null)
        <link rel="stylesheet" href="{{ $geowidgetHost }}/inpost-geowidget.css">
        <script src="{{ $geowidgetHost }}/inpost-geowidget.js" defer></script>
        @packageAssets('shop', \Simplysmart\Shop\Support\ShopAssets::CHECKOUT_ENTRIES)
    @endif
@endpush

@section('content')
    <div class="sh-wrap flex flex-col gap-6 py-10">
        <h1 class="m-0 text-[34px] font-extrabold tracking-tight">{{ text('shop::checkout.title') }}</h1>
        <x-shop::messages :fields="$inlineFields" />
        <form class="grid items-start gap-8 lg:grid-cols-[1fr_360px]" method="POST" action="{{ route(\Simplysmart\Shop\Http\Controllers\Storefront\CheckoutController::STORE) }}" novalidate>
            @csrf
            <div class="flex flex-col gap-6">
                <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-contact">
                    <h2 class="m-0 text-lg font-extrabold" id="checkout-contact">{{ text('shop::checkout.contact') }}</h2>
                    @if ($customer !== null)
                        <p class="m-0 text-sm text-ink-700">{{ text('shop::checkout.as_customer', ['email' => $customer->email]) }}</p>
                    @else
                        <p class="m-0 text-sm text-ink-500">{{ text('shop::checkout.guest') }} <a class="font-bold text-brand-600" href="{{ route('shop.auth.login') }}">{{ text('shop::layout.header.sign_in') }}</a></p>
                    @endif
                    <div class="grid gap-4 sm:grid-cols-2">
                        @if ($customer === null)
                            <x-shop::field id="checkout-email" name="email" type="email" :label="text('shop::checkout.email')" :value="old('email')" autocomplete="email" maxlength="255" required />
                        @endif
                        <x-shop::field id="checkout-phone" name="phone" type="tel" :label="text('shop::checkout.phone')" :value="old('phone', $customer?->phone)" autocomplete="tel" maxlength="32" />
                    </div>
                </section>

                <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-shipping">
                    <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="checkout-shipping"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Delivery" />{{ text('shop::checkout.shipping') }}</h2>
                    @include('shop::storefront.checkout-address', ['prefix' => 'shipping', 'address' => $shipping, 'name' => $customer?->name, 'required' => true])
                </section>

                @if ($hasShipping)
                    <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-method">
                        <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="checkout-method"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Delivery" />{{ text('shop::checkout.shipping_method') }}</h2>
                        @if ($shippingOptions === [])
                            <p class="m-0 text-sm font-semibold text-danger-600">{{ text('shop::checkout.no_methods', ['country' => $shippingCountry?->translatedName() ?? '']) }}</p>
                        @else
                            <p class="m-0 text-[13px] text-ink-400">{{ text('shop::checkout.methods_for', ['country' => $shippingCountry?->translatedName() ?? '']) }}</p>
                            <fieldset class="m-0 flex flex-col gap-2 border-0 p-0">
                                <legend class="sr-only">{{ text('shop::checkout.shipping_method') }}</legend>
                                @foreach ($shippingOptions as $index => $option)
                                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-line-200 px-4 py-3 text-sm has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50">
                                        <span class="flex items-center gap-2.5">
                                            <input class="h-[18px] w-[18px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="radio" name="shipping_method" value="{{ $option->method->token }}" @checked(old('shipping_method', $index === 0 ? $option->method->token : null) === $option->method->token)>
                                            <span class="font-semibold text-ink-900">{{ $option->method->translatedName(app()->getLocale()) }}</span>
                                        </span>
                                        <span class="font-mono">{{ $option->free ? text('shop::checkout.free') : \Simplysmart\Shop\Support\Money::display($option->price) }}</span>
                                    </label>
                                @endforeach
                            </fieldset>
                            @error('shipping_method')
                                <p class="m-0 text-[13px] font-semibold text-danger-600">{{ $message }}</p>
                            @enderror
                            @if ($codMethods->isNotEmpty())
                                <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                                    <input type="hidden" name="cash_on_delivery" value="0">
                                    <input class="h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="cash_on_delivery" value="1" @checked(old('cash_on_delivery') === '1')>
                                    {{ text('shop::checkout.cash_on_delivery', ['methods' => $codMethods->map(fn ($option) => $option->method->translatedName(app()->getLocale()) . ' (+' . \Simplysmart\Shop\Support\Money::display($option->method->cod_fee) . ')')->implode(', ')]) }}
                                </label>
                            @endif
                            @if ($needsPoint)
                                <div class="flex flex-col gap-3 rounded-xl bg-surface-2 p-4">
                                    <p class="m-0 text-sm font-semibold text-ink-900">{{ text('shop::checkout.point_title') }}</p>
                                    @if ($geowidgetToken !== null)
                                        <div class="h-[420px] overflow-hidden rounded-xl bg-white">
                                            <inpost-geowidget onpoint="onpointselect" token="{{ $geowidgetToken }}" language="{{ app()->getLocale() === 'pl' ? 'pl' : 'en' }}" config="parcelCollect"></inpost-geowidget>
                                        </div>
                                        <p class="m-0 text-sm text-ink-700" id="checkout-point-label" aria-live="polite">{{ old('shipping_point') }}</p>
                                    @endif
                                    <x-shop::field id="checkout-point" name="shipping_point" :label="text('shop::checkout.point')" :value="old('shipping_point')" maxlength="32" autocomplete="off" />
                                    <p class="m-0 text-[13px] text-ink-400">{{ text('shop::checkout.point_hint') }}</p>
                                </div>
                            @endif
                        @endif
                    </section>
                @endif

                <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-billing">
                    <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="checkout-billing"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Company" />{{ text('shop::checkout.billing') }}</h2>
                    <input type="hidden" name="billing_same" value="0">
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                        <input class="h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="billing_same" value="1" @checked(old('billing_same', $billing === null || $billing->is($shipping) ? '1' : '0') === '1')>{{ text('shop::checkout.billing_same') }}
                    </label>
                    <p class="m-0 text-[13px] text-ink-400">{{ text('shop::checkout.billing_hint') }}</p>
                    <input type="hidden" name="invoice_requested" value="0">
                    <label class="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink-900">
                        <input class="h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="invoice_requested" value="1" @checked(old('invoice_requested') === '1')>{{ text('shop::checkout.invoice_requested') }}
                    </label>
                    @include('shop::storefront.checkout-address', ['prefix' => 'billing', 'address' => $billing, 'name' => $customer?->name, 'required' => false])
                </section>

                <section class="flex flex-col gap-4 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-notes-title">
                    <h2 class="m-0 text-lg font-extrabold" id="checkout-notes-title">{{ text('shop::checkout.notes') }}</h2>
                    <label class="sr-only" for="checkout-notes">{{ text('shop::checkout.notes') }}</label>
                    <textarea class="sh-field min-h-24" id="checkout-notes" name="notes" maxlength="{{ \Simplysmart\Shop\Models\Order::NOTES_MAX_LENGTH }}">{{ old('notes') }}</textarea>
                    @error('notes')
                        <p class="m-0 text-[13px] font-semibold text-danger-600">{{ $message }}</p>
                    @enderror
                </section>
            </div>

            <aside class="flex flex-col gap-5 rounded-2xl border border-line-200 p-6" aria-labelledby="checkout-summary">
                <h2 class="m-0 text-lg font-extrabold" id="checkout-summary">{{ text('shop::cart.summary') }}</h2>
                <ul class="m-0 flex list-none flex-col gap-2 p-0 text-sm">
                    @foreach ($summary->lines as $line)
                        <li class="flex justify-between gap-3"><span>{{ $line->quantity }} × {{ $line->productName }}@if ($line->variantName !== null) <span class="text-ink-500">({{ $line->variantName }})</span>@endif</span><span class="font-mono">{{ \Simplysmart\Shop\Support\Money::display($line->total()) }}</span></li>
                    @endforeach
                </ul>
                @if ($summary->discount !== null && $summary->discount->works())
                    <p class="m-0 flex items-center gap-1.5 text-sm font-bold text-brand-700"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Discount" />{{ $summary->discount->code->code }}</p>
                @endif
                @include('shop::storefront.totals', ['subtotal' => $summary->subtotal(), 'discount' => $summary->discountTotal(), 'total' => $summary->total()])
                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-ink-700">
                    <input class="mt-0.5 h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="terms" value="1" required @checked(old('terms'))>
                    <span>{{ text('shop::account.register.terms_before') }}
                        @if ($termsUrl !== null)<a class="font-bold text-brand-600" href="{{ $termsUrl }}">{{ text('shop::account.register.terms') }}</a>@else{{ text('shop::account.register.terms') }}@endif
                        {{ text('shop::account.register.terms_and') }}
                        @if ($privacyUrl !== null)<a class="font-bold text-brand-600" href="{{ $privacyUrl }}">{{ text('shop::account.register.privacy') }}</a>@else{{ text('shop::account.register.privacy') }}@endif
                    </span>
                </label>
                <label class="flex cursor-pointer items-start gap-2.5 text-sm text-ink-700">
                    <input class="mt-0.5 h-[18px] w-[18px] rounded-[5px] border-2 border-line-200 text-brand-600 focus:ring-brand-600" type="checkbox" name="newsletter" value="1" @checked(old('newsletter'))>
                    <span>{{ text('shop::newsletter.consent') }}</span>
                </label>
                @error('terms')
                    <p class="m-0 text-[13px] font-semibold text-danger-600">{{ $message }}</p>
                @enderror
                <x-shop::button size="lg" :block="true">{{ text('shop::checkout.place', ['total' => \Simplysmart\Shop\Support\Money::display($summary->total())]) }}</x-shop::button>
                <p class="m-0 text-[13px] text-ink-400">{{ text($onlinePayment ? 'shop::checkout.payment_next' : 'shop::checkout.payment_later') }}</p>
            </aside>
        </form>
    </div>
@endsection
