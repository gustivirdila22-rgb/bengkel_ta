
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_spareparts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('kode_kategori', 30);
            $table->string('nama_kategori');

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('kategori_spareparts')
                ->nullOnDelete();

            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'kode_kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kategori_spareparts');
    }
};
