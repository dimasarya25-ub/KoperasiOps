<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreUnitRequest;
use App\Http\Requests\Master\UpdateUnitRequest;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UnitController extends Controller
{
    public function index(Request $request): View
    {
        $query = Unit::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $units = $query->latest()->paginate(10)->withQueryString();
        $trashedCount = Unit::onlyTrashed()->count();

        return view('master.units.index', compact('units', 'trashedCount'));
    }

    public function create(): View
    {
        return view('master.units.create');
    }

    public function store(StoreUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        Unit::create($data);

        return redirect()->route('master.units.index')
            ->with('success', 'Satuan produk berhasil ditambahkan.');
    }

    public function edit(Unit $unit): View
    {
        return view('master.units.edit', compact('unit'));
    }

    public function update(UpdateUnitRequest $request, Unit $unit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $unit->update($data);

        return redirect()->route('master.units.index')
            ->with('success', 'Satuan produk berhasil diperbarui.');
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        // Deletion Guard: Tidak boleh dihapus jika masih digunakan produk (termasuk nonaktif dan soft-deleted)
        if ($unit->products()->withTrashed()->exists()) {
            return redirect()->route('master.units.index')
                ->with('error', 'Satuan tidak dapat dihapus karena masih digunakan oleh produk terkait (termasuk produk nonaktif atau terhapus).');
        }

        $unit->delete();

        return redirect()->route('master.units.index')
            ->with('success', 'Satuan produk berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = Unit::onlyTrashed();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('symbol', 'like', "%{$search}%");
            });
        }

        $units = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.units.trash', compact('units'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $unit = Unit::onlyTrashed()->findOrFail($id);

        $unit->restore();

        return redirect()->route('master.units.trash')
            ->with('success', "Satuan '{$unit->name}' berhasil dipulihkan.");
    }
}

