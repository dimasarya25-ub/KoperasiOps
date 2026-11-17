<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $branch = $this->route('branch');
        $id = is_object($branch) ? $branch->id : $branch;

        return [
            'code' => ['nullable', 'string', 'max:30', Rule::unique('branches', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:150', Rule::unique('branches', 'name')->ignore($id)],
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

