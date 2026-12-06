@props(['vehicle', 'removable' => false])
@php $has = (bool) $vehicle->photo_path; @endphp
<div {{ $attributes->class('photo-actions') }}>
  <form method="POST" action="{{ route('vehicles.photo', $vehicle) }}" enctype="multipart/form-data" data-photo-form>
    @csrf
    <label class="photo-btn" title="{{ $has ? 'Change photo' : 'Add a photo' }}">
      <x-icon name="camera"/>
      <span data-photo-label>{{ $has ? 'Change photo' : 'Add photo' }}</span>
      <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
             aria-label="{{ $has ? 'Change' : 'Add a' }} photo of {{ $vehicle->display_name }}">
    </label>
  </form>
  @if ($removable && $has)
    <form method="POST" action="{{ route('vehicles.photo.destroy', $vehicle) }}" data-confirm="Remove the photo of {{ $vehicle->display_name }}?">
      @csrf @method('DELETE')
      <button class="photo-btn" title="Remove photo" aria-label="Remove photo"><x-icon name="trash"/></button>
    </form>
  @endif
</div>
