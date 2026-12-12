<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('qr_table_bill_shares', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('restaurant_id');
            $t->unsignedBigInteger('session_id');
            $t->foreign(['restaurant_id','session_id'], 'qr_bill_share_session_fk')->references(['restaurant_id','id'])->on('qr_table_sessions')->restrictOnDelete();
            $t->uuid('reference')->unique();
            $t->unsignedSmallInteger('number');
            $t->unsignedBigInteger('amount_cents');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->unique(['session_id','number']);
        });
    }
    public function down(): void { Schema::dropIfExists('qr_table_bill_shares'); }
};
