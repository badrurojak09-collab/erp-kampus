<?php

namespace Tests\Feature;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DasborTest extends TestCase
{
    use RefreshDatabase;

    public function test_dasbor_menampilkan_ringkasan_data(): void
    {
        $this->seed();

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mahasiswa Aktif')
            ->assertSee('5 Mahasiswa Terbaru')
            ->assertSee('Mutiara Sari')
            ->assertSee('Tahun akademik aktif: 2026/2027');
    }

    public function test_toggle_gaya_kaca_mengubah_markup_dasbor(): void
    {
        $this->seed();

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('dasbor-kaca');

        PengaturanSistem::aktif()->update(['dashboard_gaya_kaca' => false]);

        $this->actingAs($this->pengguna('super_admin'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('dasbor-standar');
    }
}
