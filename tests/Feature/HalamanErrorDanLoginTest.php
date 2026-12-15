<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class HalamanErrorDanLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_404_memakai_tampilan_rapi(): void
    {
        $this->get('/alamat-yang-tidak-ada')
            ->assertNotFound()
            ->assertSee('Halaman Tidak Ditemukan')
            ->assertSee('Kembali ke Dasbor');
    }

    public function test_halaman_403_memakai_tampilan_rapi(): void
    {
        $this->actingAs($this->pengguna('operator_prodi'))
            ->get(route('pengaturan-sistem.edit'))
            ->assertForbidden()
            ->assertSee('Akses Ditolak');
    }

    public function test_tampilan_500_tersedia(): void
    {
        $this->assertStringContainsString('Terjadi Kesalahan', view('errors.500')->render());
    }

    public function test_login_dibatasi_setelah_lima_percobaan_gagal(): void
    {
        $email = 'tidak-ada@kampus.test';
        RateLimiter::clear($email.'|127.0.0.1');

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'email' => $email,
                'password' => 'salah-sandi',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.store'), [
            'email' => $email,
            'password' => 'salah-sandi',
        ])->assertSessionHasErrors('email');

        $errors = session('errors')->get('email');
        $this->assertStringContainsString('Terlalu banyak percobaan masuk', $errors[0]);
        $this->assertGuest();
    }
}
