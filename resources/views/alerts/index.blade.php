@extends('layouts.app')
@section('title', 'Reminders')
@section('heading', 'Reminders')

@section('content')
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
