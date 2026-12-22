<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\EksemplarBuku;
use App\Models\KategoriBuku;
use App\Models\PengaturanSistem;
use App\Services\PdfService;
use App\Services\QrCodeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EksemplarBukuController extends Controller
{
    public function store(Request $request, Buku $buku): RedirectResponse
    {
        $this->authorize('update', Buku::class);

        $data = $request->validate([
            'kode_inventaris' => ['nullable', 'string', 'max:60', Rule::unique('eksemplar_buku', 'kode_inventaris')],
            'status' => ['required', Rule::in(array_keys(EksemplarBuku::STATUS))],
            'lokasi_rak' => ['nullable', 'string', 'max:80'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $data['buku_id'] = $buku->id;
        $data['kode_inventaris'] = isset($data['kode_inventaris']) && trim($data['kode_inventaris']) !== ''
            ? trim($data['kode_inventaris'])
            : EksemplarBuku::kodeBerikutnya($buku);
        $data['lokasi_rak'] = isset($data['lokasi_rak']) && trim($data['lokasi_rak']) !== ''
            ? trim($data['lokasi_rak'])
            : $buku->lokasi_rak;

        EksemplarBuku::create($data);
        $buku->sinkronkanStokDariEksemplar();

        return redirect()->route('perpustakaan.buku.show', $buku)->with('sukses', 'Eksemplar buku berhasil ditambahkan.');
    }

    public function update(Request $request, EksemplarBuku $eksemplar): RedirectResponse
    {
        $this->authorize('update', Buku::class);

        $data = $request->validate([
            'kode_inventaris' => ['required', 'string', 'max:60', Rule::unique('eksemplar_buku', 'kode_inventaris')->ignore($eksemplar->id)],
            'status' => ['required', Rule::in(array_keys(EksemplarBuku::STATUS))],
            'lokasi_rak' => ['nullable', 'string', 'max:80'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $eksemplar->update($data);
        $eksemplar->buku?->sinkronkanStokDariEksemplar();

        return redirect()->route('perpustakaan.buku.show', $eksemplar->buku_id)->with('sukses', 'Status eksemplar berhasil diperbarui.');
    }

    public function destroy(EksemplarBuku $eksemplar): RedirectResponse
    {
        $this->authorize('delete', Buku::class);

        $buku = $eksemplar->buku;

        if ($eksemplar->status === 'dipinjam') {
            return redirect()->route('perpustakaan.buku.show', $buku)
                ->with('gagal', 'Eksemplar sedang dipinjam dan tidak dapat dihapus.');
        }

        $eksemplar->delete();
        $buku?->sinkronkanStokDariEksemplar();

        return redirect()->route('perpustakaan.buku.show', $buku)->with('sukses', 'Eksemplar buku berhasil dihapus.');
    }

    public const BATAS_LABEL = 120;

    /**
     * Halaman filter dan pratinjau label QR eksemplar (batch maupun satuan).
     */
    public function labelIndex(Request $request, QrCodeService $qr): View
    {
        $this->authorize('update', Buku::class);

        $eksemplar = $this->queryLabel($request)
            ->paginate(18)
            ->withQueryString();

        $qrList = [];
        foreach ($eksemplar as $item) {
            $qrList[$item->id] = $qr->dataUri($item->kode_inventaris, 120);
        }

        $daftarRak = EksemplarBuku::query()
            ->whereHas('buku')
            ->whereNotNull('lokasi_rak')
            ->where('lokasi_rak', '!=', '')
            ->distinct()
            ->pluck('lokasi_rak')
            ->merge(
                Buku::query()
                    ->whereNotNull('lokasi_rak')
                    ->where('lokasi_rak', '!=', '')
                    ->distinct()
                    ->pluck('lokasi_rak'),
            )
            ->filter(fn ($rak) => trim((string) $rak) !== '')
            ->unique()
            ->sort()
            ->values();

        $bukuTerpilih = $request->filled('buku_id')
            ? Buku::find($request->integer('buku_id'))
            : null;

        return view('perpustakaan.label.index', [
            'eksemplar' => $eksemplar,
            'qrList' => $qrList,
            'daftarKategori' => KategoriBuku::query()->orderBy('kode')->orderBy('nama')->get(),
            'kategoriTeks' => Buku::query()
                ->whereNotNull('kategori')
                ->whereNull('kategori_buku_id')
                ->distinct()
                ->orderBy('kategori')
                ->pluck('kategori'),
            'daftarRak' => $daftarRak,
            'bukuTerpilih' => $bukuTerpilih,
            'perpustakaan' => PengaturanSistem::aktif()->perpustakaanConfig(),
            'batasLabel' => self::BATAS_LABEL,
            'filter' => [
                'q' => trim((string) $request->query('q', '')),
                'kategori' => trim((string) $request->query('kategori', '')),
                'lokasi_rak' => trim((string) $request->query('lokasi_rak', '')),
                'buku_id' => $request->query('buku_id'),
                'status' => trim((string) $request->query('status', '')),
            ],
        ]);
    }

    /**
     * Cetak/unduh PDF grid A4 label QR eksemplar per filter kategori/rak/buku.
     */
    public function labelPdf(Request $request, PdfService $pdf, QrCodeService $qr): Response
    {
        $this->authorize('update', Buku::class);

        $daftar = $this->queryLabel($request)
            ->limit(self::BATAS_LABEL + 1)
            ->get();

        $terpotong = $daftar->count() > self::BATAS_LABEL;
        if ($terpotong) {
            $daftar = $daftar->take(self::BATAS_LABEL);
        }

        $labelFilter = $this->ringkasanFilterLabel($request);
        $namaBerkas = 'label-qr-eksemplar-'.now()->format('Y-m-d').'.pdf';

        return $this->renderLabelPdf($daftar, $pdf, $qr, $namaBerkas, $request->boolean('unduh'), $labelFilter, $terpotong);
    }

    /**
     * Cetak/unduh PDF label QR untuk satu eksemplar buku.
     */
    public function label(Request $request, EksemplarBuku $eksemplar, PdfService $pdf, QrCodeService $qr): Response
    {
        $this->authorize('update', Buku::class);

        $eksemplar->load(['buku.kategoriBuku']);
        $namaBerkas = 'label-qr-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $eksemplar->kode_inventaris).'.pdf';

        return $this->renderLabelPdf(
            collect([$eksemplar]),
            $pdf,
            $qr,
            $namaBerkas,
            $request->boolean('unduh'),
            'Eksemplar '.$eksemplar->kode_inventaris,
            false,
        );
    }

    /**
     * Query eksemplar yang dapat difilter untuk pratinjau maupun cetak batch label QR.
     */
    private function queryLabel(Request $request): Builder
    {
        $kata = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $lokasiRak = trim((string) $request->query('lokasi_rak', ''));
        $status = trim((string) $request->query('status', ''));

        return EksemplarBuku::query()
            ->with(['buku.kategoriBuku'])
            ->whereHas('buku')
            ->when($request->filled('buku_id'), fn (Builder $query) => $query->where('buku_id', $request->integer('buku_id')))
            ->when($status !== '', fn (Builder $query) => $query->where('status', $status))
            ->when($lokasiRak !== '', function (Builder $query) use ($lokasiRak): void {
                $query->where(function (Builder $sub) use ($lokasiRak): void {
                    $sub->where('lokasi_rak', $lokasiRak)
                        ->orWhere(function (Builder $cadangan) use ($lokasiRak): void {
                            $cadangan->where(function (Builder $kosong): void {
                                $kosong->whereNull('lokasi_rak')->orWhere('lokasi_rak', '');
                            })->whereHas('buku', fn (Builder $buku) => $buku->where('lokasi_rak', $lokasiRak));
                        });
                });
            })
            ->when($kategori !== '', function (Builder $query) use ($kategori): void {
                $query->whereHas('buku', function (Builder $buku) use ($kategori): void {
                    if (ctype_digit($kategori)) {
                        $buku->where('kategori_buku_id', (int) $kategori);
                    } else {
                        $buku->where(function (Builder $sub) use ($kategori): void {
                            $sub->where('kategori', $kategori)
                                ->orWhereHas('kategoriBuku', fn (Builder $kb) => $kb->where('nama', $kategori)->orWhere('kode', $kategori));
                        });
                    }
                });
            })
            ->when($kata !== '', function (Builder $query) use ($kata): void {
                $query->where(function (Builder $sub) use ($kata): void {
                    $sub->where('kode_inventaris', 'like', '%'.$kata.'%')
                        ->orWhere('lokasi_rak', 'like', '%'.$kata.'%')
                        ->orWhereHas('buku', fn (Builder $buku) => $buku->where('judul', 'like', '%'.$kata.'%')->orWhere('isbn', 'like', '%'.$kata.'%'));
                });
            })
            ->orderByRaw("COALESCE(NULLIF(lokasi_rak, ''), 'ZZZ')")
            ->orderBy('kode_inventaris');
    }

    private function ringkasanFilterLabel(Request $request): string
    {
        $bagian = [];

        if ($request->filled('buku_id')) {
            $buku = Buku::find($request->integer('buku_id'));
            if ($buku !== null) {
                $bagian[] = 'Buku: '.mb_strimwidth($buku->judul, 0, 36, '...');
            }
        }

        $kategori = trim((string) $request->query('kategori', ''));
        if ($kategori !== '') {
            if (ctype_digit($kategori)) {
                $kat = KategoriBuku::find((int) $kategori);
                $bagian[] = 'Kategori: '.($kat?->label_lengkap ?? $kategori);
            } else {
                $bagian[] = 'Kategori: '.$kategori;
            }
        }

        $rak = trim((string) $request->query('lokasi_rak', ''));
        if ($rak !== '') {
            $bagian[] = 'Rak: '.$rak;
        }

        $status = trim((string) $request->query('status', ''));
        if ($status !== '' && isset(EksemplarBuku::STATUS[$status])) {
            $bagian[] = 'Status: '.EksemplarBuku::STATUS[$status];
        }

        return implode(' · ', $bagian);
    }

    /**
     * @param  Collection<int, EksemplarBuku>  $daftar
     */
    private function renderLabelPdf(
        Collection $daftar,
        PdfService $pdf,
        QrCodeService $qr,
        string $namaBerkas,
        bool $unduh,
        string $labelFilter,
        bool $terpotong,
    ): Response {
        $items = $daftar->map(fn (EksemplarBuku $eksemplar) => [
            'eksemplar' => $eksemplar,
            'qr' => $qr->dataUri($eksemplar->kode_inventaris, 140),
        ]);

        $sistem = PengaturanSistem::aktif();

        return $pdf->render('perpustakaan.label.pdf', [
            'items' => $items,
            'sistem' => $sistem,
            'perpustakaan' => $sistem->perpustakaanConfig(),
            'labelFilter' => $labelFilter,
            'terpotong' => $terpotong,
            'batasLabel' => self::BATAS_LABEL,
        ], $namaBerkas, $unduh);
    }
}
