<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends FormRequest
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
            'physical_quantity' => ['required', 'integer', 'min:0'],
            'opname_at' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk yang dipilih tidak valid.',
            'physical_quantity.required' => 'Jumlah fisik hasil opname wajib diisi.',
            'physical_quantity.integer' => 'Jumlah fisik harus berupa bilangan bulat.',
            'physical_quantity.min' => 'Jumlah fisik minimal 0.',
            'opname_at.required' => 'Tanggal pelaksanaan opname fisik wajib diisi.',
            'opname_at.date' => 'Format tanggal opname tidak valid.',
            'reason.required' => 'Alasan penyesuaian stok opname wajib diisi.',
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
                            'Produk bertipe service tidak dapat dilakukan penyesuaian persediaan fisik.'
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

