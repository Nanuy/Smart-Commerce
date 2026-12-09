@extends('layouts.app')
@section('full')
@php($active = fn ($key, $value) => ($filters[$key] ?? null) === $value)
@php($url = fn (array $change) => route('home', array_filter(array_merge($filters, $change, ['page' => null]), fn ($v) => $v !== null && $v !== '')))

@unless (array_filter($filters))
<section class="hero">
    <div class="container">
        <div>
            <h1>Find <em>authentic local products</em> from every corner of Indonesia</h1>
            <p>Buy straight from home kitchens, weavers and small farms. Tell our assistant what you're after, in your own words, and it will find it for you.</p>
            <div class="row">
                <a class="btn btn-gold" href="#catalogue">Browse products</a>
                <a class="btn btn-ghost" style="color:#fff" href="{{ route('register', ['intent' => 'sell']) }}">Sell your products <x-icon name="chevron" size="sm" /></a>
            </div>
        </div>
        <div class="ask-box">
            <h2><x-icon name="spark" /> Ask the assistant</h2>
            <form data-chat-ask>
                <label class="sr-only" for="ask">Describe what you want</label>
                <input id="ask" class="input" placeholder="Traditional snacks from West Java under 50k" maxlength="300">
                <button class="btn" type="submit" aria-label="Ask"><x-icon name="send" /></button>
            </form>
            <div class="chips">
                <button class="chip" data-chat-suggest>Rendang from West Sumatra</button>
                <button class="chip" data-chat-suggest>Crafts from Bali under 200k</button>
                <button class="chip" data-chat-suggest>Coffee</button>
            </div>
        </div>
    </div>
</section>
@endunless

<div class="container" style="padding-top:20px">@include('partials.flash')</div>

<div class="container shop-layout" id="catalogue">
    <aside class="filters" aria-label="Filters">
        <div class="filter-group">
            <h3>Region of origin</h3>
            <ul class="filter-list">
                <li><a href="{{ $url(['province' => null]) }}" @class(['is-active' => empty($filters['province'])])>All regions</a></li>
                @foreach ($provinces as $p)
                    <li><a href="{{ $url(['province' => $p]) }}" @class(['is-active' => $active('province', $p)])>{{ $p }}</a></li>
                @endforeach
            </ul>
        </div>
        <div class="filter-group">
            <h3>Category</h3>
            <ul class="filter-list">
                <li><a href="{{ $url(['category' => null]) }}" @class(['is-active' => empty($filters['category'])])>All categories</a></li>
                @foreach ($categories as $c)
                    <li><a href="{{ $url(['category' => $c->slug]) }}" @class(['is-active' => $active('category', $c->slug)])>{{ $c->name }}</a></li>
                @endforeach
            </ul>
        </div>
    </aside>

    <section aria-labelledby="results-title">
        <div class="toolbar">
            <div>
                <h2 id="results-title" style="margin:0">
                    @if (! empty($filters['q'])) Results for “{{ $filters['q'] }}”
                    @elseif (! empty($filters['province'])) Products from {{ $filters['province'] }}
                    @else All local products @endif
                </h2>
                <small>{{ $products->total() }} {{ \Illuminate\Support\Str::plural('product', $products->total()) }}</small>
            </div>
            <form class="row" action="{{ route('home') }}">
                @foreach (array_diff_key($filters, ['sort' => 1, 'in_stock' => 1]) as $k => $v)
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endforeach
                <label class="check"><input type="checkbox" name="in_stock" value="1" data-autosubmit @checked(! empty($filters['in_stock']))> In stock only</label>
                <label class="sr-only" for="sort">Sort by</label>
                <select id="sort" class="select" name="sort" data-autosubmit>
                    <option value="popular" @selected(($filters['sort'] ?? '') === 'popular')>Most popular</option>
                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest</option>
                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Price: low to high</option>
                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Price: high to low</option>
                </select>
            </form>
        </div>

        @if ($products->isEmpty())
            <div class="card empty">
                <x-icon name="search" />
                <h3>No products match these filters</h3>
                <p>Try another region or category, or describe what you want to the assistant.</p>
                <div class="row" style="justify-content:center">
                    <a class="btn btn-outline" href="{{ route('home') }}">Clear filters</a>
                    <button class="btn" data-chat-open><x-icon name="spark" /> Ask the assistant</button>
                </div>
            </div>
        @else
            <div class="product-grid">
                @foreach ($products as $product)
                    @include('partials.product-card')
                @endforeach
            </div>
            @include('partials.pagination', ['paginator' => $products])
        @endif
    </section>
</div>
@endsection
