<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StokRuangan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'stok_ruangan';

    protected $fillable = [
        'ruangan_id',
        'barang_id',
        'stok_baik',
        'stok_kurang_baik',
        'stok_rusak',
    ];

    protected $casts = [
        'ruangan_id' => 'integer',
        'barang_id' => 'integer',
        'stok_baik' => 'integer',
        'stok_kurang_baik' => 'integer',
        'stok_rusak' => 'integer',
        'deleted_at' => 'datetime',
    ];

    public function ruangan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id');
    }

    public function total(): int
    {
        return (int) $this->stok_baik + (int) $this->stok_kurang_baik + (int) $this->stok_rusak;
    }
}
