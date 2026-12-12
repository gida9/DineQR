<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('qr_modifier_groups', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('restaurant_id');
            $t->unsignedBigInteger('product_id');

            $t->foreign(
                ['restaurant_id', 'product_id'],
                'qr_modifier_group_product_fk'
            )->references(['restaurant_id', 'id'])
             ->on('qr_products')
             ->cascadeOnDelete();

            $t->string('name', 120);
            $t->string('name_ar', 120)->nullable();
            $t->unsignedSmallInteger('min_choices')->default(0);
            $t->unsignedSmallInteger('max_choices')->default(1);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['restaurant_id', 'id']);
            $t->index(['product_id', 'is_active']);
        });

        Schema::create('qr_modifier_options', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('restaurant_id');
            $t->unsignedBigInteger('group_id');

            $t->foreign(
                ['restaurant_id', 'group_id'],
                'qr_modifier_option_group_fk'
            )->references(['restaurant_id', 'id'])
             ->on('qr_modifier_groups')
             ->cascadeOnDelete();

            $t->string('name', 120);
            $t->string('name_ar', 120)->nullable();
            $t->unsignedBigInteger('price_cents')->default(0);
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->index(['group_id', 'is_active']);
        });

        Schema::table('qr_order_items', function (Blueprint $t) {
            $t->json('modifier_snapshot')->nullable();
            $t->unsignedBigInteger('base_price_cents')->nullable();
            $t->unsignedBigInteger('modifier_total_cents')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('qr_order_items', function (Blueprint $t) {
            $t->dropColumn([
                'modifier_snapshot',
                'base_price_cents',
                'modifier_total_cents',
            ]);
        });

        Schema::dropIfExists('qr_modifier_options');
        Schema::dropIfExists('qr_modifier_groups');
    }
};
