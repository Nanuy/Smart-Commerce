@extends('layouts.app')
@section('title', 'Notifications')
@section('content')
<div class="container" style="max-width:760px; padding-bottom:60px">
    <div class="page-head row-between"><h1 style="margin:0">Notifications</h1>
        <form method="POST" action="{{ route('notifications.read-all') }}">@csrf <button class="btn btn-outline btn-sm">Mark all as read</button></form></div>
    <div class="card card-flush">
        @forelse ($notifications as $n)
            <a href="{{ route('notifications.open', $n) }}" class="row" style="padding:14px 20px; border-bottom:1px solid var(--line); color:inherit; align-items:flex-start; {{ $n->read_at ? '' : 'background:var(--green-50)' }}">
                <x-icon name="bell" />
                <div class="grow"><strong>{{ $n->title }}</strong><div class="muted" style="font-size:.9rem">{{ $n->body }}</div></div>
                <small>{{ $n->created_at->diffForHumans() }}</small>
            </a>
        @empty
            <div class="empty"><x-icon name="bell" /><p>No notifications yet.</p></div>
        @endforelse
    </div>
    @include('partials.pagination', ['paginator' => $notifications])
</div>
@endsection
