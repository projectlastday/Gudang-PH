<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RolePermission extends Model
{
    protected $table = 'hak_akses';

    protected $fillable = [
        'id_role',
        'hak',
        'diizinkan',
    ];

    protected function casts(): array
    {
        return [
            'id_role' => 'integer',
            'diizinkan' => 'boolean',
        ];
    }

    public function getPermissionAttribute(): ?string
    {
        return $this->attributes['hak'] ?? null;
    }

    public function setPermissionAttribute(?string $value): void
    {
        $this->attributes['hak'] = $value;
    }

    public function getAllowedAttribute(): bool
    {
        return (bool) ($this->attributes['diizinkan'] ?? false);
    }

    public function setAllowedAttribute(bool $value): void
    {
        $this->attributes['diizinkan'] = $value;
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role');
    }
}
