{{-- Star rating. Pass $rating (0-5, may be fractional) and optionally $count. --}}
@php($rating = (float) $rating)
<span class="stars-wrap">
    <span class="stars" role="img" aria-label="Rated {{ number_format($rating, 1) }} out of 5">
        <span class="stars-base">★★★★★</span><span class="stars-fill" style="width: {{ max(0, min(100, $rating / 5 * 100)) }}%">★★★★★</span>
    </span>
    @isset($count)
        <span class="stars-text">{{ number_format($rating, 1) }} <span class="muted">({{ $count }})</span></span>
    @endisset
</span>
