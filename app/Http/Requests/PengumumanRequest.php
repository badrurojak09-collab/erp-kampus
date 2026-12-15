<?php

namespace App\Http\Requests;

use App\Models\Pengumuman;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengumumanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminUmum();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string', 'min:5', 'max:5000'],
            'target' => ['required', Rule::in(array_keys(Pengumuman::TARGET))],
            'target_peran' => ['nullable', 'required_if:target,peran', Rule::in(array_keys(User::LABEL_PERAN))],
            'target_prodi_id' => ['nullable', 'required_if:target,prodi', 'exists:prodi,id'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_berakhir' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'status' => ['required', Rule::in(array_keys(Pengumuman::STATUS))],
        ];
    }
}
