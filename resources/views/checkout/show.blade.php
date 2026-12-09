@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
<div class="container">
    <div class="page-head">
        <div class="steps" aria-label="Checkout progress"><span class="is-done">1. Cart</span><span class="is-current">2. Address & review</span><span>3. Payment</span></div>
        <h1>Checkout</h1>
    </div>
    <div class="two-col">
        <div class="stack">
            <section class="card">
                <h2>Delivery address</h2>
                @if ($addresses->isNotEmpty())
                    <form id="address-pick" action="{{ route('checkout.show') }}">
                        @foreach ($addresses as $a)
                            <label class="address-option">
                                <input type="radio" name="address" value="{{ $a->id }}" data-autosubmit @checked($address?->id === $a->id)>
                                <span><strong>{{ $a->label }}</strong> @if ($a->is_default) <span class="badge">Default</span> @endif<br>
                                    <span class="muted">{{ $a->oneLine() }}</span></span>
                            </label>
                        @endforeach
                    </form>
                @endif

                <details @if ($addresses->isEmpty() || $errors->any()) open @endif>
                    <summary class="btn btn-outline btn-sm" style="list-style:none"><x-icon name="plus" size="sm" /> Add a new address</summary>
                    <form method="POST" action="{{ route('addresses.store') }}" style="margin-top:16px" novalidate>
                        @csrf
                        <div class="grid-2">
                            <div class="field"><label for="recipient_name">Recipient name</label>
                                <input id="recipient_name" class="input @error('recipient_name') is-invalid @enderror" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" required>
                                @error('recipient_name') <span class="error-text">{{ $message }}</span> @enderror</div>
                            <div class="field"><label for="phone">Mobile number</label>
                                <input id="phone" class="input @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone', auth()->user()->phone) }}" inputmode="tel" placeholder="081234567890" required>
                                @error('phone') <span class="error-text">{{ $message }}</span> @enderror</div>
                        </div>
                        <div class="field"><label for="street">Street address</label>
                            <input id="street" class="input @error('street') is-invalid @enderror" name="street" value="{{ old('street') }}" required>
                            @error('street') <span class="error-text">{{ $message }}</span> @enderror</div>
                        <div class="grid-2">
                            <div class="field"><label for="province">Province</label>
                                <select id="province" class="select @error('province') is-invalid @enderror" name="province" required>
                                    <option value="">Choose…</option>
                                    @foreach (provinces() as $p) <option @selected(old('province') === $p)>{{ $p }}</option> @endforeach
                                </select>
                                @error('province') <span class="error-text">{{ $message }}</span> @enderror</div>
                            <div class="field"><label for="city">City / regency</label>
                                <input id="city" class="input @error('city') is-invalid @enderror" name="city" value="{{ old('city') }}" required>
                                @error('city') <span class="error-text">{{ $message }}</span> @enderror</div>
                        </div>
                        <div class="grid-2">
                            <div class="field"><label for="postal_code">Postal code</label>
                                <input id="postal_code" class="input @error('postal_code') is-invalid @enderror" name="postal_code" value="{{ old('postal_code') }}" inputmode="numeric" maxlength="5" required>
                                @error('postal_code') <span class="error-text">{{ $message }}</span> @enderror</div>
                            <div class="field"><label for="label">Label</label>
                                <input id="label" class="input" name="label" value="{{ old('label', 'Home') }}"></div>
                        </div>
                        <button class="btn" type="submit">Save address</button>
                    </form>
                </details>
            </section>

            <section class="card card-flush">
                <div class="card-head"><h2>Review items</h2><a href="{{ route('cart.index') }}">Edit cart</a></div>
                @foreach ($groups as $group)
                    <div class="card-body" style="border-top:1px solid var(--line)">
                        <div class="row-between"><strong><x-icon name="store" size="sm" /> {{ $group->store->name }}</strong>
                            <span class="muted" style="font-size:.85rem">Ships from {{ $group->store->city }}</span></div>
                        @foreach ($group->lines as $line)
                            <div class="order-item"><span>{{ $line->item->quantity }} × {{ $line->product->name }}</span><span>{{ rupiah($line->line_total) }}</span></div>
                        @endforeach
                        <div class="order-item muted"><span>Shipping</span><span>{{ rupiah($group->shipping) }}</span></div>
                    </div>
                @endforeach
            </section>
        </div>

        <aside class="card summary">
            <h2>Summary</h2>
            <div class="summary-row"><span>Products</span><span>{{ rupiah($subtotal) }}</span></div>
            <div class="summary-row"><span>Shipping</span><span>{{ rupiah($shipping) }}</span></div>
            <div class="summary-row total"><span>Total</span><span>{{ rupiah($total) }}</span></div>
            <form method="POST" action="{{ route('checkout.place') }}" style="margin-top:14px">
                @csrf
                <input type="hidden" name="address_id" value="{{ $address?->id }}">
                <button class="btn btn-gold btn-block" type="submit" @disabled(! $address)>Place order & pay</button>
            </form>
            @unless ($address) <p class="error-text" style="margin-top:8px">Add a delivery address first.</p> @endunless
            <p class="muted" style="font-size:.8rem; margin:10px 0 0">Items are reserved for {{ \App\Services\CheckoutService::PAYMENT_WINDOW_MINUTES }} minutes while you pay. This creates {{ $groups->count() }} {{ \Illuminate\Support\Str::plural('order', $groups->count()) }}, one per store.</p>
        </aside>
    </div>
</div>
@endsection
