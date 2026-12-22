<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\EksemplarBuku;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
}
