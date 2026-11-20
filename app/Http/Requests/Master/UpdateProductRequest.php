<?php

namespace App\Http\Requests\Master;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('type') === 'service') {
            $this->merge([
                'min_stock' => null,
            ]);
        }
    }

    public function rules(): array
    {
        $product = $this->route('product');
        $id = is_object($product) ? $product->id : $product;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'unit_id' => ['required', 'exists:units,id'],
            'code' => ['nullable', 'string', 'max:50', Rule::unique('products', 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:200'],
            'type' => ['required', 'in:goods,service'],
            'min_stock' => [
                Rule::requiredIf($this->input('type') === 'goods'),
                'nullable',
                'integer',
                'min:0',
            ],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Kategori produk wajib dipilih.',
            'category_id.exists' => 'Kategori produk tidak valid.',
            'unit_id.required' => 'Satuan dasar wajib dipilih.',
            'unit_id.exists' => 'Satuan dasar tidak valid.',
            'code.unique' => 'Kode produk sudah pernah digunakan.',
            'name.required' => 'Nama produk/layanan wajib diisi.',
            'type.required' => 'Jenis item wajib dipilih (barang atau jasa).',
            'type.in' => 'Jenis item harus berupa goods (barang) atau service (jasa).',
            'min_stock.required_if' => 'Batas minimum stok wajib diisi untuk barang fisik (goods).',
            'min_stock.integer' => 'Batas minimum stok harus berupa angka bulat.',
            'min_stock.min' => 'Batas minimum stok minimal 0.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $product = $this->route('product');
            if (!$product instanceof \App\Models\Product && $product) {
                $product = \App\Models\Product::find($product);
            }

            if ($product && $this->has('unit_id') && (int)$this->input('unit_id') !== (int)$product->unit_id) {
                if ($product->stockMutations()->exists()) {
                    $validator->errors()->add(
                        'unit_id',
                        'Satuan dasar produk tidak dapat diubah karena produk telah memiliki riwayat transaksi mutasi stok.'
                    );
                }
            }
        });
    }
}

