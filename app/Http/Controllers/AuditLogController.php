<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\ExcelService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $this->pastikanBoleh();

        $filter = $this->filter($request);

        return view('audit-log.index', [
            'daftar' => $this->query($request)->with('user')->paginate(20)->withQueryString(),
            'filter' => $filter,
            'daftarModel' => $this->daftarModel(),
            'daftarPengguna' => User::query()->orderBy('name')->get(['id', 'name', 'email']),
        ]);
    }

    public function xlsx(Request $request, ExcelService $excel): BinaryFileResponse
    {
        $this->pastikanBoleh();

        $baris = $this->query($request)
            ->with('user')
            ->limit(5000)
            ->get()
            ->map(fn (AuditLog $log) => [
                $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                $log->user?->name ?? 'Sistem',
                $log->aksi,
                $log->labelModel().' #'.($log->model_id ?? '-'),
                $this->ringkasData($log->data_lama),
                $this->ringkasData($log->data_baru),
                $log->ip_address ?? '-',
            ])
            ->all();

        return $excel->ekspor(
            'audit-log-'.now()->format('Ymd-His').'.xlsx',
            'Audit Log',
            ['Waktu', 'Pengguna', 'Aksi', 'Model', 'Data Lama', 'Data Baru', 'IP'],
            $baris,
            [0 => 20, 1 => 24, 2 => 28, 3 => 22, 4 => 48, 5 => 48, 6 => 16],
        );
    }

    private function pastikanBoleh(): void
    {
        abort_unless(request()->user()?->isAdminAkademik(), 403);
    }

    /**
     * @return array{tanggal_dari:?string, tanggal_sampai:?string, model:?string, user_id:?int}
     */
    private function filter(Request $request): array
    {
        return [
            'tanggal_dari' => $request->filled('tanggal_dari') ? (string) $request->query('tanggal_dari') : null,
            'tanggal_sampai' => $request->filled('tanggal_sampai') ? (string) $request->query('tanggal_sampai') : null,
            'model' => $request->filled('model') ? (string) $request->query('model') : null,
            'user_id' => $request->filled('user_id') ? $request->integer('user_id') : null,
        ];
    }

    /**
     * @return Builder<AuditLog>
     */
    private function query(Request $request): Builder
    {
        $filter = $this->filter($request);

        return AuditLog::query()
            ->when($filter['tanggal_dari'], fn ($query, $tanggal) => $query->whereDate('created_at', '>=', $tanggal))
            ->when($filter['tanggal_sampai'], fn ($query, $tanggal) => $query->whereDate('created_at', '<=', $tanggal))
            ->when($filter['model'], fn ($query, $model) => $query->where('model_type', 'like', '%'.$model.'%'))
            ->when($filter['user_id'], fn ($query, $userId) => $query->where('user_id', $userId))
            ->orderByDesc('id');
    }

    /**
     * @return array<int, string>
     */
    private function daftarModel(): array
    {
        return [
            'Nilai' => 'Nilai',
            'Kelas' => 'Kelas / Kunci Nilai',
            'RevisiNilai' => 'Revisi Nilai',
            'Pembayaran' => 'Pembayaran',
            'Tagihan' => 'Tagihan',
            'User' => 'Pengguna (Peran/Hak Akses)',
        ];
    }

    private function ringkasData(?array $data): string
    {
        if ($data === null || $data === []) {
            return '-';
        }

        $bagian = [];
        foreach ($data as $kunci => $nilai) {
            if (is_array($nilai)) {
                $nilai = implode(', ', array_map(fn ($item) => is_scalar($item) ? (string) $item : json_encode($item), $nilai));
            } elseif (is_bool($nilai)) {
                $nilai = $nilai ? 'ya' : 'tidak';
            }

            $bagian[] = $kunci.': '.(is_scalar($nilai) || $nilai === null ? (string) $nilai : json_encode($nilai));
        }

        return mb_substr(implode('; ', $bagian), 0, 500);
    }
}
