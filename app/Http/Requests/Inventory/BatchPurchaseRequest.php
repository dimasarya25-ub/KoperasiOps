<?php

namespace App\Http\Requests\Inventory;

use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BatchPurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')->whereNull('deleted_at'),
            ],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'transaction_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'supplier_id.exists' => 'Supplier yang dipilih tidak valid.',
            'transaction_at.required' => 'Tanggal dokumen transaksi wajib diisi.',
            'transaction_at.date' => 'Format tanggal transaksi tidak valid.',
            'items.required' => 'Daftar barang pada batch pembelian wajib diisi.',
            'items.min' => 'Batch pembelian minimal harus berisi 1 barang.',
            'items.*.product_id.required' => 'Item produk wajib dipilih.',
            'items.*.product_id.distinct' => 'Setiap produk hanya boleh dicantumkan satu kali per dokumen pembelian. Gabungkan kuantitas untuk produk yang sama.',
            'items.*.product_id.exists' => 'Produk pada daftar tidak valid.',
            'items.*.quantity.required' => 'Kuantitas barang wajib diisi.',
            'items.*.quantity.integer' => 'Kuantitas barang harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Kuantitas barang minimal 1.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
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

            $items = $this->input('items', []);
            if (is_array($items)) {
                $productIds = array_filter(array_column($items, 'product_id'));
                if (!empty($productIds)) {
                    $products = Product::withTrashed()->whereIn('id', $productIds)->get();

                    $trashedNames = $products->filter(fn($p) => $p->trashed())->pluck('name')->toArray();
                    if (!empty($trashedNames)) {
                        $validator->errors()->add(
                            'items',
                            'Produk berikut telah dihapus: ' . implode(', ', $trashedNames) . '.'
                        );
                    }

                    $serviceNames = $products->filter(fn($p) => !$p->trashed() && $p->type === 'service')->pluck('name')->toArray();
                    if (!empty($serviceNames)) {
                        $validator->errors()->add(
                            'items',
                            'Batch pembelian hanya berlaku untuk barang fisik. Item berikut bertipe service: ' . implode(', ', $serviceNames) . '.'
                        );
                    }

                    $inactiveNames = $products->filter(fn($p) => !$p->trashed() && !$p->is_active)->pluck('name')->toArray();
                    if (!empty($inactiveNames)) {
                        $validator->errors()->add(
                            'items',
                            'Item berikut berstatus tidak aktif: ' . implode(', ', $inactiveNames) . '.'
                        );
                    }
                }
            }
        });
    }
}

