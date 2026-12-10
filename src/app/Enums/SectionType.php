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

namespace Simplysmart\Shop\Enums;

/**
 * Rodzaj sekcji strony witryny (`shop_page_sections.type`, demo2: pages/home). Widok sekcji:
 * `shop::storefront.sections.<wartość>`, etykieta i podpowiedź panelu: `shop::enums.section_type.*`.
 */
enum SectionType: string
{
    /** Duży baner: nagłówek, tekst, przycisk. */
    case Hero = 'hero';

    /** Kafle kategorii: podkategorie wybranej kategorii albo kategorie główne. */
    case CategoryTiles = 'category-tiles';

    /** Siatka kart produktów: z kategorii (z podkategoriami) albo całego katalogu, w wybranym sortowaniu. */
    case ProductGrid = 'product-grid';

    /** Baner promocyjny z nagłówkiem, tekstem i przyciskiem. */
    case Promo = 'promo';

    /** Pasek wyróżników sklepu (ikona, tytuł, podpis). */
    case TrustBar = 'trust-bar';

    /** Tekst z nagłówkiem (Markdown). */
    case RichText = 'rich-text';

    public function label(): string
    {
        return text('shop::enums.section_type.' . $this->value);
    }
}
