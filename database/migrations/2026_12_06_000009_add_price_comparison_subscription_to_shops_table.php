<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->boolean('is_price_compare_subscribed')->default(false)->after('barcode_pricing_mode');
            $table->string('price_compare_plan', 40)->nullable()->after('is_price_compare_subscribed');
            $table->timestamp('price_compare_subscribed_at')->nullable()->after('price_compare_plan');
            $table->timestamp('price_compare_expires_at')->nullable()->after('price_compare_subscribed_at');
        });
    }

    public function down(): void
    {
        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn([
                'is_price_compare_subscribed',
                'price_compare_plan',
                'price_compare_subscribed_at',
                'price_compare_expires_at',
            ]);
        });
    }
};
