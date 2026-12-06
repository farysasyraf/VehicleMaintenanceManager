@props(['user', 'size' => 36])
<span {{ $attributes->class('avatar') }} style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * 0.4) }}px">
  @if ($user->avatar_url)
    <img src="{{ $user->avatar_url }}" alt="">
  @else
    <span class="placeholder" aria-hidden="true">{{ $user->initials }}</span>
  @endif
</span>
