<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void { Schema::table('qr_theme_settings', function (Blueprint $table) { $table->string('logo_alignment', 10)->default('center'); $table->boolean('logo_card')->default(false); }); }
    public function down(): void { Schema::table('qr_theme_settings', function (Blueprint $table) { $table->dropColumn(['logo_alignment','logo_card']); }); }
};
