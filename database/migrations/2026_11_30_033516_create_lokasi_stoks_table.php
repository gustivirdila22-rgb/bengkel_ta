<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lokasi_stoks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('kode_lokasi');
            $table->string('nama_lokasi');
            $table->boolean('aktif')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'kode_lokasi']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lokasi_stoks');
    }
};