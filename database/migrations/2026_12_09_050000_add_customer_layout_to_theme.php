<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('qr_theme_settings', function (Blueprint $table) {
            $table->string('customer_layout', 20)->default('clean');
        });
    }
    public function down(): void {
        Schema::table('qr_theme_settings', function (Blueprint $table) {
            $table->dropColumn('customer_layout');
        });
    }
};
