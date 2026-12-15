<?php

namespace App\Http\Requests;

use App\Models\PendaftaranPmb;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PendaftaranPublikRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $kb = (int) config('pmb.batas_berkas_kb', 2048);
        $mime = (string) config('pmb.mime_berkas', 'pdf,jpg,jpeg,png');

        return [
            'gelombang_id' => [
                'required',
                'integer',
                Rule::exists('gelombang_pmb', 'id')->whereNull('deleted_at'),
            ],
            'jalur_id' => [
                'required',
                'integer',
                Rule::exists('jalur_pmb', 'id')->whereNull('deleted_at')->where('is_aktif', true),
            ],
            'prodi_pilihan_1_id' => [
                'required',
                'integer',
                Rule::exists('prodi', 'id')->whereNull('deleted_at'),
            ],
            'prodi_pilihan_2_id' => [
                'nullable',
                'integer',
                'different:prodi_pilihan_1_id',
                Rule::exists('prodi', 'id')->whereNull('deleted_at'),
            ],

            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'digits:16'],
            'nisn' => ['nullable', 'digits:10'],
            'jenis_kelamin' => ['required', Rule::in(array_keys(PendaftaranPmb::JENIS_KELAMIN))],
            'tanggal_lahir' => ['required', 'date', 'before:today'],
            'asal_sekolah' => ['required', 'string', 'max:150'],
            'jurusan_sekolah' => ['nullable', 'string', 'max:100'],
            'kota' => ['nullable', 'string', 'max:100'],
            'nama_orang_tua' => ['required', 'string', 'max:100'],
            'kontak_orang_tua' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['required', 'string', 'max:1000'],
            'email' => ['required', 'email', 'max:100'],
            'telepon' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],

            'berkas_ijazah' => ['nullable', 'file', 'mimes:'.$mime, 'max:'.$kb],
            'berkas_rapor' => ['nullable', 'file', 'mimes:'.$mime, 'max:'.$kb],
            'berkas_foto' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:'.$kb],
        ];
    }

    public function messages(): array
    {
        return [
            'nik.digits' => 'NIK harus 16 digit angka.',
            'nisn.digits' => 'NISN harus 10 digit angka.',
            'kontak_orang_tua.regex' => 'Kontak orang tua hanya boleh berisi angka, spasi, tanda + dan -.',
            'telepon.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, tanda + dan -.',
            'prodi_pilihan_2_id.different' => 'Pilihan program studi kedua harus berbeda dari pilihan pertama.',
            'berkas_ijazah.max' => 'Ukuran berkas ijazah maksimal '.$this->batasMb().' MB.',
            'berkas_rapor.max' => 'Ukuran berkas rapor maksimal '.$this->batasMb().' MB.',
            'berkas_foto.max' => 'Ukuran berkas foto maksimal '.$this->batasMb().' MB.',
            'berkas_ijazah.mimes' => 'Berkas ijazah harus berformat PDF, JPG, atau PNG.',
            'berkas_rapor.mimes' => 'Berkas rapor harus berformat PDF, JPG, atau PNG.',
            'berkas_foto.mimes' => 'Berkas foto harus berformat JPG atau PNG.',
        ];
    }

    public function attributes(): array
    {
        return [
            'gelombang_id' => 'gelombang pendaftaran',
            'jalur_id' => 'jalur masuk',
            'prodi_pilihan_1_id' => 'pilihan program studi pertama',
            'prodi_pilihan_2_id' => 'pilihan program studi kedua',
            'nama' => 'nama lengkap',
            'nik' => 'NIK',
            'nisn' => 'NISN',
            'jenis_kelamin' => 'jenis kelamin',
            'tanggal_lahir' => 'tanggal lahir',
            'asal_sekolah' => 'asal sekolah',
            'jurusan_sekolah' => 'jurusan sekolah',
            'kota' => 'kota',
            'nama_orang_tua' => 'nama orang tua',
            'kontak_orang_tua' => 'kontak orang tua',
            'alamat' => 'alamat',
            'email' => 'email',
            'telepon' => 'nomor telepon',
            'berkas_ijazah' => 'berkas ijazah',
            'berkas_rapor' => 'berkas rapor',
            'berkas_foto' => 'berkas foto',
        ];
    }

    private function batasMb(): int
    {
        return (int) ceil(((int) config('pmb.batas_berkas_kb', 2048)) / 1024);
    }
}
