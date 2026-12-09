@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Orders')
@section('content')
<nav class="tabs" aria-label="Order status">
    @foreach ($tabs as $key => $label)
        <a href="{{ route('seller.orders.index', ['tab' => $key]) }}" @class(['is-active' => $tab === $key])>{{ $label }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>
@if ($tab === 'unpaid')
    <div class="alert alert-info"><x-icon name="clock" /> These buyers have not paid yet. Don't pack them; they cancel automatically if unpaid.</div>
@endif
<div class="card card-flush">
    @if ($orders->isEmpty())
        <div class="empty"><x-icon name="package" /><p>No orders in "{{ $tabs[$tab] }}".</p></div>
    @else
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Order</th><th>Buyer</th><th>Items</th><th class="num">Total</th><th>{{ in_array($tab, ['paid', 'processing']) ? 'Paid' : 'Updated' }}</th><th></th></tr></thead>
        <tbody>
        @foreach ($orders as $o)
            <tr>
                <td><a href="{{ route('seller.orders.show', $o) }}"><strong>{{ $o->code }}</strong></a></td>
                <td>{{ $o->buyer->name }}</td>
                <td>{{ $o->items->map(fn ($i) => $i->quantity.'× '.$i->product_name)->implode(', ') }}</td>
                <td class="num">{{ rupiah($o->total) }}</td>
                <td>{{ (in_array($tab, ['paid', 'processing']) ? $o->paid_at : $o->updated_at)?->diffForHumans() }}</td>
                <td><div class="actions">
                    @if ($o->status === 'paid')
                        <form method="POST" action="{{ route('seller.orders.advance', $o) }}">@csrf <button class="btn btn-sm" type="submit">Start packing</button></form>
                    @elseif ($o->status === 'processing')
                        <a class="btn btn-sm" href="{{ route('seller.orders.show', $o) }}">Add tracking</a>
                    @else
                        <a class="btn btn-outline btn-sm" href="{{ route('seller.orders.show', $o) }}">View</a>
                    @endif
                </div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
@include('partials.pagination', ['paginator' => $orders])
@endsection
