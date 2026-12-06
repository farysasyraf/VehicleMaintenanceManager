<dialog id="odo-{{ $vehicle->id }}" aria-labelledby="odo-title-{{ $vehicle->id }}">
  <div class="dlg-head">
    <h2 class="panel-title" id="odo-title-{{ $vehicle->id }}">Update mileage</h2>
    <button class="x" data-close aria-label="Close">&times;</button>
  </div>
  <form method="POST" action="{{ route('vehicles.odometer', $vehicle) }}" class="dlg-body stack">
    @csrf
    <p class="muted mb-0">{{ $vehicle->display_name }} — currently <strong>{{ km($vehicle->odometer) }}</strong>.</p>
    <div class="form-grid">
      <x-field name="odometer" label="Odometer reading now" type="number" min="1" :value="$vehicle->odometer ?: ''" addon="km" required inputmode="numeric" :id="'odo-in-'.$vehicle->id"/>
      <x-field name="recorded_on" label="Date" type="date" :value="now()->toDateString()" :max="now()->toDateString()" :id="'odo-date-'.$vehicle->id"/>
    </div>
    <p class="small muted mb-0">We use this to work out when your next service is due.</p>
    <div class="form-actions mt-0">
      <button type="button" class="btn btn-ghost" data-close>Cancel</button>
      <button class="btn btn-primary">Save</button>
    </div>
  </form>
</dialog>
