@extends('layouts.app')

@section('judul', 'Wisuda')

@section('konten')
    <div class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Periode Wisuda</h2>
                @if (auth()->user()->isMahasiswa())
                    <p class="text-sm text-slate-500">
                        @if ($lulusYudisium)
                            Status Anda: <span class="font-semibold text-emerald-700">Lulus yudisium</span> — dapat mendaftar wisuda.
                        @else
                            Pendaftaran wisuda hanya tersedia setelah Anda berstatus lulus yudisium.
                        @endif
                    </p>
                @endif
            </div>
            @can('create', \App\Models\Wisuda::class)
                <a href="{{ route('wisuda.create') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Periode</a>
            @endcan
        </div>

        @include('master.partials.kesalahan-validasi')

        <div class="grid gap-4 lg:grid-cols-2">
            @forelse ($daftar as $item)
                @php
                    $aktif = (int) $item->peserta_aktif_count;
                    $sisa = max(0, (int) $item->kuota - $aktif);
                    $peserta = $pesertaSaya->get($item->id);
                @endphp
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-slate-900">Wisuda {{ $item->tahun_wisuda }}</h3>
                            <p class="text-sm text-slate-500">
                                {{ $item->tanggal_wisuda?->locale('id')->translatedFormat('d F Y') ?? 'Tanggal belum ditentukan' }}
                                @if ($item->lokasi) &middot; {{ $item->lokasi }} @endif
                            </p>
                        </div>
                        <div class="text-right text-xs text-slate-600">
                            <p><strong class="text-slate-900">{{ $aktif }}</strong> / {{ $item->kuota }} peserta</p>
                            <p>Sisa kuota: {{ $sisa }}</p>
                            <p>Biaya: Rp {{ number_format((float) $item->biaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                    @if ($item->keterangan)
                        <p class="mt-3 text-sm text-slate-600">{{ $item->keterangan }}</p>
                    @endif

                    <div class="mt-4 flex flex-wrap gap-2">
                        <a href="{{ route('wisuda.show', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail Peserta</a>
                        @if ($bisaKelola)
                            <a href="{{ route('wisuda.edit', $item) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                            <form method="POST" action="{{ route('wisuda.destroy', $item) }}" onsubmit="return confirm('Hapus periode wisuda ini?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                            </form>
                        @endif
                    </div>

                    @if (auth()->user()->isMahasiswa() && $lulusYudisium)
                        <div class="mt-4 border-t border-slate-100 pt-4">
                            @if ($peserta && $peserta->status !== 'dibatalkan')
                                <p class="text-sm text-slate-700">
                                    Status pendaftaran Anda:
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">{{ $peserta->label_status }}</span>
                                    &middot; {{ $peserta->jumlah_tamu }} tamu
                                </p>
                                @if ($peserta->status !== 'hadir')
                                    <form method="POST" action="{{ route('wisuda.peserta.batalkan', $peserta) }}" class="mt-2">
                                        @csrf
                                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">Batalkan Pendaftaran</button>
                                    </form>
                                @endif
                            @elseif ($sisa > 0)
                                <form method="POST" action="{{ route('wisuda.daftar', $item) }}" class="flex flex-wrap items-end gap-2">
                                    @csrf
                                    <div>
                                        <label for="jumlah_tamu_{{ $item->id }}" class="mb-1 block text-xs font-medium text-slate-600">Jumlah Tamu</label>
                                        <input id="jumlah_tamu_{{ $item->id }}" name="jumlah_tamu" type="number" min="0" max="10" value="{{ old('jumlah_tamu', 2) }}" class="w-24 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <label for="catatan_{{ $item->id }}" class="mb-1 block text-xs font-medium text-slate-600">Catatan (opsional)</label>
                                        <input id="catatan_{{ $item->id }}" name="catatan" type="text" maxlength="1000" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                    </div>
                                    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Daftar Wisuda</button>
                                </form>
                            @else
                                <p class="text-sm text-rose-700">Kuota wisuda sudah penuh.</p>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 shadow-sm lg:col-span-2">
                    Belum ada periode wisuda.
                </div>
            @endforelse
        </div>
    </div>
@endsection
