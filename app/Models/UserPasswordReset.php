<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserPasswordReset extends Model
{
    protected $table = 'reset_password_user';

    protected $fillable = [
        'user_id',
        'direset_oleh',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'direset_oleh' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getResetByAttribute(): ?int
    {
        return isset($this->attributes['direset_oleh']) ? (int) $this->attributes['direset_oleh'] : null;
    }

    public function setResetByAttribute(?int $value): void
    {
        $this->attributes['direset_oleh'] = $value;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resetBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'direset_oleh');
    }
}
