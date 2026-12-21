@extends('layouts.app')

@section('judul', 'Neraca Saldo')

@section('konten')
    <div class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('keuangan.neraca.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tanggal" class="mb-1 block text-xs font-medium text-slate-500">Per Tanggal</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ $tanggal }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-800">Tampilkan</button>
                <a href="{{ route('keuangan.neraca.cetak', ['tanggal' => $tanggal]) }}" target="_blank" rel="noopener" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cetak / PDF</a>
                <a href="{{ route('keuangan.neraca.pdf', ['tanggal' => $tanggal]) }}" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Unduh PDF</a>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="text-sm font-semibold text-slate-900">Neraca Saldo per {{ \Illuminate\Support\Carbon::parse($tanggal)->format('d/m/Y') }}</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Akun</th>
                            <th class="px-5 py-3">Tipe</th>
                            <th class="px-5 py-3 text-right">Debit</th>
                            <th class="px-5 py-3 text-right">Kredit</th>
                            <th class="px-5 py-3 text-right">Saldo Debit</th>
                            <th class="px-5 py-3 text-right">Saldo Kredit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($neraca['baris'] as $baris)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs">{{ $baris['akun']->kode }}</td>
                                <td class="px-5 py-3 text-slate-800">{{ $baris['akun']->nama }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">{{ $baris['akun']->label_tipe }}</td>
                                <td class="px-5 py-3 text-right">Rp {{ number_format($baris['debit'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right">Rp {{ number_format($baris['kredit'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-medium">Rp {{ number_format($baris['saldo_debit'], 0, ',', '.') }}</td>
                                <td class="px-5 py-3 text-right font-medium">Rp {{ number_format($baris['saldo_kredit'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr>
                            <td colspan="5" class="px-5 py-3 text-right">Total Saldo</td>
                            <td class="px-5 py-3 text-right">Rp {{ number_format($neraca['total_debit'], 0, ',', '.') }}</td>
                            <td class="px-5 py-3 text-right">Rp {{ number_format($neraca['total_kredit'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
@endsection
