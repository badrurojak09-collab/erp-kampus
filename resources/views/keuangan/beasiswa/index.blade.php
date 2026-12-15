@extends('layouts.app')

@section('judul', 'Beasiswa dan Keringanan')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-slate-600">Potongan otomatis diterapkan saat tagihan dibuat pada tahun akademik beasiswa.</p>
            @if (auth()->user()->isAdminKeuangan())
                <a href="{{ route('keuangan.beasiswa.create') }}"
                   class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Tambah Beasiswa
                </a>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Potongan</th>
                            <th class="px-5 py-3">Penerima</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($beasiswa as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tahunAkademik?->label }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    @if ($item->jenis_potongan === 'persen')
                                        {{ number_format((float) $item->nilai, 2, ',', '.') }}%
                                    @else
                                        Rp {{ number_format((float) $item->nilai, 0, ',', '.') }}
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->mahasiswa_count }} mahasiswa</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $item->is_aktif ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $item->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3">
                                    <div class="flex justify-end gap-2">
                                        @if (auth()->user()->isAdminKeuangan())
                                            <a href="{{ route('keuangan.beasiswa.edit', $item) }}"
                                               class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('keuangan.beasiswa.destroy', $item) }}"
                                                  onsubmit="return confirm('Hapus beasiswa {{ $item->nama }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada beasiswa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $beasiswa->links() }}
        </div>
    </div>
@endsection
