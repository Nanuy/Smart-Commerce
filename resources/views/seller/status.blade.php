@extends('layouts.app')
@section('title', 'Store application')
@section('content')
<div class="container" style="max-width:640px; padding:20px 16px 60px">
    <div class="card" style="text-align:center; padding:36px 24px">
        @if ($store->status === 'pending')
            <span class="avatar" style="margin:0 auto 14px; width:56px; height:56px; border-radius:50%; background:var(--blue-bg); color:var(--blue)"><x-icon name="clock" /></span>
            <h1>We're checking your store</h1>
            <p class="muted">{{ $store->name }} ({{ $store->city }}, {{ $store->province }}) was submitted {{ $store->created_at->diffForHumans() }}. You'll get a notification when an admin approves it. Meanwhile you can keep shopping.</p>
        @elseif ($store->status === 'rejected')
            <span class="avatar" style="margin:0 auto 14px; width:56px; height:56px; border-radius:50%; background:var(--red-bg); color:var(--red)"><x-icon name="alert" /></span>
            <h1>Application not approved</h1>
            <p class="muted">Reason from the admin: <strong>{{ $store->status_reason }}</strong></p>
            <form method="POST" action="{{ route('seller.reapply') }}" style="text-align:left; margin-top:18px">
                @csrf
                <div class="field"><label for="bio">Update your business description and apply again</label>
                    <textarea id="bio" class="textarea @error('bio') is-invalid @enderror" name="bio">{{ old('bio', $store->bio) }}</textarea>
                    @error('bio') <span class="error-text">{{ $message }}</span> @enderror</div>
                <button class="btn" type="submit">Apply again</button>
            </form>
        @else
            <span class="avatar" style="margin:0 auto 14px; width:56px; height:56px; border-radius:50%; background:var(--red-bg); color:var(--red)"><x-icon name="alert" /></span>
            <h1>Store suspended</h1>
            <p class="muted">{{ $store->status_reason }}. Your products are hidden from buyers. Contact support to resolve this.</p>
        @endif
        <a class="btn btn-outline" style="margin-top:12px" href="{{ route('home') }}">Back to shopping</a>
    </div>
</div>
@endsection
