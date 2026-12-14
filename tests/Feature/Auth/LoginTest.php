<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_login_dapat_dibuka(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke akun Anda');
    }

    public function test_pengguna_dapat_masuk_dengan_kredensial_benar(): void
    {
        $pengguna = $this->pengguna('mahasiswa');

        $this->post('/login', [
            'email' => $pengguna->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($pengguna);
    }

    public function test_login_gagal_bila_kata_sandi_salah(): void
    {
        $pengguna = $this->pengguna('dosen');

        $this->from('/login')
            ->post('/login', [
                'email' => $pengguna->email,
                'password' => 'kata-sandi-salah',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_gagal_bila_email_tidak_terdaftar(): void
    {
        $this->post('/login', [
            'email' => 'tidak.ada@kampus.test',
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_pengguna_dapat_keluar(): void
    {
        $pengguna = $this->pengguna();

        $this->actingAs($pengguna)
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
