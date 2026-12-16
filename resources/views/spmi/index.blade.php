@extends('layouts.app')

@section('judul', 'SPMI')

@section('konten')
    <div class="mb-5 rounded-2xl border border-indigo-200 bg-indigo-50 p-4 text-sm text-indigo-900">
        <p class="font-semibold">Sistem Penjaminan Mutu Internal (SPMI)</p>
        <p class="mt-1 text-xs text-indigo-800">
            Dokumen mutu, standar, dan evaluasi yang terhubung ke akreditasi program studi. Dokumen yang diunggah disimpan lokal dan dicoba ke Google Drive.
        </p>
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Dokumen Mutu</p>
            <p class="mt-2 text-3xl font-bold text-indigo-600">{{ number_format($ringkasan['dokumen'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Dokumen Berlaku</p>
            <p class="mt-2 text-3xl font-bold text-emerald-600">{{ number_format($ringkasan['berlaku'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Program Studi</p>
            <p class="mt-2 text-3xl font-bold text-amber-600">{{ number_format($ringkasan['prodi'], 0, ',', '.') }}</p>
        </div>
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-slate-500">Data Akreditasi Prodi</p>
            <p class="mt-2 text-3xl font-bold text-rose-600">{{ number_format($ringkasan['akreditasi'], 0, ',', '.') }}</p>
        </div>
    </div>

    @if ($bisaKelola)
        <div class="mb-5 grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Unggah Dokumen SPMI</h2>
                <form method="POST" action="{{ route('spmi.unggah') }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf
                    @include('master.partials.kesalahan-validasi')
                    <div>
                        <label for="judul" class="mb-1 block text-xs font-medium text-slate-600">Judul</label>
                        <input id="judul" name="judul" type="text" maxlength="200" required value="{{ old('judul') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid gap-3 sm:grid-cols-3">
                        <div>
                            <label for="jenis" class="mb-1 block text-xs font-medium text-slate-600">Jenis</label>
                            <select id="jenis" name="jenis" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\SpmiDokumen::JENIS as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('jenis', 'kebijakan') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="tahun" class="mb-1 block text-xs font-medium text-slate-600">Tahun</label>
                            <input id="tahun" name="tahun" type="number" min="2000" max="2100" value="{{ old('tahun', now()->year) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="status" class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                            <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\SpmiDokumen::STATUS as $nilai => $label)
                                    <option value="{{ $nilai }}" @selected(old('status', 'berlaku') === $nilai)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="prodi_id" class="mb-1 block text-xs font-medium text-slate-600">Program Studi (opsional)</label>
                        <select id="prodi_id" name="prodi_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">Institusi</option>
                            @foreach ($prodi as $item)
                                <option value="{{ $item->id }}" @selected((int) old('prodi_id') === $item->id)>{{ $item->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="file" class="mb-1 block text-xs font-medium text-slate-600">Berkas Dokumen</label>
                        <input id="file" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">PDF, gambar, Word, atau Excel. Maksimal 8 MB. Disimpan lokal dan dicoba ke Google Drive.</p>
                    </div>
                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Unggah Dokumen</button>
                </form>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="mb-2 text-sm font-semibold text-slate-900">Sinkron Google Drive</h2>
                <p class="mb-3 text-xs text-slate-500">Unggah dokumen SPMI dan scan surat lama yang belum ada di Google Drive. Bila Drive tidak tersedia, berkas tetap tersimpan lokal.</p>
                <form method="POST" action="{{ route('spmi.sinkron-drive') }}" onsubmit="return confirm('Unggah dokumen lama yang belum ada di Google Drive?');">
                    @csrf
                    <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Sinkronkan ke Google Drive</button>
                </form>
            </div>
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="text-sm font-semibold text-slate-900">Dokumen SPMI</h2>
            <p class="text-xs text-slate-500">Data terhubung ke program studi dan akreditasi prodi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Judul</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Program Studi</th>
                        <th class="px-5 py-3">Akreditasi</th>
                        <th class="px-5 py-3">Tahun</th>
                        <th class="px-5 py-3">Status</th>
                        <th class="px-5 py-3">Berkas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($dokumen as $item)
                        <tr class="hover:bg-slate-50">
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $item->judul }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->label_jenis }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->prodi?->nama_lengkap ?? 'Institusi' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->akreditasiProdi ? ($item->akreditasiProdi->peringkat.' - '.$item->akreditasiProdi->lembaga) : '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->tahun ?? '-' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $item->label_status }}</td>
                            <td class="px-5 py-3 text-xs text-slate-600">
                                @if ($item->file)
                                    <p>{{ $item->penyimpanan === 'drive' ? 'Google Drive' : 'Lokal' }}</p>
                                    @if ($item->drive_url)
                                        <a href="{{ $item->drive_url }}" target="_blank" class="text-indigo-700 hover:underline">Buka di Drive</a>
                                    @endif
                                    <a href="{{ asset('uploads/'.$item->file) }}" target="_blank" class="ml-1 text-indigo-700 hover:underline">Lokal</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-slate-500">Belum ada dokumen SPMI.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
