<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreSupplierRequest;
use App\Http\Requests\Master\UpdateSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('contact_person', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $suppliers = $query->latest()->paginate(10)->withQueryString();
        $trashedCount = Supplier::onlyTrashed()->count();

        return view('master.suppliers.index', compact('suppliers', 'trashedCount'));
    }

    public function create(): View
    {
        return view('master.suppliers.create');
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        Supplier::create($data);

        return redirect()->route('master.suppliers.index')
            ->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('master.suppliers.edit', compact('supplier'));
    }

    public function update(UpdateSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $supplier->update($data);

        return redirect()->route('master.suppliers.index')
            ->with('success', 'Supplier berhasil diperbarui.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if (!$supplier->canBeDeleted()) {
            return redirect()->route('master.suppliers.index')
                ->with('error', 'Supplier tidak dapat dihapus karena memiliki riwayat mutasi persediaan.');
        }

        $supplier->delete();

        return redirect()->route('master.suppliers.index')
            ->with('success', 'Supplier berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = Supplier::onlyTrashed();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.suppliers.trash', compact('suppliers'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $supplier = Supplier::onlyTrashed()->findOrFail($id);

        $supplier->restore();

        return redirect()->route('master.suppliers.trash')
            ->with('success', "Supplier '{$supplier->name}' berhasil dipulihkan.");
    }
}

