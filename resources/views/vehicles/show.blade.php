@extends('layouts.app')
@section('title', $vehicle->display_name)
@section('crumbs')<a href="{{ route('vehicles.index') }}">My vehicles</a> / {{ $vehicle->plate_number ?: $vehicle->display_name }}@endsection
@section('heading', $vehicle->display_name)
@section('actions')
  <a href="{{ route('services.create', ['vehicle' => $vehicle->id]) }}" class="btn btn-primary"><x-icon name="plus"/>Log a service</a>
  <button type="button" class="btn" data-open="odo-{{ $vehicle->id }}"><x-icon name="gauge"/>Update mileage</button>
  <a href="{{ route('vehicles.report', $vehicle) }}" class="btn btn-ghost" target="_blank"><x-icon name="printer"/>Report</a>
  <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn btn-ghost"><x-icon name="edit"/>Edit</a>
  <x-delete-vehicle :vehicle="$vehicle"/>
@endsection

@php
  $state = $vehicle->overallStatus();
  $avg = $vehicle->averageKmPerDay();
@endphp

@section('content')
<section class="panel hero mb-3">
  <div class="hero-photo" data-photo-frame>
    @if ($vehicle->photo_url)<img src="{{ $vehicle->photo_url }}" alt="{{ $vehicle->display_name }}">@else<div class="placeholder"><x-vehicle-silhouette :type="$vehicle->type"/></div>@endif
    <x-photo-upload :vehicle="$vehicle" removable/>
  </div>
  <div class="hero-body">
    <div class="row between">
      <div class="row">
        @if ($vehicle->plate_number)<span class="plate lg">{{ $vehicle->plate_number }}</span>@endif
        <span class="muted">{{ $vehicle->full_name }}</span>
      </div>
      @if ($vehicle->archived_at)<x-status state="unknown" label="Archived"/>@endif
    </div>
    @unless ($vehicle->archived_at)
      <div class="health {{ $vehicle->schedules->isEmpty() && $state === 'unknown' ? 'unknown' : $state }}">
        <x-icon :name="$state === 'ok' ? 'check' : ($state === 'overdue' ? 'alert' : 'clock')"/>{{ $vehicle->healthSummary() }}
      </div>
    @endunless
    <div class="row" style="gap:24px;align-items:flex-end">
      <div>
        <div class="small muted">Mileage</div>
        <x-odo :km="$vehicle->odometer" size="lg"/>
      </div>
      <div>
        <div class="small muted">You drive about</div>
        <div style="font-weight:700">{{ $avg ? number_format($avg * 30).' km a month' : '—' }}</div>
        @unless ($avg)<div class="small muted">Update your mileage now and then to see this</div>@endunless
      </div>
      <div>
        <div class="small muted">Last updated</div>
        <div style="font-weight:700">{{ $vehicle->odometer_updated_at?->format('d M Y') ?? '—' }}</div>
      </div>
    </div>
    <div class="spec">
      <div><div class="k">Chassis / VIN</div><div class="v small">{{ $vehicle->vin ?: '—' }}</div></div>
      <div><div class="k">Type</div><div class="v">{{ $vehicle->type_label }}{{ $vehicle->engine_cc ? ' · '.$vehicle->engine_cc.'cc' : '' }}</div></div>
      <div><div class="k">Colour</div><div class="v">{{ $vehicle->colour ?: '—' }}</div></div>
      <div><div class="k">Fuel</div><div class="v">{{ $vehicle->fuel_type ?: '—' }}</div></div>
      <div><div class="k">Owned since</div><div class="v">{{ $vehicle->purchase_date?->format('M Y') ?? '—' }}</div></div>
      <div><div class="k">Total spent</div><div class="v">{{ money(array_sum($totals), 0) }}</div></div>
      <div><div class="k">Fuel economy</div><div class="v">{{ $economy['km_per_l'] ? $economy['km_per_l'].' km/L' : '—' }}</div></div>
    </div>
    @if ($vehicle->notes)<p class="small muted mb-0" style="white-space:pre-line">{{ $vehicle->notes }}</p>@endif
  </div>
</section>

<div class="grid grid-main">
  <div class="stack">
    {{-- ===== Schedule ===== --}}
    <section class="panel" id="schedule">
      <div class="panel-head">
        <h2 class="panel-title">Service reminders <span class="count">{{ $schedules->count() }}</span></h2>
        <div class="row">
          <button type="button" class="btn btn-sm btn-ghost" data-open="presets-dlg">Add common ones</button>
          <button type="button" class="btn btn-sm" data-open="sched-new"><x-icon name="plus"/>Add reminder</button>
        </div>
      </div>
      @if ($schedules->isEmpty())
        <div class="empty"><x-icon name="bell" class="empty-art" style="height:44px"/><span class="stencil">No reminders yet</span>Add things like engine oil or tyres and we'll tell you when they're due.
          <div class="mt-2"><button class="btn btn-primary btn-sm" data-open="presets-dlg">Add common reminders</button></div></div>
      @else
        <div class="sched">
          @foreach ($schedules as $s)
            @php $st = $s->status(); @endphp
            <div class="sched-row {{ $s->active ? '' : 'inactive' }}">
              <div>
                <div class="sched-name"><span class="led {{ $s->active ? $st->state : 'unknown' }}"></span>{{ $s->serviceType->name }}</div>
                <div class="sched-int">{{ $s->intervalLabel() }}{{ $s->active ? '' : ' · paused' }}</div>
              </div>
              <div>
                <div class="wear {{ $st->state }}"><span style="width:{{ min(100, $st->percentUsed ?? 0) }}%"></span></div>
                <div class="small muted mt-1">
                  @if ($s->last_done_on || $s->last_done_km !== null)
                    Last done {{ $s->last_done_on?->format('d M Y') ?? '' }}{{ $s->last_done_km !== null ? ' at '.km($s->last_done_km) : '' }}
                  @else
                    <button class="linkbtn" data-open="sched-{{ $s->id }}">Tell us when it was last done</button>
                  @endif
                </div>
              </div>
              <div class="sched-due">
                <x-status :state="$st->state"/>
                <div class="mono mt-1">{{ $st->summary() }}</div>
                @if ($st->state !== 'unknown' && ($st->nextDueKm || $st->effectiveDueDate))
                  <div class="small muted">
                    Next at {{ collect([$st->nextDueKm ? km($st->nextDueKm) : null, $st->effectiveDueDate ? 'around '.$st->effectiveDueDate->format('d M Y') : null])->filter()->implode(' · ') }}
                  </div>
                @endif
              </div>
              <div class="sched-actions">
                <a class="btn btn-sm btn-ghost" title="Log this service" aria-label="Log {{ $s->serviceType->name }} service" href="{{ route('services.create', ['vehicle' => $vehicle->id, 'type' => $s->service_type_id]) }}"><x-icon name="wrench"/></a>
                <button class="btn btn-sm btn-ghost" title="Edit reminder" aria-label="Edit {{ $s->serviceType->name }} reminder" data-open="sched-{{ $s->id }}"><x-icon name="edit"/></button>
              </div>
            </div>
            @push('dialogs')
              <dialog id="sched-{{ $s->id }}">
                <div class="dlg-head"><div class="panel-title">{{ $s->serviceType->name }}</div><button class="x" data-close aria-label="Close">&times;</button></div>
                <form method="POST" action="{{ route('schedules.update', $s) }}" class="dlg-body">
                  @csrf @method('PUT')
                  <div class="form-grid">
                    <x-field name="interval_km" label="Every" type="number" :value="$s->interval_km" min="100" addon="km" :id="'ik'.$s->id"/>
                    <x-field name="interval_months" label="Or every" type="number" :value="$s->interval_months" min="1" addon="months" :id="'im'.$s->id"/>
                    <x-field name="last_done_km" label="Last done at (mileage)" type="number" :value="$s->last_done_km" min="0" addon="km" :id="'lk'.$s->id"/>
                    <x-field name="last_done_on" label="Last done on" type="date" :value="$s->last_done_on?->toDateString()" :max="now()->toDateString()" :id="'lo'.$s->id"/>
                    <x-field name="due_soon_km" label="Remind me when" type="number" :value="$s->due_soon_km" min="0" addon="km left" :id="'dk'.$s->id"/>
                    <x-field name="due_soon_days" label="…or" type="number" :value="$s->due_soon_days" min="0" addon="days left" :id="'dd'.$s->id"/>
                    <x-field name="notes" label="Notes" :value="$s->notes" class="span-2" :id="'sn'.$s->id" placeholder="e.g. use 0W-20 only"/>
                  </div>
                  <input type="hidden" name="active" value="0">
                  <label class="check mt-2"><input type="checkbox" name="active" value="1" @checked($s->active)> Keep reminding me about this</label>
                  <div class="form-actions">
                    <button type="submit" form="sched-del-{{ $s->id }}" class="btn btn-danger btn-sm" style="margin-right:auto">Remove</button>
                    <button type="button" class="btn btn-ghost" data-close>Cancel</button>
                    <button class="btn btn-primary">Save</button>
                  </div>
                </form>
                <form id="sched-del-{{ $s->id }}" method="POST" action="{{ route('schedules.destroy', $s) }}" data-confirm="Remove {{ $s->serviceType->name }} from the schedule? Service history is kept.">@csrf @method('DELETE')</form>
              </dialog>
            @endpush
          @endforeach
        </div>
        <p class="small dim mt-2 mb-0">Due by mileage or time — whichever comes first. Dates are estimates based on how much you drive.</p>
      @endif
    </section>

    {{-- ===== Timeline ===== --}}
    <section class="panel" id="history">
      <div class="panel-head">
        <div class="panel-title">Service history <span class="count">{{ $records->count() }} · {{ money($totals['service'], 0) }}</span></div>
        <a href="{{ route('services.index', ['vehicle' => $vehicle->id]) }}" class="small">Search & export →</a>
      </div>
      @if ($records->isEmpty())
        <div class="empty"><x-icon name="wrench" class="empty-art" style="height:44px"/><span class="stencil">No services logged yet</span>Add past services too — it keeps your reminders accurate.</div>
      @else
        <div class="timeline">
          @php $year = null; @endphp
          @foreach ($records as $r)
            @if ($year !== $r->performed_on->year)
              @php $year = $r->performed_on->year; @endphp
              <div class="tl-year">{{ $year }}</div>
            @endif
            <div class="tl-item">@include('services.card', ['r' => $r, 'showVehicle' => false])</div>
          @endforeach
        </div>
      @endif
    </section>
  </div>

  <div class="stack">
    <section class="panel">
      <div class="panel-head">
        <div class="panel-title">Documents</div>
        <a href="{{ route('documents.index', ['vehicle' => $vehicle->id]) }}" class="small">Manage →</a>
      </div>
      @forelse ($vehicle->documents->sortBy('expires_on') as $d)
        <div class="row between" style="padding:8px 0;border-bottom:1px solid rgba(255,255,255,.05);flex-wrap:nowrap">
          <div><div style="font-weight:600">{{ $d->display_title }}</div>
            <div class="small muted">{{ $d->expires_on ? 'Expires '.$d->expires_on->format('d M Y') : 'No expiry' }}</div></div>
          <x-status :state="$d->status()" :label="$d->statusLabel()"/>
        </div>
      @empty
        <p class="muted small mb-0">Track road tax, insurance and warranty here. <a href="{{ route('documents.index', ['vehicle' => $vehicle->id]) }}">Add one →</a></p>
      @endforelse
    </section>

    <section class="panel">
      <div class="panel-head">
        <div class="panel-title">Fuel</div>
        <a href="{{ route('fuel.index', ['vehicle' => $vehicle->id]) }}" class="small">Fuel log →</a>
      </div>
      <div class="grid grid-2" style="gap:10px">
        <div class="stat"><div class="stat-label">Economy</div><div class="stat-value" style="font-size:1.5rem">{{ $economy['km_per_l'] ?? '—' }}<small class="muted"> km/L</small></div>
          <div class="stat-sub">{{ $economy['l_per_100km'] ? $economy['l_per_100km'].' L/100km' : 'Fill to full twice to see this' }}</div></div>
        <div class="stat"><div class="stat-label">Fuel cost per km</div><div class="stat-value" style="font-size:1.5rem">{{ $economy['cost_per_km'] !== null ? money($economy['cost_per_km'], 2) : '—' }}</div>
          <div class="stat-sub">{{ money($totals['fuel'], 0) }} total</div></div>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head">
        <div class="panel-title">Mileage history</div>
        <button class="btn btn-sm btn-ghost" data-open="odo-{{ $vehicle->id }}">Update</button>
      </div>
      @forelse ($readings as $o)
        <div class="row between small" style="padding:5px 0;border-bottom:1px solid rgba(255,255,255,.04)">
          <span class="muted">{{ $o->recorded_on->format('d M Y') }} </span>
          <span class="mono">{{ km($o->reading) }}</span>
        </div>
      @empty
        <p class="muted small mb-0">No readings yet.</p>
      @endforelse
    </section>
  </div>
</div>

@push('dialogs')
  @include('partials.odo-dialog', ['vehicle' => $vehicle])

  <dialog id="sched-new">
    <div class="dlg-head"><div class="panel-title">Add a reminder</div><button class="x" data-close aria-label="Close">&times;</button></div>
    <form method="POST" action="{{ route('schedules.store', $vehicle) }}" class="dlg-body">
      @csrf
      @php $used = $schedules->pluck('service_type_id')->all(); @endphp
      <div class="form-grid">
        <div class="field span-2">
          <label for="new-type">What to remind you about</label>
          <select id="new-type" name="service_type_id" required
            onchange="var o=this.selectedOptions[0];this.form.interval_km.value=o.dataset.km||'';this.form.interval_months.value=o.dataset.mo||'';">
            <option value="">Choose…</option>
            @foreach ($types->whereNotIn('id', $used) as $t)
              <option value="{{ $t->id }}" data-km="{{ $t->intervalsFor($vehicle->type)[0] }}" data-mo="{{ $t->intervalsFor($vehicle->type)[1] }}">{{ $t->name }}{{ $t->isPreset() ? '' : ' (custom)' }}</option>
            @endforeach
          </select>
          <span class="hint">Missing one? <a href="{{ route('service-types.index') }}">Add your own type</a>.</span>
        </div>
        <x-field name="interval_km" label="Every" type="number" min="100" addon="km" id="n-ik"/>
        <x-field name="interval_months" label="Or every" type="number" min="1" addon="months" id="n-im"/>
        <x-field name="last_done_km" label="Last done at (mileage)" type="number" min="0" addon="km" id="n-lk" hint="Leave blank if you're not sure"/>
        <x-field name="last_done_on" label="Last done on" type="date" :max="now()->toDateString()" id="n-lo"/>
        <x-field name="due_soon_km" label="Remind me when" type="number" min="0" addon="km left" id="n-dk" placeholder="auto"/>
        <x-field name="due_soon_days" label="…or" type="number" min="0" addon="days left" id="n-dd" placeholder="auto"/>
        <p class="small muted span-2 mb-0">Leave "Remind me when" blank and we'll pick a sensible time.</p>
      </div>
      <div class="form-actions">
        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
        <button class="btn btn-primary">Add to schedule</button>
      </div>
    </form>
  </dialog>

  <dialog id="presets-dlg" class="wide">
    <div class="dlg-head"><div class="panel-title">Common reminders</div><button class="x" data-close aria-label="Close">&times;</button></div>
    <form method="POST" action="{{ route('schedules.presets', $vehicle) }}" class="dlg-body">
      @csrf
      <p class="small muted">Usual intervals for a {{ strtolower($vehicle->type_label) }}. Your owner's manual is the best guide — you can change these any time.</p>
      <div class="chips">
        @foreach ($types->filter(fn ($t) => $t->hasIntervalFor($vehicle->type))->whereNotIn('id', $used) as $t)
          <label class="chip"><input type="checkbox" name="presets[]" value="{{ $t->id }}"><span>{{ $t->name }}<small>Every {{ $t->defaultIntervalLabel($vehicle->type) }}</small></span></label>
        @endforeach
      </div>
      <div class="form-actions">
        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
        <button class="btn btn-primary">Add selected</button>
      </div>
    </form>
  </dialog>
@endpush
@endsection
