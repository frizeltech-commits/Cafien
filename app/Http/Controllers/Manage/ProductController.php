<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(Product::STATUSES)],
        ]);

        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $categoryId = $validated['category_id'] ?? null;
        $status = isset($validated['status']) ? trim($validated['status']) : '';

        $query = Product::query()->with('category:id,name,slug,is_active');

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('slug', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if ($categoryId) {
            $query->where('category_id', $categoryId);
        }

        if ($status !== '') {
            $query->where('availability_status', $status);
        }

        $products = $query
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Product $product) => [
                'id' => $product->id,
                'category_id' => $product->category_id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'price' => (float) $product->price,
                'image_url' => $product->image_url,
                'availability_status' => $product->availability_status,
                'is_featured' => $product->is_featured,
                'category' => $product->category ? [
                    'id' => $product->category->id,
                    'name' => $product->category->name,
                    'is_active' => $product->category->is_active,
                ] : null,
            ]);

        $categories = Category::query()
            ->ordered()
            ->get(['id', 'name', 'is_active'])
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'is_active' => $cat->is_active,
            ]);

        return Inertia::render('Manage/Menu/Products', [
            'products' => $products,
            'categories' => $categories,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId ? (string) $categoryId : '',
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $preparedSlug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        $request->merge(['slug' => $preparedSlug]);

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', 'unique:products,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'availability_status' => ['required', Rule::in(Product::STATUSES)],
            'is_featured' => ['required', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        Product::query()->create([
            'category_id' => (int) $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'availability_status' => $validated['availability_status'],
            'is_featured' => (bool) $validated['is_featured'],
        ]);

        return back()->with('status', 'Product created successfully.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $preparedSlug = Str::slug((string) ($request->input('slug') ?: $request->input('name')));
        $request->merge(['slug' => $preparedSlug]);

        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['required', 'string', 'max:170', Rule::unique('products', 'slug')->ignore($product->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'availability_status' => ['required', Rule::in(Product::STATUSES)],
            'is_featured' => ['required', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $imagePath = $product->image_path;

        if ($request->boolean('remove_image')) {
            $this->deleteStoredProductImage($product->image_path);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            $this->deleteStoredProductImage($product->image_path);
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'category_id' => (int) $validated['category_id'],
            'name' => trim($validated['name']),
            'slug' => $validated['slug'],
            'description' => isset($validated['description']) ? trim($validated['description']) : null,
            'price' => $validated['price'],
            'image_path' => $imagePath,
            'availability_status' => $validated['availability_status'],
            'is_featured' => (bool) $validated['is_featured'],
        ]);

        return back()->with('status', 'Product updated successfully.');
    }

    public function updateStatus(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'availability_status' => ['required', Rule::in(Product::STATUSES)],
        ]);

        $product->update([
            'availability_status' => $validated['availability_status'],
        ]);

        return back()->with('status', "Availability updated for {$product->name}.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->deleteStoredProductImage($product->image_path);
        $product->delete();

        return back()->with('status', 'Product deleted successfully.');
    }

    private function deleteStoredProductImage(?string $path): void
    {
        if ($path && str_starts_with($path, 'products/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
