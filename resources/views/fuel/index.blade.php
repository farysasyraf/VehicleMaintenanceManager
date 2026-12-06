@extends('layouts.app')
@section('title', 'Fuel log')
@section('heading', 'Fuel')

@section('content')
<div class="tabs">
  @foreach ($vehicles as $v)
    <a href="{{ route('fuel.index', ['vehicle' => $v->id]) }}" class="{{ $v->id === $vehicle->id ? 'active' : '' }}">{{ $v->display_name }}</a>
  @endforeach
</div>

<div class="grid grid-4 mb-3">
  <div class="stat"><div class="stat-label">Economy</div>
    <div class="stat-value">{{ $economy['km_per_l'] ?? '—' }} <small class="muted" style="font-size:1rem">km/L</small></div>
    <div class="stat-sub">{{ $economy['l_per_100km'] ? $economy['l_per_100km'].' L/100 km' : 'Needs two full-tank fills' }}</div></div>
  <div class="stat"><div class="stat-label">Fuel cost per km</div>
    <div class="stat-value">{{ $economy['cost_per_km'] !== null ? money($economy['cost_per_km'], 3) : '—' }}</div>
    <div class="stat-sub">Over {{ number_format($economy['distance']) }} km measured</div></div>
  <div class="stat"><div class="stat-label">Total fuel</div>
    <div class="stat-value">{{ money($totals['cost'], 0) }}</div>
    <div class="stat-sub">{{ number_format($totals['litres'], 1) }} L in {{ $totals['fills'] }} fills</div></div>
  <div class="stat"><div class="stat-label">Avg price</div>
    <div class="stat-value">{{ $totals['avg_price'] ? money($totals['avg_price'], 2) : '—' }}</div>
    <div class="stat-sub">per litre</div></div>
</div>

<div class="grid grid-main">
  <section class="panel flush">
    <div class="panel-head"><div class="panel-title">Fill-ups · {{ $vehicle->display_name }}</div></div>
    @if ($logs->isEmpty())
      <div style="padding:0 24px 24px"><div class="empty"><x-icon name="fuel" class="empty-art" style="height:44px"/><span class="stencil">No fill-ups yet</span>Log your next fill-up to see your fuel economy.</div></div>
    @else
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Date</th><th class="num">Mileage</th><th class="num">Litres</th><th class="num">Price/L</th><th class="num">Total</th><th class="num">Economy</th><th class="hide-sm">Station</th><th></th></tr></thead>
        <tbody>
          @foreach ($logs as $f)
            <tr>
              <td class="nowrap">{{ $f->filled_on->format('d M Y') }}</td>
              <td class="num">{{ number_format($f->odometer) }}</td>
              <td class="num">{{ number_format($f->litres, 2) }}{!! $f->full_tank ? '' : ' <span class="dim" title="Partial fill">½</span>' !!}</td>
              <td class="num">{{ number_format($f->price_per_litre, 2) }}</td>
              <td class="num">{{ money($f->total_cost) }}</td>
              <td class="num">@if ($f->km_per_l)<span style="color:var(--ok)">{{ $f->km_per_l }}</span> <span class="dim">km/L</span>@else<span class="dim">—</span>@endif</td>
              <td class="hide-sm small muted"><span style="display:block;max-width:130px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $f->station }}">{{ $f->station }}</span></td>
              <td class="nowrap right"><a href="{{ route('fuel.index', ['vehicle' => $vehicle->id, 'edit' => $f->id]) }}#add" class="small">Edit</a></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
    @endif
  </section>

  <section class="panel" id="add">
    <div class="panel-head"><div class="panel-title">{{ $editing ? 'Edit fill-up' : 'Log a fill-up' }}</div></div>
    @php $f = $editing; @endphp
    <form method="POST" action="{{ $f ? route('fuel.update', $f) : route('fuel.store') }}" data-fuel-form>
      @csrf @if ($f) @method('PUT') @endif
      <input type="hidden" name="vehicle_id" value="{{ $vehicle->id }}">
      <div class="form-grid">
        <x-field name="filled_on" label="Date" type="date" :value="$f?->filled_on?->toDateString() ?? now()->toDateString()" :max="now()->toDateString()" required/>
        <x-field name="odometer" label="Mileage" type="number" :value="$f?->odometer ?? ''" min="1" addon="km" :placeholder="$vehicle->odometer" required inputmode="numeric"/>
        <x-field name="litres" label="Litres" type="number" step="0.01" min="0.1" :value="$f?->litres" addon="L" required inputmode="decimal"/>
        <x-field name="price_per_litre" label="Price / litre" type="number" step="0.001" min="0" :value="$f?->price_per_litre" :pre="config('garage.currency')" inputmode="decimal"/>
        <x-field name="total_cost" label="Total paid" type="number" step="0.01" min="0" :value="$f?->total_cost" :pre="config('garage.currency')" class="span-2" hint="Fill in price or total — the other is worked out." inputmode="decimal"/>
        <x-field name="station" label="Station" :value="$f?->station" class="span-2"/>
      </div>
      <input type="hidden" name="full_tank" value="0">
      <label class="check mt-2"><input type="checkbox" name="full_tank" value="1" @checked($f ? $f->full_tank : true)> Filled to full</label>
      <p class="small dim mt-1">Economy is measured between full-tank fills.</p>
      <div class="form-actions">
        @if ($f)
          <button type="submit" form="fuel-del" class="btn btn-danger btn-sm" style="margin-right:auto">Delete</button>
          <a href="{{ route('fuel.index', ['vehicle' => $vehicle->id]) }}" class="btn btn-ghost">Cancel</a>
        @endif
        <button class="btn btn-primary"><x-icon name="fuel"/>{{ $f ? 'Save' : 'Log fill-up' }}</button>
      </div>
    </form>
    @if ($f)
      <form id="fuel-del" method="POST" action="{{ route('fuel.destroy', $f) }}" data-confirm="Delete this fill-up?">@csrf @method('DELETE')</form>
    @endif
  </section>
</div>
@endsection
