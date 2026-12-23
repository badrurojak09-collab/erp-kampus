@extends('layouts.app')

@section('judul', 'Konversi Mata Kuliah Pindahan')

@section('konten')
    @include('siakad.pindahan._gaya-tabel-kartu')

    @php
        $inputClass = 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200';
        $labelClass = 'mb-1 block text-sm font-medium text-slate-700';
    @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('pindahan.show', $pindahan) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke detail pengajuan</a>
                <div class="mt-1 flex flex-wrap items-center gap-2">
                    <h2 class="text-lg font-semibold text-slate-900">Konversi Mata Kuliah</h2>
                    <span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold @class([
                        'bg-slate-100 text-slate-700' => $pindahan->status === 'draft',
                        'bg-amber-100 text-amber-800' => $pindahan->status === 'menunggu',
                        'bg-sky-100 text-sky-800' => $pindahan->status === 'diverifikasi',
                        'bg-emerald-100 text-emerald-800' => $pindahan->status === 'disetujui',
                        'bg-rose-100 text-rose-800' => $pindahan->status === 'ditolak',
                    ])>{{ $pindahan->label_status }}</span>
                </div>
                <p class="text-sm text-slate-500">
                    {{ $pindahan->nama }} &middot; {{ $pindahan->perguruan_tinggi_asal }} ({{ $pindahan->prodi_asal }})
                </p>
                <p class="text-xs text-slate-500">
                    Tujuan: {{ $pindahan->prodi?->nama ?? '-' }} &middot; NIM asal {{ $pindahan->nim_asal }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pindahan.laporan') }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Laporan Pindahan</a>
                <a href="{{ route('pindahan.konversi.ekspor.xlsx', $pindahan) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Ekspor Excel</a>
                <a href="{{ route('pindahan.konversi.ekspor.csv', $pindahan) }}" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Ekspor CSV</a>
                @if ($pindahan->status === 'disetujui')
                    <a href="{{ route('pindahan.konversi.pdf', $pindahan) }}" target="_blank" class="rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">PDF Lampiran Konversi</a>
                @endif
            </div>
        </div>

        @include('master.partials.kesalahan-validasi')

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Jumlah Baris</p>
                <p class="mt-1 text-2xl font-bold text-slate-900">{{ $daftarKonversi->count() }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Baris Disetujui</p>
                <p class="mt-1 text-2xl font-bold text-emerald-800">{{ $daftarKonversi->where('status', 'disetujui')->count() }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-xs uppercase tracking-wide text-slate-500">Total SKS Diakui</p>
                <p class="mt-1 text-2xl font-bold text-indigo-800">{{ $totalSksDiakui }}</p>
                @if ($pindahan->status === 'disetujui')
                    <p class="mt-1 text-xs text-slate-500">Tersimpan saat pengajuan: {{ $pindahan->total_sks_diakui }} SKS</p>
                @endif
            </div>
        </div>

        @if (! $bisaDikelola)
            <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Konversi mata kuliah terkunci read-only karena pengajuan berstatus <strong>{{ $pindahan->label_status }}</strong>.
            </div>
        @endif

        @if ($bisaDikelola)
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Tambah Baris Konversi</h3>
                <form method="POST" action="{{ route('pindahan.konversi.store', $pindahan) }}" class="space-y-4">
                    @csrf
                    <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                        <div class="md:col-span-2">
                            <label for="mata_kuliah_asal" class="{{ $labelClass }}">Mata Kuliah Asal <span class="text-rose-600">*</span></label>
                            <input id="mata_kuliah_asal" name="mata_kuliah_asal" type="text" required maxlength="150" value="{{ old('mata_kuliah_asal') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="kode_mk_asal" class="{{ $labelClass }}">Kode MK Asal</label>
                            <input id="kode_mk_asal" name="kode_mk_asal" type="text" maxlength="50" value="{{ old('kode_mk_asal') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="sks_asal" class="{{ $labelClass }}">SKS Asal <span class="text-rose-600">*</span></label>
                            <input id="sks_asal" name="sks_asal" type="number" min="1" max="8" required value="{{ old('sks_asal', 3) }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="nilai_asal" class="{{ $labelClass }}">Nilai Asal (huruf/angka)</label>
                            <input id="nilai_asal" name="nilai_asal" type="text" maxlength="5" value="{{ old('nilai_asal') }}" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="nilai_angka_asal" class="{{ $labelClass }}">Nilai Angka Asal</label>
                            <input id="nilai_angka_asal" name="nilai_angka_asal" type="number" min="0" max="4" step="0.01" value="{{ old('nilai_angka_asal') }}" class="{{ $inputClass }}">
                        </div>
                        <div class="md:col-span-2">
                            <label for="mata_kuliah_id" class="{{ $labelClass }}">Mata Kuliah Tujuan (prodi tujuan)</label>
                            <input type="search" placeholder="Cari kode/nama MK tujuan..." aria-label="Cari mata kuliah tujuan"
                                   oninput="saringMk(this.value, 'mata_kuliah_id')" class="{{ $inputClass }} mb-2">
                            <select id="mata_kuliah_id" name="mata_kuliah_id" class="{{ $inputClass }}">
                                <option value="">Tidak dipetakan / tidak diakui</option>
                                @foreach ($daftarMataKuliah as $mk)
                                    <option value="{{ $mk->id }}" data-label="{{ strtolower($mk->kode.' '.$mk->nama) }}" @selected((int) old('mata_kuliah_id') === $mk->id)>
                                        {{ $mk->kode }} - {{ $mk->nama }} ({{ $mk->sks }} SKS)
                                    </option>
                                @endforeach
                            </select>
                            <p class="mt-1 text-xs text-slate-500">Kosongkan jika MK asal tidak diakui. SKS diakui default mengikuti SKS MK tujuan.</p>
                        </div>
                        <div>
                            <label for="sks_diakui" class="{{ $labelClass }}">SKS Diakui</label>
                            <input id="sks_diakui" name="sks_diakui" type="number" min="0" max="8" value="{{ old('sks_diakui') }}" placeholder="Otomatis" class="{{ $inputClass }}">
                        </div>
                        <div>
                            <label for="nilai_huruf" class="{{ $labelClass }}">Nilai Huruf Pengakuan</label>
                            <input id="nilai_huruf" name="nilai_huruf" type="text" maxlength="5" list="daftar-huruf" value="{{ old('nilai_huruf') }}" class="{{ $inputClass }}">
                            <datalist id="daftar-huruf">
                                @foreach (['A', 'AB', 'B', 'BC', 'C', 'D', 'E'] as $huruf)
                                    <option value="{{ $huruf }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label for="nilai_angka" class="{{ $labelClass }}">Nilai Angka Pengakuan</label>
                            <input id="nilai_angka" name="nilai_angka" type="number" min="0" max="4" step="0.01" value="{{ old('nilai_angka') }}" class="{{ $inputClass }}">
                        </div>
                        <div class="md:col-span-2 lg:col-span-4">
                            <label for="keterangan" class="{{ $labelClass }}">Keterangan</label>
                            <textarea id="keterangan" name="keterangan" rows="2" maxlength="1000" class="{{ $inputClass }}">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Baris Konversi</button>
                </form>
            </div>
        @endif

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Daftar Konversi Mata Kuliah</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-3">MK Asal</th>
                            <th class="px-4 py-3">SKS Asal</th>
                            <th class="px-4 py-3">Nilai Asal</th>
                            <th class="px-4 py-3">MK Tujuan</th>
                            <th class="px-4 py-3">SKS Diakui</th>
                            <th class="px-4 py-3">Nilai Pengakuan</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarKonversi as $baris)
                            <tr>
                                <td class="tabel-kartu-judul px-4 py-3">
                                    <p class="font-medium text-slate-800">{{ $baris->mata_kuliah_asal }}</p>
                                    <p class="text-xs text-slate-500">{{ $baris->kode_mk_asal ?: 'Tanpa kode' }}</p>
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="SKS Asal">{{ $baris->sks_asal }}</td>
                                <td class="px-4 py-3 text-slate-700" data-label="Nilai Asal">
                                    {{ $baris->nilai_asal ?: '-' }}
                                    @if ($baris->nilai_angka_asal !== null)
                                        ({{ number_format((float) $baris->nilai_angka_asal, 2, ',', '.') }})
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-slate-700" data-label="MK Tujuan">
                                    @if ($baris->mataKuliah)
                                        {{ $baris->mataKuliah->kode }} - {{ $baris->mataKuliah->nama }}
                                    @else
                                        <span class="text-xs text-slate-500">Belum dipetakan / tidak diakui</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 font-semibold text-slate-800" data-label="SKS Diakui">{{ $baris->sks_diakui }}</td>
                                <td class="px-4 py-3 text-slate-700" data-label="Nilai Pengakuan">
                                    {{ $baris->nilai_huruf ?: '-' }}
                                    @if ($baris->nilai_angka !== null)
                                        ({{ number_format((float) $baris->nilai_angka, 2, ',', '.') }})
                                    @endif
                                </td>
                                <td class="px-4 py-3" data-label="Status">
                                    <span @class([
                                        'inline-block rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-slate-100 text-slate-700' => $baris->status === 'draft',
                                        'bg-emerald-100 text-emerald-800' => $baris->status === 'disetujui',
                                        'bg-rose-100 text-rose-800' => $baris->status === 'ditolak',
                                    ])>{{ $baris->label_status }}</span>
                                    @if ($baris->status === 'ditolak' && $baris->catatan_penolakan)
                                        <p class="mt-1 text-xs text-rose-700">{{ $baris->catatan_penolakan }}</p>
                                    @endif
                                    @if ($baris->pemutus)
                                        <p class="mt-1 text-xs text-slate-500">{{ $baris->pemutus->name }}</p>
                                    @endif
                                </td>
                                <td class="tabel-kartu-aksi px-4 py-3" data-label="Aksi">
                                    @if ($bisaDikelola)
                                        <div class="flex flex-wrap gap-2">
                                            @can('setujui', $baris)
                                                <form method="POST" action="{{ route('pindahan.konversi.setujui', [$pindahan, $baris]) }}" onsubmit="return confirm('Setujui baris konversi ini?')">
                                                    @csrf
                                                    <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">Setujui</button>
                                                </form>
                                            @endcan
                                            @can('delete', $baris)
                                                <form method="POST" action="{{ route('pindahan.konversi.destroy', [$pindahan, $baris]) }}" onsubmit="return confirm('Hapus baris konversi ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                                </form>
                                            @endcan
                                        </div>
                                        <details class="mt-2">
                                            <summary class="cursor-pointer text-xs font-medium text-slate-700">Ubah baris</summary>
                                            <form method="POST" action="{{ route('pindahan.konversi.update', [$pindahan, $baris]) }}" class="mt-2 space-y-2 rounded-lg border border-slate-200 bg-slate-50 p-3">
                                                @csrf
                                                @method('PUT')
                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-slate-600">Mata Kuliah Asal</label>
                                                    <input name="mata_kuliah_asal" type="text" required maxlength="150" value="{{ $baris->mata_kuliah_asal }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Kode MK Asal</label>
                                                        <input name="kode_mk_asal" type="text" maxlength="50" value="{{ $baris->kode_mk_asal }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">SKS Asal</label>
                                                        <input name="sks_asal" type="number" min="1" max="8" required value="{{ $baris->sks_asal }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nilai Asal</label>
                                                        <input name="nilai_asal" type="text" maxlength="5" value="{{ $baris->nilai_asal }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nilai Angka Asal</label>
                                                        <input name="nilai_angka_asal" type="number" min="0" max="4" step="0.01" value="{{ $baris->nilai_angka_asal }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-slate-600">Mata Kuliah Tujuan</label>
                                                    <select name="mata_kuliah_id" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                        <option value="">Tidak dipetakan / tidak diakui</option>
                                                        @foreach ($daftarMataKuliah as $mk)
                                                            <option value="{{ $mk->id }}" @selected((int) $baris->mata_kuliah_id === $mk->id)>
                                                                {{ $mk->kode }} - {{ $mk->nama }} ({{ $mk->sks }} SKS)
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="grid grid-cols-2 gap-2">
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">SKS Diakui</label>
                                                        <input name="sks_diakui" type="number" min="0" max="8" value="{{ $baris->sks_diakui }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nilai Huruf</label>
                                                        <input name="nilai_huruf" type="text" maxlength="5" list="daftar-huruf" value="{{ $baris->nilai_huruf }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Nilai Angka</label>
                                                        <input name="nilai_angka" type="number" min="0" max="4" step="0.01" value="{{ $baris->nilai_angka }}" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">
                                                    </div>
                                                    <div>
                                                        <label class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                                        <p class="py-1.5 text-xs text-slate-600">{{ $baris->label_status }} (jadi draft setelah diubah)</p>
                                                    </div>
                                                </div>
                                                <div>
                                                    <label class="mb-1 block text-xs font-medium text-slate-600">Keterangan</label>
                                                    <textarea name="keterangan" rows="2" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs">{{ $baris->keterangan }}</textarea>
                                                </div>
                                                <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Simpan Perubahan</button>
                                            </form>
                                        </details>
                                        @can('tolak', $baris)
                                            <details class="mt-2">
                                                <summary class="cursor-pointer text-xs font-medium text-rose-700">Tolak baris</summary>
                                                <form method="POST" action="{{ route('pindahan.konversi.tolak', [$pindahan, $baris]) }}" class="mt-2 space-y-2 rounded-lg border border-rose-200 bg-rose-50 p-3">
                                                    @csrf
                                                    <label class="block text-xs font-medium text-rose-800">Catatan penolakan <span>*</span></label>
                                                    <textarea name="catatan_penolakan" rows="2" required maxlength="1000" class="w-full rounded-lg border border-rose-300 px-2 py-1.5 text-xs">{{ $baris->catatan_penolakan }}</textarea>
                                                    <button type="submit" class="rounded-lg bg-rose-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-800">Tolak</button>
                                                </form>
                                            </details>
                                        @endcan
                                    @else
                                        <span class="text-xs text-slate-500">Read-only</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-10 text-center text-slate-500">Belum ada baris konversi mata kuliah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function saringMk(kata, selectId) {
            var teks = (kata || '').toLowerCase();
            var select = document.getElementById(selectId);
            if (!select) return;
            Array.prototype.forEach.call(select.options, function (opsi) {
                if (!opsi.value) return;
                var label = (opsi.getAttribute('data-label') || opsi.textContent || '').toLowerCase();
                opsi.hidden = teks !== '' && label.indexOf(teks) === -1;
            });
        }
    </script>
@endsection
