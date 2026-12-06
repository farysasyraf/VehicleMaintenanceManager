@extends('layouts.app')
@section('title', 'Vehicles')
@section('heading', 'My vehicles')
@section('actions')
  <a href="{{ route('vehicles.create') }}" class="btn btn-primary"><x-icon name="plus"/>Add a vehicle</a>
@endsection

@section('content')
  @if ($vehicles->isEmpty())
    <div class="empty"><x-vehicle-silhouette class="empty-art"/><span class="stencil">No vehicles yet</span>Add your car or motorcycle to start getting service reminders.<br><a href="{{ route('vehicles.create') }}" class="btn btn-primary"><x-icon name="plus"/>Add a vehicle</a></div>
  @else
    <div class="bays">
      @foreach ($vehicles as $i => $vehicle)
        @include('partials.bay', ['vehicle' => $vehicle, 'bay' => $i + 1])
      @endforeach
    </div>
  @endif
@endsection
