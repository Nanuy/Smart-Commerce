<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\Request;

class SellerController extends Controller
{
    public function index(Request $request)
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected', 'suspended']) ? $request->query('status') : 'pending';

        return view('admin.sellers', [
            'stores' => Store::with('owner')->withCount('products')->where('status', $status)->latest()->paginate(15)->withQueryString(),
            'status' => $status,
            'counts' => Store::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status'),
        ]);
    }

    public function decide(Request $request, Store $store)
    {
        $data = $request->validate([
            'decision' => 'required|in:approved,rejected,suspended',
            'reason' => 'required_unless:decision,approved|nullable|string|max:200',
        ], ['reason.required_unless' => 'Give the seller a reason so they know what to fix.']);

        $store->update([
            'status' => $data['decision'],
            'status_reason' => $data['reason'] ?? null,
            'approved_at' => $data['decision'] === 'approved' ? now() : $store->approved_at,
        ]);

        $store->owner->sendNotice(
            ['approved' => 'Your store is approved', 'rejected' => 'Store application not approved', 'suspended' => 'Your store is suspended'][$data['decision']],
            $data['decision'] === 'approved' ? "{$store->name} is live. Add your first product." : ($data['reason'] ?? ''),
            route('seller.status'),
        );

        return back()->with('status', "{$store->name} is now {$data['decision']}.");
    }
}
