<?php

namespace App\Models;

use App\Support\SystemRoleRegistry;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    protected $fillable = [
        'nama',
    ];

    public function getNameAttribute(): ?string
    {
        return $this->attributes['nama'] ?? null;
    }

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['nama'] = $value;
    }

    public function codeKey(): string
    {
        return SystemRoleRegistry::keyForName($this->nama);
    }

    public function isSystemRole(): bool
    {
        return SystemRoleRegistry::isSystem($this->codeKey());
    }
}
