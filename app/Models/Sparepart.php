<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Sparepart extends Model
{
    protected $table = 'spareparts';

    protected $fillable = [
        'user_id',
        'kode_sparepart',
        'nama_sparepart',
        'satuan_sparepart_id',
        'kategori_sparepart_id',
        'merek_sparepart_id',
        'lokasi_stok_id',
        'nomor_part',
        'barcode',
        'cocok_untuk',
        'stok',
        'stok_minimum',
        'harga_beli',
        'harga_jual',
        'kategori',
        'merk',
        'deskripsi',
        'catatan',
        'kelola_stok',
        'boleh_pecahan',
        'aktif',
    ];

    protected function casts(): array
    {
        return [
            'stok' => 'decimal:3',
            'stok_minimum' => 'decimal:3',
            'harga_beli' => 'decimal:2',
            'harga_jual' => 'decimal:2',
            'kelola_stok' => 'boolean',
            'boleh_pecahan' => 'boolean',
            'aktif' => 'boolean',
        ];
    }

    public function satuan(): BelongsTo
    {
        return $this->belongsTo(SatuanSparepart::class, 'satuan_sparepart_id');
    }

    public function kategoriSparepart(): BelongsTo
    {
        return $this->belongsTo(KategoriSparepart::class, 'kategori_sparepart_id');
    }

    public function merekSparepart(): BelongsTo
    {
        return $this->belongsTo(MerekSparepart::class, 'merek_sparepart_id');
    }

    public function lokasiStok(): BelongsTo
    {
        return $this->belongsTo(LokasiStok::class, 'lokasi_stok_id');
    }

    public function pergerakanStok(): HasMany
    {
        return $this->hasMany(PergerakanStokSparepart::class, 'sparepart_id');
    }
}
