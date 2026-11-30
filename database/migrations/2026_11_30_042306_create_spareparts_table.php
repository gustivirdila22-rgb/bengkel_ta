<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spareparts', function (Blueprint $table) {
            $table->id();

            $table->string('kode_sparepart', 50)->unique();
            $table->string('nama_sparepart', 150);

            $table->foreignId('satuan_sparepart_id')
                ->constrained('satuan_spareparts')
                ->restrictOnDelete();

            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);

            $table->decimal('harga_beli', 15, 2)->default(0);
            $table->decimal('harga_jual', 15, 2)->default(0);

            $table->string('kategori', 100)->nullable();
            $table->string('merk', 100)->nullable();
            $table->text('deskripsi')->nullable();

            $table->boolean('aktif')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spareparts');
    }
};