<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="page-url" content="{{ request()->getRequestUri() }}">
  <title>@yield('title') · {{ config('app.name') }}</title>
  @include('partials.head')
</head>
<body>
  <div class="auth-wrap">
    <div class="auth-card">
      <div class="auth-brand">
        <div class="brand-mark"><x-icon name="car" style="width:28px;height:28px"/></div>
        <div class="brand-name">{{ config('app.name') }}</div>
        <div class="brand-sub muted">Service reminders, fuel and running costs for your car or motorcycle — all in one place.</div>
      </div>
      <div class="panel">@yield('content')</div>
    </div>
  </div>
<script src="{{ asset('js/garage.js') }}?v={{ filemtime(public_path('js/garage.js')) }}"></script>
</body>
</html>
