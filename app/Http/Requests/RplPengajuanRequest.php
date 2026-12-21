<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RplPengajuanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Buang baris mata kuliah yang kosong (baris opsional tidak dipilih).
     */
    protected function prepareForValidation(): void
    {
        $items = collect((array) $this->input('items', []))
            ->filter(fn ($item) => is_array($item) && ! empty($item['mata_kuliah_id']))
            ->values()
            ->all();

        $this->merge(['items' => $items]);
    }

    public function rules(): array
    {
        return [
            'tanggal_pengajuan' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:3000'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.mata_kuliah_id' => ['required', 'integer', 'exists:mata_kuliah,id'],
            'items.*.sks' => ['nullable', 'integer', 'min:1', 'max:30'],
            'items.*.dasar_usulan' => ['nullable', 'string', 'max:1000'],
            'items.*.file_bukti' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tanggal_pengajuan' => 'tanggal pengajuan',
            'catatan' => 'catatan',
            'items' => 'daftar mata kuliah',
            'items.*.mata_kuliah_id' => 'mata kuliah',
            'items.*.sks' => 'SKS',
            'items.*.dasar_usulan' => 'dasar usulan',
            'items.*.file_bukti' => 'file bukti',
        ];
    }
}
