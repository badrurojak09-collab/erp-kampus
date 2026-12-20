<?php

namespace Tests\Feature\Siakad;

use App\Models\Absensi;
use App\Models\BatasNilai;
use App\Models\CutiAkademik;
use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\Nilai;
use App\Models\PengaturanSistem;
use App\Models\Prodi;
use App\Models\RevisiNilai;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Services\PenilaianService;
use App\Services\RekapPresensiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class Batch10SiakadTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private Kelas $kelas;

    private User $akunMahasiswa;

    private User $akunDosen;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->dosen = $this->buatDosen($this->prodi);
        $this->mahasiswa = $this->buatMahasiswa($this->prodi);
        $this->kelas = $this->buatKelas($this->buatMataKuliah($this->prodi), $this->tahun, $this->dosen);
        $this->akunMahasiswa = $this->akunUntukMahasiswa($this->mahasiswa);
        $this->akunDosen = $this->akunUntukDosen($this->dosen);
        $this->admin = $this->pengguna('admin_akademik');
    }

    private function kunciMasaKrs(): void
    {
        $this->tahun->update([
            'krs_mulai_at' => now()->subDays(10),
            'krs_selesai_at' => now()->subDay(),
        ]);
    }

    /**
     * @return array<string, array<int, float>>
     */
    private function payloadNilai(float $nilai): array
    {
        $payload = [];

        foreach ($this->kelas->komponenNilai()->pluck('id') as $komponenId) {
            $payload['nilai'][$komponenId][$this->mahasiswa->id] = $nilai;
        }

        return $payload;
    }

    public function test_krs_ditolak_di_luar_masa_krs_dengan_pesan_jelas(): void
    {
        $this->kunciMasaKrs();

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.tambah'), ['kelas_id' => $this->kelas->id])
            ->assertSessionHasErrors('krs');

        $this->assertDatabaseMissing('krs_item', ['kelas_id' => $this->kelas->id]);

        $this->actingAs($this->akunMahasiswa)
            ->get(route('krs.index'))
            ->assertOk()
            ->assertSee('Di luar masa KRS');
    }

    public function test_admin_override_masa_krs_dicatat_di_log_lalu_mahasiswa_bisa_menambah(): void
    {
        $this->kunciMasaKrs();
        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'draf',
        ]);

        $this->actingAs($this->admin)
            ->post(route('pemantauan-krs.override-krs', $krs), ['alasan' => 'Keterlambatan administrasi pembayaran'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('override_proses_akademik', [
            'jenis' => 'krs',
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'user_id' => $this->admin->id,
            'alasan' => 'Keterlambatan administrasi pembayaran',
        ]);

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.tambah'), ['kelas_id' => $this->kelas->id])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('krs_item', ['kelas_id' => $this->kelas->id]);

        $this->actingAs($this->admin)
            ->get(route('tahun-akademik.edit', $this->tahun))
            ->assertOk()
            ->assertSee('Kalender Proses Akademik')
            ->assertSee('Masa KRS');
    }

    public function test_mahasiswa_cuti_tidak_dapat_menambah_atau_mengajukan_krs(): void
    {
        $this->mahasiswa->update(['status' => 'cuti']);

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.tambah'), ['kelas_id' => $this->kelas->id])
            ->assertSessionHasErrors('krs');

        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.ajukan'))
            ->assertSessionHasErrors('krs');

        $this->assertDatabaseMissing('krs_item', ['kelas_id' => $this->kelas->id]);
    }

    public function test_cuti_akademik_alur_penuh_riwayat_status_dan_krs_ditolak_saat_cuti(): void
    {
        $this->actingAs($this->akunMahasiswa)
            ->get(route('cuti-akademik.create'))
            ->assertOk();

        $this->actingAs($this->akunMahasiswa)
            ->post(route('cuti-akademik.store'), [
                'tahun_akademik_id' => $this->tahun->id,
                'tanggal_mulai' => '2026-09-01',
                'tanggal_selesai' => '2027-01-31',
                'alasan' => 'Cuti akademik karena alasan kesehatan',
                'nomor_sk' => 'SK/010/CUTI/2026',
            ])
            ->assertRedirect(route('cuti-akademik.index'));

        $cuti = CutiAkademik::firstOrFail();
        $this->assertSame('diajukan', $cuti->status);
        $this->assertSame($this->mahasiswa->id, $cuti->mahasiswa_id);

        $this->actingAs($this->admin)
            ->post(route('cuti-akademik.setujui', $cuti))
            ->assertSessionHasNoErrors();

        $this->assertSame('cuti', $this->mahasiswa->fresh()->status);
        $this->assertSame('disetujui', $cuti->fresh()->status);
        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'status' => 'cuti',
            'nomor_sk' => 'SK/010/CUTI/2026',
        ]);

        // KRS ditolak selama berstatus cuti.
        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.tambah'), ['kelas_id' => $this->kelas->id])
            ->assertSessionHasErrors('krs');
        $this->assertDatabaseMissing('krs_item', ['kelas_id' => $this->kelas->id]);

        $this->actingAs($this->admin)
            ->post(route('cuti-akademik.aktif-kembali', $cuti))
            ->assertSessionHasNoErrors();

        $this->assertSame('aktif', $this->mahasiswa->fresh()->status);
        $this->assertSame('selesai', $cuti->fresh()->status);
        $this->assertNotNull($cuti->fresh()->aktif_kembali_at);
        $this->assertDatabaseHas('riwayat_status_mahasiswa', [
            'mahasiswa_id' => $this->mahasiswa->id,
            'status' => 'aktif',
        ]);

        // Setelah aktif kembali, KRS dapat diisi lagi.
        $this->actingAs($this->akunMahasiswa)
            ->post(route('krs.tambah'), ['kelas_id' => $this->kelas->id])
            ->assertSessionHasNoErrors();
    }

    public function test_cuti_ganda_ditolak_dan_pembatalan_oleh_mahasiswa(): void
    {
        $payload = [
            'tahun_akademik_id' => $this->tahun->id,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
            'alasan' => 'Cuti akademik karena alasan kesehatan',
        ];

        $this->actingAs($this->akunMahasiswa)
            ->post(route('cuti-akademik.store'), $payload)
            ->assertSessionHasNoErrors();

        $this->actingAs($this->akunMahasiswa)
            ->post(route('cuti-akademik.store'), $payload)
            ->assertSessionHasErrors('cuti');

        $this->assertSame(1, CutiAkademik::count());

        $cuti = CutiAkademik::firstOrFail();
        $this->actingAs($this->akunMahasiswa)
            ->post(route('cuti-akademik.batalkan', $cuti), ['alasan_pembatalan' => 'Batal mengajukan cuti'])
            ->assertSessionHasNoErrors();

        $this->assertSame('dibatalkan', $cuti->fresh()->status);
        $this->assertSame('aktif', $this->mahasiswa->fresh()->status);
    }

    public function test_cuti_ditolak_admin_dan_akses_data_mahasiswa_dan_prodi(): void
    {
        $cuti = CutiAkademik::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'semester' => $this->tahun->semester,
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2027-01-31',
            'alasan' => 'Pengajuan cuti untuk uji akses',
            'status' => 'diajukan',
        ]);

        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023990', 'nama' => 'Mahasiswa Lain']);
        $akunLain = $this->akunUntukMahasiswa($mahasiswaLain);

        $this->actingAs($akunLain)
            ->get(route('cuti-akademik.show', $cuti))
            ->assertForbidden();

        $this->actingAs($akunLain)
            ->get(route('cuti-akademik.index'))
            ->assertOk()
            ->assertDontSee($this->mahasiswa->nama);

        $operatorProdiLain = $this->pengguna('operator_prodi');
        $operatorProdiLain->update(['prodi_id' => $this->buatProdi('SI')->id]);

        $this->actingAs($operatorProdiLain)
            ->get(route('cuti-akademik.show', $cuti))
            ->assertForbidden();

        $this->actingAs($operatorProdiLain)
            ->get(route('cuti-akademik.index'))
            ->assertOk()
            ->assertDontSee($this->mahasiswa->nama);

        $operatorProdiSendiri = $this->pengguna('operator_prodi');
        $operatorProdiSendiri->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operatorProdiSendiri)
            ->get(route('cuti-akademik.show', $cuti))
            ->assertOk();

        $this->actingAs($operatorProdiSendiri)
            ->post(route('cuti-akademik.setujui', $cuti))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('cuti-akademik.tolak', $cuti), ['alasan_penolakan' => 'Dokumen pendukung belum lengkap'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $cuti->fresh()->status);
        $this->assertSame('aktif', $this->mahasiswa->fresh()->status);
    }

    public function test_ajukan_nilai_kunci_dan_revisi_nilai_dengan_jejak_audit(): void
    {
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);

        // Belum lengkap: ajukan ditolak.
        $this->actingAs($this->akunDosen)
            ->post(route('nilai.ajukan', $this->kelas))
            ->assertSessionHasErrors('nilai');

        $this->actingAs($this->akunDosen)
            ->put(route('nilai.update', $this->kelas), $this->payloadNilai(80))
            ->assertSessionHasNoErrors();

        $this->actingAs($this->akunDosen)
            ->post(route('nilai.ajukan', $this->kelas))
            ->assertSessionHasNoErrors();
        $this->assertSame('diajukan', $this->kelas->fresh()->status_nilai);

        $this->actingAs($this->akunDosen)
            ->get(route('nilai.edit', $this->kelas))
            ->assertOk()
            ->assertSee('Menunggu pengesahan');

        $this->actingAs($this->admin)
            ->post(route('nilai.sahkan', $this->kelas))
            ->assertSessionHasNoErrors();

        $kelasSegar = $this->kelas->fresh();
        $this->assertSame('disahkan', $kelasSegar->status_nilai);
        $this->assertNotNull($kelasSegar->nilai_disahkan_at);
        $this->assertSame($this->admin->id, $kelasSegar->nilai_disahkan_oleh_id);

        // Nilai terkunci tidak dapat diubah dosen langsung.
        $this->actingAs($this->akunDosen)
            ->put(route('nilai.update', $this->kelas), $this->payloadNilai(50))
            ->assertSessionHasErrors('nilai');

        $nilai = Nilai::where('mahasiswa_id', $this->mahasiswa->id)->firstOrFail();
        $this->assertSame(80.0, $nilai->nilai);

        $this->actingAs($this->akunDosen)
            ->get(route('nilai.edit', $this->kelas))
            ->assertOk()
            ->assertSee('Terkunci');

        // Dosen mengajukan revisi nilai.
        $this->actingAs($this->akunDosen)
            ->post(route('nilai.revisi', $this->kelas), [
                'nilai_id' => $nilai->id,
                'nilai_baru' => 90,
                'alasan' => 'Koreksi salah hitung nilai tugas',
            ])
            ->assertSessionHasNoErrors();

        $revisi = RevisiNilai::firstOrFail();
        $this->assertSame('diajukan', $revisi->status);
        $this->assertSame(80.0, $revisi->nilai_lama);
        $this->assertSame(90.0, $revisi->nilai_baru);
        $this->assertSame($this->akunDosen->id, $revisi->diminta_oleh_id);
        $this->assertSame(80.0, $nilai->fresh()->nilai);

        // Operator prodi lain tidak boleh menyetujui revisi.
        $operatorProdiLain = $this->pengguna('operator_prodi');
        $operatorProdiLain->update(['prodi_id' => $this->buatProdi('SI')->id]);
        $this->actingAs($operatorProdiLain)
            ->post(route('revisi-nilai.setujui', $revisi))
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->post(route('revisi-nilai.setujui', $revisi))
            ->assertSessionHasNoErrors();

        $this->assertSame('disetujui', $revisi->fresh()->status);
        $this->assertSame($this->admin->id, $revisi->fresh()->disetujui_oleh_id);
        $this->assertNotNull($revisi->fresh()->diproses_at);
        $this->assertSame(90.0, $nilai->fresh()->nilai);

        $this->actingAs($this->admin)
            ->get(route('revisi-nilai.index'))
            ->assertOk()
            ->assertSee('Revisi Nilai')
            ->assertSee('Koreksi salah hitung nilai tugas');
    }

    public function test_revisi_nilai_ditolak_tidak_mengubah_nilai(): void
    {
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);
        $this->actingAs($this->akunDosen)->put(route('nilai.update', $this->kelas), $this->payloadNilai(70));
        $this->actingAs($this->akunDosen)->post(route('nilai.ajukan', $this->kelas));
        $this->actingAs($this->admin)->post(route('nilai.sahkan', $this->kelas));

        $nilai = Nilai::where('mahasiswa_id', $this->mahasiswa->id)->firstOrFail();

        $this->actingAs($this->akunDosen)
            ->post(route('nilai.revisi', $this->kelas), [
                'nilai_id' => $nilai->id,
                'nilai_baru' => 95,
                'alasan' => 'Permintaan revisi yang akan ditolak',
            ])
            ->assertSessionHasNoErrors();

        $revisi = RevisiNilai::firstOrFail();

        $this->actingAs($this->admin)
            ->post(route('revisi-nilai.tolak', $revisi), ['catatan' => 'Bukti belum memadai'])
            ->assertSessionHasNoErrors();

        $this->assertSame('ditolak', $revisi->fresh()->status);
        $this->assertSame(70.0, $nilai->fresh()->nilai);
    }

    public function test_dosen_ditolak_di_luar_masa_input_nilai_dan_admin_bisa_override_dengan_alasan(): void
    {
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);
        $this->tahun->update([
            'nilai_mulai_at' => now()->subDays(10),
            'nilai_selesai_at' => now()->subDay(),
        ]);

        $this->actingAs($this->akunDosen)
            ->put(route('nilai.update', $this->kelas), $this->payloadNilai(80))
            ->assertSessionHasErrors('nilai');
        $this->assertSame(0, Nilai::count());

        // Admin tanpa alasan ditolak.
        $this->actingAs($this->admin)
            ->put(route('nilai.update', $this->kelas), $this->payloadNilai(80))
            ->assertSessionHasErrors('alasan_override');
        $this->assertSame(0, Nilai::count());

        // Admin dengan alasan tercatat di log.
        $this->actingAs($this->admin)
            ->put(route('nilai.update', $this->kelas), $this->payloadNilai(80) + [
                'alasan_override' => 'Perpanjangan masa input nilai oleh pimpinan',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('override_proses_akademik', [
            'jenis' => 'nilai',
            'kelas_id' => $this->kelas->id,
            'user_id' => $this->admin->id,
            'alasan' => 'Perpanjangan masa input nilai oleh pimpinan',
        ]);
    }

    public function test_khs_hanya_menghitung_nilai_yang_sudah_disahkan(): void
    {
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);

        foreach ($this->kelas->komponenNilai as $komponen) {
            Nilai::updateOrCreate(
                ['komponen_nilai_id' => $komponen->id, 'mahasiswa_id' => $this->mahasiswa->id],
                ['nilai' => 90],
            );
        }

        $penilaian = app(PenilaianService::class);

        $this->assertNull($penilaian->ipk($this->mahasiswa));

        $this->actingAs($this->akunMahasiswa)
            ->get(route('khs.index'))
            ->assertOk()
            ->assertSee('Belum disahkan')
            ->assertDontSee('4,00');

        $this->kelas->update(['status_nilai' => 'disahkan', 'nilai_disahkan_at' => now()]);

        $this->assertSame(4.0, $penilaian->ipk($this->mahasiswa));
        $this->assertSame(3, $penilaian->sksLulus($this->mahasiswa));

        $this->actingAs($this->akunMahasiswa)
            ->get(route('khs.index'))
            ->assertOk()
            ->assertSee('4,00');
    }

    public function test_rekap_presensi_ambang_flag_dan_ekspor_csv_xlsx(): void
    {
        $mahasiswaDua = $this->buatMahasiswa($this->prodi, ['nim' => '2023991', 'nama' => 'Mahasiswa Dua']);
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);
        $this->krsDisetujui($mahasiswaDua, $this->tahun, [$this->kelas]);

        $data = [
            $this->mahasiswa->id => [1 => 'hadir', 2 => 'hadir', 3 => 'hadir', 4 => 'alfa'],
            $mahasiswaDua->id => [1 => 'hadir', 2 => 'alfa', 3 => 'alfa', 4 => 'alfa'],
        ];

        foreach ($data as $mahasiswaId => $statusPerPertemuan) {
            foreach ($statusPerPertemuan as $pertemuan => $status) {
                Absensi::create([
                    'kelas_id' => $this->kelas->id,
                    'mahasiswa_id' => $mahasiswaId,
                    'pertemuan' => $pertemuan,
                    'status' => $status,
                ]);
            }
        }

        $service = app(RekapPresensiService::class);
        $rekap = $service->rekapKelas($this->kelas);
        $peta = collect($rekap['baris'])->keyBy(fn (array $baris) => $baris['mahasiswa']->id);

        $this->assertSame(4, $rekap['total_pertemuan']);
        $this->assertSame(75.0, $peta[$this->mahasiswa->id]['persentase']);
        $this->assertSame('aman', $peta[$this->mahasiswa->id]['status']);
        $this->assertTrue($peta[$this->mahasiswa->id]['memenuhi']);
        $this->assertSame(25.0, $peta[$mahasiswaDua->id]['persentase']);
        $this->assertSame('tidak_memenuhi', $peta[$mahasiswaDua->id]['status']);
        $this->assertFalse($peta[$mahasiswaDua->id]['memenuhi']);

        $service->perbaruiFlagKelas($this->kelas);

        $this->assertDatabaseHas('krs_item', [
            'kelas_id' => $this->kelas->id,
            'memenuhi_kehadiran' => true,
        ]);
        $this->assertTrue(KrsItem::whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $this->mahasiswa->id))->first()->memenuhi_kehadiran);
        $this->assertFalse(KrsItem::whereHas('krs', fn ($query) => $query->where('mahasiswa_id', $mahasiswaDua->id))->first()->memenuhi_kehadiran);

        // Ambang dinaikkan ke 85%: 75% masuk kategori peringatan.
        PengaturanSistem::aktif()->update(['kehadiran_minimal' => 85]);
        $rekapPeringatan = collect($service->rekapKelas($this->kelas)['baris'])
            ->keyBy(fn (array $baris) => $baris['mahasiswa']->id);
        $this->assertSame('peringatan', $rekapPeringatan[$this->mahasiswa->id]['status']);

        $this->actingAs($this->akunDosen)
            ->get(route('rekap-presensi.kelas', $this->kelas))
            ->assertOk()
            ->assertSee('Rekap Presensi')
            ->assertSee('Tidak Memenuhi');

        $csv = $this->actingAs($this->akunDosen)->get(route('rekap-presensi.csv', $this->kelas));
        $csv->assertOk();
        $this->assertInstanceOf(StreamedResponse::class, $csv->baseResponse);
        $isiCsv = $csv->streamedContent();
        $this->assertStringContainsString('NIM;Nama;Hadir', $isiCsv);
        $this->assertStringContainsString($this->mahasiswa->nim, $isiCsv);

        $this->actingAs($this->akunDosen)
            ->get(route('rekap-presensi.xlsx', $this->kelas))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // Hak akses: mahasiswa dan dosen lain ditolak.
        $this->actingAs($this->akunMahasiswa)
            ->get(route('rekap-presensi.kelas', $this->kelas))
            ->assertForbidden();

        $dosenLain = $this->buatDosen($this->prodi, '0509000002');
        $this->actingAs($this->akunUntukDosen($dosenLain))
            ->get(route('rekap-presensi.kelas', $this->kelas))
            ->assertForbidden();
    }

    public function test_detail_mahasiswa_riwayat_status_dan_pengaturan_kehadiran_minimal(): void
    {
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$this->kelas]);
        Absensi::create([
            'kelas_id' => $this->kelas->id,
            'mahasiswa_id' => $this->mahasiswa->id,
            'pertemuan' => 1,
            'status' => 'hadir',
        ]);

        $this->actingAs($this->admin)
            ->get(route('mahasiswa.edit', $this->mahasiswa))
            ->assertOk()
            ->assertSee('Riwayat Status')
            ->assertSee('Rekap Presensi Semester Berjalan');

        $this->mahasiswa->update(['status' => 'cuti']);

        $this->actingAs($this->admin)
            ->get(route('riwayat-status.index'))
            ->assertOk()
            ->assertSee($this->mahasiswa->nama)
            ->assertSee('Cuti');

        $this->actingAs($this->akunDosen)
            ->get(route('riwayat-status.index'))
            ->assertForbidden();

        $operatorProdiLain = $this->pengguna('operator_prodi');
        $operatorProdiLain->update(['prodi_id' => $this->buatProdi('SI')->id]);
        $this->actingAs($operatorProdiLain)
            ->get(route('riwayat-status.index'))
            ->assertOk()
            ->assertDontSee($this->mahasiswa->nama);

        // Admin akademik mengubah ambang kehadiran minimal lewat Pengaturan Nilai.
        $payload = ['batas' => [], 'bobot' => [], 'kehadiran_minimal' => 80];

        foreach (BatasNilai::all() as $batas) {
            $payload['batas'][$batas->huruf] = $batas->batas_bawah;
            $payload['bobot'][$batas->huruf] = $batas->bobot_ipk;
        }

        $this->actingAs($this->admin)
            ->put(route('pengaturan-nilai.update'), $payload)
            ->assertSessionHasNoErrors();

        $this->assertSame(80.0, (float) PengaturanSistem::aktif()->fresh()->kehadiran_minimal);
    }
}
