@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Users')
@section('actions')
<form class="row" action="{{ route('admin.users.index') }}"><label class="sr-only" for="uq">Search users</label>
    <input id="uq" class="input" name="q" value="{{ $q }}" placeholder="Name or email" style="width:220px"><button class="btn btn-outline">Search</button></form>
@endsection
@section('content')
<div class="card card-flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Store</th><th class="num">Orders</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        <tr>
            <td><strong>{{ $u->name }}</strong></td>
            <td>{{ $u->email }}</td>
            <td>{{ $u->isAdmin() ? 'Admin' : ($u->store ? 'Buyer & seller' : 'Buyer') }}</td>
            <td>@if ($u->store) {{ $u->store->name }} @include('partials.status', ['status' => $u->store->status]) @else <span class="muted">–</span> @endif</td>
            <td class="num">{{ $u->orders_count }}</td>
            <td>@include('partials.status', ['status' => $u->is_active ? 'active' : 'suspended', 'label' => $u->is_active ? 'Active' : 'Deactivated'])</td>
            <td><div class="actions">
                @unless ($u->id === auth()->id())
                    <form method="POST" action="{{ route('admin.users.toggle', $u) }}" @if ($u->is_active) data-confirm="Deactivate {{ $u->name }}? They will be signed out and cannot log in." @endif>@csrf
                        <button class="btn {{ $u->is_active ? 'btn-danger' : 'btn-outline' }} btn-sm">{{ $u->is_active ? 'Deactivate' : 'Activate' }}</button></form>
                @endunless
            </div></td>
        </tr>
    @endforeach
    </tbody>
</table></div></div>
@include('partials.pagination', ['paginator' => $users])
@endsection
