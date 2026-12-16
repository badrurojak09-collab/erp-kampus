@extends('layouts.app')

@section('judul', 'Pengajuan Surat Mahasiswa')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('surat.pengajuan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status Pengajuan</label>
                    <select id="status" name="status" class="w-48 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\Surat::PENGAJUAN_STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($statusTerpilih === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            <a href="{{ route('surat.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">&larr; Kembali ke Surat</a>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Pemohon</th>
                            <th class="px-5 py-3">Jenis Surat</th>
                            <th class="px-5 py-3">Perihal</th>
                            <th class="px-5 py-3">Diajukan</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Nomor</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pengajuan as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->mahasiswa?->nama ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_jenis_surat }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $item->perihal }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->label_pengajuan_status }}</td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item->nomor_surat ?? '-' }}</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('surat.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Tinjau</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada pengajuan surat mahasiswa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $pengajuan->links() }}
        </div>
    </div>
@endsection
