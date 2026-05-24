<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ruangan extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $table = 'ruangan';

    protected $fillable = [
        'nama_ruangan',
        'tipe_ruangan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public const TIPE_OPTIONS = [
        'ruang_kelas' => 'Ruang Kelas',
        'ruang_praktik' => 'Ruang Praktik / Laboratorium',
        'ruang_kantor' => 'Ruang Kantor / Administrasi',
        'fasilitas_umum' => 'Fasilitas Umum',
    ];

    public function stok(): HasMany
    {
        return $this->hasMany(StokRuangan::class, 'ruangan_id');
    }

    public function penarikan(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'ruangan_id');
    }

    public function mutasiAsal(): HasMany
    {
        return $this->hasMany(PindahBarang::class, 'ruangan_asal_id');
    }

    public function mutasiTujuan(): HasMany
    {
        return $this->hasMany(PindahBarang::class, 'ruangan_tujuan_id');
    }

    public function guruLinks(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ruangan_user', 'ruangan_id', 'user_id')
                    ->withPivot('utama', 'secondary')
                    ->withTimestamps();
    }

    public function picLinks(): Collection
    {
        if ($this->relationLoaded('guruLinks')) {
            return $this->guruLinks->filter(fn (User $user) => (bool) ($user->pivot->secondary ?? false))->values();
        }

        return $this->guruLinks()->wherePivot('secondary', true)->get();
    }

    public function primaryLinks(): Collection
    {
        if ($this->relationLoaded('guruLinks')) {
            return $this->guruLinks->filter(fn (User $user) => (bool) ($user->pivot->utama ?? false))->values();
        }

        return $this->guruLinks()->wherePivot('utama', true)->get();
    }

    public function primaryPic(): ?User
    {
        return $this->primaryLinks()->first();
    }

    public function getPicAttribute(): ?User
    {
        return $this->primaryPic();
    }

    public function tipeLabel(): string
    {
        return self::TIPE_OPTIONS[$this->tipe_ruangan] ?? (string) $this->tipe_ruangan;
    }
}
