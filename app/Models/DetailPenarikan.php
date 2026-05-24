<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailPenarikan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'detail_barang_keluar';

    protected $fillable = [
        'barang_keluar_id',
        'barang_id',
        'jumlah_baik',
        'jumlah_kurang_baik',
        'jumlah_rusak',
    ];

    protected $casts = [
        'barang_keluar_id' => 'integer',
        'barang_id' => 'integer',
        'jumlah_baik' => 'integer',
        'jumlah_kurang_baik' => 'integer',
        'jumlah_rusak' => 'integer',
    ];

    public function penarikan(): BelongsTo
    {
        return $this->belongsTo(Penarikan::class, 'barang_keluar_id');
    }

    public function barang_keluar(): BelongsTo
    {
        return $this->penarikan();
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
