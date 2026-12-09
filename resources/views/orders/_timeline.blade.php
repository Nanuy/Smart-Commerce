{{-- Status timeline used by buyer and seller order pages. --}}
@if ($order->status === 'cancelled')
    <div class="alert alert-error"><x-icon name="x" />
        <span>Cancelled by {{ $order->cancelled_by }} on {{ $order->cancelled_at?->format('d M Y, H:i') }}. Reason: {{ $order->cancel_reason }}</span></div>
@else
    @php($reached = array_search($order->status, \App\Models\Order::FLOW))
    <ol class="timeline" aria-label="Order progress">
        @foreach (\App\Models\Order::FLOW as $i => $step)
            @php($at = $step === 'unpaid' ? $order->created_at : $order->{$step.'_at'})
            <li @class(['is-done' => $i < $reached || ($i === $reached && $step === 'completed'), 'is-current' => $i === $reached && $step !== 'completed'])>
                <span class="dot">@if ($i < $reached || $step === 'completed' && $i === $reached)<x-icon name="check" size="sm" />@endif</span>
                {{ $step === 'unpaid' ? 'Ordered' : \App\Models\Order::LABELS[$step] }}
                @if ($at && $i <= $reached) <time>{{ $at->format('d M, H:i') }}</time> @endif
            </li>
        @endforeach
    </ol>
@endif
