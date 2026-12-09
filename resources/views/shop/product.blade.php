@extends('layouts.app', ['chatProduct' => $product->slug])
@section('title', $product->name)
@section('content')
<div class="container">
    <nav class="breadcrumb" aria-label="Breadcrumb">
        <a href="{{ route('home') }}">Home</a> ›
        <a href="{{ route('home', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a> ›
        <a href="{{ route('home', ['province' => $product->origin_province]) }}">{{ $product->origin_province }}</a>
    </nav>

    <div class="pdp">
        <div class="pdp-media">@include('partials.tile')</div>

        <div>
            <span class="badge badge-origin"><x-icon name="pin" size="sm" /> Made in {{ $product->origin_city }}, {{ $product->origin_province }}</span>
            <h1 style="margin-top:10px">{{ $product->name }}</h1>
            <div class="row" style="gap:12px">
                @if ($product->rating_count)
                    <a href="#reviews" style="color:inherit">@include('partials.stars', ['rating' => $product->rating_avg, 'count' => $product->rating_count])</a>
                @else
                    <span class="muted">No reviews yet</span>
                @endif
                <span class="muted">· {{ $product->sold_count }} sold</span>
            </div>
            <div class="pdp-price">{{ rupiah($product->price) }}</div>
            @include('partials.cert-badges', ['showNumber' => true])

            @if ($product->stock > 0)
                <form method="POST" action="{{ route('cart.add', $product) }}" class="row" data-ajax-cart>
                    @csrf
                    <div class="qty">
                        <button type="button" data-step="-1" aria-label="Fewer">−</button>
                        <input type="number" name="quantity" value="1" min="1" max="{{ min($product->stock, 99) }}" aria-label="Quantity">
                        <button type="button" data-step="1" aria-label="More">+</button>
                    </div>
                    <button class="btn" type="submit"><x-icon name="cart" /> Add to cart</button>
                    <span class="muted">{{ $product->stock }} in stock</span>
                </form>
            @else
                <div class="alert alert-warn"><x-icon name="alert" /> Sold out. Ask the assistant for similar products.</div>
            @endif

            <dl class="pdp-facts">
                <dt>Category</dt><dd>{{ $product->category->name }}</dd>
                <dt>Origin</dt><dd>{{ $product->origin_city }}, {{ $product->origin_province }}</dd>
                <dt>Weight</dt><dd>{{ number_format($product->weight_grams) }} g</dd>
                <dt>Ships from</dt><dd>{{ $product->store->city }}, {{ $product->store->province }}</dd>
            </dl>

            @if ($product->local_story)
                <div class="story"><strong>The local story</strong>{{ $product->local_story }}</div>
            @endif

            <div class="store-strip">
                <span class="avatar">{{ mb_substr($product->store->name, 0, 1) }}</span>
                <div class="grow">
                    <strong>{{ $product->store->name }}</strong>
                    <div class="muted" style="font-size:.85rem">{{ $product->store->city }}, {{ $product->store->province }} · Verified local producer</div>
                </div>
                <a class="btn btn-outline btn-sm" href="{{ route('stores.show', $product->store) }}">Visit store</a>
            </div>
        </div>
    </div>

    <div class="split" style="padding-bottom:40px">
        <section class="card">
            <h2>About this product</h2>
            <p style="white-space:pre-line">{{ $product->description }}</p>
        </section>
        <section class="card">
            <div class="row-between"><h2 style="margin:0">Questions</h2>
                <button class="btn btn-ghost btn-sm" data-chat-open><x-icon name="spark" size="sm" /> Ask</button></div>
            @if ($product->faqs->isEmpty())
                <p class="muted" style="margin-top:12px">No questions answered yet. Ask the assistant: it can check stock and answer from the description.</p>
            @else
                <div class="faq-list">
                    @foreach ($product->faqs as $faq)
                        <details><summary>{{ $faq->question }}</summary><p>{{ $faq->answer }}</p></details>
                    @endforeach
                </div>
            @endif
        </section>
    </div>

    <section class="card" id="reviews" style="margin-bottom:40px">
        <div class="row-between">
            <h2 style="margin:0">Reviews</h2>
            @if ($product->rating_count)
                <div class="review-summary">
                    <span class="big">{{ number_format($product->rating_avg, 1) }}</span>
                    @include('partials.stars', ['rating' => $product->rating_avg])
                    <span class="muted">{{ $product->rating_count }} {{ \Illuminate\Support\Str::plural('review', $product->rating_count) }}</span>
                </div>
            @endif
        </div>
        @forelse ($reviews as $review)
            <article class="review">
                <div class="row-between">
                    <div class="row" style="gap:8px">
                        <strong>{{ \Illuminate\Support\Str::before($review->user->name, ' ') }}</strong>
                        @include('partials.stars', ['rating' => $review->rating])
                        <span class="badge badge-good" title="Bought through Smart Commerce">Verified purchase</span>
                    </div>
                    <span class="muted" style="font-size:.85rem">{{ $review->created_at->format('d M Y') }}</span>
                </div>
                @if ($review->comment) <p>{{ $review->comment }}</p> @endif
                @if ($review->seller_reply)
                    <div class="seller-reply"><strong>Reply from {{ $product->store->name }}</strong> {{ $review->seller_reply }}</div>
                @endif
            </article>
        @empty
            <p class="muted" style="margin-top:12px">No reviews yet. Buyers can review this product after their order is completed.</p>
        @endforelse
        @if ($product->rating_count > $reviews->count())
            <p class="muted" style="margin-top:12px">Showing the {{ $reviews->count() }} most recent reviews.</p>
        @endif
    </section>

    @if ($related->isNotEmpty())
        <section class="section">
            <h2>More from {{ $product->origin_province }} and similar</h2>
            <div class="product-grid">
                @foreach ($related as $product)
                    @include('partials.product-card')
                @endforeach
            </div>
        </section>
    @endif
</div>
@endsection
