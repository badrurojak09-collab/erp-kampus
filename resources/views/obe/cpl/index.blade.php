@extends('layouts.app')

@section('judul', 'CPL')

@section('konten')
    <div class="space-y-5">
        <div class="poles-card poles-card-pad">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="poles-heading-md">Capaian Pembelajaran Lulusan (CPL)</h2>
                    <p class="mt-1 text-sm poles-body">Daftar CPL per program studi dan kurikulum.</p>
                </div>
                <a href="{{ route('obe.cpl.create') }}" class="poles-btn poles-btn-primary">Tambah CPL</a>
            </div>

            @if (session('sukses'))
                <div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('sukses') }}
                </div>
            @endif

            <form method="GET" action="{{ route('obe.cpl.index') }}" class="mt-4 grid gap-3 md:grid-cols-3">
                <select name="prodi_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua Program Studi</option>
                    @foreach (($daftarProdi ?? []) as $prodi)
                        <option value="{{ $prodi->id }}" @selected(request('prodi_id') == $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
                <button type="submit" class="poles-btn poles-btn-secondary" style="min-height:40px;">Filter</button>
                <a href="{{ route('obe.cpl.index') }}" class="poles-btn poles-btn-secondary" style="min-height:40px;">Reset</a>
            </form>

            <div class="mt-5 overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kategori</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Program Studi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Kurikulum</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Urutan</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->kode }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $labelKategori = str_replace('_', ' ', $item->kategori);
                                        $warnaKategori = match ($item->kategori) {
                                            'sikap' => 'background:#fef3c7;color:#92400e;',
                                            'pengetahuan' => 'background:#dbeafe;color:#1e40af;',
                                            'keterampilan_umum' => 'background:#dcfce7;color:#166534;',
                                            'keterampilan_khusus' => 'background:#ede9fe;color:#5b21b6;',
                                            default => 'background:#e2e8f0;color:#334155;',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold" style="{{ $warnaKategori }}">
                                        {{ ucfirst($labelKategori) }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->prodi?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->kurikulum?->nama ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->urutan }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-2">
                                        <a href="{{ route('obe.cpl.edit', $item) }}"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            Ubah
                                        </a>
                                        <a href="{{ route('obe.cpl.matriks', $item) }}"
                                           class="poles-btn poles-btn-secondary" style="min-height:32px;padding:4px 12px;font-size:12px;">
                                            Matriks
                                        </a>
                                        <form method="POST" action="{{ route('obe.cpl.destroy', $item) }}"
                                              onsubmit="return confirm('Hapus CPL ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="poles-btn" style="min-height:32px;padding:4px 12px;font-size:12px;border-color:#fecaca;color:#b91c1c;background:#fff;">
                                                Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-sm text-slate-500">
                                    Belum ada CPL. Tambahkan CPL pertama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $daftar->links() }}
            </div>
        </div>
    </div>
@endsection
