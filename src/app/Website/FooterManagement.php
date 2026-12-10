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
use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\FooterColumn;
use Simplysmart\Shop\Models\FooterLink;
use Simplysmart\Shop\Models\Page;

/**
 * Kolumny stopki organizacji z odnośnikami: lista w kolejności (z odnośnikami i ich stronami), wyszukanie po tokenie,
 * zapis kolumny (nagłówek w językach w `json_i18n`, nazwa robocza z pierwszego języka) i odnośnika (strona albo
 * adres), usunięcie kolumny razem z odnośnikami.
 */
final readonly class FooterManagement
{
    public function __construct(private ConnectionInterface $database) {}

    /**
     * @return Collection<int, FooterColumn>
     */
    public function columns(Organization $organization): Collection
    {
        $query = FooterColumn::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID);
        $query->with(['links' => static fn($links) => $links->orderBy(ColumnNames::SORT_ORDER)->orderBy(ColumnNames::ID), 'links.page']);

        return $query->get();
    }

    public function findColumn(Organization $organization, string $token): ?FooterColumn
    {
        $query = FooterColumn::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    public function findLink(Organization $organization, string $token): ?FooterLink
    {
        $query = FooterLink::query();
        $query->where(Organization::FOREIGN_KEY, $organization->id)->where(ColumnNames::TOKEN, $token);

        return $query->first();
    }

    /**
     * @param non-empty-array<string, string> $titles język → nagłówek (pierwszy — domyślny)
     */
    public function saveColumn(FooterColumn $column, array $titles, bool $active, int $sortOrder): void
    {
        $column->forceFill([
            ColumnNames::NAME => $titles[array_key_first($titles)],
            ColumnNames::JSON_I18N => $titles,
            ColumnNames::IS_ACTIVE => $active,
            ColumnNames::SORT_ORDER => $sortOrder,
        ])->save();
    }

    public function deleteColumn(FooterColumn $column): void
    {
        $this->database->transaction(static function () use ($column): void {
            $column->links()->get()->each(static fn(FooterLink $link) => $link->delete());
            $column->delete();
        });
    }

    public function saveLink(FooterLink $link, FooterColumn $column, FooterLinkData $data): void
    {
        $link->forceFill([
            FooterColumn::FOREIGN_KEY => $column->id,
            Organization::FOREIGN_KEY => $column->organization_id,
            ColumnNames::NAME => $data->labels[array_key_first($data->labels)],
            ColumnNames::JSON_I18N => $data->labels,
            Page::FOREIGN_KEY => $data->pageId,
            FooterLink::URL => $data->pageId === null ? $data->url : null,
            ColumnNames::IS_ACTIVE => $data->active,
            ColumnNames::SORT_ORDER => $data->sortOrder,
        ])->save();
    }

    public function deleteLink(FooterLink $link): void
    {
        $link->delete();
    }
}
