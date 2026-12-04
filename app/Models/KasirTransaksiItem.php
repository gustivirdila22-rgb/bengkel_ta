<?php

namespace App\Models;

use Database\Factories\KasirTransaksiItemFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KasirTransaksiItem extends Model
{
    /** @use HasFactory<KasirTransaksiItemFactory> */
    use HasFactory;

    protected $fillable = [
        'kasir_transaksi_id',
        'sparepart_id',
        'kode_sparepart',
        'nama_sparepart',
        'satuan',
        'jumlah',
        'harga_satuan',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'jumlah' => 'decimal:3',
            'harga_satuan' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    public function transaksi(): BelongsTo
    {
        return $this->belongsTo(KasirTransaksi::class, 'kasir_transaksi_id');
    }

    public function sparepart(): BelongsTo
    {
        return $this->belongsTo(Sparepart::class);
    }
}
