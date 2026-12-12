<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_table_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->unsignedBigInteger('table_id');

            $table->foreign(
                ['restaurant_id', 'table_id'],
                'qr_session_table_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_tables')
                ->restrictOnDelete();

            $table->uuid('session_key')->unique();
            $table->string('status', 30)->default('open');
            $table->unsignedSmallInteger('guest_count')->default(1);

            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();

            $table->timestamps();

            $table->unique(['restaurant_id', 'id']);
            $table->unique(
                ['restaurant_id', 'table_id', 'id'],
                'qr_session_table_id_unique'
            );

            $table->index(['restaurant_id', 'status']);
            $table->index(['table_id', 'status']);
        });

        Schema::create('qr_kitchen_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->string('name')->nullable();
            $table->string('code', 64)->unique();
            $table->string('token_hash', 64)->unique();
            $table->string('password_hash');

            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();
        });

        Schema::create('qr_waiter_links', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('code', 64)->unique();
            $table->string('name');
            $table->string('password_hash');

            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_used_at')->nullable();

            $table->timestamps();

            $table->unique(['restaurant_id', 'id']);
        });

        Schema::create('qr_drive_thru_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->string('token', 120)->unique();
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();

            $table->timestamps();
        });

        Schema::table('qr_tokens', function (Blueprint $table) {
            $table->unique(
                ['restaurant_id', 'id'],
                'qr_tokens_restaurant_id_unique'
            );
        });

        Schema::create('qr_orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->unsignedBigInteger('table_id')->nullable();
            $table->unsignedBigInteger('session_id')->nullable();
            $table->unsignedBigInteger('token_id')->nullable();
            $table->unsignedBigInteger('waiter_link_id')->nullable();

            $table->foreign(
                ['restaurant_id', 'table_id'],
                'qr_order_table_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_tables')
                ->restrictOnDelete();

            $table->foreign(
                ['restaurant_id', 'table_id', 'session_id'],
                'qr_order_session_fk'
            )->references(['restaurant_id', 'table_id', 'id'])
                ->on('qr_table_sessions')
                ->restrictOnDelete();

            $table->foreign(
                ['restaurant_id', 'token_id'],
                'qr_order_token_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_tokens')
                ->restrictOnDelete();

            $table->foreign(
                ['restaurant_id', 'waiter_link_id'],
                'qr_order_waiter_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_waiter_links')
                ->restrictOnDelete();

            $table->string('code', 64);
            $table->uuid('public_id')->unique();

            $table->string('source', 30)->default('qr');
            $table->string('order_type', 30)->default('dine_in');

            $table->string('customer_name')->nullable();
            $table->string('customer_phone')->nullable();

            $table->string('car_type')->nullable();
            $table->string('car_color')->nullable();

            $table->string('waiter_name')->nullable();
            $table->text('waiter_note')->nullable();
            $table->text('notes')->nullable();

            $table->string('status', 30)->default('pending');

            $table->string('payment_status', 30)->default('unpaid');
            $table->string('payment_mode', 30)->nullable();

            $table->string('currency', 3)->default('SAR');

            $table->decimal('subtotal', 12, 2)->unsigned()->default(0);
            $table->decimal('discount_total', 12, 2)->unsigned()->default(0);
            $table->decimal('tax_total', 12, 2)->unsigned()->default(0);
            $table->decimal('total', 12, 2)->unsigned()->default(0);
            $table->decimal('paid_total', 12, 2)->unsigned()->default(0);

            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('paid_at')->nullable();

            $table->text('cancellation_reason')->nullable();

            $table->timestamps();

            $table->unique(['restaurant_id', 'code']);
            $table->unique(['restaurant_id', 'id']);

            $table->index(['restaurant_id', 'status']);
            $table->index(['restaurant_id', 'payment_status']);
            $table->index(['restaurant_id', 'created_at']);
        });

        Schema::create('qr_order_items', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('restaurant_id');
            $table->unsignedBigInteger('qr_order_id');
            $table->unsignedBigInteger('product_id')->nullable();

            $table->foreign(
                ['restaurant_id', 'qr_order_id'],
                'qr_item_order_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_orders')
                ->cascadeOnDelete();

            $table->foreign(
                ['restaurant_id', 'product_id'],
                'qr_item_product_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_products')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('name_ar')->nullable();

            $table->unsignedInteger('qty')->default(1);
            $table->decimal('price', 12, 2)->unsigned();
            $table->decimal('subtotal', 12, 2)->unsigned();

            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_order_items');
        Schema::dropIfExists('qr_orders');

        Schema::table('qr_tokens', function (Blueprint $table) {
            $table->dropUnique('qr_tokens_restaurant_id_unique');
        });

        Schema::dropIfExists('qr_drive_thru_tokens');
        Schema::dropIfExists('qr_waiter_links');
        Schema::dropIfExists('qr_kitchen_tokens');
        Schema::dropIfExists('qr_table_sessions');
    }
};
