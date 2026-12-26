@extends('layouts.app')

@section('judul', 'Detail Kuis')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kuis->judul }}</h2>
                    @if ($kuis->petunjuk)
                        <p class="mt-2 text-sm text-slate-600 whitespace-pre-line">{{ $kuis->petunjuk }}</p>
                    @endif
                    <p class="mt-2 text-sm text-slate-500">
                        Mulai: {{ $kuis->mulai_at?->format('d/m/Y H:i') ?? 'langsung' }} &middot;
                        Selesai: {{ $kuis->selesai_at?->format('d/m/Y H:i') ?? '-' }} &middot;
                        Durasi: {{ $kuis->durasi_menit ? $kuis->durasi_menit.' menit' : '-' }} &middot;
                        Percobaan maks: {{ $kuis->max_percobaan }}
                    </p>
                </div>
                <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>
        </div>

        @if ($bolehUbah)
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="text-sm font-semibold text-slate-900">Bank Soal</h3>
                    <a href="{{ route('lms.kuis.rekap', [$kelas, $kuis]) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                        Rekap &amp; Ekspor
                    </a>
                </div>

                <form method="POST" action="{{ route('lms.kuis.soal.store', [$kelas, $kuis]) }}" class="mt-4 space-y-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Jenis</label>
                            <select name="jenis" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                <option value="pg">Pilihan Ganda</option>
                                <option value="isian">Isian Singkat</option>
                            </select>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Bobot</label>
                            <input type="number" name="bobot" min="1" max="100" value="1"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700">Urutan</label>
                            <input type="number" name="urutan" min="0" value="{{ $kuis->soal()->count() + 1 }}"
                                   class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Pertanyaan</label>
                        <textarea name="pertanyaan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required></textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Pilihan (PG, satu per baris, tandai jawaban benar)</label>
                        <textarea name="pilihan_teks" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Pilihan A&#10;Pilihan B"></textarea>
                        <p class="mt-1 text-xs text-slate-500">Untuk PG, isi pilihan di atas (satu per baris) dan nomor indeks (mulai 0) pada kolom jawaban benar.</p>
                        <input type="number" name="benar" min="0" value="0"
                               class="mt-2 w-40 rounded-lg border border-slate-300 px-3 py-2 text-sm" placeholder="Indeks benar">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Jawaban Benar (Isian, satu per baris)</label>
                        <textarea name="jawaban_isian" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Tambah Soal
                        </button>
                    </div>
                </form>

                <p class="mt-2 text-xs text-slate-500">Catatan: pilihan PG dikirim sebagai satu textarea; sistem memecah per baris. Pastikan minimal 2 pilihan.</p>

                @if ($kuis->soal->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada soal.</p>
                @else
                    <ul class="mt-3 space-y-3">
                        @foreach ($kuis->soal as $soal)
                            <li class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <p class="font-medium text-slate-900">{{ $soal->urutan }}. {{ $soal->pertanyaan }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $soal->jenis === 'pg' ? 'Pilihan Ganda' : 'Isian Singkat' }} &middot; Bobot {{ $soal->bobot }}
                                </p>
                                @if ($soal->jenis === 'pg')
                                    <ul class="mt-2 list-disc pl-5 text-sm text-slate-600">
                                        @foreach ($soal->pilihan as $p)
                                            <li>
                                                {{ $p->teks }}
                                                @if ($p->benar)
                                                    <span class="text-emerald-700 font-semibold">(benar)</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <p class="mt-2 text-sm text-slate-600">
                                        Jawaban: {{ $soal->jawabanIsianBenar() ? implode(', ', $soal->jawabanIsianBenar()) : '-' }}
                                    </p>
                                @endif
                                <form method="POST" action="{{ route('lms.kuis.soal.destroy', [$kelas, $kuis, $soal]) }}"
                                      class="mt-2" onsubmit="return confirm('Hapus soal ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-rose-700 hover:text-rose-900">Hapus</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if (auth()->user()->isMahasiswa())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Percobaan Saya</h3>
                @if ($kuis->sedangDibuka())
                    <form method="POST" action="{{ route('lms.kuis.mulai', $kuis) }}" class="mt-3">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Mulai Kuis
                        </button>
                    </form>
                @else
                    <p class="mt-2 text-sm text-slate-500">Kuis tidak sedang dibuka.</p>
                @endif

                @if ($percobaanSaya->isEmpty())
                    <p class="mt-3 text-sm text-slate-500">Belum ada percobaan.</p>
                @else
                    <ul class="mt-3 space-y-2">
                        @foreach ($percobaanSaya as $p)
                            <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                                <span>
                                    Percobaan #{{ $loop->iteration }} &middot;
                                    {{ $p->selesai_at ? 'Selesai' : 'Sedang' }} &middot;
                                    @if ($p->selesai_at && $kuis->tampilkan_nilai)
                                        Nilai: {{ $p->nilai }}
                                    @endif
                                </span>
                                @if ($p->selesai_at)
                                    <a href="{{ route('lms.kuis.hasil', [$kuis, $p]) }}" class="text-indigo-600 hover:text-indigo-800">
                                        Lihat hasil
                                    </a>
                                @else
                                    <a href="{{ route('lms.kuis.kerjakan', [$kuis, $p]) }}" class="text-indigo-600 hover:text-indigo-800">
                                        Lanjutkan
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if ($bolehUbah && $daftarPercobaan->isNotEmpty())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Percobaan Mahasiswa</h3>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($daftarPercobaan as $p)
                        <li class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-100 bg-slate-50 p-3">
                            <span>
                                {{ $p->mahasiswa?->nama }} ({{ $p->mahasiswa?->nim }}) &middot;
                                {{ $p->selesai_at ? 'Selesai' : 'Sedang' }} &middot;
                                @if ($p->selesai_at)
                                    Nilai: {{ $p->nilai }}
                                @endif
                            </span>
                            <a href="{{ route('lms.kuis.hasil', [$kuis, $p]) }}" class="text-indigo-600 hover:text-indigo-800">
                                Rincian
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection
