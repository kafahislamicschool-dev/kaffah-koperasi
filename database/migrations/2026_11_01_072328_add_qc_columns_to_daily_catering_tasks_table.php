<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_catering_tasks', function (Blueprint $table) {
            // Status: belum_input, menunggu_review, revisi, disetujui
            $table->string('status_menu')->default('belum_input')->after('status');
            $table->text('catatan_admin')->nullable()->after('status_menu');
        });
    }

    public function down(): void
    {
        Schema::table('daily_catering_tasks', function (Blueprint $table) {
            $table->dropColumn(['status_menu', 'catatan_admin']);
        });
    }
};