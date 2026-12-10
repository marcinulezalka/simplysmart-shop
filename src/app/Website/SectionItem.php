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

use Simplysmart\Shop\Enums\Icon;

/**
 * Wyróżnik paska sekcji (Enums\SectionType::TrustBar): ikona i tytuł z podpisem w językach sklepu.
 */
final readonly class SectionItem
{
    /**
     * @param array<string, string> $titles język → tytuł
     * @param array<string, string> $texts język → podpis
     */
    public function __construct(
        public Icon $icon,
        public array $titles,
        public array $texts = [],
    ) {}

    /**
     * @return array{icon: string, title: array<string, string>, text: array<string, string>}
     */
    public function toArray(): array
    {
        return ['icon' => $this->icon->value, 'title' => $this->titles, 'text' => $this->texts];
    }
}
