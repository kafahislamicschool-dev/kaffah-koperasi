<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cek agar tidak error jika kolom users sudah terbuat di percobaan sebelumnya
        if (!Schema::hasColumn('users', 'bank_name')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('bank_name')->nullable()->after('role');
                $table->string('bank_account')->nullable()->after('bank_name');
                $table->string('bank_account_name')->nullable()->after('bank_account');
            });
        }

        Schema::table('catering_contracts', function (Blueprint $table) {
            // Tempatkan payment_status setelah harga_per_porsi
            $table->enum('payment_status', ['belum_lunas', 'lunas'])->default('belum_lunas')->after('harga_per_porsi');
            $table->string('payment_proof_path')->nullable()->after('payment_status');
            $table->timestamp('paid_at')->nullable()->after('payment_proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['bank_name', 'bank_account', 'bank_account_name']);
        });

        Schema::table('catering_contracts', function (Blueprint $table) {
            $table->dropColumn(['payment_status', 'payment_proof_path', 'paid_at']);
        });
    }
};