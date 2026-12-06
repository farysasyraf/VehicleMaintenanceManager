@props(['vehicle', 'label' => 'Delete', 'iconOnly' => false])
{{-- Deletes a vehicle after an in-app confirmation (see garage.js data-confirm). --}}
<form method="POST" action="{{ route('vehicles.destroy', $vehicle) }}" {{ $attributes->class('inline-form') }}
      data-confirm="Delete {{ $vehicle->display_name }}{{ $vehicle->plate_number ? ' ('.$vehicle->plate_number.')' : '' }}?"
      data-confirm-detail="Its service history, reminders, fuel records, documents and photos will be deleted too. This can't be undone. If you've sold it, you can archive it instead (Edit → Archive) to keep the history."
      data-confirm-label="Delete vehicle">
  @csrf @method('DELETE')
  @if ($iconOnly)
    <button class="btn btn-sm btn-ghost btn-icon-danger" title="Delete {{ $vehicle->display_name }}" aria-label="Delete {{ $vehicle->display_name }}"><x-icon name="trash"/></button>
  @else
    <button class="btn btn-ghost btn-icon-danger"><x-icon name="trash"/>{{ $label }}</button>
  @endif
</form>
