<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\WebsiteSetting;
use App\Services\DataImportCommitService;
use App\Services\DataImportPreviewService;
use App\Services\DocxImportService;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use App\Support\LogEditHelper;
use App\Support\SystemPermissionRegistry;
use App\Support\SystemRoleRegistry;
use App\Support\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminWebsiteSettingsController extends Controller
{
    private const DEFAULT_LOGO = 'images/logo-ph.png';

    public function index(): View
    {
        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1], [
            'nama_sistem' => 'Gudang PH',
            'nama_sekolah' => 'Sekolah Permata Harapan',
            'ai_chat_enabled' => true,
            'google_login_enabled' => true,
            'otp_login_enabled' => true,
        ]);

        $permissions = $this->visiblePermissions();
        $visibleRoles = $this->orderedRoles();
        $roles = $visibleRoles->mapWithKeys(fn (Role $role) => [$role->id => $role->name])->all();
        $permissionMatrix = [];

        foreach ($visibleRoles as $role) {
            $permissionMatrix[$role->id] = SystemSettings::permissionsForRole($role->id);
        }

        return view('pages.admin-website-settings', [
            'judul' => 'Pengaturan Sistem',
            'setting' => $setting,
            'logoUrl' => asset($setting->logo_path ?: self::DEFAULT_LOGO),
            'roles' => $roles,
            'permissions' => $permissions,
            'permissionMatrix' => $permissionMatrix,
            'roleList' => $visibleRoles->map(function (Role $role) {
                $role->akun_count = User::query()
                    ->when(! auth()->user()->isSuperAdmin(), fn ($q) => $q->whereNotIn('id_role', SystemRoleRegistry::idsForKeys(['admin'])))
                    ->where('id_role', $role->id)
                    ->count();
                $role->role_key = SystemRoleRegistry::keyForName($role->name);
                $role->protected_role = $role->role_key === 'admin';

                return $role;
            }),
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Matriks Hak Akses', $this->exportHeaders(), $this->exportRows(), 'matriks-hak-akses-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Matriks Hak Akses', $this->exportHeaders(), $this->exportRows(), 'matriks-hak-akses-' . now()->format('Ymd-His'));
    }

    public function importPreview(Request $request, DocxImportService $docxParser, DataImportPreviewService $previewService): RedirectResponse
    {
        $request->validate([
            'docx_file' => ['required', 'file', 'mimes:docx', 'max:5120'],
            'import_type' => ['required', 'string', 'in:kategori,barang'],
        ], [
            'docx_file.required' => 'File DOCX wajib diunggah.',
            'docx_file.mimes' => 'File harus berupa dokumen .docx.',
            'docx_file.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        try {
            $path = $request->file('docx_file')->getRealPath();
            $parsed = $docxParser->parseDocxTable($path);

            if (empty($parsed['headers'])) {
                return back()->withErrors(['docx_file' => 'Tidak ada tabel data yang ditemukan dalam file DOCX tersebut.']);
            }

            $preview = $previewService->generatePreview($parsed['headers'], $parsed['rows'], $request->input('import_type'));

            session([
                'import_preview_data' => $preview,
                'import_preview_token' => Str::random(32),
            ]);

            return redirect()->route('admin.website-settings')->with('info', 'Preview import berhasil dimuat. Silakan periksa data di bawah.');
        } catch (\Exception $e) {
            return back()->withErrors(['docx_file' => $e->getMessage()]);
        }
    }

    public function importConfirm(Request $request, DataImportCommitService $commitService): RedirectResponse
    {
        if ($request->input('action') === 'cancel') {
            session()->forget(['import_preview_data', 'import_preview_token']);
            return redirect()->route('admin.website-settings')->with('info', 'Import dibatalkan.');
        }

        $token = $request->input('import_token');
        if (!$token || $token !== session('import_preview_token')) {
            return redirect()->route('admin.website-settings')->withErrors(['docx_file' => 'Token import tidak valid atau sudah kedaluwarsa.']);
        }

        $previewData = session('import_preview_data');
        if (!$previewData) {
            return redirect()->route('admin.website-settings')->withErrors(['docx_file' => 'Data preview tidak ditemukan.']);
        }

        $selectedIndexes = $request->input('rows', []);
        if (empty($selectedIndexes)) {
            return back()->withErrors(['docx_file' => 'Tidak ada data yang dipilih untuk diimport.']);
        }

        try {
            $results = $commitService->commit($previewData, $selectedIndexes);

            session()->forget(['import_preview_data', 'import_preview_token']);

            $message = "Import selesai. {$results['success']} data ditambahkan";
            if ($results['skipped'] > 0) {
                $message .= ", {$results['skipped']} duplikat/dilewati";
            }
            $message .= ".";

            return redirect()->route('admin.website-settings')->with('success', $message);
        } catch (\Exception $e) {
            return back()->withErrors(['docx_file' => 'Gagal melakukan import: ' . $e->getMessage()]);
        }
    }

    private function exportHeaders(): array
    {
        return array_merge(['Hak Akses'], $this->orderedRoles()->pluck('nama')->all());
    }

    private function exportRows(): array
    {
        $permissions = $this->visiblePermissions();
        $roles = $this->orderedRoles();
        $rows = [];

        foreach ($permissions as $key => $permission) {
            $row = [$permission['label']];
            foreach ($roles as $role) {
                $matrix = SystemSettings::permissionsForRole($role->id);
                $row[] = ($matrix[$key] ?? false) ? 'V' : '-';
            }
            $rows[] = $row;
        }

        return $rows;
    }

    public function updateLogo(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'logo' => ['nullable', 'required_without:cropped_logo_data', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'cropped_logo_data' => ['nullable', 'string'],
        ], [
            'logo.required_without' => 'Logo wajib dipilih.',
            'logo.image' => 'File logo harus berupa gambar.',
            'logo.mimes' => 'Logo harus berformat JPG, JPEG, PNG, atau WebP.',
            'logo.max' => 'Ukuran logo maksimal 2 MB.',
        ]);

        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);
        $oldLogoPath = $setting->logo_path;
        $directory = public_path('uploads/settings');

        File::ensureDirectoryExists($directory);

        $croppedLogoData = (string) ($validated['cropped_logo_data'] ?? '');
        if ($croppedLogoData !== '') {
            if (! preg_match('/^data:image\/png;base64,/', $croppedLogoData)) {
                return back()->withErrors(['logo' => 'Data crop logo tidak valid. Pilih ulang logo.']);
            }

            $binaryLogo = base64_decode(substr($croppedLogoData, strpos($croppedLogoData, ',') + 1), true);
            if ($binaryLogo === false || strlen($binaryLogo) > 2 * 1024 * 1024) {
                return back()->withErrors(['logo' => 'Data crop logo tidak valid atau terlalu besar.']);
            }

            $filename = 'website-logo-' . Str::random(16) . '.png';
            File::put($directory . DIRECTORY_SEPARATOR . $filename, $binaryLogo);
        } else {
            $file = $validated['logo'];
            $filename = 'website-logo-' . Str::random(16) . '.' . $file->getClientOriginalExtension();
            $file->move($directory, $filename);
        }

        $newLogoPath = 'uploads/settings/' . $filename;
        $this->mirrorPublicUploadForRootWeb($newLogoPath);

        $setting->update([
            'logo_path' => $newLogoPath,
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'pengaturan_website',
            'data_id' => $setting->id,
            'nama_data' => 'Pengaturan Website',
            'catatan' => 'Logo website diperbarui.',
        ], [
            ['kolom' => 'Logo', 'lama' => $oldLogoPath ?: self::DEFAULT_LOGO, 'baru' => $newLogoPath],
        ]);

        if ($oldLogoPath && $oldLogoPath !== self::DEFAULT_LOGO) {
            $oldAbsolutePath = public_path($oldLogoPath);
            if (is_file($oldAbsolutePath)) {
                @unlink($oldAbsolutePath);
            }

            $oldRootPath = base_path($oldLogoPath);
            if ($oldRootPath !== $oldAbsolutePath && is_file($oldRootPath)) {
                @unlink($oldRootPath);
            }
        }

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Logo sistem berhasil diperbarui.');
    }

    private function mirrorPublicUploadForRootWeb(string $relativePath): void
    {
        $relativePath = ltrim($relativePath, '/');
        $source = public_path($relativePath);
        $target = base_path($relativePath);

        if ($source === $target || ! is_file($source)) {
            return;
        }

        $targetDirectory = dirname($target);
        if (! is_dir($targetDirectory)) {
            @mkdir($targetDirectory, 0775, true);
        }

        @copy($source, $target);
        @chmod($target, 0644);
    }

    public function updateIdentity(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_sistem' => ['required', 'string', 'max:120'],
            'nama_sekolah' => ['required', 'string', 'max:150'],
        ], [
            'nama_sistem.required' => 'Nama sistem wajib diisi.',
            'nama_sekolah.required' => 'Nama sekolah / unit wajib diisi.',
        ]);

        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);
        $lamaNamaSistem = $setting->nama_sistem;
        $lamaNamaSekolah = $setting->nama_sekolah;

        $setting->update([
            'nama_sistem' => trim($validated['nama_sistem']),
            'nama_sekolah' => trim($validated['nama_sekolah']),
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'pengaturan_website',
            'data_id' => $setting->id,
            'nama_data' => 'Pengaturan Website',
            'catatan' => 'Identitas website diperbarui.',
        ], [
            ['kolom' => 'Nama Sistem', 'lama' => $lamaNamaSistem, 'baru' => $setting->nama_sistem],
            ['kolom' => 'Nama Sekolah', 'lama' => $lamaNamaSekolah, 'baru' => $setting->nama_sekolah],
        ]);

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Identitas sistem berhasil disimpan.');
    }

    public function updateFeatures(Request $request): RedirectResponse
    {
        $setting = WebsiteSetting::query()->firstOrCreate(['id' => 1]);
        $lamaAi = $setting->ai_chat_enabled;
        $lamaGoogle = $setting->google_login_enabled;
        $lamaOtp = $setting->otp_login_enabled;

        $setting->update([
            'ai_chat_enabled' => $request->boolean('ai_chat_enabled'),
            'google_login_enabled' => $request->boolean('google_login_enabled'),
            'otp_login_enabled' => $request->boolean('otp_login_enabled'),
        ]);

        LogEditHelper::catatPerubahan([
            'nama_tabel' => 'pengaturan_website',
            'data_id' => $setting->id,
            'nama_data' => 'Pengaturan Website',
            'catatan' => 'Fitur sistem website diperbarui.',
        ], [
            ['kolom' => 'AI Chat', 'lama' => $lamaAi, 'baru' => $setting->ai_chat_enabled],
            ['kolom' => 'Google Login', 'lama' => $lamaGoogle, 'baru' => $setting->google_login_enabled],
            ['kolom' => 'OTP Login', 'lama' => $lamaOtp, 'baru' => $setting->otp_login_enabled],
        ]);

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Fitur sistem berhasil diperbarui.');
    }

    public function updatePermissions(Request $request): RedirectResponse
    {
        $submitted = $request->input('permissions', []);
        $roles = Role::all();
        $permissionKeys = array_keys($this->visiblePermissions());

        DB::transaction(function () use ($submitted, $roles, $permissionKeys) {
            foreach ($roles as $role) {
                $roleKey = SystemRoleRegistry::keyForName($role->name);
                foreach ($permissionKeys as $permission) {
                    $allowed = in_array($permission, $submitted[$role->id] ?? [], true);

                    if ($roleKey === 'admin' || SystemPermissionRegistry::isLocked($roleKey, $permission)) {
                        $allowed = true;
                    }

                    RolePermission::query()->updateOrCreate(
                        ['id_role' => $role->id, 'hak' => $permission],
                        ['diizinkan' => $allowed],
                    );
                }
            }
        });

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Hak akses role berhasil diperbarui.');
    }

    public function createRole(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
        ]);

        $namaRole = trim($validated['name']);

        if (Role::query()->whereRaw('LOWER(nama) = ?', [Str::lower($namaRole)])->exists()) {
            return back()->withErrors(['name' => 'Nama role sudah digunakan.'])->withInput();
        }

        $role = Role::query()->create([
            'nama' => $namaRole,
        ]);

        foreach (array_keys(SystemPermissionRegistry::permissions()) as $permission) {
            RolePermission::query()->updateOrCreate(
                ['id_role' => $role->id, 'hak' => $permission],
                ['diizinkan' => $permission === 'google_login.use'],
            );
        }

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Role baru berhasil ditambahkan.');
    }

    public function updateRole(int $id, Request $request): RedirectResponse
    {
        $role = Role::query()->findOrFail($id);

        if (SystemRoleRegistry::keyForName($role->name) === 'admin') {
            return back()->withErrors(['role' => 'Role Super Admin tidak boleh diedit.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:30'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
        ]);

        $namaRole = trim($validated['name']);

        if (Role::query()
            ->whereRaw('LOWER(nama) = ?', [Str::lower($namaRole)])
            ->whereKeyNot($role->id)
            ->exists()) {
            return back()->withErrors(['name' => 'Nama role sudah digunakan.'])->withInput();
        }

        $role->update([
            'nama' => $namaRole,
        ]);

        SystemSettings::flush();

        return redirect()->route('admin.website-settings')->with('success', 'Nama role berhasil diperbarui.');
    }

    public function deleteRole(int $id): RedirectResponse
    {
        $role = Role::query()->findOrFail($id);

        if (SystemRoleRegistry::keyForName($role->name) === 'admin') {
            return back()->withErrors(['role' => 'Role admin tidak boleh dihapus.']);
        }

        $penggunaRole = User::withTrashed()->where('id_role', $role->id)->get();
        $penggunaAktif = $penggunaRole->filter(fn (User $akun) => $akun->deleted_at === null);

        DB::transaction(function () use ($role, $penggunaRole, $penggunaAktif) {
            foreach ($penggunaAktif as $akun) {
                AuditLog::create([
                    'user_id' => request()->user()->id,
                    'nama_tabel' => 'akun',
                    'data_id' => $akun->id,
                    'nama_data' => $akun->username,
                    'aksi' => 'DELETE',
                    'catatan' => 'Akun dihapus karena role ' . $role->name . ' dihapus.',
                ]);

                $akun->delete();
            }

            // users.id_role has a restricted FK to roles.id. Soft-deleted users
            // still keep their FK, so clear it before removing the role.
            User::withTrashed()
                ->whereIn('id', $penggunaRole->pluck('id')->all())
                ->update(['id_role' => null]);

            RolePermission::query()->where('id_role', $role->id)->delete();
            $role->delete();
        });

        SystemSettings::flush();

        $jumlahAkun = $penggunaAktif->count();
        $pesan = 'Role berhasil dihapus.';

        if ($jumlahAkun > 0) {
            $pesan .= ' ' . $jumlahAkun . ' akun yang memakai role ini juga dihapus.';
        }

        return redirect()->route('admin.website-settings')->with('success', $pesan);
    }

    private function visiblePermissions(): array
    {
        return collect(SystemPermissionRegistry::permissions())
            ->except(['data_import.docx', 'google_login.use', 'otp_login.use'])
            ->all();
    }

    private function orderedRoles()
    {
        return Role::query()
            ->where('nama', '!=', SystemRoleRegistry::superAdminName())
            ->orderByRaw("CASE WHEN nama = 'Admin' THEN 0 WHEN nama = 'Manager' THEN 1 WHEN nama = 'Guru' THEN 2 ELSE 3 END")
            ->orderBy('nama')
            ->get();
    }
}
