<?php

namespace App\Http\Controllers\Sales;

use App\Models\Branch;
use App\Models\WorkUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Controller endpoint lookup JSON read-only untuk dynamic form modul Sales/Bon.
 */
class SaleLookupController extends BaseSalesController
{
    /**
     * Mengembalikan daftar Unit Kerja aktif milik suatu Cabang BNI aktif.
     */
    public function workUnits(Request $request): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'branch_id' => ['required', 'integer', 'min:1'],
        ], [
            'branch_id.required' => 'Parameter branch_id wajib diisi.',
            'branch_id.integer'  => 'Parameter branch_id harus berupa bilangan bulat.',
            'branch_id.min'      => 'Parameter branch_id tidak valid.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message'    => $validator->errors()->first('branch_id'),
                'error_type' => 'validation_error',
                'errors'     => $validator->errors()->toArray(),
            ], 422);
        }

        $branchId = (int) $validator->validated()['branch_id'];
        $branch = Branch::query()->find($branchId);

        if (!$branch) {
            return response()->json([
                'message' => 'Cabang BNI tidak ditemukan.',
            ], 404);
        }

        if (!$branch->is_active) {
            return response()->json([
                'message'    => 'Cabang BNI sedang tidak aktif.',
                'error_type' => 'inactive_branch',
                'errors'     => ['branch_id' => ['Cabang BNI sedang tidak aktif.']],
            ], 422);
        }

        $workUnits = $branch->workUnits()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(static fn (WorkUnit $workUnit): array => [
                'id'   => (int) $workUnit->id,
                'name' => $workUnit->name,
            ])
            ->values();

        return response()->json([
            'data' => $workUnits,
        ], 200);
    }
}
