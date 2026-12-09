@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Product moderation')
@section('actions')
<form class="row" action="{{ route('admin.products.index') }}"><input type="hidden" name="status" value="{{ $status }}"><label class="sr-only" for="pq">Search</label>
    <input id="pq" class="input" name="q" value="{{ $q }}" placeholder="Product name" style="width:220px"><button class="btn btn-outline">Search</button></form>
@endsection
@section('content')
<nav class="tabs">
    @foreach (['active' => 'Live', 'hidden' => 'Hidden by seller', 'archived' => 'Archived', 'removed' => 'Removed'] as $key => $label)
        <a href="{{ route('admin.products.index', ['status' => $key]) }}" @class(['is-active' => $status === $key])>{{ $label }}</a>
    @endforeach
</nav>
<div class="card card-flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>Product</th><th>Store</th><th>Origin</th><th class="num">Price</th><th></th></tr></thead>
    <tbody>
    @forelse ($products as $p)
        <tr>
            <td><div class="cell-product"><span class="thumb">@include('partials.tile', ['product' => $p])</span>
                <div>@if ($p->status === 'active')<a href="{{ route('products.show', $p) }}"><strong>{{ $p->name }}</strong></a>@else<strong>{{ $p->name }}</strong>@endif
                    <div class="muted" style="font-size:.8rem">{{ $p->category->name }}</div>
                    @if ($p->removal_reason) <div class="error-text">{{ $p->removal_reason }}</div> @endif</div></div></td>
            <td>{{ $p->store->name }}</td>
            <td>{{ $p->origin_city }}, {{ $p->origin_province }}</td>
            <td class="num">{{ rupiah($p->price) }}</td>
            <td><div class="actions">
                @if ($p->status === 'removed')
                    <form method="POST" action="{{ route('admin.products.restore', $p) }}">@csrf <button class="btn btn-outline btn-sm">Restore</button></form>
                @else
                    <form method="POST" action="{{ route('admin.products.remove', $p) }}" class="reason-form">@csrf
                        <select class="select" name="reason" aria-label="Reason" style="padding:6px 10px; font-size:.85rem; width:auto">
                            <option>Not a local product</option><option>Prohibited item</option><option>Misleading description</option><option>Duplicate listing</option>
                        </select>
                        <button class="btn btn-danger btn-sm" type="submit">Remove</button></form>
                @endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="5"><div class="empty">No products here.</div></td></tr>
    @endforelse
    </tbody>
</table></div></div>
@include('partials.pagination', ['paginator' => $products])
@endsection
