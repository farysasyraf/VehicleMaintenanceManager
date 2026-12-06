@extends('layouts.guest')
@section('title', 'Sign in')
@section('content')
  <h2 class="mb-2" style="font-size:1.3rem">Welcome back</h2>
  <form method="POST" action="{{ route('login') }}" class="stack">
    @csrf
    <x-field name="email" label="Email" type="email" required autofocus autocomplete="email"/>
    <x-field name="password" label="Password" type="password" required autocomplete="current-password"/>
    <label class="check"><input type="checkbox" name="remember" value="1" checked> Keep me signed in</label>
    <button class="btn btn-primary btn-block">Sign in</button>
  </form>
  <hr>
  <p class="muted center mb-0">New here? <a href="{{ route('register') }}">Create a free account</a></p>
@endsection
