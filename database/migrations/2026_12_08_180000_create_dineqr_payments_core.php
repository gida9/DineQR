<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_order_splits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('order_id');

            $table->foreign(
                ['restaurant_id', 'order_id'],
                'qr_split_order_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_orders')
                ->restrictOnDelete();

            $table->uuid('public_id')->unique();
            $table->unsignedSmallInteger('split_no');
            $table->unsignedSmallInteger('parts');
            $table->decimal('amount', 12, 2)->unsigned();
            $table->decimal('paid_total', 12, 2)->unsigned()->default(0);
            $table->string('status', 30)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'split_no']);

            $table->unique(
                ['restaurant_id', 'order_id', 'id'],
                'qr_split_order_id_unique'
            );
        });

        Schema::create('qr_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('order_id');
            $table->unsignedBigInteger('split_id')->nullable();

            $table->foreign(
                ['restaurant_id', 'order_id'],
                'qr_payment_order_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_orders')
                ->restrictOnDelete();

            $table->foreign(
                ['restaurant_id', 'order_id', 'split_id'],
                'qr_payment_split_fk'
            )->references(['restaurant_id', 'order_id', 'id'])
                ->on('qr_order_splits')
                ->restrictOnDelete();

            $table->uuid('public_id')->unique();
            $table->string('idempotency_key', 100)->unique();

            $table->string('method', 30);
            $table->string('gateway', 50)->nullable();
            $table->string('reference')->nullable();
            $table->string('gateway_transaction_id')->nullable();

            $table->string('currency', 3)->default('SAR');
            $table->decimal('amount', 12, 2)->unsigned();
            $table->decimal('refunded_amount', 12, 2)->unsigned()->default(0);

            $table->string('status', 30)->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('refunded_at')->nullable();

            $table->foreignId('recorded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->unique(['gateway', 'gateway_transaction_id']);
            $table->index(['restaurant_id', 'status']);
            $table->index(['order_id', 'status']);
            $table->index(['restaurant_id', 'paid_at']);
        });

        Schema::create('qr_order_status_history', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('order_id');

            $table->foreign(
                ['restaurant_id', 'order_id'],
                'qr_history_order_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_orders')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('actor_type', 30)->default('system');
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
            $table->index(['restaurant_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_order_status_history');
        Schema::dropIfExists('qr_payments');
        Schema::dropIfExists('qr_order_splits');
    }
};
