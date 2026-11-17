<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreCategoryRequest;
use App\Http\Requests\Master\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::query();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $categories = $query->latest()->paginate(10)->withQueryString();
        $trashedCount = Category::onlyTrashed()->count();

        return view('master.categories.index', compact('categories', 'trashedCount'));
    }

    public function create(): View
    {
        return view('master.categories.create');
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        Category::create($data);

        return redirect()->route('master.categories.index')
            ->with('success', 'Kategori produk berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('master.categories.edit', compact('category'));
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $category->update($data);

        return redirect()->route('master.categories.index')
            ->with('success', 'Kategori produk berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Deletion Guard: Tidak boleh dihapus jika masih memiliki produk (termasuk nonaktif dan soft-deleted)
        if ($category->products()->withTrashed()->exists()) {
            return redirect()->route('master.categories.index')
                ->with('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh produk terkait (termasuk produk nonaktif atau terhapus).');
        }

        $category->delete();

        return redirect()->route('master.categories.index')
            ->with('success', 'Kategori produk berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = Category::onlyTrashed();

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $categories = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.categories.trash', compact('categories'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);

        $category->restore();

        return redirect()->route('master.categories.trash')
            ->with('success', "Kategori '{$category->name}' berhasil dipulihkan.");
    }
}

