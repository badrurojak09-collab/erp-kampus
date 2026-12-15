@extends('layouts.app')

@section('judul', 'Detail Pegawai')

@section('konten')
    @php $admin = auth()->user()->isAdminSdm(); @endphp

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('sdm.pegawai.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
            @if ($admin)
                <a href="{{ route('sdm.pegawai.edit', $pegawai) }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Ubah Data</a>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-lg font-semibold text-slate-900">{{ $pegawai->nama }}</h2>
            <p class="text-sm text-slate-500">{{ $pegawai->nip }} &middot; {{ $pegawai->dosen ? 'Dosen' : 'Tenaga Kependidikan' }} &middot; {{ $pegawai->label_status_kepegawaian }}</p>

            <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                <div><dt class="text-slate-500">Unit Kerja</dt><dd class="font-medium text-slate-800">{{ $pegawai->unitKerja?->nama ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Jabatan Utama</dt><dd class="font-medium text-slate-800">{{ $pegawai->jabatan?->nama ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Program Studi</dt><dd class="font-medium text-slate-800">{{ $pegawai->prodi?->nama ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Jenis Kelamin</dt><dd class="font-medium text-slate-800">{{ \App\Models\Pegawai::JENIS_KELAMIN[$pegawai->jenis_kelamin] ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Lahir</dt><dd class="font-medium text-slate-800">{{ $pegawai->tanggal_lahir?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Masuk</dt><dd class="font-medium text-slate-800">{{ $pegawai->tanggal_masuk?->format('d/m/Y') }}</dd></div>
                <div><dt class="text-slate-500">Telepon</dt><dd class="font-medium text-slate-800">{{ $pegawai->telepon ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Email</dt><dd class="font-medium text-slate-800">{{ $pegawai->email ?? '-' }}</dd></div>
                <div><dt class="text-slate-500">Atasan</dt><dd class="font-medium text-slate-800">{{ $pegawai->atasan?->nama ?? '-' }}</dd></div>
                <div class="sm:col-span-2 lg:col-span-3"><dt class="text-slate-500">Alamat</dt><dd class="font-medium text-slate-800">{{ $pegawai->alamat ?? '-' }}</dd></div>
            </dl>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Presensi Bulan Ini</h3>
                <div class="grid grid-cols-3 gap-2 text-center text-sm">
                    <div class="rounded-lg bg-emerald-50 p-3"><p class="text-lg font-semibold text-emerald-700">{{ $rekapPresensi['hadir'] }}</p><p class="text-xs text-slate-600">Hadir</p></div>
                    <div class="rounded-lg bg-amber-50 p-3"><p class="text-lg font-semibold text-amber-700">{{ $rekapPresensi['telat'] }}</p><p class="text-xs text-slate-600">Telat</p></div>
                    <div class="rounded-lg bg-rose-50 p-3"><p class="text-lg font-semibold text-rose-700">{{ $rekapPresensi['alfa'] }}</p><p class="text-xs text-slate-600">Alfa</p></div>
                </div>
                <p class="mt-2 text-xs text-slate-500">{{ $presensiBulan->count() }} hari tercatat. Saldo cuti {{ now()->year }}: {{ $saldoTahunIni ? $saldoTahunIni->sisa.' hari (awal '.$saldoTahunIni->saldo_awal.', terpakai '.$saldoTahunIni->terpakai.')' : 'belum diatur' }}.</p>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Honor Mengajar</h3>
                @if ($honor && $tahunAkademik)
                    <p class="text-xs text-slate-500">{{ $tahunAkademik->label }}</p>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between"><dt class="text-slate-600">Jumlah kelas</dt><dd>{{ $honor['jumlah_kelas'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-600">Total SKS</dt><dd>{{ $honor['total_sks'] }}</dd></div>
                        <div class="flex justify-between"><dt class="text-slate-600">Jam per semester</dt><dd>{{ number_format($honor['jam_semester'], 2, ',', '.') }} jam</dd></div>
                        <div class="flex justify-between font-semibold"><dt>Honor per bulan</dt><dd>Rp {{ number_format($honor['honor_bulanan'], 0, ',', '.') }}</dd></div>
                    </dl>
                @else
                    <p class="text-sm text-slate-500">Bukan dosen atau belum ada tahun akademik aktif.</p>
                @endif
            </div>
        </div>

        <div class="grid gap-4 lg:grid-cols-2">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Riwayat Jabatan</h3>
                <ul class="space-y-2 text-sm">
                    @forelse ($pegawai->riwayatJabatan as $item)
                        <li class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->jabatan?->nama }} &middot; {{ $item->unitKerja?->nama ?? '-' }}</p>
                                <p class="text-xs text-slate-500">{{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_selesai?->format('d/m/Y') ?? 'sekarang' }}</p>
                            </div>
                            @if ($admin)
                                <form method="POST" action="{{ route('sdm.riwayat-jabatan.destroy', $item) }}" onsubmit="return confirm('Hapus riwayat jabatan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-700 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada riwayat jabatan.</li>
                    @endforelse
                </ul>

                @if ($admin)
                    <form method="POST" action="{{ route('sdm.riwayat-jabatan.store', $pegawai) }}" class="mt-4 space-y-2 border-t border-slate-200 pt-3">
                        @csrf
                        <div class="grid gap-2 sm:grid-cols-2">
                            <select name="jabatan_id" required class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                <option value="">Pilih jabatan</option>
                                @foreach ($jabatan as $item)
                                    <option value="{{ $item->id }}">{{ $item->nama }}</option>
                                @endforeach
                            </select>
                            <select name="unit_kerja_id" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                <option value="">Unit kerja</option>
                                @foreach ($unitKerja as $item)
                                    <option value="{{ $item->id }}">{{ $item->nama }}</option>
                                @endforeach
                            </select>
                            <input type="date" name="tanggal_mulai" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                            <input type="date" name="tanggal_selesai" class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        </div>
                        <button type="submit" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Tambah Riwayat Jabatan</button>
                    </form>
                @endif
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <h3 class="mb-3 text-sm font-semibold text-slate-900">Riwayat Pendidikan</h3>
                <ul class="space-y-2 text-sm">
                    @forelse ($pegawai->riwayatPendidikan as $item)
                        <li class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2">
                            <div>
                                <p class="font-medium text-slate-800">{{ $item->jenjang }} {{ $item->jurusan }}</p>
                                <p class="text-xs text-slate-500">{{ $item->institusi }} &middot; Lulus {{ $item->tahun_lulus }}</p>
                            </div>
                            @if ($admin)
                                <form method="POST" action="{{ route('sdm.riwayat-pendidikan.destroy', $item) }}" onsubmit="return confirm('Hapus riwayat pendidikan ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs text-rose-700 hover:underline">Hapus</button>
                                </form>
                            @endif
                        </li>
                    @empty
                        <li class="text-slate-500">Belum ada riwayat pendidikan.</li>
                    @endforelse
                </ul>

                @if ($admin)
                    <form method="POST" action="{{ route('sdm.riwayat-pendidikan.store', $pegawai) }}" class="mt-4 space-y-2 border-t border-slate-200 pt-3">
                        @csrf
                        <div class="grid gap-2 sm:grid-cols-2">
                            <select name="jenjang" required class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm">
                                @foreach (\App\Models\RiwayatPendidikan::JENJANG as $jenjang)
                                    <option value="{{ $jenjang }}">{{ $jenjang }}</option>
                                @endforeach
                            </select>
                            <input type="text" name="jurusan" placeholder="Jurusan" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                            <input type="text" name="institusi" placeholder="Institusi" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                            <input type="number" name="tahun_lulus" placeholder="Tahun lulus" min="1950" max="2100" required class="rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                        </div>
                        <button type="submit" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-medium text-indigo-700 hover:bg-indigo-50">Tambah Riwayat Pendidikan</button>
                    </form>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4"><h3 class="text-sm font-semibold text-slate-900">Riwayat Pengajuan Cuti</h3></div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                        <tr><th class="px-5 py-2">Jenis</th><th class="px-5 py-2">Tanggal</th><th class="px-5 py-2">Hari</th><th class="px-5 py-2">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($pegawai->cuti as $item)
                            <tr>
                                <td class="px-5 py-2 text-slate-700">{{ $item->jenisCuti?->nama }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->tanggal_mulai?->format('d/m/Y') }} - {{ $item->tanggal_selesai?->format('d/m/Y') }}</td>
                                <td class="px-5 py-2 text-slate-600">{{ $item->jumlah_hari }}</td>
                                <td class="px-5 py-2"><a href="{{ route('sdm.cuti.show', $item) }}" class="text-indigo-700 hover:underline">{{ $item->label_status }}</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-5 py-6 text-center text-slate-500">Belum ada pengajuan cuti.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
