@extends('layouts.app')

@section('judul', 'Detail Temuan Audit')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $temuan->periode?->nama ?? '-' }}</p>
                    <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $temuan->uraian }}</h2>
                    <p class="mt-2 text-xs text-slate-500">
                        {{ $temuan->tanggal?->format('d/m/Y') }} &middot; {{ $temuan->label_kategori }} &middot;
                        {{ $temuan->prodi?->nama_lengkap ?? $temuan->unitKerja?->nama ?? 'Institusi' }} &middot;
                        Auditor: {{ $temuan->auditor?->nama ?? '-' }}
                    </p>
                </div>
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $temuan->status === 'selesai' ? 'bg-emerald-100 text-emerald-800' : ($temuan->status === 'dalam_perbaikan' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">{{ $temuan->label_status }}</span>
            </div>
            @if ($temuan->standar)
                <p class="mt-3 text-sm text-slate-600">Standar: {{ $temuan->standar->kode }} - {{ $temuan->standar->nama }}</p>
            @endif
            @if ($temuan->instrumen)
                <p class="mt-1 text-sm text-slate-600">Instrumen: {{ $temuan->instrumen->pertanyaan }} ({{ $temuan->instrumen->label_jawaban }})</p>
            @endif
            @if ($bisaKelola)
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('ami.temuan.edit', $temuan) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah Temuan</a>
                    <form method="POST" action="{{ route('ami.temuan.destroy', $temuan) }}" onsubmit="return confirm('Hapus temuan beserta tindakan koreksinya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus Temuan</button>
                    </form>
                </div>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Tindakan Koreksi &amp; Verifikasi Ketua Auditor</h3>

            <div class="mt-4 space-y-4">
                @forelse ($temuan->tindakan as $tindakan)
                    <div class="rounded-xl border border-slate-200 p-4">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-800">{{ $tindakan->tindakan }}</p>
                                <p class="mt-1 text-xs text-slate-500">
                                    PJ: {{ $tindakan->penanggung_jawab ?? '-' }} &middot; Tenggat: {{ $tindakan->tenggat?->format('d/m/Y') ?? '-' }}
                                </p>
                                @if ($tindakan->catatan_pelaksana)
                                    <p class="mt-1 text-xs text-slate-600">Catatan pelaksana: {{ $tindakan->catatan_pelaksana }}</p>
                                @endif
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $tindakan->status_verifikasi === 'diterima' ? 'bg-emerald-100 text-emerald-800' : ($tindakan->status_verifikasi === 'ditolak' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">{{ $tindakan->label_status_verifikasi }}</span>
                        </div>

                        @if ($tindakan->diverifikasi_at)
                            <p class="mt-2 text-xs text-slate-500">
                                Diverifikasi {{ $tindakan->diverifikasi_at->format('d/m/Y H:i') }} oleh {{ $tindakan->diverifikasiOleh?->name ?? '-' }}
                                @if ($tindakan->catatan_verifikasi): &ldquo;{{ $tindakan->catatan_verifikasi }}&rdquo;@endif
                            </p>
                        @endif

                        @if ($bisaKelola)
                            <form method="POST" action="{{ route('ami.temuan.tindakan.verifikasi', [$temuan, $tindakan]) }}" class="mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-4">
                                @csrf
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Hasil Verifikasi</label>
                                    <select name="hasil" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        <option value="diterima" @selected($tindakan->status_verifikasi === 'diterima')>Diterima</option>
                                        <option value="ditolak" @selected($tindakan->status_verifikasi === 'ditolak')>Ditolak</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Catatan Verifikasi</label>
                                    <input name="catatan_verifikasi" type="text" value="{{ old('catatan_verifikasi', $tindakan->catatan_verifikasi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Verifikasi</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <p class="text-sm text-slate-500">Belum ada tindakan koreksi.</p>
                @endforelse
            </div>

            @if ($bisaKelola)
                <form method="POST" action="{{ route('ami.temuan.tindakan.store', $temuan) }}" class="mt-5 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="tindakan" class="mb-1 block text-sm font-medium text-slate-700">Tambah Tindakan Koreksi</label>
                        <textarea id="tindakan" name="tindakan" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label for="penanggung_jawab" class="mb-1 block text-sm font-medium text-slate-700">Penanggung Jawab</label>
                        <input id="penanggung_jawab" name="penanggung_jawab" type="text" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="tenggat" class="mb-1 block text-sm font-medium text-slate-700">Tenggat</label>
                        <input id="tenggat" name="tenggat" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Tindakan</button>
                    </div>
                </form>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Riwayat Temuan</h3>
            <ul class="mt-3 space-y-3 text-sm">
                @forelse ($temuan->riwayat as $log)
                    <li class="border-l-2 border-slate-200 pl-3">
                        <p class="text-xs text-slate-500">{{ $log->created_at?->format('d/m/Y H:i') }} &middot; {{ $log->user?->name ?? 'Sistem' }} &middot; {{ $log->aksi }}</p>
                        <p class="text-slate-700">{{ $log->keterangan }}</p>
                    </li>
                @empty
                    <li class="text-slate-500">Belum ada riwayat.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection
