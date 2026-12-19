@extends('layouts.app')

@section('judul', 'Impor & Ekspor Mutu')

@section('konten')
    <div class="space-y-5">
        @if (session('sukses'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('gagal') && ! $hasil)
            <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('gagal') }}</div>
        @endif

        @if ($hasil)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-900">Hasil Impor {{ $jenis[$hasil['jenis']] ?? $hasil['jenis'] }}</h2>
                    <div class="flex gap-2 text-xs font-semibold">
                        <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-emerald-800">{{ $hasil['berhasil'] }} berhasil</span>
                        <span class="rounded-full bg-rose-100 px-2 py-0.5 text-rose-800">{{ $hasil['gagal'] }} gagal</span>
                    </div>
                </div>
                <div class="mt-3 max-h-72 overflow-auto overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Baris</th>
                                <th class="px-3 py-2">Status</th>
                                <th class="px-3 py-2">Pesan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($hasil['rincian'] as $baris)
                                <tr>
                                    <td class="px-3 py-1.5">{{ $baris['baris'] }}</td>
                                    <td class="px-3 py-1.5 font-medium {{ $baris['status'] === 'berhasil' ? 'text-emerald-700' : 'text-rose-700' }}">{{ ucfirst($baris['status']) }}</td>
                                    <td class="px-3 py-1.5 text-slate-600">{{ $baris['pesan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Ekspor & Unduh Templat</h2>
            <p class="mt-1 text-xs text-slate-500">Unduh templat kosong untuk diisi, atau ekspor data yang ada ke XLSX, CSV, atau JSON.</p>
            <div class="mt-4 space-y-3">
                @foreach ($jenis as $kode => $label)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-sm font-semibold text-slate-800">{{ $label }}</p>
                                <p class="text-xs text-slate-500">Kolom: {{ implode(', ', $kolom[$kode]) }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2 text-xs">
                                <a href="{{ route('spmi.impor.templat', [$kode, 'xlsx']) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">Templat XLSX</a>
                                <a href="{{ route('spmi.impor.templat', [$kode, 'csv']) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">Templat CSV</a>
                                <a href="{{ route('spmi.impor.templat', [$kode, 'json']) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-100">Templat JSON</a>
                                <a href="{{ route('spmi.ekspor', [$kode, 'xlsx']) }}" class="rounded-lg border border-indigo-300 px-3 py-1.5 font-medium text-indigo-700 hover:bg-indigo-50">Ekspor XLSX</a>
                                <a href="{{ route('spmi.ekspor', [$kode, 'csv']) }}" class="rounded-lg border border-indigo-300 px-3 py-1.5 font-medium text-indigo-700 hover:bg-indigo-50">Ekspor CSV</a>
                                <a href="{{ route('spmi.ekspor', [$kode, 'json']) }}" class="rounded-lg border border-indigo-300 px-3 py-1.5 font-medium text-indigo-700 hover:bg-indigo-50">Ekspor JSON</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @if ($bisaKelola)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">Impor Data</h2>
                <p class="mt-1 text-xs text-slate-500">Unggah XLSX/CSV/JSON dengan kolom yang sama seperti templat. Validasi dilakukan per baris; baris yang gagal tidak membatalkan baris lain.</p>
                <form method="POST" action="{{ route('spmi.impor.proses', 'standar') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-4">
                    @csrf
                    <div>
                        <label for="jenis_impor" class="mb-1 block text-xs font-medium text-slate-500">Jenis data</label>
                        <select id="jenis_impor" name="jenis" onchange="this.form.action='{{ url('spmi/impor') }}/'+this.value" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($jenis as $kode => $label)
                                <option value="{{ $kode }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="file_impor" class="mb-1 block text-xs font-medium text-slate-500">Berkas (XLSX/CSV/JSON, maks. 8 MB)</label>
                        <input id="file_impor" name="file" type="file" accept=".xlsx,.xls,.csv,.json" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="periode_impor" class="mb-1 block text-xs font-medium text-slate-500">Periode untuk checklist (opsional)</label>
                        <select id="periode_impor" name="periode_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Bank checklist</option>
                            @foreach ($periode as $p)
                                <option value="{{ $p->id }}">{{ $p->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-1">
                        <label for="prodi_impor" class="mb-1 block text-xs font-medium text-slate-500">Prodi untuk borang (opsional)</label>
                        <select id="prodi_impor" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Institusi</option>
                            @foreach ($prodi as $p)
                                <option value="{{ $p->id }}">{{ $p->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-3 sm:self-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Impor Sekarang</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Ekspor Ringkas Data SPMI</h2>
            <p class="mt-1 text-xs text-slate-500">Ringkasan standar, dokumen, siklus PPEPP, AMI, akreditasi, checklist, dan master acuan untuk pelaporan internal dan persiapan sinkronisasi. Ini belum merupakan API resmi PDDikti.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('spmi.ekspor-ringkas.csv') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor Ringkas CSV</a>
                <a href="{{ route('spmi.ekspor-ringkas.json') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Ekspor Ringkas JSON</a>
            </div>
        </div>
    </div>
@endsection
