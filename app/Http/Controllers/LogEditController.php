<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\SystemRoleRegistry;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogEditController extends Controller
{
    public function index(Request $request): View
    {
        $isSuperAdmin = auth()->user()?->isSuperAdmin() ?? false;

        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->reject(fn ($item) => ! $isSuperAdmin && $item === 'pengaturan_website')
            ->values();

        $daftarPelaku = User::withTrashed()
            ->whereIn('id', $this->baseQuery()->distinct()->pluck('user_id'))
            ->with('role')
            ->get()
            ->map(fn($u) => [
                'username' => $u->username,
                'role' => $u->roleLabel()
            ])
            ->sortBy('username')
            ->values();

        $daftarKolom = $this->baseQuery()
            ->select('kolom')
            ->whereNotNull('kolom')
            ->where('kolom', '!=', '')
            ->distinct()
            ->orderBy('kolom')
            ->pluck('kolom')
            ->values();

        $daftarDataLama = $this->baseQuery()
            ->whereNotNull('data_lama')
            ->where('data_lama', '!=', '')
            ->distinct()
            ->pluck('data_lama')
            ->filter(fn ($v) => filled($v))
            ->sort()
            ->values();

        $daftarDataBaru = $this->baseQuery()
            ->whereNotNull('data_baru')
            ->where('data_baru', '!=', '')
            ->distinct()
            ->pluck('data_baru')
            ->filter(fn ($v) => filled($v))
            ->sort()
            ->values();

        return view('pages.log-audit', [
            'judul' => 'Log Edit',
            'data' => $this->filteredQuery($request)->paginate(20)->withQueryString(),
            'tipeDipilih' => $tipeDipilih,
            'daftarKolom' => $daftarKolom,
            'daftarPelaku' => $daftarPelaku,
            'daftarDataLama' => $daftarDataLama,
            'daftarDataBaru' => $daftarDataBaru,
            'isSuperAdmin' => $isSuperAdmin,
        ]);
    }

    public function hapusMassal(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:log_audit,id'],
        ], [
            'ids.required' => 'Pilih minimal satu log untuk dihapus.',
        ]);

        $jumlah = $this->baseQuery()
            ->whereIn('id', $validated['ids'])
            ->delete();

        return redirect()->route('log-edit')->with('success', $jumlah . ' log edit berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Edit', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data', 'Kolom', 'Data Lama', 'Data Baru'], $this->exportRows($request), 'log-edit-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Edit', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Data', 'Kolom', 'Data Lama', 'Data Baru'], $this->exportRows($request), 'log-edit-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->user?->username ?? '-',
                str($item->nama_tabel)->replace('_', ' ')->title(),
                $item->nama_data,
                $item->kolom,
                $item->data_lama,
                $item->data_baru,
            ];
        })->all();
    }

    private function baseQuery()
    {
        $user = auth()->user();
        $query = AuditLog::query()->with('user')->where('aksi', 'UPDATE');

        if ($user && ! $user->isSuperAdmin()) {
            $superAdminIds = User::withTrashed()
                ->whereIn('id_role', SystemRoleRegistry::idsForKeys(['admin']))
                ->pluck('id');

            $query->where('nama_tabel', '!=', 'pengaturan_website');
            $query->where(function($q) use ($superAdminIds) {
                $q->where('nama_tabel', '!=', 'akun')
                  ->orWhereNotIn('data_id', $superAdminIds);
            });
        }

        return $query;
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery();

        $kolomFilter = trim((string) $request->input('kolom', $request->input('data', '')));
        if ($kolomFilter !== '') {
            $query->where('kolom', 'like', '%' . $kolomFilter . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $query->whereHas('user', function (Builder $builder) use ($pelaku) {
                $builder->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        if ($request->filled('data_lama')) {
            $query->where('data_lama', 'like', '%' . trim((string) $request->input('data_lama')) . '%');
        }

        if ($request->filled('data_baru')) {
            $query->where('data_baru', 'like', '%' . trim((string) $request->input('data_baru')) . '%');
        }

        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($tipeDipilih->isNotEmpty()) {
            $query->whereIn('nama_tabel', $tipeDipilih->all());
        }

        if ($request->filled('mulai')) {
            $query->whereDate('created_at', '>=', $request->input('mulai'));
        }

        if ($request->filled('selesai')) {
            $query->whereDate('created_at', '<=', $request->input('selesai'));
        }

        $arah = $request->get('arah', 'desc') === 'asc' ? 'asc' : 'desc';
        return $query->orderBy('created_at', $arah)->orderBy('id', $arah);
    }
}
