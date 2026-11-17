<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateWorkUnitRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $workUnit = $this->route('work_unit');
        $id = is_object($workUnit) ? $workUnit->id : $workUnit;
        $branchId = $this->input('branch_id');

        return [
            'branch_id' => ['required', 'exists:branches,id'],
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('work_units', 'code')->where(fn ($q) => $q->where('branch_id', $branchId))->ignore($id),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('work_units', 'name')->where(fn ($q) => $q->where('branch_id', $branchId))->ignore($id),
            ],
            'pic_name' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required' => 'Cabang BNI wajib dipilih.',
            'branch_id.exists' => 'Cabang BNI yang dipilih tidak valid.',
            'name.required' => 'Nama unit kerja wajib diisi.',
            'name.unique' => 'Nama unit kerja sudah digunakan pada cabang ini.',
            'code.unique' => 'Kode unit kerja sudah digunakan pada cabang ini.',
        ];
    }
}

