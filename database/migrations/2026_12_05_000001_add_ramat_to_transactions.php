<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fiziksel has altın hareketi işareti: müşteriden teslim alınan (ör. satış için verilen) ya da
 * müşteriye teslim edilen has altın. İşaretli has hareketleri "ramatta kalan has" hesabına girer.
 * Devir, düzeltme gibi kağıt üzerindeki has kayıtları işaretlenmez.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->boolean('ramat')->default(false)->after('description');
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('ramat');
        });
    }
};
