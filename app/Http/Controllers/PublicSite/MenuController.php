<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\PublicSiteService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(Request $request, PublicSiteService $site): Response
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:140'],
            'search' => ['nullable', 'string', 'max:100'],
            'availability' => ['nullable', 'in:available,sold_out'],
        ]);

        $categorySlug = isset($validated['category']) ? trim($validated['category']) : '';
        $search = isset($validated['search']) ? trim($validated['search']) : '';
        $availability = isset($validated['availability']) ? trim($validated['availability']) : '';

        $categories = Category::query()
            ->active()
            ->ordered()
            ->withCount([
                'products as visible_products_count' => fn ($q) => $q->whereIn('availability_status', [
                    Product::STATUS_AVAILABLE,
                    Product::STATUS_SOLD_OUT,
                ]),
            ])
            ->get()
            ->map(fn (Category $cat) => [
                'id' => $cat->id,
                'name' => $cat->name,
                'slug' => $cat->slug,
                'description' => $cat->description,
                'products_count' => $cat->visible_products_count,
            ]);

        $query = Product::query()
            ->with('category:id,name,slug')
            ->publiclyVisible();

        if ($categorySlug !== '') {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('description', 'like', '%'.$search.'%');
            });
        }

        if ($availability !== '') {
            $query->where('availability_status', $availability);
        }

        $products = $query
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Product $product) => $site->formatProduct($product));

        return Inertia::render('Public/Menu/Index', [
            'categories' => $categories,
            'products' => $products,
            'filters' => [
                'category' => $categorySlug,
                'search' => $search,
                'availability' => $availability,
            ],
        ]);
    }

    public function show(Product $product, PublicSiteService $site): Response
    {
        $product->load('category:id,name,slug,is_active');

        if (
            $product->availability_status === Product::STATUS_INACTIVE
            || ! $product->category
            || ! $product->category->is_active
        ) {
            abort(404);
        }

        $related = Product::query()
            ->with('category:id,name,slug')
            ->publiclyVisible()
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(3)
            ->get()
            ->map(fn (Product $item) => $site->formatProduct($item))
            ->all();

        return Inertia::render('Public/Menu/Show', [
            'product' => $site->formatProduct($product),
            'relatedProducts' => $related,
        ]);
    }
}
