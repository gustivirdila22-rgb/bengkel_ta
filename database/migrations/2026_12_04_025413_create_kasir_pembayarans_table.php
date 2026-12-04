<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('kasir_pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_transaksi_id')
                ->constrained('kasir_transaksis')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('nomor_pembayaran', 40)->nullable();
            $table->string('metode', 20);
            $table->string('akun_tujuan', 30);
            $table->decimal('jumlah', 15, 2);
            $table->decimal('uang_diterima', 15, 2);
            $table->decimal('kembalian', 15, 2)->default(0);
            $table->timestamp('dibayar_pada');
            $table->timestamps();

            $table->unique(['user_id', 'nomor_pembayaran']);
            $table->index(['user_id', 'akun_tujuan', 'dibayar_pada']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kasir_pembayarans');
    }
};
