@extends('layouts.app')
@php $editing = $record->exists; @endphp
@section('title', $editing ? 'Edit service' : 'Log a service')
@section('crumbs')<a href="{{ route('services.index') }}">Service history</a> / {{ $editing ? 'Edit' : 'New' }}@endsection
@section('heading', $editing ? 'Edit service' : 'Log a service')

@section('content')
<form method="POST" action="{{ $editing ? route('services.update', $record) : route('services.store') }}" enctype="multipart/form-data" data-service-form>
  @csrf
  @if ($editing) @method('PUT') @endif

  <div class="grid grid-main">
    <div class="stack">
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">When and where</h2></div>
        <div class="form-grid">
          <div class="field">
            <label for="vehicle_id">Vehicle</label>
            <select id="vehicle_id" name="vehicle_id" required>
              @foreach ($vehicles as $v)
                <option value="{{ $v->id }}" data-type="{{ $v->type }}" @selected(old('vehicle_id', $record->vehicle_id) == $v->id)>{{ $v->display_name }}{{ $v->plate_number ? ' · '.$v->plate_number : '' }} ({{ km($v->odometer) }})</option>
              @endforeach
            </select>
          </div>
          <x-field name="performed_on" label="Date" type="date" :value="$record->performed_on?->toDateString()" required/>
          <x-field name="odometer" label="Mileage at service" type="number" :value="$record->odometer" min="0" addon="km" inputmode="numeric" hint="Usually printed on your receipt."/>
          <x-field name="cost" label="Total cost" type="number" step="0.01" min="0" :value="$record->cost" :pre="config('garage.currency')"/>
          <x-field name="title" label="Title (optional)" :value="$record->title" class="span-2" placeholder="e.g. 50,000 km service" hint="Leave blank and we'll name it for you."/>
          <x-field name="workshop" label="Workshop" :value="$record->workshop" list="workshops"/>
          <x-field name="parts" label="Parts used" :value="$record->parts" placeholder="Oil grade, filter / chain / belt part no…"/>
          <x-field name="notes" label="Notes" type="textarea" :value="$record->notes" class="span-2" placeholder="Anything worth remembering — advice for next time, warranty info…"/>
        </div>
        <datalist id="workshops">
          @foreach (\App\Models\ServiceRecord::whereIn('vehicle_id', $vehicles->pluck('id'))->whereNotNull('workshop')->distinct()->pluck('workshop') as $w)<option>{{ $w }}</option>@endforeach
        </datalist>
      </section>
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">What was done?</h2></div>
        @php
          $selected = array_map('intval', (array) old('types', $selectedTypes));
          $grouped = $types->groupBy('category');
        @endphp
        @php
          $currentVehicle = $vehicles->firstWhere('id', (int) old('vehicle_id', $record->vehicle_id)) ?? $vehicles->first();
          $vType = $currentVehicle?->type ?? 'car';
        @endphp
        @foreach (\App\Models\ServiceType::CATEGORIES as $cat => $catLabel)
          @continue(! $grouped->has($cat))
          @php $anyVisible = $grouped[$cat]->contains(fn ($t) => $t->appliesTo($vType) || in_array($t->id, $selected)); @endphp
          <div class="chip-group" data-chip-group @if (! $anyVisible) hidden @endif>
            <div class="label mb-1 mt-2">{{ $catLabel }}</div>
            <div class="chips">
              @foreach ($grouped[$cat] as $t)
                <label class="chip" data-applies="{{ $t->applies_to }}" @if (! $t->appliesTo($vType) && ! in_array($t->id, $selected)) hidden @endif>
                  <input type="checkbox" name="types[]" value="{{ $t->id }}" data-name="{{ $t->name }}" @checked(in_array($t->id, $selected))><span>{{ $t->name }}</span>
                </label>
              @endforeach
            </div>
          </div>
        @endforeach
        @error('types')<div class="error-text mt-2">{{ $message }}</div>@enderror
        <p class="small dim mt-2 mb-0">We'll update the reminders for anything you tick. Missing something? <a href="{{ route('service-types.index') }}">Add your own type</a></p>
      </section>

    </div>

    <div class="stack">
      <section class="panel">
        <div class="panel-head"><h2 class="panel-title">Receipts & photos <span class="count">optional</span></h2></div>
        <label class="filedrop">
          <x-icon name="clip" style="width:20px;height:20px"/>
          <span data-files="Attach images or PDFs (10 MB each)">Attach images or PDFs (10 MB each)</span>
          <input type="file" name="files[]" multiple accept="image/*,application/pdf">
        </label>
        @error('files.*')<div class="error-text mt-1">{{ $message }}</div>@enderror
        @if ($editing && $record->attachments->isNotEmpty())
          <div class="mt-2 stack" style="--gap:6px">
            @foreach ($record->attachments as $att)
              <div class="row between small">
                <a href="{{ $att->url }}" target="_blank">{{ $att->original_name }}</a>
                <button type="submit" form="att-del-{{ $att->id }}" class="linkbtn danger small">Remove</button>
              </div>
            @endforeach
          </div>
        @endif
      </section>

      <section class="panel">
        <label class="check"><input type="checkbox" name="create_schedules" value="1" @checked(old('create_schedules', ! $editing))> Remind me next time for these too</label>
        <p class="small dim mt-1 mb-0">Adds a reminder using the usual interval, if there isn't one already.</p>
      </section>

      <div class="form-actions mt-0">
        <a href="{{ url()->previous() }}" class="btn btn-ghost">Cancel</a>
        <button class="btn btn-primary">{{ $editing ? 'Save changes' : 'Save service' }}</button>
      </div>
    </div>
  </div>
</form>

@if ($editing)
  @foreach ($record->attachments as $att)
    <form id="att-del-{{ $att->id }}" method="POST" action="{{ route('attachments.destroy', $att) }}" data-confirm="Remove {{ $att->original_name }}?">@csrf @method('DELETE')</form>
  @endforeach
  <form method="POST" action="{{ route('services.destroy', $record) }}" class="mt-3" data-confirm="Delete this service? Reminders will be recalculated from your other records.">
    @csrf @method('DELETE')
    <button class="btn btn-danger btn-sm"><x-icon name="trash"/>Delete this service</button>
  </form>
@endif
@endsection
