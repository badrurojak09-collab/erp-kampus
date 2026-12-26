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
            ->assertSee('Tahun akademik aktif: 2026/2027')
            ->assertSee('data-dasbor="standar"', false);
    }

    public function test_tema_dasbor_mengubah_markup(): void
    {
        $this->seed();

        foreach (['kaca_halus', 'kaca_penuh'] as $tema) {
            PengaturanSistem::aktif()->update(['tema_dasbor' => $tema]);

            $this->actingAs($this->pengguna('super_admin'))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('data-dasbor="'.$tema.'"', false);
        }
    }
}
