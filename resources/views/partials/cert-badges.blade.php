{{-- Verified certification badges only. Expects $product with verifiedCertifications loaded. --}}
@if ($product->verifiedCertifications->isNotEmpty())
    <div class="cert-badges">
        @foreach ($product->verifiedCertifications as $cert)
            <span class="badge badge-cert" title="{{ $cert->fullName() }} No. {{ $cert->number }}, verified by Smart Commerce">
                <x-icon name="shield" size="sm" /> {{ $cert->label() }}@if (! empty($showNumber)) <span class="cert-no">{{ $cert->number }}</span>@endif
            </span>
        @endforeach
    </div>
@endif
