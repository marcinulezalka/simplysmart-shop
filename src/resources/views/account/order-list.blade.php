{{-- Lista zamówień klienta (strona zamówień i pulpit): numer, data, stan, pozycje i kwota. $orders (iterable
<Models\Order> z `items_count`). --}}
@if (count($orders) === 0)
    <p class="m-0 rounded-2xl bg-surface-2 p-6 text-sm text-ink-500">{{ text('shop::orders.empty') }}</p>
@else
    <ul class="m-0 flex list-none flex-col divide-y divide-line-100 rounded-2xl border border-line-200 p-0 px-5">
        @foreach ($orders as $order)
            <li class="flex flex-wrap items-center justify-between gap-3 py-4">
                <span>
                    <a class="font-bold text-ink-900 hover:text-brand-600" href="{{ route(\Simplysmart\Shop\Http\Controllers\Account\OrderController::SHOW, ['order' => $order->token]) }}">{{ text('shop::orders.number', ['number' => $order->number]) }}</a>
                    <span class="block text-sm text-ink-500">{{ local_date($order->placed_at) }} · {{ text('shop::orders.items_count', ['count' => local_number($order->items_count ?? 0)]) }}</span>
                </span>
                <span class="flex items-center gap-3">
                    <x-shop::badge :tone="$order->status === \Simplysmart\Shop\Enums\OrderStatus::Cancelled ? 'accent' : 'brand'">{{ $order->status->label() }}</x-shop::badge>
                    @if ($order->isPaid())
                        <x-shop::badge tone="neutral">{{ text('shop::payments.paid_badge') }}</x-shop::badge>
                    @endif
                    <span class="font-mono font-bold">{{ \Simplysmart\Shop\Support\Money::display($order->total) }}</span>
                </span>
            </li>
        @endforeach
    </ul>
@endif
