@extends('layouts.app')
@section('title', 'Reminders')
@section('heading', 'Reminders')

@section('content')
<div class="panel reminder-banner">
  <div>
    <span class="confirm-icon" style="background:var(--accent-soft);color:var(--accent)"><x-icon name="bell"/></span>
    <span>
      <strong>Phone notifications {{ auth()->user()->phone_notifications ? 'are on' : 'are off' }}</strong>
      <span class="small muted" style="display:block">{{ auth()->user()->phone_notifications
        ? 'You\'ll be notified at '.\Illuminate\Support\Carbon::createFromFormat('H:i', auth()->user()->notify_time ?: '09:00')->format('g:i a').' when something needs attention.'
        : 'Get these reminders on your phone, even when the app is closed.' }}</span>
    </span>
  </div>
  <a href="{{ route('settings.notifications') }}" class="btn {{ auth()->user()->phone_notifications ? '' : 'btn-primary' }} btn-sm">{{ auth()->user()->phone_notifications ? 'Change' : 'Turn on' }}</a>
</div>
<section class="panel">
  <div class="panel-head">
    <h2 class="panel-title">Coming up and overdue <span class="count">{{ $alerts->where('state', 'overdue')->count() }} overdue · {{ $alerts->where('state', 'due_soon')->count() }} coming up</span></h2>
  </div>
  @if ($alerts->isEmpty())
    <div class="empty"><x-icon name="check" class="empty-art" style="height:48px"/><span class="stencil">You're all caught up</span>Nothing is overdue or coming up for your vehicles.</div>
  @else
    <div class="jobs">@foreach ($alerts as $a) @include('partials.job', ['a' => $a]) @endforeach</div>
  @endif
  <p class="small muted mt-2 mb-0">We'll also send these to your email once a day.</p>
</section>
@endsection
