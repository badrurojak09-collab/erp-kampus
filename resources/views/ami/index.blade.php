@extends('layouts.app')

@section('judul', 'Audit Mutu Internal (AMI)')

@section('konten')
    <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
        <p class="font-semibold">Audit Mutu Internal (AMI)</p>
        <p class="mt-1 text-xs text-indigo-800">
            Kelola periode dan lingkup audit, auditor, jadwal tugas, instrumen checklist, temuan, tindakan koreksi, dan laporan AMI.
        </p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Periode AMI</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($ringkasan['periode'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Temuan Terbuka / Perbaikan</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">{{ number_format($ringkasan['temuan_terbuka'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Temuan Selesai</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($ringkasan['temuan_selesai'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Kegiatan Audit Lama</p>
            <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($ringkasan['audit'], 0, ',', '.') }}</p>
        </div>
    </div>

    @if ($bisaKelola)
        <div class="mb-5 flex flex-wrap gap-2">
            <a href="{{ route('ami.periode.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Periode AMI</a>
            <a href="{{ route('ami.auditor.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Tambah Auditor</a>
            <a href="{{ route('ami.tugas.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Jadwalkan Tugas</a>
            <a href="{{ route('ami.temuan.create') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Catat Temuan</a>
        </div>
    @endif

    <div class="poles-card mb-6 overflow-hidden">
        <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
            <h2 class="poles-heading-md">Periode Audit</h2>
            <a href="{{ route('ami.periode.index') }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-800">Kelola periode</a>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Periode</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3 text-right">Tugas</th>
                        <th class="px-5 py-3 text-right">Instrumen</th>
                        <th class="px-5 py-3 text-right">Temuan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($periode as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tahun">{{ $item->tahun }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jadwal">{{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3" data-label="Status"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->label_status }}</span></td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Tugas">{{ $item->tugas_count }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Instrumen">{{ $item->instrumen_count }}</td>
                            <td class="px-5 py-3 text-right text-slate-600" data-label="Temuan">{{ $item->temuan_count }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada periode AMI.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="poles-card overflow-hidden">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="poles-heading-md">Kegiatan Audit (Data Lama)</h2>
            <p class="text-xs text-slate-500">Data kegiatan audit yang tercatat sebelum modul AMI lengkap.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Nama Kegiatan</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Akreditasi</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Jadwal</th>
                        <th class="px-5 py-3">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($audit as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="tabel-kartu-judul px-5 py-3 font-medium text-slate-800">{{ $item->nama }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Program Studi">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Akreditasi">{{ $item->akreditasiProdi ? ($item->akreditasiProdi->peringkat.' - '.$item->akreditasiProdi->lembaga) : '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Tahun">{{ $item->tahun }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Jadwal">{{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $item->label_status }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada kegiatan audit lama.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
