@extends('layouts.app')

@section('judul', 'Detail Jurnal')

@section('konten')
    <div class="space-y-4">
        <a href="{{ route('keuangan.jurnal.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke jurnal umum</a>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="font-mono text-xs text-slate-500">{{ $jurnal->nomor }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $jurnal->keterangan }}</h2>
                    <p class="mt-1 text-sm text-slate-600">Tanggal {{ $jurnal->tanggal?->format('d/m/Y') }} &middot; Sumber: {{ $jurnal->label_sumber }}</p>
                </div>
                @if ($dibalikOleh)
                    <span class="rounded-full bg-rose-100 px-3 py-1 text-xs font-semibold text-rose-800">Sudah dibalik oleh {{ $dibalikOleh->nomor }}</span>
                @endif
            </div>

            <div class="mt-4 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2">Kode</th>
                            <th class="px-4 py-2">Akun</th>
                            <th class="px-4 py-2">Keterangan</th>
                            <th class="px-4 py-2 text-right">Debit</th>
                            <th class="px-4 py-2 text-right">Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($jurnal->detail as $baris)
                            <tr>
                                <td class="px-4 py-2 font-mono text-xs">{{ $baris->akun?->kode }}</td>
                                <td class="px-4 py-2">{{ $baris->akun?->nama }}</td>
                                <td class="px-4 py-2 text-slate-600">{{ $baris->keterangan }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format((float) $baris->debit, 0, ',', '.') }}</td>
                                <td class="px-4 py-2 text-right">Rp {{ number_format((float) $baris->kredit, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr>
                            <td colspan="3" class="px-4 py-2 text-right">Total</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($jurnal->total_debit, 0, ',', '.') }}</td>
                            <td class="px-4 py-2 text-right">Rp {{ number_format($jurnal->total_kredit, 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
