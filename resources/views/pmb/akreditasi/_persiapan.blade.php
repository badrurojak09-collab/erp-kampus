@php
    $prodiId = $prodiId ?? null;
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Kelengkapan Borang/LED</p>
        <p class="mt-2 text-3xl font-bold {{ $persiapan['persentase_kelengkapan'] >= 80 ? 'text-emerald-600' : ($persiapan['persentase_kelengkapan'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ $persiapan['persentase_kelengkapan'] }}%</p>
        <p class="text-xs text-slate-500">{{ $persiapan['borang_lengkap'] }} dari {{ $persiapan['borang']->count() }} dokumen sudah diunggah</p>
        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-2 rounded-full bg-indigo-600" style="width: {{ $persiapan['persentase_kelengkapan'] }}%"></div>
        </div>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <p class="text-sm text-slate-500">Pemenuhan Butir Penilaian</p>
        <p class="mt-2 text-3xl font-bold {{ $persiapan['persentase_butir'] >= 80 ? 'text-emerald-600' : ($persiapan['persentase_butir'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ $persiapan['persentase_butir'] }}%</p>
        <p class="text-xs text-slate-500">{{ $persiapan['butir_ada'] }} dari {{ $persiapan['butir']->count() }} butir berstatus ada</p>
        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-2 rounded-full bg-emerald-600" style="width: {{ $persiapan['persentase_butir'] }}%"></div>
        </div>
    </div>
</div>

<div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h3 class="text-sm font-semibold text-slate-900">Daftar Borang / LED / Dokumen Pendukung</h3>
    <div class="mt-3 space-y-3">
        @forelse ($persiapan['borang'] as $borang)
            <div class="rounded-xl border border-slate-200 p-3">
                @if ($bisaKelola)
                    <form method="POST" action="{{ route('akreditasi.borang.update', $borang) }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-2 sm:grid-cols-6">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="prodi_id" value="{{ $prodiId }}">
                        <input name="nama" type="text" required value="{{ $borang->nama }}" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <select name="jenis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\AkreditasiBorang::opsiJenis() as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($borang->jenis === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                        <input name="keterangan" type="text" value="{{ $borang->keterangan }}" placeholder="Keterangan" class="w-full sm:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input name="dasar_hukum" type="text" value="{{ $borang->dasar_hukum }}" placeholder="Dasar hukum / rujukan" class="w-full sm:col-span-1 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <div class="sm:col-span-2 flex items-center justify-between gap-2 text-xs">
                            @if ($borang->file)
                                <a href="{{ $borang->url_file }}" target="_blank" class="text-indigo-700 hover:underline">Lihat berkas</a>
                            @else
                                <span class="text-amber-700">Belum ada berkas</span>
                            @endif
                        </div>
                    </form>
                    <form method="POST" action="{{ route('akreditasi.borang.destroy', $borang) }}" onsubmit="return confirm('Hapus dokumen ini?')" class="mt-1 text-right">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus dokumen</button>
                    </form>
                @else
                    <p class="text-sm font-medium text-slate-800">{{ $borang->nama }} <span class="text-xs font-normal text-slate-500">({{ $borang->label_jenis }})</span></p>
                    <p class="text-xs text-slate-500">{{ $borang->keterangan ?: '-' }}</p>
                    @if ($borang->dasar_hukum)<p class="text-xs text-slate-500">Rujukan: {{ $borang->dasar_hukum }}</p>@endif
                    @if ($borang->file)
                        <a href="{{ $borang->url_file }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat berkas</a>
                    @else
                        <span class="text-xs text-amber-700">Belum ada berkas</span>
                    @endif
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada daftar borang/LED.</p>
        @endforelse
    </div>

    @if ($bisaKelola)
        <form method="POST" action="{{ route('akreditasi.borang.store') }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-2 border-t border-slate-100 pt-4 sm:grid-cols-5">
            @csrf
            <input type="hidden" name="prodi_id" value="{{ $prodiId }}">
            <input name="nama" type="text" maxlength="150" required placeholder="Nama dokumen (Borang/LED)" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="jenis" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach (\App\Models\AkreditasiBorang::opsiJenis() as $nilai => $label)
                    <option value="{{ $nilai }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="file" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah</button>
            <input name="keterangan" type="text" placeholder="Keterangan (opsional)" class="w-full sm:col-span-3 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="dasar_hukum" type="text" placeholder="Dasar hukum / rujukan (opsional)" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </form>
    @endif
</div>

<div class="mt-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <h3 class="text-sm font-semibold text-slate-900">Penilaian Pemenuhan per Butir</h3>
    <div class="mt-3 space-y-3">
        @forelse ($persiapan['butir'] as $butir)
            <div class="rounded-xl border border-slate-200 p-3">
                @if ($bisaKelola)
                    <form method="POST" action="{{ route('akreditasi.butir.update', $butir) }}" enctype="multipart/form-data" class="grid grid-cols-1 gap-2 sm:grid-cols-6">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="prodi_id" value="{{ $prodiId }}">
                        <input name="nomor" type="text" value="{{ $butir->nomor }}" placeholder="No." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <input name="butir" type="text" required value="{{ $butir->butir }}" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach (\App\Models\AkreditasiButir::STATUS as $nilai => $label)
                                <option value="{{ $nilai }}" @selected($butir->status === $nilai)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <input name="lampiran" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                        <input name="catatan" type="text" value="{{ $butir->catatan }}" placeholder="Catatan" class="w-full sm:col-span-4 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <div class="sm:col-span-2 text-xs">
                            @if ($butir->lampiran)
                                <a href="{{ $butir->url_lampiran }}" target="_blank" class="text-indigo-700 hover:underline">Lihat lampiran</a>
                            @else
                                <span class="text-slate-500">Tanpa lampiran</span>
                            @endif
                        </div>
                    </form>
                    <form method="POST" action="{{ route('akreditasi.butir.destroy', $butir) }}" onsubmit="return confirm('Hapus butir ini?')" class="mt-1 text-right">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus butir</button>
                    </form>
                @else
                    <p class="text-sm font-medium text-slate-800">{{ $butir->nomor ? $butir->nomor.'. ' : '' }}{{ $butir->butir }}</p>
                    <p class="text-xs text-slate-500">Status: {{ $butir->label_status }} &middot; Catatan: {{ $butir->catatan ?: '-' }}</p>
                    @if ($butir->lampiran)
                        <a href="{{ $butir->url_lampiran }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat lampiran</a>
                    @endif
                @endif
            </div>
        @empty
            <p class="text-sm text-slate-500">Belum ada butir penilaian.</p>
        @endforelse
    </div>

    @if ($bisaKelola)
        <form method="POST" action="{{ route('akreditasi.butir.store') }}" enctype="multipart/form-data" class="mt-4 grid grid-cols-1 gap-2 border-t border-slate-100 pt-4 sm:grid-cols-6">
            @csrf
            <input type="hidden" name="prodi_id" value="{{ $prodiId }}">
            <input name="nomor" type="text" maxlength="30" placeholder="No." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <input name="butir" type="text" required placeholder="Butir penilaian" class="w-full sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                @foreach (\App\Models\AkreditasiButir::STATUS as $nilai => $label)
                    <option value="{{ $nilai }}">{{ $label }}</option>
                @endforeach
            </select>
            <input name="lampiran" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah</button>
            <input name="catatan" type="text" placeholder="Catatan (opsional)" class="sm:col-span-6 rounded-lg border border-slate-300 px-3 py-2 text-sm">
        </form>
    @endif
</div>
