<?php

namespace App\Models;

use Database\Factories\KasirTransaksiFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KasirTransaksi extends Model
{
    /** @use HasFactory<KasirTransaksiFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'pelanggan_id',
        'nomor_nota',
        'nomor_polisi',
        'status',
        'subtotal',
        'diskon_input',
        'kenakan_ppn',
        'diskon',
        'ppn',
        'total',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'diskon_input' => 'decimal:2',
            'kenakan_ppn' => 'boolean',
            'diskon' => 'decimal:2',
            'ppn' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(KasirTransaksiItem::class);
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(KasirPembayaran::class);
    }
}
