<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Local products from across Indonesia') · Smart Commerce</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-login-url="{{ route('login') }}" data-guest="{{ auth()->guest() ? 1 : 0 }}">
<a class="sr-only" href="#main">Skip to content</a>

<header class="site-header">
    <div class="container">
        <a class="brand" href="{{ route('home') }}"><span class="brand-mark">SC</span> Smart Commerce</a>

        <form class="header-search" action="{{ route('home') }}" role="search">
            <label class="sr-only" for="q">Search products</label>
            <input id="q" name="q" type="search" value="{{ request('q') }}" placeholder="Search local products, e.g. dodol, batik, kopi">
            <button type="submit" aria-label="Search"><x-icon name="search" /></button>
        </form>

        <nav class="header-nav" aria-label="Account">
            @auth
                <a class="header-link" href="{{ route('notifications.index') }}" aria-label="Notifications">
                    <x-icon name="bell" />
                    @if ($navUnread) <span class="badge-count">{{ $navUnread }}</span> @endif
                </a>
                <a class="header-link" href="{{ route('cart.index') }}" aria-label="Cart">
                    <x-icon name="cart" />
                    <span class="badge-count" data-cart-count @if (! $navCartCount) hidden @endif>{{ $navCartCount }}</span>
                </a>
                <div class="menu">
                    <button class="header-link" data-menu-toggle aria-expanded="false" aria-haspopup="true">
                        <x-icon name="user" /> <span class="label">{{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}</span>
                    </button>
                    <div class="menu-panel">
                        <div class="menu-head">{{ auth()->user()->email }}</div>
                        <a href="{{ route('orders.index') }}"><x-icon name="package" size="sm" /> My orders</a>
                        <a href="{{ route('notifications.index') }}"><x-icon name="bell" size="sm" /> Notifications</a>
                        <hr>
                        @if (auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}"><x-icon name="shield" size="sm" /> Admin panel</a>
                        @elseif (auth()->user()->isApprovedSeller())
                            <a href="{{ route('seller.dashboard') }}"><x-icon name="store" size="sm" /> Seller centre</a>
                        @elseif (auth()->user()->store)
                            <a href="{{ route('seller.status') }}"><x-icon name="store" size="sm" /> Store application</a>
                        @else
                            <a href="{{ route('seller.onboarding') }}"><x-icon name="store" size="sm" /> Sell on Smart Commerce</a>
                        @endif
                        <hr>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button type="submit"><x-icon name="logout" size="sm" /> Log out</button>
                        </form>
                    </div>
                </div>
            @else
                <a class="header-link" href="{{ route('login') }}">Log in</a>
                <a class="btn btn-gold btn-sm" href="{{ route('register') }}">Sign up</a>
            @endauth
        </nav>
    </div>
</header>

<main id="main">
    @include('partials.flash')
    @hasSection('full')
        @yield('full')
    @else
        <div class="container" style="padding-top: 20px"></div>
        @yield('content')
    @endif
</main>

<footer class="site-footer">
    <div class="container row-between">
        <span>© {{ date('Y') }} Smart Commerce · A marketplace for local producers. CPP401 prototype.</span>
        <span>Payments on this site are simulated.</span>
    </div>
</footer>

@unless (request()->routeIs('checkout.*'))
    @include('chat._widget', ['productSlug' => $chatProduct ?? null])
@endunless

<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
