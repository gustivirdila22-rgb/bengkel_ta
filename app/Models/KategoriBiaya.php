<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KategoriBiaya extends Model
{
    protected $table = 'kategori_biayas';

    protected $fillable = [
        'user_id',
        'kode_kategori',
        'nama_kategori',
        'arah_transaksi',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}