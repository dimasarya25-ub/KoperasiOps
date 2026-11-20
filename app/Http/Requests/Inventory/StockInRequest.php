<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StockInRequest extends FormRequest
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
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->whereNull('deleted_at'),
            ],
            'quantity' => ['required', 'integer', 'min:1'],
            'transaction_at' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'product_id.required' => 'Produk wajib dipilih.',
            'product_id.exists' => 'Produk yang dipilih tidak valid.',
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier yang dipilih tidak valid.',
            'quantity.required' => 'Kuantitas barang masuk wajib diisi.',
            'quantity.integer' => 'Kuantitas harus berupa bilangan bulat.',
            'quantity.min' => 'Kuantitas minimal 1.',
            'transaction_at.required' => 'Tanggal transaksi wajib diisi.',
            'transaction_at.date' => 'Format tanggal transaksi tidak valid.',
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

            $supplierId = $this->input('supplier_id');
            if ($supplierId) {
                $supplier = Supplier::withTrashed()->find($supplierId);
                if ($supplier) {
                    if ($supplier->trashed()) {
                        $validator->errors()->add(
                            'supplier_id',
                            'Supplier yang dipilih telah dihapus.'
                        );
                    } elseif (!$supplier->is_active) {
                        $validator->errors()->add(
                            'supplier_id',
                            'Supplier yang dipilih berstatus tidak aktif.'
                        );
                    }
                }
            }
        });
    }
}

