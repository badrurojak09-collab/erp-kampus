@extends('layouts.app')

@section('judul', 'Catatan Perwalian')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-slate-900">Catatan Perwalian</h2>
                    <p class="mt-1 text-sm text-slate-500">Daftar mahasiswa perwalian.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('perwalian.ekspor.csv') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">CSV</a>
                    <a href="{{ route('perwalian.ekspor.xlsx') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">XLSX</a>
                </div>
            </div>

            <form method="GET" class="mt-4 grid gap-3 sm:grid-cols-4">
                <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama/NIM" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <select name="prodi_id" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <option value="">Semua prodi</option>
                    @foreach (\App\Models\Prodi::orderBy('nama')->get() as $prodi)
                        <option value="{{ $prodi->id }}" @selected(request('prodi_id') == $prodi->id)>{{ $prodi->nama }}</option>
                    @endforeach
                </select>
                <input type="number" name="angkatan" value="{{ request('angkatan') }}" placeholder="Angkatan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">NIM</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Nama</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Prodi</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">IPK</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">SKS</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Hadir</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Catatan Terbuka</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-700">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($mahasiswa as $mhs)
                        @php $r = $ringkasan[$mhs->id]; @endphp
                        <tr>
                            <td class="px-4 py-3 text-slate-700">{{ $mhs->nim }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $mhs->nama }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $mhs->prodi?->nama }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $r['ipk'] ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $r['sks'] }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $r['kehadiran'] === null ? '-' : $r['kehadiran'].'%' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $r['catatan_terbuka'] }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ route('perwalian.show', $mhs) }}" class="text-indigo-600 hover:text-indigo-800">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div>{{ $mahasiswa->links() }}</div>
    </div>
@endsection
