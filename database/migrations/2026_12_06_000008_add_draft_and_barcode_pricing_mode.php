<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_listings', function (Blueprint $table) {
            $table->boolean('is_draft')->default(false)->after('is_active');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->string('barcode_pricing_mode', 20)->default('immediate')->after('supports_ordering');
        });
    }

    public function down(): void
    {
        Schema::table('shop_listings', function (Blueprint $table) {
            $table->dropColumn('is_draft');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('barcode_pricing_mode');
        });
    }
};
