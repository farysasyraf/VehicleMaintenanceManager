@props(['state' => 'unknown', 'label' => null])
<span {{ $attributes->merge(['class' => "status $state"]) }}><span class="led {{ $state }}"></span>{{ $label ?? \App\Support\ScheduleStatus::labelFor($state) }}</span>
