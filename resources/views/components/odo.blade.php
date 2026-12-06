@props(['km' => 0, 'size' => 'md'])
<span {{ $attributes->merge(['class' => "odo $size"]) }}><b>{{ number_format((int) $km) }}</b><span class="unit">km</span></span>
