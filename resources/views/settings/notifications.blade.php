@extends('layouts.app')
@section('title', 'Notifications')
@section('heading', 'Notifications')

@section('content')
<div class="grid grid-main">
  <div class="stack">
    <form method="POST" action="{{ route('settings.notifications.update') }}" class="panel stack" data-notify-form>
      @csrf @method('PUT')

      <label class="switch-row">
        <span>
          <strong>Phone notifications</strong>
          <span class="small muted">Get a notification when a service is coming up or due, and before road tax or insurance expires.</span>
        </span>
        <input type="hidden" name="phone_notifications" value="0">
        <input type="checkbox" name="phone_notifications" value="1" class="switch" @checked($user->phone_notifications) data-notify-toggle>
      </label>

      @if (! $onPhone)
        <div class="note">
          <x-icon name="bell"/>
          <span>Notifications are delivered by the <strong>Garage Log phone app</strong>. Turn this on in the app on your phone.
            On this computer you can still see everything on the <a href="{{ route('alerts') }}">Reminders</a> page.</span>
        </div>
      @elseif ($user->phone_notifications && $permission === 'denied')
        <div class="note warn">
          <x-icon name="alert"/>
          <span><strong>Notifications are blocked for Garage Log.</strong> To allow them, open your phone's
            <strong>Settings → Apps → Garage Log → Notifications</strong> and turn them on.</span>
        </div>
      @endif

      <div class="stack" data-notify-options @if (! $user->phone_notifications) hidden @endif>
        <div class="field" style="max-width:220px">
          <label for="notify_time">Notify me at</label>
          <input id="notify_time" type="time" name="notify_time" value="{{ old('notify_time', $user->notify_time ?: '09:00') }}" step="900" required>
          <span class="hint">Reminders arrive at this time of day.</span>
        </div>

        <div class="stack" style="gap:10px">
          <span class="label-like">Remind me about</span>
          <input type="hidden" name="notify_services" value="0">
          <label class="check check-desc"><input type="checkbox" name="notify_services" value="1" @checked($user->notify_services)>
            <span>Services <span class="muted small">When one is coming up, due, or overdue</span></span></label>
          <input type="hidden" name="notify_documents" value="0">
          <label class="check check-desc"><input type="checkbox" name="notify_documents" value="1" @checked($user->notify_documents)>
            <span>Road tax, insurance &amp; other documents <span class="muted small">Before they expire</span></span></label>
        </div>
      </div>

      <div class="form-actions mt-0">
        <button class="btn btn-primary">Save</button>
      </div>
    </form>

    @if ($onPhone && $user->phone_notifications)
      <form method="POST" action="{{ route('settings.notifications.test') }}" class="panel row between" style="gap:12px;flex-wrap:wrap">
        @csrf
        <div>
          <h2 class="panel-title">Check it works</h2>
          <p class="small muted mb-0 mt-1">Sends a test notification in about 5 seconds.</p>
        </div>
        <button class="btn"><x-icon name="bell"/>Send a test</button>
      </form>
    @endif
  </div>

  <div class="stack">
    <section class="panel">
      <div class="panel-head"><h2 class="panel-title">Coming up</h2></div>
      @if (! $user->phone_notifications)
        <p class="muted mb-0">Turn on phone notifications to see what you'll be reminded about.</p>
      @elseif ($upcoming->isEmpty())
        <p class="muted mb-0">Nothing scheduled yet. Add service reminders or document expiry dates to your vehicles, and keep your mileage up to date.</p>
      @else
        <ul class="upcoming">
          @foreach ($upcoming as $n)
            <li>
              <span class="when">{{ $n['at']->isToday() ? 'Today' : ($n['at']->isTomorrow() ? 'Tomorrow' : $n['at']->format('D, j M')) }}<small>{{ $n['at']->format('g:i a') }}</small></span>
              <span><strong>{{ $n['title'] }}</strong><span class="small muted">{{ $n['body'] }}</span></span>
            </li>
          @endforeach
        </ul>
      @endif
    </section>

    <section class="panel">
      <div class="panel-head"><h2 class="panel-title">How it works</h2></div>
      <ul class="small muted mb-0" style="padding-left:18px;display:grid;gap:6px">
        <li><strong>Services:</strong> a heads-up when one is coming up, another when it's due, and a weekly nudge if it's overdue.</li>
        <li><strong>Documents:</strong> when it's time to renew, a week before, and on the expiry day.</li>
        <li>Mileage-based due dates are estimated from how much you drive, so update your mileage now and then.</li>
        <li>Works offline, and keeps working after your phone restarts.</li>
      </ul>
    </section>
  </div>
</div>
@endsection
