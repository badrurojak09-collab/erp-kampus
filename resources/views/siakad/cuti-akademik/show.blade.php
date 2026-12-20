@extends('layouts.app')

@section('judul', 'Detail Cuti Akademik')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Pengajuan Cuti Akademik</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $cuti->mahasiswa?->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $cuti->mahasiswa?->nim }} &middot; {{ $cuti->mahasiswa?->prodi?->nama }}
                        &middot; Status mahasiswa: {{ $cuti->mahasiswa?->label_status }}
                    </p>
                </div>
                <a href="{{ route('cuti-akademik.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>

            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Status</dt>
                    <dd class="mt-1"><span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">{{ $cuti->label_status }}</span></dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Tahun Akademik</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $cuti->tahunAkademik?->label ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Periode</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $cuti->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $cuti->tanggal_selesai?->format('d/m/Y') }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Nomor SK</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $cuti->nomor_sk ?: '-' }}</dd>
                </div>
            </dl>

            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alasan</p>
                <p class="mt-1 whitespace-pre-line">{{ $cuti->alasan }}</p>
            </div>

            @if ($cuti->alasan_penolakan)
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <strong>Catatan:</strong> {{ $cuti->alasan_penolakan }}
                </div>
            @endif

            @if ($cuti->lampiran)
                <p class="mt-4 text-sm"><a href="{{ asset('uploads/'.$cuti->lampiran) }}" target="_blank" class="font-medium text-indigo-700 hover:underline">Lihat lampiran</a></p>
            @endif

            <p class="mt-4 text-xs text-slate-500">
                Diajukan oleh {{ $cuti->pengaju?->name ?? '-' }}
                @if ($cuti->diproses_at)
                    &middot; Diproses {{ $cuti->pemroses?->name ?? '-' }} pada {{ $cuti->diproses_at?->locale('id')->translatedFormat('d F Y H:i') }}
                @endif
            </p>
        </div>

        @if ($cuti->status === 'diajukan' && auth()->user()->can('setujui', $cuti))
            <div class="grid gap-4 lg:grid-cols-2">
                <form method="POST" action="{{ route('cuti-akademik.setujui', $cuti) }}" class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-900">Setujui Cuti</h3>
                    <p class="mb-4 text-xs text-slate-500">Status mahasiswa otomatis berubah menjadi cuti dan tercatat di riwayat status.</p>
                    <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Setujui</button>
                </form>

                <form method="POST" action="{{ route('cuti-akademik.tolak', $cuti) }}" class="rounded-2xl border border-rose-200 bg-white p-5 shadow-sm">
                    @csrf
                    <h3 class="text-sm font-semibold text-slate-900">Tolak Pengajuan</h3>
                    <label for="alasan_penolakan" class="mt-2 mb-1 block text-xs font-medium text-slate-500">Alasan penolakan (wajib)</label>
                    <textarea id="alasan_penolakan" name="alasan_penolakan" rows="2" required maxlength="1000"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alasan_penolakan') }}</textarea>
                    @error('alasan_penolakan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    <button type="submit" class="mt-3 rounded-lg border border-rose-300 px-4 py-2 text-sm font-semibold text-rose-700 hover:bg-rose-50">Tolak</button>
                </form>
            </div>
        @endif

        @if ($cuti->status === 'disetujui' && auth()->user()->can('aktifKembali', $cuti))
            <form method="POST" action="{{ route('cuti-akademik.aktif-kembali', $cuti) }}" class="rounded-2xl border border-sky-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Aktif Kembali</h3>
                <p class="mb-4 text-xs text-slate-500">Akhiri cuti akademik dan kembalikan status mahasiswa menjadi aktif.</p>
                <button type="submit" class="rounded-lg bg-sky-600 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-700">Aktif Kembali</button>
            </form>
        @endif

        @if (auth()->user()->can('batalkan', $cuti))
            <form method="POST" action="{{ route('cuti-akademik.batalkan', $cuti) }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                @csrf
                <h3 class="text-sm font-semibold text-slate-900">Batalkan Cuti</h3>
                <label for="alasan_pembatalan" class="mt-2 mb-1 block text-xs font-medium text-slate-500">Alasan pembatalan (opsional)</label>
                <textarea id="alasan_pembatalan" name="alasan_pembatalan" rows="2" maxlength="1000"
                          class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                <button type="submit" class="mt-3 rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100">Batalkan Cuti</button>
            </form>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Riwayat Status Mahasiswa</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Tanggal Mulai</th>
                            <th class="px-5 py-3">Tanggal Selesai</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Alasan</th>
                            <th class="px-5 py-3">Nomor SK</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($riwayat as $baris)
                            <tr>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3 font-medium text-slate-800">{{ $baris->label_status }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->alasan ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $baris->nomor_sk ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada riwayat status.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
