@extends('layouts.app')

@section('judul', 'Detail RTM')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">Rapat Tinjauan Manajemen</p>
                    <h2 class="mt-1 text-base font-semibold text-slate-900">{{ $rtm->tanggal?->format('d/m/Y') }} &middot; {{ $rtm->tahunAkademik?->label ?? '-' }}</h2>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('rtm.pdf', $rtm) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Cetak PDF</a>
                    @if ($bisaKelola)
                        <a href="{{ route('rtm.edit', $rtm) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                        <form method="POST" action="{{ route('rtm.destroy', $rtm) }}" onsubmit="return confirm('Hapus data RTM ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                        </form>
                    @endif
                </div>
            </div>
            <dl class="mt-4 space-y-3 text-sm">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Agenda</dt>
                    <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $rtm->agenda }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Peserta</dt>
                    <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $rtm->peserta ?: '-' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Notulen</dt>
                    <dd class="mt-1 whitespace-pre-line text-slate-700">{{ $rtm->notulen ?: '-' }}</dd>
                </div>
                @if ($rtm->lampiran)
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lampiran</dt>
                        <dd class="mt-1"><a href="{{ asset('uploads/'.$rtm->lampiran) }}" target="_blank" class="text-indigo-700 hover:underline">Unduh lampiran</a></dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-semibold text-slate-900">Keputusan &amp; Tindak Lanjut</h3>
            <div class="mt-4 space-y-3">
                @forelse ($rtm->tindakLanjut as $item)
                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('rtm.tindak-lanjut.update', [$rtm, $item]) }}" class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-5">
                            @csrf
                            @method('PUT')
                            <input name="uraian" type="text" required value="{{ $item->uraian }}" class="sm:col-span-2 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="penanggung_jawab" type="text" value="{{ $item->penanggung_jawab }}" placeholder="Penanggung jawab" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <input name="tenggat" type="date" value="{{ $item->tenggat?->toDateString() }}" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            <div class="flex gap-2">
                                <select name="status" class="w-full rounded-lg border border-slate-300 bg-white px-2 py-2 text-sm">
                                    @foreach (\App\Models\RtmTindakLanjut::STATUS as $nilai => $label)
                                        <option value="{{ $nilai }}" @selected($item->status === $nilai)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="shrink-0 rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Simpan</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('rtm.tindak-lanjut.destroy', [$rtm, $item]) }}" onsubmit="return confirm('Hapus tindak lanjut ini?')" class="-mt-2 text-right">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-medium text-rose-700 hover:underline">Hapus tindak lanjut</button>
                        </form>
                    @else
                        <div class="rounded-xl border border-slate-200 p-3 text-sm">
                            <p class="font-medium text-slate-800">{{ $item->uraian }}</p>
                            <p class="text-xs text-slate-500">PJ: {{ $item->penanggung_jawab ?? '-' }} &middot; Tenggat: {{ $item->tenggat?->format('d/m/Y') ?? '-' }} &middot; Status: {{ $item->label_status }}</p>
                        </div>
                    @endif
                @empty
                    <p class="text-sm text-slate-500">Belum ada keputusan/tindak lanjut.</p>
                @endforelse
            </div>

            @if ($bisaKelola)
                <form method="POST" action="{{ route('rtm.tindak-lanjut.store', $rtm) }}" class="mt-4 grid gap-3 border-t border-slate-100 pt-4 sm:grid-cols-2">
                    @csrf
                    <div class="sm:col-span-2">
                        <label for="uraian" class="mb-1 block text-sm font-medium text-slate-700">Tambah Keputusan / Tindak Lanjut</label>
                        <textarea id="uraian" name="uraian" rows="2" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div>
                        <label for="penanggung_jawab" class="mb-1 block text-sm font-medium text-slate-700">Penanggung Jawab</label>
                        <input id="penanggung_jawab" name="penanggung_jawab" type="text" maxlength="150" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="tenggat" class="mb-1 block text-sm font-medium text-slate-700">Tenggat</label>
                            <input id="tenggat" name="tenggat" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                            <select id="status" name="status" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                @foreach (\App\Models\RtmTindakLanjut::STATUS as $nilai => $label)
                                    <option value="{{ $nilai }}">{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Tindak Lanjut</button>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
