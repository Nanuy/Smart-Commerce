<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->query('q');
        $status = in_array($request->query('status'), ['active', 'hidden', 'archived', 'removed']) ? $request->query('status') : 'active';

        return view('admin.products', [
            'products' => Product::with('store', 'category')->where('status', $status)
                ->when($q, fn ($w) => $w->where('name', 'like', "%$q%"))
                ->latest()->paginate(20)->withQueryString(),
            'q' => $q,
            'status' => $status,
        ]);
    }

    /** Moderation hides the listing with a reason; it never deletes, so orders keep their history. */
    public function remove(Request $request, Product $product)
    {
        $reason = $request->validate(['reason' => 'required|string|max:200'])['reason'];
        $product->update(['status' => 'removed', 'removal_reason' => $reason]);
        $product->store->owner->sendNotice('Product removed by admin', "{$product->name}: {$reason}", route('seller.products.index', ['status' => 'removed']));

        return back()->with('status', "{$product->name} was removed.");
    }

    public function restore(Product $product)
    {
        $product->update(['status' => 'hidden', 'removal_reason' => null]);
        $product->store->owner->sendNotice('Product restored', "{$product->name} was restored. It is hidden until you make it visible.", route('seller.products.index', ['status' => 'hidden']));

        return back()->with('status', "{$product->name} was restored as hidden.");
    }
}
