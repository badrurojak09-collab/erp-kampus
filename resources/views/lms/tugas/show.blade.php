@extends('layouts.app')

@section('judul', 'Detail Tugas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $tugas->judul }}</h2>
                    @if ($tugas->deskripsi)
                        <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $tugas->deskripsi }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-500">
                        Tenggat: {{ $tugas->tenggat_at?->format('d/m/Y H:i') ?? '-' }} &middot;
                        Nilai maksimal: {{ $tugas->nilai_maksimal }}
                    </p>
                    @if ($tugas->punyaFile())
                        <a href="{{ route('lms.tugas.soal.unduh', $tugas) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                            Unduh soal
                        </a>
                    @endif
                </div>
                <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        @if (! $bolehUbah && auth()->user()->isMahasiswa())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Pengumpulan Saya</h3>
                @if ($pengumpulanSaya)
                    <p class="mt-2 text-sm text-slate-600">
                        Dikirim: {{ $pengumpulanSaya->submitted_at?->format('d/m/Y H:i') }}
                        @if ($pengumpulanSaya->terlambat)
                            <span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">Terlambat</span>
                        @endif
                    </p>
                    @if ($pengumpulanSaya->catatan)
                        <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $pengumpulanSaya->catatan }}</p>
                    @endif
                    @if ($pengumpulanSaya->punyaFile())
                        <a href="{{ route('lms.pengumpulan.unduh', $pengumpulanSaya) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                            Unduh jawaban saya
                        </a>
                    @endif
                    @if ($pengumpulanSaya->sudahDinilai())
                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-sm text-emerald-800">
                            Nilai: <strong>{{ $pengumpulanSaya->nilai }}</strong> / {{ $tugas->nilai_maksimal }}
                            @if ($pengumpulanSaya->umpan_balik)
                                <p class="mt-1 whitespace-pre-line">{{ $pengumpulanSaya->umpan_balik }}</p>
                            @endif
                        </div>
                    @endif
                    @if (\App\Models\PengaturanSistem::tampilkanKemiripanMahasiswa() && $cekSaya && $cekSaya->status_ekstraksi === 'berhasil')
                        <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
                            Kemiripan jawaban Anda: <strong>{{ number_format((float) $cekSaya->persentase, 0) }}%</strong>
                        </div>
                    @endif
                @endif

                <form method="POST" action="{{ route('lms.tugas.kumpul', $tugas) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Catatan</label>
                        <textarea name="catatan" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('catatan', $pengumpulanSaya?->catatan) }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                        <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            {{ $pengumpulanSaya ? 'Kirim Ulang' : 'Kumpulkan' }}
                        </button>
                    </div>
                </form>
                @if ($tugas->tenggat_at && now()->greaterThan($tugas->tenggat_at))
                    <p class="mt-2 text-xs text-rose-600">Tenggat sudah lewat; pengumpulan akan ditandai terlambat.</p>
                @endif
            </div>
        @endif

        @if ($bolehUbah)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-slate-900">Pengumpulan Mahasiswa</h3>
                    <a href="{{ route('lms.tugas.rekap', [$kelas, $tugas]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                        Rekap &amp; Ekspor
                    </a>
                </div>
                @if ($daftarPengumpulan->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada pengumpulan.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($daftarPengumpulan as $pengumpulan)
                            <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <p class="font-medium text-slate-900">
                                            {{ $pengumpulan->mahasiswa?->nama }} ({{ $pengumpulan->mahasiswa?->nim }})
                                        </p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            Dikirim: {{ $pengumpulan->submitted_at?->format('d/m/Y H:i') }}
                                            @if ($pengumpulan->terlambat)
                                                <span class="ml-2 rounded-full bg-rose-100 px-2 py-0.5 text-xs font-semibold text-rose-700">Terlambat</span>
                                            @endif
                                        </p>
                                        @if ($pengumpulan->catatan)
                                            <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $pengumpulan->catatan }}</p>
                                        @endif
                                        @if ($pengumpulan->punyaFile())
                                            <a href="{{ route('lms.pengumpulan.unduh', $pengumpulan) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                                                Unduh jawaban
                                            </a>
                                        @endif
                                        @if ($pengumpulan->sudahDinilai())
                                            <p class="mt-2 text-sm text-emerald-700">
                                                Nilai: {{ $pengumpulan->nilai }} / {{ $tugas->nilai_maksimal }}
                                            </p>
                                            @if ($pengumpulan->umpan_balik)
                                                <p class="mt-1 text-sm text-slate-600 whitespace-pre-line">{{ $pengumpulan->umpan_balik }}</p>
                                            @endif
                                        @endif

                                        @php
                                            $cek = $cekMap[$pengumpulan->id] ?? null;
                                            $ambang = \App\Models\PengaturanSistem::ambangKemiripanTugas();
                                            $persen = $cek?->persentase;
                                            $warna = 'text-emerald-700';
                                            if ($cek && $cek->status_ekstraksi === 'berhasil' && $persen !== null) {
                                                if ($persen >= $ambang) {
                                                    $warna = 'text-rose-700';
                                                } elseif ($persen >= $ambang * 0.8) {
                                                    $warna = 'text-amber-700';
                                                }
                                            } elseif ($cek && $cek->status_ekstraksi !== 'berhasil') {
                                                $warna = 'text-rose-700';
                                            }
                                        @endphp
                                        <div class="mt-3 rounded-xl border border-slate-200 bg-white p-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2">
                                                <p class="text-sm font-semibold text-slate-900">Kemiripan</p>
                                                <form method="POST" action="{{ route('lms.tugas.cek-kemiripan', [$kelas, $tugas, $pengumpulan]) }}">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                                        {{ $cek ? 'Cek Ulang' : 'Cek Kemiripan' }}
                                                    </button>
                                                </form>
                                            </div>
                                            @if ($cek === null)
                                                <p class="mt-2 text-sm text-slate-500">Belum dicek.</p>
                                            @elseif ($cek->status_ekstraksi !== 'berhasil')
                                                <p class="mt-2 text-sm text-rose-700">{{ $cek->pesan_galat }}</p>
                                            @else
                                                <p class="mt-2 text-2xl font-bold {{ $warna }}">{{ number_format((float) $persen, 0) }}%</p>
                                                @if (! empty($cek->sumber))
                                                    <ul class="mt-3 space-y-2 text-sm">
                                                        @foreach ($cek->sumber as $sumber)
                                                            <li class="rounded-lg border border-slate-100 bg-slate-50 p-2">
                                                                <p class="font-medium text-slate-800">{{ $sumber['label'] }} ({{ number_format((float) $sumber['persentase'], 0) }}%)</p>
                                                                @foreach ($sumber['kutipan'] ?? [] as $kutipan)
                                                                    <p class="mt-1 text-xs text-slate-600">&ldquo;{{ $kutipan }}&rdquo;</p>
                                                                @endforeach
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            @endif
                                        </div>
                                    </div>
                                    <form method="POST" action="{{ route('lms.tugas.nilai', [$kelas, $tugas, $pengumpulan]) }}" class="w-full max-w-xs space-y-2">
                                        @csrf
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-slate-700">Nilai (0..{{ $tugas->nilai_maksimal }})</label>
                                            <input type="number" name="nilai" min="0" max="{{ $tugas->nilai_maksimal }}"
                                                   value="{{ old('nilai', $pengumpulan->nilai) }}"
                                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                                        </div>
                                        <div>
                                            <label class="mb-1 block text-xs font-medium text-slate-700">Umpan Balik</label>
                                            <textarea name="umpan_balik" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('umpan_balik', $pengumpulan->umpan_balik) }}</textarea>
                                        </div>
                                        <div class="flex justify-end">
                                            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                                Simpan Nilai
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif
    </div>
@endsection
