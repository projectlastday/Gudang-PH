<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PindahBarang extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'pindah_barang';

    protected $fillable = [
        'ruangan_asal_id',
        'ruangan_tujuan_id',
        'catatan',
        'status',
        'reviewed_by',
        'reviewed_at',
        'alasan_penolakan',
        'created_by',
    ];

    protected $casts = [
        'ruangan_asal_id' => 'integer',
        'ruangan_tujuan_id' => 'integer',
        'status' => 'string',
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
        'created_by' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function asal(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_asal_id');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(Ruangan::class, 'ruangan_tujuan_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function detail(): HasMany
    {
        return $this->hasMany(DetailPindahBarang::class, 'pindah_barang_id');
    }
}
