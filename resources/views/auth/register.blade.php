@extends('layouts.app')
@section('title', 'Create account')
@section('full')
<div class="auth-wrap">
    <div class="card auth-card">
        <h1>Create your account</h1>
        <p class="muted">One account lets you shop, and open a store whenever you're ready.</p>
        <form method="POST" action="{{ route('register') }}" novalidate>
            @csrf
            <fieldset style="border:0; padding:0; margin:0">
                <legend class="sr-only">What do you want to do first?</legend>
                <div class="role-pick">
                    <label><input type="radio" name="intent" value="buy" @checked(old('intent', request('intent', 'buy')) === 'buy')><strong>Shop</strong>Find local products</label>
                    <label><input type="radio" name="intent" value="sell" @checked(old('intent', request('intent')) === 'sell')><strong>Sell</strong>Open a store next</label>
                </div>
            </fieldset>
            <div class="field">
                <label for="name">Full name</label>
                <input id="name" class="input @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" autocomplete="name" required>
                @error('name') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" class="input @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="grid-2">
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" class="input @error('password') is-invalid @enderror" type="password" name="password" autocomplete="new-password" required>
                    <span class="hint">At least 8 characters</span>
                    @error('password') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field">
                    <label for="password_confirmation">Repeat password</label>
                    <input id="password_confirmation" class="input" type="password" name="password_confirmation" autocomplete="new-password" required>
                </div>
            </div>
            <button class="btn btn-block" type="submit">Create account</button>
        </form>
        <p style="margin-top:16px; text-align:center">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
</div>
@endsection
