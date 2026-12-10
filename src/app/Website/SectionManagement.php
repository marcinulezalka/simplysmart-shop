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

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\Category;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageSection;

/**
 * Sekcje strony witryny: wyszukanie po tokenie w organizacji, dodanie na koniec strony, zapis (opis roboczy z rodzaju
 * i nagłówka), przesunięcie o jedno miejsce w górę albo w dół (zamiana kolejności z sąsiadem; kolejność strony jest
 * przy tym numerowana od nowa) i usunięcie.
 */
final readonly class SectionManagement
{
    public const int UP = -1;

    public const int DOWN = 1;

    public function __construct(private ConnectionInterface $database) {}

    public function find(Organization $organization, string $token): ?PageSection
    {
        $query = PageSection::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function create(Page $page, SectionData $data): PageSection
    {
        return $this->database->transaction(function () use ($page, $data): PageSection {
            $last = PageSection::query();
            $last->where(Page::FOREIGN_KEY, $page->id);
            $section = (new PageSection())->forceFill([
                Page::FOREIGN_KEY => $page->id,
                Organization::FOREIGN_KEY => $page->organization_id,
                ColumnNames::SORT_ORDER => $last->count(),
            ]);
            $this->fill($section, $data);

            return $section;
        });
    }

    public function update(PageSection $section, SectionData $data): void
    {
        $this->database->transaction(fn() => $this->fill($section, $data));
    }

    /**
     * @param self::UP|self::DOWN $direction
     */
    public function move(PageSection $section, int $direction): void
    {
        $this->database->transaction(static function () use ($section, $direction): void {
            $query = PageSection::query();
            $query->where(Page::FOREIGN_KEY, $section->page_id)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);
            $sections = array_values($query->get()->all());
            $index = array_search($section->id, array_map(static fn(PageSection $item): int => $item->id, $sections), true);
            $target = is_int($index) ? $index + $direction : -1;

            if (! is_int($index) || ! isset($sections[$target])) {
                return;
            }

            [$sections[$index], $sections[$target]] = [$sections[$target], $sections[$index]];

            foreach ($sections as $position => $item) {
                if ($item->sort_order !== $position) {
                    $item->forceFill([ColumnNames::SORT_ORDER => $position])->save();
                }
            }
        });
    }

    public function delete(PageSection $section): void
    {
        $this->database->transaction(static fn() => $section->delete());
    }

    private function fill(PageSection $section, SectionData $data): void
    {
        $heading = $data->content === [] ? null : (array_values($data->content)[0][PageSection::HEADING] ?? null);

        $section->forceFill([
            ColumnNames::NAME => Str::limit($data->type->label() . ($heading === null ? '' : ': ' . $heading), 250),
            ColumnNames::IS_ACTIVE => $data->active,
            PageSection::TYPE => $data->type,
            PageSection::STYLE => $data->style,
            Category::FOREIGN_KEY => $data->categoryId,
            PageSection::ITEM_LIMIT => $data->itemLimit,
            PageSection::PRODUCT_SORT => $data->productSort,
            PageSection::LINK_URL => $data->linkUrl,
            PageSection::CONTENT => $data->content === [] ? null : $data->content,
            PageSection::ITEMS => $data->items === [] ? null : array_map(static fn(SectionItem $item): array => $item->toArray(), $data->items),
        ])->save();
    }
}
