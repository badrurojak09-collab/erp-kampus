<?php

namespace Tests\Feature\Sdm;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\Prodi;
use App\Models\RiwayatJabatan;
use App\Models\RiwayatPendidikan;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class PegawaiTest extends TestCase
{
    use MembuatDataSdm;
    use MembuatDataSiakad;
    use RefreshDatabase;

    private Prodi $prodi;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prodi = $this->buatProdi('TI');
        $this->admin = $this->pengguna('admin_sdm');
    }

    public function test_admin_sdm_dapat_menambah_pegawai(): void
    {
        $unit = $this->buatUnitKerja($this->prodi);
        $jabatan = $this->buatJabatan('Staf Administrasi');

        $this->actingAs($this->admin)
            ->post(route('sdm.pegawai.store'), [
                'nip' => '199001012020011001',
                'nama' => 'Pegawai Baru',
                'jenis_kelamin' => 'P',
                'tanggal_lahir' => '1990-01-01',
                'alamat' => 'Jl. Baru No. 2',
                'telepon' => '081211112222',
                'email' => 'baru@kampus.test',
                'status_kepegawaian' => 'kontrak',
                'tanggal_masuk' => '2020-01-01',
                'unit_kerja_id' => $unit->id,
                'jabatan_id' => $jabatan->id,
                'prodi_id' => $this->prodi->id,
            ])
            ->assertRedirect(route('sdm.pegawai.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseHas('pegawai', [
            'nip' => '199001012020011001',
            'jabatan_id' => $jabatan->id,
            'status_kepegawaian' => 'kontrak',
        ]);
    }

    public function test_nip_pegawai_harus_unik(): void
    {
        $pegawai = $this->buatPegawai($this->prodi);

        $this->actingAs($this->admin)
            ->post(route('sdm.pegawai.store'), [
                'nip' => $pegawai->nip,
                'nama' => 'Duplikat',
                'jenis_kelamin' => 'L',
                'tanggal_lahir' => '1990-01-01',
                'status_kepegawaian' => 'tetap',
                'tanggal_masuk' => '2020-01-01',
            ])
            ->assertSessionHasErrors('nip');

        $this->assertSame(1, Pegawai::count());
    }

    public function test_operator_hanya_melihat_pegawai_prodinya_dan_read_only(): void
    {
        $pegawaiTi = $this->buatPegawai($this->prodi, ['nama' => 'Pegawai TI']);
        $prodiSi = $this->buatProdi('SI');
        $this->buatPegawai($prodiSi, ['nama' => 'Pegawai SI']);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->get(route('sdm.pegawai.index'))
            ->assertOk()
            ->assertSee('Pegawai TI')
            ->assertDontSee('Pegawai SI');

        $this->actingAs($operator)
            ->get(route('sdm.pegawai.show', $pegawaiTi))
            ->assertOk();

        $this->actingAs($operator)
            ->get(route('sdm.pegawai.create'))
            ->assertForbidden();

        $this->actingAs($operator)
            ->post(route('sdm.pegawai.store'), [])
            ->assertForbidden();
    }

    public function test_dosen_dan_mahasiswa_tidak_dapat_membuka_data_pegawai(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $mahasiswa = $this->akunUntukMahasiswa($this->buatMahasiswa($this->prodi));

        $this->actingAs($dosen['user'])->get(route('sdm.pegawai.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('sdm.pegawai.index'))->assertForbidden();
    }

    public function test_riwayat_jabatan_dan_pendidikan_dapat_ditambah(): void
    {
        $pegawai = $this->buatPegawai($this->prodi);
        $jabatan = $this->buatJabatan('Kepala Unit');

        $this->actingAs($this->admin)
            ->post(route('sdm.riwayat-jabatan.store', $pegawai), [
                'jabatan_id' => $jabatan->id,
                'tanggal_mulai' => '2020-01-01',
                'tanggal_selesai' => '2022-12-31',
            ])
            ->assertSessionHas('sukses');

        $this->actingAs($this->admin)
            ->post(route('sdm.riwayat-pendidikan.store', $pegawai), [
                'jenjang' => 'S2',
                'jurusan' => 'Ilmu Komputer',
                'institusi' => 'Universitas Uji',
                'tahun_lulus' => 2018,
            ])
            ->assertSessionHas('sukses');

        $this->assertSame(1, RiwayatJabatan::count());
        $this->assertSame(1, RiwayatPendidikan::count());

        $riwayat = RiwayatJabatan::first();
        $this->actingAs($this->admin)
            ->delete(route('sdm.riwayat-jabatan.destroy', $riwayat))
            ->assertSessionHas('sukses');

        $this->assertSame(0, RiwayatJabatan::count());
    }

    public function test_unit_kerja_dan_jabatan_hanya_dapat_dikelola_admin_sdm(): void
    {
        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($this->admin)
            ->post(route('sdm.unit-kerja.store'), [
                'kode' => 'BAAK',
                'nama' => 'Bagian Akademik',
                'jenis' => 'bagian',
            ])
            ->assertSessionHas('sukses');

        $this->actingAs($this->admin)
            ->post(route('sdm.jabatan.store'), ['nama' => 'Kepala Biro'])
            ->assertSessionHas('sukses');

        $this->assertSame(1, UnitKerja::count());
        $this->assertSame(1, Jabatan::count());

        $this->actingAs($operator)->get(route('sdm.unit-kerja.index'))->assertForbidden();
        $this->actingAs($operator)->get(route('sdm.jabatan.index'))->assertForbidden();
    }
}
