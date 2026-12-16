@extends('layouts.app')

@section('judul', 'Surat Keterangan Saya')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-sm text-slate-600">{{ $mahasiswa->nama }} &middot; {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }}</p>
                <p class="text-xs text-slate-500">Ajukan permohonan surat keterangan. Surat terbit setelah diverifikasi admin.</p>
            </div>
            <a href="{{ route('surat-saya.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ajukan Surat</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Jenis Surat</th>
                            <th class="px-5 py-3">Perihal</th>
                            <th class="px-5 py-3">Diajukan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $item->label_jenis_surat }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->perihal }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->pengajuan_status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->pengajuan_status === 'menunggu' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $item->label_pengajuan_status }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item->nomor_surat ?? '-' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('surat-saya.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada permohonan surat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftar->links() }}
        </div>
    </div>
@endsection
