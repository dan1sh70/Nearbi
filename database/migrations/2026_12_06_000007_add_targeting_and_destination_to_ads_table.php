<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->date('start_date')->nullable()->after('placement');
            $table->date('end_date')->nullable()->after('start_date');
            $table->string('target_location', 120)->nullable()->after('end_date');
            $table->string('target_age_group', 40)->nullable()->after('target_location');
            $table->string('target_religion', 60)->nullable()->after('target_age_group');
            $table->string('destination_type', 30)->default('storefront')->after('target_url');
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn([
                'start_date',
                'end_date',
                'target_location',
                'target_age_group',
                'target_religion',
                'destination_type',
            ]);
        });
    }
};
