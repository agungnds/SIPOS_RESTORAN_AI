<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        $query = Product::query()->with('category');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->input('filter') === 'unavailable') {
            $query->where('is_available', false);
        } elseif ($request->input('filter') === 'available') {
            $query->where('is_available', true);
        }

        $products = $query
            ->orderBy('category_id')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('products.index', compact('products', 'categories'));
    }

    public function create(): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('products.form', [
            'product' => new Product(['is_available' => true]),
            'categories' => $categories,
            'isEdit' => false,
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = $this->generateUniqueSlug($data['name']);

        Product::create($data);

        return redirect()
            ->route('products.index')
            ->with('success', "Menu \"{$data['name']}\" berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        $categories = Category::query()->orderBy('sort_order')->orderBy('name')->get();

        return view('products.form', [
            'product' => $product,
            'categories' => $categories,
            'isEdit' => true,
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        if ($product->name !== $data['name']) {
            $data['slug'] = $this->generateUniqueSlug($data['name'], $product->id);
        }

        $product->update($data);

        return redirect()
            ->route('products.index')
            ->with('success', "Menu \"{$product->name}\" berhasil diperbarui.");
    }

    public function toggleAvailability(Product $product): RedirectResponse
    {
        $product->update([
            'is_available' => ! $product->is_available,
        ]);

        $statusText = $product->is_available ? 'diaktifkan' : 'dinonaktifkan';

        return back()->with('success', "Status menu \"{$product->name}\" berhasil {$statusText}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;
        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', "Menu \"{$name}\" berhasil dihapus.");
    }

    private function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'produk';
        $slug = $base;
        $counter = 2;

        while (Product::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()
        ) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
