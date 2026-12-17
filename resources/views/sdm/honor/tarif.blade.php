@extends('layouts.app')

@section('judul', 'Tarif Honor')

@section('konten')
    <div class="max-w-2xl space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Tarif Honor Mengajar</h2>
            <p class="mb-4 text-sm text-slate-500">Tarif baru menggantikan tarif aktif. Riwayat tarif tetap disimpan.</p>

            <form method="POST" action="{{ route('sdm.honor.tarif.update') }}" class="space-y-4">
                @csrf
                @method('PUT')
                @include('master.partials.kesalahan-validasi')

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="dasar" class="mb-1 block text-sm font-medium text-slate-700">Dasar Perhitungan</label>
                        <select id="dasar" name="dasar" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\TarifHonor::DASAR as $nilai => $label)
                                <option value="{{ $nilai }}" @selected(old('dasar', $tarif?->dasar) === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="nominal" class="mb-1 block text-sm font-medium text-slate-700">Nominal (Rp)</label>
                        <input id="nominal" name="nominal" type="number" step="1" min="0" required value="{{ old('nominal', (float) ($tarif->nominal ?? 0)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>

                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Tarif</button>
            </form>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Riwayat Tarif</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr><th class="px-5 py-2">Dasar</th><th class="px-5 py-2">Nominal</th><th class="px-5 py-2">Status</th><th class="px-5 py-2">Dibuat</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayat as $item)
                        <tr>
                            <td class="px-5 py-2 text-slate-700">{{ $item->label_dasar }}</td>
                            <td class="px-5 py-2 text-slate-700">Rp {{ number_format((float) $item->nominal, 0, ',', '.') }}</td>
                            <td class="px-5 py-2 text-slate-600">{{ $item->is_aktif ? 'Aktif' : 'Lama' }}</td>
                            <td class="px-5 py-2 text-slate-600">{{ $item->created_at?->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Belum ada tarif.</td></tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
    </div>
@endsection
