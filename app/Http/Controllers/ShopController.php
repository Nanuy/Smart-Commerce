<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use Illuminate\Http\Request;

class ShopController extends Controller
{
    public function home(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:100',
            'category' => 'nullable|string',
            'province' => 'nullable|string',
            'sort' => 'nullable|in:popular,newest,price_asc,price_desc',
            'in_stock' => 'nullable|boolean',
        ]);

        $query = Product::visible()->with('store', 'category', 'verifiedCertifications');

        if ($q = $filters['q'] ?? null) {
            $query->where(fn ($w) => $w->where('name', 'like', "%$q%")
                ->orWhere('description', 'like', "%$q%")
                ->orWhere('origin_city', 'like', "%$q%"));
        }
        if ($c = $filters['category'] ?? null) {
            $query->whereHas('category', fn ($w) => $w->where('slug', $c));
        }
        if ($p = $filters['province'] ?? null) {
            $query->where('origin_province', $p);
        }
        if (! empty($filters['in_stock'])) {
            $query->where('stock', '>', 0);
        }

        match ($filters['sort'] ?? 'popular') {
            'newest' => $query->latest(),
            'price_asc' => $query->orderBy('price'),
            'price_desc' => $query->orderByDesc('price'),
            default => $query->orderByDesc('sold_count'),
        };

        // Sold-out items sink to the bottom instead of disappearing.
        $products = $query->orderByRaw('stock = 0')->paginate(12)->withQueryString();

        return view('shop.home', [
            'products' => $products,
            'categories' => Category::orderBy('name')->get(),
            'provinces' => Product::visible()->distinct()->orderBy('origin_province')->pluck('origin_province'),
            'filters' => $filters,
        ]);
    }

    public function product(Product $product)
    {
        abort_unless($product->status === 'active' && $product->store->status === 'approved', 404);
        $product->load('store', 'category', 'faqs', 'verifiedCertifications');
        $reviews = $product->reviews()->with('user')->latest()->limit(20)->get();

        $related = Product::visible()->with('store', 'category', 'verifiedCertifications')
            ->where('id', '!=', $product->id)
            ->where(fn ($q) => $q->where('origin_province', $product->origin_province)->orWhere('category_id', $product->category_id))
            ->orderByDesc('sold_count')->limit(4)->get();

        return view('shop.product', compact('product', 'related', 'reviews'));
    }

    public function store(Store $store)
    {
        abort_unless($store->status === 'approved', 404);
        $products = $store->products()->visible()->with('store', 'category', 'verifiedCertifications')->orderByDesc('sold_count')->get();

        return view('shop.store', compact('store', 'products'));
    }
}
