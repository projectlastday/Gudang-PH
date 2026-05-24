<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    use HasFactory;

    protected $table = 'log_audit';

    protected $fillable = [
        'user_id',
        'nama_tabel',
        'data_id',
        'nama_data',
        'aksi',
        'kolom',
        'data_lama',
        'data_baru',
        'catatan',
    ];

    public function getJenisKolomAttribute(): ?string
    {
        return $this->attributes['kolom'] ?? null;
    }

    public function setJenisKolomAttribute(?string $value): void
    {
        $this->attributes['kolom'] = $value;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
