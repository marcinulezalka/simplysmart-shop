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

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Simplysmart\Polygon\Database\Columns;
use Simplysmart\Polygon\Database\History;
use Simplysmart\Polygon\Database\IdSlots;
use Simplysmart\Polygon\Models\Organization;
use Simplysmart\Shop\Models\NewsletterCampaign;
use Simplysmart\Shop\Models\NewsletterConsent;
use Simplysmart\Shop\Models\NewsletterDelivery;
use Simplysmart\Shop\Models\NewsletterSubscriber;
use Simplysmart\Shop\Models\ShopAccount;

/**
 * Newsletter (etap 10c): subskrybenci organizacji z double opt-in, dziennik zgód, kampanie i doręczenia. Tabele
 * z historią; subskrybenci i kampanie z pulą id.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create(NewsletterSubscriber::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->string(NewsletterSubscriber::EMAIL);
            $table->string(NewsletterSubscriber::LOCALE, 5);
            $table->string(NewsletterSubscriber::SOURCE, 20);
            $table->foreignId(ShopAccount::FOREIGN_KEY)->nullable()->constrained(ShopAccount::TABLE)->nullOnDelete();
            $table->timestamp(NewsletterSubscriber::SUBSCRIBED_AT)->nullable();
            $table->timestamp(NewsletterSubscriber::CONFIRMED_AT)->nullable();
            $table->timestamp(NewsletterSubscriber::UNSUBSCRIBED_AT)->nullable();
            Columns::closing($table);
            $table->unique([Organization::FOREIGN_KEY, NewsletterSubscriber::EMAIL]);
        });

        Schema::create(NewsletterConsent::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(NewsletterSubscriber::FOREIGN_KEY)->constrained(NewsletterSubscriber::TABLE)->cascadeOnDelete();
            $table->string(NewsletterConsent::ACTION, 20);
            $table->text(NewsletterConsent::CONSENT_TEXT)->nullable();
            $table->string(NewsletterConsent::IP, 45)->nullable();
            $table->timestamps();
        });

        Schema::create(NewsletterCampaign::TABLE, static function (Blueprint $table): void {
            Columns::base($table);
            $table->foreignId(Organization::FOREIGN_KEY)->constrained(Organization::TABLE)->restrictOnDelete();
            $table->mediumText(NewsletterCampaign::BODY);
            $table->string(NewsletterCampaign::LOCALE, 5)->nullable();
            $table->unsignedInteger(NewsletterCampaign::RECIPIENTS)->default(0);
            $table->unsignedInteger(NewsletterCampaign::SENT)->default(0);
            $table->timestamp(NewsletterCampaign::STARTED_AT)->nullable();
            $table->timestamp(NewsletterCampaign::FINISHED_AT)->nullable();
            Columns::closing($table);
        });

        Schema::create(NewsletterDelivery::TABLE, static function (Blueprint $table): void {
            $table->id();
            $table->foreignId(NewsletterCampaign::FOREIGN_KEY)->constrained(NewsletterCampaign::TABLE)->cascadeOnDelete();
            $table->foreignId(NewsletterSubscriber::FOREIGN_KEY)->constrained(NewsletterSubscriber::TABLE)->cascadeOnDelete();
            $table->timestamps();
            $table->unique([NewsletterCampaign::FOREIGN_KEY, NewsletterSubscriber::FOREIGN_KEY]);
        });

        $history = app(History::class);
        foreach ([NewsletterSubscriber::TABLE, NewsletterCampaign::TABLE] as $table) {
            $history->create($table);
            app(IdSlots::class)->reserve($table);
        }
        $history->create(NewsletterConsent::TABLE);
        $history->create(NewsletterDelivery::TABLE);
    }

    public function down(): void
    {
        $history = app(History::class);
        foreach ([NewsletterDelivery::TABLE, NewsletterCampaign::TABLE, NewsletterConsent::TABLE, NewsletterSubscriber::TABLE] as $table) {
            if (Schema::hasTable($table)) {
                $history->drop($table);
            }
            Schema::dropIfExists($table);
        }
    }
};
