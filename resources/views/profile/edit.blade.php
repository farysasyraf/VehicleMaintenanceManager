@extends('layouts.app')
@section('title', 'Profile')
@section('heading', 'Profile')

@section('content')
<div class="grid grid-main">
  <div class="stack">
    <form method="POST" action="{{ route('profile.update') }}" class="panel stack">
      @csrf @method('PUT')
      <div class="panel-head"><h2 class="panel-title">Your details</h2></div>
      <x-field name="name" label="Name" :value="$user->name" required autocomplete="name" maxlength="255"/>
      <x-field name="email" label="Email" type="email" :value="$user->email" required autocomplete="email" maxlength="255"
               hint="Used to sign in."/>
      <x-field name="phone" label="Phone number" type="tel" :value="$user->phone" autocomplete="tel" maxlength="30"
               placeholder="e.g. 012-345 6789" hint="Optional."/>
      <div class="form-actions mt-0">
        <button class="btn btn-primary">Save details</button>
      </div>
    </form>

    <form method="POST" action="{{ route('profile.password') }}" class="panel stack">
      @csrf @method('PUT')
      <div class="panel-head"><h2 class="panel-title">Change password</h2></div>
      <x-field name="current_password" label="Current password" type="password" required autocomplete="current-password"/>
      <div class="form-grid">
        <x-field name="password" label="New password" type="password" required autocomplete="new-password" minlength="8"
                 hint="At least 8 characters."/>
        <x-field name="password_confirmation" label="Type it again" type="password" required autocomplete="new-password" minlength="8"/>
      </div>
      <div class="form-actions mt-0">
        <button class="btn">Change password</button>
      </div>
    </form>
  </div>

  <div class="stack">
    <section class="panel profile-card">
      <div class="profile-pic" id="profile-pic" data-photo-frame>
        <x-avatar :user="$user" :size="112"/>
      </div>
      <div>
        <div class="profile-name">{{ $user->name }}</div>
        <div class="small muted">{{ $user->email }}</div>
        @if ($user->phone)<div class="small muted">{{ $user->phone }}</div>@endif
      </div>
      <div class="profile-pic-actions">
        <form method="POST" action="{{ route('profile.photo') }}" enctype="multipart/form-data" data-photo-form data-photo-target="#profile-pic">
          @csrf
          <label class="btn btn-sm">
            <x-icon name="camera"/>
            <span data-photo-label>{{ $user->avatar_path ? 'Change picture' : 'Add a picture' }}</span>
            <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="sr-only"
                   aria-label="{{ $user->avatar_path ? 'Change' : 'Add a' }} profile picture">
          </label>
        </form>
        @if ($user->avatar_path)
          <form method="POST" action="{{ route('profile.photo.destroy') }}" data-confirm="Remove your profile picture?" data-confirm-label="Remove">
            @csrf @method('DELETE')
            <button class="btn btn-ghost btn-sm"><x-icon name="trash"/>Remove</button>
          </form>
        @endif
      </div>
      @error('photo')<span class="error-text">{{ $message }}</span>@enderror
      <dl class="profile-facts">
        <div><dt>Vehicles</dt><dd>{{ $vehicleCount }}</dd></div>
        <div><dt>Member since</dt><dd>{{ $user->created_at?->format('M Y') ?? '—' }}</dd></div>
      </dl>
    </section>
  </div>
</div>
@endsection
