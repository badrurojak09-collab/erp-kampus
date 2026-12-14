<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_ubah_kata_sandi_dapat_dibuka(): void
    {
        $this->actingAs($this->pengguna())
            ->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Ubah Kata Sandi');
    }

    public function test_pengguna_dapat_mengubah_kata_sandi(): void
    {
        $pengguna = $this->pengguna();

        $this->actingAs($pengguna)
            ->put(route('password.update'), [
                'password_lama' => 'password',
                'password' => 'SandiBaru123',
                'password_confirmation' => 'SandiBaru123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHas('sukses');

        $this->assertTrue(Hash::check('SandiBaru123', $pengguna->fresh()->password));
    }

    public function test_kata_sandi_lama_harus_benar(): void
    {
        $pengguna = $this->pengguna();

        $this->actingAs($pengguna)
            ->from(route('password.edit'))
            ->put(route('password.update'), [
                'password_lama' => 'salah',
                'password' => 'SandiBaru123',
                'password_confirmation' => 'SandiBaru123',
            ])
            ->assertRedirect(route('password.edit'))
            ->assertSessionHasErrors('password_lama');

        $this->assertTrue(Hash::check('password', $pengguna->fresh()->password));
    }
}
