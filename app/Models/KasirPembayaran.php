<?php

namespace App\Models;

use Database\Factories\KasirPembayaranFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasirPembayaran extends Model
{
    /** @use HasFactory<KasirPembayaranFactory> */
    use HasFactory;

    protected $fillable = [
        'kasir_transaksi_id',
        'user_id',
        'nomor_pembayaran',
        'metode',
        'akun_tujuan',
        'jumlah',
        'uang_diterima',
        'kembalian',
        'dibayar_pada',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:2',
            'uang_diterima' => 'decimal:2',
            'kembalian' => 'decimal:2',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(KasirTransaksi::class, 'kasir_transaksi_id');
    }
}
