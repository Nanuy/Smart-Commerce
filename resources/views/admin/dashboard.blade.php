@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Overview')
@section('content')
<div class="stats">
    <a href="{{ route('admin.sellers.index') }}" @class(['stat', 'is-alert' => $stats['pending']])><div class="label">Stores to verify</div><div class="value">{{ $stats['pending'] }}</div></a>
    <div class="stat"><div class="label">Active sellers</div><div class="value">{{ $stats['sellers'] }}</div></div>
    <div class="stat"><div class="label">Users</div><div class="value">{{ $stats['users'] }}</div></div>
    <div class="stat"><div class="label">Live products</div><div class="value">{{ $stats['products'] }}</div></div>
    <div class="stat"><div class="label">Orders, 30 days</div><div class="value">{{ $stats['orders_30d'] }}</div></div>
    <div class="stat"><div class="label">Paid value, 30 days</div><div class="value" style="font-size:1.25rem">{{ rupiah($stats['gmv_30d']) }}</div></div>
</div>

<h2>Chatbot performance</h2>
<p class="muted">Evidence for objective 4: how well the assistant helps buyers find local products.</p>
<div class="stats">
    <div class="stat"><div class="label">Assistant replies</div><div class="value">{{ $chat['messages'] }}</div></div>
    <div class="stat"><div class="label">Searches with no exact match</div><div class="value">{{ $chat['zero_rate'] }}%</div><div class="sub">Lower is better</div></div>
    <div class="stat"><div class="label">Rated helpful</div><div class="value">{{ $chat['helpful_rate'] === null ? '–' : $chat['helpful_rate'].'%' }}</div><div class="sub">{{ $chat['rated'] }} ratings</div></div>
</div>

<div class="split split-even">
    <section class="card">
        <h3>What buyers ask for</h3>
        @php($max = max(1, $chat['intents']->max() ?? 1))
        <div class="bars">
            @forelse ($chat['intents'] as $intent => $n)
                <div class="bar-row"><span>{{ str_replace('_', ' ', ucfirst($intent ?? 'unknown')) }}</span>
                    <span class="bar-track"><span class="bar-fill" style="width: {{ round($n / $max * 100) }}%; display:block"></span></span><strong>{{ $n }}</strong></div>
            @empty
                <p class="muted">No conversations yet.</p>
            @endforelse
        </div>
    </section>
    <section class="card">
        <h3>Unmet demand</h3>
        <p class="muted" style="font-size:.85rem">Searches with no exact match. Use these to recruit sellers in those regions.</p>
        <ul class="unmet-list">
            @forelse ($unmet as $q) <li>“{{ $q }}”</li> @empty <li class="muted">Nothing yet.</li> @endforelse
        </ul>
    </section>
</div>

<section class="card card-flush" style="margin-top:20px">
    <div class="card-head"><h2>Recent orders</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Order</th><th>Store</th><th>Buyer</th><th class="num">Total</th><th>Status</th><th>Placed</th></tr></thead>
        <tbody>
        @foreach ($recentOrders as $o)
            <tr><td>{{ $o->code }}</td><td>{{ $o->store->name }}</td><td>{{ $o->buyer->name }}</td><td class="num">{{ rupiah($o->total) }}</td>
                <td>@include('partials.status', ['status' => $o->status, 'label' => $o->label()])</td><td>{{ $o->created_at->diffForHumans() }}</td></tr>
        @endforeach
        </tbody>
    </table></div>
</section>
@endsection
