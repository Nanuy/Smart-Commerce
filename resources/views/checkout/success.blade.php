@extends('layouts.app')
@section('title', 'Order placed')
@section('content')
<div class="container" style="max-width:720px; padding-bottom:60px">
    <div class="card" style="text-align:center; padding:36px 24px; margin-top:20px">
        <span class="avatar" style="margin:0 auto 14px; background:var(--green-800); color:#fff; width:56px; height:56px; border-radius:50%"><x-icon name="check" /></span>
        <h1>Payment received</h1>
        <p class="muted">{{ $checkout->code }} · {{ rupiah($checkout->grand_total) }} paid by {{ str_replace('_', ' ', $checkout->payment_method) }}</p>
        <p>Your purchase was split into {{ $checkout->orders->count() }} {{ \Illuminate\Support\Str::plural('order', $checkout->orders->count()) }}, one per store. Each seller ships separately and usually within 2 working days.</p>
    </div>
    <div class="stack" style="margin-top:16px">
        @foreach ($checkout->orders as $order)
            <a class="card row-between" href="{{ route('orders.show', $order) }}" style="color:inherit">
                <div><strong>{{ $order->store->name }}</strong><div class="muted" style="font-size:.85rem">{{ $order->code }} · {{ $n = $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $n) }}</div></div>
                <div class="row">@include('partials.status', ['status' => $order->status, 'label' => $order->label()]) <x-icon name="chevron" /></div>
            </a>
        @endforeach
    </div>
    <div class="row" style="justify-content:center; margin-top:24px">
        <a class="btn btn-outline" href="{{ route('home') }}">Continue shopping</a>
        <a class="btn" href="{{ route('orders.index') }}">Track my orders</a>
    </div>
</div>
@endsection
