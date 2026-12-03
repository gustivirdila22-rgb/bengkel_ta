<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'pelanggans',
            'kendaraans',
            'kategori_jasa',
            'jasa_servis',
            'satuan_spareparts',
            'merk_kendaraans',
        ];

        foreach ($tables as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreignId('user_id')
                    ->nullable()
                    ->constrained()
                    ->cascadeOnDelete();
            });

            DB::table($tableName)
                ->whereNull('user_id')
                ->update(['user_id' => DB::table('users')->min('id')]);
        }

        DB::table('spareparts')
            ->whereNull('user_id')
            ->update(['user_id' => DB::table('users')->min('id')]);

        Schema::table('spareparts', function (Blueprint $table): void {
            $table->dropUnique('spareparts_kode_sparepart_unique');
            $table->unique(['user_id', 'kode_sparepart']);
        });

        Schema::table('kendaraans', function (Blueprint $table): void {
            $table->dropUnique('kendaraans_nomor_polisi_unique');
            $table->unique(['user_id', 'nomor_polisi']);
        });

        Schema::table('kategori_jasa', function (Blueprint $table): void {
            $table->dropUnique('kategori_jasa_kode_kategori_unique');
            $table->unique(['user_id', 'kode_kategori']);
        });

        Schema::table('jasa_servis', function (Blueprint $table): void {
            $table->dropUnique('jasa_servis_kode_jasa_unique');
            $table->unique(['user_id', 'kode_jasa']);
        });

        Schema::table('satuan_spareparts', function (Blueprint $table): void {
            $table->dropUnique('satuan_spareparts_kode_unique');
            $table->unique(['user_id', 'kode']);
        });

        Schema::table('merk_kendaraans', function (Blueprint $table): void {
            $table->dropUnique('merk_kendaraans_kode_unique');
            $table->dropUnique('merk_kendaraans_nama_unique');
            $table->unique(['user_id', 'kode']);
            $table->unique(['user_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::table('spareparts', function (Blueprint $table): void {
            $table->dropUnique('spareparts_user_id_kode_sparepart_unique');
            $table->unique('kode_sparepart');
        });

        Schema::table('kendaraans', function (Blueprint $table): void {
            $table->dropUnique('kendaraans_user_id_nomor_polisi_unique');
            $table->unique('nomor_polisi');
        });

        Schema::table('kategori_jasa', function (Blueprint $table): void {
            $table->dropUnique('kategori_jasa_user_id_kode_kategori_unique');
            $table->unique('kode_kategori');
        });

        Schema::table('jasa_servis', function (Blueprint $table): void {
            $table->dropUnique('jasa_servis_user_id_kode_jasa_unique');
            $table->unique('kode_jasa');
        });

        Schema::table('satuan_spareparts', function (Blueprint $table): void {
            $table->dropUnique('satuan_spareparts_user_id_kode_unique');
            $table->unique('kode');
        });

        Schema::table('merk_kendaraans', function (Blueprint $table): void {
            $table->dropUnique('merk_kendaraans_user_id_kode_unique');
            $table->dropUnique('merk_kendaraans_user_id_nama_unique');
            $table->unique('kode');
            $table->unique('nama');
        });

        foreach ([
            'pelanggans',
            'kendaraans',
            'kategori_jasa',
            'jasa_servis',
            'satuan_spareparts',
            'merk_kendaraans',
        ] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }
    }
};
