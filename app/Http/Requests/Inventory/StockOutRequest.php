<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockOutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'mutation_type' => ['required', 'in:internal_use,donation'],
            'quantity' => ['required', 'integer', 'min:1'],
            'transaction_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk yang dipilih tidak valid.',
            'mutation_type.required' => 'Jenis pengeluaran barang wajib dipilih.',
            'mutation_type.in' => 'Jenis pengeluaran hanya boleh berupa pemakaian internal (internal_use) atau donasi (donation).',
            'quantity.required' => 'Kuantitas barang keluar wajib diisi.',
            'quantity.integer' => 'Kuantitas harus berupa bilangan bulat.',
            'quantity.min' => 'Kuantitas minimal 1.',
            'transaction_at.required' => 'Tanggal pengeluaran barang wajib diisi.',
            'transaction_at.date' => 'Format tanggal pengeluaran tidak valid.',
            'reason.required' => 'Alasan atau tujuan pengeluaran barang wajib diisi.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $productId = $this->input('product_id');
            if ($productId) {
                $product = Product::withTrashed()->find($productId);
                if ($product) {
                    if ($product->trashed()) {
                        $validator->errors()->add(
                            'product_id',
                            'Produk yang dipilih telah dihapus.'
                        );
                    } elseif ($product->type !== 'goods') {
                        $validator->errors()->add(
                            'product_id',
                            'Produk bertipe service tidak dapat dicatat dalam mutasi persediaan.'
                        );
                    } elseif (!$product->is_active) {
                        $validator->errors()->add(
                            'product_id',
                            'Produk yang dipilih berstatus tidak aktif.'
                        );
                    }
                }
            }
        });
    }
}

