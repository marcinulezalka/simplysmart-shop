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

namespace Simplysmart\Shop\Tests\Integration\Catalog;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Simplysmart\Shop\Catalog\ProductImages;

/**
 * Zdjęcia produktów: walidacja przed dekodowaniem (typ, wymiary), zapis jako WebP w szerokościach z configu bez
 * powiększania, kolejność w galerii, adresy i usuwanie plików.
 */
class ProductImagesTest extends CatalogTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    public function test_an_upload_is_stored_as_webp_in_each_width_without_upscaling(): void
    {
        $product = $this->product();
        $images = $this->app->make(ProductImages::class);

        $image = $images->store($product, UploadedFile::fake()->image('sukienka.jpg', 1200, 900), alt: ['pl' => 'Sukienka z przodu']);
        $second = $images->store($product, UploadedFile::fake()->image('tyl.png', 600, 800));

        $this->assertSame([1200, 900], [$image->width, $image->height]);
        $this->assertSame('Sukienka z przodu', $image->translatedName('pl'));
        $this->assertSame([1, 2], [$image->sort_order, $second->sort_order]);
        $this->assertStringStartsWith('shop/products/' . $product->token . '/', $image->path);

        foreach ([400 => 400, 800 => 800, 1600 => 1200] as $width => $expected) {
            $file = $image->path . '-' . $width . '.webp';
            Storage::disk('public')->assertExists($file);
            $size = getimagesizefromstring((string) Storage::disk('public')->get($file));
            $this->assertIsArray($size);
            $this->assertSame(['image/webp', $expected], [$size['mime'], $size[0]]);
        }

        $this->assertStringEndsWith($image->path . '-800.webp', $images->url($image, 500));
        $this->assertStringContainsString('-1600.webp 1600w', $images->srcset($image));
    }

    public function test_files_are_rejected_before_decoding_when_too_small_or_not_an_image(): void
    {
        $rules = ['photo' => $this->app->make(ProductImages::class)->rules()];

        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('ok.webp', 800, 800)], $rules)->passes());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('maly.jpg', 100, 100)], $rules)->fails());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->image('duzy.jpg', 5200, 300)], $rules)->fails());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->create('ulotka.pdf', 50, 'application/pdf')], $rules)->fails());
        $this->assertTrue(Validator::make(['photo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], $rules)->fails());
    }

    public function test_deleting_an_image_removes_its_files(): void
    {
        $images = $this->app->make(ProductImages::class);
        $image = $images->store($this->product(), UploadedFile::fake()->image('sukienka.jpg', 800, 600));

        $images->delete($image);

        $this->assertSoftDeleted($image);
        Storage::disk('public')->assertMissing($image->path . '-400.webp');
    }
}
