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

namespace Simplysmart\Shop\Tests\Integration\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Shop\Models\Cart;
use Simplysmart\Shop\Models\CartItem;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\CategoryTranslation;
use Simplysmart\Shop\Models\Feature;
use Simplysmart\Shop\Models\CustomerAddress;
use Simplysmart\Shop\Models\DiscountCode;
use Simplysmart\Shop\Models\FeatureValue;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterConsent;
use Simplysmart\Shop\Models\NewsletterDelivery;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Models\Order;
use Simplysmart\Shop\Models\OrderCounter;
use Simplysmart\Shop\Models\OrderItem;
use Simplysmart\Shop\Models\OrderReturn;
use Simplysmart\Shop\Models\OrderReturnItem;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\Payment;
use Simplysmart\Shop\Models\PageSection;
use Simplysmart\Shop\Models\PageTranslation;
use Simplysmart\Shop\Models\Product;
use Simplysmart\Shop\Models\ProductImage;
use Simplysmart\Shop\Models\ProductTranslation;
use Simplysmart\Shop\Models\Shipment;
use Simplysmart\Shop\Models\ShippingMethod;
use Simplysmart\Shop\Models\ShippingRate;
use Simplysmart\Shop\Models\StockLevel;
use Simplysmart\Shop\Models\StockMovement;
use Simplysmart\Shop\Models\StockReservation;
use Simplysmart\Shop\Models\Variant;
use Simplysmart\Shop\Models\VariantPrice;
use Simplysmart\Shop\Models\Warehouse;
use Tests\TestCase;

/**
 * Modele paczki według listy kontrolnej polygonu (docs/baza-danych.md §13): cast i etykieta (pl, en) każdej kolumny
 * oraz tabela historii z triggerami (także tabel łączących katalogu).
 */
class ModelsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{class-string<Model>}>
     */
    public static function models(): array
    {
        return [
            'category' => [Category::class],
            'category translation' => [CategoryTranslation::class],
            'feature' => [Feature::class],
            'feature value' => [FeatureValue::class],
            'product' => [Product::class],
            'product translation' => [ProductTranslation::class],
            'variant' => [Variant::class],
            'variant price' => [VariantPrice::class],
            'product image' => [ProductImage::class],
            'warehouse' => [Warehouse::class],
            'stock level' => [StockLevel::class],
            'stock movement' => [StockMovement::class],
            'stock reservation' => [StockReservation::class],
            'page' => [Page::class],
            'page translation' => [PageTranslation::class],
            'page section' => [PageSection::class],
            'footer column' => [FooterColumn::class],
            'footer link' => [FooterLink::class],
            'customer address' => [CustomerAddress::class],
            'discount code' => [DiscountCode::class],
            'cart' => [Cart::class],
            'cart item' => [CartItem::class],
            'order' => [Order::class],
            'order item' => [OrderItem::class],
            'order counter' => [OrderCounter::class],
            'payment' => [Payment::class],
            'shipping method' => [ShippingMethod::class],
            'shipping rate' => [ShippingRate::class],
            'shipment' => [Shipment::class],
            'order return' => [OrderReturn::class],
            'order return item' => [OrderReturnItem::class],
            'newsletter subscriber' => [NewsletterSubscriber::class],
            'newsletter consent' => [NewsletterConsent::class],
            'newsletter campaign' => [NewsletterCampaign::class],
            'newsletter delivery' => [NewsletterDelivery::class],
        ];
    }

    /**
     * @param class-string<Model> $model
     */
    #[DataProvider('models')]
    public function test_every_column_has_a_cast(string $model): void
    {
        $instance = new $model();

        $this->assertSame([], array_values(array_diff(Schema::getColumnListing($instance->getTable()), array_keys($instance->getCasts()))));
    }

    /**
     * @param class-string<Model> $model
     */
    #[DataProvider('models')]
    public function test_every_column_has_a_label_in_each_language(string $model): void
    {
        foreach (['pl', 'en'] as $locale) {
            $this->app->setLocale($locale);

            foreach (Schema::getColumnListing((new $model())->getTable()) as $column) {
                $this->assertStringNotContainsString('data.', text_data('shop::' . $model, $column), "{$locale}: {$model}.{$column}");
            }
        }
    }

    /**
     * @param class-string<Model> $model
     */
    #[DataProvider('models')]
    public function test_every_table_has_a_history_table(string $model): void
    {
        $table = (new $model())->getTable();

        $this->assertTrue(Schema::hasTable($table . '_history'));
        $this->assertNotSame([], app(History::class)->trackedColumns($table));
    }

    public function test_the_pivot_tables_have_history_tables(): void
    {
        foreach ([Product::CATEGORY_PIVOT, FeatureValue::PRODUCT_PIVOT, FeatureValue::VARIANT_PIVOT] as $table) {
            $this->assertTrue(Schema::hasTable($table . '_history'), $table);
        }
    }
}
