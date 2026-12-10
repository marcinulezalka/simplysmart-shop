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

namespace Simplysmart\Shop\Website;

/**
 * Odnośnik stopki z formularza panelu: etykiety w językach sklepu, cel (id strony tej samej organizacji albo adres),
 * widoczność i kolejność.
 */
final readonly class FooterLinkData
{
    /**
     * @param non-empty-array<string, string> $labels język → etykieta (pierwszy — domyślny)
     */
    public function __construct(
        public array $labels,
        public ?int $pageId,
        public ?string $url,
        public bool $active,
        public int $sortOrder,
    ) {}
}
