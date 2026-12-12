<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_restaurants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('theme')->default('default');
            $table->string('currency', 3)->default('SAR');
            $table->string('timezone')->default('Asia/Riyadh');
            $table->string('locale', 5)->default('en');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('qr_restaurant_users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->string('role', 30)->index();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['restaurant_id', 'user_id']);
        });

        Schema::create('qr_tables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('code', 50);
            $table->unsignedSmallInteger('capacity')->default(4);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['restaurant_id', 'code']);
            $table->unique(['restaurant_id', 'id']);
        });

        Schema::create('qr_menu_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['restaurant_id', 'id']);
        });

        Schema::create('qr_products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->unsignedBigInteger('qr_menu_category_id');

            $table->foreign(
                ['restaurant_id', 'qr_menu_category_id'],
                'qr_product_category_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_menu_categories')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('name_ar')->nullable();
            $table->text('description')->nullable();
            $table->text('description_ar')->nullable();
            $table->decimal('price', 12, 2)->unsigned()->default(0);
            $table->string('image_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['restaurant_id', 'is_active']);
            $table->unique(['restaurant_id', 'id']);
        });

        Schema::create('qr_tokens', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->constrained('qr_restaurants')
                ->restrictOnDelete();

            $table->unsignedBigInteger('table_id')->nullable();

            $table->foreign(
                ['restaurant_id', 'table_id'],
                'qr_token_table_fk'
            )->references(['restaurant_id', 'id'])
                ->on('qr_tables')
                ->restrictOnDelete();

            $table->string('type', 30)->default('dine_in');
            $table->string('token', 120)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->unique(['table_id', 'type']);
            $table->index(['restaurant_id', 'is_active']);
        });

        Schema::create('qr_theme_settings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('restaurant_id')
                ->unique()
                ->constrained('qr_restaurants')
                ->cascadeOnDelete();

            $table->string('logo_path')->nullable();
            $table->string('background_image')->nullable();

            $table->decimal('background_opacity', 4, 2)
                ->default(1);

            $colors = [
                'primary_color',
                'secondary_color',
                'background_color',
                'text_color',
                'heading_color',
                'price_color',
                'header_bg_color',
                'header_text_color',
                'category_bg_color',
                'category_text_color',
                'button_bg_color',
                'button_text_color',
                'muted_text_color',
            ];

            foreach ($colors as $color) {
                $table->string($color, 32)->nullable();
            }

            $table->string('font_family')->nullable();

            $table->unsignedSmallInteger('font_size_base')->default(16);
            $table->unsignedSmallInteger('font_weight')->default(400);
            $table->unsignedSmallInteger('font_size')->default(16);
            $table->unsignedSmallInteger('heading_font_size')->default(24);
            $table->unsignedSmallInteger('description_font_size')->default(14);
            $table->unsignedSmallInteger('logo_size')->default(40);

            $table->string('layout_mode', 20)->default('full');
            $table->unsignedTinyInteger('left_width')->default(50);
            $table->unsignedTinyInteger('right_width')->default(50);

            $table->string('left_bg_type')->default('color');
            $table->string('left_bg_value')->nullable();

            $table->string('right_bg_type')->default('color');
            $table->string('right_bg_value')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_theme_settings');
        Schema::dropIfExists('qr_tokens');
        Schema::dropIfExists('qr_products');
        Schema::dropIfExists('qr_menu_categories');
        Schema::dropIfExists('qr_tables');
        Schema::dropIfExists('qr_restaurant_users');
        Schema::dropIfExists('qr_restaurants');
    }
};
