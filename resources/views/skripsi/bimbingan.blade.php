@extends('layouts.app')

@section('judul', 'Bimbingan Skripsi')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('skripsi.bimbingan.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\SkripsiBimbingan::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected((string) $statusTerpilih === (string) $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Bimbingan yang Harus Ditinjau</h2>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($daftar as $item)
                    <div class="px-5 py-4 text-sm">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <a href="{{ route('skripsi.show', $item->skripsi) }}" class="font-semibold text-indigo-700 hover:underline">
                                    {{ $item->skripsi?->mahasiswa?->nama }} &middot; {{ $item->skripsi?->mahasiswa?->nim }}
                                </a>
                                <p class="text-xs text-slate-500">{{ $item->skripsi?->judul }}</p>
                            </div>
                            <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $item->status === 'disetujui' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'revisi' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">{{ $item->label_status }}</span>
                        </div>
                        <p class="mt-2 text-slate-700">{{ $item->tanggal?->format('d/m/Y') }} &middot; {{ $item->bab_topik }}</p>
                        @if ($item->catatan_mahasiswa)
                            <p class="mt-1 text-slate-600">{{ $item->catatan_mahasiswa }}</p>
                        @endif
                        @if ($item->file_konsultasi)
                            <p class="mt-1"><a href="{{ asset('uploads/'.$item->file_konsultasi) }}" target="_blank" class="text-xs font-medium text-indigo-700 hover:underline">Lihat file konsultasi</a></p>
                        @endif
                        @if ($item->catatan_dosen)
                            <p class="mt-1 rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-700"><strong>Catatan dosen:</strong> {{ $item->catatan_dosen }}</p>
                        @endif
                        @if ($item->status === 'menunggu')
                            <form method="POST" action="{{ route('skripsi.bimbingan.tinjau', $item) }}" class="mt-3 flex flex-wrap items-end gap-2">
                                @csrf
                                <select name="status" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                    <option value="disetujui">Disetujui</option>
                                    <option value="revisi">Revisi</option>
                                </select>
                                <input name="catatan_dosen" type="text" maxlength="2000" placeholder="Catatan dosen" class="min-w-0 flex-1 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada bimbingan yang ditugaskan.</p>
                @endforelse
            </div>
            {{ $daftar->links() }}
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Skripsi yang Anda Bimbing / Uji</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Mahasiswa</th>
                            <th class="px-5 py-3">Judul</th>
                            <th class="px-5 py-3">Jadwal Sidang</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($skripsiDibimbing as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3">
                                    <a href="{{ route('skripsi.show', $item) }}" class="font-medium text-indigo-700 hover:underline">{{ $item->mahasiswa?->nama }}</a>
                                    <p class="text-xs text-slate-500">{{ $item->mahasiswa?->nim }}</p>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($item->judul, 80) }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->tanggalSidangTeks() }}</td>
                                <td class="px-5 py-3 text-slate-700">{{ $item->label_status }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada skripsi yang ditugaskan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
