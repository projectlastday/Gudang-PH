<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\SystemRoleRegistry;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAkunController extends Controller
{
    public function index(Request $request): View
    {
        $roleDipilih = collect((array) $request->input('role_id', []))
            ->filter()
            ->map(fn($id) => (int) $id)
            ->values();

        $query = $this->filteredAkunQuery($request, $roleDipilih);

        $daftarUsername = User::query()
            ->with('role')
            ->orderBy('username')
            ->get()
            ->map(fn($u) => (object)[
                'username' => $u->username,
                'role' => $u->roleLabel()
            ])
            ->unique('username')
            ->values();

        $daftarEmail = User::query()
            ->orderBy('email')
            ->get()
            ->map(function (User $user) {
                return str_ends_with((string) $user->email, '@pending.local') ? null : $user->email;
            })
            ->filter()
            ->unique()
            ->values();

        $daftarPelaku = User::query()
            ->whereIn('id', User::query()->whereNotNull('created_by')->distinct()->pluck('created_by'))
            ->with('role')
            ->orderBy('username')
            ->get()
            ->map(fn($u) => (object)[
                'username' => $u->username,
                'role' => $u->roleLabel()
            ])
            ->unique('username')
            ->values();

        $ruanganTerpilih = null;
        if ($request->filled('ruangan_id')) {
            $ruanganTerpilih = Ruangan::find($request->input('ruangan_id'));
        }

        return view('pages.admin-akun', [
            'judul' => 'Akun',
            'akunList' => $query->paginate(20)->withQueryString(),
            'daftarUsername' => $daftarUsername,
            'daftarEmail' => $daftarEmail,
            'daftarPelaku' => $daftarPelaku,
            'roleDipilih' => $roleDipilih,
            'roles' => Role::query()->orderByRaw("CASE WHEN nama = 'Super Admin' THEN 0 WHEN nama = 'Admin' THEN 1 WHEN nama = 'Manager' THEN 2 WHEN nama = 'Guru' THEN 3 ELSE 4 END")->orderBy('nama')->get(),
            'selectableRoles' => Role::query()->where('nama', '!=', SystemRoleRegistry::superAdminName())->orderByRaw("CASE WHEN nama = 'Admin' THEN 0 WHEN nama = 'Manager' THEN 1 WHEN nama = 'Guru' THEN 2 ELSE 3 END")->orderBy('nama')->get(),
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
            'ruanganUtamaList' => $this->availablePrimaryRuanganOptions(),
            'ruanganTerpilih' => $ruanganTerpilih,
        ]);
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Akun', ['No', 'Dibuat', 'Username', 'Email', 'Role', 'Pelaku'], $this->exportAkunRows($request), 'akun-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Akun', ['No', 'Dibuat', 'Username', 'Email', 'Role', 'Pelaku'], $this->exportAkunRows($request), 'akun-' . now()->format('Ymd-His'));
    }

    public function tambah(): RedirectResponse
    {
        return redirect()->route('admin.akun.index', [
            'open_form' => 1,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => [
                'required',
                'string',
                'min:3',
                'max:30',
                Rule::unique('users', 'username')->whereNull('deleted_at'),
            ],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'ruangan_utama_id' => ['nullable', 'required_with:ruangan_secondary_ids', 'integer', 'exists:ruangan,id'],
            'ruangan_secondary_ids' => ['nullable', 'array'],
            'ruangan_secondary_ids.*' => ['integer', 'exists:ruangan,id', 'distinct'],
            'aksi_lanjut' => ['nullable', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah terdaftar.',
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role tidak valid.',
        ]);

        $role = Role::findOrFail($validated['role_id']);
        if (SystemRoleRegistry::keyForName($role->name) === 'admin') {
            return back()->withErrors(['role_id' => 'Tidak diperbolehkan memilih role Super Admin.']);
        }

        if ($this->isPrimaryRuanganTakenByAnotherUser($validated['ruangan_utama_id'] ?? null)) {
            return back()->withErrors(['ruangan_utama_id' => 'Ruangan utama itu sudah dipakai akun lain.'])->withInput();
        }

        $placeholderEmail = $this->buatEmailPendingUnik($validated['username']);

        $user = DB::transaction(function () use ($validated, $placeholderEmail) {
            $this->bebaskanUsernameTerhapus($validated['username']);

            $user = User::create([
                'username' => $validated['username'],
                'email' => $placeholderEmail,
                'password' => Hash::make($validated['username']),
                'id_role' => $validated['role_id'],
                'created_by' => auth()->id(),
                'email_verified_at' => null,
            ]);

            $this->syncUserRuangan($user, $validated['ruangan_utama_id'] ?? null, $validated['ruangan_secondary_ids'] ?? []);

            return $user->fresh();
        });

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $user->id,
            'nama_data' => $user->username,
            'aksi' => 'CREATE',
            'catatan' => 'Admin tambah akun baru. Role ID: ' . $user->id_role . ' (' . $user->roleLabel() . '). Status: Perlu Aktivasi. Password awal: username (tapi aktivasi bisa login tanpa password). Email sementara: ' . $placeholderEmail,
        ]);

        if (($validated['aksi_lanjut'] ?? '') === 'tambah_ruangan') {
            return redirect()
                ->route('ruangan', ['open_form' => 1, 'pic_user_id' => $user->id])
                ->with('success', 'Akun berhasil ditambahkan (perlu aktivasi). Login pertama memakai username dengan password dikosongkan.');
        }

        return redirect()->route('admin.akun.index')->with('success', 'Akun berhasil ditambahkan (perlu aktivasi). Login pertama memakai username dengan password dikosongkan.');
    }

    private function buatEmailPendingUnik(string $username): string
    {
        $base = Str::slug(Str::lower(trim($username)), '.') ?: 'akun';
        $email = $base . '@pending.local';

        if (! User::withTrashed()->where('email', $email)->exists()) {
            return $email;
        }

        do {
            $email = $base . '+' . Str::lower(Str::random(8)) . '@pending.local';
        } while (User::withTrashed()->where('email', $email)->exists());

        return $email;
    }

    private function bebaskanUsernameTerhapus(string $username): void
    {
        User::withTrashed()
            ->where('username', $username)
            ->whereNotNull('deleted_at')
            ->get()
            ->each(function (User $user) {
                do {
                    $usernameBaru = 'deleted-' . $user->id . '-' . Str::lower(Str::random(6));
                } while (User::withTrashed()->where('username', $usernameBaru)->whereKeyNot($user->id)->exists());

                $user->forceFill(['username' => $usernameBaru])->saveQuietly();
            });
    }

    public function detail(int $id): View
    {
        $akun = User::query()
            ->with('ruanganLinks')
            ->findOrFail($id);

        return view('pages.admin-akun-detail', [
            'judul' => 'Detail Akun',
            'akun' => $akun,
            'roles' => Role::query()
                ->where('nama', '!=', SystemRoleRegistry::superAdminName())
                ->orderByRaw("CASE WHEN nama = 'Admin' THEN 0 WHEN nama = 'Manager' THEN 1 WHEN nama = 'Guru' THEN 2 ELSE 3 END")
                ->orderBy('nama')
                ->get(),
            'ruanganList' => Ruangan::query()->orderBy('nama_ruangan')->get(),
            'ruanganUtamaList' => $this->availablePrimaryRuanganOptions($akun),
            'canEditRole' => !$akun->isAdmin(),
        ]);
    }

    public function updateRole(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->findOrFail($id);

        if ($akun->isSuperAdmin() && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Akses ditolak. Akun Super Admin hanya boleh dikelola oleh Super Admin.');
        }

        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
        ], [
            'role_id.required' => 'Role wajib dipilih.',
            'role_id.exists' => 'Role tidak valid.',
        ]);

        $roleTarget = Role::findOrFail($validated['role_id']);

        if (SystemRoleRegistry::keyForName($roleTarget->name) === 'admin' && ! $request->user()->isSuperAdmin()) {
            return back()->withErrors(['role_id' => 'Tidak diperbolehkan memilih role Super Admin.']);
        }

        if ($akun->id === $request->user()->id && $akun->isSuperAdmin() && SystemRoleRegistry::keyForName($roleTarget->name) !== 'admin') {
            $otherAdmins = User::query()
                ->whereIn('id_role', SystemRoleRegistry::idsForKeys(['admin']))
                ->where('id', '!=', $akun->id)
                ->count();

            if ($otherAdmins === 0) {
                return back()->withErrors(['role_id' => 'Minimal satu akun Super Admin harus tetap ada.']);
            }
        }

        $roleLama = $akun->roleLabel();

        $akun->update([
            'id_role' => $validated['role_id'],
        ]);

        $akun->refresh();
        $roleBaru = $akun->roleLabel();

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'UPDATE',
            'kolom' => 'Role Akun',
            'data_lama' => $roleLama,
            'data_baru' => $roleBaru,
            'catatan' => 'Admin mengubah role akun.',
        ]);

        return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Role akun berhasil diperbarui.');
    }

    public function updateRuangan(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->with('ruanganLinks')->findOrFail($id);

        $validated = $request->validate([
            'ruangan_utama_id' => ['nullable', 'required_with:ruangan_secondary_ids', 'integer', 'exists:ruangan,id'],
            'ruangan_secondary_ids' => ['nullable', 'array'],
            'ruangan_secondary_ids.*' => ['integer', 'exists:ruangan,id', 'distinct'],
        ]);

        if ($this->isPrimaryRuanganTakenByAnotherUser($validated['ruangan_utama_id'] ?? null, $akun->id)) {
            return back()->withErrors(['ruangan_utama_id' => 'Ruangan utama itu sudah dipakai akun lain.'])->withInput();
        }

        $ruanganLama = $this->formatUserRuanganSummary($akun);

        DB::transaction(function () use ($akun, $validated) {
            $this->syncUserRuangan($akun, $validated['ruangan_utama_id'] ?? null, $validated['ruangan_secondary_ids'] ?? []);
        });

        $akun->refresh()->load('ruanganLinks');
        $ruanganBaru = $this->formatUserRuanganSummary($akun);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'UPDATE',
            'kolom' => 'Ruangan Akun',
            'data_lama' => $ruanganLama,
            'data_baru' => $ruanganBaru,
            'catatan' => 'Admin mengubah ruangan akun.',
        ]);

        return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Ruangan akun berhasil diperbarui.');
    }

    public function reset(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->findOrFail($id);

        $dataLama = 'Username: ' . $akun->username . '; Email: ' . $akun->email . '; Google: ' . ($akun->google_id ? 'Terhubung' : 'Tidak');
        $emailReset = $akun->username . '@pending.local';

        $akun->update([
            'email' => $emailReset,
            'password' => Hash::make($akun->username),
            'google_id' => null,
            'remember_token' => null,
            'email_verified_at' => null,
        ]);

        $akun->consumeOtpCode();
        $akun->userPasswordResets()->create([
            'direset_oleh' => $request->user()->id,
        ]);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'RESET',
            'kolom' => 'Credential Akun',
            'data_lama' => $dataLama,
            'data_baru' => 'Password: username; Email: ' . $emailReset . '; Google: Tidak; Status: Perlu Aktivasi',
            'catatan' => 'Admin reset credential akun.',
        ]);

        return redirect()->route('admin.akun.detail', $akun->id)->with('success', 'Credential akun berhasil direset. Akun perlu aktivasi ulang. Login pertama memakai username dengan password dikosongkan.');
    }

    public function hapus(Request $request, int $id): RedirectResponse
    {
        $akun = User::query()->findOrFail($id);

        if ($akun->id === $request->user()->id) {
            return back()->withErrors(['akun' => 'Admin tidak boleh menghapus akun sendiri.']);
        }

        if ($akun->isAdmin() && User::query()->where('id_role', $akun->id_role)->where('id', '!=', $akun->id)->count() === 0) {
            return back()->withErrors(['akun' => 'Minimal satu akun admin harus tetap ada.']);
        }

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'DELETE',
            'catatan' => 'Admin hapus akun. Role: ' . $akun->roleLabel(),
        ]);

        $akun->delete();

        return redirect()->route('admin.akun.index')->with('success', 'Akun berhasil dihapus.');
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:users,id'],
        ], [
            'ids.required' => 'Pilih minimal satu akun untuk dihapus.',
        ]);

        $akunList = User::query()
            ->whereIn('id', $validated['ids'])
            ->orderBy('id')
            ->get();

        $adminAktif = User::query()->whereIn('id_role', SystemRoleRegistry::idsForKeys(['admin']))->count();
        $jumlahDihapus = 0;
        $jumlahDilewati = 0;

        DB::transaction(function () use ($akunList, $request, &$adminAktif, &$jumlahDihapus, &$jumlahDilewati) {
            foreach ($akunList as $akun) {
                if ($akun->id === $request->user()->id) {
                    $jumlahDilewati++;
                    continue;
                }

                if ($akun->isAdmin() && $adminAktif <= 1) {
                    $jumlahDilewati++;
                    continue;
                }

                AuditLog::create([
                    'user_id' => $request->user()->id,
                    'nama_tabel' => 'akun',
                    'data_id' => $akun->id,
                    'nama_data' => $akun->username,
                    'aksi' => 'DELETE',
                    'catatan' => 'Admin hapus massal akun. Role: ' . $akun->roleLabel(),
                ]);

                $akun->delete();
                $jumlahDihapus++;

                if ($akun->isAdmin()) {
                    $adminAktif--;
                }
            }
        });

        if ($jumlahDihapus === 0) {
            return redirect()->route('admin.akun.index')->withErrors(['akun' => 'Tidak ada akun yang dihapus. Admin tidak boleh menghapus akun sendiri dan minimal satu admin harus tetap ada.']);
        }

        $message = $jumlahDihapus . ' akun berhasil dihapus.';
        if ($jumlahDilewati > 0) {
            $message .= ' ' . $jumlahDilewati . ' akun dilewati karena aturan keamanan.';
        }

        return redirect()->route('admin.akun.index')->with('success', $message);
    }

    public function logReset(Request $request): View
    {
        $roleDipilih = collect((array) $request->input('role_id', []))->filter()->map(fn($id) => (int)$id)->values();
        $data = $this->hydrateAkunRoleLabels($this->queryLog($request, 'RESET', $roleDipilih)->get());

        return view('pages.admin-log-reset', [
            'judul' => 'Log Reset',
            'data' => $data,
            'daftarAkun' => $this->daftarNamaAkunDariLog('RESET'),
            'daftarPelaku' => $this->daftarPelakuDariLog('RESET'),
            'roles' => $this->akunRoleOptions(),
            'roleDipilih' => $roleDipilih,
        ]);
    }

    public function exportLogResetDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Reset Akun', ['No', 'Waktu', 'Akun', 'Role', 'Pelaku'], $this->exportLogResetRows($request), 'log-reset-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogResetPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Reset Akun', ['No', 'Waktu', 'Akun', 'Role', 'Pelaku'], $this->exportLogResetRows($request), 'log-reset-akun-' . now()->format('Ymd-His'));
    }

    public function hapusLogResetMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dihapus.',
        ]);

        $jumlah = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', 'RESET')
            ->whereIn('id', $validated['ids'])
            ->delete();

        return redirect()->route('admin.akun.log-reset')->with('success', $jumlah . ' log reset akun berhasil dihapus.');
    }

    public function logHapus(Request $request): View
    {
        $roleDipilih = collect((array) $request->input('role_id', []))->filter()->map(fn($id) => (int)$id)->values();
        $logs = $this->queryLog($request, 'DELETE', $roleDipilih)->get();
        $data = $this->hydrateAkunRoleLabels($logs
            ->filter(function ($item) {
                return User::onlyTrashed()->whereKey($item->data_id)->exists();
            })
            ->values());

        return view('pages.admin-log-hapus', [
            'judul' => 'Log Hapus Akun',
            'data' => $data,
            'daftarAkun' => $data->map(fn($item) => (object)['username' => $item->nama_data, 'role' => $item->target_role_label])->unique('username')->values(),
            'daftarPelaku' => $data->map(fn ($item) => (object)['username' => $item->user?->username, 'role' => $item->user?->roleLabel()])->filter(fn($i) => $i->username)->unique('username')->sortBy('username')->values(),
            'roles' => $this->akunRoleOptions(),
            'roleDipilih' => $roleDipilih,
        ]);
    }

    public function hapusLogHapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dihapus.',
        ]);

        $logs = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', 'DELETE')
            ->whereIn('id', $validated['ids'])
            ->get();

        $jumlahPermanen = 0;
        $jumlahLogDibersihkan = 0;

        foreach ($logs as $log) {
            $akun = User::onlyTrashed()->find($log->data_id);

            if ($akun) {
                AuditLog::query()
                    ->where('nama_tabel', 'akun')
                    ->where('data_id', $akun->id)
                    ->where('aksi', 'DELETE')
                    ->delete();

                $akun->forceDelete();
                $jumlahPermanen++;
                continue;
            }

            $jumlahLogDibersihkan += AuditLog::query()->whereKey($log->id)->delete();
        }

        $pesan = $jumlahPermanen . ' akun berhasil dihapus permanen.';
        if ($jumlahLogDibersihkan > 0) {
            $pesan .= ' ' . $jumlahLogDibersihkan . ' log tanpa akun aktif juga dibersihkan.';
        }

        return redirect()->route('admin.akun.log-hapus')->with('success', $pesan);
    }

    public function exportLogHapusDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Hapus Akun', ['No', 'Waktu', 'Akun', 'Role', 'Pelaku'], $this->exportLogHapusRows($request), 'log-hapus-akun-' . now()->format('Ymd-His'));
    }

    public function exportLogHapusPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Hapus Akun', ['No', 'Waktu', 'Akun', 'Role', 'Pelaku'], $this->exportLogHapusRows($request), 'log-hapus-akun-' . now()->format('Ymd-His'));
    }

    public function pulihkan(Request $request, int $id): RedirectResponse
    {
        $akun = User::onlyTrashed()->findOrFail($id);

        if (User::query()->where('username', $akun->username)->where('id', '!=', $akun->id)->exists()) {
            return back()->withErrors(['akun' => 'Username akun sudah dipakai akun aktif lain.']);
        }

        if (User::query()->where('email', $akun->email)->where('id', '!=', $akun->id)->exists()) {
            return back()->withErrors(['akun' => 'Email akun sudah dipakai akun aktif lain.']);
        }

        $akun->restore();
        $this->hapusLogDeleteAkun($akun->id);

        AuditLog::create([
            'user_id' => $request->user()->id,
            'nama_tabel' => 'akun',
            'data_id' => $akun->id,
            'nama_data' => $akun->username,
            'aksi' => 'RESTORE',
            'catatan' => 'Admin pulihkan akun. Role: ' . $akun->roleLabel(),
        ]);

        return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dipulihkan.');
    }

    public function pulihkanMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
            'visible_ids' => ['required', 'array', 'min:1'],
            'visible_ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dipulihkan.',
            'visible_ids.required' => 'Data halaman aktif belum terbaca. Refresh halaman lalu coba lagi.',
        ]);

        $idsHalamanAktif = collect($validated['visible_ids'])->map(fn ($id) => (int) $id)->unique();
        $idsDipilih = collect($validated['ids'])->map(fn ($id) => (int) $id)->intersect($idsHalamanAktif)->values();

        if ($idsDipilih->isEmpty()) {
            return back()->withErrors(['akun' => 'Pilih minimal satu log pada halaman pagination aktif.']);
        }

        $logs = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', 'DELETE')
            ->whereIn('id', $idsDipilih->all())
            ->get();

        $jumlahDipulihkan = 0;
        $jumlahDilewati = 0;

        foreach ($logs as $log) {
            $akun = User::onlyTrashed()->find($log->data_id);
            if (! $akun) {
                continue;
            }

            if (User::query()->where('username', $akun->username)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            if (User::query()->where('email', $akun->email)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            $akun->restore();
            AuditLog::query()->where('nama_tabel', 'akun')->where('data_id', $akun->id)->where('aksi', 'DELETE')->delete();
            $jumlahDipulihkan++;

            AuditLog::create([
                'user_id' => $request->user()->id,
                'nama_tabel' => 'akun',
                'data_id' => $akun->id,
                'nama_data' => $akun->username,
                'aksi' => 'RESTORE',
                'catatan' => 'Admin pulihkan akun (massal). Role: ' . $akun->roleLabel(),
            ]);
        }

        if ($jumlahDipulihkan === 0 && $jumlahDilewati === 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Tidak ada akun yang bisa dipulihkan.');
        }

        if ($jumlahDipulihkan > 0 && $jumlahDilewati > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', $jumlahDipulihkan . ' akun dipulihkan. ' . $jumlahDilewati . ' akun dilewati karena konflik username/email.');
        }

        if ($jumlahDipulihkan > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', $jumlahDipulihkan . ' akun berhasil dipulihkan.');
        }

        return redirect()->route('admin.akun.log-hapus')->withErrors(['akun' => 'Tidak ada akun yang bisa dipulihkan karena konflik username atau email.']);
    }

    public function pulihkanSemua(Request $request): RedirectResponse
    {
        $jumlahDipulihkan = 0;
        $jumlahDilewati = 0;

        foreach (User::onlyTrashed()->get() as $akun) {
            if (User::query()->where('username', $akun->username)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            if (User::query()->where('email', $akun->email)->where('id', '!=', $akun->id)->exists()) {
                $jumlahDilewati++;
                continue;
            }

            $akun->restore();
            $this->hapusLogDeleteAkun($akun->id);
            $jumlahDipulihkan++;

            AuditLog::create([
                'user_id' => $request->user()->id,
                'nama_tabel' => 'akun',
                'data_id' => $akun->id,
                'nama_data' => $akun->username,
                'aksi' => 'RESTORE',
                'catatan' => 'Admin pulihkan akun. Role: ' . $akun->roleLabel(),
            ]);
        }

        if ($jumlahDipulihkan === 0 && $jumlahDilewati === 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Tidak ada akun yang bisa dipulihkan.');
        }

        if ($jumlahDipulihkan > 0 && $jumlahDilewati > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Sebagian akun berhasil dipulihkan. ' . $jumlahDilewati . ' akun dilewati karena konflik username atau email.');
        }

        if ($jumlahDipulihkan > 0) {
            return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dipulihkan semua.');
        }

        return redirect()->route('admin.akun.log-hapus')->withErrors(['akun' => 'Tidak ada akun yang bisa dipulihkan karena konflik username atau email.']);
    }

    public function hapusPermanen(int $id): RedirectResponse
    {
        $akun = User::onlyTrashed()->findOrFail($id);

        AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('data_id', $akun->id)
            ->where('aksi', 'DELETE')
            ->delete();

        $akun->forceDelete();

        return redirect()->route('admin.akun.log-hapus')->with('success', 'Akun berhasil dihapus permanen.');
    }

    private function resolveRuanganId(Request $request): ?int
    {
        $current = $request->input('ruangan_id');

        if (filled($current) && Ruangan::query()->whereKey($current)->exists()) {
            return (int) $current;
        }

        $name = trim((string) $request->input('ruangan_name_display', ''));

        if ($name === '' || mb_strtolower($name) === 'belum dipilih') {
            return null;
        }

        return Ruangan::query()->where('nama_ruangan', $name)->value('id');
    }

    private function availablePrimaryRuanganOptions(?User $currentUser = null)
    {
        $occupiedRoomIds = DB::table('ruangan_user')
            ->where('utama', true)
            ->when($currentUser, fn ($query) => $query->where('user_id', '!=', $currentUser->id))
            ->pluck('ruangan_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        return Ruangan::query()
            ->when($occupiedRoomIds->isNotEmpty(), fn ($query) => $query->whereNotIn('id', $occupiedRoomIds->all()))
            ->orderBy('nama_ruangan')
            ->get();
    }

    private function isPrimaryRuanganTakenByAnotherUser($ruanganUtamaId, ?int $exceptUserId = null): bool
    {
        if (! $ruanganUtamaId) {
            return false;
        }

        return DB::table('ruangan_user')
            ->where('ruangan_id', (int) $ruanganUtamaId)
            ->where('utama', true)
            ->when($exceptUserId, fn ($query) => $query->where('user_id', '!=', $exceptUserId))
            ->exists();
    }

    private function syncUserRuangan(User $user, ?int $ruanganUtamaId, array $ruanganSecondaryIds = []): void
    {
        $user->refresh();
        $ruanganUtamaId = $ruanganUtamaId ?: null;
        $secondaryIds = collect($ruanganSecondaryIds)
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => $ruanganUtamaId && $id === (int) $ruanganUtamaId)
            ->unique()
            ->values();

        DB::table('ruangan_user')
            ->where('user_id', $user->id)
            ->update(['secondary' => false, 'utama' => false]);

        if ($ruanganUtamaId) {
            DB::table('ruangan_user')
                ->where('ruangan_id', $ruanganUtamaId)
                ->where('user_id', '!=', $user->id)
                ->update(['secondary' => false]);
        }

        $syncData = [];
        if ($ruanganUtamaId) {
            $syncData[$ruanganUtamaId] = ['utama' => true, 'secondary' => true];
        }
        foreach ($secondaryIds as $secondaryId) {
            $syncData[$secondaryId] = ['utama' => false, 'secondary' => false];
        }

        $user->ruanganLinks()->sync($syncData);
    }

    private function formatUserRuanganSummary(User $user): string
    {
        $user->loadMissing('ruanganLinks');
        $secondary = $user->ruanganLinks
            ->reject(fn ($ruangan) => (bool) ($ruangan->pivot->utama ?? false))
            ->pluck('nama_ruangan')
            ->values()
            ->all();

        return 'Utama: ' . ($user->primaryRuanganLink()?->nama_ruangan ?? '-') . '; Secondary: ' . (empty($secondary) ? '-' : implode(', ', $secondary));
    }

    private function exportAkunRows(Request $request): array
    {
        $roleDipilih = collect((array) $request->input('role_id', []))->filter()->map(fn($id) => (int)$id)->values();

        return $this->filteredAkunQuery($request, $roleDipilih)->get()->map(function (User $akun, int $index) {
            return [
                $index + 1,
                optional($akun->created_at)->format('d/m/Y H:i'),
                $akun->username,
                str_ends_with((string) $akun->email, '@pending.local') ? '-' : $akun->email,
                $akun->roleLabel(),
                $akun->creator?->username ?? '-',
            ];
        })->all();
    }

    private function exportLogResetRows(Request $request): array
    {
        $roleDipilih = collect((array) $request->input('role_id', []))->filter()->map(fn($id) => (int)$id)->values();

        return $this->hydrateAkunRoleLabels($this->queryLog($request, 'RESET', $roleDipilih)->get())->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->nama_data,
                $item->target_role_label ?? '-',
                $item->user?->username ?? '-',
            ];
        })->all();
    }

    private function exportLogHapusRows(Request $request): array
    {
        $roleDipilih = collect((array) $request->input('role_id', []))->filter()->map(fn($id) => (int)$id)->values();

        return $this->hydrateAkunRoleLabels($this->queryLog($request, 'DELETE', $roleDipilih)->get()
            ->filter(fn ($item) => User::onlyTrashed()->whereKey($item->data_id)->exists())
            ->values())
            ->map(function (AuditLog $item, int $index) {
                return [
                    $index + 1,
                    optional($item->created_at)->format('d/m/Y H:i'),
                    $item->nama_data,
                    $item->target_role_label ?? '-',
                    $item->user?->username ?? '-',
                ];
            })->all();
    }

    private function filteredAkunQuery(Request $request, \Illuminate\Support\Collection $roleDipilih)
    {
        $query = User::query();

        if ($request->filled('username')) {
            $username = $request->input('username');
            $query->where('username', 'like', '%' . $username . '%');
        }

        if ($request->filled('email')) {
            $email = $request->input('email');
            $query->where('email', 'like', '%' . $email . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $query->whereHas('creator', function ($creatorQuery) use ($pelaku) {
                $creatorQuery->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        if ($roleDipilih->isNotEmpty()) {
            $query->whereIn('id_role', $roleDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        return $query->orderByDesc('created_at')->orderByDesc('id');
    }

    private function hapusLogDeleteAkun(int $akunId): void
    {
        AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('data_id', $akunId)
            ->where('aksi', 'DELETE')
            ->delete();
    }

    private function queryLog(Request $request, string $aksi, ?\Illuminate\Support\Collection $roleDipilih = null)
    {
        $query = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->with('user')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($aksi === 'DELETE') {
            $trashedAccountIds = User::onlyTrashed()->pluck('id');
            $query->whereIn('data_id', $trashedAccountIds->all());
        }

        if ($roleDipilih?->isNotEmpty()) {
            $akunIds = User::withTrashed()
                ->whereIn('id_role', $roleDipilih->all())
                ->pluck('id');

            $query->whereIn('data_id', $akunIds);
        }

        if ($request->filled('cari')) {
            $query->where('nama_data', 'like', '%' . $request->input('cari') . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = $request->input('pelaku');
            $query->whereHas('user', function ($userQuery) use ($pelaku) {
                $userQuery->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        return $query;
    }

    private function hydrateAkunRoleLabels(\Illuminate\Support\Collection $logs): \Illuminate\Support\Collection
    {
        $usersById = User::withTrashed()
            ->with('role')
            ->whereIn('id', $logs->pluck('data_id')->filter()->unique()->values())
            ->get()
            ->keyBy('id');

        return $logs->map(function (AuditLog $log) use ($usersById) {
            $user = $usersById[$log->data_id] ?? null;
            $log->target_role_label = $user ? $user->roleLabel() : '-';

            return $log;
        });
    }

    private function akunRoleOptions(): \Illuminate\Support\Collection
    {
        return Role::query()
            ->when(! auth()->user()->isSuperAdmin(), fn($q) => $q->where('nama', '!=', SystemRoleRegistry::superAdminName()))
            ->orderByRaw("CASE WHEN nama = 'Super Admin' THEN 0 WHEN nama = 'Admin' THEN 1 WHEN nama = 'Manager' THEN 2 WHEN nama = 'Guru' THEN 3 ELSE 4 END")
            ->orderBy('nama')
            ->get()
            ->map(fn ($role) => (object) ['id' => $role->id, 'key' => SystemRoleRegistry::keyForName($role->name), 'name' => $role->name])
            ->values();
    }

    private function daftarNamaAkunDariLog(string $aksi)
    {
        $logs = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->orderBy('nama_data')
            ->get(['nama_data', 'data_id']);

        $userIds = $logs->pluck('data_id')->filter()->unique();
        $users = User::withTrashed()->with('role')->whereIn('id', $userIds)->get()->keyBy('id');

        return $logs->map(function ($log) use ($users) {
            $u = $users[$log->data_id] ?? null;
            return (object)[
                'username' => $log->nama_data,
                'role' => $u ? $u->roleLabel() : '-'
            ];
        })->filter(fn($i) => $i->username)->unique('username')->values();
    }

    private function daftarPelakuDariLog(string $aksi)
    {
        $logs = AuditLog::query()
            ->where('nama_tabel', 'akun')
            ->where('aksi', $aksi)
            ->with(['user.role'])
            ->get();

        return $logs->map(function (AuditLog $log) {
            return (object)[
                'username' => $log->user?->username,
                'role' => $log->user?->roleLabel() ?? '-'
            ];
        })->filter(fn($i) => $i->username)->unique('username')->sortBy('username')->values();
    }
}
