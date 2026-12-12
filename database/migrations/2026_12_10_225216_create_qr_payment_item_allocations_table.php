<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_payment_item_allocations', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('payment_id');
            $table->unsignedBigInteger('order_id');

            $table->unsignedBigInteger('order_item_id')->nullable();

            // Each selected item unit gets its own allocation row.
            // Null item/unit is allowed for custom-amount allocations.
            $table->unsignedSmallInteger('unit_number')->nullable();

            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedBigInteger('amount_cents');

            $table->string('allocation_type', 20)->default('item');

            $table->timestamps();

            $table->foreign('payment_id')
                ->references('id')
                ->on('qr_payments')
                ->restrictOnDelete();

            $table->foreign('order_id')
                ->references('id')
                ->on('qr_orders')
                ->restrictOnDelete();

            $table->foreign('order_item_id')
                ->references('id')
                ->on('qr_order_items')
                ->restrictOnDelete();

            // A physical unit of an order item can only be allocated once.
            $table->unique(
                ['order_item_id', 'unit_number'],
                'qr_payment_item_unit_unique'
            );

            $table->index(
                ['restaurant_id', 'order_id'],
                'qr_payment_allocations_order_idx'
            );

            $table->index(
                ['payment_id', 'allocation_type'],
                'qr_payment_allocations_payment_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_payment_item_allocations');
    }
};
