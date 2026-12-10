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

namespace Simplysmart\Shop\Models;

use Simplysmart\Polygon\Models\Concerns\HasI18n;
use Simplysmart\Polygon\Models\DataModel;
use Simplysmart\Shop\Models\Relations\BelongsToProduct;
use Simplysmart\Shop\Models\Relations\BelongsToVariant;

/**
 * Zdjęcie produktu (`shop_product_images`): pliki WebP w rozmiarach Catalog\ProductImages::WIDTHS na dysku
 * `shop.catalog.images.disk` pod `path` (katalog i token, bez rozmiaru i rozszerzenia), wymiary oryginału po obróceniu
 * według EXIF, opcjonalny wariant (zdjęcie koloru), kolejność w galerii (`sort_order`; pierwsze — okładka),
 * tekst alternatywny w językach sklepu w `json_i18n`.
 *
 * @property int $product_id
 * @property int|null $variant_id
 * @property string $path
 * @property int $width
 * @property int $height
 * @property-read Product|null $product
 */
final class ProductImage extends DataModel
{
    use BelongsToProduct;
    use BelongsToVariant;
    use HasI18n;

    public const string TABLE = 'shop_product_images';

    public const string PATH = 'path';

    public const string WIDTH = 'width';

    public const string HEIGHT = 'height';

    protected $table = self::TABLE;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_active' => true];

    public function translationFallback(): string
    {
        return '';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            Product::FOREIGN_KEY => 'integer',
            Variant::FOREIGN_KEY => 'integer',
            self::PATH => 'string',
            self::WIDTH => 'integer',
            self::HEIGHT => 'integer',
        ];
    }
}
