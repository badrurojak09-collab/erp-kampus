@extends('layouts.app')

@section('judul', 'Impor Data')

@section('konten')
    <div class="space-y-4">
        @if (session('galat'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('galat') }}</div>
        @endif

        @if ($hasil)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900">
                    Hasil Impor {{ $jenis[$hasil['jenis']] ?? $hasil['jenis'] }}
                </h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $hasil['total'] }} baris diproses:
                    <span class="font-semibold text-emerald-700">{{ $hasil['berhasil'] }} berhasil</span>,
                    <span class="font-semibold text-rose-700">{{ count($hasil['gagal']) }} gagal</span>.
                </p>

                @if ($hasil['gagal'] !== [])
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-3 py-2">Baris</th>
                                    <th class="px-3 py-2">Alasan Gagal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($hasil['gagal'] as $baris)
                                    <tr>
                                        <td class="px-3 py-2 text-slate-600">Baris {{ $baris['baris'] }}</td>
                                        <td class="px-3 py-2 text-rose-700">{{ $baris['alasan'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        @endif

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Impor Data dari CSV</h2>
            <p class="mt-1 text-sm text-slate-500">
                Unduh templat, isi sesuai kolom, lalu unggah kembali. Pemisah kolom koma atau titik koma, maksimal 2 MB.
                Setiap baris divalidasi; baris yang gagal dilaporkan tanpa membatalkan baris lain.
                Kode prodi mengikuti kolom <code class="rounded bg-slate-100 px-1">kode_prodi</code> (mis. TI, SI).
            </p>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            @foreach ($jenis as $kode => $label)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-slate-900">{{ $label }}</h3>
                        <a href="{{ route('master.impor.template', $kode) }}"
                           class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Unduh Templat</a>
                    </div>
                    <form method="POST" action="{{ route('master.impor.proses', $kode) }}" enctype="multipart/form-data" class="mt-4 space-y-3">
                        @csrf
                        <input type="file" name="berkas" accept=".csv,.txt,text/csv" required
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        @error('berkas') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Impor {{ $label }}</button>
                    </form>
                </div>
            @endforeach
        </div>
    </div>
@endsection
