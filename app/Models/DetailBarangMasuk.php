<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailBarangMasuk extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'detail_barang_masuk';

    protected $fillable = [
        'barang_masuk_id',
        'barang_id',
        'jumlah_baik',
        'jumlah_kurang_baik',
        'jumlah_rusak',
    ];

    protected $casts = [
        'barang_masuk_id' => 'integer',
        'barang_id' => 'integer',
        'jumlah_baik' => 'integer',
        'jumlah_kurang_baik' => 'integer',
        'jumlah_rusak' => 'integer',
    ];

    public function barangMasuk(): BelongsTo
    {
        return $this->belongsTo(BarangMasuk::class, 'barang_masuk_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
