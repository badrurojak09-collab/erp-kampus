@extends('layouts.app')

@section('judul', 'Dasbor SPMI & AMI')

@section('konten')
    <style>
        /* Di HP, baris tabel dasbor jadi kartu bertumpuk supaya semua kolom terbaca tanpa digeser. */
        @media screen and (max-width: 767px) {
            .overflow-x-auto > table.tabel-kartu {
                display: block;
                width: 100%;
                min-width: 0;
            }

            .overflow-x-auto > table.tabel-kartu thead {
                display: none;
            }

            .overflow-x-auto > table.tabel-kartu tbody,
            .overflow-x-auto > table.tabel-kartu tbody tr {
                display: block;
            }

            .overflow-x-auto > table.tabel-kartu tbody tr {
                padding: 0.7rem 1rem;
                border-bottom: 1px solid var(--tema-garis);
            }

            .overflow-x-auto > table.tabel-kartu tbody tr:last-child {
                border-bottom: 0;
            }

            .overflow-x-auto > table.tabel-kartu tbody td {
                display: flex;
                align-items: baseline;
                justify-content: space-between;
                gap: 0.75rem;
                width: auto;
                padding: 0.2rem 0;
                border: 0;
                text-align: right;
            }

            .overflow-x-auto > table.tabel-kartu tbody td::before {
                content: attr(data-label);
                flex: 0 0 auto;
                max-width: 48%;
                text-align: left;
                font-size: 0.68rem;
                font-weight: 700;
                letter-spacing: 0.075em;
                text-transform: uppercase;
                color: var(--tema-teks-lembut);
            }

            .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-judul {
                display: block;
                padding: 0 0 0.3rem;
                text-align: left;
                font-size: 0.9rem;
                font-weight: 600;
                color: var(--tema-teks);
            }

            .overflow-x-auto > table.tabel-kartu tbody td.tabel-kartu-judul::before,
            .overflow-x-auto > table.tabel-kartu tbody td[colspan]::before {
                display: none;
            }

            .overflow-x-auto > table.tabel-kartu tbody td[colspan] {
                display: block;
                padding: 0.6rem 0;
                text-align: center;
            }
        }
    </style>
    <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
        <p class="font-semibold">Sistem Penjaminan Mutu Internal (SPMI) &amp; Audit Mutu Internal (AMI)</p>
        <p class="mt-1 text-xs text-indigo-800">
            Satu tempat untuk standar mutu, dokumen mutu, siklus PPEPP, audit mutu internal, rapat tinjauan manajemen, dan akreditasi.
        </p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['judul' => 'Standar Mutu Aktif', 'nilai' => $ringkasan['standar_aktif'], 'ket' => 'dari '.$ringkasan['standar'].' standar', 'warna' => 'text-indigo-600'],
            ['judul' => 'Dokumen Berlaku', 'nilai' => $ringkasan['berlaku'], 'ket' => 'dari '.$ringkasan['dokumen'].' dokumen', 'warna' => 'text-emerald-600'],
            ['judul' => 'Siklus PPEPP Berjalan', 'nilai' => $ringkasan['siklus_berjalan'], 'ket' => 'dari '.$ringkasan['siklus'].' siklus', 'warna' => 'text-amber-600'],
            ['judul' => 'Temuan AMI Terbuka', 'nilai' => $ringkasan['temuan_terbuka'], 'ket' => $ringkasan['temuan_selesai'].' temuan selesai', 'warna' => 'text-rose-600'],
        ] as $kartu)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm text-slate-500">{{ $kartu['judul'] }}</p>
                <p class="mt-2 text-3xl font-bold {{ $kartu['warna'] }}">{{ number_format($kartu['nilai'], 0, ',', '.') }}</p>
                <p class="text-xs text-slate-500">{{ $kartu['ket'] }}</p>
            </div>
        @endforeach
    </div>

    @if ($hampirHabis->isNotEmpty())
        <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">{{ $hampirHabis->count() }} akreditasi prodi perlu perhatian (segera berakhir, kritis, atau kedaluwarsa).</p>
            <ul class="mt-2 space-y-1 text-xs">
                @foreach ($hampirHabis as $item)
                    <li>
                        {{ $item->prodi?->nama_lengkap ?? 'Prodi' }} &mdash; {{ $item->label_peringatan }} pada {{ $item->masa_berlaku_akhir?->format('d/m/Y') }}
                        ({{ ($item->sisa_hari ?? 0) >= 0 ? 'sisa '.$item->sisa_hari.' hari' : 'lewat '.abs($item->sisa_hari ?? 0).' hari' }}).
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($bisaKelola)
        <div class="mb-6 flex flex-wrap gap-2">
            <a href="{{ route('spmi.standar.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Standar Mutu</a>
            <a href="{{ route('spmi.dokumen.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Unggah Dokumen Mutu</a>
            <a href="{{ route('spmi.siklus.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Buat Siklus PPEPP</a>
            <a href="{{ route('ami.periode.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Buat Periode AMI</a>
            <a href="{{ route('rtm.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Jadwalkan RTM</a>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Capaian Standar Tahun Aktif</h2>
                @if ($siklusAktif)
                    <a href="{{ route('spmi.siklus.show', $siklusAktif) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">{{ $siklusAktif->nama }}</a>
                @endif
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Standar</th>
                            <th class="px-5 py-3 text-right">Target</th>
                            <th class="px-5 py-3 text-right">Realisasi</th>
                            <th class="px-5 py-3 text-right">Capaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($capaianStandar as $baris)
                            <tr>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">{{ $baris['kode'] }} &middot; {{ $baris['standar'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Target">{{ number_format($baris['target'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Realisasi">{{ number_format($baris['realisasi'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-800" data-label="Capaian">{{ $baris['persentase'] !== null ? number_format($baris['persentase'], 1, ',', '.').'%' : '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Belum ada sasaran PPEPP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Progres Siklus PPEPP</h2>
                <a href="{{ route('spmi.siklus.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Semua siklus</a>
            </div>
            <div class="space-y-3 p-5">
                @forelse ($siklusBerjalan as $item)
                    <div class="rounded-xl border border-slate-200 p-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <a href="{{ route('spmi.siklus.show', $item) }}" class="text-sm font-semibold text-slate-800 hover:text-indigo-700">{{ $item->nama }}</a>
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">{{ $item->label_status }}</span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">{{ $item->periode }} &middot; {{ $item->tahunAkademik?->label ?? '-' }} &middot; {{ $item->items->count() }} sasaran</p>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                            <div class="h-2 rounded-full bg-indigo-600" style="width: {{ $item->persentase_progres }}%"></div>
                        </div>
                        <p class="mt-1 text-right text-xs text-slate-500">{{ $item->persentase_progres }}% tahap PPEPP selesai</p>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada siklus PPEPP berjalan.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-2">
        <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Akreditasi Program Studi</h2>
                <a href="{{ route('akreditasi.prodi.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Daftar prodi</a>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Program Studi</th>
                            <th class="px-5 py-3">Peringkat</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($akreditasiProdi as $prodi)
                            <tr>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">{{ $prodi->nama_lengkap }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Peringkat">{{ $prodi->akreditasiTerbaru?->peringkat ?? '-' }}</td>
                                <td class="px-5 py-3" data-label="Status">
                                    @if ($prodi->akreditasiTerbaru)
                                        <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $prodi->akreditasiTerbaru->kelas_peringatan }}">{{ $prodi->akreditasiTerbaru->label_peringatan }}</span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-600">Belum Ada Data</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-5 py-6 text-center text-slate-500">Belum ada data prodi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-6">
            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">Jadwal Audit Mendatang</h2>
                    <a href="{{ route('ami.tugas.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Semua jadwal</a>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($jadwalAudit as $tugas)
                        <li class="px-5 py-3">
                            <p class="font-medium text-slate-800">{{ $tugas->tanggal?->format('d/m/Y') }} &middot; {{ $tugas->auditor?->nama ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $tugas->periode?->nama }} &middot; {{ $tugas->prodi?->nama_lengkap ?? $tugas->unitKerja?->nama ?? 'Institusi' }} &middot; {{ $tugas->ruang ?? '-' }}</p>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-slate-500">Tidak ada jadwal audit mendatang.</li>
                    @endforelse
                </ul>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <h2 class="text-sm font-semibold text-slate-900">Jadwal RTM Mendatang</h2>
                    <a href="{{ route('rtm.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Semua RTM</a>
                </div>
                <ul class="divide-y divide-slate-100 text-sm">
                    @forelse ($jadwalRtm as $item)
                        <li class="px-5 py-3">
                            <a href="{{ route('rtm.show', $item) }}" class="font-medium text-slate-800 hover:text-indigo-700">{{ $item->tanggal?->format('d/m/Y') }}</a>
                            <p class="text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->agenda, 120) }}</p>
                        </li>
                    @empty
                        <li class="px-5 py-6 text-center text-slate-500">Tidak ada jadwal RTM mendatang.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Dokumen Mutu Terbaru</h2>
            <a href="{{ route('spmi.dokumen.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Semua dokumen</a>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dokumen->take(8) as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->judul }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jenis">{{ $item->label_jenis }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Program Studi">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tahun">{{ $item->tahun ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $item->label_status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-6 text-center text-slate-500">Belum ada dokumen SPMI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
