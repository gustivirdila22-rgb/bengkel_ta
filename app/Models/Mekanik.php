<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mekanik extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'mekaniks';

    protected $fillable = [
        'kode',
        'nama',
        'jabatan',
        'telepon',
        'cabang',
        'shift',
        'tanggal_masuk',
        'alamat',
        'catatan',
        'nomor_ktp',
        'gaji_pokok',
        'bank',
        'nomor_rekening',
        'atas_nama',
        'kontak_darurat',
        'hp_darurat',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'date:Y-m-d',
            'gaji_pokok' => 'decimal:2',
            'aktif' => 'boolean',
        ];
    }

    // Relasi ke akun pemilik bengkel
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
