{{-- Product photo, or a patterned placeholder tile when the seller has not uploaded one. --}}
@if ($product->imageUrl())
    <img class="photo" src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy">
@else
    <div class="tile {{ $product->stock < 1 ? 'is-soldout' : '' }}" style="--h: {{ $product->tileHue() }}" role="img" aria-label="{{ $product->name }}">
        <span class="initial">{{ mb_substr($product->name, 0, 1) }}</span>
        <span class="cat">{{ $product->category->name }}</span>
    </div>
@endif
