<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\SystemRoleRegistry;
use App\Support\SystemSettings;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;
    use SoftDeletes;

    protected $fillable = [
        'username',
        'email',
        'nomor_whatsapp',
        'email_verified_at',
        'password',
        'id_role',
        'google_id',
        'created_by',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'id_role' => 'integer',
            'created_by' => 'integer',
            'deleted_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'id_role');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function otpCodes(): HasMany
    {
        return $this->hasMany(OtpCode::class);
    }

    public function userPasswordResets(): HasMany
    {
        return $this->hasMany(UserPasswordReset::class);
    }

    public function roleKey(): string
    {
        return SystemRoleRegistry::keyForName($this->role?->name);
    }

    public function isManager(): bool
    {
        return $this->roleKey() === 'manager';
    }

    public function isTeacher(): bool
    {
        return $this->roleKey() === 'teacher';
    }

    public function isAdmin(): bool
    {
        return $this->roleKey() === 'admin';
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin();
    }

    public function roleLabel(): string
    {
        return $this->role?->name ?? 'Tanpa Role';
    }

    public function hasPermission(string $permission): bool
    {
        return SystemSettings::userCan($this, $permission);
    }

    public function preferredHomeRoute(): string
    {
        $map = [
            'dashboard.view' => 'dasbor',
            'ruangan.view_own' => 'ruangan',
            'barang_keluar.view_own' => 'barang-keluar',
            'pindah_barang.view_own' => 'pindah-barang',
            'barang_masuk.view_own' => 'barang-masuk',
            'barang_keluar.view' => 'barang-keluar',
            'ruangan.manage' => 'ruangan',
            'barang.view' => 'barang',
            'kategori.view' => 'kategori',
            'barang_masuk.view' => 'barang-masuk',
            'stok_opname.view' => 'stok-opname',
        ];

        foreach ($map as $permission => $route) {
            if ($this->hasPermission($permission)) {
                return $route;
            }
        }

        return 'akun.pengaturan';
    }

    public function activeOtpCode(): ?OtpCode
    {
        return $this->otpCodes()
            ->latest('id')
            ->first();
    }

    public function issueOtpCode(string $plainCode, \DateTimeInterface $expiredAt): OtpCode
    {
        $this->otpCodes()->delete();

        return $this->otpCodes()->create([
            'kode' => $plainCode,
            'expired_at' => $expiredAt,
        ]);
    }

    public function consumeOtpCode(): void
    {
        $this->otpCodes()->delete();
    }

    public function needsOnboarding(): bool
    {
        return $this->email_verified_at === null
            || str_ends_with((string) $this->email, '@pending.local');
    }

    public function penarikanDiajukan(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'requested_by');
    }

    public function penarikanDitinjau(): HasMany
    {
        return $this->hasMany(Penarikan::class, 'reviewed_by');
    }

    public function ruanganLinks(): BelongsToMany
    {
        return $this->belongsToMany(Ruangan::class, 'ruangan_user', 'user_id', 'ruangan_id')
                    ->withPivot('utama', 'secondary')
                    ->withTimestamps();
    }

    public function primaryRuanganLink(): ?Ruangan
    {
        if ($this->relationLoaded('ruanganLinks')) {
            return $this->ruanganLinks->first(fn (Ruangan $ruangan) => (bool) ($ruangan->pivot->utama ?? false));
        }

        return $this->ruanganLinks()->wherePivot('utama', true)->first();
    }

    public function picRuanganLinks(): Collection
    {
        if ($this->relationLoaded('ruanganLinks')) {
            return $this->ruanganLinks->filter(fn (Ruangan $ruangan) => (bool) ($ruangan->pivot->secondary ?? false))->values();
        }

        return $this->ruanganLinks()->wherePivot('secondary', true)->get();
    }

    public function getRuanganAttribute(): ?Ruangan
    {
        return $this->primaryRuanganLink();
    }

    public function ruanganDipimpin(): BelongsToMany
    {
        return $this->belongsToMany(Ruangan::class, 'ruangan_user', 'user_id', 'ruangan_id')
            ->withPivot('utama', 'secondary')
            ->wherePivot('secondary', true)
            ->withTimestamps();
    }

    public function primaryRuanganId(): ?int
    {
        return $this->primaryRuanganLink()?->id;
    }

    public function hasRuanganAccess(int $ruanganId): bool
    {
        return $this->ruanganLinks()->where('ruangan.id', $ruanganId)->exists();
    }
}
