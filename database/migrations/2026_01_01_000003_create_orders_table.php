<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('subtotal_paise');
            $table->unsignedInteger('tax_paise');
            $table->unsignedInteger('grand_total_paise');
            $table->unsignedInteger('amount_tendered_paise')->nullable();
            $table->unsignedInteger('change_due_paise')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            // Snapshots: later price/tax changes must not rewrite history.
            $table->unsignedInteger('unit_price_paise');
            $table->decimal('tax_percent', 5, 2);
            $table->unsignedInteger('line_subtotal_paise');
            $table->unsignedInteger('line_tax_paise');
            $table->unsignedInteger('line_total_paise');
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
        });

        // Supporting table: an audit trail of every stock change.
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->integer('change');                          // negative = sold
            $table->unsignedInteger('stock_after');
            $table->string('reason')->default('order');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
