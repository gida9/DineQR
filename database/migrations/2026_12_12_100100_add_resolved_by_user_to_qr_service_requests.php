<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('qr_service_requests', function (Blueprint $table) {
            $table->foreignId('resolved_by_user_id')
                ->nullable()
                ->after('resolved_by')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('qr_service_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resolved_by_user_id');
        });
    }
};
