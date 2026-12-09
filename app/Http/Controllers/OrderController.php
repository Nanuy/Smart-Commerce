<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public const TABS = [
        'all' => 'All', 'unpaid' => 'To pay', 'active' => 'In progress', 'shipped' => 'Shipped',
        'completed' => 'Completed', 'cancelled' => 'Cancelled',
    ];

    public function index(Request $request)
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'all';

        $orders = $request->user()->orders()->with('store', 'items', 'checkout')->latest()
            ->when($tab === 'active', fn ($q) => $q->whereIn('status', ['paid', 'processing']))
            ->when(! in_array($tab, ['all', 'active']), fn ($q) => $q->where('status', $tab))
            ->paginate(10)->withQueryString();

        return view('orders.index', ['orders' => $orders, 'tab' => $tab, 'tabs' => self::TABS]);
    }

    public function show(Request $request, Order $order)
    {
        $this->own($request, $order);

        $order->load('store', 'items.product', 'checkout');

        // The buyer's existing reviews of these products (one per product, from any order).
        $reviews = \App\Models\ProductReview::where('user_id', $request->user()->id)
            ->whereIn('product_id', $order->items->pluck('product_id')->filter())
            ->get()->keyBy('product_id');

        return view('orders.show', ['order' => $order, 'reviews' => $reviews]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $this->own($request, $order);
        $reason = $request->validate(['reason' => 'required|string|max:150'])['reason'];

        try {
            $orders->cancel($order, 'buyer', $reason);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Order cancelled. Items were returned to the seller\'s stock.');
    }

    public function received(Request $request, Order $order, OrderService $orders)
    {
        $this->own($request, $order);

        try {
            $orders->advance($order, 'completed');
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', 'Thanks for confirming! The order is now completed.');
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);
    }
}
