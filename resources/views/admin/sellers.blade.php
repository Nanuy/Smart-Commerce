@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Seller verification')
@section('content')
<nav class="tabs">
    @foreach (['pending' => 'Waiting', 'approved' => 'Approved', 'rejected' => 'Rejected', 'suspended' => 'Suspended'] as $key => $label)
        <a href="{{ route('admin.sellers.index', ['status' => $key]) }}" @class(['is-active' => $status === $key])>{{ $label }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>
@if ($status === 'pending')
    <div class="alert alert-info"><x-icon name="shield" /> Approve stores run by small or home-based local producers. Check the description and contact number; reject with a reason they can act on.</div>
@endif
<div class="stack">
    @forelse ($stores as $store)
        <article class="card">
            <div class="row-between">
                <div><h3 style="margin:0">{{ $store->name }}</h3>
                    <div class="muted" style="font-size:.88rem"><x-icon name="pin" size="sm" /> {{ $store->city }}, {{ $store->province }} · {{ $store->owner->name }} · {{ $store->owner->email }} · {{ $store->owner->phone ?? 'no phone' }}</div></div>
                @include('partials.status', ['status' => $store->status])
            </div>
            <p style="margin:12px 0">{{ $store->bio }}</p>
            @if ($store->status_reason) <p class="muted">Reason: {{ $store->status_reason }}</p> @endif
            <div class="row">
                <span class="muted" style="font-size:.85rem">Applied {{ $store->created_at->diffForHumans() }} · {{ $store->products_count }} products</span>
                <span class="grow"></span>
                @if ($store->status !== 'approved')
                    <form method="POST" action="{{ route('admin.sellers.decide', $store) }}">@csrf <input type="hidden" name="decision" value="approved">
                        <button class="btn btn-sm" type="submit"><x-icon name="check" size="sm" /> Approve</button></form>
                @endif
                @if ($store->status === 'pending')
                    <form method="POST" action="{{ route('admin.sellers.decide', $store) }}" class="reason-form">@csrf <input type="hidden" name="decision" value="rejected">
                        <input class="input" name="reason" placeholder="Reason for rejecting" required aria-label="Reason">
                        <button class="btn btn-danger btn-sm" type="submit">Reject</button></form>
                @endif
                @if ($store->status === 'approved')
                    <form method="POST" action="{{ route('admin.sellers.decide', $store) }}" class="reason-form">@csrf <input type="hidden" name="decision" value="suspended">
                        <input class="input" name="reason" placeholder="Reason for suspending" required aria-label="Reason">
                        <button class="btn btn-danger btn-sm" type="submit">Suspend</button></form>
                @endif
            </div>
            @error('reason') <span class="error-text">{{ $message }}</span> @enderror
        </article>
    @empty
        <div class="card empty"><x-icon name="shield" /><p>No stores in this list.</p></div>
    @endforelse
</div>
@include('partials.pagination', ['paginator' => $stores])
@endsection
