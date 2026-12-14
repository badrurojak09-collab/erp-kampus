<?php

namespace Tests\Feature\Siakad;

use App\Models\Dosen;
use App\Models\Kelas;
use App\Models\Krs;
use App\Models\KrsItem;
use App\Models\Mahasiswa;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class KrsAturanTest extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private TahunAkademik $tahun;

    private Dosen $dosen;

    private Mahasiswa $mahasiswa;

    private User $akun;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi();
        $this->tahun = $this->buatTahunAkademik();
        $this->dosen = $this->buatDosen($this->prodi);
        $this->mahasiswa = $this->buatMahasiswa($this->prodi);
        $this->akun = $this->akunUntukMahasiswa($this->mahasiswa);
    }

    private function kelas(array $ubah = [], ?MataKuliah $mataKuliah = null): Kelas
    {
        return $this->buatKelas(
            $mataKuliah ?? $this->buatMataKuliah($this->prodi),
            $this->tahun,
            $this->dosen,
            $ubah,
        );
    }

    public function test_mahasiswa_dapat_menambah_kelas_ke_krs(): void
    {
        $kelas = $this->kelas();

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertRedirect(route('krs.index'))
            ->assertSessionHas('sukses');

        $krs = Krs::first();
        $this->assertSame('draf', $krs->status);
        $this->assertSame($this->mahasiswa->id, $krs->mahasiswa_id);
        $this->assertDatabaseHas('krs_item', ['krs_id' => $krs->id, 'kelas_id' => $kelas->id]);
    }

    public function test_batas_sks_maksimal_ditegakkan(): void
    {
        config(['siakad.batas_sks' => [['min_ipk' => 0, 'sks' => 6]]]);

        $mkPertama = $this->buatMataKuliah($this->prodi, ['sks' => 4]);
        $mkKedua = $this->buatMataKuliah($this->prodi, ['sks' => 4]);

        $kelasPertama = $this->kelas(['kode_kelas' => 'A'], $mkPertama);
        $kelasKedua = $this->kelas(['kode_kelas' => 'B', 'jam_mulai' => '13:00', 'jam_selesai' => '15:00'], $mkKedua);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasPertama->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasKedua->id])
            ->assertSessionHasErrors('kelas');

        $this->assertSame(1, KrsItem::count());
    }

    public function test_prasyarat_belum_lulus_menolak_pengambilan(): void
    {
        $prasyarat = $this->buatMataKuliah($this->prodi, ['kode' => 'DASAR']);
        $mkLanjutan = $this->buatMataKuliah($this->prodi, ['kode' => 'LANJUT']);
        $mkLanjutan->prasyarat()->sync([$prasyarat->id]);

        $kelas = $this->kelas([], $mkLanjutan);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasErrors('kelas');

        $this->assertSame(0, KrsItem::count());
    }

    public function test_prasyarat_lulus_mengizinkan_pengambilan(): void
    {
        $prasyarat = $this->buatMataKuliah($this->prodi, ['kode' => 'DASAR']);
        $mkLanjutan = $this->buatMataKuliah($this->prodi, ['kode' => 'LANJUT']);
        $mkLanjutan->prasyarat()->sync([$prasyarat->id]);

        $kelasPrasyarat = $this->kelas([], $prasyarat);
        $this->krsDisetujui($this->mahasiswa, $this->tahun, [$kelasPrasyarat]);
        $this->isiNilaiSemuaKomponen($kelasPrasyarat, $this->mahasiswa, 85);

        $kelas = $this->kelas(['kode_kelas' => 'B'], $mkLanjutan);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, KrsItem::count());
    }

    public function test_kelas_penuh_tidak_dapat_diambil(): void
    {
        $kelas = $this->kelas(['kapasitas' => 1]);
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023999', 'nama' => 'Mahasiswa Lain']);
        $this->krsDisetujui($mahasiswaLain, $this->tahun, [$kelas]);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasErrors('kelas');

        $this->assertSame(0, KrsItem::whereHas(
            'krs',
            fn ($query) => $query->where('mahasiswa_id', $this->mahasiswa->id),
        )->count());
    }

    public function test_jadwal_bentrok_antar_kelas_ditolak(): void
    {
        $kelasPertama = $this->kelas(['hari' => 'senin', 'jam_mulai' => '08:00', 'jam_selesai' => '10:00']);

        $mkKedua = $this->buatMataKuliah($this->prodi, ['kode' => 'MK2']);
        $kelasKedua = $this->kelas(['kode_kelas' => 'B', 'hari' => 'senin', 'jam_mulai' => '09:00', 'jam_selesai' => '11:00'], $mkKedua);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasPertama->id])
            ->assertSessionHasNoErrors();

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasKedua->id])
            ->assertSessionHasErrors('kelas');

        $this->assertSame(1, KrsItem::count());
    }

    public function test_mata_kuliah_ganda_ditolak(): void
    {
        $mk = $this->buatMataKuliah($this->prodi);
        $kelasA = $this->kelas(['kode_kelas' => 'A'], $mk);
        $kelasB = $this->kelas(['kode_kelas' => 'B', 'jam_mulai' => '13:00', 'jam_selesai' => '15:00'], $mk);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasA->id]);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelasB->id])
            ->assertSessionHasErrors('kelas');

        $this->assertSame(1, KrsItem::count());
    }

    public function test_kelas_dari_prodi_lain_ditolak(): void
    {
        $prodiLain = $this->buatProdi('SI');
        $dosenLain = $this->buatDosen($prodiLain, '0509000009');
        $kelas = $this->buatKelas($this->buatMataKuliah($prodiLain), $this->tahun, $dosenLain);

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id])
            ->assertSessionHasErrors('kelas');
    }

    public function test_mahasiswa_dapat_mengajukan_krs(): void
    {
        $kelas = $this->kelas();

        $this->actingAs($this->akun)
            ->post(route('krs.tambah'), ['kelas_id' => $kelas->id]);

        $this->actingAs($this->akun)
            ->post(route('krs.ajukan'))
            ->assertRedirect(route('krs.index'))
            ->assertSessionHas('sukses');

        $this->assertSame('diajukan', Krs::first()->status);
    }

    public function test_krs_yang_sudah_diajukan_tidak_dapat_diubah(): void
    {
        $kelas = $this->kelas();
        $krs = Krs::create([
            'mahasiswa_id' => $this->mahasiswa->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'diajukan',
            'diajukan_at' => now(),
        ]);
        $item = KrsItem::create(['krs_id' => $krs->id, 'kelas_id' => $kelas->id, 'sks' => 3]);

        $this->actingAs($this->akun)
            ->delete(route('krs.hapus', $item))
            ->assertForbidden();
    }

    public function test_mahasiswa_tidak_dapat_mengubah_krs_mahasiswa_lain(): void
    {
        $kelas = $this->kelas();
        $mahasiswaLain = $this->buatMahasiswa($this->prodi, ['nim' => '2023998', 'nama' => 'Orang Lain']);
        $krsLain = Krs::create([
            'mahasiswa_id' => $mahasiswaLain->id,
            'tahun_akademik_id' => $this->tahun->id,
            'status' => 'draf',
        ]);
        $itemLain = KrsItem::create(['krs_id' => $krsLain->id, 'kelas_id' => $kelas->id, 'sks' => 3]);

        $this->actingAs($this->akun)
            ->delete(route('krs.hapus', $itemLain))
            ->assertForbidden();

        $this->assertDatabaseHas('krs_item', ['id' => $itemLain->id]);
    }

    public function test_mahasiswa_tidak_dapat_membuka_kelola_nilai(): void
    {
        $kelas = $this->kelas();

        $this->actingAs($this->akun)
            ->get(route('nilai.edit', $kelas))
            ->assertForbidden();
    }
}
