
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mekaniks', function (Blueprint $table) {
            $table->id();

            // Relasi pemilik bengkel
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            // Data utama karyawan
            $table->string('kode', 30);
            $table->string('nama');
            $table->string('jabatan', 100)->default('Mekanik');
            $table->string('telepon', 25)->nullable();
            $table->string('cabang', 100)->default('Pusat');
            $table->string('shift', 50)->nullable();
            $table->date('tanggal_masuk')->nullable();
            $table->text('alamat')->nullable();
            $table->text('catatan')->nullable();

            // Data tambahan karyawan
            $table->string('nomor_ktp', 16)->nullable();
            $table->decimal('gaji_pokok', 15, 2)->default(0);
            $table->string('bank', 100)->nullable();
            $table->string('nomor_rekening', 50)->nullable();
            $table->string('atas_nama')->nullable();
            $table->string('kontak_darurat')->nullable();
            $table->string('hp_darurat', 25)->nullable();

            // Status karyawan
            $table->boolean('aktif')->default(true);

            // Waktu pembuatan dan perubahan data
            $table->timestamps();

            // Penghapusan data sementara
            $table->softDeletes();

            // Kode karyawan unik untuk setiap bengkel
            $table->unique(['user_id', 'kode']);

            // Optimasi pencarian berdasarkan status
            $table->index(['user_id', 'aktif']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mekaniks');
    }
};
