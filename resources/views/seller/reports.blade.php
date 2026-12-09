@extends('layouts.panel', ['area' => 'seller'])
@section('title', 'Reports')
@section('actions')
<nav class="segmented" aria-label="Report period">
    @foreach (\App\Http\Controllers\Seller\ReportController::PERIODS as $d)
        <a href="{{ route('seller.reports', ['days' => $d]) }}" @class(['is-active' => $days === $d]) @if ($days === $d) aria-current="page" @endif>Last {{ $d }} days</a>
    @endforeach
</nav>
@endsection
@section('content')
<p class="muted" style="margin-top:0">{{ $from->format('d M Y') }} – {{ now()->format('d M Y') }}. Counts paid, packed, shipped and completed orders. Revenue is products only, excluding shipping.</p>

<div class="stats">
    <div class="stat"><div class="label">Revenue</div><div class="value" style="font-size:1.3rem">{{ rupiah($totals['revenue']) }}</div></div>
    <div class="stat"><div class="label">Orders</div><div class="value">{{ $totals['orders'] }}</div></div>
    <div class="stat"><div class="label">Buyers</div><div class="value">{{ $totals['buyers'] }}</div></div>
    <div class="stat"><div class="label">Average order</div><div class="value" style="font-size:1.3rem">{{ rupiah($totals['average']) }}</div></div>
</div>

<section class="card" style="margin-bottom:20px">
    <h2>Revenue per week</h2>
    @if ($totals['orders'] === 0)
        <div class="empty"><x-icon name="chart" /><p>No sales in this period yet.</p></div>
    @else
        <div class="bar-chart" role="img" aria-label="Weekly revenue chart">
            @foreach ($weeks as $w)
                <div class="bar-col" title="Week of {{ $w['start']->format('d M') }}: {{ rupiah($w['revenue']) }}, {{ $w['orders'] }} {{ \Illuminate\Support\Str::plural('order', $w['orders']) }}">
                    <span class="bar-value">{{ $w['revenue'] ? short_rupiah($w['revenue']) : '' }}</span>
                    <div class="vbar-track"><div class="vbar" style="height: {{ round($w['revenue'] / $maxWeek * 100, 1) }}%"></div></div>
                    <span class="bar-label">{{ $w['start']->format('d M') }}</span>
                </div>
            @endforeach
        </div>
        {{-- Same data as a table for screen readers. --}}
        <table class="sr-only"><caption>Revenue per week</caption>
            <tr><th>Week of</th><th>Revenue</th><th>Orders</th></tr>
            @foreach ($weeks as $w)<tr><td>{{ $w['start']->format('d M Y') }}</td><td>{{ rupiah($w['revenue']) }}</td><td>{{ $w['orders'] }}</td></tr>@endforeach
        </table>
    @endif
</section>

<div class="split">
    <section class="card card-flush">
        <div class="card-head"><h2>Top 5 products by quantity</h2></div>
        @forelse ($topProducts as $i => $p)
            <div class="rank-row">
                <span class="rank">{{ $i + 1 }}</span>
                <div class="grow">
                    <div class="row-between"><strong>{{ $p->product_name }}</strong><span>{{ $p->qty }} sold</span></div>
                    <div class="hbar"><div style="width: {{ round($p->qty / $maxQty * 100, 1) }}%"></div></div>
                    <div class="muted" style="font-size:.8rem">{{ rupiah($p->revenue) }}</div>
                </div>
            </div>
        @empty
            <div class="empty"><p>No products sold in this period.</p></div>
        @endforelse
    </section>

    <section class="card card-flush">
        <div class="card-head"><h2>Where your buyers are</h2></div>
        @if ($provinces->isEmpty())
            <div class="empty"><p>No buyers in this period.</p></div>
        @else
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Province</th><th class="num">Buyers</th><th class="num">Orders</th><th class="num">Revenue</th></tr></thead>
                <tbody>
                @foreach ($provinces as $row)
                    <tr><td>{{ $row->province }}</td><td class="num">{{ $row->buyers }}</td><td class="num">{{ $row->orders }}</td><td class="num">{{ rupiah($row->revenue) }}</td></tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
</div>
@endsection
