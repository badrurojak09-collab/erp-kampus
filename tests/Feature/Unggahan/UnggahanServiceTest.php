<?php

namespace Tests\Feature\Unggahan;

use App\Models\PengaturanSistem;
use App\Services\GoogleDriveService;
use App\Services\UnggahanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnggahanServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('unggahan');
    }

    public function test_driver_default_lokal(): void
    {
        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('terkonfigurasi')->andReturn(false);

        $service = app(UnggahanService::class);

        $this->assertSame('lokal', $service->driver());

        $file = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf');
        $hasil = $service->simpan($file, 'bukti', 2025);

        $this->assertSame('lokal', $hasil['driver']);
        $this->assertNotNull($hasil['path']);
        Storage::disk('unggahan')->assertExists($hasil['path']);
    }

    public function test_driver_gdrive_menyimpan_dan_mengembalikan_id(): void
    {
        PengaturanSistem::aktif()->update(['unggahan_drive' => true]);

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('terkonfigurasi')->andReturn(true);
        $mock->shouldReceive('unggahKonten')->once()->andReturn([
            'ok' => true,
            'file_id' => 'drive-123',
            'url' => 'https://drive.example/file',
        ]);

        $service = app(UnggahanService::class);

        $this->assertSame('gdrive', $service->driver());

        $file = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf');
        $hasil = $service->simpan($file, 'bukti', 2025);

        $this->assertSame('gdrive', $hasil['driver']);
        $this->assertSame('drive-123', $hasil['file_id']);
        $this->assertSame('https://drive.example/file', $hasil['url']);
        $this->assertNull($hasil['path']);
    }

    public function test_fallback_lokal_saat_drive_gagal(): void
    {
        PengaturanSistem::aktif()->update(['unggahan_drive' => true]);

        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('terkonfigurasi')->andReturn(true);
        $mock->shouldReceive('unggahKonten')->once()->andReturn([
            'ok' => false,
            'pesan' => 'gagal upload',
        ]);

        $service = app(UnggahanService::class);

        $file = UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf');
        $hasil = $service->simpan($file, 'bukti', 2025);

        $this->assertSame('lokal', $hasil['driver']);
        $this->assertNotNull($hasil['path']);
        $this->assertNotNull($hasil['peringatan']);
        Storage::disk('unggahan')->assertExists($hasil['path']);
    }

    public function test_unduh_dari_drive_memanggil_service(): void
    {
        $mock = $this->mock(GoogleDriveService::class);
        $mock->shouldReceive('terkonfigurasi')->andReturn(true);
        $mock->shouldReceive('unduhKonten')->with('drive-999')->andReturn('isi-berkas');

        $service = app(UnggahanService::class);

        $this->assertSame('isi-berkas', $service->unduhDariDrive('drive-999'));
    }
}
