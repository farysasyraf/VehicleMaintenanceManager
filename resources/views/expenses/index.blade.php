@extends('layouts.app')
@section('title', 'Spending')
@section('heading', 'Spending')

@section('content')
@php
  $q = fn ($extra) => route('expenses.index', array_filter(array_merge(['vehicle' => $filter?->id, 'year' => $year === 'all' ? null : $year], $extra), fn ($v) => $v !== null));
  $maxMonth = max(1, $monthly->max(fn ($m) => $m['fuel'] + $m['other']));
  $maxCat = max(1, $byCategory->max() ?? 1);
  $maxVeh = max(1, $byVehicle->max() ?? 1);
@endphp

<div class="row between mb-2">
  <div class="tabs mb-0">
    <a href="{{ $q(['vehicle' => null]) }}" class="{{ $filter ? '' : 'active' }}">All vehicles</a>
    @foreach ($vehicles as $v)<a href="{{ $q(['vehicle' => $v->id]) }}" class="{{ $filter?->id === $v->id ? 'active' : '' }}">{{ $v->display_name }}</a>@endforeach
  </div>
  <div class="tabs mb-0">
    <a href="{{ $q(['year' => null]) }}" class="{{ $year === 'all' ? 'active' : '' }}">All time</a>
    @foreach ($years as $y)<a href="{{ $q(['year' => $y]) }}" class="{{ (string) $year === (string) $y ? 'active' : '' }}">{{ $y }}</a>@endforeach
  </div>
</div>

<div class="grid grid-4 mb-3">
  <div class="stat"><div class="stat-label">Total spend</div><div class="stat-value">{{ money($total, 0) }}</div><div class="stat-sub">{{ $year === 'all' ? 'All time' : $year }}</div></div>
  <div class="stat"><div class="stat-label">Fuel</div><div class="stat-value">{{ money($byCategory['Fuel'] ?? 0, 0) }}</div><div class="stat-sub">{{ $total > 0 ? round(($byCategory['Fuel'] ?? 0) / $total * 100) : 0 }}% of spend</div></div>
  <div class="stat"><div class="stat-label">Distance logged</div><div class="stat-value">{{ number_format($distance) }}<small class="muted" style="font-size:1rem"> km</small></div><div class="stat-sub">From odometer readings</div></div>
  <div class="stat"><div class="stat-label">Running cost / km</div><div class="stat-value">{{ $distance > 0 ? money($total / $distance, 2) : '—' }}</div><div class="stat-sub">All costs ÷ distance</div></div>
</div>

<section class="panel mb-3">
  <div class="panel-head">
    <div class="panel-title">Monthly spend {{ $year === 'all' ? '· last 12 months' : '· '.$year }}</div>
    <div class="legend"><span><i style="background:#f5b800"></i>Service & other</span><span><i style="background:#5fb3ff"></i>Fuel</span></div>
  </div>
  <div class="bars">
    @foreach ($monthly as $m)
      @php $t = $m['fuel'] + $m['other']; @endphp
      <div class="bar">
        <span class="tip">{{ $m['label'] }} {{ $m['sub'] }}: {{ money($t, 0) }}</span>
        <div class="seg other" style="height:{{ $m['other'] / $maxMonth * 100 }}%"></div>
        <div class="seg fuel" style="height:{{ $m['fuel'] / $maxMonth * 100 }}%"></div>
      </div>
    @endforeach
  </div>
  <div class="bar-labels">@foreach ($monthly as $m)<div>{{ $m['label'] }}</div>@endforeach</div>
</section>

<div class="grid grid-2">
  <section class="panel">
    <div class="panel-head"><div class="panel-title">By category</div></div>
    @forelse ($byCategory as $cat => $amt)
      <div class="hbar"><span>{{ $cat }}</span><div class="track"><span class="{{ $cat === 'Fuel' ? 'fuel' : '' }}" style="width:{{ $amt / $maxCat * 100 }}%"></span></div><span class="mono small">{{ money($amt, 0) }}</span></div>
    @empty <p class="muted mb-0">No spending recorded.</p> @endforelse
  </section>

  <div class="stack">
    @if (! $filter)
    <section class="panel">
      <div class="panel-head"><div class="panel-title">By vehicle</div></div>
      @forelse ($byVehicle as $vid => $amt)
        <div class="hbar"><span>{{ $vehicles->firstWhere('id', $vid)?->display_name }}</span><div class="track"><span style="width:{{ $amt / $maxVeh * 100 }}%"></span></div><span class="mono small">{{ money($amt, 0) }}</span></div>
      @empty <p class="muted mb-0">No spending recorded.</p> @endforelse
    </section>
    @endif
    <section class="panel">
      <div class="panel-head"><div class="panel-title">By year</div></div>
      <table class="tbl">
        @forelse ($byYear as $y => $amt)
          <tr><td>{{ $y }}</td><td class="num">{{ money($amt) }}</td></tr>
        @empty <tr><td class="muted">No data.</td></tr> @endforelse
      </table>
    </section>
  </div>
</div>
@endsection
