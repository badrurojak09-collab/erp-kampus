@extends('layouts.app')

@section('judul', 'Siklus PPEPP: '.$siklus->nama)

@section('konten')
    @php
        $tahapList = \App\Models\SpmiSiklus::TAHAP;
    @endphp

    <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-semibold text-slate-900">{{ $siklus->nama }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Periode {{ $siklus->periode }} &middot; {{ $siklus->tahunAkademik?->label ?? 'Tanpa tahun akademik' }} &middot;
                    {{ $siklus->tanggal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $siklus->tanggal_selesai?->format('d/m/Y') ?? '-' }}
                </p>
                @if ($siklus->keterangan)
                    <p class="mt-1 text-xs text-slate-500">{{ $siklus->keterangan }}</p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('spmi.siklus.pdf', $siklus) }}" target="_blank" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Cetak PDF</a>
                @if ($bisaKelola)
                    <a href="{{ route('spmi.siklus.edit', $siklus) }}" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Ubah</a>
                    <form method="POST" action="{{ route('spmi.siklus.destroy', $siklus) }}" onsubmit="return confirm('Hapus siklus PPEPP beserta sasarannya?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="mt-4">
            <div class="flex items-center justify-between text-xs text-slate-500">
                <span>Progres lima tahap PPEPP</span>
                <span class="font-semibold text-slate-700">{{ $siklus->persentase_progres }}%</span>
            </div>
            <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-2.5 rounded-full bg-indigo-600" style="width: {{ $siklus->persentase_progres }}%"></div>
            </div>
        </div>

        @if ($bisaKelola)
            <form method="POST" action="{{ route('spmi.siklus.status', $siklus) }}" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf
                @method('PUT')
                <div>
                    <label for="status" class="mb-1 block text-xs font-medium text-slate-500">Status Siklus</label>
                    <select id="status" name="status" class="w-44 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Models\SpmiSiklus::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected($siklus->status === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-sm font-medium text-white hover:bg-slate-700">Perbarui Status</button>
            </form>
        @endif
    </div>

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($tahapList as $kunci => $label)
            <a href="{{ route('spmi.siklus.show', ['siklus' => $siklus, 'tahap' => $kunci]) }}"
               class="rounded-xl px-4 py-2 text-sm font-medium {{ $tahap === $kunci ? 'bg-indigo-600 text-white shadow-sm' : 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-100' }}">
                {{ $loop->iteration }}. {{ $label }}
            </a>
        @endforeach
    </div>

    @include('master.partials.kesalahan-validasi')

    @if ($tahap === 'penetapan')
        @if ($bisaKelola)
            <div class="mb-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Tambah Sasaran Penetapan</h3>
                <form method="POST" action="{{ route('spmi.siklus.item.store', $siklus) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div class="lg:col-span-2">
                        <label for="standar_id" class="mb-1 block text-xs font-medium text-slate-600">Standar Mutu</label>
                        <select id="standar_id" name="standar_id" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih standar -</option>
                            @foreach ($standar as $item)
                                <option value="{{ $item->id }}" @selected((string) old('standar_id') === (string) $item->id)>{{ $item->kode }} - {{ $item->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="indikator_id" class="mb-1 block text-xs font-medium text-slate-600">Indikator (opsional)</label>
                        <select id="indikator_id" name="indikator_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Tanpa indikator -</option>
                            @foreach ($standar as $item)
                                @foreach ($item->indikator as $indikator)
                                    <option value="{{ $indikator->id }}" @selected((string) old('indikator_id') === (string) $indikator->id)>{{ $item->kode }}: {{ \Illuminate\Support\Str::limit($indikator->pernyataan, 60) }}</option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="target" class="mb-1 block text-xs font-medium text-slate-600">Target</label>
                        <input id="target" name="target" type="number" min="0" step="0.01" value="{{ old('target') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="satuan" class="mb-1 block text-xs font-medium text-slate-600">Satuan</label>
                        <input id="satuan" name="satuan" type="text" maxlength="30" value="{{ old('satuan', '%') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="pegawai_id" class="mb-1 block text-xs font-medium text-slate-600">Penanggung Jawab</label>
                        <select id="pegawai_id" name="pegawai_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih pegawai -</option>
                            @foreach ($pegawai as $orang)
                                <option value="{{ $orang->id }}" @selected((string) old('pegawai_id') === (string) $orang->id)>{{ $orang->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="unit_kerja_id" class="mb-1 block text-xs font-medium text-slate-600">Unit Kerja</label>
                        <select id="unit_kerja_id" name="unit_kerja_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            <option value="">- Pilih unit -</option>
                            @foreach ($unitKerja as $unit)
                                <option value="{{ $unit->id }}" @selected((string) old('unit_kerja_id') === (string) $unit->id)>{{ $unit->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="jadwal_mulai" class="mb-1 block text-xs font-medium text-slate-600">Jadwal Mulai</label>
                        <input id="jadwal_mulai" name="jadwal_mulai" type="date" value="{{ old('jadwal_mulai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="jadwal_selesai" class="mb-1 block text-xs font-medium text-slate-600">Jadwal Selesai</label>
                        <input id="jadwal_selesai" name="jadwal_selesai" type="date" value="{{ old('jadwal_selesai') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="lg:col-span-4">
                        <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tambah Sasaran</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="poles-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="tabel-kartu min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Standar &amp; Indikator</th>
                            <th class="px-5 py-3">Target</th>
                            <th class="px-5 py-3">Penanggung Jawab</th>
                            <th class="px-5 py-3">Jadwal</th>
                            @if ($bisaKelola)
                                <th class="px-5 py-3 text-right">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($siklus->items as $item)
                            <tr>
                                <td class="tabel-kartu-judul px-5 py-3">
                                    <p class="font-medium text-slate-800">{{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
                                    @if ($item->indikator)
                                        <p class="text-xs text-slate-500">{{ $item->indikator->pernyataan }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-slate-600" data-label="Target">{{ number_format((float) $item->target, 2, ',', '.') }} {{ $item->satuan }}</td>
                                <td class="px-5 py-3 text-slate-600" data-label="Penanggung Jawab">{{ $item->pegawai?->nama ?? '-' }}<br><span class="text-xs text-slate-500">{{ $item->unitKerja?->nama ?? '' }}</span></td>
                                <td class="px-5 py-3 text-xs text-slate-600" data-label="Jadwal">{{ $item->jadwal_mulai?->format('d/m/Y') ?? '-' }} s.d. {{ $item->jadwal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                @if ($bisaKelola)
                                    <td class="px-5 py-3 text-right" data-label="Aksi">
                                        <form method="POST" action="{{ route('spmi.siklus.item.destroy', [$siklus, $item]) }}" onsubmit="return confirm('Hapus sasaran ini dari siklus?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-300 px-3 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-50">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="{{ $bisaKelola ? 5 : 4 }}" class="px-5 py-8 text-center text-slate-500">Belum ada sasaran. Tambahkan sasaran pada tahap Penetapan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($tahap === 'pelaksanaan')
        <div class="space-y-4">
            @forelse ($siklus->items as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
                            @if ($item->indikator)<p class="text-xs text-slate-500">{{ $item->indikator->pernyataan }}</p>@endif
                        </div>
                        <div class="text-right">
                            <p class="text-xs text-slate-500">Capaian vs target</p>
                            <p class="text-lg font-bold {{ ($item->persentase_capaian ?? 0) >= 100 ? 'text-emerald-600' : 'text-amber-600' }}">
                                {{ $item->persentase_capaian !== null ? number_format($item->persentase_capaian, 1, ',', '.').'%' : '-' }}
                            </p>
                        </div>
                    </div>
                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('spmi.siklus.item.update', [$siklus, $item]) }}" enctype="multipart/form-data" class="grid gap-3 sm:grid-cols-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Realisasi ({{ $item->satuan }})</label>
                                <input name="realisasi" type="number" min="0" step="0.01" value="{{ old('realisasi', $item->realisasi !== null ? (float) $item->realisasi : '') }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Catatan Pelaksanaan</label>
                                <textarea name="catatan_pelaksanaan" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->catatan_pelaksanaan }}</textarea>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Lampiran (opsional)</label>
                                <input name="lampiran" type="file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                @if ($item->lampiran)
                                    <a href="{{ $item->url_lampiran }}" target="_blank" class="text-xs text-indigo-700 hover:underline">Lihat lampiran saat ini</a>
                                @endif
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pelaksanaan</button>
                            </div>
                        </form>
                    @else
                        <dl class="grid gap-2 text-sm sm:grid-cols-3">
                            <div><dt class="text-xs text-slate-500">Realisasi</dt><dd>{{ $item->realisasi !== null ? number_format((float) $item->realisasi, 2, ',', '.').' '.$item->satuan : '-' }}</dd></div>
                            <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Catatan</dt><dd>{{ $item->catatan_pelaksanaan ?: '-' }}</dd></div>
                        </dl>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada sasaran.</div>
            @endforelse
        </div>
    @endif

    @if ($tahap === 'evaluasi')
        <div class="space-y-4">
            @forelse ($siklus->items as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-slate-800">{{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
                    <p class="mb-3 text-xs text-slate-500">Target {{ number_format((float) $item->target, 2, ',', '.') }} {{ $item->satuan }} &middot; Realisasi {{ $item->realisasi !== null ? number_format((float) $item->realisasi, 2, ',', '.').' '.$item->satuan : '-' }}</p>
                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('spmi.siklus.item.update', [$siklus, $item]) }}" class="grid gap-3 sm:grid-cols-3">
                            @csrf
                            @method('PUT')
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Hasil Evaluasi</label>
                                <select name="tercapai" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="" @selected($item->tercapai === null)>Belum dievaluasi</option>
                                    <option value="1" @selected($item->tercapai === true)>Tercapai</option>
                                    <option value="0" @selected($item->tercapai === false)>Tidak Tercapai</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Analisis</label>
                                <textarea name="analisis_evaluasi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->analisis_evaluasi }}</textarea>
                            </div>
                            <div class="sm:col-span-3">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Rekomendasi</label>
                                <textarea name="rekomendasi_evaluasi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->rekomendasi_evaluasi }}</textarea>
                            </div>
                            <div>
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Evaluasi</button>
                            </div>
                        </form>
                    @else
                        <dl class="grid gap-2 text-sm sm:grid-cols-3">
                            <div><dt class="text-xs text-slate-500">Hasil</dt><dd>{{ $item->tercapai === null ? 'Belum dievaluasi' : ($item->tercapai ? 'Tercapai' : 'Tidak Tercapai') }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Analisis</dt><dd>{{ $item->analisis_evaluasi ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Rekomendasi</dt><dd>{{ $item->rekomendasi_evaluasi ?: '-' }}</dd></div>
                        </dl>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada sasaran.</div>
            @endforelse
        </div>
    @endif

    @if ($tahap === 'pengendalian')
        <div class="space-y-4">
            @forelse ($siklus->items as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
                            <p class="text-xs text-slate-500">Hasil evaluasi: {{ $item->tercapai === null ? 'Belum dievaluasi' : ($item->tercapai ? 'Tercapai' : 'Tidak Tercapai') }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-700">{{ $item->label_status_pengendalian }}</span>
                    </div>
                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('spmi.siklus.item.update', [$siklus, $item]) }}" class="grid gap-3 sm:grid-cols-2">
                            @csrf
                            @method('PUT')
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Tindakan Koreksi</label>
                                <textarea name="tindakan_koreksi" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->tindakan_koreksi }}</textarea>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs font-medium text-slate-600">Penanggung Jawab Pengendalian</label>
                                <select name="pengendalian_pegawai_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                    <option value="">- Pilih pegawai -</option>
                                    @foreach ($pegawai as $orang)
                                        <option value="{{ $orang->id }}" @selected((string) $item->pengendalian_pegawai_id === (string) $orang->id)>{{ $orang->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Tenggat</label>
                                    <input name="tenggat" type="date" value="{{ $item->tenggat?->toDateString() }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                                </div>
                                <div>
                                    <label class="mb-1 block text-xs font-medium text-slate-600">Status</label>
                                    <select name="status_pengendalian" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                                        @foreach (\App\Models\SpmiPpepItem::STATUS_PENGENDALIAN as $nilai => $label)
                                            <option value="{{ $nilai }}" @selected($item->status_pengendalian === $nilai)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Tindak Lanjut</label>
                                <textarea name="tindak_lanjut" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->tindak_lanjut }}</textarea>
                            </div>
                            <div>
                                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengendalian</button>
                            </div>
                        </form>
                        <form method="POST" action="{{ route('spmi.siklus.item.verifikasi', [$siklus, $item]) }}" class="mt-3 grid gap-2 border-t border-slate-100 pt-3 sm:grid-cols-3">
                            @csrf
                            <div class="sm:col-span-2">
                                <label class="mb-1 block text-xs font-medium text-slate-600">Verifikasi (catatan)</label>
                                <input name="verifikasi_catatan" type="text" value="{{ $item->verifikasi_catatan }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                            </div>
                            <div class="flex items-end">
                                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Verifikasi</button>
                            </div>
                            @if ($item->diverifikasi_at)
                                <p class="text-xs text-slate-500 sm:col-span-3">Diverifikasi {{ $item->diverifikasi_at->format('d/m/Y H:i') }} oleh {{ $item->diverifikasiOleh?->name ?? '-' }}.</p>
                            @endif
                        </form>
                    @else
                        <dl class="grid gap-2 text-sm sm:grid-cols-2">
                            <div><dt class="text-xs text-slate-500">Tindakan Koreksi</dt><dd>{{ $item->tindakan_koreksi ?: '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Penanggung Jawab</dt><dd>{{ $item->pengendalianPegawai?->nama ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tenggat</dt><dd>{{ $item->tenggat?->format('d/m/Y') ?? '-' }}</dd></div>
                            <div><dt class="text-xs text-slate-500">Tindak Lanjut</dt><dd>{{ $item->tindak_lanjut ?: '-' }}</dd></div>
                        </dl>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada sasaran.</div>
            @endforelse
        </div>
    @endif

    @if ($tahap === 'peningkatan')
        @if ($bisaKelola)
            <form method="POST" action="{{ route('spmi.siklus.peningkatan.tarik', $siklus) }}" class="mb-4 flex flex-wrap items-center gap-3 rounded-2xl border border-indigo-200 bg-indigo-50 p-4">
                @csrf
                <p class="flex-1 text-xs text-indigo-900">Tarik tindakan koreksi dan tindak lanjut dari tahap Pengendalian menjadi rencana peningkatan siklus berikutnya.</p>
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Tarik dari Pengendalian</button>
            </form>
        @endif
        <div class="space-y-4">
            @forelse ($siklus->items as $item)
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <p class="text-sm font-semibold text-slate-800">{{ $item->standar?->kode }} - {{ $item->standar?->nama }}</p>
                    <p class="mb-3 text-xs text-slate-500">Pengendalian: {{ $item->tindakan_koreksi ?: '-' }}</p>
                    @if ($bisaKelola)
                        <form method="POST" action="{{ route('spmi.siklus.item.update', [$siklus, $item]) }}" class="space-y-2">
                            @csrf
                            @method('PUT')
                            <label class="block text-xs font-medium text-slate-600">Rencana Peningkatan Siklus Berikutnya</label>
                            <textarea name="rencana_peningkatan" rows="3" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ $item->rencana_peningkatan }}</textarea>
                            <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Peningkatan</button>
                        </form>
                    @else
                        <p class="text-sm text-slate-700">{{ $item->rencana_peningkatan ?: '-' }}</p>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white p-8 text-center text-sm text-slate-500 shadow-sm">Belum ada sasaran.</div>
            @endforelse
        </div>
    @endif
@endsection
