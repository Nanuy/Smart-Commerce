<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $bot = ChatMessage::where('sender', 'bot');
        $searches = (clone $bot)->where('intent', 'product_search');
        $rated = (clone $bot)->whereNotNull('rating');

        return view('admin.dashboard', [
            'stats' => [
                'users' => User::where('role', 'user')->count(),
                'sellers' => Store::where('status', 'approved')->count(),
                'pending' => Store::where('status', 'pending')->count(),
                'products' => Product::where('status', 'active')->count(),
                'orders_30d' => Order::where('created_at', '>=', now()->subDays(30))->whereNot('status', 'cancelled')->count(),
                'gmv_30d' => Order::whereIn('status', ['paid', 'processing', 'shipped', 'completed'])->where('paid_at', '>=', now()->subDays(30))->sum('total'),
            ],
            'chat' => [
                'messages' => (clone $bot)->count(),
                'zero_rate' => ($n = (clone $searches)->count()) ? round((clone $searches)->where(fn ($q) => $q->where('result_count', 0)->orWhere('relaxed', true))->count() / $n * 100) : 0,
                'helpful_rate' => ($r = (clone $rated)->count()) ? round((clone $rated)->where('rating', 1)->count() / $r * 100) : null,
                'rated' => $r,
                'intents' => (clone $bot)->selectRaw('intent, count(*) as n')->groupBy('intent')->orderByDesc('n')->pluck('n', 'intent'),
            ],
            // What buyers asked for but did not find: a to-do list for recruiting sellers.
            'unmet' => ChatMessage::where('sender', 'buyer')->where('intent', 'product_search')
                ->where(fn ($q) => $q->where('result_count', 0)->orWhere('relaxed', true))
                ->latest()->limit(8)->pluck('message'),
            'recentOrders' => Order::with('store', 'buyer')->latest()->limit(6)->get(),
        ]);
    }
}
