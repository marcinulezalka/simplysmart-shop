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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Catalog\TranslationSync;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;
use Simplysmart\Shop\Models\PageTranslation;

/**
 * Strony witryny organizacji: lista (strona główna pierwsza), wyszukanie po tokenie, zapis z treścią w językach sklepu
 * (Catalog\TranslationSync — slug unikalny w organizacji i języku) i jedną stroną główną w organizacji, usunięcie
 * (miękkie, bez strony głównej; odnośniki stopki do strony znikają razem z nią). Jedna transakcja na zmianę.
 */
final readonly class PageManagement
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return Collection<int, Page>
     */
    public function all(Organization $organization): Collection
    {
        $query = Page::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->with('translations')->withCount('sections');
        $query->orderByDesc(ColumnNames::IS_DEFAULT)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::NAME);

        return $query->get();
    }

    public function find(Organization $organization, string $token): ?Page
    {
        $query = Page::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function create(Organization $organization, PageData $data): Page
    {
        return $this->database->transaction(function () use ($organization, $data): Page {
            $page = (new Page())->forceFill([Organization::FOREIGN_KEY => $organization->id]);
            $this->fill($page, $data);

            return $page;
        });
    }

    public function update(Page $page, PageData $data): void
    {
        $this->database->transaction(fn() => $this->fill($page, $data));
    }

    /**
     * @throws ValidationException gdy strona jest stroną główną
     */
    public function delete(Page $page): void
    {
        if ($page->is_default) {
            throw ValidationException::withMessages(['page' => text('shop::admin.pages.home_locked')]);
        }

        $this->database->transaction(static function () use ($page): void {
            $links = FooterLink::query();
            $links->where(Page::FOREIGN_KEY, $page->id)->get()->each(static fn(FooterLink $link) => $link->delete());
            $page->delete();
        });
    }

    private function fill(Page $page, PageData $data): void
    {
        $page->forceFill([
            ColumnNames::NAME => $data->name,
            ColumnNames::IS_ACTIVE => $data->active,
            ColumnNames::IS_DEFAULT => $data->home,
            ColumnNames::SORT_ORDER => $data->sortOrder,
        ])->save();

        if ($data->home) {
            $others = Page::query();
            $others->where(Organization::FOREIGN_KEY, $page->organization_id)->whereKeyNot($page->id)->update([ColumnNames::IS_DEFAULT => false]);
        }

        TranslationSync::sync(PageTranslation::class, Page::FOREIGN_KEY, $page->id, $page->organization_id, $data->contents);
    }
}
