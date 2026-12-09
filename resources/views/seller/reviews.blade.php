@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Reviews')
@section('content')
<div class="stats">
    <div class="stat"><div class="label">Average rating</div>
        <div class="value">{{ $average !== null ? number_format($average, 1) : '–' }}</div>
        @if ($average !== null) <div class="sub">@include('partials.stars', ['rating' => $average])</div> @endif</div>
    <div class="stat"><div class="label">Reviews</div><div class="value">{{ $count }}</div></div>
    <a href="{{ route('seller.reviews.index', ['filter' => 'unanswered']) }}" @class(['stat', 'is-alert' => $unanswered])>
        <div class="label">Waiting for a reply</div><div class="value">{{ $unanswered }}</div><div class="sub">You can reply once to each review</div></a>
</div>

<nav class="tabs">
    <a href="{{ route('seller.reviews.index') }}" @class(['is-active' => $filter === 'all'])>All</a>
    <a href="{{ route('seller.reviews.index', ['filter' => 'unanswered']) }}" @class(['is-active' => $filter === 'unanswered'])>Unanswered</a>
</nav>

<div class="stack">
    @forelse ($reviews as $review)
        <article class="card">
            <div class="row-between">
                <div>
                    <a href="{{ route('products.show', $review->product) }}#reviews"><strong>{{ $review->product->name }}</strong></a>
                    <div class="row" style="gap:8px; margin-top:4px">
                        @include('partials.stars', ['rating' => $review->rating])
                        <span class="muted" style="font-size:.85rem">by {{ $review->user->name }} · {{ $review->created_at->format('d M Y') }}</span>
                    </div>
                </div>
            </div>
            <p style="margin:8px 0">{!! $review->comment ? e($review->comment) : '<span class="muted">No comment, rating only.</span>' !!}</p>

            @if ($review->seller_reply)
                <div class="seller-reply"><strong>Your reply · {{ $review->replied_at->format('d M Y') }}</strong> {{ $review->seller_reply }}</div>
            @else
                <form method="POST" action="{{ route('seller.reviews.reply', $review) }}" class="stack" style="gap:8px" data-confirm="Post this reply? You can only reply once.">
                    @csrf
                    <label class="sr-only" for="reply-{{ $review->id }}">Reply</label>
                    <textarea id="reply-{{ $review->id }}" class="textarea" name="reply" rows="2" maxlength="500" required placeholder="Thank the buyer or answer their concern. Replies are public."></textarea>
                    <div><button class="btn btn-sm" type="submit">Reply</button></div>
                </form>
            @endif
        </article>
    @empty
        <div class="card"><div class="empty"><x-icon name="star" /><p>{{ $filter === 'unanswered' ? 'Every review has a reply.' : 'No reviews yet. Buyers can review after an order is completed.' }}</p></div></div>
    @endforelse
</div>
@include('partials.pagination', ['paginator' => $reviews])
@endsection
