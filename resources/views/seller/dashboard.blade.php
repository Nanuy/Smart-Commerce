@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Overview')
@section('actions')<a class="btn" href="{{ route('seller.products.create') }}"><x-icon name="plus" /> Add product</a>@endsection
@section('content')
<div class="stats">
    <a href="{{ route('seller.orders.index', ['tab' => 'paid']) }}" @class(['stat', 'is-alert' => $stats['to_pack']])><div class="label">To pack</div><div class="value">{{ $stats['to_pack'] }}</div><div class="sub">Paid orders waiting</div></a>
    <a href="{{ route('seller.orders.index', ['tab' => 'processing']) }}" class="stat"><div class="label">To ship</div><div class="value">{{ $stats['to_ship'] }}</div><div class="sub">Packed, need tracking no.</div></a>
    <a href="{{ route('seller.products.index') }}" class="stat"><div class="label">Active products</div><div class="value">{{ $stats['active_products'] }}</div></a>
    <div class="stat"><div class="label">Sales, last 30 days</div><div class="value" style="font-size:1.3rem">{{ rupiah($stats['sales_30d']) }}</div><div class="sub">Products only, excl. shipping</div></div>
</div>

@if ($stats['active_products'] === 0)
    <div class="alert alert-info"><x-icon name="spark" /> <span>Welcome! Add your first product so buyers and the assistant can find it. Include the city it comes from and a short local story.</span></div>
@endif

<div class="split">
    <section class="card card-flush">
        <div class="card-head"><h2>Next orders to handle</h2><a href="{{ route('seller.orders.index') }}">All orders</a></div>
        @forelse ($recent as $order)
            <a class="row-between" href="{{ route('seller.orders.show', $order) }}" style="padding:12px 20px; border-top:1px solid var(--line); color:inherit">
                <div><strong>{{ $order->code }}</strong> <span class="muted">· {{ $order->buyer->name }}</span>
                    <div class="muted" style="font-size:.85rem">{{ $n = $order->items->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $n) }} · paid {{ $order->paid_at?->diffForHumans() }}</div></div>
                @include('partials.status', ['status' => $order->status, 'label' => $order->label()])
            </a>
        @empty
            <div class="empty"><x-icon name="package" /><p>No orders waiting. Nice work.</p></div>
        @endforelse
    </section>
    <section class="card card-flush">
        <div class="card-head"><h2>Low stock</h2></div>
        @forelse ($lowStock as $p)
            <a class="row-between" href="{{ route('seller.products.edit', $p) }}" style="padding:12px 20px; border-top:1px solid var(--line); color:inherit">
                <span>{{ $p->name }}</span><span @class(['stock-low' => $p->stock === 0])>{{ $p->stock === 0 ? 'Sold out' : $p->stock.' left' }}</span>
            </a>
        @empty
            <div class="empty"><p>All products have healthy stock.</p></div>
        @endforelse
    </section>
</div>
@endsection
