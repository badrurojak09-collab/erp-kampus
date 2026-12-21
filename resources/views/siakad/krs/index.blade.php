@extends('layouts.app')

@section('judul', 'Kartu Rencana Studi')

@section('konten')
    <div class="space-y-5">
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-600">KRS {{ $tahunAkademik->label }}</p>
                    <h2 class="text-lg font-semibold text-slate-900">{{ $mahasiswa->nama }}</h2>
                    <p class="text-sm text-slate-500">
                        {{ $mahasiswa->nim }} &middot; {{ $mahasiswa->prodi?->nama }} &middot; Angkatan {{ $mahasiswa->angkatan }}
                        &middot; Dosen wali: {{ $mahasiswa->dosenWali?->nama ?? '-' }}
                    </p>
                </div>
                <div class="text-right">
                    <span class="rounded-full px-3 py-1 text-xs font-semibold
                        @class([
                            'bg-slate-100 text-slate-700' => $krs->status === 'draf',
                            'bg-amber-100 text-amber-800' => $krs->status === 'diajukan',
                            'bg-emerald-100 text-emerald-800' => $krs->status === 'disetujui',
                            'bg-rose-100 text-rose-800' => $krs->status === 'ditolak',
                        ])">
                        {{ $krs->label_status }}
                    </span>
                    <p class="mt-2 text-sm text-slate-600">
                        {{ $krs->total_sks }} / {{ $batasSks }} SKS
                        <span class="block text-xs text-slate-500">IPK: {{ $ipk === null ? '-' : number_format($ipk, 2, ',', '.') }}</span>
                    </p>
                </div>
            </div>

            @if ($blok)
                <div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                    <strong>{{ $blok->nama }}</strong> &middot; {{ $masaKrsTeks }}
                    <span class="block text-xs text-slate-500">Mode sistem blok: {{ \App\Services\BlokAkademikService::MODE[$modeBlok] ?? $modeBlok }}.</span>
                </div>
            @endif

            @if ($krs->status === 'ditolak' && $krs->alasan_penolakan)
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <strong>Alasan penolakan:</strong> {{ $krs->alasan_penolakan }}
                </div>
            @endif

            @if ($krs->status === 'disetujui')
                <div class="mt-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    KRS disetujui {{ $krs->disetujui_at?->locale('id')->translatedFormat('d F Y H:i') }}.
                </div>
            @endif

            @if ($diblokir && $krs->bisaDiubah())
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <strong>Pengajuan KRS diblokir.</strong> Anda memiliki tunggakan keuangan sebesar
                    Rp {{ number_format($tunggakan, 0, ',', '.') }}. Lunasi tagihan atau hubungi admin keuangan
                    untuk override blokir.
                </div>
            @endif

            @if ($mahasiswa->status !== 'aktif')
                <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                    <strong>Mahasiswa berstatus {{ $mahasiswa->label_status }}.</strong> Hanya mahasiswa aktif yang dapat mengisi KRS.
                </div>
            @endif

            @if (! $dalamMasaKrs && ! $adaOverride)
                <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    <strong>Di luar masa KRS.</strong> {{ $masaKrsTeks }}. KRS tidak dapat diubah atau diajukan.
                    Hubungi admin akademik bila perlu override.
                </div>
            @elseif (! $dalamMasaKrs && $adaOverride)
                <div class="mt-4 rounded-lg border border-sky-200 bg-sky-50 px-4 py-3 text-sm text-sky-800">
                    <strong>Override masa KRS aktif.</strong> Admin akademik membuka paksa masa KRS untuk Anda pada tahun akademik ini.
                </div>
            @endif
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h3 class="text-sm font-semibold text-slate-900">Kelas yang Diambil</h3>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Kode</th>
                            <th class="px-5 py-3">Mata Kuliah</th>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">SKS</th>
                            <th class="px-5 py-3">Jadwal</th>
                            <th class="px-5 py-3">Dosen</th>
                            <th class="px-5 py-3">Kehadiran</th>
                            @if ($bolehUbahKrs)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($krs->items as $item)
                            <tr>
                                <td class="px-5 py-3 font-medium text-slate-700">{{ $item->kelas?->mataKuliah?->kode }}</td>
                                <td class="px-5 py-3">{{ $item->kelas?->mataKuliah?->nama }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kelas?->kode_kelas }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->sks }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kelas?->jadwal }} &middot; {{ $item->kelas?->ruang }}</td>
                                <td class="px-5 py-3 text-slate-600">{{ $item->kelas?->dosen?->nama }}</td>
                                @php $hadirItem = $kehadiran[$item->kelas_id] ?? null; @endphp
                                <td class="px-5 py-3 text-slate-600">
                                    @if ($hadirItem === null || $hadirItem['persentase'] === null)
                                        -
                                    @else
                                        {{ rtrim(rtrim(number_format($hadirItem['persentase'], 2, ',', '.'), '0'), ',').'%' }}
                                        @if ($hadirItem['memenuhi'] === false)
                                            <span class="mt-1 block w-fit rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Belum memenuhi {{ rtrim(rtrim(number_format($ambangKehadiran, 2, ',', '.'), '0'), ',') }}%</span>
                                        @elseif ($hadirItem['memenuhi'] === true)
                                            <span class="mt-1 block w-fit rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Memenuhi syarat</span>
                                        @endif
                                    @endif
                                </td>
                                @if ($bolehUbahKrs)
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('krs.hapus', $item) }}"
                                              onsubmit="return confirm('Hapus {{ $item->kelas?->mataKuliah?->nama }} dari KRS?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-8 text-center text-slate-500">Belum ada kelas yang dipilih.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($bolehUbahKrs)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-4">
                    <p class="text-xs text-slate-500">Total {{ $krs->total_sks }} SKS. Batas maksimal {{ $batasSks }} SKS.</p>
                    <form method="POST" action="{{ route('krs.ajukan') }}"
                          onsubmit="return confirm('Ajukan KRS ini ke dosen wali? Setelah diajukan, KRS tidak dapat diubah.');">
                        @csrf
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700"
                                @disabled($krs->items->isEmpty() || $diblokir || ! $bolehUbahKrs)>
                            Ajukan KRS
                        </button>
                    </form>
                </div>
            @endif
        </div>

        @if ($bolehUbahKrs)
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Kelas Tersedia</h3>
                    <p class="text-xs text-slate-500">Hanya kelas prodi Anda pada tahun akademik aktif.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3">Kode</th>
                                <th class="px-5 py-3">Mata Kuliah</th>
                                <th class="px-5 py-3">Kelas</th>
                                <th class="px-5 py-3">SKS</th>
                                <th class="px-5 py-3">Jadwal</th>
                                <th class="px-5 py-3">Kuota</th>
                                <th class="px-5 py-3">Prasyarat</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($kelasTersedia as $kelas)
                                @php $penuh = $kelas->pendaftar_count >= $kelas->kapasitas; @endphp
                                <tr class="{{ $penuh ? 'bg-slate-50 text-slate-400' : '' }}">
                                    <td class="px-5 py-3 font-medium">{{ $kelas->mataKuliah?->kode }}</td>
                                    <td class="px-5 py-3">
                                        {{ $kelas->mataKuliah?->nama }}
                                        <span class="block text-xs">{{ $kelas->mataKuliah?->jenis === 'wajib' ? 'Wajib' : 'Pilihan' }}</span>
                                    </td>
                                    <td class="px-5 py-3">{{ $kelas->kode_kelas }}</td>
                                    <td class="px-5 py-3">{{ $kelas->mataKuliah?->sks }}</td>
                                    <td class="px-5 py-3">{{ $kelas->jadwal }}<span class="block text-xs">{{ $kelas->ruang }}</span></td>
                                    <td class="px-5 py-3">{{ $kelas->pendaftar_count }}/{{ $kelas->kapasitas }}</td>
                                    <td class="px-5 py-3 text-xs">
                                        {{ $kelas->mataKuliah?->prasyarat->pluck('kode')->join(', ') ?: '-' }}
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        <form method="POST" action="{{ route('krs.tambah') }}">
                                            @csrf
                                            <input type="hidden" name="kelas_id" value="{{ $kelas->id }}">
                                            <button type="submit"
                                                    class="rounded-lg border px-3 py-1.5 text-xs font-medium {{ $penuh ? 'cursor-not-allowed border-slate-200 text-slate-400' : 'border-indigo-200 text-indigo-700 hover:bg-indigo-50' }}"
                                                    @disabled($penuh)>
                                                {{ $penuh ? 'Penuh' : 'Tambah' }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-8 text-center text-slate-500">Tidak ada kelas tersedia.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
@endsection
