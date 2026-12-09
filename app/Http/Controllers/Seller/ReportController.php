<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Sales reports for the seller's own store. Revenue = product subtotal, shipping excluded. */
class ReportController extends Controller
{
    /** Orders that count as a sale. Unpaid and cancelled orders are excluded. */
    public const SOLD = ['paid', 'processing', 'shipped', 'completed'];

    public const PERIODS = [30, 90];

    public function __invoke(Request $request)
    {
        $store = $request->user()->store;
        $days = in_array((int) $request->query('days'), self::PERIODS, true) ? (int) $request->query('days') : 30;
        $from = CarbonImmutable::now()->subDays($days)->startOfDay();

        $orders = $store->orders()->whereIn('status', self::SOLD)->where('paid_at', '>=', $from)
            ->with('checkout:id,shipping_province')->get(['id', 'checkout_id', 'buyer_id', 'subtotal', 'paid_at']);

        // Revenue per week (Monday start), including empty weeks so the chart has no gaps.
        $weeks = [];
        for ($w = $from->startOfWeek(); $w->lte(now()); $w = $w->addWeek()) {
            $weeks[$w->toDateString()] = ['start' => $w, 'revenue' => 0, 'orders' => 0];
        }
        foreach ($orders as $o) {
            $key = CarbonImmutable::parse($o->paid_at)->startOfWeek()->toDateString();
            if (isset($weeks[$key])) {
                $weeks[$key]['revenue'] += $o->subtotal;
                $weeks[$key]['orders']++;
            }
        }
        $maxWeek = max(1, ...array_column($weeks, 'revenue'));

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.store_id', $store->id)
            ->whereIn('orders.status', self::SOLD)
            ->where('orders.paid_at', '>=', $from)
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->selectRaw('order_items.product_id, order_items.product_name, sum(order_items.quantity) as qty, sum(order_items.line_total) as revenue')
            ->orderByDesc('qty')->orderByDesc('revenue')
            ->limit(5)->get();

        $provinces = $orders->groupBy(fn ($o) => $o->checkout?->shipping_province ?? 'Unknown')
            ->map(fn ($group, $province) => (object) [
                'province' => $province,
                'orders' => $group->count(),
                'buyers' => $group->pluck('buyer_id')->unique()->count(),
                'revenue' => $group->sum('subtotal'),
            ])
            ->sortByDesc('revenue')->values();

        $revenue = $orders->sum('subtotal');

        return view('seller.reports', [
            'days' => $days,
            'from' => $from,
            'weeks' => array_values($weeks),
            'maxWeek' => $maxWeek,
            'topProducts' => $topProducts,
            'maxQty' => max(1, (int) $topProducts->max('qty')),
            'provinces' => $provinces,
            'totals' => [
                'revenue' => $revenue,
                'orders' => $orders->count(),
                'buyers' => $orders->pluck('buyer_id')->unique()->count(),
                'average' => $orders->count() ? intdiv($revenue, $orders->count()) : 0,
            ],
        ]);
    }
}
