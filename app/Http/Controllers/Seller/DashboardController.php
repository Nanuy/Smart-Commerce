<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $store = $request->user()->store;
        $orders = $store->orders();

        return view('seller.dashboard', [
            'store' => $store,
            'stats' => [
                'to_pack' => (clone $orders)->where('status', 'paid')->count(),
                'to_ship' => (clone $orders)->where('status', 'processing')->count(),
                'active_products' => $store->products()->where('status', 'active')->count(),
                'sales_30d' => (clone $orders)->whereIn('status', ['paid', 'processing', 'shipped', 'completed'])
                    ->where('paid_at', '>=', now()->subDays(30))->sum('subtotal'),
            ],
            'lowStock' => $store->products()->where('status', 'active')->where('stock', '<=', 5)->orderBy('stock')->limit(5)->get(),
            'recent' => (clone $orders)->with('buyer', 'items')->whereIn('status', ['paid', 'processing'])->oldest('paid_at')->limit(5)->get(),
        ]);
    }
}
