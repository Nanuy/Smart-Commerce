@extends('layouts.panel', ['area' => 'admin'])
@section('title', 'Certifications')
@section('content')
<nav class="tabs">
    @foreach (['pending' => 'Waiting', 'verified' => 'Verified', 'rejected' => 'Rejected'] as $key => $label)
        <a href="{{ route('admin.certifications.index', ['status' => $key]) }}" @class(['is-active' => $status === $key])>{{ $label }} <span class="n">{{ $counts[$key] ?? 0 }}</span></a>
    @endforeach
</nav>
@if ($status === 'pending')
    <div class="alert alert-info"><x-icon name="shield" /> <span>Check the number against the issuer's registry (BPJPH for halal, BPOM, or the regency office for PIRT) and that the document matches the product. Verified certifications show as badges and the assistant quotes them to buyers.</span></div>
@endif

<div class="card card-flush"><div class="table-wrap"><table class="table">
    <thead><tr><th>Product</th><th>Type</th><th>Number</th><th>Document</th><th>{{ $status === 'pending' ? 'Submitted' : 'Decided' }}</th><th></th></tr></thead>
    <tbody>
    @forelse ($certifications as $cert)
        <tr>
            <td><div class="cell-product"><span class="thumb">@include('partials.tile', ['product' => $cert->product])</span>
                <div><strong>{{ $cert->product->name }}</strong><div class="muted" style="font-size:.8rem">{{ $cert->product->store->name }}</div></div></div></td>
            <td><span class="badge badge-cert">{{ $cert->label() }}</span></td>
            <td><code>{{ $cert->number }}</code></td>
            <td>@if ($cert->document_path)<a href="{{ route('admin.certifications.document', $cert) }}" target="_blank" rel="noopener">Open</a>@else<span class="muted">None uploaded</span>@endif</td>
            <td class="muted" style="font-size:.85rem">{{ $cert->updated_at->format('d M Y') }}
                @if ($cert->verifier) <div>by {{ $cert->verifier->name }}</div> @endif
                @if ($cert->rejection_reason) <div class="error-text">{{ $cert->rejection_reason }}</div> @endif</td>
            <td><div class="actions">
                @if ($cert->status !== 'verified')
                    <form method="POST" action="{{ route('admin.certifications.decide', $cert) }}">@csrf <input type="hidden" name="decision" value="verified">
                        <button class="btn btn-sm" type="submit"><x-icon name="check" size="sm" /> Verify</button></form>
                @endif
                @if ($cert->status !== 'rejected')
                    <form method="POST" action="{{ route('admin.certifications.decide', $cert) }}" class="reason-form">@csrf <input type="hidden" name="decision" value="rejected">
                        <input class="input" name="reason" placeholder="Reason" required aria-label="Reason for rejecting" style="padding:6px 10px; font-size:.85rem; width:160px">
                        <button class="btn btn-danger btn-sm" type="submit">{{ $cert->status === 'verified' ? 'Revoke' : 'Reject' }}</button></form>
                @endif
            </div></td>
        </tr>
    @empty
        <tr><td colspan="6"><div class="empty">Nothing here.</div></td></tr>
    @endforelse
    </tbody>
</table></div></div>
@include('partials.pagination', ['paginator' => $certifications])
@endsection
