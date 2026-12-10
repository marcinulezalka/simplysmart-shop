<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/shop.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Shop\Tests\Integration\Admin;

use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Simplysmart\Polygon\Enums\TaxRateType;
use Simplysmart\Polygon\Models\Dictionaries\Country;
use Simplysmart\Polygon\Models\Dictionaries\TaxRate;
use Simplysmart\Shop\Catalog\TaxRateOptions;
use Simplysmart\Shop\Enums\ProductStatus;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\VariantPrice;

/**
 * Sekcja „Produkty” panelu: produkt z pierwszym wariantem, kartoteka (kategorie, cechy, stan), warianty z cenami
 * i okresami cen (Omnibus), galeria zdjęć, uprawnienia i izolacja organizacji.
 */
class ProductsTest extends AdminTestCase
{
    private int $taxRateId;

    protected function setUp(): void
    {
        parent::setUp();

        $poland = (new Country())->forceFill(['name' => 'Polska', 'alpha_code_2' => 'PL', 'is_default' => true]);
        $poland->save();
        $rate = (new TaxRate())->forceFill(['name' => '23%', 'country_id' => $poland->id, 'type' => TaxRateType::Standard, 'rate' => 23, 'valid_from' => '2011-01-01']);
        $rate->save();
        $this->taxRateId = $this->app->make(TaxRateOptions::class)->standardId() ?? self::fail('Brak stawki podstawowej kraju domyślnego.');
    }

    public function test_a_product_is_created_with_its_first_variant_and_price_period(): void
    {
        $this->signInWithRole('content');

        $response = $this->createProduct('Sukienka lniana', 'SUK-1', '199,99');

        $product = Product::query()->sole();
        $response->assertRedirect(route('shop_admin.catalog.products.edit', ['product' => $product->token]));
        $variant = Variant::query()->sole();
        $this->assertSame([$this->organization->id, ProductStatus::Draft, 'SUK-1', 19999], [$product->organization_id, $product->status, $variant->sku, $variant->price]);
        $this->assertSame('sukienka-lniana', $product->translations()->where('locale', 'pl')->value('slug'));
        $this->assertSame(19999, VariantPrice::query()->sole()->price);

        $this->get(route('shop_admin.catalog.products.index'))->assertOk()->assertSee('Sukienka lniana');
        $this->get(route('shop_admin.catalog.products.index', ['q' => 'SUK-1']))->assertSee('Sukienka lniana');
        $this->get(route('shop_admin.catalog.products.index', ['q' => 'brak']))->assertDontSee('Sukienka lniana');
    }

    public function test_the_record_keeps_categories_features_and_status_of_the_organization(): void
    {
        $this->signInWithRole('content');
        $main = $this->category('Sukienki');
        $extra = $this->category('Nowości');
        $foreign = (new Category())->forceFill(['name' => 'Cudza', 'organization_id' => $this->organization('Inny sklep')->id]);
        $foreign->save();
        $material = $this->featureValue('Materiał', 'Len', axis: false);
        $size = $this->featureValue('Rozmiar', 'M', axis: true);
        $this->createProduct('Sukienka', 'SUK-1', '100');
        $product = Product::query()->sole();

        $this->put(route('shop_admin.catalog.products.update', ['product' => $product->token]), [
            'name' => 'Sukienka',
            'tax_rate' => $this->taxRateId,
            'category' => $main->token,
            'categories' => [$extra->token, $foreign->token],
            'features' => [$material->token, $size->token],
            'status' => 'published',
            'is_active' => '1',
            'content' => ['pl' => ['name' => 'Sukienka lniana', 'short_description' => 'Lekka', 'description' => '**Len** 100%']],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame([ProductStatus::Published, $main->id], [$product->status, $product->category_id]);
        $this->assertEqualsCanonicalizing([$main->id, $extra->id], $product->categories()->pluck('shop_categories.id')->all());
        $this->assertSame([$material->id], $product->featureValues()->pluck('shop_feature_values.id')->all());
        $this->assertSame('**Len** 100%', $product->translations()->value('description'));

        $this->put(route('shop_admin.catalog.products.update', ['product' => $product->token]), [
            'name' => 'Sukienka', 'tax_rate' => $this->taxRateId, 'category' => $foreign->token, 'status' => 'draft', 'content' => ['pl' => ['name' => 'Sukienka']],
        ])->assertSessionHasErrors('category');
    }

    public function test_variants_carry_axis_values_prices_and_the_lowest_price_before_a_discount(): void
    {
        $this->signInWithRole('content');
        $size = $this->featureValue('Rozmiar', 'M', axis: true);
        $this->createProduct('Koszula', 'KOS-S', '120');
        $product = Product::query()->sole();

        $this->post(route('shop_admin.catalog.products.variants.store', ['product' => $product->token]), ['sku' => 'KOS-M', 'price' => '120', 'values' => [$size->token], 'is_active' => '1'])
            ->assertSessionHasNoErrors();
        $medium = Variant::query()->where('sku', 'KOS-M')->sole();
        $this->assertSame('M', $medium->name);

        $this->post(route('shop_admin.catalog.products.variants.store', ['product' => $product->token]), ['sku' => 'KOS-M', 'price' => '10'])->assertSessionHasErrors('sku');
        $this->put(route('shop_admin.catalog.products.variants.update', ['variant' => $medium->token]), ['sku' => 'KOS-M', 'price' => '100', 'compare_at_price' => '90'])
            ->assertSessionHasErrors('compare_at_price');

        CarbonImmutable::setTestNow(CarbonImmutable::now()->addDay());
        $this->put(route('shop_admin.catalog.products.variants.update', ['variant' => $medium->token]), ['sku' => 'KOS-M', 'price' => '99,50', 'compare_at_price' => '120', 'values' => [$size->token], 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $this->assertSame([9950, 12000], [$medium->refresh()->price, $medium->compare_at_price]);
        $this->assertSame(2, VariantPrice::query()->where('variant_id', $medium->id)->count());
        $this->get(route('shop_admin.catalog.products.edit', ['product' => $product->token]))->assertOk()->assertSee('KOS-M')->assertSee('Najniższa cena z 30 dni przed obniżką');
        CarbonImmutable::setTestNow();
    }

    public function test_the_last_variant_cannot_be_deleted(): void
    {
        $this->signInWithRole('content');
        $this->createProduct('Koszula', 'KOS-1', '50');
        $first = Variant::query()->sole();

        $this->delete(route('shop_admin.catalog.products.variants.destroy', ['variant' => $first->token]))->assertSessionHasErrors('variant');

        $this->post(route('shop_admin.catalog.products.variants.store', ['product' => Product::query()->sole()->token]), ['sku' => 'KOS-2', 'price' => '50']);
        $this->delete(route('shop_admin.catalog.products.variants.destroy', ['variant' => $first->token]))->assertSessionHasNoErrors();
        $this->assertSoftDeleted($first);
    }

    public function test_images_are_validated_stored_as_webp_and_deleted_with_their_files(): void
    {
        Storage::fake('public');
        $this->signInWithRole('content');
        $this->createProduct('Koszula', 'KOS-1', '50');
        $product = Product::query()->sole();
        $upload = route('shop_admin.catalog.products.images.store', ['product' => $product->token]);

        $this->post($upload, ['image' => UploadedFile::fake()->image('maly.jpg', 100, 100)])->assertSessionHasErrors('image');
        $this->post($upload, ['image' => UploadedFile::fake()->create('plik.pdf', 10, 'application/pdf')])->assertSessionHasErrors('image');
        $this->post($upload, ['image' => UploadedFile::fake()->image('koszula.jpg', 900, 600), 'alt' => ['pl' => 'Koszula z przodu'], 'variant' => Variant::query()->sole()->token])
            ->assertSessionHasNoErrors();

        $image = ProductImage::query()->sole();
        $this->assertSame(['Koszula z przodu', Variant::query()->sole()->id], [$image->translatedName('pl'), $image->variant_id]);
        $this->assertCount(3, Storage::disk('public')->allFiles());
        $this->get(route('shop_admin.catalog.products.edit', ['product' => $product->token]))->assertSee('Koszula z przodu');

        $this->delete(route('shop_admin.catalog.products.images.destroy', ['image' => $image->token]))->assertRedirect();
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_support_reads_the_record_but_cannot_change_it(): void
    {
        $this->signInWithRole('content', email: 'redakcja@example.com');
        $this->createProduct('Koszula', 'KOS-1', '50');
        $product = Product::query()->sole();
        $this->post(route($this->zone()->routeName('auth.logout')));
        $this->signInWithRole('support', email: 'pomoc@example.com');

        $this->get(route('shop_admin.catalog.products.edit', ['product' => $product->token]))->assertOk()->assertSee('KOS-1')
            ->assertDontSee('action="' . route('shop_admin.catalog.products.variants.store', ['product' => $product->token]) . '"', false);
        $this->put(route('shop_admin.catalog.products.update', ['product' => $product->token]), ['name' => 'X'])->assertForbidden();
        $this->delete(route('shop_admin.catalog.products.destroy', ['product' => $product->token]))->assertForbidden();
    }

    public function test_another_organizations_product_is_not_found(): void
    {
        $foreign = (new Product())->forceFill(['name' => 'Cudzy', 'organization_id' => $this->organization('Inny sklep')->id, 'tax_rate_id' => $this->taxRateId]);
        $foreign->save();
        $this->signInWithRole('content');

        $this->get(route('shop_admin.catalog.products.index'))->assertDontSee('Cudzy');
        $this->get(route('shop_admin.catalog.products.edit', ['product' => $foreign->token]))->assertNotFound();
        $this->delete(route('shop_admin.catalog.products.destroy', ['product' => $foreign->token]))->assertNotFound();
    }

    private function createProduct(string $name, string $sku, string $price): TestResponse
    {
        return $this->post(route('shop_admin.catalog.products.store'), [
            'name' => $name,
            'tax_rate' => $this->taxRateId,
            'sku' => $sku,
            'price' => $price,
            'content' => ['pl' => ['name' => $name]],
        ]);
    }

    private function category(string $name): Category
    {
        $category = (new Category())->forceFill(['name' => $name, 'organization_id' => $this->organization->id]);
        $category->save();

        return $category;
    }

    private function featureValue(string $feature, string $value, bool $axis): FeatureValue
    {
        $record = (new Feature())->forceFill(['name' => $feature, 'code' => strtolower($feature), 'organization_id' => $this->organization->id, 'is_variant_axis' => $axis]);
        $record->save();
        $valueRecord = (new FeatureValue())->forceFill(['name' => $value, 'code' => strtolower($value), 'feature_id' => $record->id]);
        $valueRecord->save();

        return $valueRecord;
    }
}
