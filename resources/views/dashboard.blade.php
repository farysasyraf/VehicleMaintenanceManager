@extends('layouts.app')
@section('title', 'Home')
@php
  $overdue = $alerts->where('state', 'overdue')->count();
  $soon = $alerts->where('state', 'due_soon')->count();
  $hour = (int) now()->format('G');
  $hello = $hour < 12 ? 'Good morning' : ($hour < 18 ? 'Good afternoon' : 'Good evening');
  $firstName = explode(' ', trim(auth()->user()->name))[0];
  $mood = $overdue ? 'overdue' : ($soon ? 'due_soon' : 'ok');
@endphp
@section('heading', "$hello, $firstName")
@section('actions')
  <a href="{{ route('services.create') }}" class="btn btn-primary"><x-icon name="plus"/>Log a service</a>
  <a href="{{ route('vehicles.create') }}" class="btn"><x-icon name="car"/>Add vehicle</a>
@endsection

@section('content')
<div class="greeting {{ $mood }}">
  <div class="greeting-icon"><x-icon :name="$mood === 'ok' ? 'check' : ($mood === 'overdue' ? 'alert' : 'clock')"/></div>
  <div>
    @if ($overdue)
      <h2>{{ $overdue === 1 ? '1 thing needs' : "$overdue things need" }} your attention</h2>
      <p>Take a look below{{ $soon ? " — plus $soon coming up soon" : '' }}.</p>
    @elseif ($soon)
      <h2>{{ $soon === 1 ? '1 thing is' : "$soon things are" }} coming up soon</h2>
      <p>Nothing overdue. We'll remind you before anything is due.</p>
    @else
      <h2>Everything's looking good</h2>
      <p>Nothing due right now. Keep your mileage updated so reminders stay accurate.</p>
    @endif
  </div>
</div>

<div class="grid grid-4 mb-3">
  <div class="stat">
    <div class="stat-label">Vehicles</div>
    <div class="stat-value">{{ $vehicles->count() }}</div>
  </div>
  <div class="stat">
    <div class="stat-label">Overdue</div>
    <div class="stat-value {{ $overdue ? 'bad' : '' }}">{{ $overdue }}</div>
  </div>
  <div class="stat">
    <div class="stat-label">Coming up</div>
    <div class="stat-value {{ $soon ? 'warn' : '' }}">{{ $soon }}</div>
  </div>
  <div class="stat">
    <div class="stat-label">Spent in {{ now()->year }}</div>
    <div class="stat-value">{{ money($spendYear, 0) }}</div>
    <div class="stat-sub"><a href="{{ route('expenses.index') }}">See breakdown</a></div>
  </div>
</div>

<div class="grid grid-main">
  <section class="panel">
    <div class="panel-head">
      <h2 class="panel-title">Reminders <span class="count">{{ $alerts->count() }}</span></h2>
      @if ($alerts->count() > 6)<a href="{{ route('alerts') }}" class="small">See all</a>@endif
    </div>
    @if ($alerts->isEmpty())
      <div class="empty"><x-icon name="check" class="empty-art" style="height:48px"/><span class="stencil">You're all caught up</span>No services or renewals due right now.</div>
    @else
      <div class="jobs">
        @foreach ($alerts->take(6) as $a) @include('partials.job', ['a' => $a]) @endforeach
      </div>
    @endif
  </section>

  <div class="stack">
    <section class="panel">
      <div class="panel-head"><h2 class="panel-title">Update mileage</h2></div>
      <div class="stack">
        @foreach ($vehicles as $v)
          <form method="POST" action="{{ route('vehicles.odometer', $v) }}">
            @csrf
            <label class="label" for="quick-odo-{{ $v->id }}">{{ $v->display_name }}</label>
            <div class="row mt-1" style="flex-wrap:nowrap">
              <div class="input-group" style="flex:1">
                <input id="quick-odo-{{ $v->id }}" type="number" name="odometer" min="1" value="{{ $v->odometer ?: '' }}" inputmode="numeric" required>
                <span class="addon">km</span>
              </div>
              <button class="btn btn-primary">Save</button>
            </div>
            @if ($v->odometer_updated_at)<div class="small muted mt-1">Last updated {{ $v->odometer_updated_at->diffForHumans() }}</div>@endif
          </form>
        @endforeach
      </div>
    </section>

    <section class="panel">
      <div class="panel-head">
        <h2 class="panel-title">Recent services</h2>
        <a href="{{ route('services.index') }}" class="small">View all</a>
      </div>
      @forelse ($recent as $r)
        <div class="row between" style="padding:10px 0;border-bottom:1px solid var(--border);flex-wrap:nowrap">
          <div style="min-width:0">
            <div style="font-weight:600">{{ $r->title }}</div>
            <div class="small muted">{{ $r->vehicle->display_name }} · {{ $r->performed_on->format('d M Y') }}</div>
          </div>
          <div class="mono nowrap" style="font-weight:700">{{ money($r->cost) }}</div>
        </div>
      @empty
        <p class="muted mb-0">No services logged yet.</p>
      @endforelse
    </section>
  </div>
</div>

<div class="panel-head mt-3"><h2 class="panel-title">My vehicles</h2></div>
<div class="bays">
  @foreach ($vehicles as $vehicle)
    @include('partials.bay', ['vehicle' => $vehicle])
  @endforeach
</div>
@endsection
