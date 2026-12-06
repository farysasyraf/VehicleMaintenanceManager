@extends('layouts.guest')
@section('title', 'Create account')
@section('content')
  <h2 class="mb-2" style="font-size:1.3rem">Create your account</h2>
  <form method="POST" action="{{ route('register') }}" class="stack">
    @csrf
    <x-field name="name" label="Your name" required autofocus autocomplete="name"/>
    <x-field name="email" label="Email" type="email" required autocomplete="email"/>
    <x-field name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 8 characters."/>
    <x-field name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password"/>
    <button class="btn btn-primary btn-block">Create account</button>
  </form>
  <hr>
  <p class="muted center mb-0">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
@endsection
