@extends('layouts.app')

@section('judul', 'Hasil Kuis')

@section('konten')
    @php
        $tampilkan = $bolehUbah || $kuis->tampilkan_nilai;
    @endphp
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kuis->judul }}</h2>
                    <p class="mt-2 text-sm text-slate-500">
                        Status: {{ $percobaan->status }} &middot;
                        @if ($tampilkan)
                            Nilai: {{ $percobaan->nilai }} &middot;
                            @if ($percobaan->lulus !== null)
                                {{ $percobaan->lulus ? 'Lulus' : 'Tidak lulus' }}
                            @endif
                        @else
                            Nilai disembunyikan
                        @endif
                    </p>
                </div>
                <a href="{{ route('lms.kuis.show', [$kelas, $kuis]) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        @if ($tampilkan)
            <div class="space-y-4">
                @foreach ($soalList as $soal)
                    @php
                        $jawaban = $jawabanMap->get($soal->id);
                        $jawabanBenar = false;
                        if ($soal->jenis === 'pg') {
                            $pilihan = $soal->pilihan->firstWhere('id', $jawaban?->pilihan_id);
                            $jawabanBenar = (bool) ($pilihan?->benar);
                        } else {
                            $normal = trim(mb_strtolower((string) $jawaban?->jawaban));
                            $normal = preg_replace('/\s+/u', ' ', $normal);
                            foreach ($soal->pilihan as $p) {
                                if (trim(mb_strtolower($p->teks)) === $normal) {
                                    $jawabanBenar = true;
                                    break;
                                }
                            }
                        }
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                        <p class="font-medium text-slate-900">{{ $loop->iteration }}. {{ $soal->pertanyaan }}</p>
                        <p class="mt-1 text-xs text-slate-500">Bobot {{ $soal->bobot }} &middot; {{ $jawabanBenar ? 'Benar' : 'Salah' }}</p>
                        @if ($soal->jenis === 'pg')
                            <ul class="mt-2 list-disc pl-5 text-sm text-slate-600">
                                @foreach ($soal->pilihan as $p)
                                    <li>
                                        {{ $p->teks }}
                                        @if ($p->benar)
                                            <span class="text-emerald-700 font-semibold">(kunci)</span>
                                        @endif
                                        @if ($jawaban?->pilihan_id === $p->id)
                                            <span class="text-indigo-700">(jawaban Anda)</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="mt-2 text-sm text-slate-600">Jawaban Anda: {{ $jawaban?->jawaban ?? '-' }}</p>
                            <p class="mt-1 text-sm text-slate-600">Kunci: {{ implode(', ', $soal->jawabanIsianBenar()) }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <p class="text-sm text-slate-600">Pembahasan dan kunci jawaban disembunyikan oleh dosen.</p>
            </div>
        @endif
    </div>
@endsection
