<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\DocxTableExportService;
use App\Services\PdfTableExportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LogTambahController extends Controller
{
    public function index(Request $request): View
    {
        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();
        $aksiDipilih = collect($request->input('aksi', []))
            ->filter(fn ($item) => filled($item))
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

        $daftarData = $this->baseQuery()
            ->select('nama_data', 'nama_tabel')
            ->whereNotNull('nama_data')
            ->get()
            ->groupBy('nama_data')
            ->map(fn($group) => [
                'nama' => $group->first()->nama_data,
                'tipe' => str($group->first()->nama_tabel)->replace('_', ' ')->title()
            ])
            ->sortBy('nama')
            ->values();

        return view('pages.log-tambah', [
            'judul' => 'Log Tambah',
            'data' => $this->filteredQuery($request)->paginate(20)->withQueryString(),
            'tipeDipilih' => $tipeDipilih,
            'aksiDipilih' => $aksiDipilih,
            'daftarData' => $daftarData,
            'daftarPelaku' => $daftarPelaku,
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

        return redirect()->route('log-tambah')->with('success', $jumlah . ' log tambah berhasil dihapus.');
    }

    public function exportDocx(Request $request, DocxTableExportService $docx): \Symfony\Component\HttpFoundation\Response
    {
        return $docx->download('Laporan Log Tambah', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Aksi', 'Data'], $this->exportRows($request), 'log-tambah-' . now()->format('Ymd-His'));
    }

    public function exportPdf(Request $request, PdfTableExportService $pdf): \Symfony\Component\HttpFoundation\Response
    {
        return $pdf->download('Laporan Log Tambah', ['No', 'Tanggal', 'Pelaku', 'Tipe', 'Aksi', 'Data'], $this->exportRows($request), 'log-tambah-' . now()->format('Ymd-His'));
    }

    private function exportRows(Request $request): array
    {
        return $this->filteredQuery($request)->get()->map(function (AuditLog $item, int $index) {
            return [
                $index + 1,
                optional($item->created_at)->format('d/m/Y H:i'),
                $item->user?->username ?? '-',
                str($item->nama_tabel)->replace('_', ' ')->title(),
                match ($item->aksi) {
                    'CREATE' => 'Tambah',
                    'REQUEST' => 'Permintaan',
                    'APPROVE' => 'Setujui',
                    'REJECT' => 'Tolak',
                    default => $item->aksi,
                },
                $item->nama_data,
            ];
        })->all();
    }

    private function baseQuery()
    {
        return AuditLog::query()
            ->with('user')
            ->where('nama_tabel', '!=', 'akun')
            ->whereIn('aksi', ['CREATE', 'REQUEST', 'APPROVE', 'REJECT']);
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->baseQuery();

        if ($request->filled('data')) {
            $query->where('nama_data', 'like', '%' . trim((string) $request->input('data')) . '%');
        }

        if ($request->filled('pelaku')) {
            $pelaku = trim((string) $request->input('pelaku'));
            $query->whereHas('user', function (Builder $builder) use ($pelaku) {
                $builder->where('username', 'like', '%' . $pelaku . '%');
            });
        }

        $tipeDipilih = collect($request->input('tipe', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($tipeDipilih->isNotEmpty()) {
            $query->whereIn('nama_tabel', $tipeDipilih->all());
        }

        $aksiDipilih = collect($request->input('aksi', []))
            ->filter(fn ($item) => filled($item))
            ->values();

        if ($aksiDipilih->isNotEmpty()) {
            $query->whereIn('aksi', $aksiDipilih->all());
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
