<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shop_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 10, 2);
            $table->enum('discount_type', ['none', 'percent', 'flat'])->default('none');
            $table->decimal('discount_value', 10, 2)->default(0);
            $table->decimal('discounted_price', 10, 2)->storedAs(
                "CASE WHEN discount_type = 'percent' THEN GREATEST(0, price - (price * discount_value / 100)) WHEN discount_type = 'flat' THEN GREATEST(0, price - discount_value) ELSE price END"
            );
            $table->integer('stock_quantity')->default(0);
            $table->enum('stock_status', ['in_stock', 'out_of_stock', 'limited'])->default('in_stock');
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamp('last_confirmed_at')->nullable();
            $table->timestamps();

            $table->unique(['shop_id', 'product_id']);
            $table->index(['product_id', 'is_active', 'stock_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_listings');
    }
};
