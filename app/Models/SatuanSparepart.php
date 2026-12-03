<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SatuanSparepart extends Model
{
    protected $table = 'satuan_spareparts';

    protected $fillable = [
        'user_id',
        'kode',
        'nama',
        'aktif',
    ];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function spareparts(): HasMany
    {
        return $this->hasMany(Sparepart::class, 'satuan_sparepart_id');
    }
}
