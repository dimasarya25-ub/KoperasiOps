<?php

namespace App\Services;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Collection;

/**
 * Domain helper terdedikasi untuk memproyeksikan status penagihan agregat pada header `sales`.
 *
 * Single source of truth tetap berada pada `sale_items.billing_status`.
 * Dalam alur normal Whole-Bon Billing MVP, transisi bergerak 'unbilled' <-> 'billed',
 * sementara enum 'partially_billed' dipertahankan untuk kompatibilitas skema Phase 4.
 */
class SaleBillingStatusProjector
{
    /**
     * Menghitung dan menyinkronkan `sales.billing_status` dari seluruh item milik Bon terkunci.
     *
     * @param  Collection<int, SaleItem>|null  $lockedItems
     */
    public function project(Sale $sale, ?Collection $lockedItems = null): Sale
    {
        $items = $lockedItems ?? $sale->items()->orderBy('id', 'asc')->get();

        if ($items->isEmpty()) {
            $sale->billing_status = null;
            $sale->save();

            return $sale;
        }

        $billableItems = $items->filter(
            fn (SaleItem $item): bool => $item->billing_status !== 'non_billable'
        );

        if ($billableItems->isEmpty()) {
            $sale->billing_status = 'non_billable';
            $sale->save();

            return $sale;
        }

        $allBilled = $billableItems->every(
            fn (SaleItem $item): bool => $item->billing_status === 'billed'
        );

        if ($allBilled) {
            $sale->billing_status = 'billed';
            $sale->save();

            return $sale;
        }

        $allUnbilled = $billableItems->every(
            fn (SaleItem $item): bool => $item->billing_status === 'unbilled'
        );

        if ($allUnbilled) {
            $sale->billing_status = 'unbilled';
            $sale->save();

            return $sale;
        }

        $sale->billing_status = 'partially_billed';
        $sale->save();

        return $sale;
    }
}

