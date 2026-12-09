@extends('layouts.app')
@section('title', 'Open your store')
@section('content')
<div class="container" style="max-width:720px; padding-bottom:60px">
    <div class="page-head">
        <div class="steps"><span class="is-done">1. Account</span><span class="is-current">2. Store details</span><span>3. Verification</span><span>4. First product</span></div>
        <h1>Open your store</h1>
        <p class="muted">Smart Commerce is for local producers: home kitchens, crafters, weavers and small farms. Tell us about your business and an admin will verify it, usually within one working day.</p>
    </div>
    <form method="POST" action="{{ route('seller.onboarding') }}" class="card" novalidate>
        @csrf
        <div class="field"><label for="name">Store name</label>
            <input id="name" class="input @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" placeholder="e.g. Dapur Siti Garut" required>
            @error('name') <span class="error-text">{{ $message }}</span> @enderror</div>
        <div class="grid-2">
            <div class="field"><label for="province">Province</label>
                <select id="province" class="select @error('province') is-invalid @enderror" name="province" required>
                    <option value="">Choose…</option>
                    @foreach ($provinces as $p) <option @selected(old('province') === $p)>{{ $p }}</option> @endforeach
                </select>
                @error('province') <span class="error-text">{{ $message }}</span> @enderror</div>
            <div class="field"><label for="city">City / regency</label>
                <input id="city" class="input @error('city') is-invalid @enderror" name="city" value="{{ old('city') }}" required>
                @error('city') <span class="error-text">{{ $message }}</span> @enderror</div>
        </div>
        <div class="field"><label for="bio">About your business</label>
            <textarea id="bio" class="textarea @error('bio') is-invalid @enderror" name="bio" placeholder="What do you make, how, and where? Buyers see this on your store page." required>{{ old('bio') }}</textarea>
            @error('bio') <span class="error-text">{{ $message }}</span> @enderror</div>
        <div class="field"><label for="phone">Mobile number</label>
            <input id="phone" class="input @error('phone') is-invalid @enderror" name="phone" value="{{ old('phone', auth()->user()->phone) }}" inputmode="tel" placeholder="081234567890" required>
            <span class="hint">Only the admin sees this, to verify your store.</span>
            @error('phone') <span class="error-text">{{ $message }}</span> @enderror</div>
        <label class="check" style="margin-bottom:6px"><input type="checkbox" name="confirm_local" value="1" @checked(old('confirm_local'))>
            I make, grow or source these products locally, and I am a small or home-based business.</label>
        @error('confirm_local') <span class="error-text">{{ $message }}</span> @enderror
        <div class="row" style="margin-top:18px"><button class="btn" type="submit">Submit for verification</button>
            <a class="btn btn-ghost" href="{{ route('home') }}">Not now</a></div>
    </form>
</div>
@endsection
