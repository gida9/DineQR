<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('qr_ratings', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('restaurant_id');
            $t->unsignedBigInteger('order_id');

            $t->foreign(
                ['restaurant_id', 'order_id'],
                'qr_rating_order_fk'
            )->references(['restaurant_id', 'id'])
             ->on('qr_orders')
             ->restrictOnDelete();

            $t->unsignedTinyInteger('rating');
            $t->text('comment')->nullable();
            $t->timestamps();

            $t->unique(['restaurant_id', 'order_id']);
            $t->index(['restaurant_id', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_ratings');
    }
};
