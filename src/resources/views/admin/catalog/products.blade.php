{{-- Sekcja „Produkty” (Http\Controllers\Admin\ProductController::index): lista produktów organizacji z wyszukiwaniem
(nazwa robocza, nazwa w językach, SKU), liczbą wariantów, ceną (zakres cen wariantów) i stanem; z `catalog.manage`
dodanie produktu z pierwszym wariantem (reszta w kartotece). $products: LengthAwarePaginator<Models\Product>, $search,
$rows, $taxRates, $standardTaxRate, $locales, $canManage. --}}
@extends('shop::admin.layouts.panel')

@section('title', text('shop::admin.sections.products.label'))

@section('content')
    @php($money = \Simplysmart\Shop\Support\Money::class)
    @php($own = old('_form') === 'new')
    <p class="pg-panel__lead pg-body-large">{{ text('shop::admin.products.lead') }}</p>

    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.catalog.products.store') }}">
            @csrf
            <input type="hidden" name="_form" value="new">
            <h2 class="pg-card__title">{{ text('shop::admin.products.create') }}</h2>
            <p class="pg-card__text">{{ text('shop::admin.products.create_hint') }}</p>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has("content.{$locales[0]}.name")])>
                    <input class="pg-text-field__input" id="product-new-title" name="content[{{ $locales[0] }}][name]" value="{{ $own ? old("content.{$locales[0]}.name") : '' }}" required maxlength="255" placeholder=" ">
                    <label class="pg-text-field__label" for="product-new-title">{{ text('shop::admin.fields.content', ['locale' => strtoupper($locales[0])]) }}: {{ text('shop::admin.fields.name') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
                    <input class="pg-text-field__input" id="product-new-name" name="name" value="{{ $own ? old('name') : '' }}" required maxlength="255" autocomplete="off" placeholder=" ">
                    <label class="pg-text-field__label" for="product-new-name">{{ text('shop::admin.fields.working_name') }}</label>
                </div>
            </div>
            <div class="pg-panel__fields pg-panel__fields--row">
                @include('shop::admin.catalog.products.tax-rate', ['id' => 'product-new', 'selected' => $own ? old('tax_rate') : $standardTaxRate])
                @include('shop::admin.catalog.products.category', ['id' => 'product-new', 'selected' => $own ? old('category') : null])
            </div>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('sku')])>
                    <input class="pg-text-field__input" id="product-new-sku" name="sku" value="{{ $own ? old('sku') : '' }}" required maxlength="{{ \Simplysmart\Shop\Models\Variant::SKU_MAX_LENGTH }}" autocomplete="off" placeholder=" ">
                    <label class="pg-text-field__label" for="product-new-sku">{{ text_data('shop::' . \Simplysmart\Shop\Models\Variant::class, 'sku') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('price')])>
                    <input class="pg-text-field__input" id="product-new-price" name="price" value="{{ $own ? old('price') : '' }}" required inputmode="decimal" autocomplete="off" placeholder=" " aria-describedby="product-new-price-hint">
                    <label class="pg-text-field__label" for="product-new-price">{{ text_data('shop::' . \Simplysmart\Shop\Models\Variant::class, 'price') }}</label>
                    <p class="pg-text-field__supporting" id="product-new-price-hint">{{ text('shop::admin.products.price_hint') }}</p>
                </div>
            </div>
            <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
        </form>
    @endif

    <form class="pg-panel__section pg-panel__fields pg-panel__fields--row" method="GET" action="{{ route('shop_admin.catalog.products.index') }}" role="search">
        <div class="pg-text-field">
            <input class="pg-text-field__input" id="product-search" type="search" name="q" value="{{ $search }}" maxlength="100" placeholder=" ">
            <label class="pg-text-field__label" for="product-search">{{ text('shop::admin.products.search') }}</label>
        </div>
        <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="search" />{{ text('shop::admin.products.search_action') }}</button></p>
    </form>

    <h2 class="pg-panel__heading">{{ text('shop::admin.products.count', ['count' => local_number($products->total())]) }}</h2>
    @if ($products->isEmpty())
        <p class="pg-panel__muted">{{ $search === null ? text('shop::admin.products.empty') : text('shop::admin.products.no_results', ['search' => $search]) }}</p>
    @else
        <div class="pg-table-wrap" tabindex="0" role="region" aria-label="{{ text('shop::admin.sections.products.label') }}">
            <table class="pg-table">
                <thead>
                    <tr>
                        <th scope="col">{{ text('shop::admin.products.product') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Product::class, 'category_id') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.products.variants') }}</th>
                        <th scope="col" class="pg-table__number">{{ text('shop::admin.products.price') }}</th>
                        <th scope="col">{{ text_data('shop::' . \Simplysmart\Shop\Models\Product::class, 'status') }}</th>
                        <th scope="col"><span class="pg-visually-hidden">{{ text('shop::admin.products.open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($products as $product)
                        @php($title = $product->translations->firstWhere('locale', $locales[0])?->name ?? $product->name)
                        @php($prices = $product->variants->pluck('price'))
                        <tr>
                            <th scope="row">{{ $title }}@if ($title !== $product->name)<br><span class="pg-panel__muted pg-body-small">{{ $product->name }}</span>@endif</th>
                            <td>{{ $product->category?->name ?? text('shop::admin.products.no_category') }}</td>
                            <td class="pg-table__number">{{ local_number($product->variants->count()) }}</td>
                            <td class="pg-table__number">
                                @if ($prices->isNotEmpty())
                                    {{ $money::display((int) $prices->min()) }}@if ($prices->min() !== $prices->max()) – {{ $money::display((int) $prices->max()) }}@endif
                                @endif
                            </td>
                            <td><span class="pg-badge">{{ $product->status->label() }}</span>@unless ($product->is_active) <span class="pg-badge">{{ text('shop::admin.products.hidden') }}</span>@endunless</td>
                            <td class="pg-panel__actions-cell">
                                <a class="pg-button pg-button--text" href="{{ route('shop_admin.catalog.products.edit', ['product' => $product->token]) }}">{{ text('shop::admin.products.open') }}<span class="pg-visually-hidden">: {{ $title }}</span><x-polygon::icon name="chevron-right" /></a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($products->hasPages())
            <nav class="pg-panel__section pg-panel__button-row" aria-label="{{ text('shop::admin.products.pages') }}">
                @if ($products->previousPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $products->previousPageUrl() }}" rel="prev">{{ text('shop::admin.products.previous') }}</a>
                @endif
                <span class="pg-panel__muted">{{ text('shop::admin.products.page', ['page' => local_number($products->currentPage()), 'pages' => local_number($products->lastPage())]) }}</span>
                @if ($products->nextPageUrl() !== null)
                    <a class="pg-button pg-button--text" href="{{ $products->nextPageUrl() }}" rel="next">{{ text('shop::admin.products.next') }}<x-polygon::icon name="chevron-right" /></a>
                @endif
            </nav>
        @endif
    @endif
@endsection
