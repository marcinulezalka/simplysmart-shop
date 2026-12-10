{{-- Kwoty koszyka i zamówienia: produkty, rabat (gdy jest), dostawa (od etapu 8) i do zapłaty. $subtotal, $discount,
$total (grosze), opcjonalnie $shipping (grosze; null — „w następnym kroku”). --}}
@php($money = \Simplysmart\Shop\Support\Money::class)
<dl class="m-0 flex flex-col gap-2 text-sm">
    <div class="flex justify-between gap-4"><dt class="text-ink-500">{{ text('shop::cart.subtotal') }}</dt><dd class="m-0 font-mono">{{ $money::display($subtotal) }}</dd></div>
    @if ($discount > 0)
        <div class="flex justify-between gap-4 text-brand-700"><dt>{{ text('shop::cart.discount') }}</dt><dd class="m-0 font-mono">−{{ $money::display($discount) }}</dd></div>
    @endif
    <div class="flex justify-between gap-4"><dt class="text-ink-500">{{ text('shop::cart.shipping') }}</dt><dd class="m-0 font-mono">{{ isset($shipping) ? $money::display($shipping) : text('shop::cart.shipping_later') }}</dd></div>
    <div class="flex justify-between gap-4 border-t border-line-200 pt-3 text-base font-extrabold"><dt>{{ text('shop::cart.total') }}</dt><dd class="m-0 font-mono">{{ $money::display($total) }}</dd></div>
</dl>
