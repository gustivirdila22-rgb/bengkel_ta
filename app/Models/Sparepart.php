<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Sparepart extends Model
{
    protected $table = 'spareparts';

    protected $fillable = [
        'kode_sparepart',
        'nama_sparepart',
        'satuan_sparepart_id',
        'stok',
        'stok_minimum',
        'harga_beli',
        'harga_jual',
        'kategori',
        'merk',
        'deskripsi',
        'aktif',
    ];

    protected $casts = [
        'stok' => 'integer',
        'stok_minimum' => 'integer',
        'harga_beli' => 'decimal:2',
        'harga_jual' => 'decimal:2',
        'aktif' => 'boolean',
    ];

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(
            SatuanSparepart::class,
            'satuan_sparepart_id'
        );
    }
}