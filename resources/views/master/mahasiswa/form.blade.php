@extends('layouts.app')

@section('judul', $mahasiswa->exists ? 'Ubah Mahasiswa' : 'Tambah Mahasiswa')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-6 flex items-start justify-between gap-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">
                    {{ $mahasiswa->exists ? 'Ubah Data Mahasiswa' : 'Tambah Data Mahasiswa' }}
                </h2>
                <p class="text-sm text-slate-500">NIM harus unik dan tidak boleh sama dengan mahasiswa lain.</p>
            </div>
            <a href="{{ route('mahasiswa.index') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali</a>
        </div>

        <form method="POST"
              action="{{ $mahasiswa->exists ? route('mahasiswa.update', $mahasiswa) : route('mahasiswa.store') }}"
              class="space-y-4">
            @csrf
            @if ($mahasiswa->exists)
                @method('PUT')
            @endif

            @include('master.partials.kesalahan-validasi')

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="nim" class="mb-1 block text-sm font-medium text-slate-700">NIM <span class="text-rose-600">*</span></label>
                    <input id="nim" name="nim" type="text" value="{{ old('nim', $mahasiswa->nim) }}" maxlength="20" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nim') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nama" class="mb-1 block text-sm font-medium text-slate-700">Nama Lengkap <span class="text-rose-600">*</span></label>
                    <input id="nama" name="nama" type="text" value="{{ old('nama', $mahasiswa->nama) }}" maxlength="100" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nama') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="prodi_id" class="mb-1 block text-sm font-medium text-slate-700">Program Studi <span class="text-rose-600">*</span></label>
                    <select id="prodi_id" name="prodi_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih program studi</option>
                        @foreach ($daftarProdi as $prodi)
                            <option value="{{ $prodi->id }}" @selected((int) old('prodi_id', $mahasiswa->prodi_id) === $prodi->id)>
                                {{ $prodi->jenjang }} - {{ $prodi->nama }}
                            </option>
                        @endforeach
                    </select>
                    @error('prodi_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="angkatan" class="mb-1 block text-sm font-medium text-slate-700">Angkatan <span class="text-rose-600">*</span></label>
                    <input id="angkatan" name="angkatan" type="number" value="{{ old('angkatan', $mahasiswa->angkatan) }}" min="2000" max="{{ date('Y') + 1 }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('angkatan') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="jenis_kelamin" class="mb-1 block text-sm font-medium text-slate-700">Jenis Kelamin <span class="text-rose-600">*</span></label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">Pilih jenis kelamin</option>
                        @foreach (\App\Models\Mahasiswa::JENIS_KELAMIN as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_kelamin', $mahasiswa->jenis_kelamin) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('jenis_kelamin') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tanggal_lahir" class="mb-1 block text-sm font-medium text-slate-700">Tanggal Lahir <span class="text-rose-600">*</span></label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date"
                           value="{{ old('tanggal_lahir', $mahasiswa->tanggal_lahir?->format('Y-m-d')) }}" required
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('tanggal_lahir') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="no_hp" class="mb-1 block text-sm font-medium text-slate-700">Nomor HP</label>
                    <input id="no_hp" name="no_hp" type="text" value="{{ old('no_hp', $mahasiswa->no_hp) }}" maxlength="20"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('no_hp') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $mahasiswa->email) }}" maxlength="100"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('email') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nik" class="mb-1 block text-sm font-medium text-slate-700">NIK (15 digit, untuk PDDIKTI)</label>
                    <input id="nik" name="nik" type="text" value="{{ old('nik', $mahasiswa->nik) }}" maxlength="32" inputmode="numeric"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nik') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="nisn" class="mb-1 block text-sm font-medium text-slate-700">NISN</label>
                    <input id="nisn" name="nisn" type="text" value="{{ old('nisn', $mahasiswa->nisn) }}" maxlength="20" inputmode="numeric"
                           class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                    @error('nisn') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2" maxlength="500"
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">{{ old('alamat', $mahasiswa->alamat) }}</textarea>
                    @error('alamat') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="status" class="mb-1 block text-sm font-medium text-slate-700">Status <span class="text-rose-600">*</span></label>
                    <select id="status" name="status" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        @foreach (\App\Models\Mahasiswa::STATUS as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('status', $mahasiswa->status ?? 'aktif') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('status') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="blok_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Blok Akademik (opsional)</label>
                    <select id="blok_akademik_id" name="blok_akademik_id"
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
                        <option value="">- Tidak memakai blok -</option>
                        @foreach (($daftarBlok ?? collect()) as $blok)
                            <option value="{{ $blok->id }}" @selected((int) old('blok_akademik_id', $mahasiswa->blok_akademik_id) === $blok->id)>
                                {{ $blok->nama }} ({{ $blok->tahunAkademik?->label }})
                            </option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Dipakai bila mode sistem blok aktif.</p>
                    @error('blok_akademik_id') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Simpan</button>
                <a href="{{ route('mahasiswa.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Batal</a>
            </div>
        </form>
    </div>

    @if ($mahasiswa->exists)
        <div class="mt-5 max-w-3xl space-y-5">
            @can('viewAkademik', $mahasiswa)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('khs.mahasiswa', $mahasiswa) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat KHS</a>
                    <a href="{{ route('transkrip.mahasiswa', $mahasiswa) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-100">Lihat Transkrip</a>
                </div>
            @endcan

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Riwayat Status</h3>
                    <p class="text-xs text-slate-500">Tercatat otomatis setiap status mahasiswa berubah.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Mulai</th>
                                <th class="px-4 py-2">Selesai</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2">Alasan</th>
                                <th class="px-4 py-2">Nomor SK</th>
                                <th class="px-4 py-2">Dicatat Oleh</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($riwayatStatus as $riwayat)
                                <tr>
                                    <td class="px-4 py-2 text-slate-600">{{ $riwayat->tanggal_mulai?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $riwayat->tanggal_selesai?->format('d/m/Y') ?? '-' }}</td>
                                    <td class="px-4 py-2 font-medium text-slate-800">{{ $riwayat->label_status }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $riwayat->alasan ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $riwayat->nomor_sk ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $riwayat->pengguna?->name ?? 'Sistem' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-6 text-center text-slate-500">Belum ada riwayat status.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Cuti Akademik</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Tahun Akademik</th>
                                <th class="px-4 py-2">Periode</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2">Alasan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($cutiAkademik as $cuti)
                                <tr>
                                    <td class="px-4 py-2 text-slate-600">{{ $cuti->tahunAkademik?->label ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $cuti->tanggal_mulai?->format('d/m/Y') }} s.d. {{ $cuti->tanggal_selesai?->format('d/m/Y') }}</td>
                                    <td class="px-4 py-2 font-medium text-slate-800">{{ $cuti->label_status }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $cuti->alasan }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-6 text-center text-slate-500">Belum ada pengajuan cuti akademik.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-200 px-5 py-4">
                    <h3 class="text-sm font-semibold text-slate-900">Rekap Presensi Semester Berjalan</h3>
                    <p class="text-xs text-slate-500">Ambang kehadiran minimal {{ rtrim(rtrim(number_format($rekapPresensi['ambang'], 2, ',', '.'), '0'), ',') }}%.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-4 py-2">Mata Kuliah</th>
                                <th class="px-4 py-2">Kelas</th>
                                <th class="px-2 py-2">H</th>
                                <th class="px-2 py-2">I</th>
                                <th class="px-2 py-2">S</th>
                                <th class="px-2 py-2">A</th>
                                <th class="px-3 py-2">Persentase</th>
                                <th class="px-4 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($rekapPresensi['baris'] as $baris)
                                @php $r = $baris['ringkasan']; @endphp
                                <tr>
                                    <td class="px-4 py-2">{{ $baris['kelas']->mataKuliah?->nama ?? '-' }}</td>
                                    <td class="px-4 py-2 text-slate-600">{{ $baris['kelas']->kode_kelas }}</td>
                                    <td class="px-2 py-2 text-slate-600">{{ $r['hadir'] }}</td>
                                    <td class="px-2 py-2 text-slate-600">{{ $r['izin'] }}</td>
                                    <td class="px-2 py-2 text-slate-600">{{ $r['sakit'] }}</td>
                                    <td class="px-2 py-2 text-slate-600">{{ $r['alfa'] }}</td>
                                    <td class="px-3 py-2 font-semibold text-slate-800">{{ $r['persentase'] === null ? '-' : rtrim(rtrim(number_format($r['persentase'], 2, ',', '.'), '0'), ',').'%' }}</td>
                                    <td class="px-4 py-2">
                                        <span @class([
                                            'rounded-full px-2.5 py-1 text-xs font-semibold',
                                            'bg-emerald-100 text-emerald-800' => $r['status'] === 'aman',
                                            'bg-amber-100 text-amber-800' => $r['status'] === 'peringatan',
                                            'bg-rose-100 text-rose-800' => $r['status'] === 'tidak_memenuhi',
                                        ])>{{ $labelStatusKehadiran($r['status']) }}</span>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="px-4 py-6 text-center text-slate-500">Belum ada kelas semester berjalan dengan KRS disetujui.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection
