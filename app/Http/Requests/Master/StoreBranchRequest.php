<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30', 'unique:branches,code'],
            'name' => ['required', 'string', 'max:150', 'unique:branches,name'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique' => 'Kode cabang sudah pernah digunakan.',
            'name.required' => 'Nama cabang wajib diisi.',
            'name.unique' => 'Nama cabang sudah pernah digunakan.',
            'name.max' => 'Nama cabang maksimal 150 karakter.',
        ];
    }
}

