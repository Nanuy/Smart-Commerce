@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Order '.$order->code)
@section('actions')@include('partials.status', ['status' => $order->status, 'label' => $order->label()])@endsection
@section('content')
<div class="two-col" style="padding-bottom:0">
    <div class="stack">
        <section class="card">@include('orders._timeline')</section>

        @if ($order->status === 'paid')
            <section class="card row-between">
                <div><strong>Ready to pack</strong><div class="muted">Let the buyer know you've started. After this they can no longer cancel.</div></div>
                <form method="POST" action="{{ route('seller.orders.advance', $order) }}">@csrf <button class="btn" type="submit"><x-icon name="package" /> Start packing</button></form>
            </section>
        @elseif ($order->status === 'processing')
            <section class="card">
                <h3>Ship this order</h3>
                <form method="POST" action="{{ route('seller.orders.advance', $order) }}" class="row" novalidate>
                    @csrf
                    <div class="grow"><label class="sr-only" for="tracking_number">Tracking number</label>
                        <input id="tracking_number" class="input @error('tracking_number') is-invalid @enderror" name="tracking_number" value="{{ old('tracking_number') }}" placeholder="Courier tracking number (e.g. JNE0012345678)" required>
                        @error('tracking_number') <span class="error-text">{{ $message }}</span> @enderror</div>
                    <button class="btn" type="submit"><x-icon name="truck" /> Mark as shipped</button>
                </form>
            </section>
        @endif

        <section class="card card-flush">
            <div class="card-head"><h2>Items to pack</h2></div>
            <div class="order-items">
                @foreach ($order->items as $item)
                    <div class="order-item"><span><strong>{{ $item->quantity }} ×</strong> {{ $item->product_name }}</span><span>{{ rupiah($item->line_total) }}</span></div>
                @endforeach
            </div>
        </section>

        @if ($order->status === 'paid')
            <details class="card">
                <summary style="cursor:pointer; font-weight:600">Can't fulfil this order?</summary>
                <form method="POST" action="{{ route('seller.orders.cancel', $order) }}" class="row" style="margin-top:12px" data-confirm="Cancel this paid order? The buyer will be notified and refunded.">
                    @csrf
                    <select name="reason" class="select" style="width:auto" required>
                        <option>Out of stock</option><option>Unable to ship to this address</option><option>Product damaged</option>
                    </select>
                    <button class="btn btn-danger" type="submit">Cancel order</button>
                </form>
            </details>
        @endif
    </div>
    <aside class="card summary">
        <h2>Ship to</h2>
        <p style="font-size:.92rem">{{ $order->checkout->shipping_address }}</p>
        <div class="summary-row"><span>Products</span><span>{{ rupiah($order->subtotal) }}</span></div>
        <div class="summary-row"><span>Shipping paid by buyer</span><span>{{ rupiah($order->shipping_fee) }}</span></div>
        <div class="summary-row total"><span>Order total</span><span>{{ rupiah($order->total) }}</span></div>
        @if ($order->tracking_number) <p class="muted" style="margin-top:10px">Tracking: <strong>{{ $order->tracking_number }}</strong></p> @endif
    </aside>
</div>
@endsection
