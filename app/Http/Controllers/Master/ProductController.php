<?php

namespace App\Http\Controllers\Master;

use App\Exceptions\CannotDeleteProductWithMutationsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\StoreProductRequest;
use App\Http\Requests\Master\UpdateProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with(['category', 'unit']);

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->input('type'));
        }

        if ($request->filled('status')) {
            if ($request->input('status') === 'active') {
                $query->where('is_active', true);
            } elseif ($request->input('status') === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $products = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::active()->orderBy('name')->get();
        $units = Unit::active()->orderBy('name')->get();
        $trashedCount = Product::onlyTrashed()->count();

        return view('master.products.index', compact('products', 'categories', 'units', 'trashedCount'));
    }

    public function create(): View
    {
        $categories = Category::active()->orderBy('name')->get();
        $units = Unit::active()->orderBy('name')->get();

        return view('master.products.create', compact('categories', 'units'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        // Enforce null min_stock for services at controller layer as well
        if ($data['type'] === 'service') {
            $data['min_stock'] = null;
        }

        Product::create($data);

        return redirect()->route('master.products.index')
            ->with('success', 'Produk/Layanan berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $categories = Category::active()->orderBy('name')->get();
        $units = Unit::active()->orderBy('name')->get();

        return view('master.products.edit', compact('product', 'categories', 'units'));
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        if ($data['type'] === 'service') {
            $data['min_stock'] = null;
        }

        $product->update($data);

        return redirect()->route('master.products.index')
            ->with('success', 'Produk/Layanan berhasil diperbarui.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($reason = $product->deletionBlockerReason()) {
            return redirect()->route('master.products.index')
                ->with('error', $reason);
        }

        $product->delete();

        return redirect()->route('master.products.index')
            ->with('success', 'Produk/Layanan berhasil dihapus (soft delete).');
    }

    public function trash(Request $request): View
    {
        $query = Product::onlyTrashed()
            ->with(['category', 'unit'])
            ->withCount(['stockMutations', 'saleItems']);

        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $products = $query->latest('deleted_at')->paginate(10)->withQueryString();

        return view('master.products.trash', compact('products'));
    }

    public function restore(int|string $id): RedirectResponse
    {
        $product = Product::onlyTrashed()->findOrFail($id);

        $product->restore();

        return redirect()->route('master.products.trash')
            ->with('success', "Produk '{$product->name}' berhasil dipulihkan.");
    }

    public function forceDestroy(int|string $id): RedirectResponse
    {
        if (!ctype_digit((string) $id) || (int) $id <= 0) {
            abort(404);
        }

        $productId = (int) $id;

        try {
            $deletedName = DB::transaction(function () use ($productId): ?string {
                $product = Product::onlyTrashed()
                    ->lockForUpdate()
                    ->findOrFail($productId);

                if ($reason = $product->deletionBlockerReason()) {
                    throw new CannotDeleteProductWithMutationsException(
                        "Produk/Layanan '{$product->name}' tidak dapat dihapus permanen: {$reason}"
                    );
                }

                $name = $product->name;
                $product->forceDelete();

                return $name;
            });

            return redirect()->route('master.products.trash')
                ->with('success', "Produk/Layanan '{$deletedName}' berhasil dihapus secara permanen.");
        } catch (CannotDeleteProductWithMutationsException $e) {
            return redirect()->route('master.products.trash')
                ->with('error', $e->getMessage());
        } catch (QueryException) {
            return redirect()->route('master.products.trash')
                ->with('error', 'Produk/Layanan tidak dapat dihapus permanen karena masih direferensikan oleh data transaksi atau persediaan historis.');
        }
    }
}

