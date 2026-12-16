<?php

namespace App\Http\Requests;

use App\Models\Dosen;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DosenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasAnyRole(['super_admin', 'admin_akademik']);
    }

    public function rules(): array
    {
        $dosen = $this->route('dosen');

        return [
            'nidn' => [
                'required',
                'string',
                'max:20',
                Rule::unique('dosen', 'nidn')->ignore($dosen),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'prodi_id' => ['required', 'integer', 'exists:prodi,id'],
            'jabatan_akademik' => ['required', 'string', 'max:50'],
            'pendidikan_terakhir' => ['required', Rule::in(Dosen::PENDIDIKAN_TERAKHIR)],
            'status' => ['required', Rule::in(array_keys(Dosen::STATUS))],
        ];
    }

    public function attributes(): array
    {
        return [
            'nidn' => 'NIDN',
            'nama' => 'nama dosen',
            'email' => 'email dosen',
            'tanggal_lahir' => 'tanggal lahir dosen',
            'prodi_id' => 'program studi',
            'jabatan_akademik' => 'jabatan akademik',
            'pendidikan_terakhir' => 'pendidikan terakhir',
            'status' => 'status',
        ];
    }
}
