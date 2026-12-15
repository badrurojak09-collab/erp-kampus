<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TolakCutiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isAdminSdm();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000']];
    }
}
