<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\SystemRoleRegistry;
use App\Support\SystemSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\LogEditHelper;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Symfony\Component\HttpFoundation\Response;

class AkunController extends Controller
{
    public function pengaturan(Request $request): View
    {
        $user = $request->user();

        return view('pages.akun-pengaturan', [
            'judul' => 'Pengaturan Akun',
            'user' => $user,
            'googleReady' => SystemSettings::featureEnabled('google_login_enabled')
                && filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
        ]);
    }

    public function edit(Request $request): View
    {
        $user = $request->user();

        $baseQuery = $this->baseAuditQuery($user);
        $filteredQuery = $this->filteredAuditQuery($request, $user);

        // Fetch distinct values for filters from the base query to ensure they match available data
        $daftarKolom = $baseQuery->clone()->whereNotNull('kolom')->distinct()->pluck('kolom')->sort()->values();
        $daftarDataLama = $baseQuery->clone()->whereNotIn('kolom', ['Password', 'Google ID'])->whereNotNull('data_lama')->distinct()->pluck('data_lama')->sort()->values();
        $daftarDataBaru = $baseQuery->clone()->whereNotIn('kolom', ['Password', 'Google ID'])->whereNotNull('data_baru')->distinct()->pluck('data_baru')->sort()->values();

        // Fetch distinct targets (nama_data) - which accounts were modified
        $isSuperAdmin = $user->isSuperAdmin();
        $daftarTarget = $baseQuery->clone()
            ->whereNotNull('nama_data')
            ->distinct()
            ->pluck('nama_data')
            ->sort()
            ->values();

        // Fetch distinct actors (pelaku) who have modified accounts
        $pelakuIds = $baseQuery->clone()->distinct()->pluck('user_id')->filter()->values();
        $daftarPelaku = User::query()
            ->whereIn('id', $pelakuIds)
            ->with('role')
            ->when(!$isSuperAdmin, function($q) {
                // Keep actors as they are, baseQuery already filters the targets
            })
            ->get()
            ->map(fn (User $u) => (object)[
                'username' => $u->username,
                'role' => $u->roleLabel()
            ])
            ->sortBy('username')
            ->values();

        return view('pages.akun-edit', [
            'judul' => 'Log Modifikasi Akun',
            'user' => $user,
            'googleReady' => SystemSettings::featureEnabled('google_login_enabled')
                && filled(config('services.google.client_id'))
                && filled(config('services.google.client_secret'))
                && filled(config('services.google.redirect')),
            'auditLogs' => $filteredQuery->get(),
            'daftarKolom' => $daftarKolom,
            'daftarDataLama' => $daftarDataLama,
            'daftarDataBaru' => $daftarDataBaru,
            'daftarPelaku' => $daftarPelaku,
            'daftarTarget' => $daftarTarget,
        ]);
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log modifikasi akun untuk dihapus.',
        ]);

        $jumlah = $this->baseAuditQuery($request->user())
            ->whereIn('id', $validated['ids'])
            ->delete();

        return redirect()->route('akun.edit')->with('success', $jumlah . ' log modifikasi akun berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): Response
    {
        return $docx->download('Laporan Log Modifikasi Akun', ['No', 'Tanggal', 'Target', 'User', 'Kolom', 'Data Lama', 'Data Baru'], $this->exportRows($request), 'log-modifikasi-akun-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): Response
    {
        return $pdf->download('Laporan Log Modifikasi Akun', ['No', 'Tanggal', 'Target', 'User', 'Kolom', 'Data Lama', 'Data Baru'], $this->exportRows($request), 'log-modifikasi-akun-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredAuditQuery($request, $request->user())->get()->map(function (AuditLog $log, int $index) {
            $isSensitive = in_array($log->kolom, ['Password', 'Google ID']);
            return [
                $index + 1,
                optional($log->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i'),
                $log->nama_data ?: '-',
                $log->user?->username ?? '-',
                $log->kolom ?: '-',
                $isSensitive ? '********' : ($log->data_lama ?: '-'),
                $isSensitive ? '********' : ($log->data_baru ?: '-'),
            ];
        })->all();
    }

    private function baseAuditQuery($user)
    {
        $query = AuditLog::query()
            ->with('user:id,username,id_role')
            ->where('aksi', 'UPDATE')
            ->where('nama_tabel', 'akun');

        // Sembunyikan log akun Super Admin dari admin biasa
        if (! $user->isSuperAdmin()) {
            $superAdminIds = User::withTrashed()
                ->whereIn('id_role', SystemRoleRegistry::idsForKeys(['admin']))
                ->pluck('id');

            $query->whereNotIn('data_id', $superAdminIds);
        }

        return $query;
    }

    private function filteredAuditQuery(Request $request, $user)
    {
        $filteredQuery = $this->baseAuditQuery($user);

        // Apply filters
        if ($request->filled('cari')) {
            $searchTerm = '%' . trim((string) $request->input('cari')) . '%';
            $filteredQuery->where(function ($query) use ($searchTerm) {
                $query->where('kolom', 'like', $searchTerm)
                      ->orWhere('data_lama', 'like', $searchTerm)
                      ->orWhere('data_baru', 'like', $searchTerm)
                      ->orWhere('nama_data', 'like', $searchTerm)
                      ->orWhere('catatan', 'like', $searchTerm);
            });
        }

        if ($request->filled('target')) {
            $filteredQuery->where('nama_data', 'like', '%' . $request->input('target') . '%');
        }

        if ($request->filled('kolom')) {
            $filteredQuery->where('kolom', 'like', '%' . $request->input('kolom') . '%');
        }

        if ($request->filled('data_lama')) {
            $filteredQuery->where('data_lama', 'like', '%' . $request->input('data_lama') . '%');
        }

        if ($request->filled('data_baru')) {
            $filteredQuery->where('data_baru', 'like', '%' . $request->input('data_baru') . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $filteredQuery->whereHas('user', function ($query) use ($pelaku) {
                $query->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        if ($request->filled('mulai')) {
            $filteredQuery->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $filteredQuery->whereDate('created_at', '<=', $request->input('selesai'));
        }

        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';
        return $filteredQuery->orderBy('created_at', $arah)->orderBy('id', $arah);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Capture old values before update
        $oldUsername = $user->username;
        $oldEmail = $user->email;

        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:30', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:100', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, strip, atau underscore.',
            'username.unique' => 'Username sudah digunakan.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $payload = [
            'username' => strtolower(trim($validated['username'])),
            'email' => strtolower(trim($validated['email'])),
        ];

        $passwordChanged = false;
        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
            $passwordChanged = true;
        }

        $user->update($payload);

        // Prepare for audit logging
        $changes = [];

        if ($oldUsername !== $payload['username']) {
            $changes[] = ['kolom' => 'Username', 'lama' => $oldUsername, 'baru' => $payload['username']];
        }
        if ($oldEmail !== $payload['email']) {
            $changes[] = ['kolom' => 'Email', 'lama' => $oldEmail, 'baru' => $payload['email']];
        }
        if ($passwordChanged) {
            $changes[] = ['kolom' => 'Password', 'lama' => '********', 'baru' => '********'];
        }

        if (!empty($changes)) {
            LogEditHelper::catatPerubahan(
                [
                    'nama_tabel' => 'akun',
                    'data_id' => $user->id,
                    'nama_data' => $oldUsername, // Use old username for consistency in audit trail
                    'catatan' => 'Pengguna mengubah profil sendiri.',
                ],
                $changes
            );
        }

        return redirect()->route('akun.pengaturan')->with('success', 'Pengaturan akun berhasil disimpan.');
    }
}
