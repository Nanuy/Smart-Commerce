{{-- Flash messages are shown as pop-up toasts by public/js/app.js. The inline alerts are the no-JavaScript fallback. --}}
@php
    $flash = array_filter([
        'success' => session('status'),
        'error' => session('error') ?? session('payment_failed'),
    ]);
    if ($errors->any()) {
        $flash['warn'] = $errors->count() === 1 ? $errors->first() : 'Please check the highlighted fields: '.$errors->first();
    }
@endphp
@foreach ($flash as $type => $text)
    <template data-flash="{{ $type }}">{{ $text }}</template>
    <noscript>
        <div class="alert alert-{{ $type }}" role="{{ $type === 'success' ? 'status' : 'alert' }}"><span>{{ $text }}</span></div>
    </noscript>
@endforeach
