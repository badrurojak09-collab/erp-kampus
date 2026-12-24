@extends('layouts.app')

@section('judul', 'Laporan Mutu')

@section('konten')
    <form method="GET" action="{{ route('spmi.laporan.index') }}" class="poles-card mb-6 flex flex-wrap items-end gap-3 p-4 sm:p-5">
        <div>
            <label for="tahun_akademik_id" class="mb-1 block text-xs font-medium text-slate-500">Tahun Akademik</label>
            <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($tahunAkademik as $tahun)
                    <option value="{{ $tahun->id }}" @selected((string) $filter['tahun_akademik_id'] === (string) $tahun->id)>{{ $tahun->label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="siklus_id" class="mb-1 block text-xs font-medium text-slate-500">Siklus PPEPP</label>
            <select id="siklus_id" name="siklus_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($siklus as $item)
                    <option value="{{ $item->id }}" @selected((string) $filter['siklus_id'] === (string) $item->id)>{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="periode_id" class="mb-1 block text-xs font-medium text-slate-500">Periode AMI</label>
            <select id="periode_id" name="periode_id" class="w-56 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua</option>
                @foreach ($periode as $item)
                    <option value="{{ $item->id }}" @selected((string) $filter['periode_id'] === (string) $item->id)>{{ $item->nama }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="poles-btn poles-btn-primary">Tampilkan</button>
    </form>

    <div class="space-y-6">
        <div class="poles-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <h2 class="poles-heading-md">Laporan Capaian Mutu per Standar</h2>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('spmi.laporan.capaian.pdf', request()->query()) }}" target="_blank" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                    <a href="{{ route('spmi.laporan.capaian.csv', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">CSV</a>
                    <a href="{{ route('spmi.laporan.capaian.xlsx', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">XLSX</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Standar</th>
                            <th class="px-5 py-3 text-right">Sasaran</th>
                            <th class="px-5 py-3 text-right">Target</th>
                            <th class="px-5 py-3 text-right">Realisasi</th>
                            <th class="px-5 py-3 text-right">Capaian</th>
                            <th class="px-5 py-3 text-right">Tercapai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($capaian as $item)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600" data-label="Kode">{{ $item['kode'] }}</td>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">{{ $item['nama'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Sasaran">{{ $item['jumlah'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Target">{{ number_format($item['total_target'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Realisasi">{{ number_format($item['total_realisasi'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-semibold text-slate-800" data-label="Capaian">{{ $item['persentase'] !== null ? number_format($item['persentase'], 1, ',', '.').'%' : '-' }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Tercapai">{{ $item['tercapai'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada data capaian.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="poles-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <h2 class="poles-heading-md">Laporan Temuan AMI per Periode</h2>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('spmi.laporan.temuan.pdf', request()->query()) }}" target="_blank" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                    <a href="{{ route('spmi.laporan.temuan.csv', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">CSV</a>
                    <a href="{{ route('spmi.laporan.temuan.xlsx', request()->query()) }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">XLSX</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Periode</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Skor</th>
                            <th class="px-5 py-3 text-right">Temuan</th>
                            <th class="px-5 py-3 text-right">Mayor</th>
                            <th class="px-5 py-3 text-right">Minor</th>
                            <th class="px-5 py-3 text-right">Observasi</th>
                            <th class="px-5 py-3 text-right">Terbuka</th>
                            <th class="px-5 py-3 text-right">Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($temuan as $item)
                            <tr>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">{{ $item['nama'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $item['status'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Skor">{{ number_format($item['skor'], 1, ',', '.') }}%</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Temuan">{{ $item['total_temuan'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Mayor">{{ $item['mayor'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Minor">{{ $item['minor'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Observasi">{{ $item['observasi'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Terbuka">{{ $item['terbuka'] + $item['dalam_perbaikan'] }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Selesai">{{ $item['selesai'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="9" class="px-5 py-6 text-center text-slate-500">Belum ada periode AMI.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="poles-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-4">
                <h2 class="poles-heading-md">Rekap Akreditasi</h2>
                <div class="flex flex-wrap gap-2 text-xs">
                    <a href="{{ route('spmi.laporan.akreditasi.pdf') }}" target="_blank" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">PDF</a>
                    <a href="{{ route('spmi.laporan.akreditasi.csv') }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">CSV</a>
                    <a href="{{ route('spmi.laporan.akreditasi.xlsx') }}" class="rounded-full border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">XLSX</a>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Unit</th>
                            <th class="px-5 py-3">Peringkat</th>
                            <th class="px-5 py-3">Lembaga</th>
                            <th class="px-5 py-3">Nomor SK</th>
                            <th class="px-5 py-3">Masa Berlaku</th>
                            <th class="px-5 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($akreditasi['baris'] as $item)
                            <tr>
                                <td class="tabel-kartu-judul px-5 py-3 text-slate-700">{{ $item['unit'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Peringkat">{{ $item['peringkat'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Lembaga">{{ $item['lembaga'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Nomor SK">{{ $item['nomor_sk'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Masa Berlaku">{{ $item['masa_berlaku_akhir'] }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Status">{{ $item['label'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
