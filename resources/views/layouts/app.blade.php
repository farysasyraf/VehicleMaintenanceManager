<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  {{-- Real page address for forms' "go back"; the phone app's WebView can report the wrong one. --}}
  <meta name="page-url" content="{{ request()->getRequestUri() }}">
  <title>@yield('title', 'Home') · {{ config('app.name') }}</title>
  @include('partials.head')
</head>
<body>
@php
  $alertCount = \App\Support\Alerts::for(auth()->user())->count();
  $overdueCount = \App\Support\Alerts::for(auth()->user())->where('state', 'overdue')->count();
  $nav = [
    ['dashboard', 'Home', 'home', 'dashboard'],
    ['vehicles.index', 'My vehicles', 'car', 'vehicles.*'],
    ['services.index', 'Service history', 'wrench', 'services.*'],
    ['fuel.index', 'Fuel', 'fuel', 'fuel.*'],
    ['documents.index', 'Road tax & insurance', 'file', 'documents.*'],
    ['expenses.index', 'Spending', 'coins', 'expenses.*'],
  ];
@endphp

<div class="mobile-bar">
  <a href="{{ route('dashboard') }}" class="brand" style="color:inherit">
    <span class="brand-mark"><x-icon name="car" style="width:20px;height:20px"/></span>
    <span class="brand-name">{{ config('app.name') }}</span>
  </a>
  <button type="button" class="btn btn-ghost btn-sm" data-theme-toggle aria-label="Switch light or dark mode"><x-icon name="moon"/></button>
</div>

<div class="shell">
  <aside class="sidebar" aria-label="Main menu">
    <div class="brand">
      <div class="brand-mark"><x-icon name="car" style="width:22px;height:22px"/></div>
      <div>
        <div class="brand-name">{{ config('app.name') }}</div>
        <div class="brand-sub">Look after your ride</div>
      </div>
    </div>
    <nav class="nav">
      @foreach ($nav as [$route, $label, $icon, $pattern])
        <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}" @if(request()->routeIs($pattern)) aria-current="page" @endif>
          <x-icon :name="$icon"/>{{ $label }}
        </a>
      @endforeach
      <a href="{{ route('alerts') }}" class="{{ request()->routeIs('alerts') ? 'active' : '' }}">
        <x-icon name="bell"/>Reminders
        @if ($alertCount)<span class="badge {{ $overdueCount ? '' : 'warn' }}" aria-label="{{ $alertCount }} reminders">{{ $alertCount }}</span>@endif
      </a>
      <div class="nav-label">Settings</div>
      <a href="{{ route('profile') }}" class="{{ request()->routeIs('profile*') ? 'active' : '' }}"><x-icon name="user"/>Profile</a>
      <a href="{{ route('service-types.index') }}" class="{{ request()->routeIs('service-types.*') ? 'active' : '' }}"><x-icon name="tags"/>Service types</a>
      <a href="{{ route('settings.notifications') }}" class="{{ request()->routeIs('settings.notifications*') ? 'active' : '' }}"><x-icon name="bell"/>Notifications</a>
    </nav>
    <div class="sidebar-foot">
      <button type="button" class="theme-toggle" data-theme-toggle>
        <span class="when-light"><x-icon name="moon"/>Dark mode</span>
        <span class="when-dark"><x-icon name="sun"/>Light mode</span>
      </button>
      <div class="whoami">
        <a href="{{ route('profile') }}" aria-label="Your profile"><x-avatar :user="auth()->user()"/></a>
        <div style="flex:1;min-width:0">
          <a href="{{ route('profile') }}" style="display:block;color:inherit;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ auth()->user()->name }}</a>
          <form method="POST" action="{{ route('logout') }}">@csrf<button class="linkbtn small">Sign out</button></form>
        </div>
      </div>
    </div>
  </aside>

  <main class="main">
    <header class="topbar">
      <div>
        @hasSection('crumbs')<div class="crumbs">@yield('crumbs')</div>@endif
        <h1>@yield('heading', 'Home')</h1>
      </div>
      <div class="topbar-actions">@yield('actions')</div>
    </header>
    <div class="content">
      @if (session('ok'))
        <div class="flash" role="status"><x-icon name="check" style="width:20px;height:20px;color:var(--ok);flex:none"/>{{ session('ok') }}</div>
      @endif
      @if ($errors->any())
        <div class="flash error" role="alert"><x-icon name="alert" style="width:20px;height:20px;color:var(--bad);flex:none"/>
          <div>@foreach ($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
        </div>
      @endif
      @yield('content')
    </div>
  </main>
</div>

<nav class="tabbar" aria-label="Quick menu">
  <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}"><x-icon name="home"/>Home</a>
  <a href="{{ route('vehicles.index') }}" class="{{ request()->routeIs('vehicles.*') ? 'active' : '' }}"><x-icon name="car"/>Vehicles</a>
  <a href="{{ route('services.create') }}" class="add"><span class="plus"><x-icon name="plus"/></span>Log service</a>
  <a href="{{ route('alerts') }}" class="{{ request()->routeIs('alerts') ? 'active' : '' }}"><x-icon name="bell"/>Reminders
    @if ($alertCount)<span class="badge {{ $overdueCount ? '' : 'warn' }}">{{ $alertCount }}</span>@endif</a>
  <button type="button" data-nav-toggle><x-icon name="dots"/>More</button>
</nav>

{{-- In-app confirmation for forms with data-confirm (garage.js). Replaces the browser's confirm(),
     which shows as "127.0.0.1 says…" in the phone app. --}}
<dialog id="confirm-dlg" class="confirm-dlg" aria-labelledby="confirm-title" aria-describedby="confirm-text">
  <div class="dlg-body stack">
    <div class="confirm-icon"><x-icon name="alert"/></div>
    <h2 class="panel-title" id="confirm-title" data-confirm-title>Are you sure?</h2>
    <p class="muted mb-0" id="confirm-text" data-confirm-text></p>
    <div class="form-actions mt-0">
      <button type="button" class="btn btn-ghost" data-close>Cancel</button>
      <button type="button" class="btn btn-danger" data-confirm-ok>Yes, continue</button>
    </div>
  </div>
</dialog>
@stack('dialogs')
<script src="{{ asset('js/garage.js') }}?v={{ filemtime(public_path('js/garage.js')) }}"></script>
</body>
</html>
