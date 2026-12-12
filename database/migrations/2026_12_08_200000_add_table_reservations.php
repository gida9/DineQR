<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_tables', function (Blueprint $table) {
            $table->timestamp('reserved_until')->nullable();
            $table->string('reservation_name', 120)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('qr_tables', function (Blueprint $table) {
            $table->dropColumn([
                'reserved_until',
                'reservation_name',
            ]);
        });
    }
};
