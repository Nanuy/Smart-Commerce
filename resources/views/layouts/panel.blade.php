{{-- Shell for the seller centre and the admin panel. Set $area to "seller" or "admin". --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · {{ $area === 'admin' ? 'Admin' : 'Seller centre' }} · Smart Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-login-url="{{ route('login') }}">
<div class="panel">
    <aside class="sidebar" aria-label="{{ $area === 'admin' ? 'Admin' : 'Seller' }} navigation">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">SC</span> {{ $area === 'admin' ? 'Admin' : 'Seller centre' }}</a>

        @if ($area === 'seller')
            @php($store = auth()->user()->store)
            <div class="store-chip"><strong>{{ $store->name }}</strong>{{ $store->city }}, {{ $store->province }}</div>
            <div class="side-label">Store</div>
            <a href="{{ route('seller.dashboard') }}" @class(['is-active' => request()->routeIs('seller.dashboard')])><x-icon name="grid" /> Overview</a>
            <a href="{{ route('seller.orders.index') }}" @class(['is-active' => request()->routeIs('seller.orders.*')])>
                <x-icon name="package" /> Orders
                @php($toPack = $store->orders()->where('status', 'paid')->count())
                @if ($toPack) <span class="n">{{ $toPack }}</span> @endif
            </a>
            <a href="{{ route('seller.products.index') }}" @class(['is-active' => request()->routeIs('seller.products.*')])><x-icon name="list" /> Products</a>
            <a href="{{ route('seller.reviews.index') }}" @class(['is-active' => request()->routeIs('seller.reviews.*')])>
                <x-icon name="star" /> Reviews
                @php($unreplied = \App\Models\ProductReview::whereNull('seller_reply')->whereHas('product', fn ($q) => $q->where('store_id', $store->id))->count())
                @if ($unreplied) <span class="n">{{ $unreplied }}</span> @endif
            </a>
            <a href="{{ route('seller.reports') }}" @class(['is-active' => request()->routeIs('seller.reports')])><x-icon name="chart" /> Reports</a>
            <a href="{{ route('stores.show', $store) }}"><x-icon name="store" /> View my store</a>
        @else
            <div class="side-label">Platform</div>
            <a href="{{ route('admin.dashboard') }}" @class(['is-active' => request()->routeIs('admin.dashboard')])><x-icon name="grid" /> Overview</a>
            <a href="{{ route('admin.sellers.index') }}" @class(['is-active' => request()->routeIs('admin.sellers.*')])>
                <x-icon name="shield" /> Seller verification
                @php($pending = \App\Models\Store::where('status', 'pending')->count())
                @if ($pending) <span class="n">{{ $pending }}</span> @endif
            </a>
            <a href="{{ route('admin.users.index') }}" @class(['is-active' => request()->routeIs('admin.users.*')])><x-icon name="users" /> Users</a>
            <a href="{{ route('admin.products.index') }}" @class(['is-active' => request()->routeIs('admin.products.*')])><x-icon name="list" /> Product moderation</a>
            <a href="{{ route('admin.certifications.index') }}" @class(['is-active' => request()->routeIs('admin.certifications.*')])>
                <x-icon name="check" /> Certifications
                @php($pendingCerts = \App\Models\ProductCertification::where('status', 'pending')->count())
                @if ($pendingCerts) <span class="n">{{ $pendingCerts }}</span> @endif
            </a>
            <a href="{{ route('admin.faqs.index') }}" @class(['is-active' => request()->routeIs('admin.faqs.*')])><x-icon name="help" /> Chatbot FAQs</a>
        @endif

        <div class="side-label">Account</div>
        <a href="{{ route('home') }}"><x-icon name="home" /> Back to marketplace</a>
        <a href="{{ route('notifications.index') }}"><x-icon name="bell" /> Notifications @if ($navUnread) <span class="n">{{ $navUnread }}</span> @endif</a>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <a href="#" onclick="this.closest('form').submit(); return false;"><x-icon name="logout" /> Log out</a>
        </form>
    </aside>

    <main class="panel-main" id="main">
        <div class="panel-top">
            <div class="row">
                <button class="btn btn-outline btn-sm panel-burger" data-nav-toggle aria-label="Open menu"><x-icon name="menu" /></button>
                <h1>@yield('title')</h1>
            </div>
            <div class="row">@yield('actions')</div>
        </div>
        @include('partials.flash')
        @yield('content')
    </main>
</div>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
