@extends('layouts.app')

@section('judul', 'Sinkron PDDIKTI')

@section('konten')
    @if ($alasanBelumSiap)
        <div role="alert" class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            {{ $alasanBelumSiap }}
            <a href="{{ route('pengaturan-sistem.edit') }}" class="font-semibold underline">Buka Pengaturan Sistem</a>
        </div>
    @endif

    @if (($jumlahTemuan ?? 0) > 0)
        <div role="alert" class="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <span>
                Pemeriksaan data menemukan <strong>{{ $jumlahTemuan }}</strong> temuan. Sinkron tetap dapat dijalankan, tetapi data yang belum lengkap bisa ditolak Feeder.
            </span>
            <a href="{{ route('feeder.preflight') }}" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Lihat Pemeriksaan Data</a>
        </div>
    @endif

    @if (! empty($siapSinkronPengakuan['ada']))
        <div class="mb-5 rounded-xl border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-900">
            <strong>Siap sinkron (nilai pengakuan):</strong>
            {{ $siapSinkronPengakuan['mbkm'] }} konversi MBKM dan {{ $siapSinkronPengakuan['rpl'] }} mata kuliah RPL sudah disahkan.
            Nilai ini masuk ke KHS/transkrip. Pengiriman khusus MBKM/RPL belum tersedia di Feeder.
        </div>
    @endif

    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Sinkron PDDIKTI Feeder</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Kirim data ke Feeder dengan akun kampus Anda. Maksimal {{ $chunk }} data per modul per klik.
                    Bila data lebih banyak, gunakan tombol <span class="font-medium text-slate-700">Lanjutkan Sinkron</span>.
                </p>
            </div>
            <div class="text-xs text-slate-600">
                <p><span class="font-medium text-slate-800">Endpoint:</span> <code>{{ $pengaturan->feeder_url ?: '-' }}</code></p>
                <p><span class="font-medium text-slate-800">Kode PT:</span> {{ $pengaturan->feeder_kode_pt ?: '-' }} &middot; <span class="font-medium text-slate-800">Status:</span> {{ $pengaturan->feeder_aktif ? 'Aktif' : 'Nonaktif' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('feeder.sinkron') }}" class="mt-4 space-y-4"
              onsubmit="return confirm('Sinkronkan modul yang dipilih ke PDDIKTI Feeder sekarang?');">
            @csrf
            <div>
                <p class="mb-2 text-sm font-medium text-slate-700">Pilih modul yang dikirim</p>
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($modulTersedia as $kunci => $opsi)
                        <label class="flex items-start gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                            <input type="checkbox" name="modul[]" value="{{ $kunci }}" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600"
                                   @checked(in_array($kunci, old('modul', array_keys($modulTersedia)), true))>
                            <span>
                                <span class="block font-medium text-slate-800">{{ $opsi['label'] ?? $kunci }}</span>
                                <span class="block text-xs text-slate-500">{{ $opsi['keterangan'] ?? '' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('modul')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Sinkron Sekarang
                </button>
                <a href="{{ route('feeder.preflight') }}" class="rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-100">
                    Pemeriksaan Data
                </a>
                <a href="{{ route('pmb.laporan.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">
                    Laporan CSV PDDikti (fallback)
                </a>
            </div>
        </form>

        @if (is_array($lanjut) && ! empty($lanjut['modul']))
            <form method="POST" action="{{ route('feeder.sinkron') }}" class="mt-3 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                @csrf
                <input type="hidden" name="lanjut" value="1">
                @foreach ($lanjut['modul'] as $modulLanjut)
                    <input type="hidden" name="modul[]" value="{{ $modulLanjut }}">
                @endforeach
                <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">
                    Lanjutkan Sinkron
                </button>
                <span class="text-xs text-slate-500">
                    Melanjutkan modul: {{ collect($lanjut['modul'])->map(fn ($m) => config('feeder.modul.'.$m.'.label', $m))->implode(', ') }}
                </span>
            </form>
        @endif
    </div>

    <div class="mb-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($modulTersedia as $kunci => $opsi)
            @php($log = $terakhir[$kunci] ?? null)
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                <p class="text-sm font-semibold text-slate-900">{{ $opsi['label'] ?? $kunci }}</p>
                <p class="mt-1 text-xs text-slate-500">
                    Terakhir sinkron:
                    {{ $log?->selesai_at?->format('d/m/Y H:i') ?? 'belum pernah' }}
                </p>
                @if ($log)
                    <p class="mt-1 text-xs text-slate-600">
                        <span class="font-medium text-emerald-700">{{ $log->jumlah_sukses }} berhasil</span> &middot;
                        <span class="font-medium text-rose-700">{{ $log->jumlah_gagal }} gagal</span>
                    </p>
                @endif
            </div>
        @endforeach
    </div>

    <div class="mb-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 bg-slate-50 px-5 py-3">
            <h2 class="text-sm font-semibold text-slate-900">Riwayat Sinkronisasi</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-white text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Modul</th>
                        <th class="px-5 py-3">Sukses</th>
                        <th class="px-5 py-3">Gagal</th>
                        <th class="px-5 py-3">Ringkasan dan Error</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($riwayat as $log)
                        <tr class="align-top hover:bg-slate-50">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $log->selesai_at?->format('d/m/Y H:i') ?? '-' }}</td>
                            <td class="px-5 py-3 font-medium text-slate-800">{{ $log->label_modul }}</td>
                            <td class="px-5 py-3 text-emerald-700">{{ $log->jumlah_sukses }}</td>
                            <td class="px-5 py-3 text-rose-700">{{ $log->jumlah_gagal }}</td>
                            <td class="px-5 py-3 text-slate-600">
                                <p>{{ $log->ringkasan }}</p>
                                @if (! empty($log->daftar_error))
                                    <ul class="mt-2 list-inside list-disc space-y-1 text-xs text-rose-700">
                                        @foreach ($log->daftar_error as $galat)
                                            <li>
                                                <span class="font-medium">{{ $galat['data'] ?? '-' }}:</span>
                                                {{ $galat['pesan'] ?? '-' }}
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Belum ada riwayat sinkronisasi.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <h2 class="text-base font-semibold text-slate-900">Mapping ID Feeder</h2>
        <p class="mt-1 text-xs text-slate-500">
            ID Feeder terisi otomatis saat sinkron pertama lewat pencocokan kode prodi, NIM, NIDN, dan kode mata kuliah.
            Bila tidak cocok, isi atau ubah ID di sini secara manual.
        </p>

        <div class="mt-3 flex flex-wrap gap-2">
            @foreach (\App\Services\Feeder\FeederSyncService::JENIS_MAPPING as $jenis)
                <a href="{{ route('feeder.index', ['data' => $jenis]) }}"
                   class="rounded-lg px-3 py-1.5 text-xs font-medium {{ $jenisMapping === $jenis ? 'bg-indigo-600 text-white' : 'border border-slate-300 text-slate-700 hover:bg-slate-100' }}">
                    {{ $jenis === 'mata_kuliah' ? 'Mata Kuliah' : ($jenis === 'tahun_akademik' ? 'Tahun Akademik' : ucfirst($jenis)) }}
                </a>
            @endforeach
        </div>

        <form method="POST" action="{{ route('feeder.mapping') }}" class="mt-4">
            @csrf
            @method('PUT')
            <input type="hidden" name="jenis" value="{{ $jenisMapping }}">

            <div class="overflow-x-auto rounded-xl border border-slate-200">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-4 py-2.5">Data</th>
                            <th class="px-4 py-2.5">Keterangan</th>
                            <th class="px-4 py-2.5">ID Feeder</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($daftarMapping as $baris)
                            <tr class="hover:bg-slate-50">
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $baris['label'] }}</td>
                                <td class="px-4 py-2.5 text-slate-600">{{ $baris['keterangan'] }}</td>
                                <td class="px-4 py-2.5">
                                    <input type="text" name="feeder_id[{{ $baris['id'] }}]" value="{{ $baris['feeder_id'] }}"
                                           maxlength="100" placeholder="kosong"
                                           class="w-full min-w-[10rem] rounded-lg border border-slate-300 px-2.5 py-1.5 font-mono text-xs">
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-4 py-6 text-center text-slate-500">Belum ada data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3 flex flex-wrap items-center justify-between gap-3">
                <div>{{ $daftarMapping->links() }}</div>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                    Simpan Mapping
                </button>
            </div>
        </form>
    </div>
@endsection
