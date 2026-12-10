{{-- Kartoteka produktu (Http\Controllers\Admin\ProductController::edit): nazwa robocza, stawka VAT, kategorie, cechy,
stan i treść w językach; warianty z ceną, ceną przed obniżką i najniższą ceną z 30 dni (Omnibus); galeria zdjęć.
Bez `catalog.manage` pola są tylko do odczytu, a zmiany wariantów i zdjęć ukryte. $product (z relacjami
Queries\ProductList::find), $features, $rows, $taxRates, $statuses, $lowestPrices (id wariantu → grosze albo null),
$imageUrls (id zdjęcia → adres), $settings (Catalog\CatalogSettings — limity zdjęć), $locales, $canManage. --}}
@extends('shop::admin.layouts.panel')

@php($title = $product->translations->firstWhere('locale', $locales[0])?->name ?? $product->name)

@section('title', $title)

@section('content')
    @php($money = \Simplysmart\Shop\Support\Money::class)
    @php($own = old('_form') === 'product')
    @php($id = 'product')
    @php($axes = $features->where('is_variant_axis', true)->values())
    @php($descriptive = $features->where('is_variant_axis', false)->values())
    @php($selectedCategories = $own ? (array) old('categories', []) : $product->categories->pluck('token')->all())
    @php($selectedFeatures = $own ? (array) old('features', []) : $product->featureValues->pluck('token')->all())
    @php($rows = collect($rows))
    @php($mainCategory = $rows->firstWhere(fn ($row) => $row->category->id === $product->category_id)?->category->token)

    <p><a class="pg-button pg-button--text" href="{{ route('shop_admin.catalog.products.index') }}">{{ text('shop::admin.products.back') }}</a></p>

    <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.catalog.products.update', ['product' => $product->token]) }}" aria-labelledby="product-basics">
        @csrf
        @method('PUT')
        <input type="hidden" name="_form" value="product">
        <h2 class="pg-card__title" id="product-basics">{{ text('shop::admin.products.basics') }}</h2>
        <fieldset class="pg-panel__fields" @disabled(! $canManage)>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('name')])>
                    <input class="pg-text-field__input" id="product-name" name="name" value="{{ $own ? old('name') : $product->name }}" required maxlength="255" autocomplete="off" placeholder=" ">
                    <label class="pg-text-field__label" for="product-name">{{ text('shop::admin.fields.working_name') }}</label>
                </div>
                <div @class(['pg-text-field', 'pg-text-field--invalid' => $own && $errors->has('status')])>
                    <select class="pg-text-field__input" id="product-status" name="status" required>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($own ? old('status') : $product->status->value) === $status->value)>{{ $status->label() }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="product-status">{{ text_data('shop::' . \Simplysmart\Shop\Models\Product::class, 'status') }}</label>
                </div>
            </div>
            <div class="pg-panel__fields pg-panel__fields--row">
                @include('shop::admin.catalog.products.tax-rate', ['selected' => $own ? old('tax_rate') : $product->tax_rate_id])
                @include('shop::admin.catalog.products.category', ['selected' => $own ? old('category') : $mainCategory])
            </div>
            <div class="pg-panel__checks">
                <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="is_active" value="1" @checked($own ? old('is_active') : $product->is_active)>{{ text('shop::admin.fields.is_active') }}</label>
            </div>
            @if ($rows->isNotEmpty())
                <fieldset class="pg-panel__checks">
                    <legend>{{ text('shop::admin.products.categories') }}</legend>
                    @foreach ($rows as $row)
                        <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="categories[]" value="{{ $row->category->token }}" @checked(in_array($row->category->token, $selectedCategories, true))>{{ $row->label() }}</label>
                    @endforeach
                </fieldset>
            @endif
            <fieldset class="pg-panel__checks">
                <legend>{{ text('shop::admin.products.features') }}</legend>
                @forelse ($descriptive as $feature)
                    @foreach ($feature->values as $value)
                        <label class="pg-check"><input class="pg-checkbox" type="checkbox" name="features[]" value="{{ $value->token }}" @checked(in_array($value->token, $selectedFeatures, true))>{{ $feature->name }}: {{ $value->name }}</label>
                    @endforeach
                @empty
                    <p class="pg-panel__muted">{{ text('shop::admin.products.no_features') }}</p>
                @endforelse
            </fieldset>
            @include('shop::admin.catalog.content-fields', ['translations' => $product->translations->keyBy('locale')->all(), 'product' => true])
        </fieldset>
        @if ($canManage)
            <p class="pg-panel__button-row">
                <button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button>
                <button class="pg-button pg-button--text pg-panel__danger" type="submit" form="product-delete"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
            </p>
        @endif
    </form>
    @if ($canManage)
        <form id="product-delete" method="POST" action="{{ route('shop_admin.catalog.products.destroy', ['product' => $product->token]) }}">
            @csrf
            @method('DELETE')
        </form>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.products.variants') }}: {{ local_number($product->variants->count()) }}</h2>
    <ul class="pg-panel__entries">
        @foreach ($product->variants as $variant)
            <li class="pg-panel__entry pg-card pg-card--outlined" aria-labelledby="variant-{{ $variant->token }}">
                <div class="pg-panel__entry-head">
                    <div class="pg-panel__entry-text">
                        <h3 class="pg-panel__entry-name pg-title-medium" id="variant-{{ $variant->token }}">{{ $variant->name }} <span class="pg-panel__muted"><code>{{ $variant->sku }}</code></span></h3>
                        <p class="pg-panel__entry-meta">
                            <strong>{{ $money::display($variant->price) }}</strong>
                            @if ($variant->compare_at_price !== null)
                                <s>{{ $money::display($variant->compare_at_price) }}</s>
                                <span class="pg-panel__muted">{{ ($lowestPrices[$variant->id] ?? null) === null ? text('shop::admin.products.lowest_price_none') : text('shop::admin.products.lowest_price', ['price' => $money::display($lowestPrices[$variant->id])]) }}</span>
                            @endif
                            @if ($variant->ean !== null)
                                <span class="pg-badge">EAN {{ $variant->ean }}</span>
                            @endif
                            @unless ($variant->is_active)
                                <span class="pg-badge">{{ text('shop::admin.products.variant_hidden') }}</span>
                            @endunless
                        </p>
                    </div>
                </div>
                @if ($canManage)
                    <div class="pg-panel__entry-actions">
                        <details class="pg-panel__entry-details" @if (old('_form') === $variant->token) open @endif>
                            <summary class="pg-button pg-button--text"><x-polygon::icon name="edit" />{{ text('shop::admin.actions.edit') }}</summary>
                            <form method="POST" action="{{ route('shop_admin.catalog.products.variants.update', ['variant' => $variant->token]) }}" class="pg-panel__fields">
                                @csrf
                                @method('PUT')
                                @include('shop::admin.catalog.products.variant-fields', ['variant' => $variant, 'form' => $variant->token])
                                <p><button class="pg-button" type="submit"><x-polygon::icon name="save" />{{ text('shop::admin.actions.save') }}</button></p>
                            </form>
                        </details>
                        @if ($product->variants->count() > 1)
                            <form method="POST" action="{{ route('shop_admin.catalog.products.variants.destroy', ['variant' => $variant->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
            </li>
        @endforeach
    </ul>
    @if ($canManage)
        <details class="pg-panel__section pg-card pg-card--outlined" @if (old('_form') === 'variant-new') open @endif>
            <summary class="pg-button pg-button--text"><x-polygon::icon name="add" />{{ text('shop::admin.products.variant_new') }}</summary>
            <form method="POST" action="{{ route('shop_admin.catalog.products.variants.store', ['product' => $product->token]) }}" class="pg-panel__fields">
                @csrf
                @include('shop::admin.catalog.products.variant-fields', ['variant' => null, 'form' => 'variant-new'])
                <p><button class="pg-button" type="submit"><x-polygon::icon name="add" />{{ text('shop::admin.actions.add') }}</button></p>
            </form>
        </details>
    @endif

    <h2 class="pg-panel__heading">{{ text('shop::admin.images.title') }}: {{ local_number($product->images->count()) }}</h2>
    @if ($product->images->isEmpty())
        <p class="pg-panel__muted">{{ text('shop::admin.images.empty') }}</p>
    @else
        <ul class="pg-panel__entries">
            @foreach ($product->images as $image)
                @php($imageVariant = $product->variants->firstWhere('id', $image->variant_id))
                <li class="pg-panel__entry pg-card pg-card--outlined">
                    <div class="pg-panel__entry-head">
                        <img class="pg-panel__logo-image" src="{{ $imageUrls[$image->id] }}" alt="{{ $image->translatedName($locales[0]) }}" width="{{ $image->width }}" height="{{ $image->height }}" loading="lazy">
                        <div class="pg-panel__entry-text">
                            <p class="pg-panel__entry-meta">
                                <span>{{ $image->name }}</span>
                                <span class="pg-badge">{{ local_number($image->width) }} × {{ local_number($image->height) }} px</span>
                                <span class="pg-badge">{{ $imageVariant?->name ?? text('shop::admin.images.variant_all') }}</span>
                            </p>
                        </div>
                    </div>
                    @if ($canManage)
                        <div class="pg-panel__entry-actions">
                            <form method="POST" action="{{ route('shop_admin.catalog.products.images.destroy', ['image' => $image->token]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="pg-button pg-button--text pg-panel__danger" type="submit"><x-polygon::icon name="delete" />{{ text('shop::admin.actions.delete') }}</button>
                            </form>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    @if ($canManage)
        <form class="pg-panel__section pg-card pg-card--outlined" method="POST" action="{{ route('shop_admin.catalog.products.images.store', ['product' => $product->token]) }}" enctype="multipart/form-data">
            @csrf
            <h3 class="pg-card__title">{{ text('shop::admin.images.upload') }}</h3>
            <label class="pg-panel__file">
                <span>{{ text('shop::admin.images.file') }}</span>
                <input type="file" name="image" accept="image/jpeg,image/png,image/webp" required aria-describedby="image-hint" @if ($errors->has('image')) aria-invalid="true" @endif>
            </label>
            <p class="pg-panel__muted pg-body-small" id="image-hint">{{ text('shop::admin.images.hint', ['size' => local_number($settings->imageMaxKilobytes()), 'min' => local_number($settings->imageMinDimension()), 'max' => local_number($settings->imageMaxDimension())]) }}</p>
            <div class="pg-panel__fields pg-panel__fields--row">
                <div class="pg-text-field">
                    <select class="pg-text-field__input" id="image-variant" name="variant">
                        <option value="">{{ text('shop::admin.images.variant_all') }}</option>
                        @foreach ($product->variants as $variant)
                            <option value="{{ $variant->token }}">{{ $variant->name }}</option>
                        @endforeach
                    </select>
                    <label class="pg-text-field__label" for="image-variant">{{ text_data('shop::' . \Simplysmart\Shop\Models\ProductImage::class, 'variant_id') }}</label>
                </div>
                @foreach ($locales as $locale)
                    <div class="pg-text-field">
                        <input class="pg-text-field__input" id="image-alt-{{ $locale }}" name="alt[{{ $locale }}]" maxlength="{{ \Simplysmart\Shop\Http\Requests\Admin\ProductImageRequest::ALT_MAX_LENGTH }}" placeholder=" ">
                        <label class="pg-text-field__label" for="image-alt-{{ $locale }}">{{ text('shop::admin.images.alt') }} ({{ strtoupper($locale) }})</label>
                    </div>
                @endforeach
            </div>
            <p><button class="pg-button pg-button--tonal" type="submit"><x-polygon::icon name="upload" />{{ text('shop::admin.images.upload') }}</button></p>
        </form>
    @endif
@endsection
