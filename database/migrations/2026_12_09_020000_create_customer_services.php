<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('qr_service_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('restaurant_id');
            $t->unsignedBigInteger('session_id');

            $t->foreign(
                ['restaurant_id', 'session_id'],
                'qr_service_session_fk'
            )->references(['restaurant_id', 'id'])
             ->on('qr_table_sessions')
             ->restrictOnDelete();

            $t->string('type', 20);
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('resolved_by')->nullable();
            $t->string('resolved_by_name', 100)->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamps();

            $t->index(['restaurant_id', 'status']);
            $t->index(['session_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_service_requests');
    }
};
