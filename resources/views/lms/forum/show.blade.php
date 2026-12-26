@extends('layouts.app')

@section('judul', 'Detail Topik')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">
                        {{ $kelas->mataKuliah?->kode }} &middot; Kelas {{ $kelas->kode_kelas }}
                    </p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $topik->judul }}</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $topik->penulis?->name }} &middot; {{ $topik->created_at?->format('d/m/Y H:i') }}
                    </p>
                    @if ($topik->status === 'tutup')
                        <span class="mt-2 inline-flex rounded-full bg-slate-200 px-2 py-0.5 text-xs font-semibold text-slate-700">Tutup</span>
                    @endif
                    @if ($topik->is_pinned)
                        <span class="mt-2 inline-flex rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Pin</span>
                    @endif
                </div>
                <a href="{{ route('lms.forum.index', $kelas) }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            </div>

            <div class="mt-4 whitespace-pre-line text-sm text-slate-700">{{ $topik->isi }}</div>

            @if ($topik->punyaFile())
                <a href="{{ route('lms.forum.topik.unduh', $topik) }}" class="mt-3 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                    Unduh lampiran
                </a>
            @endif

            @if ($bolehUbah)
                <div class="mt-4 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('lms.forum.toggle', $topik) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            {{ $topik->status === 'tutup' ? 'Buka Topik' : 'Tutup Topik' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('lms.forum.pin', $topik) }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">
                            {{ $topik->is_pinned ? 'Lepas Pin' : 'Pin' }}
                        </button>
                    </form>
                    <form method="POST" action="{{ route('lms.forum.destroy', [$kelas, $topik]) }}"
                          onsubmit="return confirm('Hapus topik ini?');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                            Hapus Topik
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="space-y-3">
            <h3 class="text-sm font-semibold text-slate-900">Balasan ({{ $topik->balasan->count() }})</h3>

            @if ($topik->balasan->isEmpty())
                <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-500">
                    Belum ada balasan.
                </div>
            @endif

            @foreach ($topik->balasan as $balasan)
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <p class="text-xs font-semibold text-slate-700">
                                {{ $balasan->penulis?->name }} &middot; {{ $balasan->created_at?->format('d/m/Y H:i') }}
                            </p>
                            <div class="mt-2 whitespace-pre-line text-sm text-slate-700">{{ $balasan->isi }}</div>
                            @if ($balasan->punyaFile())
                                <a href="{{ route('lms.forum.balasan.unduh', $balasan) }}" class="mt-2 inline-block text-sm text-indigo-600 hover:text-indigo-800">
                                    Unduh lampiran
                                </a>
                            @endif
                        </div>
                        <div class="flex flex-wrap gap-2">
                            @if ($balasan->user_id === auth()->id() && $topik->terbuka())
                                <details class="text-xs">
                                    <summary class="cursor-pointer text-indigo-600 hover:text-indigo-800">Ubah</summary>
                                    <form method="POST" action="{{ route('lms.forum.balasan.update', $balasan) }}" class="mt-2 space-y-2">
                                        @csrf
                                        @method('PUT')
                                        <textarea name="isi" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm" required>{{ $balasan->isi }}</textarea>
                                        <button type="submit" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">
                                            Simpan
                                        </button>
                                    </form>
                                </details>
                            @endif
                            @if ($balasan->user_id === auth()->id() && $topik->terbuka() || $bolehUbah)
                                <form method="POST" action="{{ route('lms.forum.balasan.destroy', $balasan) }}"
                                      onsubmit="return confirm('Hapus balasan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($bolehBuat && $topik->terbuka())
            <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="text-sm font-semibold text-slate-900">Balas</h3>
                <form method="POST" action="{{ route('lms.forum.balasan.store', $topik) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                    @csrf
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
                            Kirim Balasan
                        </button>
                    </div>
                </form>
            </div>
        @elseif (! $topik->terbuka())
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-500">
                Topik ditutup; balasan tidak diterima.
            </div>
        @endif
    </div>
@endsection
