<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WebsiteSetting extends Model
{
    protected $table = 'pengaturan_website';

    protected $fillable = [
        'logo_path',
        'nama_sistem',
        'nama_sekolah',
        'ai_chat_enabled',
        'google_login_enabled',
        'otp_login_enabled',
        'pdf_export_enabled',
    ];

    protected function casts(): array
    {
        return [
            'ai_chat_enabled' => 'boolean',
            'google_login_enabled' => 'boolean',
            'otp_login_enabled' => 'boolean',
            'pdf_export_enabled' => 'boolean',
        ];
    }

    public function getSystemNameAttribute(): ?string
    {
        return $this->attributes['nama_sistem'] ?? null;
    }

    public function setSystemNameAttribute(?string $value): void
    {
        $this->attributes['nama_sistem'] = $value;
    }

    public function getSchoolNameAttribute(): ?string
    {
        return $this->attributes['nama_sekolah'] ?? null;
    }

    public function setSchoolNameAttribute(?string $value): void
    {
        $this->attributes['nama_sekolah'] = $value;
    }
}
