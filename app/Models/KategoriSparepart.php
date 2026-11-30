<?php

namespace App\Models;


use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriSparepart extends Model
{
    protected $fillable = [
        'user_id',
        'kode_kategori',
        'nama_kategori',
        'parent_id',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    // RELASI KELOMPOK INDUK
    public function parent(): BelongsTo
    {
        return $this->belongsTo(
            self::class,
            'parent_id'
        );
    }

    // RELASI SUBKATEGORI
    public function children(): HasMany
    {
        return $this->hasMany(
            self::class,
            'parent_id'
        );
    }

    // RELASI USER
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
