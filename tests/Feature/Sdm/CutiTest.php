<?php

namespace Tests\Feature\Sdm;

use App\Models\Cuti;
use App\Models\Prodi;
use App\Models\SaldoCuti;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSdm;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class CutiTest extends TestCase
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

    public function test_dosen_dapat_mengajukan_cuti(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();

        $this->actingAs($dosen['user'])
            ->post(route('sdm.cuti.store'), [
                'jenis_cuti_id' => $jenis->id,
                'tanggal_mulai' => '2026-12-01',
                'tanggal_selesai' => '2026-12-03',
                'alasan' => 'Keperluan keluarga.',
            ])
            ->assertRedirect(route('sdm.cuti.index'))
            ->assertSessionHas('sukses');

        $cuti = Cuti::firstOrFail();
        $this->assertSame($dosen['pegawai']->id, $cuti->pegawai_id);
        $this->assertSame(3, $cuti->jumlah_hari);
        $this->assertSame('diajukan', $cuti->status);
    }

    public function test_persetujuan_memotong_saldo_cuti(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();
        $this->buatSaldo($dosen['pegawai'], 12);

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-03',
            'jumlah_hari' => 3,
            'alasan' => 'Keperluan keluarga.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($this->admin)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertSessionHas('sukses');

        $this->assertSame('disetujui', $cuti->fresh()->status);
        $this->assertSame(3, SaldoCuti::where('pegawai_id', $dosen['pegawai']->id)->value('terpakai'));
        $this->assertSame(9, SaldoCuti::where('pegawai_id', $dosen['pegawai']->id)->first()->sisa);
    }

    public function test_penolakan_tidak_memotong_saldo(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();
        $this->buatSaldo($dosen['pegawai'], 12);

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'jumlah_hari' => 2,
            'alasan' => 'Liburan.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($this->admin)
            ->post(route('sdm.cuti.tolak', $cuti), ['alasan_penolakan' => 'Beban kerja penuh.'])
            ->assertSessionHas('sukses');

        $this->assertSame('ditolak', $cuti->fresh()->status);
        $this->assertSame('Beban kerja penuh.', $cuti->fresh()->alasan_penolakan);
        $this->assertSame(0, SaldoCuti::where('pegawai_id', $dosen['pegawai']->id)->value('terpakai'));
    }

    public function test_saldo_tidak_cukup_menolak_persetujuan(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();
        $this->buatSaldo($dosen['pegawai'], 1);

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-03',
            'jumlah_hari' => 3,
            'alasan' => 'Keperluan keluarga.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($this->admin)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertSessionHasErrors('cuti');

        $this->assertSame('diajukan', $cuti->fresh()->status);
        $this->assertSame(0, SaldoCuti::where('pegawai_id', $dosen['pegawai']->id)->value('terpakai'));
    }

    public function test_dosen_tidak_dapat_menyetujui_cutinya_sendiri(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'jumlah_hari' => 2,
            'alasan' => 'Keperluan pribadi.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($dosen['user'])
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertForbidden();

        $this->actingAs($dosen['user'])
            ->post(route('sdm.cuti.tolak', $cuti), ['alasan_penolakan' => 'Coba tolak.'])
            ->assertForbidden();

        $this->assertSame('diajukan', $cuti->fresh()->status);
    }

    public function test_operator_tidak_dapat_menyetujui_cuti(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'jumlah_hari' => 2,
            'alasan' => 'Keperluan pribadi.',
            'status' => 'diajukan',
        ]);

        $operator = $this->pengguna('operator_prodi');
        $operator->update(['prodi_id' => $this->prodi->id]);

        $this->actingAs($operator)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertForbidden();
    }

    public function test_dosen_lain_tidak_dapat_melihat_cuti(): void
    {
        $pemilik = $this->buatDosenPegawai($this->prodi);
        $lain = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti();

        $cuti = Cuti::create([
            'pegawai_id' => $pemilik['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-02',
            'jumlah_hari' => 2,
            'alasan' => 'Keperluan pribadi.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($lain['user'])
            ->get(route('sdm.cuti.show', $cuti))
            ->assertForbidden();
    }

    public function test_cuti_tanpa_saldo_tidak_memerlukan_saldo(): void
    {
        $dosen = $this->buatDosenPegawai($this->prodi);
        $jenis = $this->buatJenisCuti('IZIN', ['nama' => 'Izin', 'butuh_saldo' => false]);

        $cuti = Cuti::create([
            'pegawai_id' => $dosen['pegawai']->id,
            'jenis_cuti_id' => $jenis->id,
            'tahun' => now()->year,
            'tanggal_mulai' => '2026-12-01',
            'tanggal_selesai' => '2026-12-01',
            'jumlah_hari' => 1,
            'alasan' => 'Mengurus dokumen.',
            'status' => 'diajukan',
        ]);

        $this->actingAs($this->admin)
            ->post(route('sdm.cuti.setujui', $cuti))
            ->assertSessionHas('sukses');

        $this->assertSame('disetujui', $cuti->fresh()->status);
        $this->assertSame(0, SaldoCuti::count());
    }
}
