
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spareparts', function (Blueprint $table) {
            // Pemilik data bengkel.
            // Nullable agar data sparepart lama tidak bermasalah.
            $table->foreignId('user_id')
                ->nullable()
                ->after('id')
                ->constrained()
                ->cascadeOnDelete();

            // Relasi ke data referensi.
            $table->foreignId('kategori_sparepart_id')
                ->nullable()
                ->after('satuan_sparepart_id')
                ->constrained('kategori_spareparts')
                ->nullOnDelete();

            $table->foreignId('merek_sparepart_id')
                ->nullable()
                ->after('kategori_sparepart_id')
                ->constrained('merek_spareparts')
                ->nullOnDelete();

            $table->foreignId('lokasi_stok_id')
                ->nullable()
                ->after('merek_sparepart_id')
                ->constrained('lokasi_stoks')
                ->nullOnDelete();

            // Identitas tambahan.
            $table->string('nomor_part', 100)->nullable();
            $table->string('barcode', 100)->nullable();
            $table->text('cocok_untuk')->nullable();

            // Pengaturan stok.
            $table->boolean('kelola_stok')->default(true);
            $table->boolean('boleh_pecahan')->default(false);

            // Harga modal dapat menggunakan nama harga_beli
            // yang sudah tersedia di tabel lama.
            $table->text('catatan')->nullable();
        });

        // Mendukung jumlah stok pecahan.
        Schema::table('spareparts', function (Blueprint $table) {
            $table->decimal('stok', 15, 3)->default(0)->change();
            $table->decimal('stok_minimum', 15, 3)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('spareparts', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['kategori_sparepart_id']);
            $table->dropForeign(['merek_sparepart_id']);
            $table->dropForeign(['lokasi_stok_id']);

            $table->dropColumn([
                'user_id',
                'kategori_sparepart_id',
                'merek_sparepart_id',
                'lokasi_stok_id',
                'nomor_part',
                'barcode',
                'cocok_untuk',
                'kelola_stok',
                'boleh_pecahan',
                'catatan',
            ]);
        });

        Schema::table('spareparts', function (Blueprint $table) {
            $table->integer('stok')->default(0)->change();
            $table->integer('stok_minimum')->default(0)->change();
        });
    }
};
