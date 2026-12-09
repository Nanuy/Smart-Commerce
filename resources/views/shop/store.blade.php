@extends('layouts.app')
@section('title', $store->name)
@section('content')
<div class="container">
    <div class="page-head">
        <div class="store-strip" style="padding:20px">
            <span class="avatar" style="width:64px;height:64px;font-size:1.5rem">{{ mb_substr($store->name, 0, 1) }}</span>
            <div class="grow">
                <h1 style="margin:0">{{ $store->name }}</h1>
                <div class="muted"><x-icon name="pin" size="sm" /> {{ $store->city }}, {{ $store->province }} · Verified local producer since {{ $store->approved_at?->format('M Y') }}</div>
                @if ($store->bio) <p style="margin:8px 0 0">{{ $store->bio }}</p> @endif
            </div>
        </div>
    </div>
    <section class="section">
        <h2>{{ $products->count() }} {{ \Illuminate\Support\Str::plural('product', $products->count()) }}</h2>
        <div class="product-grid">
            @foreach ($products as $product)
                @include('partials.product-card')
            @endforeach
        </div>
    </section>
</div>
@endsection
