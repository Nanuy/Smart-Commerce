@extends('layouts.app')
@section('title', 'My orders')
@section('content')
<div class="container" style="padding-bottom:60px">
    <div class="page-head"><h1>My orders</h1></div>
    <nav class="tabs" aria-label="Order status">
        @foreach ($tabs as $key => $label)
            <a href="{{ route('orders.index', ['tab' => $key]) }}" @class(['is-active' => $tab === $key])>{{ $label }}</a>
        @endforeach
    </nav>

    @forelse ($orders as $order)
        <article class="card card-flush order-card">
            <div class="card-head">
                <div class="row"><x-icon name="store" /> <strong>{{ $order->store->name }}</strong> <span class="muted" style="font-size:.85rem">{{ $order->code }} · {{ $order->created_at->format('d M Y') }}</span></div>
                @include('partials.status', ['status' => $order->status, 'label' => $order->label()])
            </div>
            <div class="order-items">
                @foreach ($order->items as $item)
                    <div class="order-item"><span>{{ $item->quantity }} × {{ $item->product_name }}</span><span>{{ rupiah($item->line_total) }}</span></div>
                @endforeach
            </div>
            <div class="order-foot">
                <span>Total <strong>{{ rupiah($order->total) }}</strong></span>
                <div class="row">
                    @if ($order->status === 'unpaid' && $order->checkout->payment_status === 'unpaid')
                        <a class="btn btn-gold btn-sm" href="{{ route('checkout.payment', $order->checkout) }}">Pay now</a>
                    @endif
                    @if ($order->status === 'shipped')
                        <form method="POST" action="{{ route('orders.received', $order) }}" data-confirm="Confirm you received this order? This tells the seller it arrived safely.">@csrf
                            <button class="btn btn-sm" type="submit">Order received</button></form>
                    @endif
                    <a class="btn btn-outline btn-sm" href="{{ route('orders.show', $order) }}">Details</a>
                </div>
            </div>
        </article>
    @empty
        <div class="card empty"><x-icon name="package" /><h3>No orders here</h3><p>Orders you place will appear here with their status.</p>
            <a class="btn" href="{{ route('home') }}">Start shopping</a></div>
    @endforelse
    @include('partials.pagination', ['paginator' => $orders])
</div>
@endsection
