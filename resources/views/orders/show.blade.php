@extends('layouts.app')
@section('title', 'Order '.$order->code)
@section('content')
<div class="container" style="padding-bottom:60px">
    <div class="page-head row-between">
        <div><a href="{{ route('orders.index') }}">‹ My orders</a><h1 style="margin-top:6px">Order {{ $order->code }}</h1>
            <span class="muted">from {{ $order->store->name }} · placed {{ $order->created_at->format('d M Y, H:i') }}</span></div>
        @include('partials.status', ['status' => $order->status, 'label' => $order->label()])
    </div>

    <div class="two-col">
        <div class="stack">
            <section class="card">@include('orders._timeline')</section>

            @if ($order->status === 'shipped')
                <section class="card row-between">
                    <div><strong>On its way</strong><div class="muted">Tracking number: {{ $order->tracking_number }}. Auto-completes {{ \App\Models\Order::AUTO_COMPLETE_DAYS }} days after shipping if you don't confirm.</div></div>
                    <form method="POST" action="{{ route('orders.received', $order) }}" data-confirm="Confirm you received this order?">@csrf
                        <button class="btn" type="submit"><x-icon name="check" /> Order received</button></form>
                </section>
            @endif

            <section class="card card-flush">
                <div class="card-head"><h2>Items</h2></div>
                <div class="order-items">
                    @foreach ($order->items as $item)
                        <div class="order-item">
                            <span>{{ $item->quantity }} × @if ($item->product && $item->product->status === 'active')<a href="{{ route('products.show', $item->product) }}">{{ $item->product_name }}</a>@else{{ $item->product_name }}@endif
                                <span class="muted">({{ rupiah($item->price_at_purchase) }} each)</span></span>
                            <span>{{ rupiah($item->line_total) }}</span>
                        </div>
                    @endforeach
                </div>
            </section>

            @if ($order->status === 'completed')
                <section class="card">
                    <h2>Review your items</h2>
                    <p class="muted">Your review helps other buyers and the local producer. You can review each product once.</p>
                    @foreach ($order->items as $item)
                        @continue(! $item->product)
                        @php($review = $reviews[$item->product_id] ?? null)
                        <div class="review-item">
                            <strong>{{ $item->product_name }}</strong>
                            @if ($review)
                                <div class="row" style="gap:8px; margin-top:4px">
                                    @include('partials.stars', ['rating' => $review->rating])
                                    <span class="muted" style="font-size:.85rem">You reviewed this on {{ $review->created_at->format('d M Y') }}</span>
                                </div>
                                @if ($review->comment) <p style="margin:6px 0 0">{{ $review->comment }}</p> @endif
                                @if ($review->seller_reply)
                                    <div class="seller-reply"><strong>Reply from {{ $order->store->name }}</strong> {{ $review->seller_reply }}</div>
                                @endif
                            @else
                                <form method="POST" action="{{ route('reviews.store', [$order, $item->product]) }}" class="review-form" novalidate>
                                    @csrf
                                    <fieldset class="star-input">
                                        <legend class="sr-only">Rating for {{ $item->product_name }}</legend>
                                        @for ($s = 5; $s >= 1; $s--)
                                            <input type="radio" id="r{{ $item->id }}-{{ $s }}" name="rating" value="{{ $s }}" required>
                                            <label for="r{{ $item->id }}-{{ $s }}" title="{{ $s }} {{ \Illuminate\Support\Str::plural('star', $s) }}">★</label>
                                        @endfor
                                    </fieldset>
                                    <label class="sr-only" for="c{{ $item->id }}">Comment</label>
                                    <textarea id="c{{ $item->id }}" class="textarea" name="comment" maxlength="{{ \App\Models\ProductReview::MAX_COMMENT }}" rows="2"
                                              placeholder="What did you like? (optional, max {{ \App\Models\ProductReview::MAX_COMMENT }} characters)"></textarea>
                                    <button class="btn btn-sm" type="submit">Post review</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </section>
            @endif

            @if ($order->canBeCancelledByBuyer())
                <section class="card">
                    <h3>Need to cancel?</h3>
                    <p class="muted">You can cancel until {{ $order->store->name }} starts packing.</p>
                    <form method="POST" action="{{ route('orders.cancel', $order) }}" class="row" data-confirm="Cancel this order?">
                        @csrf
                        <label class="sr-only" for="reason">Reason</label>
                        <select id="reason" name="reason" class="select" style="width:auto" required>
                            <option>Changed my mind</option><option>Ordered by mistake</option><option>Found a better price</option><option>Delivery takes too long</option>
                        </select>
                        <button class="btn btn-danger" type="submit">Cancel order</button>
                    </form>
                </section>
            @endif
        </div>

        <aside class="card summary">
            <h2>Payment</h2>
            <div class="summary-row"><span>Products</span><span>{{ rupiah($order->subtotal) }}</span></div>
            <div class="summary-row"><span>Shipping</span><span>{{ rupiah($order->shipping_fee) }}</span></div>
            <div class="summary-row total"><span>Total</span><span>{{ rupiah($order->total) }}</span></div>
            @if ($order->status === 'unpaid' && $order->checkout->payment_status === 'unpaid')
                <a class="btn btn-gold btn-block" style="margin-top:12px" href="{{ route('checkout.payment', $order->checkout) }}">Pay now</a>
            @endif
            <h3 style="margin-top:20px">Delivery address</h3>
            <p class="muted" style="font-size:.9rem">{{ $order->checkout->shipping_address }}</p>
        </aside>
    </div>
</div>
@endsection
