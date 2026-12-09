@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Products')
@section('actions')<a class="btn" href="{{ route('seller.products.create') }}"><x-icon name="plus" /> Add product</a>@endsection
@section('content')
<nav class="tabs" aria-label="Product status">
    @foreach (['active' => 'Visible', 'hidden' => 'Hidden', 'archived' => 'Archived', 'removed' => 'Removed by admin'] as $key => $label)
        <a href="{{ route('seller.products.index', ['status' => $key]) }}" @class(['is-active' => $status === $key])>{{ $label }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>
<div class="card card-flush">
    @if ($products->isEmpty())
        <div class="empty"><x-icon name="list" /><p>No products here.</p>
            @if ($status === 'active') <a class="btn" href="{{ route('seller.products.create') }}">Add your first product</a> @endif</div>
    @else
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Product</th><th>Origin</th><th class="num">Price</th><th class="num">Stock</th><th class="num">Sold</th><th></th></tr></thead>
        <tbody>
        @foreach ($products as $p)
            <tr>
                <td><div class="cell-product"><span class="thumb">@include('partials.tile', ['product' => $p])</span>
                    <div><strong>{{ $p->name }}</strong><div class="muted" style="font-size:.8rem">{{ $p->category->name }}</div>
                        @if ($p->removal_reason) <div class="error-text">Removed: {{ $p->removal_reason }}</div> @endif</div></div></td>
                <td>{{ $p->origin_city }}<div class="muted" style="font-size:.8rem">{{ $p->origin_province }}</div></td>
                <td class="num">{{ rupiah($p->price) }}</td>
                <td class="num"><span @class(['stock-low' => $p->stock <= 5])>{{ $p->stock }}</span></td>
                <td class="num">{{ $p->sold_count }}</td>
                <td><div class="actions">
                    @if ($p->status !== 'removed')
                        <a class="btn btn-outline btn-sm" href="{{ route('seller.products.edit', $p) }}">Edit</a>
                        @foreach (['active' => 'Show', 'hidden' => 'Hide', 'archived' => 'Archive'] as $to => $label)
                            @continue($p->status === $to)
                            <form method="POST" action="{{ route('seller.products.status', $p) }}" @if ($to === 'archived') data-confirm="Archive {{ $p->name }}? Buyers won't see it, but past orders keep it." @endif>
                                @csrf @method('PATCH') <input type="hidden" name="status" value="{{ $to }}">
                                <button class="btn btn-ghost btn-sm" type="submit">{{ $label }}</button></form>
                        @endforeach
                    @endif
                </div></td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
    @endif
</div>
@include('partials.pagination', ['paginator' => $products])
<p class="muted" style="font-size:.85rem; margin-top:14px">Products are never deleted, so your past orders always show what was sold. Archive a product you no longer make.</p>
@endsection
