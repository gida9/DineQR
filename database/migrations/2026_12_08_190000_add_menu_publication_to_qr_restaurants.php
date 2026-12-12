<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_restaurants', function (Blueprint $table) {
            $table->boolean('menu_published')->default(false);
            $table->timestamp('menu_published_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('qr_restaurants', function (Blueprint $table) {
            $table->dropColumn([
                'menu_published',
                'menu_published_at',
            ]);
        });
    }
};
