<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_orders', function (Blueprint $table) {
            $table->foreignId('created_by_user_id')
                ->nullable()
                ->after('waiter_link_id')
                ->constrained('users')
                ->nullOnDelete();

            $table->index(
                ['restaurant_id', 'created_by_user_id', 'status'],
                'qr_orders_creator_status_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('qr_orders', function (Blueprint $table) {
            $table->dropIndex('qr_orders_creator_status_idx');
            $table->dropConstrainedForeignId('created_by_user_id');
        });
    }
};
