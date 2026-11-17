<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreBranchRequest;
use App\Http\Requests\Master\UpdateBranchRequest;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BranchController extends Controller
{
    public function index(Request $request): View
    {
        $query = Branch::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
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

        $branches = $query->latest()->paginate(10)->withQueryString();
        $trashedCount = Branch::onlyTrashed()->count();

        return view('master.branches.index', compact('branches', 'trashedCount'));
    }

    public function create(): View
    {
        return view('master.branches.create');
    }

    public function store(StoreBranchRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        Branch::create($data);

        return redirect()->route('master.branches.index')
            ->with('success', 'Cabang BNI berhasil ditambahkan.');
    }

    public function edit(Branch $branch): View
    {
        return view('master.branches.edit', compact('branch'));
    }

    public function update(UpdateBranchRequest $request, Branch $branch): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $branch->update($data);

        return redirect()->route('master.branches.index')
            ->with('success', 'Cabang BNI berhasil diperbarui.');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        // Deletion Guard: Tidak boleh dihapus jika masih memiliki unit kerja (termasuk nonaktif dan soft-deleted)
        if ($branch->workUnits()->withTrashed()->exists()) {
            return redirect()->route('master.branches.index')
                ->with('error', 'Cabang tidak dapat dihapus karena masih memiliki unit kerja terkait (termasuk unit kerja nonaktif atau terhapus).');
        }

        $branch->delete();

        return redirect()->route('master.branches.index')
            ->with('success', 'Cabang BNI berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = Branch::onlyTrashed();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $branches = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.branches.trash', compact('branches'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $branch = Branch::onlyTrashed()->findOrFail($id);

        $branch->restore();

        return redirect()->route('master.branches.trash')
            ->with('success', "Cabang '{$branch->name}' berhasil dipulihkan.");
    }
}

