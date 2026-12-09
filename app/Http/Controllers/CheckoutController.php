<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Checkout;
use App\Services\CartService;
use App\Services\CheckoutService;
use Illuminate\Http\Request;
use RuntimeException;

class CheckoutController extends Controller
{
    public const PAYMENT_METHODS = ['bank_transfer' => 'Bank transfer', 'ewallet' => 'E-wallet', 'qris' => 'QRIS'];

    public function show(Request $request, CartService $carts)
    {
        $user = $request->user();
        $addresses = $user->addresses()->orderByDesc('is_default')->get();
        $address = $addresses->firstWhere('id', (int) $request->query('address')) ?? $addresses->first();
        $summary = $carts->summary($user, $address);

        if ($summary['groups']->isEmpty()) {
            return redirect()->route('cart.index');
        }
        if ($summary['blocking']) {
            return redirect()->route('cart.index')->with('error', 'Fix the items marked in your cart before checking out.');
        }

        return view('checkout.show', $summary + compact('addresses', 'address'));
    }

    public function place(Request $request, CheckoutService $checkouts)
    {
        $address = Address::where('user_id', $request->user()->id)->findOrFail($request->validate(['address_id' => 'required|integer'])['address_id']);

        try {
            $checkout = $checkouts->placeOrder($request->user(), $address);
        } catch (RuntimeException $e) {
            return redirect()->route('cart.index')->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.payment', $checkout);
    }

    public function payment(Request $request, Checkout $checkout)
    {
        $this->own($request, $checkout);
        $checkout->load('orders.store', 'orders.items');

        return view('checkout.payment', ['checkout' => $checkout, 'methods' => self::PAYMENT_METHODS]);
    }

    /** Simulated gateway. "outcome" lets testers trigger success or failure on purpose. */
    public function pay(Request $request, Checkout $checkout, CheckoutService $checkouts)
    {
        $this->own($request, $checkout);
        $data = $request->validate([
            'method' => 'required|in:'.implode(',', array_keys(self::PAYMENT_METHODS)),
            'outcome' => 'required|in:success,fail',
        ]);

        if ($data['outcome'] === 'fail') {
            return redirect()->route('checkout.payment', $checkout)
                ->with('payment_failed', 'Payment was declined. No money was taken; you can try again or choose another method.');
        }

        try {
            $checkouts->pay($checkout, $data['method']);
        } catch (RuntimeException $e) {
            return redirect()->route('checkout.payment', $checkout)->with('error', $e->getMessage());
        }

        return redirect()->route('checkout.success', $checkout);
    }

    public function success(Request $request, Checkout $checkout)
    {
        $this->own($request, $checkout);
        abort_unless($checkout->payment_status === 'paid', 404);

        return view('checkout.success', ['checkout' => $checkout->load('orders.store', 'orders.items')]);
    }

    public function cancel(Request $request, Checkout $checkout, CheckoutService $checkouts)
    {
        $this->own($request, $checkout);
        if ($checkout->payment_status === 'unpaid') {
            $checkouts->cancel($checkout);
        }

        return redirect()->route('orders.index')->with('status', 'Checkout cancelled and items released.');
    }

    private function own(Request $request, Checkout $checkout): void
    {
        abort_unless($checkout->user_id === $request->user()->id, 404);
    }
}
