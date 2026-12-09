<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\Request;
use InvalidArgumentException;

class OrderController extends Controller
{
    public const TABS = ['paid' => 'To pack', 'processing' => 'To ship', 'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled', 'unpaid' => 'Awaiting payment'];

    public function index(Request $request)
    {
        $store = $request->user()->store;
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'paid';

        return view('seller.orders.index', [
            'orders' => $store->orders()->with('buyer', 'items')->where('status', $tab)
                ->orderBy($tab === 'paid' || $tab === 'processing' ? 'paid_at' : 'updated_at', $tab === 'paid' || $tab === 'processing' ? 'asc' : 'desc')
                ->paginate(15)->withQueryString(),
            'tab' => $tab,
            'tabs' => self::TABS,
            'counts' => $store->orders()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function show(Request $request, Order $order)
    {
        $this->own($request, $order);

        return view('seller.orders.show', ['order' => $order->load('buyer', 'items', 'checkout')]);
    }

    public function advance(Request $request, Order $order, OrderService $orders)
    {
        $this->own($request, $order);
        $next = $order->nextSellerStatus();
        $data = $request->validate(['tracking_number' => $next === 'shipped' ? 'required|string|max:40' : 'nullable']);

        try {
            $orders->advance($order, $next ?? 'invalid', $data['tracking_number'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', "Order {$order->code} marked as ".strtolower($order->label()).'.');
    }

    public function cancel(Request $request, Order $order, OrderService $orders)
    {
        $this->own($request, $order);
        $reason = $request->validate(['reason' => 'required|string|max:150'])['reason'];
        abort_unless($order->status === 'paid', 403, 'Sellers can cancel only paid orders that are not yet being packed.');
        $orders->cancel($order, 'seller', $reason);

        return back()->with('status', 'Order cancelled and the buyer was notified.');
    }

    private function own(Request $request, Order $order): void
    {
        abort_unless($order->store_id === $request->user()->store->id, 404);
    }
}
