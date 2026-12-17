<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Müşteriye özel giriş işçiliği (binde): atölye girişinde ayar milyeminin üstüne eklenir.
 * Örn. 10 → 14 ayar 0,585 yerine 0,595 önerilir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->unsignedSmallInteger('entry_labor_milyem')->default(0)->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropColumn('entry_labor_milyem');
        });
    }
};
