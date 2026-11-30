
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merek_spareparts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kode_merek');
            $table->string('nama_merek');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'kode_merek']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merek_spareparts');
    }
};
