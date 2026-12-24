@extends('layouts.app')

@section('judul', 'Periode &amp; Lingkup AMI')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <form method="GET" action="{{ route('ami.periode.index') }}" class="flex flex-wrap items-end gap-2">
                <div>
                    <label for="tahun" class="mb-1 block text-xs font-medium text-slate-500">Tahun</label>
                    <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ $filter['tahun'] }}" class="w-28 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status</label>
                    <select id="status" name="status" class="w-40 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua</option>
                        @foreach (\App\Models\AmiPeriode::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($filter['status'] === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Tampilkan</button>
            </form>
            @if ($bisaKelola)
                <a href="{{ route('ami.periode.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Buat Periode</a>
            @endif
        </div>

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Nama Periode</th>
                            <th class="px-5 py-3">Tahun Akademik</th>
                            <th class="px-5 py-3">Tahun</th>
                            <th class="px-5 py-3">Tanggal</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Tugas</th>
                            <th class="px-5 py-3 text-right">Instrumen</th>
                            <th class="px-5 py-3 text-right">Temuan</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($periode as $item)
                            <tr class="hover:bg-slate-50">
                                <td class="tabel-kartu-judul px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->nama }}</p>
                                    @if ($item->lingkup)<p class="text-xs font-medium text-slate-500">{{ \Illuminate\Support\Str::limit($item->lingkup, 80) }}</p>@endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tahun Akademik">{{ $item->tahunAkademik?->label ?? '-' }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tahun">{{ $item->tahun }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Tanggal">{{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                <td class="px-5 py-3" data-label="Status"><span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->label_status }}</span></td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Tugas">{{ $item->tugas_count }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Instrumen">{{ $item->instrumen_count }}</td>
                                <td class="px-5 py-3 text-right text-slate-600" data-label="Temuan">{{ $item->temuan_count }}</td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <div class="flex justify-end gap-2">
                                            <a href="{{ route('ami.periode.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                                            <form method="POST" action="{{ route('ami.periode.destroy', $item) }}" onsubmit="return confirm('Hapus periode AMI beserta tugas, instrumen, dan temuannya?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 9 : 8 }}" class="px-5 py-8 text-center text-slate-500">Belum ada periode AMI.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
