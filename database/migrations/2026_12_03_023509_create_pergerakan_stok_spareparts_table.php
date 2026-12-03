<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pergerakan_stok_spareparts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sparepart_id')
                ->constrained('spareparts')
                ->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->decimal('jumlah_masuk', 15, 3)->default(0);
            $table->decimal('jumlah_keluar', 15, 3)->default(0);
            $table->decimal('saldo_awal', 15, 3)->default(0);
            $table->decimal('saldo_akhir', 15, 3)->default(0);
            $table->text('keterangan')->nullable();
            $table->dateTime('tanggal');
            $table->timestamps();

            $table->index(['user_id', 'tanggal']);
            $table->index(['sparepart_id', 'tanggal']);
        });

        DB::table('spareparts')
            ->whereNotNull('user_id')
            ->where('stok', '>', 0)
            ->orderBy('id')
            ->chunkById(500, function ($spareparts): void {
                foreach ($spareparts as $sparepart) {
                    DB::table('pergerakan_stok_spareparts')->insert([
                        'user_id' => $sparepart->user_id,
                        'sparepart_id' => $sparepart->id,
                        'jenis' => 'stok_awal',
                        'jumlah_masuk' => $sparepart->stok,
                        'jumlah_keluar' => 0,
                        'saldo_awal' => 0,
                        'saldo_akhir' => $sparepart->stok,
                        'keterangan' => 'Saldo awal dari data sparepart lama.',
                        'tanggal' => $sparepart->created_at ?? now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pergerakan_stok_spareparts');
    }
};
