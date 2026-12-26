@extends('layouts.app')

@section('judul', 'Pengaturan Sistem')

@section('konten')
    <div class="max-w-3xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <p class="mb-5 text-sm text-slate-500">
            Identitas institusi dipakai di kop surat, judul halaman, dan halaman cetak.
        </p>
        <p class="mb-5 text-sm">
            <a href="{{ route('galeri-cetak.index') }}" class="font-semibold text-indigo-700 hover:underline">Buka Galeri Cetak PDF</a>
        </p>

        <form method="POST" action="{{ route('pengaturan-sistem.update') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            @method('PUT')

            @include('master.partials.kesalahan-validasi')

            <div class="border-b border-slate-100 pb-5">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Tema Tampilan</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Pilih warna aksen. Latar krem hangat tetap sama di semua tema. Perubahan berlaku untuk seluruh halaman aplikasi dan landing page setelah disimpan.
                        </p>
                    </div>
                    <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                        Aktif: {{ $pilihanTema[$temaAktif]['label'] ?? $temaAktif }}
                    </span>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($pilihanTema as $kunci => $opsi)
                        <label class="block cursor-pointer">
                            <input type="radio" name="tema_aksen" value="{{ $kunci }}" class="peer sr-only"
                                   @checked(old('tema_aksen', $temaAktif) === $kunci)>
                            <span class="flex h-full flex-col gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:border-indigo-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:ring-2 peer-checked:ring-indigo-200 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-400 peer-focus-visible:ring-offset-2">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-semibold text-slate-900">{{ $opsi['label'] ?? $kunci }}</span>
                                    <span class="flex gap-1.5" aria-hidden="true">
                                        @foreach ($opsi['contoh'] ?? [] as $warna)
                                            <span class="h-6 w-6 rounded-full border border-black/10 shadow-inner" style="background-color: {{ $warna }}"></span>
                                        @endforeach
                                    </span>
                                </span>
                                <span class="text-xs leading-relaxed text-slate-600">{{ $opsi['deskripsi'] ?? '' }}</span>
                                <span class="mt-auto text-xs font-medium text-indigo-700">
                                    {{ $kunci === $temaAktif ? 'Sedang aktif' : 'Klik untuk memilih' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('tema_aksen')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="nama_institusi" class="mb-1 block text-sm font-medium text-slate-700">Nama Institusi</label>
                    <input id="nama_institusi" name="nama_institusi" type="text" maxlength="150" required value="{{ old('nama_institusi', $pengaturan->nama_institusi) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="jenis_perguruan_tinggi" class="mb-1 block text-sm font-medium text-slate-700">Jenis Perguruan Tinggi</label>
                    <select id="jenis_perguruan_tinggi" name="jenis_perguruan_tinggi" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($jenis as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('jenis_perguruan_tinggi', $pengaturan->jenis_perguruan_tinggi) === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="telepon" class="mb-1 block text-sm font-medium text-slate-700">Telepon</label>
                    <input id="telepon" name="telepon" type="text" maxlength="50" value="{{ old('telepon', $pengaturan->telepon) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="email" class="mb-1 block text-sm font-medium text-slate-700">Email</label>
                    <input id="email" name="email" type="email" maxlength="100" value="{{ old('email', $pengaturan->email) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="tahun_akademik_id" class="mb-1 block text-sm font-medium text-slate-700">Tahun Akademik Aktif</label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">- Tidak mengubah -</option>
                        @foreach ($daftarTahun as $tahun)
                            <option value="{{ $tahun->id }}" @selected((int) old('tahun_akademik_id', $tahunAktifId) === $tahun->id)>{{ $tahun->label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tahun akademik yang dipilih menjadi satu-satunya tahun akademik aktif.</p>
                </div>
                <div class="sm:col-span-2">
                    <label for="alamat" class="mb-1 block text-sm font-medium text-slate-700">Alamat</label>
                    <textarea id="alamat" name="alamat" rows="2" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">{{ old('alamat', $pengaturan->alamat) }}</textarea>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Logo (opsional)</h2>
                <div class="flex flex-wrap items-center gap-4">
                    @if ($pengaturan->logo_url)
                        <img src="{{ $pengaturan->logo_url }}" alt="Logo institusi" class="h-16 w-16 rounded-lg border border-slate-200 object-contain bg-white p-1">
                    @endif
                    <div class="min-w-0 flex-1">
                        <input id="logo" name="logo" type="file" accept=".jpg,.jpeg,.png" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Format JPG atau PNG, maksimal 1 MB. Disimpan di <code>public/uploads/sistem</code>.</p>
                    </div>
                    @if ($pengaturan->logo)
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="hapus_logo" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            Hapus logo
                        </label>
                    @endif
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">NIM dan Perpustakaan</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="format_nim" class="mb-1 block text-sm font-medium text-slate-700">Format NIM</label>
                        <input id="format_nim" name="format_nim" type="text" maxlength="50" required value="{{ old('format_nim', $pengaturan->format_nim) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                        <p class="mt-1 text-xs text-slate-500">Penanda: <code>{tahun}</code>, <code>{kode_prodi}</code>, <code>{urut}</code>. Contoh <code>{tahun}{kode_prodi}{urut}</code> menghasilkan <code>2026TI001</code>.</p>
                    </div>
                    <div>
                        <label for="denda_perpustakaan" class="mb-1 block text-sm font-medium text-slate-700">Default Tarif Denda Perpustakaan (Rp/hari)</label>
                        <input id="denda_perpustakaan" name="denda_perpustakaan" type="number" min="0" step="100" required value="{{ old('denda_perpustakaan', $pengaturan->denda_perpustakaan) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Dipakai saat pengaturan perpustakaan pertama kali dibuat. Tarif berjalan tetap diatur di menu Perpustakaan.</p>
                    </div>
                </div>
            </div>

            @php $bkdSistem = $bkdConfig ?? $pengaturan->bkdConfig(); @endphp
            <div id="bobot-bkd" class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Bobot SKS BKD</h2>
                <p class="mb-4 text-xs text-slate-500">
                    Default mengikuti PO BKD (Kepdirjendikti 12/E/KPT/2021): pembimbing utama 0,5 SKS, pembimbing pendamping 0,25 SKS, penguji sidang 0,25 SKS, dan tugas tambahan 3 SKS per semester. Nilai disimpan sebagai angka desimal dan dipakai di Lembar serta Rekap BKD.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="bkd_sks_pembimbing1" class="mb-1 block text-sm font-medium text-slate-700">SKS Pembimbing Utama per Mahasiswa</label>
                        <input id="bkd_sks_pembimbing1" name="bkd_sks_pembimbing1" type="number" min="0" max="99.99" step="0.01"
                               value="{{ old('bkd_sks_pembimbing1', number_format($bkdSistem['sks_pembimbing1'], 2, '.', '')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 0,50 SKS per mahasiswa per semester.</p>
                        @error('bkd_sks_pembimbing1') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bkd_sks_pembimbing2" class="mb-1 block text-sm font-medium text-slate-700">SKS Pembimbing Pendamping per Mahasiswa</label>
                        <input id="bkd_sks_pembimbing2" name="bkd_sks_pembimbing2" type="number" min="0" max="99.99" step="0.01"
                               value="{{ old('bkd_sks_pembimbing2', number_format($bkdSistem['sks_pembimbing2'], 2, '.', '')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 0,25 SKS per mahasiswa per semester.</p>
                        @error('bkd_sks_pembimbing2') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bkd_sks_penguji" class="mb-1 block text-sm font-medium text-slate-700">SKS Penguji Sidang per Mahasiswa</label>
                        <input id="bkd_sks_penguji" name="bkd_sks_penguji" type="number" min="0" max="99.99" step="0.01"
                               value="{{ old('bkd_sks_penguji', number_format($bkdSistem['sks_penguji'], 2, '.', '')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 0,25 SKS per mahasiswa per semester (sudah sidang).</p>
                        @error('bkd_sks_penguji') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="bkd_sks_tugas" class="mb-1 block text-sm font-medium text-slate-700">SKS Tugas Tambahan Struktural Aktif</label>
                        <input id="bkd_sks_tugas" name="bkd_sks_tugas" type="number" min="0" max="99.99" step="0.01"
                               value="{{ old('bkd_sks_tugas', number_format($bkdSistem['sks_tugas'], 2, '.', '')) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 3,00 SKS per jabatan struktural aktif per semester.</p>
                        @error('bkd_sks_tugas') <p class="mt-1 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-3 text-sm font-semibold text-slate-900">Kalender Akademik dan Cuti</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="pertemuan_per_semester" class="mb-1 block text-sm font-medium text-slate-700">Default Jumlah Pertemuan per Semester</label>
                        <input id="pertemuan_per_semester" name="pertemuan_per_semester" type="number" min="1" max="60" value="{{ old('pertemuan_per_semester', $pengaturan->pertemuan_per_semester ?? config('sdm.pertemuan_per_semester', 16)) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Dipakai bila tahun akademik tidak mengisi jumlah pertemuan sendiri. Rentang bulan mengikuti tanggal mulai dan selesai semester.</p>
                    </div>
                    <div>
                        <label for="cuti_melahirkan_maks_hari" class="mb-1 block text-sm font-medium text-slate-700">Batas Cuti Melahirkan (hari)</label>
                        <input id="cuti_melahirkan_maks_hari" name="cuti_melahirkan_maks_hari" type="number" min="30" max="365" value="{{ old('cuti_melahirkan_maks_hari', $pengaturan->cuti_melahirkan_maks_hari ?? 180) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 180 hari (6 bulan) mengikuti ketentuan cuti melahirkan dan dapat disesuaikan kebijakan kampus.</p>
                    </div>
                    <div>
                        <label for="kehadiran_minimal" class="mb-1 block text-sm font-medium text-slate-700">Kehadiran Minimal (%)</label>
                        <input id="kehadiran_minimal" name="kehadiran_minimal" type="number" step="0.01" min="0" max="100" value="{{ old('kehadiran_minimal', $pengaturan->kehadiran_minimal ?? 75) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 75%. Dipakai untuk menandai syarat ujian; dapat juga diubah admin akademik di menu Pengaturan Nilai.</p>
                    </div>
                    <div>
                        <label for="ambang_peringatan_absen" class="mb-1 block text-sm font-medium text-slate-700">Ambang Peringatan Absen (poin)</label>
                        <input id="ambang_peringatan_absen" name="ambang_peringatan_absen" type="number" min="0" max="100"
                               value="{{ old('ambang_peringatan_absen', $pengaturan->ambang_peringatan_absen ?? 10) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 10 poin di bawah kehadiran minimal. Mahasiswa dengan kehadiran di bawah ambang minimal tetapi masih dalam rentang ini diberi status Peringatan.</p>
                    </div>
                    <div>
                        <label for="ambang_kemiripan_tugas" class="mb-1 block text-sm font-medium text-slate-700">Ambang Kemiripan Tugas (%)</label>
                        <input id="ambang_kemiripan_tugas" name="ambang_kemiripan_tugas" type="number" min="0" max="100"
                               value="{{ old('ambang_kemiripan_tugas', $pengaturan->ambang_kemiripan_tugas ?? 25) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Default 25%. Hasil di atas ambang ditandai merah.</p>
                    </div>
                    <div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="tampilkan_kemiripan_mahasiswa" value="1"
                                   {{ old('tampilkan_kemiripan_mahasiswa', $pengaturan->tampilkan_kemiripan_mahasiswa ?? false) ? 'checked' : '' }}
                                   class="rounded border-slate-300 text-indigo-600">
                            Tampilkan hasil kemiripan ke mahasiswa
                        </label>
                        <p class="mt-1 text-xs text-slate-500">Default mati. Bila aktif, mahasiswa melihat persentase kemiripan miliknya sendiri.</p>
                    </div>
                    <div>
                        <label for="repositori_ukuran_maks_mb" class="mb-1 block text-sm font-medium text-slate-700">Ukuran Berkas Repositori Maks (MB)</label>
                        <input id="repositori_ukuran_maks_mb" name="repositori_ukuran_maks_mb" type="number" min="1" max="100"
                               value="{{ old('repositori_ukuran_maks_mb', $pengaturan->repositori_ukuran_maks_mb ?? 30) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700">
                            <input type="checkbox" name="repositori_publik_beranda" value="1"
                                   {{ old('repositori_publik_beranda', $pengaturan->repositori_publik_beranda ?? false) ? 'checked' : '' }}
                                   class="rounded border-slate-300 text-indigo-600">
                            Tampilkan repositori di beranda publik
                        </label>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 p-4">
                <h3 class="mb-3 text-sm font-semibold text-slate-800">OBE</h3>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label for="obe_ambang_ketercapaian" class="mb-1 block text-sm font-medium text-slate-700">Ambang Ketercapaian CPMK (%)</label>
                        <input id="obe_ambang_ketercapaian" name="obe_ambang_ketercapaian" type="number" min="0" max="100"
                               value="{{ old('obe_ambang_ketercapaian', $pengaturan->obe_ambang_ketercapaian ?? 60) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Tampilkan capaian ke mahasiswa</label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" name="obe_tampilkan_capaian_mahasiswa" value="1"
                                   {{ old('obe_tampilkan_capaian_mahasiswa', $pengaturan->obe_tampilkan_capaian_mahasiswa ?? false) ? 'checked' : '' }}>
                            Aktif
                        </label>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Batas nilai A (>=)</label>
                        <input name="obe_nilai_a_min" type="number" min="0" max="100" value="{{ old('obe_nilai_a_min', $pengaturan->obe_nilai_a_min ?? 85) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Batas nilai B (>=)</label>
                        <input name="obe_nilai_b_min" type="number" min="0" max="100" value="{{ old('obe_nilai_b_min', $pengaturan->obe_nilai_b_min ?? 75) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Batas nilai C (>=)</label>
                        <input name="obe_nilai_c_min" type="number" min="0" max="100" value="{{ old('obe_nilai_c_min', $pengaturan->obe_nilai_c_min ?? 60) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium text-slate-700">Batas nilai D (>=)</label>
                        <input name="obe_nilai_d_min" type="number" min="0" max="100" value="{{ old('obe_nilai_d_min', $pengaturan->obe_nilai_d_min ?? 50) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Sistem Blok</h2>
                <p class="mb-3 text-xs text-slate-500">
                    Mode blok memakai jadwal KRS per blok akademik untuk mahasiswa yang terdaftar di blok. Bila mahasiswa belum punya blok, sistem tetap memakai kalender proses akademik.
                </p>
                <div class="max-w-md">
                    <label for="mode_blok" class="mb-1 block text-sm font-medium text-slate-700">Mode Blok</label>
                    <select id="mode_blok" name="mode_blok" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach (\App\Services\BlokAkademikService::MODE as $nilai => $label)
                            <option value="{{ $nilai }}" @selected(old('mode_blok', $pengaturan->mode_blok ?? 'tidak') === $nilai)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Google Drive</h2>
                <p class="mb-3 text-xs text-slate-500">
                    Penyimpanan dokumen ke Google Drive milik pemilik. Kunci service account disimpan terenkripsi di database dan tidak pernah ditampilkan penuh.
                </p>

                <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                    <p><span class="font-medium text-slate-800">Status:</span> {{ $pengaturan->googleDriveTerisi() ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }}</p>
                    @if ($pengaturan->googleDriveTerisi())
                        <p class="mt-1"><span class="font-medium text-slate-800">Service account:</span> {{ $pengaturan->googleDriveEmail() ?? '-' }}</p>
                    @endif
                    <p class="mt-1"><span class="font-medium text-slate-800">Shared drive default:</span> <code>{{ config('google_drive.shared_drive_id') }}</code> (Erp Drive)</p>
                    <p class="mt-1"><span class="font-medium text-slate-800">Service account default:</span> <code>{{ config('google_drive.service_account_email') }}</code></p>
                    <p class="mt-1"><span class="font-medium text-slate-800">Scope:</span> <code>{{ config('google_drive.scope') }}</code></p>
                </div>

                <div class="grid gap-4">
                    <div>
                        <label for="google_drive_kredensial" class="mb-1 block text-sm font-medium text-slate-700">Kunci Service Account JSON</label>
                        <textarea id="google_drive_kredensial" name="google_drive_kredensial" rows="4" spellcheck="false"
                                  placeholder="{{ $pengaturan->googleDriveTerisi() ? 'Sudah tersimpan. Tempel JSON baru untuk mengganti kunci.' : 'Tempel isi JSON service account di sini' }}"
                                  class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-xs">{{ old('google_drive_kredensial') }}</textarea>
                        <p class="mt-1 text-xs text-slate-500">Kosongkan saat menyimpan agar kunci lama tetap dipakai. Kunci disimpan terenkripsi di database, di luar git.</p>
                    </div>
                    <div>
                        <label for="google_drive_shared_drive_id" class="mb-1 block text-sm font-medium text-slate-700">ID Shared Drive</label>
                        <input id="google_drive_shared_drive_id" name="google_drive_shared_drive_id" type="text" maxlength="100"
                               value="{{ old('google_drive_shared_drive_id', $pengaturan->googleDriveSharedDriveId()) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                    </div>
                    @if ($pengaturan->googleDriveTerisi())
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="hapus_google_drive" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                            Hapus konfigurasi Google Drive
                        </label>
                    @endif
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="unggahan_drive" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                               @checked(old('unggahan_drive', $pengaturan->unggahan_drive))>
                        Simpan unggahan ke Google Drive
                    </label>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">PDDIKTI Feeder</h2>
                <p class="mb-3 text-xs text-slate-500">
                    Kredensial Feeder diisi sendiri oleh tiap kampus. Password disimpan terenkripsi di database dan tidak ditampilkan ulang. Hanya super admin yang dapat mengubah bagian ini.
                </p>

                <div class="mb-3 rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs text-slate-600">
                    <p><span class="font-medium text-slate-800">Status:</span> {{ $pengaturan->feederTerisi() ? 'Terkonfigurasi' : 'Belum dikonfigurasi' }} &middot; {{ $pengaturan->feeder_aktif ? 'Aktif' : 'Nonaktif' }}</p>
                    @if ($pengaturan->feederTerisi())
                        <p class="mt-1"><span class="font-medium text-slate-800">Username:</span> {{ $pengaturan->feeder_username }}</p>
                        <p class="mt-1"><span class="font-medium text-slate-800">Password:</span> tersimpan terenkripsi</p>
                    @endif
                    <p class="mt-1"><span class="font-medium text-slate-800">Format endpoint (asumsi Feeder 3.x):</span> <code>{{ config('feeder.default_url') }}</code></p>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label for="feeder_url" class="mb-1 block text-sm font-medium text-slate-700">URL Endpoint Feeder</label>
                        <input id="feeder_url" name="feeder_url" type="text" maxlength="255" spellcheck="false"
                               placeholder="http://alamat-server:8082/ws/live2.php"
                               value="{{ old('feeder_url', $pengaturan->feeder_url) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 font-mono text-sm">
                        <p class="mt-1 text-xs text-slate-500">Bila hanya mengisi alamat host, aplikasi menambahkan <code>/ws/live2.php</code> otomatis.</p>
                    </div>
                    <div>
                        <label for="feeder_kode_pt" class="mb-1 block text-sm font-medium text-slate-700">Kode Perguruan Tinggi</label>
                        <input id="feeder_kode_pt" name="feeder_kode_pt" type="text" maxlength="30"
                               value="{{ old('feeder_kode_pt', $pengaturan->feeder_kode_pt) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="feeder_username" class="mb-1 block text-sm font-medium text-slate-700">Username Feeder</label>
                        <input id="feeder_username" name="feeder_username" type="text" maxlength="100" autocomplete="off"
                               value="{{ old('feeder_username', $pengaturan->feeder_username) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="feeder_password" class="mb-1 block text-sm font-medium text-slate-700">Password Feeder</label>
                        <input id="feeder_password" name="feeder_password" type="password" maxlength="500" autocomplete="new-password"
                               placeholder="{{ $pengaturan->feederPasswordTerisi() ? 'Sudah tersimpan. Isi hanya bila ingin mengganti password.' : 'Isi password Feeder' }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Kosongkan saat menyimpan agar password lama tetap dipakai.</p>
                        @if ($pengaturan->feederPasswordTerisi())
                            <label class="mt-2 flex items-center gap-2 text-sm text-slate-600">
                                <input type="checkbox" name="hapus_feeder_password" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600">
                                Hapus password Feeder
                            </label>
                        @endif
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="feeder_aktif" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600" @checked(old('feeder_aktif', $pengaturan->feeder_aktif))>
                            Aktifkan sinkronisasi PDDIKTI Feeder
                        </label>
                    </div>
                </div>
            </div>

            <div id="qris" class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Pembayaran QRIS Statis</h2>
                <p class="mb-4 text-xs text-slate-500">
                    QRIS statis milik kampus. Admin keuangan juga dapat mengubah bagian ini dari menu Pengaturan QRIS.
                </p>
                @include('keuangan.qris._form', ['qris' => $qris])
            </div>

            <div id="templat-dokumen" class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Templat Dokumen PDF dan Cetak</h2>
                <p class="mb-4 text-xs text-slate-500">
                    Pilihan ini dipakai di semua surat, laporan, kuitansi, dan invoice. Font dan warna bersifat lokal, tanpa CDN.
                </p>

                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Templat Surat dan Laporan</p>
                <div class="mb-4 grid gap-3 sm:grid-cols-3">
                    @foreach ($pilihanTemplatSurat as $kunci => $opsi)
                        <label class="block cursor-pointer">
                            <input type="radio" name="templat_surat" value="{{ $kunci }}" class="peer sr-only"
                                   @checked(old('templat_surat', $dokumenConfig['templat_surat']) === $kunci)>
                            <span class="flex h-full flex-col gap-2 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:border-indigo-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:ring-2 peer-checked:ring-indigo-200">
                                <span class="text-sm font-semibold text-slate-900">{{ $opsi['label'] ?? $kunci }}</span>
                                <span class="text-xs leading-relaxed text-slate-600">{{ $opsi['deskripsi'] ?? '' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('templat_surat')
                    <p class="mb-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror

                <p class="mb-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Templat Kuitansi dan Invoice</p>
                <div class="mb-4 grid gap-3 sm:grid-cols-3">
                    @foreach ($pilihanTemplatKeuangan as $kunci => $opsi)
                        <label class="block cursor-pointer">
                            <input type="radio" name="templat_keuangan" value="{{ $kunci }}" class="peer sr-only"
                                   @checked(old('templat_keuangan', $dokumenConfig['templat_keuangan']) === $kunci)>
                            <span class="flex h-full flex-col gap-2 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:border-indigo-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:ring-2 peer-checked:ring-indigo-200">
                                <span class="text-sm font-semibold text-slate-900">{{ $opsi['label'] ?? $kunci }}</span>
                                <span class="text-xs leading-relaxed text-slate-600">{{ $opsi['deskripsi'] ?? '' }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('templat_keuangan')
                    <p class="mb-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="dokumen_warna_aksen" class="mb-1 block text-sm font-medium text-slate-700">Warna Aksen Dokumen</label>
                        <select id="dokumen_warna_aksen" name="dokumen_warna_aksen" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
                            @foreach ($pilihanAksenDokumen as $kunci => $opsi)
                                <option value="{{ $kunci }}" @selected(old('dokumen_warna_aksen', $dokumenConfig['aksen']) === $kunci)>{{ $opsi['label'] ?? $kunci }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-xs text-slate-500">Warna tetap cetak rapi di kertas putih.</p>
                    </div>
                    <div>
                        <label for="dokumen_footer" class="mb-1 block text-sm font-medium text-slate-700">Teks Footer Dokumen (opsional)</label>
                        <input id="dokumen_footer" name="dokumen_footer" type="text" maxlength="300"
                               value="{{ old('dokumen_footer', $pengaturan->dokumenConfig()['footer'] === config('dokumen.footer_bawaan') ? '' : $pengaturan->dokumenConfig()['footer']) }}"
                               placeholder="Contoh: Jl. Pendidikan No. 1, Bandung · Telp. 022-000000"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Dikosongkan untuk memakai teks bawaan.</p>
                        @error('dokumen_footer')
                            <p class="mt-1 text-sm text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="flex items-center gap-2 text-sm text-slate-600">
                            <input type="checkbox" name="dokumen_tampilkan_logo" value="1" class="h-4 w-4 rounded border-slate-300 text-indigo-600"
                                   @checked(old('dokumen_tampilkan_logo', $dokumenConfig['tampilkan_logo']))>
                            Tampilkan logo institusi di kop dokumen
                        </label>
                    </div>
                </div>
                @error('dokumen_warna_aksen')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            @php $perpusSistem = $pengaturan->perpustakaanConfig(); @endphp
            <div id="perpustakaan" class="border-t border-slate-100 pt-4">
                <h2 class="mb-1 text-sm font-semibold text-slate-900">Pengaturan Perpustakaan</h2>
                <p class="mb-4 text-xs text-slate-500">
                    Identitas perpustakaan dan aturan default sirkulasi, perpanjangan, denda, serta pemblokiran otomatis anggota. Perubahan ikut disinkronkan ke menu Perpustakaan.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="nama_perpustakaan" class="mb-1 block text-sm font-medium text-slate-700">Nama Perpustakaan</label>
                        <input id="nama_perpustakaan" name="nama_perpustakaan" type="text" maxlength="150"
                               value="{{ old('nama_perpustakaan', $perpusSistem['nama_perpustakaan']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="nama_kepala_pustakawan" class="mb-1 block text-sm font-medium text-slate-700">Nama Kepala Pustakawan</label>
                        <input id="nama_kepala_pustakawan" name="nama_kepala_pustakawan" type="text" maxlength="150"
                               value="{{ old('nama_kepala_pustakawan', $perpusSistem['nama_kepala_pustakawan']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="lama_pinjam_default" class="mb-1 block text-sm font-medium text-slate-700">Lama Pinjam Default (hari)</label>
                        <input id="lama_pinjam_default" name="lama_pinjam_default" type="number" min="1" max="365"
                               value="{{ old('lama_pinjam_default', $perpusSistem['lama_pinjam_default']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="maks_eksemplar_per_anggota" class="mb-1 block text-sm font-medium text-slate-700">Maksimal Eksemplar per Anggota</label>
                        <input id="maks_eksemplar_per_anggota" name="maks_eksemplar_per_anggota" type="number" min="1" max="50"
                               value="{{ old('maks_eksemplar_per_anggota', $perpusSistem['maks_eksemplar_per_anggota']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="maks_perpanjangan_perpustakaan" class="mb-1 block text-sm font-medium text-slate-700">Batas Perpanjangan (kali)</label>
                        <input id="maks_perpanjangan_perpustakaan" name="maks_perpanjangan_perpustakaan" type="number" min="0" max="20"
                               value="{{ old('maks_perpanjangan_perpustakaan', $perpusSistem['maks_perpanjangan_perpustakaan']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="denda_maksimal_perpustakaan" class="mb-1 block text-sm font-medium text-slate-700">Denda Maksimal per Pinjaman (Rp)</label>
                        <input id="denda_maksimal_perpustakaan" name="denda_maksimal_perpustakaan" type="number" min="0" step="100"
                               value="{{ old('denda_maksimal_perpustakaan', $perpusSistem['denda_maksimal_perpustakaan']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="blokir_denda_melebihi" class="mb-1 block text-sm font-medium text-slate-700">Blokir bila Denda Belum Lunas &gt; (Rp)</label>
                        <input id="blokir_denda_melebihi" name="blokir_denda_melebihi" type="number" min="0" step="100"
                               value="{{ old('blokir_denda_melebihi', $perpusSistem['blokir_denda_melebihi']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label for="blokir_terlambat_hari" class="mb-1 block text-sm font-medium text-slate-700">Blokir bila Terlambat &gt; (hari)</label>
                        <input id="blokir_terlambat_hari" name="blokir_terlambat_hari" type="number" min="0" max="365"
                               value="{{ old('blokir_terlambat_hari', $perpusSistem['blokir_terlambat_hari']) }}"
                               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    </div>
                </div>
            </div>

            <div class="border-t border-slate-100 pt-5">
                <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900">Tema Tampilan Dashboard</h2>
                        <p class="mt-1 text-xs text-slate-500">
                            Pilih gaya tampilan dashboard. Standar adalah tampilan biasa tanpa efek kaca.
                        </p>
                    </div>
                    <span class="rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">
                        Aktif: {{ $pilihanTemaDasbor[$temaDasborAktif]['label'] ?? $temaDasborAktif }}
                    </span>
                </div>
                <div class="grid gap-3 sm:grid-cols-3">
                    @foreach ($pilihanTemaDasbor as $kunci => $opsi)
                        <label class="block cursor-pointer">
                            <input type="radio" name="tema_dasbor" value="{{ $kunci }}" class="peer sr-only"
                                   @checked(old('tema_dasbor', $temaDasborAktif) === $kunci)>
                            <span class="flex h-full flex-col gap-2 rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:border-indigo-300 peer-checked:border-indigo-600 peer-checked:bg-indigo-50 peer-checked:ring-2 peer-checked:ring-indigo-200 peer-focus-visible:ring-2 peer-focus-visible:ring-indigo-400 peer-focus-visible:ring-offset-2">
                                <span class="text-sm font-semibold text-slate-900">{{ $opsi['label'] }}</span>
                                <span class="text-xs leading-relaxed text-slate-600">{{ $opsi['deskripsi'] }}</span>
                                <span class="mt-auto text-xs font-medium text-indigo-700">
                                    {{ $kunci === $temaDasborAktif ? 'Sedang aktif' : 'Klik untuk memilih' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('tema_dasbor')
                    <p class="mt-2 text-sm text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex justify-end pt-2">
                <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Simpan Pengaturan</button>
            </div>
        </form>

        <div class="mt-5 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
            <form method="POST" action="{{ route('pengaturan-sistem.google-drive.tes') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Tes Koneksi Google Drive</button>
            </form>
            <form method="POST" action="{{ route('pengaturan-sistem.google-drive.sinkron') }}" onsubmit="return confirm('Unggah dokumen lama yang belum ada di Google Drive?');">
                @csrf
                <button type="submit" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Sinkronkan Dokumen ke Google Drive</button>
            </form>
            <form method="POST" action="{{ route('pengaturan-sistem.feeder.tes') }}">
                @csrf
                <button type="submit" class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-700 hover:bg-indigo-100">Tes Koneksi Feeder</button>
            </form>
            <a href="{{ route('feeder.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100">Buka Sinkron PDDIKTI</a>
        </div>
    </div>
@endsection
