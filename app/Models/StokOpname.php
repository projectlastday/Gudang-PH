<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class StokOpname extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'stok_opname';

    protected $fillable = [
        'barang_id',
        'tanggal_stok_opname',
        'dari_kondisi',
        'ke_kondisi',
        'jumlah',
    ];

    protected $casts = [
        'barang_id' => 'integer',
        'tanggal_stok_opname' => 'datetime',
        'jumlah' => 'integer',
    ];

    public function getQtyAttribute(): int
    {
        return (int) ($this->attributes['jumlah'] ?? 0);
    }

    public function setQtyAttribute(int $value): void
    {
        $this->attributes['jumlah'] = $value;
    }

    public function barang(): BelongsTo
    {
        return $this->belongsTo(Barang::class, 'barang_id')->withTrashed();
    }
}
