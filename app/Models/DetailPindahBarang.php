<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailPindahBarang extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'detail_pindah_barang';

    protected $fillable = [
        'pindah_barang_id',
        'barang_id',
        'jumlah_baik',
        'jumlah_kurang_baik',
        'jumlah_rusak',
    ];

    protected $casts = [
        'pindah_barang_id' => 'integer',
        'barang_id' => 'integer',
        'jumlah_baik' => 'integer',
        'jumlah_kurang_baik' => 'integer',
        'jumlah_rusak' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function pindahBarang(): BelongsTo
    {
        return $this->belongsTo(PindahBarang::class, 'pindah_barang_id');
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
