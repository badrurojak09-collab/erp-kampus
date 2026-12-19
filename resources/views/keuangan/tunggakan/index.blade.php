@extends('layouts.app')

@section('judul', 'Tunggakan dan Blokir KRS')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs uppercase tracking-wide text-slate-500">Total Tunggakan</p>
                    <p class="mt-1 text-2xl font-semibold text-rose-700">Rp {{ number_format($totalTunggakan, 0, ',', '.') }}</p>
                </div>
                @if (! auth()->user()->isOperatorProdi())
                    <form method="GET" action="{{ route('keuangan.tunggakan.index') }}" class="flex flex-wrap items-end gap-2">
                        <div>
                            <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-500">Program Studi</label>
                            <select id="prodi_id" name="prodi_id" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                <option value="">Semua prodi</option>
                                @foreach ($prodi as $item)
                                    <option value="{{ $item->id }}" @selected($prodiId === $item->id)>{{ $item->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                    </form>
                @endif
            </div>
            <p class="mt-2 text-xs text-slate-500">
                Mahasiswa dengan tagihan belum lunas otomatis diblokir dari pengajuan KRS.
                Admin keuangan dapat memberi override dengan alasan tercatat.
            </p>
        </div>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($perProdi as $prodiTotal)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <p class="text-xs text-slate-500">{{ $prodiTotal['nama'] }}</p>
                    <p class="mt-1 text-lg font-semibold text-slate-900">Rp {{ number_format($prodiTotal['total'], 0, ',', '.') }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">Tidak ada tunggakan.</p>
            @endforelse
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Prodi</th>
                            <th class="px-5 py-3">Jumlah Tagihan</th>
                            <th class="px-5 py-3">Total Tunggakan</th>
                            <th class="px-5 py-3">Blokir KRS</th>
                            @if ($bolehOverride)
                                <th class="px-5 py-3 text-right">Override</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $baris)
                            <tr>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $baris['mahasiswa']->nama }}</p>
                                    <p class="text-xs text-slate-500">{{ $baris['mahasiswa']->nim }} &middot; Angkatan {{ $baris['mahasiswa']->angkatan }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['mahasiswa']->prodi?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris['jumlah'] }}</td>
                                <td class="px-5 py-3 font-medium text-rose-700">Rp {{ number_format($baris['total'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3">
                                    @if ($baris['mahasiswa']->blokirOverride)
                                        <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Override aktif</span>
                                        <p class="mt-1 max-w-xs text-xs text-slate-500">{{ $baris['mahasiswa']->blokirOverride->alasan }}</p>
                                    @else
                                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-800">Diblokir</span>
                                    @endif
                                </td>
                                @if ($bolehOverride)
                                    <td class="px-5 py-3">
                                        <div class="flex flex-col items-end gap-1">
                                            <form method="POST" action="{{ route('keuangan.tunggakan.override', $baris['mahasiswa']) }}" class="flex flex-wrap items-center justify-end gap-1">
                                                @csrf
                                                <input name="alasan" type="text" required minlength="5" maxlength="500" placeholder="Alasan override"
                                                       class="w-44 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Simpan</button>
                                            </form>
                                            @if ($baris['mahasiswa']->blokirOverride)
                                                <form method="POST" action="{{ route('keuangan.tunggakan.override.hapus', $baris['mahasiswa']) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs text-rose-700 hover:underline">Hapus override</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Tidak ada mahasiswa menunggak.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $daftar->links() }}
        </div>
    </div>
@endsection
