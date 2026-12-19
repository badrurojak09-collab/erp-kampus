@extends('layouts.app')

@section('judul', 'Backup Database')

@section('konten')
    <div class="space-y-4">
        @if (session('sukses'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('sukses') }}</div>
        @endif
        @if (session('galat'))
            <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ session('galat') }}</div>
        @endif

        <div class="flex flex-wrap items-start justify-between gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="min-w-0 max-w-2xl">
                <h2 class="text-base font-semibold text-slate-900">Arsip Backup Database</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Backup berisi dump SQL terkompresi (.sql.gz). Folder penyimpanan: <code class="break-all rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $direktori }}</code>
                </p>
                <p class="mt-1 text-xs text-slate-500">
                    Untuk backup otomatis harian lewat cron cPanel, jalankan <code class="break-all rounded bg-slate-100 px-1.5 py-0.5">php artisan backup:database</code>.
                </p>
            </div>
            <form method="POST" action="{{ route('backup.store') }}">
                @csrf
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Backup Sekarang</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Berkas</th>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Ukuran</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">{{ $item['nama'] }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ \Illuminate\Support\Carbon::createFromTimestamp($item['waktu'])->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</td>
                                <td class="px-5 py-3 text-slate-600">{{ number_format($item['ukuran'] / 1024, 1, ',', '.') }} KB</td>
                                <td class="px-5 py-3 text-right">
                                    <a href="{{ route('backup.download', $item['nama']) }}"
                                       class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Unduh</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-slate-500">Belum ada berkas backup.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 text-sm text-slate-600 shadow-sm">
            <h3 class="font-semibold text-slate-900">Cron cPanel (sekali sehari)</h3>
            <p class="mt-1">Tambahkan lewat menu Cron Jobs di cPanel, jalankan pukul 02.00:</p>
            <pre class="mt-2 overflow-x-auto rounded-lg bg-slate-900 p-3 text-xs text-slate-100">0 2 * * * cd /home/USER/erp-kampus && /usr/local/bin/php artisan backup:database >> storage/logs/backup.log 2>&1</pre>
        </div>
    </div>
@endsection
