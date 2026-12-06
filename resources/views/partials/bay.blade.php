@php
  $state = $vehicle->overallStatus();
  $last = $vehicle->lastService();
  $next = $vehicle->nextService();
  $ns = $next?->status();
@endphp
<div class="bay {{ $vehicle->archived_at ? 'archived' : '' }}">
  <div class="bay-media" data-photo-frame>
  <a href="{{ route('vehicles.show', $vehicle) }}" class="bay-photo" aria-label="Open {{ $vehicle->display_name }}">
    @if ($vehicle->photo_url)
      <img src="{{ $vehicle->photo_url }}" alt="">
    @else
      <div class="placeholder"><x-vehicle-silhouette :type="$vehicle->type"/></div>
    @endif
    @if ($vehicle->plate_number)<span class="bay-tag"><span class="plate">{{ $vehicle->plate_number }}</span></span>@endif
    @if ($vehicle->archived_at)<span class="bay-state"><x-status state="unknown" label="Archived"/></span>@endif
  </a>
  @unless ($vehicle->archived_at)<x-photo-upload :vehicle="$vehicle"/>@endunless
  </div>
  <div class="bay-body">
    <div>
      <a href="{{ route('vehicles.show', $vehicle) }}" class="bay-name">{{ $vehicle->display_name }}</a>
      <div class="bay-sub">{{ $vehicle->full_name }}{{ $vehicle->engine_cc ? " · {$vehicle->engine_cc}cc" : '' }}</div>
    </div>

    @unless ($vehicle->archived_at)
      <div class="health {{ $vehicle->schedules->isEmpty() && $state === 'unknown' ? 'unknown' : $state }}">
        <x-icon :name="$state === 'ok' ? 'check' : ($state === 'overdue' ? 'alert' : 'clock')"/>
        {{ $vehicle->healthSummary() }}
      </div>
    @endunless

    <dl class="kv">
      <dt>Mileage</dt>
      <dd><x-odo :km="$vehicle->odometer" size="sm"/></dd>
      <dt>Next</dt>
      <dd>
        @if ($next)
          <strong>{{ $next->serviceType->name }}</strong> <span class="muted">· {{ $ns->summary() }}</span>
        @else <span class="muted">No reminders yet</span>@endif
      </dd>
      <dt>Last</dt>
      <dd>
        @if ($last)
          {{ $last->title }} <span class="muted">· {{ $last->performed_on->format('d M Y') }}</span>
        @else <span class="muted">Nothing logged yet</span>@endif
      </dd>
    </dl>
  </div>
  <div class="bay-foot">
    @unless ($vehicle->archived_at)
      <a href="{{ route('services.create', ['vehicle' => $vehicle->id]) }}" class="btn btn-sm btn-primary"><x-icon name="plus"/>Log service</a>
      <button type="button" class="btn btn-sm" data-open="odo-{{ $vehicle->id }}"><x-icon name="gauge"/>Update mileage</button>
    @endunless
    <x-delete-vehicle :vehicle="$vehicle" icon-only class="push-right"/>
  </div>
</div>
@push('dialogs')
  @include('partials.odo-dialog', ['vehicle' => $vehicle])
@endpush
