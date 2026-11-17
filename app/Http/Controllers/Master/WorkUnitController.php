<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreWorkUnitRequest;
use App\Http\Requests\Master\UpdateWorkUnitRequest;
use App\Models\Branch;
use App\Models\WorkUnit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkUnitController extends Controller
{
    public function index(Request $request): View
    {
        $query = WorkUnit::with('branch');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%")
                  ->orWhere('pic_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $workUnits = $query->latest()->paginate(10)->withQueryString();
        $branches = Branch::active()->orderBy('name')->get();
        $trashedCount = WorkUnit::onlyTrashed()->count();

        return view('master.work-units.index', compact('workUnits', 'branches', 'trashedCount'));
    }

    public function create(): View
    {
        $branches = Branch::active()->orderBy('name')->get();
        return view('master.work-units.create', compact('branches'));
    }

    public function store(StoreWorkUnitRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        WorkUnit::create($data);

        return redirect()->route('master.work-units.index')
            ->with('success', 'Unit kerja BNI berhasil ditambahkan.');
    }

    public function edit(WorkUnit $workUnit): View
    {
        $branches = Branch::active()->orderBy('name')->get();
        return view('master.work-units.edit', compact('workUnit', 'branches'));
    }

    public function update(UpdateWorkUnitRequest $request, WorkUnit $workUnit): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $workUnit->update($data);

        return redirect()->route('master.work-units.index')
            ->with('success', 'Unit kerja BNI berhasil diperbarui.');
    }

    public function destroy(WorkUnit $workUnit): RedirectResponse
    {
        $workUnit->delete();

        return redirect()->route('master.work-units.index')
            ->with('success', 'Unit kerja BNI berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = WorkUnit::onlyTrashed()->with('branch');

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $workUnits = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.work-units.trash', compact('workUnits'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $workUnit = WorkUnit::onlyTrashed()->findOrFail($id);

        $workUnit->restore();

        return redirect()->route('master.work-units.trash')
            ->with('success', "Unit kerja '{$workUnit->name}' berhasil dipulihkan.");
    }
}

