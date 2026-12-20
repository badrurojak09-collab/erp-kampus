@extends('layouts.app')

@section('judul', 'Audit Log Data Penting')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Audit Log</h2>
                    <p class="text-sm text-slate-500">
                        Catatan otomatis perubahan nilai, pembayaran, tagihan, dan peran/hak akses pengguna.
                    </p>
                </div>
                <a href="{{ route('audit-log.xlsx', array_filter($filter, fn ($nilai) => $nilai !== null)) }}"
                   class="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
                    Ekspor XLSX
                </a>
            </div>

            <form method="GET" action="{{ route('audit-log.index') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
                <div>
                    <label for="tanggal_dari" class="mb-1 block text-xs font-medium text-slate-500">Dari Tanggal</label>
                    <input id="tanggal_dari" name="tanggal_dari" type="date" value="{{ $filter['tanggal_dari'] }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tanggal_sampai" class="mb-1 block text-xs font-medium text-slate-500">Sampai Tanggal</label>
                    <input id="tanggal_sampai" name="tanggal_sampai" type="date" value="{{ $filter['tanggal_sampai'] }}"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="model" class="mb-1 block text-xs font-medium text-slate-500">Jenis Data</label>
                    <select id="model" name="model" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($daftarModel as $kunci => $label)
                            <option value="{{ $kunci }}" @selected($filter['model'] === $kunci)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="user_id" class="mb-1 block text-xs font-medium text-slate-500">Pengguna</label>
                    <select id="user_id" name="user_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach ($daftarPengguna as $pengguna)
                            <option value="{{ $pengguna->id }}" @selected((int) $filter['user_id'] === $pengguna->id)>{{ $pengguna->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
                    <a href="{{ route('audit-log.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Reset</a>
                </div>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[64rem] text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Waktu</th>
                            <th class="px-5 py-3">Pengguna</th>
                            <th class="px-5 py-3">Aksi</th>
                            <th class="px-5 py-3">Data</th>
                            <th class="px-5 py-3">Data Lama</th>
                            <th class="px-5 py-3">Data Baru</th>
                            <th class="px-5 py-3">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftar as $log)
                            <tr class="align-top hover:bg-slate-50">
                                <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}</td>
                                <td class="px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $log->user?->name ?? 'Sistem' }}</p>
                                    <p class="text-xs text-slate-500">{{ $log->user?->email }}</p>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $log->aksi }}</span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $log->labelModel() }} #{{ $log->model_id ?? '-' }}</td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    @if ($log->data_lama)
                                        <ul class="space-y-0.5">
                                            @foreach ($log->data_lama as $kunci => $nilai)
                                                <li><span class="font-medium text-slate-700">{{ $kunci }}:</span> {{ is_array($nilai) ? implode(', ', $nilai) : (is_bool($nilai) ? ($nilai ? 'ya' : 'tidak') : $nilai) }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-600">
                                    @if ($log->data_baru)
                                        <ul class="space-y-0.5">
                                            @foreach ($log->data_baru as $kunci => $nilai)
                                                <li><span class="font-medium text-slate-700">{{ $kunci }}:</span> {{ is_array($nilai) ? implode(', ', $nilai) : (is_bool($nilai) ? ($nilai ? 'ya' : 'tidak') : $nilai) }}</li>
                                            @endforeach
                                        </ul>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-3 text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-slate-500">Belum ada catatan audit log.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $daftar->links() }}
        </div>
    </div>
@endsection
