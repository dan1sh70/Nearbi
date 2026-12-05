<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('is_verified');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->unsignedBigInteger('views_count')->default(0)->after('is_verified');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });

        Schema::table('shops', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });
    }
};
