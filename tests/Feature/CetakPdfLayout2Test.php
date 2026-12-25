<?php

namespace Tests\Feature;

use App\Models\Rtm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\MembuatDataSiakad;
use Tests\TestCase;

class CetakPdfLayout2Test extends TestCase
{
    use MembuatDataSiakad;
    use RefreshDatabase;

    private function jumlahHalamanPdf(string $isi): int
    {
        $teks = $isi;

        if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $isi, $cocok)) {
            foreach ($cocok[1] as $stream) {
                $hasil = @gzuncompress($stream);
                if ($hasil !== false) {
                    $teks .= "\n".$hasil;
                }
            }
        }

        preg_match_all('/\/Type\s*\/Page\b/', $teks, $halaman);

        return count($halaman[0]);
    }

    private function adminSpmi(): User
    {
        return $this->pengguna('admin_spmi');
    }

    public function test_kop_tidak_memuat_jenis_institusi(): void
    {
        $this->assertStringNotContainsString('label_jenis', (string) file_get_contents(resource_path('views/partials/kop.blade.php')));
    }

    public function test_ami_pdf_muat_satu_halaman(): void
    {
        $admin = $this->adminSpmi();
        $isi = (string) $this->actingAs($admin)->get(route('ami.laporan.pdf'))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_capaian_pdf_muat_satu_halaman(): void
    {
        $admin = $this->adminSpmi();
        $isi = (string) $this->actingAs($admin)->get(route('spmi.laporan.capaian.pdf'))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_rtm_pdf_muat_satu_halaman(): void
    {
        $tahun = $this->buatTahunAkademik();
        $admin = $this->adminSpmi();

        $this->actingAs($admin)->post(route('rtm.store'), [
            'tanggal' => now()->toDateString(),
            'tahun_akademik_id' => $tahun->id,
            'agenda' => 'Agenda RTM Uji',
            'peserta' => 'Pimpinan dan Kaprodi',
            'notulen' => 'Notulen rapat uji.',
        ])->assertRedirect();

        $rtm = Rtm::where('agenda', 'Agenda RTM Uji')->firstOrFail();
        $isi = (string) $this->actingAs($admin)->get(route('rtm.pdf', $rtm))->getContent();

        $this->assertLessThanOrEqual(1, $this->jumlahHalamanPdf($isi));
    }

    public function test_tabel_spmi_ami_rtm_mencegah_pemotongan_kata(): void
    {
        foreach (['resources/views/ami/laporan/pdf.blade.php', 'resources/views/spmi/laporan/capaian-pdf.blade.php', 'resources/views/rtm/pdf.blade.php'] as $berkas) {
            $isi = (string) file_get_contents(base_path($berkas));
            $this->assertStringContainsString('word-break:keep-all', $isi);
            $this->assertStringContainsString('overflow-wrap:normal', $isi);
            $this->assertStringContainsString('hyphens:none', $isi);
        }
    }
}
