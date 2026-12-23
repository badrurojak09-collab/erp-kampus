<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CmsPengaturanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $tautan = $this->input('footer_quick_links');

        if (is_array($tautan)) {
            $bersih = [];

            foreach ($tautan as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $label = trim((string) ($item['label'] ?? ''));
                $url = trim((string) ($item['url'] ?? ''));

                if ($label !== '' && $url !== '') {
                    $bersih[] = ['label' => $label, 'url' => $url];
                }
            }

            $this->merge([
                'footer_quick_links' => $bersih === [] ? null : array_slice($bersih, 0, 8),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'hero_kicker' => ['nullable', 'string', 'max:100'],
            'hero_judul' => ['nullable', 'string', 'max:200'],
            'hero_subjudul' => ['nullable', 'string', 'max:1000'],
            'hero_gambar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'hapus_hero_gambar' => ['nullable', 'boolean'],
            'hero_cta_primer_label' => ['nullable', 'string', 'max:60'],
            'hero_cta_primer_url' => ['nullable', 'string', 'max:255'],
            'hero_cta_sekunder_label' => ['nullable', 'string', 'max:60'],
            'hero_cta_sekunder_url' => ['nullable', 'string', 'max:255'],

            'sambutan_nama' => ['nullable', 'string', 'max:150'],
            'sambutan_jabatan' => ['nullable', 'string', 'max:120'],
            'sambutan_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'hapus_sambutan_foto' => ['nullable', 'boolean'],
            'sambutan_kutipan' => ['nullable', 'string', 'max:400'],
            'sambutan_isi' => ['nullable', 'string', 'max:6000'],

            'footer_deskripsi' => ['nullable', 'string', 'max:600'],
            'footer_copyright' => ['nullable', 'string', 'max:200'],
            'footer_quick_links' => ['nullable', 'array', 'max:8'],
            'footer_quick_links.*.label' => ['required_with:footer_quick_links.*.url', 'string', 'max:60'],
            'footer_quick_links.*.url' => ['required_with:footer_quick_links.*.label', 'string', 'max:255'],

            'tampil_statistik' => ['nullable', 'boolean'],
            'tampil_prodi' => ['nullable', 'boolean'],
            'tampil_sambutan' => ['nullable', 'boolean'],
            'tampil_fasilitas' => ['nullable', 'boolean'],
            'tampil_berita' => ['nullable', 'boolean'],
            'tampil_pengumuman' => ['nullable', 'boolean'],
            'tampil_cta_pmb' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hero_gambar.max' => 'Ukuran banner hero maksimal 3 MB.',
            'hero_gambar.mimes' => 'Banner hero harus berformat JPG, PNG, atau WEBP.',
            'sambutan_foto.max' => 'Ukuran foto pimpinan maksimal 2 MB.',
            'sambutan_foto.mimes' => 'Foto pimpinan harus berformat JPG, PNG, atau WEBP.',
            'footer_quick_links.max' => 'Maksimal 8 tautan cepat di footer.',
        ];
    }
}
