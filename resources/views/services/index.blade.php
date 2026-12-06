@extends('layouts.app')
@section('title', 'Service history')
@section('heading', 'Service history')
@section('actions')
  <a href="{{ route('services.export', request()->query()) }}" class="btn btn-ghost"><x-icon name="download"/>Export CSV</a>
  <a href="{{ route('services.create', array_filter(['vehicle' => request('vehicle')])) }}" class="btn btn-primary"><x-icon name="wrench"/>Log service</a>
@endsection

@section('content')
<section class="panel mb-3">
  <form method="GET" class="filters">
    <div class="field">
      <label for="q">Search</label>
      <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Search services, workshops, parts…">
    </div>
    <div class="field">
      <label for="vehicle">Vehicle</label>
      <select id="vehicle" name="vehicle">
        <option value="">All vehicles</option>
        @foreach ($vehicles as $v)<option value="{{ $v->id }}" @selected(request('vehicle') == $v->id)>{{ $v->display_name }}</option>@endforeach
      </select>
    </div>
    <div class="field">
      <label for="type">Type</label>
      <select id="type" name="type">
        <option value="">Any</option>
        @foreach ($types as $t)<option value="{{ $t->id }}" @selected(request('type') == $t->id)>{{ $t->name }}</option>@endforeach
      </select>
    </div>
    <div class="field"><label for="from">From</label><input type="date" id="from" name="from" value="{{ request('from') }}"></div>
    <div class="field"><label for="to">To</label><input type="date" id="to" name="to" value="{{ request('to') }}"></div>
    <div class="row" style="flex-wrap:nowrap">
      <button class="btn btn-primary"><x-icon name="search"/>Filter</button>
      @if (request()->hasAny(['q', 'vehicle', 'type', 'from', 'to']))<a href="{{ route('services.index') }}" class="btn btn-ghost">Reset</a>@endif
    </div>
  </form>
</section>

<div class="row between mb-2">
  <span class="muted">{{ $records->total() }} {{ \Illuminate\Support\Str::plural('service', $records->total()) }}</span>
  <span class="mono">Total {{ money($total) }}</span>
</div>

@if ($records->isEmpty())
  <div class="empty"><x-icon name="wrench" class="empty-art" style="height:44px"/><span class="stencil">No services found</span>Try a different search, or <a href="{{ route('services.create') }}">log a service</a>.</div>
@else
  <div class="timeline">
    @php $year = null; @endphp
    @foreach ($records as $r)
      @if ($year !== $r->performed_on->year)
        @php $year = $r->performed_on->year; @endphp
        <div class="tl-year">{{ $year }}</div>
      @endif
      <div class="tl-item">@include('services.card', ['r' => $r, 'showVehicle' => true])</div>
    @endforeach
  </div>
  @if ($records->hasPages())
    <div class="pager">
      @if ($records->onFirstPage())<span>‹ Prev</span>@else<a href="{{ $records->previousPageUrl() }}">‹ Prev</a>@endif
      <span class="current">{{ $records->currentPage() }} / {{ $records->lastPage() }}</span>
      @if ($records->hasMorePages())<a href="{{ $records->nextPageUrl() }}">Next ›</a>@else<span>Next ›</span>@endif
    </div>
  @endif
@endif
@endsection
