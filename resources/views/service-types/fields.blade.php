<div class="form-grid">
  <x-field name="name" label="Name" :value="$t?->name" class="span-2" required :id="$p.'-name'"/>
  <div class="field span-2">
    <label for="{{ $p }}-cat">Category</label>
    <select id="{{ $p }}-cat" name="category">
      @foreach (\App\Models\ServiceType::CATEGORIES as $k => $label)<option value="{{ $k }}" @selected(($t?->category ?? 'maintenance') === $k)>{{ $label }}</option>@endforeach
    </select>
  </div>
  <div class="field span-2">
    <label for="{{ $p }}-for">Used on</label>
    <select id="{{ $p }}-for" name="applies_to">
      @foreach (\App\Models\ServiceType::APPLIES_TO as $k => $label)<option value="{{ $k }}" @selected(($t?->applies_to ?? '') === $k)>{{ $label }}</option>@endforeach
    </select>
  </div>
  <x-field name="default_interval_km" label="Default every" type="number" min="100" :value="$t?->default_interval_km" addon="km" :id="$p.'-km'"/>
  <x-field name="default_interval_months" label="Or every" type="number" min="1" :value="$t?->default_interval_months" addon="months" :id="$p.'-mo'"/>
</div>
