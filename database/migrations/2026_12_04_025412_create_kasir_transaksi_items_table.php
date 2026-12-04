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
        Schema::create('kasir_transaksi_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_transaksi_id')
                ->constrained('kasir_transaksis')
                ->cascadeOnDelete();
            $table->foreignId('sparepart_id')
                ->nullable()
                ->constrained('spareparts')
                ->nullOnDelete();
            $table->string('kode_sparepart', 50)->nullable();
            $table->string('nama_sparepart', 150);
            $table->string('satuan', 100)->nullable();
            $table->decimal('jumlah', 15, 3);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->timestamps();

            $table->index(['kasir_transaksi_id', 'sparepart_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kasir_transaksi_items');
    }
};
