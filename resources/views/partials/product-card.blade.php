<article class="product-card">
    <a class="cover" href="{{ route('products.show', $product) }}" tabindex="-1">
        @include('partials.tile', ['product' => $product])
        @if ($product->stock < 1)
            <span class="badge badge-bad soldout-tag">Sold out</span>
        @endif
    </a>
    <div class="body">
        <span class="badge badge-origin" title="Where this product comes from">
            <x-icon name="pin" size="sm" /> {{ $product->origin_city }}, {{ $product->origin_province }}
        </span>
        <a class="name" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
        <div class="price">{{ rupiah($product->price) }}</div>
        @if ($product->rating_count)
            @include('partials.stars', ['rating' => $product->rating_avg, 'count' => $product->rating_count])
        @endif
        @include('partials.cert-badges')
        <div class="meta">
            <span>{{ $product->store->name }}</span>
            @if ($product->sold_count) <span>{{ $product->sold_count }} sold</span> @endif
        </div>
        <div class="actions">
            @if ($product->stock > 0)
                <form method="POST" action="{{ route('cart.add', $product) }}" data-ajax-cart>
                    @csrf
                    <button class="btn btn-outline btn-sm btn-block" type="submit"><x-icon name="cart" size="sm" /> Add to cart</button>
                </form>
            @else
                <button class="btn btn-outline btn-sm btn-block" disabled>Out of stock</button>
            @endif
        </div>
    </div>
</article>
