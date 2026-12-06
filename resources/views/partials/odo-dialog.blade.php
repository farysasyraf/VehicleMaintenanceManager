@php $current = (int) $vehicle->odometer; @endphp
<dialog id="odo-{{ $vehicle->id }}" aria-labelledby="odo-title-{{ $vehicle->id }}">
  <div class="dlg-head">
    <h2 class="panel-title" id="odo-title-{{ $vehicle->id }}">Update mileage</h2>
    <button class="x" data-close aria-label="Close">&times;</button>
  </div>
  <div class="dlg-body stack">
    <p class="muted mb-0">{{ $vehicle->display_name }} — currently <strong>{{ km($current) }}</strong>.</p>

    {{-- 1. Normal update: a new, higher reading. --}}
    <form method="POST" action="{{ route('vehicles.odometer', $vehicle) }}" class="stack">
      @csrf
      <div class="form-grid">
        {{-- Plain inputs (not x-field): several of these dialogs share one page, so old values/errors must not leak between them. --}}
        <div class="field">
          <label for="odo-in-{{ $vehicle->id }}">New odometer reading</label>
          <div class="input-group">
            <input id="odo-in-{{ $vehicle->id }}" type="number" name="odometer" min="{{ max(1, $current) }}" required inputmode="numeric"
                   placeholder="{{ $current ? 'At least '.number_format($current) : 'e.g. 12000' }}">
            <span class="addon">km</span>
          </div>
        </div>
        <div class="field">
          <label for="odo-date-{{ $vehicle->id }}">Date</label>
          <input id="odo-date-{{ $vehicle->id }}" type="date" name="recorded_on" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}">
        </div>
      </div>
      <p class="small muted mb-0">We use this to work out when your next service is due.</p>
      <div class="form-actions mt-0">
        <button type="button" class="btn btn-ghost" data-close>Cancel</button>
        <button class="btn btn-primary">Save reading</button>
      </div>
    </form>

    {{-- 2. Typo fix: set the current mileage to any number. --}}
    @if ($current)
    <details class="more">
      <summary>Typed the wrong mileage? Fix it</summary>
      <form method="POST" action="{{ route('vehicles.odometer', $vehicle) }}" class="stack">
        @csrf
        <input type="hidden" name="correct" value="1">
        <div class="field">
          <label for="odo-fix-{{ $vehicle->id }}">Correct current mileage</label>
          <div class="input-group">
            <input id="odo-fix-{{ $vehicle->id }}" type="number" name="odometer" min="1" value="{{ $current }}" required inputmode="numeric">
            <span class="addon">km</span>
          </div>
          <span class="hint">This replaces the current reading, so it can be lower. Readings above it are removed.</span>
        </div>
        <div class="form-actions mt-0">
          <button class="btn">Fix mileage</button>
        </div>
      </form>
    </details>
    @endif
  </div>
</dialog>
