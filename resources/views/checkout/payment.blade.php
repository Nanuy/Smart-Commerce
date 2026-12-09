@extends('layouts.app')
@section('title', 'Payment')
@section('content')
<div class="container">
    <div class="page-head">
        <div class="steps"><span class="is-done">1. Cart</span><span class="is-done">2. Address & review</span><span class="is-current">3. Payment</span></div>
        <h1>Payment</h1>
    </div>

    <div class="two-col">
        <section class="card">
            @if ($checkout->payment_status === 'unpaid' && $checkout->expires_at->isFuture())
                @if (session('payment_failed'))
                    <div class="alert alert-error"><x-icon name="alert" /> {{ session('payment_failed') }}</div>
                @endif
                <div class="alert alert-info"><x-icon name="clock" />
                    <span>Pay within <span class="countdown" data-deadline="{{ $checkout->expires_at->toIso8601String() }}">{{ now()->diff($checkout->expires_at)->format('%I:%S') }}</span>. After that the order is cancelled and items are released.</span></div>

                <form method="POST" action="{{ route('checkout.pay', $checkout) }}">
                    @csrf
                    <fieldset style="border:0;padding:0;margin:0">
                        <legend><h2>Choose a payment method</h2></legend>
                        <div class="pay-methods">
                            @foreach ($methods as $key => $name)
                                <label class="pay-method"><input type="radio" name="method" value="{{ $key }}" @checked($loop->first)>{{ $name }}</label>
                            @endforeach
                        </div>
                    </fieldset>
                    <div class="sim-note" style="margin-bottom:16px"><strong>Simulated payment.</strong> No real money moves. Use the second button to test what happens when a payment is declined.</div>
                    <div class="row">
                        <button class="btn btn-gold" name="outcome" value="success" type="submit">Pay {{ rupiah($checkout->grand_total) }}</button>
                        <button class="btn btn-outline" name="outcome" value="fail" type="submit">Simulate declined payment</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('checkout.cancel', $checkout) }}" style="margin-top:18px" data-confirm="Cancel this checkout? Your items will be released.">
                    @csrf <button class="btn btn-danger btn-sm" type="submit">Cancel checkout</button>
                </form>
            @elseif ($checkout->payment_status === 'paid')
                <div class="alert alert-success"><x-icon name="check" /> This checkout is already paid.</div>
                <a class="btn" href="{{ route('orders.index') }}">View my orders</a>
            @else
                <div class="alert alert-warn"><x-icon name="alert" /> This checkout was cancelled{{ $checkout->expires_at->isPast() ? ' because the payment window expired' : '' }}. Items were released back to the sellers.</div>
                <a class="btn" href="{{ route('home') }}">Continue shopping</a>
            @endif
        </section>

        <aside class="card summary">
            <h2>{{ $checkout->code }}</h2>
            @foreach ($checkout->orders as $order)
                <div style="margin-bottom:12px">
                    <strong style="font-size:.9rem">{{ $order->store->name }}</strong>
                    @foreach ($order->items as $item)
                        <div class="summary-row" style="padding:2px 0"><span class="muted">{{ $item->quantity }} × {{ $item->product_name }}</span><span>{{ rupiah($item->line_total) }}</span></div>
                    @endforeach
                    <div class="summary-row" style="padding:2px 0"><span class="muted">Shipping</span><span>{{ rupiah($order->shipping_fee) }}</span></div>
                </div>
            @endforeach
            <div class="summary-row total"><span>Total</span><span>{{ rupiah($checkout->grand_total) }}</span></div>
            <p class="muted" style="font-size:.8rem;margin:10px 0 0">Deliver to: {{ $checkout->shipping_address }}</p>
        </aside>
    </div>
</div>
<script>
    (function () {
        const el = document.querySelector('[data-deadline]');
        if (!el) return;
        const end = new Date(el.dataset.deadline).getTime();
        const tick = () => {
            const s = Math.max(0, Math.round((end - Date.now()) / 1000));
            el.textContent = String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0');
            if (s === 0) location.reload(); else setTimeout(tick, 1000);
        };
        tick();
    })();
</script>
@endsection
