{{-- Pulpit konta klienta (Http\Controllers\Account\DashboardController): dane konta i adresy domyślne do dostawy i do
faktury z odnośnikami; ostatnie zamówienia z odnośnikiem do wszystkich. $account (Models\ShopAccount), $shipping, $billing
(?Models\CustomerAddress), $addressCount, $orders (LengthAwarePaginator<Models\Order>). --}}
@extends('shop::layouts.account')

@section('title', text('shop::account.dashboard.title', ['name' => $account->name]))
@section('lead', text('shop::account.dashboard.lead'))

@section('account')
    <div class="grid gap-5 lg:grid-cols-3">
        <section class="flex flex-col gap-3 rounded-2xl border border-line-200 p-6" aria-labelledby="dashboard-profile">
            <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="dashboard-profile"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::User" />{{ text('shop::account.nav.profile') }}</h2>
            <p class="m-0 text-sm leading-relaxed text-ink-700">
                <span class="block font-bold text-ink-900">{{ $account->name }}</span>
                <span class="block">{{ $account->email }}</span>
                @if ($account->phone !== null)
                    <span class="block">{{ $account->phone }}</span>
                @endif
            </p>
            <a class="mt-auto text-sm font-bold text-brand-600" href="{{ route('shop.profile.edit') }}">{{ text('shop::account.dashboard.edit_profile') }}</a>
        </section>
        @foreach (['shipping' => $shipping, 'billing' => $billing] as $role => $address)
            <section class="flex flex-col gap-3 rounded-2xl border border-line-200 p-6" aria-labelledby="dashboard-{{ $role }}">
                <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="dashboard-{{ $role }}"><x-shop::icon :icon="$role === 'shipping' ? \Simplysmart\Shop\Enums\Icon::Delivery : \Simplysmart\Shop\Enums\Icon::Company" />{{ text('shop::account.addresses.default_' . $role) }}</h2>
                @if ($address !== null)
                    @include('shop::account.address-card', ['address' => $address])
                @else
                    <p class="m-0 text-sm text-ink-500">{{ text('shop::account.dashboard.no_address') }}</p>
                @endif
                <a class="mt-auto text-sm font-bold text-brand-600" href="{{ route('shop.addresses.index') }}">{{ text('shop::account.dashboard.manage_addresses', ['count' => local_number($addressCount)]) }}</a>
            </section>
        @endforeach
    </div>
    <section class="flex flex-col gap-3" aria-labelledby="dashboard-orders">
        <h2 class="m-0 flex items-center gap-2 text-lg font-extrabold" id="dashboard-orders"><x-shop::icon :icon="\Simplysmart\Shop\Enums\Icon::Orders" />{{ text('shop::account.dashboard.orders') }}</h2>
        @include('shop::account.order-list', ['orders' => array_slice($orders->items(), 0, 3)])
        @if ($orders->total() > 0)
            <a class="text-sm font-bold text-brand-600" href="{{ route(\Simplysmart\Shop\Http\Controllers\Account\OrderController::INDEX) }}">{{ text('shop::account.dashboard.all_orders', ['count' => local_number($orders->total())]) }}</a>
        @endif
    </section>
@endsection
