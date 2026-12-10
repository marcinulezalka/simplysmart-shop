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

namespace Simplysmart\Shop\Queries;

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;

/**
 * Kolumny stopki witryny organizacji: włączone kolumny z włączonymi odnośnikami w kolejności, teksty w języku witryny
 * (bez nich — w domyślnym). Odnośnik do strony prowadzi pod jej adres i znika razem z nią (strona nieopublikowana albo
 * bez treści); kolumna bez odnośników też znika.
 */
final readonly class StorefrontFooter
{
    public function __construct(private StorefrontPages $pages) {}

    /**
     * @return list<array{title: string, links: list<array{label: string, url: string}>}>
     */
    public function columns(Organization $organization, string $locale, string $defaultLocale): array
    {
        $query = FooterColumn::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::IS_ACTIVE, true);
        $query->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);
        $query->with([
            'links' => static fn($links) => $links->where(ColumnNames::IS_ACTIVE, true)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID),
            'links.page' => static fn($pages) => $pages->where(ColumnNames::IS_ACTIVE, true)->with('translations'),
        ]);
        $columns = [];

        foreach ($query->get() as $column) {
            $links = [];

            foreach ($column->links as $link) {
                $url = $this->url($link, $locale, $defaultLocale);

                if ($url !== null) {
                    $links[] = ['label' => self::label($link, $locale, $defaultLocale), 'url' => $url];
                }
            }

            if ($links !== []) {
                $columns[] = ['title' => self::label($column, $locale, $defaultLocale), 'links' => $links];
            }
        }

        return $columns;
    }

    private function url(FooterLink $link, string $locale, string $defaultLocale): ?string
    {
        if ($link->page_id === null) {
            return $link->url;
        }

        return $link->page instanceof Page ? $this->pages->url($link->page, $locale, $defaultLocale) : null;
    }

    private static function label(FooterColumn|FooterLink $record, string $locale, string $defaultLocale): string
    {
        $names = $record->getAttribute(ColumnNames::JSON_I18N);
        $name = is_array($names) ? ($names[$locale] ?? $names[$defaultLocale] ?? null) : null;

        return is_string($name) && $name !== '' ? $name : $record->name;
    }
}
