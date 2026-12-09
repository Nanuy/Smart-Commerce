@extends('layouts.app')
@section('title', 'Log in')
@section('full')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Welcome back</h1>
        <p class="muted">Log in to check out, track orders or manage your store.</p>
        @include('partials.flash')
        <form method="POST" action="{{ route('login') }}" novalidate>
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="password">Password</label>
                <input id="password" class="input" type="password" name="password" autocomplete="current-password" required>
            </div>
            <label class="check" style="margin-bottom:18px"><input type="checkbox" name="remember"> Keep me logged in</label>
            <button class="btn btn-block" type="submit">Log in</button>
        </form>
        <p style="margin-top:16px; text-align:center">New here? <a href="{{ route('register') }}">Create an account</a></p>
        @if (app()->isLocal())
            <div class="demo-box"><strong>Demo accounts</strong> (password: <code>password</code>)<br>
                buyer@smartcommerce.test · siti@smartcommerce.test (seller) · andi@smartcommerce.test (pending seller) · admin@smartcommerce.test</div>
        @endif
    </div>
</div>
@endsection
