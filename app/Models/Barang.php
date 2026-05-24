<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Barang extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected static function booted(): void
    {
        static::deleting(function (Barang $barang) {
            $relations = [
                $barang->detailBarangMasuk(),
                $barang->detailPenarikan(),
                $barang->detailPindahBarang(),
                $barang->stokOpname(),
                $barang->stokRuangan(),
            ];

            foreach ($relations as $relation) {
                if ($barang->isForceDeleting()) {
                    $relation->withTrashed()->forceDelete();
                } else {
                    $relation->delete();
                }
            }
        });

        static::restoring(function (Barang $barang) {
            $barang->detailBarangMasuk()->withTrashed()->restore();
            $barang->detailPenarikan()->withTrashed()->restore();
            $barang->detailPindahBarang()->withTrashed()->restore();
            $barang->stokOpname()->withTrashed()->restore();
            $barang->stokRuangan()->withTrashed()->restore();
        });
    }

    protected $table = 'barang';

    protected $fillable = [
        'kategori_id',
        'nama_barang',
        'created_at',
        'stok_baik',
        'stok_kurang_baik',
        'stok_rusak',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'kategori_id' => 'integer',
        'stok_baik' => 'integer',
        'stok_kurang_baik' => 'integer',
        'stok_rusak' => 'integer',
    ];

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(Kategori::class, 'kategori_id');
    }

    public function detailBarangMasuk(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_id');
    }

    public function detailPenarikan(): HasMany
    {
        return $this->hasMany(DetailPenarikan::class, 'barang_id');
    }

    public function stokOpname(): HasMany
    {
        return $this->hasMany(StokOpname::class, 'barang_id');
    }

    public function stokRuangan(): HasMany
    {
        return $this->hasMany(StokRuangan::class, 'barang_id');
    }

    public function detailPindahBarang(): HasMany
    {
        return $this->hasMany(DetailPindahBarang::class, 'barang_id');
    }
}
