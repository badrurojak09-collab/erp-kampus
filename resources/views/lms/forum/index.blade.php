@extends('layouts.app')

@section('judul', 'Forum Kelas')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">Forum Diskusi</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if ($bolehUbah)
                        <a href="{{ route('lms.forum.rekap.csv', $kelas) }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Ekspor CSV
                        </a>
                        <a href="{{ route('lms.forum.rekap.xlsx', $kelas) }}"
                           class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                            Ekspor XLSX
                        </a>
                    @endif
                    <a href="{{ route('lms.kelas.show', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
                </div>
            </div>

            @if ($bolehUbah && $ringkasan)
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Jumlah Topik</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['jumlah_topik'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Jumlah Balasan</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['jumlah_balasan'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-3 text-sm">
                        <p class="text-slate-500">Belum Pernah Balas</p>
                        <p class="text-lg font-semibold text-slate-900">{{ $ringkasan['belum_balas'] }}</p>
                    </div>
                </div>

                @if ($mahasiswaBelumBalas->isNotEmpty())
                    <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
                        Belum pernah membalas: {{ $mahasiswaBelumBalas->map(fn ($m) => $m->nama)->implode(', ') }}
                    </div>
                @endif
            @endif

            @if ($bolehBuat)
                <form method="POST" action="{{ route('lms.forum.store', $kelas) }}" enctype="multipart/form-data" class="mt-4 space-y-3 rounded-xl border border-slate-100 bg-slate-50 p-4">
                    @csrf
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Judul Topik</label>
                        <input type="text" name="judul" value="{{ old('judul') }}" maxlength="200"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Isi</label>
                        <textarea name="isi" rows="4" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>{{ old('isi') }}</textarea>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Lampiran (opsional)</label>
                        <input type="file" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Buat Topik
                        </button>
                    </div>
                </form>
            @endif
        </div>

        <div class="space-y-3">
            @if ($topik->isEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-500">
                    Belum ada topik diskusi.
                </div>
            @else
                @foreach ($topik as $item)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('lms.forum.show', $item) }}" class="font-medium text-slate-900 hover:text-indigo-700">
                                    {{ $item->judul }}
                                </a>
                                @if ($item->is_pinned)
                                    <span class="ml-2 rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Pin</span>
                                @endif
                                @if ($item->status === 'tutup')
                                    <span class="ml-2 rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Tutup</span>
                                @endif
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $item->penulis?->name }} &middot; {{ $item->created_at?->format('d/m/Y H:i') }} &middot;
                                    {{ $item->balasan->count() }} balasan
                                </p>
                            </div>
                            @if ($bolehUbah)
                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('lms.forum.pin', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            {{ $item->is_pinned ? 'Lepas Pin' : 'Pin' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.forum.toggle', $item) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                                            {{ $item->status === 'tutup' ? 'Buka' : 'Tutup' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('lms.forum.destroy', [$kelas, $item]) }}"
                                          onsubmit="return confirm('Hapus topik ini?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
@endsection
