<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BarangMasuk extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'barang_masuk';

    protected $fillable = [
        'tanggal_masuk',
        'sumber',
        'dana_keluar',
        'catatan',
        'requested_by',
        'status',
        'reviewed_by',
        'reviewed_at',
        'alasan_penolakan',
        'gambar_paths',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'dana_keluar' => 'integer',
        'requested_by' => 'integer',
        'reviewed_by' => 'integer',
        'reviewed_at' => 'datetime',
        'gambar_paths' => 'array',
    ];

    public function detail(): HasMany
    {
        return $this->hasMany(DetailBarangMasuk::class, 'barang_masuk_id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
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
}
