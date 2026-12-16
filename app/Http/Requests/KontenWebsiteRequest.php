<?php

namespace App\Http\Requests;

use App\Models\PengaturanSistem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KontenWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $keunggulan = $this->input('keunggulan');

        if (is_string($keunggulan)) {
            $baris = preg_split('/\r\n|\r|\n/', $keunggulan) ?: [];
            $keunggulan = array_values(array_filter(
                array_map('trim', $baris),
                fn (string $baris) => $baris !== '',
            ));
            $this->merge(['keunggulan' => $keunggulan === [] ? null : $keunggulan]);
        }

        $sosial = $this->input('sosial_media');

        if (is_array($sosial)) {
            $bersih = [];
            foreach (array_keys(PengaturanSistem::SOSIAL_MEDIA) as $kunci) {
                $nilai = trim((string) ($sosial[$kunci] ?? ''));
                if ($nilai !== '') {
                    $bersih[$kunci] = $nilai;
                }
            }
            $this->merge(['sosial_media' => $bersih === [] ? null : $bersih]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nama_institusi' => ['required', 'string', 'max:150'],
            'jenis_perguruan_tinggi' => ['required', Rule::in(array_keys((array) config('sistem.jenis', [])))],
            'tagline' => ['nullable', 'string', 'max:200'],
            'sambutan' => ['nullable', 'string', 'max:5000'],
            'visi' => ['nullable', 'string', 'max:2000'],
            'misi' => ['nullable', 'string', 'max:5000'],
            'sejarah' => ['nullable', 'string', 'max:5000'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'telepon' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:100'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:1024'],
            'hapus_logo' => ['nullable', 'boolean'],
            'foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_foto' => ['nullable', 'boolean'],
            'sosial_media' => ['nullable', 'array'],
            'sosial_media.*' => ['nullable', 'url', 'max:255'],
            'keunggulan' => ['nullable', 'array', 'max:12'],
            'keunggulan.*' => ['string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'logo.max' => 'Ukuran logo maksimal 1 MB.',
            'logo.mimes' => 'Logo harus berformat JPG atau PNG.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'sosial_media.*.url' => 'Tautan sosial media harus berupa URL lengkap (diawali http:// atau https://).',
            'keunggulan.max' => 'Maksimal 12 keunggulan.',
            'keunggulan.*.max' => 'Setiap keunggulan maksimal 200 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_institusi' => 'nama institusi',
            'jenis_perguruan_tinggi' => 'jenis perguruan tinggi',
            'tagline' => 'tagline',
            'sambutan' => 'sambutan',
            'visi' => 'visi',
            'misi' => 'misi',
            'sejarah' => 'sejarah singkat',
            'alamat' => 'alamat',
            'telepon' => 'telepon',
            'email' => 'email',
            'logo' => 'logo',
            'foto' => 'foto',
            'sosial_media' => 'sosial media',
            'keunggulan' => 'keunggulan',
        ];
    }
}
