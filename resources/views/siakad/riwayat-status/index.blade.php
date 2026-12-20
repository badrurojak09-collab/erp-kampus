@extends('layouts.app')

@section('judul', 'Riwayat Status Mahasiswa')

@section('konten')
    <div class="space-y-4">
        <form method="GET" action="{{ route('riwayat-status.index') }}" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="q" class="mb-1 block text-xs font-medium text-slate-500">Cari Mahasiswa</label>
                <input id="q" type="search" name="q" value="{{ $kataKunci }}" placeholder="NIM atau nama"
                       class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            </div>
            <div>
                <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                    <option value="">Semua</option>
                    @foreach ($pilihanStatus as $nilai => $label)
                        <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
        </form>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Perubahan Status</h3>
                <p class="text-xs text-slate-500">Setiap perubahan status mahasiswa tercatat otomatis di sini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Mulai</th>
                            <th class="px-5 py-3">Selesai</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Nomor SK</th>
                            <th class="px-5 py-3">Dicatat Oleh</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarRiwayat as $riwayat)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $riwayat->mahasiswa?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $riwayat->mahasiswa?->nim }} &middot; {{ $riwayat->mahasiswa?->prodi?->nama }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $riwayat->label_status }}</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $riwayat->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $riwayat->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $riwayat->alasan ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $riwayat->nomor_sk ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $riwayat->pengguna?->name ?? 'Sistem' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada riwayat status.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftarRiwayat->links() }}
        </div>
    </div>
@endsection
