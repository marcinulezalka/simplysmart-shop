{{-- Znak sklepu (demo2: logo tekstowe z kropką w kolorze akcentu): nazwa z `shop::layout.name`, link na stronę startową
witryny, gdy jest włączona (SHOP_STOREFRONT), inaczej na `/`. Props: $inverse — biały na ciemnym tle (stopka). --}}
@props(['inverse' => false])
<a {{ $attributes->class(['shrink-0 text-2xl font-extrabold tracking-tightest', $inverse ? 'text-white hover:text-white' : 'text-ink-900 hover:text-ink-900']) }} href="{{ Route::has('shop.storefront.home') ? route('shop.storefront.home') : url('/') }}">{{ text('shop::layout.name') }}<span class="text-accent-600">.</span></a>
