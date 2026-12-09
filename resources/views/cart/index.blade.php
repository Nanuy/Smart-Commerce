@extends('layouts.app')
@section('title', 'Cart')
@section('content')
<div class="container">
    <div class="page-head"><h1>Your cart</h1>
        @if ($count) <span class="muted">{{ $count }} {{ \Illuminate\Support\Str::plural('item', $count) }} from {{ $groups->count() }} {{ \Illuminate\Support\Str::plural('store', $groups->count()) }}. Each store ships separately.</span> @endif
    </div>

    @if ($groups->isEmpty())
        <div class="card empty">
            <x-icon name="cart" />
            <h3>Your cart is empty</h3>
            <p>Browse the catalogue or ask the assistant for ideas.</p>
            <div class="row" style="justify-content:center">
                <a class="btn btn-outline" href="{{ route('home') }}">Browse products</a>
                <button class="btn" data-chat-open><x-icon name="spark" /> Ask the assistant</button>
            </div>
        </div>
    @else
    <div class="two-col">
        <div>
            @if ($blocking)
                <div class="alert alert-error"><x-icon name="alert" /> Some items need your attention before you can check out.</div>
            @endif

            @foreach ($groups as $group)
                <section class="card card-flush store-group" aria-label="Items from {{ $group->store->name }}">
                    <div class="card-head">
                        <div class="row"><x-icon name="store" /> <strong>{{ $group->store->name }}</strong>
                            <span class="muted" style="font-size:.85rem">{{ $group->store->city }}, {{ $group->store->province }}</span></div>
                    </div>
                    @foreach ($group->lines as $line)
                        <div @class(['line', 'is-blocked' => $line->blocking])>
                            <a class="thumb" href="{{ route('products.show', $line->product) }}">@include('partials.tile', ['product' => $line->product])</a>
                            <div>
                                <a class="line-name" href="{{ route('products.show', $line->product) }}">{{ $line->product->name }}</a>
                                <div class="muted" style="font-size:.85rem">{{ rupiah($line->product->price) }} each</div>
                                @if ($line->warning)
                                    <div class="alert {{ $line->blocking ? 'alert-error' : 'alert-warn' }}" style="margin:8px 0 0; padding:8px 12px">
                                        <span>{{ $line->warning }}</span>
                                        @unless ($line->blocking)
                                            <form method="POST" action="{{ route('cart.accept-price', $line->item) }}" class="inline-form">@csrf @method('PATCH')
                                                <button class="btn btn-ghost btn-sm" type="submit">OK</button></form>
                                        @endunless
                                    </div>
                                @endif
                                <div class="line-actions">
                                    @if ($line->product->isPurchasable())
                                        <form method="POST" action="{{ route('cart.update', $line->item) }}">@csrf @method('PATCH')
                                            <div class="qty">
                                                <button type="button" data-step="-1" aria-label="Fewer">−</button>
                                                <input type="number" name="quantity" value="{{ $line->item->quantity }}" min="1" max="{{ min(99, max(1, $line->product->stock)) }}" data-autosubmit aria-label="Quantity">
                                                <button type="button" data-step="1" aria-label="More">+</button>
                                            </div>
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('cart.remove', $line->item) }}">@csrf @method('DELETE')
                                        <button class="btn btn-ghost btn-sm" type="submit">Remove</button></form>
                                </div>
                            </div>
                            <div class="line-total">{{ $line->blocking ? '—' : rupiah($line->line_total) }}</div>
                        </div>
                    @endforeach
                    <div class="group-foot">
                        <span>Shipping from {{ $group->store->city }} {{ $address ? 'to '.$address->city : '(estimate)' }}</span>
                        <strong>{{ rupiah($group->shipping) }}</strong>
                    </div>
                </section>
            @endforeach
        </div>

        <aside class="card summary" aria-label="Order summary">
            <h2>Summary</h2>
            <div class="summary-row"><span>Products</span><span>{{ rupiah($subtotal) }}</span></div>
            <div class="summary-row"><span>Shipping ({{ $groups->count() }} {{ \Illuminate\Support\Str::plural('store', $groups->count()) }})</span><span>{{ rupiah($shipping) }}</span></div>
            <div class="summary-row total"><span>Total</span><span>{{ rupiah($total) }}</span></div>
            <a @class(['btn btn-gold btn-block', 'is-disabled' => $blocking]) style="margin-top:14px" href="{{ route('checkout.show') }}" @if ($blocking) aria-disabled="true" @endif>Continue to checkout</a>
            <p class="muted" style="font-size:.8rem; margin:10px 0 0">Shipping is Rp10.000 per store in your province, Rp20.000 from other provinces.</p>
        </aside>
    </div>
    @endif
</div>
@endsection
