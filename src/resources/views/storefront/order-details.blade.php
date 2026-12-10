{{-- Szczegóły zamówienia (podziękowanie, karta zamówienia w panelu klienta): pozycje z ceną i ilością, kwoty, kod
rabatowy, adres dostawy, dane do faktury i uwagi. $order (Models\Order z `items`). --}}
@php($money = \Simplysmart\Shop\Support\Money::class)
<div class="grid items-start gap-6 lg:grid-cols-[1fr_320px]">
    <section class="rounded-2xl border border-line-200 p-6" aria-labelledby="order-items-{{ $order->token }}">
        <h2 class="m-0 mb-3 text-lg font-extrabold" id="order-items-{{ $order->token }}">{{ text('shop::orders.items') }}</h2>
        <ul class="m-0 flex list-none flex-col divide-y divide-line-100 p-0">
            @foreach ($order->items as $item)
                <li class="flex flex-wrap justify-between gap-3 py-3 text-sm">
                    <span>
                        <span class="block font-bold text-ink-900">{{ $item->product_name }}</span>
                        @if ($item->variant_name !== null)<span class="block text-ink-500">{{ $item->variant_name }}</span>@endif
                        <span class="block font-mono text-xs text-ink-400">{{ $item->sku }} · {{ $item->quantity }} × {{ $money::display($item->unit_price) }}</span>
                    </span>
                    <span class="font-mono font-bold">{{ $money::display($item->total) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-4 border-t border-line-200 pt-4">
            @include('shop::storefront.totals', ['subtotal' => $order->subtotal, 'discount' => $order->discount_total, 'shipping' => $order->shipping_total, 'total' => $order->total])
            @if ($order->discount_code !== null)
                <p class="m-0 mt-3 flex items-center gap-1.5 text-sm text-brand-700"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Discount" />{{ text('shop::orders.code', ['code' => $order->discount_code]) }}</p>
            @endif
        </div>
    </section>
    <div class="flex flex-col gap-4">
        @foreach (['shipping' => $order->shippingAddress(), 'billing' => $order->billingAddress()] as $role => $address)
            <section class="rounded-2xl border border-line-200 p-6" aria-labelledby="order-{{ $role }}-{{ $order->token }}">
                <h2 class="m-0 mb-2 text-base font-extrabold" id="order-{{ $role }}-{{ $order->token }}">{{ text('shop::checkout.' . $role) }}</h2>
                @include('shop::storefront.order-address', ['address' => $address])
            </section>
        @endforeach
        @if ($order->notes !== null)
            <section class="rounded-2xl border border-line-200 p-6">
                <h2 class="m-0 mb-2 text-base font-extrabold">{{ text('shop::checkout.notes') }}</h2>
                <p class="m-0 whitespace-pre-line text-sm text-ink-700">{{ $order->notes }}</p>
            </section>
        @endif
    </div>
</div>
