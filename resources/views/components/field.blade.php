@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null, 'addon' => null, 'pre' => null, 'class' => ''])
@php $id = $attributes->get('id', 'f_'.str_replace(['[', ']'], '_', $name)); $val = old($name, $value); @endphp
<div class="field {{ $class }}">
  @if ($label)<label for="{{ $id }}">{{ $label }}</label>@endif
  @if ($type === 'textarea')
    <textarea id="{{ $id }}" name="{{ $name }}" {{ $attributes->except('id') }}>{{ $val }}</textarea>
  @elseif ($addon || $pre)
    <div class="input-group">
      @if ($pre)<span class="addon pre">{{ $pre }}</span>@endif
      <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" {{ $attributes->except('id') }}>
      @if ($addon)<span class="addon">{{ $addon }}</span>@endif
    </div>
  @else
    <input id="{{ $id }}" type="{{ $type }}" name="{{ $name }}" value="{{ $val }}" {{ $attributes->except('id') }}>
  @endif
  @if ($hint)<span class="hint">{{ $hint }}</span>@endif
  @error($name)<span class="error">{{ $message }}</span>@enderror
</div>
