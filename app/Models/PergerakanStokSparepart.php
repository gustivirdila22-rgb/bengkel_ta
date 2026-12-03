<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PergerakanStokSparepart extends Model
{
    protected $table = 'pergerakan_stok_spareparts';

    protected $fillable = [
        'user_id',
        'sparepart_id',
        'jenis',
        'jumlah_masuk',
        'jumlah_keluar',
        'saldo_awal',
        'saldo_akhir',
        'keterangan',
        'tanggal',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_masuk' => 'decimal:3',
            'jumlah_keluar' => 'decimal:3',
            'saldo_awal' => 'decimal:3',
            'saldo_akhir' => 'decimal:3',
            'tanggal' => 'datetime',
        ];
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class);
    }
}
