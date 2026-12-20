@extends('layouts.app')

@section('judul', 'Detail Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $kelas->mataKuliah?->nama }}</h2>
                    <p class="mt-1">
                        <span @class([
                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                            'bg-slate-100 text-slate-700' => $kelas->status_nilai === 'draft',
                            'bg-amber-100 text-amber-800' => $kelas->status_nilai === 'diajukan',
                            'bg-emerald-100 text-emerald-800' => $kelas->status_nilai === 'disahkan',
                        ])>{{ $kelas->label_status_nilai }}</span>
                    </p>
                    <p class="text-sm text-slate-500">
                        {{ $kelas->mataKuliah?->sks }} SKS &middot; Semester {{ $kelas->mataKuliah?->semester }} &middot;
                        {{ $kelas->mataKuliah?->prodi?->nama }} &middot; {{ $kelas->tahunAkademik?->label }}
                    </p>
                </div>
                <a href="{{ route('kelas.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>

            <dl class="mt-5 grid gap-4 text-sm sm:grid-cols-4">
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Dosen Pengampu</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $kelas->dosen?->nama ?? '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Jadwal</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $kelas->jadwal }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Ruang</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $kelas->ruang }}</dd>
                </div>
                <div>
                    <dt class="text-xs uppercase tracking-wide text-slate-500">Peserta</dt>
                    <dd class="mt-1 font-medium text-slate-800">{{ $mahasiswa->count() }} / {{ $kelas->kapasitas }}</dd>
                </div>
            </dl>

            <div class="mt-5 flex flex-wrap gap-2">
                @can('kelolaAbsensi', $kelas)
                    <a href="{{ route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => 1]) }}"
                       class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Isi Absensi</a>
                @endcan
                @can('kelolaNilai', $kelas)
                    <a href="{{ route('nilai.edit', $kelas) }}"
                       class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700">Isi Nilai</a>
                @endcan
                <a href="{{ route('rekap-presensi.kelas', $kelas) }}"
                   class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Rekap Presensi</a>
                @can('update', $kelas)
                    <a href="{{ route('kelas.edit', $kelas) }}"
                       class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ubah Kelas</a>
                @endcan
            </div>
        </div>

        @if (! empty($prosesAkademik))
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Kalender Proses Akademik</h3>
                <p class="text-xs text-slate-500">Tanggal proses dari kalender akademik tahun ini.</p>
                <ul class="mt-3 space-y-1 text-sm text-slate-700">
                    @foreach ($prosesAkademik as $proses)
                        <li>
                            <span class="font-medium">{{ $proses['nama'] }}:</span>
                            {{ $proses['mulai']?->locale('id')->translatedFormat('d F Y H:i') ?? 'awal' }}
                            @if ($proses['selesai'])
                                s.d. {{ $proses['selesai']->locale('id')->translatedFormat('d F Y H:i') }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (! empty($jadwalPertemuan))
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Jadwal Pertemuan Mingguan</h3>
                <p class="text-xs text-slate-500">Dihitung dari rentang kalender akademik dan hari kelas, termasuk kelas malam atau akhir pekan.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    @foreach ($jadwalPertemuan as $index => $tanggal)
                        @can('kelolaAbsensi', $kelas)
                            <a href="{{ route('absensi.edit', ['kelas' => $kelas, 'pertemuan' => $index + 1]) }}"
                               class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-50">
                                <span class="font-semibold">P{{ $index + 1 }}</span> &middot; {{ $tanggal->locale('id')->translatedFormat('D, d M Y') }}
                            </a>
                        @else
                            <span class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs text-slate-600">
                                <span class="font-semibold">P{{ $index + 1 }}</span> &middot; {{ $tanggal->locale('id')->translatedFormat('D, d M Y') }}
                            </span>
                        @endcan
                    @endforeach
                </div>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Mahasiswa Terdaftar &amp; Rekap</h3>
                <p class="text-xs text-slate-500">Hanya mahasiswa dengan KRS disetujui yang masuk daftar. Ambang kehadiran minimal {{ rtrim(rtrim(number_format($rekapPresensi['ambang'], 2, ',', '.'), '0'), ',') }}%.</p>
                @php
                    $peringatanKehadiran = collect($rekapPresensi['baris'])->filter(fn ($item) => in_array($item['status'], ['peringatan', 'tidak_memenuhi'], true));
                @endphp
                @if ($peringatanKehadiran->isNotEmpty())
                    <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <strong>Peringatan:</strong> {{ $peringatanKehadiran->count() }} mahasiswa kehadirannya di bawah ambang. Lihat <a href="{{ route('rekap-presensi.kelas', $kelas) }}" class="font-semibold underline">rekap presensi</a>.
                    </div>
                @endif
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">NIM</th>
                            <th class="px-5 py-3">Nama</th>
                            <th class="px-5 py-3">Kehadiran</th>
                            <th class="px-5 py-3">Nilai Akhir</th>
                            <th class="px-5 py-3">Huruf</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($mahasiswa as $mhs)
                            @php
                                $rekap = $rekapAbsensi->get($mhs->id, collect());
                                $hadir = (int) $rekap->where('status', 'hadir')->sum('jumlah');
                                $total = (int) $rekap->sum('jumlah');
                                $persen = $total > 0 ? round($hadir / $total * 100) : null;
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $mhs->nim }}</td>
                                <td class="px-5 py-3">{{ $mhs->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">
                                    {{ $persen === null ? '-' : $persen.'%' }}
                                    <span class="text-xs text-slate-400">({{ $hadir }}/{{ $total }} pertemuan tercatat)</span>
                                </td>
                                <td class="px-5 py-3 text-slate-600">{{ $hasilNilai[$mhs->id]['nilai_akhir'] ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                        {{ $hasilNilai[$mhs->id]['huruf'] ?? '-' }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada mahasiswa dengan KRS disetujui.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
