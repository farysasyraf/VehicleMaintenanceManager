@extends('layouts.app')
@php
  $editing = $vehicle->exists;
  $currentType = old('type', $vehicle->type ?? 'car');
  $typeHints = [
      'car' => ['make' => 'e.g. Perodua, Toyota, Honda', 'model' => 'e.g. Myvi 1.5 AV', 'nick' => 'e.g. Family car'],
      'motorcycle' => ['make' => 'e.g. Yamaha, Honda, Kawasaki', 'model' => 'e.g. Y15ZR, RS150R, Ninja 250', 'nick' => 'e.g. My daily ride'],
      'scooter' => ['make' => 'e.g. Yamaha, Honda, Vespa', 'model' => 'e.g. NVX 155, ADV 160, Vario', 'nick' => 'e.g. City scooter'],
  ];
  $moreOpen = $editing || $errors->hasAny(['vin', 'engine_cc', 'fuel_type', 'purchase_date', 'purchase_price', 'notes']);
@endphp
@section('title', $editing ? 'Edit '.$vehicle->display_name : 'Add a vehicle')
@section('crumbs')<a href="{{ route('vehicles.index') }}">My vehicles</a> / {{ $editing ? $vehicle->display_name : 'Add' }}@endsection
@section('heading', $editing ? 'Edit vehicle' : 'Add a vehicle')

@section('content')
<form method="POST" action="{{ $editing ? route('vehicles.update', $vehicle) : route('vehicles.store') }}" enctype="multipart/form-data"
      data-vehicle-form data-hints='@json($typeHints)' data-starters='@json(\App\Models\ServiceType::STARTER_SETS)'>
  @csrf
  @if ($editing) @method('PUT') @endif

  <section class="panel mb-3">
    <div class="panel-head"><h2 class="panel-title">What kind of vehicle is it?</h2></div>
    <div class="type-picker" role="radiogroup" aria-label="Vehicle type">
      @foreach (\App\Models\Vehicle::TYPES as $key => $label)
        <label class="type-card">
          <input type="radio" name="type" value="{{ $key }}" @checked($currentType === $key)>
          <span>
            <x-vehicle-silhouette :type="$key"/>
            <b>{{ $label }}</b>
            <small>{{ ['car' => 'Cars, MPVs, SUVs, pickups', 'motorcycle' => 'Manual bikes with a chain', 'scooter' => 'Automatic scooters'][$key] }}</small>
          </span>
        </label>
      @endforeach
    </div>
  </section>

  <div class="grid grid-main">
    <div class="stack">
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">The basics</h2></div>
        <div class="form-grid">
          <x-field name="make" label="Brand" :value="$vehicle->make" required :placeholder="$typeHints[$currentType]['make']"/>
          <x-field name="model" label="Model" :value="$vehicle->model" required :placeholder="$typeHints[$currentType]['model']"/>
          <x-field name="plate_number" label="Plate number" :value="$vehicle->plate_number" style="text-transform:uppercase" placeholder="WXY 1234"/>
          <x-field name="year" label="Year" type="number" :value="$vehicle->year" min="1900" :max="date('Y') + 1" placeholder="e.g. {{ date('Y') - 3 }}"/>
          <x-field name="odometer" label="Current mileage" type="number" :value="$vehicle->odometer ?: ''" min="0" addon="km" :required="! $editing" inputmode="numeric"
            :hint="$editing ? 'Changing this saves a new reading.' : 'Check the odometer on your dashboard.'"/>
          <x-field name="colour" label="Colour" :value="$vehicle->colour"/>
          <x-field name="nickname" label="Nickname (optional)" :value="$vehicle->nickname" class="span-2" hint="Shown instead of brand and model." :placeholder="$typeHints[$currentType]['nick']"/>
        </div>

        <details class="more mt-3" @if ($moreOpen) open @endif>
          <summary>More details <small>— optional</small></summary>
          <div class="form-grid">
            <x-field name="vin" label="Chassis / VIN number" :value="$vehicle->vin" style="text-transform:uppercase" hint="Found on your registration card (geran)."/>
            <x-field name="engine_cc" label="Engine size" type="number" :value="$vehicle->engine_cc" min="30" addon="cc" inputmode="numeric"/>
            <x-field name="fuel_type" label="Fuel" :value="$vehicle->fuel_type" placeholder="e.g. Petrol RON95" list="fuel-types"/>
            <x-field name="purchase_date" label="Bought on" type="date" :value="$vehicle->purchase_date?->toDateString()"/>
            <x-field name="purchase_price" label="Price paid" type="number" step="0.01" min="0" :value="$vehicle->purchase_price" :pre="config('garage.currency')"/>
            <x-field name="notes" label="Notes" type="textarea" :value="$vehicle->notes" class="span-2" placeholder="Tyre sizes, oil type, anything worth remembering…"/>
          </div>
          <datalist id="fuel-types"><option>Petrol RON95</option><option>Petrol RON97</option><option>Diesel</option><option>Hybrid</option><option>Electric</option></datalist>
        </details>
      </section>

      @if (! $editing && $presets->isNotEmpty())
      <section class="panel">
        <div class="panel-head">
          <div>
            <h2 class="panel-title">What should we remind you about?</h2>
            <p class="small muted mb-0 mt-1">We've picked the usual ones. Untick anything you don't need — you can change this any time.</p>
          </div>
        </div>
        @php $picked = array_map('intval', (array) old('presets', [])); @endphp
        <div class="chips" data-preset-chips data-touched="{{ old('presets') ? '1' : '' }}">
          @foreach ($presets as $p)
            @php
              $applies = collect(array_keys(\App\Models\Vehicle::TYPES))->filter(fn ($vt) => $p->appliesTo($vt) && $p->hasIntervalFor($vt))->values();
              $labels = $applies->mapWithKeys(fn ($vt) => [$vt => 'Every '.$p->defaultIntervalLabel($vt)]);
              $checked = old('presets') ? in_array($p->id, $picked) : in_array($p->name, \App\Models\ServiceType::STARTER_SETS[$currentType] ?? []);
            @endphp
            <label class="chip" data-applies="{{ $applies->implode(',') }}" data-labels='@json($labels)' data-name="{{ $p->name }}" @if (! $applies->contains($currentType)) hidden @endif>
              <input type="checkbox" name="presets[]" value="{{ $p->id }}" @checked($checked && $applies->contains($currentType))>
              <span>{{ $p->name }}<small>{{ $labels[$currentType] ?? '' }}</small></span>
            </label>
          @endforeach
        </div>
      </section>
      @endif
    </div>

    <div class="stack">
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">Photo <span class="count">optional</span></h2></div>
        <div class="hero-photo" data-photo-frame style="min-height:170px;border-radius:10px;overflow:hidden;margin-bottom:12px">
          @if ($vehicle->photo_url)
            <img src="{{ $vehicle->photo_url }}" alt="">
          @else
            <div class="placeholder">
              @foreach (array_keys(\App\Models\Vehicle::TYPES) as $vt)
                <x-vehicle-silhouette :type="$vt" :data-silhouette="$vt" :hidden="$vt !== $currentType"/>
              @endforeach
            </div>
          @endif
        </div>
        <label class="filedrop">
          <x-icon name="clip" style="width:20px;height:20px"/>
          <span data-files="Choose a photo">Choose a photo</span>
          <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
        </label>
        @if ($vehicle->photo_url)
          <label class="check mt-2"><input type="checkbox" name="remove_photo" value="1"> Remove current photo</label>
        @endif
      </section>

      @if ($editing)
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">Sold or not in use?</h2></div>
        <input type="hidden" name="archived" value="0">
        <label class="check"><input type="checkbox" name="archived" value="1" @checked($vehicle->archived_at)> Archive this vehicle</label>
        <p class="small muted mt-1 mb-0">Its history is kept, but you won't get reminders for it.</p>
      </section>
      @endif

      <div class="form-actions mt-0">
        <a href="{{ $editing ? route('vehicles.show', $vehicle) : route('vehicles.index') }}" class="btn btn-ghost">Cancel</a>
        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Add vehicle' }}</button>
      </div>
    </div>
  </div>
</form>

@if ($editing)
  <section class="panel mt-3 danger-zone">
    <div class="row between" style="gap:12px;flex-wrap:wrap">
      <div>
        <h2 class="panel-title">Delete this vehicle</h2>
        <p class="small muted mb-0 mt-1">Removes it with all its history, fuel records, documents and photos.</p>
      </div>
      <x-delete-vehicle :vehicle="$vehicle" label="Delete vehicle"/>
    </div>
  </section>
@endif
@endsection
